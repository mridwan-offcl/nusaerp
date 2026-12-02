<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Journal;
use App\Services\AccountingService;
use Illuminate\Http\Request;

class JournalController extends Controller
{
    public const SOURCES = [
        'manual' => 'Jurnal Manual', 'goods_receipt' => 'Penerimaan Barang', 'delivery' => 'Surat Jalan (HPP)', 'purchase_invoice' => 'Faktur Pembelian', 'sales_invoice' => 'Faktur Penjualan',
        'payment' => 'Pembayaran', 'expense' => 'Biaya', 'payroll' => 'Payroll', 'payroll_payment' => 'Bayar Gaji', 'adjustment' => 'Stok Opname',
        'sales_return' => 'Retur Penjualan', 'purchase_return' => 'Retur Pembelian', 'cash_transfer' => 'Transfer Kas', 'depreciation' => 'Penyusutan', 'opening' => 'Saldo Awal',
    ];

    public function __construct(private AccountingService $acc) {}

    public function index(Request $request)
    {
        $journals = Journal::with('lines.account')->withSum('lines as total', 'debit')
            ->when($request->source, fn ($q, $v) => $q->where(fn ($x) => $v === 'manual' ? $x->whereNull('source_type') : $x->where('source_type', $v)))
            ->when($request->account_id, fn ($q, $v) => $q->whereHas('lines', fn ($l) => $l->where('account_id', $v)))
            ->when($request->from, fn ($q, $v) => $q->whereDate('date', '>=', $v))
            ->when($request->to, fn ($q, $v) => $q->whereDate('date', '<=', $v))
            ->when($request->q, fn ($q, $v) => $q->where(fn ($x) => $x->where('number', 'like', "%{$v}%")->orWhere('description', 'like', "%{$v}%")))
            ->latest('date')->latest('id')->paginate(15)->withQueryString();

        return view('journals.index', ['journals' => $journals, 'accounts' => Account::orderBy('code')->get(), 'sources' => self::SOURCES]);
    }

    public function show(Journal $journal)
    {
        $journal->load(['lines.account', 'user']);

        return view('journals.show', ['journal' => $journal, 'sources' => self::SOURCES]);
    }

    public function create()
    {
        return view('journals.create', ['accounts' => Account::where('is_active', true)->orderBy('code')->get()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'], 'description' => ['required', 'string', 'max:250'],
            'lines' => ['required', 'array', 'min:2'], 'lines.*.account_id' => ['required', 'exists:accounts,id'],
            'lines.*.debit' => ['nullable', 'numeric', 'min:0'], 'lines.*.credit' => ['nullable', 'numeric', 'min:0'], 'lines.*.memo' => ['nullable', 'string', 'max:255'],
        ], [], ['lines.*.account_id' => 'akun', 'lines.*.debit' => 'debit', 'lines.*.credit' => 'kredit']);

        $lines = array_map(fn ($l) => ['account' => (int) $l['account_id'], 'debit' => (float) ($l['debit'] ?? 0), 'credit' => (float) ($l['credit'] ?? 0), 'memo' => $l['memo'] ?? null], $data['lines']);
        $journal = $this->acc->post($data['date'], $data['description'], $lines, null, null);
        activity('create', "Membuat jurnal manual {$journal->number}", $journal);

        return redirect()->route('journals.show', $journal)->with('success', "Jurnal {$journal->number} berhasil diposting.");
    }

    public function reverse(Request $request, Journal $journal)
    {
        $request->validate(['reason' => ['nullable', 'string', 'max:200']]);
        if ($journal->source_type) {
            return back()->with('error', 'Jurnal otomatis tidak dibalik langsung. Batalkan dokumen sumbernya (faktur / pembayaran / biaya).');
        }
        $rev = $this->acc->reverse($journal, $request->reason, today());
        activity('update', "Membalik jurnal {$journal->number}", $journal);

        return redirect()->route('journals.show', $rev)->with('success', 'Jurnal pembalik '.$rev->number.' dibuat.');
    }
}
