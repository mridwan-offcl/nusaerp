<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use App\Models\AppNotification;
use App\Models\Customer;
use App\Models\Document;
use App\Models\DocumentItem;
use App\Models\Product;
use App\Models\Supplier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Logika bisnis seluruh dokumen transaksi (pengadaan, penjualan, persediaan).
 * Semua operasi memakai DB::transaction dan lockForUpdate agar angka stok / saldo konsisten.
 */
class DocumentService
{
    public function __construct(private StockService $stock, private AccountingService $acc) {}

    // ------------------------------------------------------------------ utilitas

    /** Hitung baris item (subtotal & pajak). $withTax=false untuk dokumen tanpa pajak. */
    public function priceItems(array $items, bool $withTax = true, bool $goodsOnly = false): array
    {
        $rate = (float) setting('tax_rate', 11);
        $products = Product::whereIn('id', collect($items)->pluck('product_id')->filter())->get()->keyBy('id');
        $rows = [];
        $subtotal = $taxTotal = 0.0;

        foreach ($items as $i) {
            $p = $products[$i['product_id'] ?? 0] ?? null;
            if (! $p) {
                throw new BusinessException('Ada baris dengan produk yang tidak valid.');
            }
            if ($goodsOnly && ! $p->isGoods()) {
                throw new BusinessException("Produk jasa ({$p->name}) tidak dapat dipakai pada dokumen ini.");
            }
            $qty = round((float) ($i['quantity'] ?? 0), 2);
            if ($qty <= 0) {
                throw new BusinessException("Jumlah untuk {$p->name} harus lebih dari 0.");
            }
            $price = round((float) ($i['unit_price'] ?? 0), 2);
            $disc = min(100, max(0, (float) ($i['discount_pct'] ?? 0)));
            if ($price < 0) {
                throw new BusinessException("Harga {$p->name} tidak boleh negatif.");
            }
            $line = round($qty * $price * (1 - $disc / 100), 2);
            $taxRate = ($withTax && $p->is_taxable) ? $rate : 0.0;
            $tax = round($line * $taxRate / 100, 2);
            $rows[] = [
                'product_id' => $p->id, 'description' => $i['description'] ?? null, 'quantity' => $qty, 'unit_price' => $price,
                'discount_pct' => $disc, 'tax_rate' => $taxRate, 'line_total' => $line, 'tax_amount' => $tax, 'notes' => $i['notes'] ?? null,
            ];
            $subtotal += $line;
            $taxTotal += $tax;
        }
        if (! $rows) {
            throw new BusinessException('Tambahkan minimal satu barang.');
        }

        return [$rows, round($subtotal, 2), round($taxTotal, 2)];
    }

    protected function newDocument(string $type, array $data, array $extra = []): Document
    {
        $cfg = config("documents.types.$type");
        $date = Carbon::parse($data['date'] ?? today());

        return Document::create(array_merge([
            'type' => $type, 'number' => NumberService::next($cfg['prefix'], $date), 'date' => $date->toDateString(),
            'due_date' => $data['due_date'] ?? null,
            'customer_id' => $data['customer_id'] ?? null, 'supplier_id' => $data['supplier_id'] ?? null,
            'warehouse_id' => $data['warehouse_id'] ?? null, 'warehouse_to_id' => $data['warehouse_to_id'] ?? null,
            'parent_id' => $data['parent_id'] ?? null, 'reference' => $data['reference'] ?? null, 'notes' => $data['notes'] ?? null,
            'user_id' => auth()->id(),
        ], $extra));
    }

    protected function log(string $action, string $text, Document $doc): void
    {
        activity($action, $text.' '.$doc->number, $doc);
    }

    protected function fresh(Document $doc): Document
    {
        return Document::whereKey($doc->id)->lockForUpdate()->firstOrFail();
    }

    // ------------------------------------------------------------------ pembuatan dokumen utama

    public function create(string $type, array $data, array $items): Document
    {
        return DB::transaction(function () use ($type, $data, $items) {
            $withTax = in_array($type, ['purchase_order', 'quotation', 'sales_order'], true);
            [$rows, $subtotal, $taxTotal] = in_array($type, ['transfer', 'adjustment'], true)
                ? $this->plainItems($items)
                : $this->priceItems($items, $withTax, in_array($type, ['purchase_request', 'purchase_order'], true));
            $total = round($subtotal + $taxTotal, 2);

            $status = match ($type) {
                'purchase_request' => 'pending',
                'purchase_order' => $total > (float) setting('po_approval_threshold', 0) ? 'pending' : 'approved',
                'quotation' => 'draft',
                'sales_order' => $this->creditAllows($data['customer_id'] ?? null, $total) ? 'approved' : 'pending',
                'adjustment' => 'pending',
                default => 'posted',
            };

            if ($type === 'purchase_order' && empty($data['supplier_id'])) {
                throw new BusinessException('Pemasok wajib dipilih.');
            }
            if (in_array($type, ['quotation', 'sales_order'], true) && empty($data['customer_id'])) {
                throw new BusinessException('Pelanggan wajib dipilih.');
            }
            if (in_array($type, ['transfer', 'adjustment'], true) && empty($data['warehouse_id'])) {
                throw new BusinessException('Gudang wajib dipilih.');
            }
            if ($type === 'transfer' && ($data['warehouse_id'] ?? 0) == ($data['warehouse_to_id'] ?? 0)) {
                throw new BusinessException('Gudang asal dan tujuan tidak boleh sama.');
            }

            $parent = null;
            if (! empty($data['parent_id'])) {
                $parent = Document::whereKey($data['parent_id'])->lockForUpdate()->first();
                $okParent = ($type === 'purchase_order' && $parent?->type === 'purchase_request' && $parent->status === 'approved')
                    || ($type === 'sales_order' && $parent?->type === 'quotation' && in_array($parent->status, ['sent', 'accepted', 'draft'], true));
                if (! $okParent) {
                    throw new BusinessException('Dokumen sumber tidak valid atau statusnya belum sesuai.');
                }
            }

            $doc = $this->newDocument($type, $data, ['status' => $status, 'subtotal' => $subtotal, 'tax_total' => $taxTotal, 'total' => $total]);
            $doc->items()->createMany($rows);
            $doc->load('items.product');

            if ($type === 'sales_order' && $status === 'pending') {
                AppNotification::toPermission('sales.approve', 'Pesanan tertahan (limit kredit)', "{$doc->number} menunggu persetujuan.", route('documents.show', ['slug' => 'sales-orders', 'document' => $doc]), 'warning');
            }

            if ($type === 'transfer') {
                $this->executeTransfer($doc);
            }
            if ($type === 'adjustment') {
                foreach ($doc->items as $it) {
                    $it->update(['qty_system' => $this->stock->quantity($it->product_id, $doc->warehouse_id)]);
                }
            }

            if ($parent) {
                $parent->update(['status' => $parent->type === 'purchase_request' ? 'ordered' : 'converted']);
            }

            if ($status === 'pending' && in_array($type, ['purchase_request', 'purchase_order', 'adjustment'], true)) {
                $perm = $type === 'adjustment' ? 'inventory.approve' : 'purchasing.approve';
                AppNotification::toPermission($perm, 'Menunggu persetujuan: '.$doc->typeLabel(), "{$doc->number} ".rupiah($doc->total), route('documents.show', ['slug' => $doc->cfg()['route'], 'document' => $doc]), 'warning');
            }

            $this->log('create', 'Membuat '.$doc->typeLabel(), $doc);

            return $doc;
        });
    }

    protected function plainItems(array $items): array
    {
        $products = Product::whereIn('id', collect($items)->pluck('product_id')->filter())->get()->keyBy('id');
        $rows = [];
        foreach ($items as $i) {
            $p = $products[$i['product_id'] ?? 0] ?? null;
            if (! $p || ! $p->isGoods()) {
                throw new BusinessException('Hanya produk barang (bukan jasa) yang bisa dipindah / di-opname.');
            }
            $q = round((float) ($i['quantity'] ?? 0), 2);
            if ($q < 0 || ($q == 0 && empty($i['allow_zero']))) {
                throw new BusinessException("Jumlah {$p->name} tidak valid.");
            }
            $rows[] = ['product_id' => $p->id, 'quantity' => $q, 'notes' => $i['notes'] ?? null];
        }
        if (! $rows) {
            throw new BusinessException('Tambahkan minimal satu barang.');
        }

        return [$rows, 0, 0];
    }

    protected function creditAllows(?int $customerId, float $total): bool
    {
        if (! (bool) setting('enforce_credit_limit', 1) || ! $customerId) {
            return true;
        }
        $c = Customer::find($customerId);
        if (! $c || $c->credit_limit <= 0) {
            return true;
        }

        return ($c->receivable() + $total) <= $c->credit_limit;
    }

    protected function executeTransfer(Document $doc): void
    {
        foreach ($doc->items as $it) {
            $ref = ['type' => 'transfer', 'id' => $doc->id, 'number' => $doc->number];
            $out = $this->stock->out($it->product, $doc->warehouse_id, $it->quantity, $ref + ['notes' => 'Transfer keluar'], $doc->date);
            $this->stock->in($it->product, $doc->warehouse_to_id, $it->quantity, (float) $out->unit_cost, $ref + ['notes' => 'Transfer masuk'], $doc->date, false);
            $it->update(['qty_done' => $it->quantity, 'unit_cost' => $out->unit_cost]);
        }
    }

    // ------------------------------------------------------------------ persetujuan & status

    public function approve(Document $doc): Document
    {
        return DB::transaction(function () use ($doc) {
            $doc = $this->fresh($doc);
            if ($doc->status !== 'pending') {
                throw new BusinessException('Dokumen ini tidak sedang menunggu persetujuan.');
            }
            if ($doc->user_id === auth()->id() && ! auth()->user()?->isAdmin()) {
                throw new BusinessException('Demi pengendalian internal, Anda tidak dapat menyetujui dokumen yang Anda buat sendiri.');
            }
            $doc->update(['status' => 'approved', 'approved_by' => auth()->id(), 'approved_at' => now()]);

            if ($doc->type === 'adjustment') {
                $this->postAdjustment($doc);
            }
            AppNotification::toUser($doc->user_id, $doc->typeLabel().' disetujui', $doc->number, route('documents.show', ['slug' => $doc->cfg()['route'], 'document' => $doc]), 'success');
            $this->log('approve', 'Menyetujui '.$doc->typeLabel(), $doc);

            return $doc;
        });
    }

    public function reject(Document $doc, string $reason): Document
    {
        return DB::transaction(function () use ($doc, $reason) {
            $doc = $this->fresh($doc);
            if ($doc->status !== 'pending') {
                throw new BusinessException('Dokumen ini tidak sedang menunggu persetujuan.');
            }
            $doc->update(['status' => 'rejected', 'reject_reason' => $reason, 'approved_by' => auth()->id(), 'approved_at' => now()]);
            AppNotification::toUser($doc->user_id, $doc->typeLabel().' ditolak', "{$doc->number}: {$reason}", route('documents.show', ['slug' => $doc->cfg()['route'], 'document' => $doc]), 'danger');
            $this->log('reject', 'Menolak '.$doc->typeLabel(), $doc);

            return $doc;
        });
    }

    public function cancel(Document $doc): Document
    {
        return DB::transaction(function () use ($doc) {
            $doc = $this->fresh($doc);
            $allowed = ['purchase_request', 'purchase_order', 'quotation', 'sales_order', 'adjustment'];
            if (! in_array($doc->type, $allowed, true) || ! in_array($doc->status, ['draft', 'pending', 'approved', 'sent', 'accepted'], true)) {
                throw new BusinessException('Dokumen dengan status ini tidak dapat dibatalkan.');
            }
            if ($doc->items()->where('qty_done', '>', 0)->exists() || $doc->children()->whereNotIn('status', ['void', 'cancelled'])->exists()) {
                throw new BusinessException('Dokumen sudah diproses lebih lanjut (ada penerimaan / pengiriman / faktur) sehingga tidak dapat dibatalkan.');
            }
            $doc->update(['status' => 'cancelled']);
            $this->log('update', 'Membatalkan '.$doc->typeLabel(), $doc);

            return $doc;
        });
    }

    public function setQuotationStatus(Document $doc, string $status): Document
    {
        abort_unless($doc->type === 'quotation' && in_array($status, ['sent', 'accepted', 'rejected'], true), 422);
        $doc->update(['status' => $status]);
        $this->log('update', 'Mengubah status penawaran menjadi '.$status, $doc);

        return $doc;
    }

    protected function postAdjustment(Document $doc): void
    {
        $net = 0.0;
        foreach ($doc->items()->with('product')->get() as $it) {
            $current = $this->stock->quantity($it->product_id, $doc->warehouse_id);
            $delta = round($it->quantity - $current, 2);
            $it->update(['qty_system' => $current, 'qty_done' => $it->quantity]);
            if (abs($delta) < 0.001) {
                continue;
            }
            $mv = $this->stock->adjust($it->product, $doc->warehouse_id, $delta, ['type' => 'adjustment', 'id' => $doc->id, 'number' => $doc->number, 'notes' => 'Stok opname'], $doc->date);
            $net += round($delta * (float) $mv->unit_cost, 2);
        }
        $doc->update(['status' => 'posted']);
        if (abs($net) >= 0.01) {
            $this->acc->post($doc->date, 'Selisih stok opname '.$doc->number, [
                ['account' => AccountingService::INVENTORY, 'debit' => max(0, $net), 'credit' => max(0, -$net)],
                ['account' => AccountingService::STOCK_DIFF, 'debit' => max(0, -$net), 'credit' => max(0, $net)],
            ], 'adjustment', $doc->id);
        }
    }

    // ------------------------------------------------------------------ pengadaan

    /** Penerimaan barang (GRN) dari PO. $qtys: [item_id => jumlah]. */
    public function receive(Document $po, array $qtys, array $data): Document
    {
        return DB::transaction(function () use ($po, $qtys, $data) {
            $po = $this->fresh($po);
            if ($po->type !== 'purchase_order' || ! in_array($po->status, ['approved', 'partial'], true)) {
                throw new BusinessException('PO harus berstatus Disetujui / Sebagian untuk dapat diterima.');
            }
            if (empty($data['warehouse_id'])) {
                throw new BusinessException('Gudang penerima wajib dipilih.');
            }
            $items = $po->items()->lockForUpdate()->get()->keyBy('id');
            $lines = $this->pickLines($items, $qtys, fn (DocumentItem $i) => $i->remainingToDeliver(), 'diterima');

            $grn = $this->newDocument('goods_receipt', $data + ['supplier_id' => $po->supplier_id, 'parent_id' => $po->id], ['status' => 'posted']);
            $sum = 0.0;
            foreach ($lines as [$it, $q]) {
                $cost = round($it->unit_price * (1 - $it->discount_pct / 100), 4);
                $line = round($q * $cost, 2);
                $grn->items()->create([
                    'product_id' => $it->product_id, 'quantity' => $q, 'qty_done' => $q, 'unit_price' => $it->unit_price, 'unit_cost' => $cost,
                    'discount_pct' => $it->discount_pct, 'tax_rate' => $it->tax_rate, 'line_total' => $line, 'source_item_id' => $it->id,
                ]);
                $this->stock->in($it->product, $grn->warehouse_id, $q, $cost, ['type' => 'goods_receipt', 'id' => $grn->id, 'number' => $grn->number, 'notes' => 'Penerimaan dari '.$po->number], $grn->date);
                $it->increment('qty_done', $q);
                $sum += $line;
            }
            $grn->update(['subtotal' => round($sum, 2), 'total' => round($sum, 2)]);
            $this->acc->post($grn->date, "Penerimaan barang {$grn->number} ({$po->number})", [
                ['account' => AccountingService::INVENTORY, 'debit' => $sum],
                ['account' => AccountingService::GRNI, 'credit' => $sum],
            ], 'goods_receipt', $grn->id);

            $this->refreshFulfilment($po);
            $this->log('create', 'Menerima barang', $grn);

            return $grn;
        });
    }

    /** Faktur pembelian (tagihan pemasok) dari barang yang sudah diterima. */
    public function billPurchase(Document $po, array $qtys, array $data): Document
    {
        return DB::transaction(function () use ($po, $qtys, $data) {
            $po = $this->fresh($po);
            if ($po->type !== 'purchase_order') {
                throw new BusinessException('Faktur pembelian harus berasal dari PO.');
            }
            $items = $po->items()->lockForUpdate()->get()->keyBy('id');
            $lines = $this->pickLines($items, $qtys, fn (DocumentItem $i) => $i->remainingToBill(), 'ditagihkan (hanya barang yang sudah diterima yang bisa ditagih)');

            $supplier = Supplier::find($po->supplier_id);
            $date = Carbon::parse($data['date'] ?? today());
            $due = $data['due_date'] ?? $date->copy()->addDays((int) ($supplier->term_days ?? 30))->toDateString();
            $bill = $this->newDocument('purchase_invoice', $data + ['supplier_id' => $po->supplier_id, 'parent_id' => $po->id, 'due_date' => $due], ['status' => 'open']);
            [$sub, $tax] = $this->copyBillingLines($bill, $lines);
            $bill->update(['subtotal' => $sub, 'tax_total' => $tax, 'total' => round($sub + $tax, 2)]);

            $this->acc->post($bill->date, "Faktur pembelian {$bill->number} ({$supplier->name})", [
                ['account' => AccountingService::GRNI, 'debit' => $sub],
                ['account' => AccountingService::VAT_IN, 'debit' => $tax],
                ['account' => AccountingService::AP, 'credit' => $bill->total],
            ], 'purchase_invoice', $bill->id);
            $this->log('create', 'Membuat faktur pembelian', $bill);

            return $bill;
        });
    }

    // ------------------------------------------------------------------ penjualan

    public function deliver(Document $so, array $qtys, array $data): Document
    {
        return DB::transaction(function () use ($so, $qtys, $data) {
            $so = $this->fresh($so);
            if ($so->type !== 'sales_order' || ! in_array($so->status, ['approved', 'partial'], true)) {
                throw new BusinessException('Pesanan harus berstatus Disetujui / Sebagian untuk dapat dikirim.');
            }
            if (empty($data['warehouse_id'])) {
                throw new BusinessException('Gudang asal wajib dipilih.');
            }
            $items = $so->items()->with('product')->lockForUpdate()->get()->keyBy('id');
            $lines = $this->pickLines($items, $qtys, fn (DocumentItem $i) => $i->remainingToDeliver(), 'dikirim');

            $do = $this->newDocument('delivery', $data + ['customer_id' => $so->customer_id, 'parent_id' => $so->id], ['status' => 'posted']);
            $costTotal = 0.0;
            $sum = 0.0;
            foreach ($lines as [$it, $q]) {
                $mv = $this->stock->out($it->product, $do->warehouse_id, $q, ['type' => 'delivery', 'id' => $do->id, 'number' => $do->number, 'notes' => 'Pengiriman '.$so->number], $do->date);
                $cost = (float) ($mv?->unit_cost ?? 0);
                $line = round($q * $it->unit_price * (1 - $it->discount_pct / 100), 2);
                $do->items()->create([
                    'product_id' => $it->product_id, 'quantity' => $q, 'qty_done' => $q, 'unit_price' => $it->unit_price, 'unit_cost' => $cost,
                    'discount_pct' => $it->discount_pct, 'tax_rate' => $it->tax_rate, 'line_total' => $line, 'source_item_id' => $it->id,
                ]);
                $it->increment('qty_done', $q);
                $costTotal += round($q * $cost, 2);
                $sum += $line;
            }
            $do->update(['subtotal' => round($sum, 2), 'total' => round($sum, 2)]);
            if ($costTotal > 0) {
                $this->acc->post($do->date, "HPP pengiriman {$do->number}", [
                    ['account' => AccountingService::COGS, 'debit' => $costTotal],
                    ['account' => AccountingService::INVENTORY, 'credit' => $costTotal],
                ], 'delivery', $do->id);
            }
            $this->refreshFulfilment($so);
            $this->log('create', 'Membuat surat jalan', $do);

            return $do;
        });
    }

    public function invoiceSales(Document $so, array $qtys, array $data): Document
    {
        return DB::transaction(function () use ($so, $qtys, $data) {
            $so = $this->fresh($so);
            if ($so->type !== 'sales_order') {
                throw new BusinessException('Faktur penjualan harus berasal dari pesanan penjualan.');
            }
            $items = $so->items()->lockForUpdate()->get()->keyBy('id');
            $lines = $this->pickLines($items, $qtys, fn (DocumentItem $i) => $i->remainingToBill(), 'difakturkan (hanya barang yang sudah dikirim yang bisa difakturkan)');

            $customer = Customer::find($so->customer_id);
            $date = Carbon::parse($data['date'] ?? today());
            $due = $data['due_date'] ?? $date->copy()->addDays((int) ($customer->term_days ?? 30))->toDateString();
            $inv = $this->newDocument('sales_invoice', $data + ['customer_id' => $so->customer_id, 'parent_id' => $so->id, 'due_date' => $due], ['status' => 'open']);
            [$sub, $tax] = $this->copyBillingLines($inv, $lines);
            $inv->update(['subtotal' => $sub, 'tax_total' => $tax, 'total' => round($sub + $tax, 2)]);

            $this->acc->post($inv->date, "Faktur penjualan {$inv->number} ({$customer->name})", [
                ['account' => AccountingService::AR, 'debit' => $inv->total],
                ['account' => AccountingService::SALES, 'credit' => $sub],
                ['account' => AccountingService::VAT_OUT, 'credit' => $tax],
            ], 'sales_invoice', $inv->id);
            $this->log('create', 'Membuat faktur penjualan', $inv);

            return $inv;
        });
    }

    /** Salin baris tagihan dari PO / SO ke faktur, tambahkan jumlah ditagihkan. @return array{0: float, 1: float} */
    protected function copyBillingLines(Document $invoice, array $lines): array
    {
        $sub = $tax = 0.0;
        foreach ($lines as [$it, $q]) {
            $line = round($q * $it->unit_price * (1 - $it->discount_pct / 100), 2);
            $t = round($line * $it->tax_rate / 100, 2);
            $invoice->items()->create([
                'product_id' => $it->product_id, 'quantity' => $q, 'qty_done' => $q, 'unit_price' => $it->unit_price,
                'discount_pct' => $it->discount_pct, 'tax_rate' => $it->tax_rate, 'line_total' => $line, 'tax_amount' => $t, 'source_item_id' => $it->id,
            ]);
            $it->increment('qty_billed', $q);
            $sub += $line;
            $tax += $t;
        }

        return [round($sub, 2), round($tax, 2)];
    }

    // ------------------------------------------------------------------ retur & pembatalan faktur

    /** Retur dari faktur (penjualan: barang kembali; pembelian: barang dikembalikan ke pemasok). */
    public function returnGoods(Document $invoice, array $qtys, array $data): Document
    {
        return DB::transaction(function () use ($invoice, $qtys, $data) {
            $invoice = $this->fresh($invoice);
            $isSales = $invoice->type === 'sales_invoice';
            if (! $isSales && $invoice->type !== 'purchase_invoice') {
                throw new BusinessException('Retur hanya dapat dibuat dari faktur.');
            }
            if ($invoice->status === 'void') {
                throw new BusinessException('Faktur sudah dibatalkan.');
            }
            if (empty($data['warehouse_id'])) {
                throw new BusinessException('Gudang wajib dipilih.');
            }
            $items = $invoice->items()->with('product')->lockForUpdate()->get()->keyBy('id');
            $lines = $this->pickLines($items, $qtys, fn (DocumentItem $i) => max(0, $i->quantity - $i->qty_returned), 'diretur');

            $type = $isSales ? 'sales_return' : 'purchase_return';
            $ret = $this->newDocument($type, $data + [($isSales ? 'customer_id' : 'supplier_id') => $isSales ? $invoice->customer_id : $invoice->supplier_id, 'parent_id' => $invoice->id], ['status' => 'posted']);
            $net = $tax = $costValue = 0.0;
            foreach ($lines as [$it, $q]) {
                $line = round($q * $it->unit_price * (1 - $it->discount_pct / 100), 2);
                $t = round($line * $it->tax_rate / 100, 2);
                $ref = ['type' => $type, 'id' => $ret->id, 'number' => $ret->number, 'notes' => 'Retur '.$invoice->number];
                if ($isSales) {
                    $mv = $this->stock->in($it->product, $ret->warehouse_id, $q, (float) $it->product->avg_cost, $ref, $ret->date, false);
                } else {
                    $mv = $this->stock->out($it->product, $ret->warehouse_id, $q, $ref, $ret->date);
                }
                $cost = (float) ($mv?->unit_cost ?? 0);
                $ret->items()->create([
                    'product_id' => $it->product_id, 'quantity' => $q, 'qty_done' => $q, 'unit_price' => $it->unit_price, 'unit_cost' => $cost,
                    'discount_pct' => $it->discount_pct, 'tax_rate' => $it->tax_rate, 'line_total' => $line, 'tax_amount' => $t, 'source_item_id' => $it->id,
                ]);
                $it->increment('qty_returned', $q);
                $net += $line;
                $tax += $t;
                $costValue += round($q * $cost, 2);
            }
            $net = round($net, 2);
            $tax = round($tax, 2);
            $total = round($net + $tax, 2);
            if ($total > $invoice->outstanding() + 0.009) {
                throw new BusinessException('Nilai retur ('.rupiah($total).') melebihi sisa tagihan faktur ('.rupiah($invoice->outstanding()).'). Untuk faktur yang sudah dibayar, lakukan pengembalian dana secara manual lewat jurnal.');
            }
            $ret->update(['subtotal' => $net, 'tax_total' => $tax, 'total' => $total]);
            $invoice->update(['credited' => round($invoice->credited + $total, 2)]);
            $this->refreshInvoiceStatus($invoice);

            if ($isSales) {
                $lines = [
                    ['account' => AccountingService::SALES_RETURN, 'debit' => $net],
                    ['account' => AccountingService::VAT_OUT, 'debit' => $tax],
                    ['account' => AccountingService::AR, 'credit' => $total],
                ];
                $this->acc->post($ret->date, "Retur penjualan {$ret->number}", $lines, $type, $ret->id);
                if ($costValue > 0) {
                    $this->acc->post($ret->date, "Pengembalian persediaan {$ret->number}", [
                        ['account' => AccountingService::INVENTORY, 'debit' => $costValue],
                        ['account' => AccountingService::COGS, 'credit' => $costValue],
                    ], $type, $ret->id);
                }
            } else {
                $diff = round($net - $costValue, 2);
                $this->acc->post($ret->date, "Retur pembelian {$ret->number}", [
                    ['account' => AccountingService::AP, 'debit' => $total],
                    ['account' => AccountingService::INVENTORY, 'credit' => $costValue],
                    ['account' => AccountingService::VAT_IN, 'credit' => $tax],
                    ['account' => AccountingService::STOCK_DIFF, 'debit' => max(0, -$diff), 'credit' => max(0, $diff)],
                ], $type, $ret->id);
            }
            $this->log('create', 'Membuat '.$ret->typeLabel(), $ret);

            return $ret;
        });
    }

    public function voidInvoice(Document $inv): Document
    {
        return DB::transaction(function () use ($inv) {
            $inv = $this->fresh($inv);
            if (! $inv->isInvoice() || ! in_array($inv->status, ['open', 'partial'], true)) {
                throw new BusinessException('Hanya faktur yang belum lunas yang dapat dibatalkan.');
            }
            if ($inv->paid > 0 || $inv->credited > 0) {
                throw new BusinessException('Faktur sudah memiliki pembayaran / retur. Batalkan pembayaran & retur terlebih dahulu, atau buat jurnal koreksi.');
            }
            foreach ($inv->items as $it) {
                if ($it->source_item_id) {
                    DocumentItem::whereKey($it->source_item_id)->decrement('qty_billed', $it->quantity);
                }
            }
            $this->acc->reverseSource($inv->type, $inv->id, 'Pembatalan faktur');
            $inv->update(['status' => 'void']);
            $this->log('delete', 'Membatalkan faktur', $inv);

            return $inv;
        });
    }

    // ------------------------------------------------------------------ helper internal

    /** Validasi jumlah per item terhadap sisa yang boleh diproses. @return array<int, array{0: DocumentItem, 1: float}> */
    protected function pickLines($items, array $qtys, callable $remaining, string $verb): array
    {
        $lines = [];
        foreach ($qtys as $itemId => $q) {
            $q = round((float) $q, 2);
            if ($q <= 0) {
                continue;
            }
            $it = $items[$itemId] ?? null;
            if (! $it) {
                throw new BusinessException('Baris dokumen tidak dikenali.');
            }
            $left = round($remaining($it), 2);
            if ($q > $left + 0.0001) {
                $name = $it->product?->name ?? Product::find($it->product_id)?->name ?? 'barang';
                throw new BusinessException("Jumlah {$name} melebihi sisa yang boleh {$verb} (sisa ".qty($left).').');
            }
            $lines[] = [$it, $q];
        }
        if (! $lines) {
            throw new BusinessException('Isi jumlah minimal pada satu baris.');
        }

        return $lines;
    }

    /** Perbarui status PO / SO menurut jumlah yang sudah diterima / dikirim. */
    protected function refreshFulfilment(Document $order): void
    {
        $items = $order->items()->get();
        $done = $items->every(fn ($i) => $i->qty_done + 0.0001 >= $i->quantity);
        $any = $items->contains(fn ($i) => $i->qty_done > 0);
        $order->update(['status' => $done ? 'completed' : ($any ? 'partial' : $order->status)]);
    }

    public function refreshInvoiceStatus(Document $inv): void
    {
        $out = $inv->outstanding();
        $inv->update(['status' => $out <= 0.004 ? 'paid' : (($inv->paid > 0 || $inv->credited > 0) ? 'partial' : 'open')]);
    }
}
