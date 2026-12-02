<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Customer;
use App\Models\Document;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Satu controller untuk seluruh jenis dokumen; perilaku dibedakan oleh config/documents.php dan peta di bawah. */
class DocumentController extends Controller
{
    /** [izin lihat, izin buat] per jenis dokumen. */
    private const PERMS = [
        'purchase_request' => ['purchasing.view', 'purchasing.create'], 'purchase_order' => ['purchasing.view', 'purchasing.create'],
        'goods_receipt' => ['purchasing.view', 'purchasing.receive'], 'purchase_invoice' => ['purchasing.view', 'billing.manage'], 'purchase_return' => ['purchasing.view', 'purchasing.receive'],
        'quotation' => ['sales.view', 'sales.create'], 'sales_order' => ['sales.view', 'sales.create'], 'delivery' => ['sales.view', 'sales.deliver'],
        'sales_invoice' => ['sales.view', 'billing.manage'], 'sales_return' => ['sales.view', 'sales.deliver'],
        'transfer' => ['inventory.view', 'inventory.manage'], 'adjustment' => ['inventory.view', 'inventory.manage'],
    ];

    private const APPROVE = ['purchase_request' => 'purchasing.approve', 'purchase_order' => 'purchasing.approve', 'sales_order' => 'sales.approve', 'adjustment' => 'inventory.approve'];

    /** Dokumen yang dibuat langsung lewat formulir. */
    private const CREATABLE = ['purchase_request', 'purchase_order', 'quotation', 'sales_order', 'transfer', 'adjustment'];

    /** Dokumen turunan: jenis tujuan => [jenis induk, metode service, sisa yang boleh diproses, label tombol]. */
    private const FULFIL = [
        'goods_receipt' => ['purchase_order', 'receive', 'receive', 'Terima Barang'],
        'purchase_invoice' => ['purchase_order', 'billPurchase', 'bill', 'Buat Faktur Pembelian'],
        'delivery' => ['sales_order', 'deliver', 'receive', 'Buat Surat Jalan'],
        'sales_invoice' => ['sales_order', 'invoiceSales', 'bill', 'Buat Faktur Penjualan'],
        'purchase_return' => ['purchase_invoice', 'returnGoods', 'return', 'Buat Retur Pembelian'],
        'sales_return' => ['sales_invoice', 'returnGoods', 'return', 'Buat Retur Penjualan'],
    ];

    public function __construct(private DocumentService $svc) {}

    private function type(string $slug): string
    {
        foreach (config('documents.types') as $type => $cfg) {
            if ($cfg['route'] === $slug) {
                return $type;
            }
        }
        abort(404);
    }

    private function can(string $type, int $which): bool
    {
        return auth()->user()->can(self::PERMS[$type][$which]);
    }

    private function authorizeType(string $type, int $which): void
    {
        abort_unless($this->can($type, $which), 403);
    }

    private function load(string $slug, Document $document): array
    {
        $type = $this->type($slug);
        abort_unless($document->type === $type, 404);
        $this->authorizeType($type, 0);

        return [$type, config("documents.types.$type")];
    }

    // ---------------------------------------------------------------- daftar

    public function index(Request $request, string $slug)
    {
        $type = $this->type($slug);
        $this->authorizeType($type, 0);
        $cfg = config("documents.types.$type");
        $q = trim((string) $request->query('q'));

        $query = Document::with(['customer', 'supplier', 'warehouse', 'creator'])->where('type', $type)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('number', 'like', "%{$q}%")->orWhere('reference', 'like', "%{$q}%")
                ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$q}%"))->orWhereHas('supplier', fn ($c) => $c->where('name', 'like', "%{$q}%"))))
            ->when($request->status, function ($w, $s) {
                if ($s === 'overdue') {
                    return $w->whereIn('status', ['open', 'partial'])->whereDate('due_date', '<', today());
                }

                return $w->where('status', $s);
            })
            ->when($request->customer_id, fn ($w, $v) => $w->where('customer_id', $v))
            ->when($request->supplier_id, fn ($w, $v) => $w->where('supplier_id', $v))
            ->when($request->from, fn ($w, $v) => $w->whereDate('date', '>=', $v))
            ->when($request->to, fn ($w, $v) => $w->whereDate('date', '<=', $v));

        $stats = (clone $query)->selectRaw('COUNT(*) n, COALESCE(SUM(total),0) total, COALESCE(SUM(total - paid - credited),0) outstanding')->first();
        $docs = $query->latest('date')->latest('id')->paginate($this->perPage())->withQueryString();

        $statuses = Document::where('type', $type)->distinct()->pluck('status')->all();
        if ($cfg['module'] !== 'inventory' && in_array($type, ['sales_invoice', 'purchase_invoice'], true)) {
            $statuses[] = 'overdue';
        }

        return view('documents.index', [
            'type' => $type, 'cfg' => $cfg, 'docs' => $docs, 'q' => $q, 'stats' => $stats, 'statuses' => array_unique($statuses),
            'canCreate' => $this->can($type, 1), 'creatable' => in_array($type, self::CREATABLE, true),
            'customers' => $cfg['party'] === 'customer' ? Customer::orderBy('name')->get(['id', 'name']) : collect(),
            'suppliers' => $cfg['party'] === 'supplier' ? Supplier::orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    // ---------------------------------------------------------------- buat

    public function create(Request $request, string $slug)
    {
        $type = $this->type($slug);
        abort_unless(in_array($type, self::CREATABLE, true), 404);
        $this->authorizeType($type, 1);
        $cfg = config("documents.types.$type");

        $parent = null;
        $items = [];
        if ($from = $request->query('from')) {
            $parent = Document::with('items.product.unit')->findOrFail($from);
            $okParent = ($type === 'purchase_order' && $parent->type === 'purchase_request' && $parent->status === 'approved')
                || ($type === 'sales_order' && $parent->type === 'quotation' && in_array($parent->status, ['draft', 'sent', 'accepted'], true));
            abort_unless($okParent, 404);
            $items = $parent->items->map(fn ($i) => $this->itemPayload($i->product, $i->quantity, $i->unit_price, $i->discount_pct, $type))->values()->all();
        }

        return view('documents.form', $this->formData($type, $cfg, $parent, $items));
    }

    private function itemPayload($p, $qty, $price, $disc, string $type): array
    {
        return [
            'product_id' => $p->id, 'sku' => $p->sku, 'name' => $p->name, 'unit' => $p->unit?->short, 'type' => $p->type, 'qty' => (float) $qty,
            'price' => (float) $price, 'disc' => (float) $disc, 'taxable' => (bool) $p->is_taxable, 'stock' => null, 'cost' => (float) $p->avg_cost,
        ];
    }

    private function formData(string $type, array $cfg, ?Document $parent, array $items): array
    {
        $sales = $cfg['module'] === 'sales';
        $form = [
            'type' => $type, 'priced' => in_array($type, ['purchase_order', 'quotation', 'sales_order', 'purchase_request'], true),
            'withTax' => in_array($type, ['purchase_order', 'quotation', 'sales_order'], true), 'estimate' => $type === 'purchase_request',
            'goodsOnly' => in_array($type, ['purchase_request', 'purchase_order', 'transfer', 'adjustment'], true),
            'priceField' => $sales ? 'sell_price' : 'buy_price', 'taxRate' => (float) setting('tax_rate', 11),
            'adjust' => $type === 'adjustment', 'items' => $items,
        ];

        return [
            'type' => $type, 'cfg' => $cfg, 'form' => $form, 'parent' => $parent,
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(), 'customers' => Customer::where('is_active', true)->orderBy('name')->get(),
            'warehouses' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('code')->get(),
        ];
    }

    public function store(Request $request, string $slug)
    {
        $type = $this->type($slug);
        abort_unless(in_array($type, self::CREATABLE, true), 404);
        $this->authorizeType($type, 1);

        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'supplier_id' => ['nullable', 'exists:suppliers,id'], 'customer_id' => ['nullable', 'exists:customers,id'],
            'warehouse_id' => ['nullable', 'exists:warehouses,id'], 'warehouse_to_id' => ['nullable', 'exists:warehouses,id'],
            'parent_id' => ['nullable', 'exists:documents,id'], 'reference' => ['nullable', 'string', 'max:80'], 'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'], 'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:0'], 'items.*.unit_price' => ['nullable', 'numeric', 'min:0'], 'items.*.discount_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [], ['items.*.quantity' => 'jumlah', 'items.*.unit_price' => 'harga']);

        $items = $data['items'];
        unset($data['items']);
        if ($type === 'adjustment') {
            foreach ($items as &$i) {
                $i['allow_zero'] = true;
            }
        }
        $doc = $this->svc->create($type, $data, $items);

        return redirect()->route('documents.show', ['slug' => $slug, 'document' => $doc])->with('success', $doc->typeLabel().' '.$doc->number.' berhasil dibuat.');
    }

    // ---------------------------------------------------------------- tampil

    public function show(string $slug, Document $document)
    {
        [$type, $cfg] = $this->load($slug, $document);
        $document->load(['items.product.unit', 'customer', 'supplier', 'warehouse', 'warehouseTo', 'parent', 'children.creator', 'creator', 'approver', 'payments.account']);

        $perms = [
            'create' => $this->can($type, 1), 'approve' => isset(self::APPROVE[$type]) && auth()->user()->can(self::APPROVE[$type]),
            'billing' => auth()->user()->can('billing.manage'), 'finance' => auth()->user()->can('finance.manage'),
            'receive' => auth()->user()->can('purchasing.receive'), 'deliver' => auth()->user()->can('sales.deliver'),
        ];
        $creditInfo = null;
        if ($type === 'sales_order' && $document->status === 'pending' && $document->customer) {
            $creditInfo = ['limit' => $document->customer->credit_limit, 'receivable' => $document->customer->receivable()];
        }

        return view('documents.show', [
            'doc' => $document, 'type' => $type, 'cfg' => $cfg, 'perms' => $perms, 'slug' => $slug, 'creditInfo' => $creditInfo,
            'cashAccounts' => Account::where('is_cash', true)->where('is_active', true)->orderBy('code')->get(),
            'canCancel' => $this->can($type, 1) && in_array($type, ['purchase_request', 'purchase_order', 'quotation', 'sales_order', 'adjustment'], true) && in_array($document->status, ['draft', 'pending', 'approved', 'sent', 'accepted'], true),
            'selfApproval' => $document->user_id === auth()->id() && ! auth()->user()->isAdmin(),
        ]);
    }

    public function print(string $slug, Document $document)
    {
        [$type, $cfg] = $this->load($slug, $document);
        $document->load(['items.product.unit', 'customer', 'supplier', 'warehouse', 'warehouseTo', 'creator', 'approver', 'parent']);

        return view('documents.print', ['doc' => $document, 'cfg' => $cfg, 'pdf' => false]);
    }

    public function pdf(string $slug, Document $document)
    {
        [$type, $cfg] = $this->load($slug, $document);
        $document->load(['items.product.unit', 'customer', 'supplier', 'warehouse', 'warehouseTo', 'creator', 'approver', 'parent']);
        activity('other', "Mengunduh PDF {$document->number}", $document);

        return Pdf::loadView('documents.print', ['doc' => $document, 'cfg' => $cfg, 'pdf' => true])->setPaper('a4')->download($document->number.'.pdf');
    }

    // ---------------------------------------------------------------- aksi status

    public function approve(string $slug, Document $document)
    {
        [$type] = $this->load($slug, $document);
        abort_unless(isset(self::APPROVE[$type]) && auth()->user()->can(self::APPROVE[$type]), 403);
        $this->svc->approve($document);

        return back()->with('success', $document->typeLabel().' disetujui.');
    }

    public function reject(Request $request, string $slug, Document $document)
    {
        [$type] = $this->load($slug, $document);
        abort_unless(isset(self::APPROVE[$type]) && auth()->user()->can(self::APPROVE[$type]), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'max:250']], [], ['reason' => 'alasan penolakan']);
        $this->svc->reject($document, $data['reason']);

        return back()->with('success', $document->typeLabel().' ditolak.');
    }

    public function cancel(string $slug, Document $document)
    {
        [$type] = $this->load($slug, $document);
        abort_unless($this->can($type, 1) || (isset(self::APPROVE[$type]) && auth()->user()->can(self::APPROVE[$type])), 403);
        $this->svc->cancel($document);

        return back()->with('success', $document->typeLabel().' dibatalkan.');
    }

    public function status(Request $request, string $slug, Document $document)
    {
        [$type] = $this->load($slug, $document);
        abort_unless($type === 'quotation' && $this->can($type, 1), 403);
        $data = $request->validate(['status' => ['required', 'in:sent,accepted,rejected']]);
        $this->svc->setQuotationStatus($document, $data['status']);

        return back()->with('success', 'Status penawaran diperbarui.');
    }

    public function void(string $slug, Document $document)
    {
        [$type] = $this->load($slug, $document);
        abort_unless($document->isInvoice() && auth()->user()->can('billing.manage'), 403);
        $this->svc->voidInvoice($document);

        return back()->with('success', 'Faktur dibatalkan dan jurnal dibalik.');
    }

    // ---------------------------------------------------------------- dokumen turunan (GRN, surat jalan, faktur, retur)

    private function fulfilParent(string $slug, int $parentId): array
    {
        $target = $this->type($slug);
        abort_unless(isset(self::FULFIL[$target]), 404);
        [$parentType, $method, $mode, $label] = self::FULFIL[$target];
        $this->authorizeType($target, 1);
        $parent = Document::with(['items.product.unit', 'customer', 'supplier'])->findOrFail($parentId);
        abort_unless($parent->type === $parentType, 404);

        return [$target, $parent, $method, $mode, $label];
    }

    public function fulfillForm(string $slug, int $parent)
    {
        [$target, $doc, $method, $mode, $label] = $this->fulfilParent($slug, $parent);

        $rows = $doc->items->map(function ($i) use ($mode) {
            $i->left = round(match ($mode) {
                'receive' => $i->quantity - $i->qty_done,
                'bill' => $i->qty_done - $i->qty_billed,
                'return' => $i->quantity - $i->qty_returned,
            }, 2);

            return $i;
        });

        return view('documents.fulfill', [
            'target' => $target, 'tcfg' => config("documents.types.$target"), 'doc' => $doc, 'rows' => $rows, 'label' => $label, 'mode' => $mode,
            'needsWarehouse' => in_array($mode, ['receive', 'return'], true), 'slug' => $slug,
            'warehouses' => Warehouse::where('is_active', true)->orderByDesc('is_default')->orderBy('code')->get(),
            'parentSlug' => $doc->cfg()['route'],
        ]);
    }

    public function fulfillStore(Request $request, string $slug, int $parent)
    {
        [$target, $doc, $method, $mode, $label] = $this->fulfilParent($slug, $parent);
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'], 'due_date' => ['nullable', 'date'], 'warehouse_id' => ['nullable', 'exists:warehouses,id'],
            'reference' => ['nullable', 'string', 'max:80'], 'notes' => ['nullable', 'string', 'max:500'],
            'qty' => ['required', 'array'], 'qty.*' => ['nullable', 'numeric', 'min:0'],
        ]);
        $qtys = $data['qty'];
        unset($data['qty']);

        $result = DB::transaction(fn () => $this->svc->{$method}($doc, $qtys, $data));

        return redirect()->route('documents.show', ['slug' => $slug, 'document' => $result])->with('success', $result->typeLabel().' '.$result->number.' berhasil dibuat.');
    }

    // ---------------------------------------------------------------- piutang & hutang

    public function outstanding(Request $request)
    {
        $kind = $request->query('kind') === 'ap' ? 'ap' : 'ar';
        abort_unless(auth()->user()->can($kind === 'ar' ? 'sales.view' : 'purchasing.view'), 403);
        $type = $kind === 'ar' ? 'sales_invoice' : 'purchase_invoice';

        $docs = Document::with(['customer', 'supplier'])->where('type', $type)->whereIn('status', ['open', 'partial'])
            ->when($request->q, fn ($w, $v) => $w->where(fn ($x) => $x->where('number', 'like', "%{$v}%")->orWhereHas('customer', fn ($c) => $c->where('name', 'like', "%{$v}%"))->orWhereHas('supplier', fn ($c) => $c->where('name', 'like', "%{$v}%"))))
            ->orderBy('due_date')->get();

        $buckets = ['current' => 0, 'd30' => 0, 'd60' => 0, 'd90' => 0, 'd90p' => 0];
        foreach ($docs as $d) {
            $late = $d->due_date && $d->due_date->lt(today()) ? (int) $d->due_date->diffInDays(today()) : 0;
            $k = $late <= 0 ? 'current' : ($late <= 30 ? 'd30' : ($late <= 60 ? 'd60' : ($late <= 90 ? 'd90' : 'd90p')));
            $buckets[$k] += $d->outstanding();
            $d->late_days = $late;
        }

        return view('documents.outstanding', [
            'kind' => $kind, 'type' => $type, 'cfg' => config("documents.types.$type"), 'docs' => $docs, 'buckets' => $buckets,
            'cashAccounts' => Account::where('is_cash', true)->where('is_active', true)->orderBy('code')->get(),
            'canPay' => auth()->user()->can('finance.manage'), 'q' => $request->q,
        ]);
    }
}
