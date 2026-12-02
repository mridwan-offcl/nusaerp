<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\Attendance;
use App\Models\Budget;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Journal;
use App\Models\JournalLine;
use App\Models\Leave;
use App\Models\PayrollRun;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Models\Warehouse;
use App\Services\AccountingService;
use App\Services\BiService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /** key => [judul, deskripsi, ikon, warna, kelompok, izin] */
    public const REPORTS = [
        // Keuangan
        'income_statement' => ['Laporan Laba Rugi', 'Pendapatan, HPP, beban operasional, dan laba bersih pada suatu periode.', 'trending-up', 'emerald', 'Keuangan & Akuntansi', 'finance.view'],
        'balance_sheet' => ['Neraca', 'Posisi aset, kewajiban, dan ekuitas per tanggal tertentu.', 'scale', 'indigo', 'Keuangan & Akuntansi', 'finance.view'],
        'trial_balance' => ['Neraca Saldo', 'Saldo debit & kredit setiap akun; pembuktian jurnal seimbang.', 'table', 'sky', 'Keuangan & Akuntansi', 'finance.view'],
        'cash_flow' => ['Arus Kas', 'Penerimaan dan pengeluaran kas & bank menurut sumber transaksi.', 'wallet', 'teal', 'Keuangan & Akuntansi', 'finance.view'],
        'general_ledger' => ['Buku Besar', 'Rincian mutasi dan saldo berjalan per akun.', 'book-text', 'violet', 'Keuangan & Akuntansi', 'finance.view'],
        'journal_list' => ['Jurnal Umum', 'Seluruh jurnal beserta baris debit / kredit.', 'logs', 'slate', 'Keuangan & Akuntansi', 'finance.view'],
        'ar_aging' => ['Umur Piutang', 'Piutang pelanggan menurut umur keterlambatan.', 'clock', 'amber', 'Keuangan & Akuntansi', 'finance.view'],
        'ap_aging' => ['Umur Hutang', 'Hutang pemasok menurut umur keterlambatan.', 'clock', 'orange', 'Keuangan & Akuntansi', 'finance.view'],
        'budget' => ['Anggaran vs Realisasi', 'Perbandingan anggaran dan realisasi beban per akun.', 'target', 'pink', 'Keuangan & Akuntansi', 'finance.view'],
        'vat' => ['Rekap PPN', 'PPN keluaran vs PPN masukan dan selisih yang harus disetor.', 'receipt', 'rose', 'Keuangan & Akuntansi', 'finance.view'],
        // Penjualan
        'sales_summary' => ['Rekap Faktur Penjualan', 'Daftar faktur penjualan, status, dan sisa tagihan.', 'receipt', 'emerald', 'Penjualan & CRM', 'sales.view'],
        'sales_by_product' => ['Penjualan per Produk', 'Peringkat produk menurut kuantitas & omzet.', 'package', 'indigo', 'Penjualan & CRM', 'sales.view'],
        'sales_by_customer' => ['Penjualan per Pelanggan', 'Omzet, jumlah faktur, dan piutang tiap pelanggan.', 'users', 'violet', 'Penjualan & CRM', 'sales.view'],
        'sales_backlog' => ['Backlog Pesanan Penjualan', 'Pesanan yang belum selesai dikirim.', 'truck', 'amber', 'Penjualan & CRM', 'sales.view'],
        'pipeline' => ['Pipeline CRM', 'Daftar lead, tahap, nilai peluang, dan penanggung jawab.', 'target', 'sky', 'Penjualan & CRM', 'crm.view'],
        // Pengadaan
        'purchase_summary' => ['Rekap Faktur Pembelian', 'Daftar faktur pemasok, status, dan sisa hutang.', 'receipt', 'orange', 'Pengadaan & SCM', 'purchasing.view'],
        'purchase_by_supplier' => ['Pembelian per Pemasok', 'Total pembelian, jumlah PO, dan hutang per pemasok.', 'truck', 'sky', 'Pengadaan & SCM', 'purchasing.view'],
        'po_outstanding' => ['PO Belum Diterima', 'Purchase order yang barangnya belum diterima penuh.', 'package-search', 'amber', 'Pengadaan & SCM', 'purchasing.view'],
        // Persediaan
        'stock_position' => ['Posisi Stok', 'Stok seluruh produk per gudang beserta status dan nilai.', 'boxes', 'indigo', 'Persediaan & Gudang', 'inventory.view'],
        'inventory_valuation' => ['Nilai Persediaan', 'Nilai stok per kategori (biaya rata-rata) dan potensi jual.', 'wallet', 'emerald', 'Persediaan & Gudang', 'inventory.view'],
        'stock_mutation' => ['Mutasi Stok', 'Stok awal, masuk, keluar, dan akhir setiap produk.', 'arrow-left-right', 'sky', 'Persediaan & Gudang', 'inventory.view'],
        'low_stock' => ['Stok Menipis & Habis', 'Produk di bawah stok minimum beserta saran pembelian.', 'triangle-alert', 'rose', 'Persediaan & Gudang', 'inventory.view'],
        // SDM
        'employees' => ['Daftar Karyawan', 'Data karyawan, jabatan, status, dan gaji pokok.', 'users', 'pink', 'SDM & Payroll', 'hr.view'],
        'attendance_monthly' => ['Rekap Absensi Bulanan', 'Kehadiran, keterlambatan, cuti, dan lembur per karyawan.', 'clock', 'teal', 'SDM & Payroll', 'hr.view'],
        'leave_summary' => ['Rekap Cuti', 'Pengajuan cuti dan sisa jatah tiap karyawan.', 'calendar', 'violet', 'SDM & Payroll', 'hr.view'],
        'payroll_summary' => ['Rekap Payroll', 'Rincian gaji, potongan, dan gaji bersih per periode.', 'wallet', 'emerald', 'SDM & Payroll', 'hr.view'],
    ];

    public function __construct(private AccountingService $acc, private BiService $bi) {}

    public function index()
    {
        $user = auth()->user();
        $groups = collect(self::REPORTS)->filter(fn ($r) => $user->can($r[5]))->groupBy(fn ($r) => $r[4], preserveKeys: true);

        return view('reports.index', ['groups' => $groups]);
    }

    public function show(Request $request, string $report)
    {
        abort_unless(isset(self::REPORTS[$report]), 404);
        abort_unless(auth()->user()->can(self::REPORTS[$report][5]), 403);

        $method = 'build'.str_replace(' ', '', ucwords(str_replace('_', ' ', $report)));
        $data = $this->$method($request);
        $data['key'] = $report;
        $format = $request->query('format');

        if (in_array($format, ['csv', 'pdf'], true)) {
            abort_unless(auth()->user()->can('reports.export'), 403);
            activity('other', "Mengekspor {$data['title']} ({$format})");
        }

        if ($format === 'csv') {
            return response()->streamDownload(function () use ($data) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");
                fputcsv($out, array_column($data['columns'], 'label'), ';');
                foreach ($data['rows'] as $row) {
                    fputcsv($out, array_map(fn ($c) => $this->csvValue($c['type'] ?? 'text', $row[$c['key']] ?? ''), $data['columns']), ';');
                }
                if (! empty($data['totals'])) {
                    fputcsv($out, array_map(fn ($c) => isset($data['totals'][$c['key']]) ? $this->csvValue($c['type'] ?? 'text', $data['totals'][$c['key']]) : '', $data['columns']), ';');
                }
                fclose($out);
            }, "{$report}-".date('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }

        if ($format === 'pdf') {
            return Pdf::loadView('reports.pdf', $data)->setPaper('a4', count($data['columns']) > 6 ? 'landscape' : 'portrait')->download("{$report}-".date('Ymd-His').'.pdf');
        }

        return view('reports.show', $data + [
            'warehouses' => Warehouse::orderBy('name')->get(), 'categories' => Category::orderBy('name')->get(), 'accounts' => Account::orderBy('code')->get(),
            'customers' => Customer::orderBy('name')->get(['id', 'name']), 'suppliers' => Supplier::orderBy('name')->get(['id', 'name']), 'departments' => Department::orderBy('name')->get(),
        ]);
    }

    private function csvValue(string $type, mixed $v): mixed
    {
        return match ($type) {
            'date' => $v ? tgl($v) : '',
            'num', 'money' => $v === '' || $v === null ? '' : (float) $v,
            default => $v,
        };
    }

    private function range(Request $r, string $defaultFrom = 'month'): array
    {
        $from = $r->query('from', $defaultFrom === 'year' ? now()->startOfYear()->toDateString() : now()->startOfMonth()->toDateString());
        $to = $r->query('to', now()->toDateString());

        return [$from, $to];
    }

    private function subtitle(?string ...$parts): string
    {
        return implode(' · ', array_filter($parts));
    }

    private function period(string $from, string $to): string
    {
        return 'Periode '.tgl($from).' – '.tgl($to);
    }

    private const M = ['type' => 'money', 'align' => 'right'];

    // ================================================================ KEUANGAN

    private function buildIncomeStatement(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $bal = $this->acc->balances($from, $to, ['revenue', 'expense']);
        $rows = [];
        $section = function (string $title, $accounts, int $sign = 1) use (&$rows) {
            $rows[] = ['label' => $title, 'amount' => '', '_style' => 'head'];
            $sum = 0;
            foreach ($accounts as $b) {
                if (abs($b->balance) < 0.005) {
                    continue;
                }
                $rows[] = ['label' => $b->account->code.'  '.$b->account->name, 'amount' => $b->balance * $sign, '_indent' => 1];
                $sum += $b->balance * $sign;
            }

            return $sum;
        };
        $pick = fn ($type, $cat) => $bal->filter(fn ($b) => $b->account->type === $type && $b->account->category === $cat);

        $sales = $section('PENDAPATAN USAHA', $pick('revenue', 'sales'), 1);
        $rows[] = ['label' => 'Penjualan Bersih', 'amount' => $sales, '_style' => 'total'];
        $cogs = $section('HARGA POKOK PENJUALAN', $pick('expense', 'cogs'));
        $rows[] = ['label' => 'Total HPP', 'amount' => $cogs, '_style' => 'total'];
        $gross = $sales - $cogs;
        $rows[] = ['label' => 'LABA KOTOR', 'amount' => $gross, '_style' => 'grand'];
        $opex = $section('BEBAN OPERASIONAL', $pick('expense', 'opex'));
        $rows[] = ['label' => 'Total Beban Operasional', 'amount' => $opex, '_style' => 'total'];
        $other = $section('PENDAPATAN LAIN-LAIN', $pick('revenue', 'other_income'));
        $net = $gross - $opex + $other;
        $rows[] = ['label' => 'LABA (RUGI) BERSIH', 'amount' => $net, '_style' => 'grand'];

        return ['title' => 'Laporan Laba Rugi', 'subtitle' => $this->period($from, $to), 'filters' => ['date'], 'columns' => [['key' => 'label', 'label' => 'Keterangan'], ['key' => 'amount', 'label' => 'Jumlah (Rp)'] + self::M], 'rows' => $rows, 'note' => 'Margin laba kotor '.($sales > 0 ? number_format($gross / $sales * 100, 1, ',', '.') : '0').'% · margin bersih '.($sales > 0 ? number_format($net / $sales * 100, 1, ',', '.') : '0').'%'];
    }

    private function buildBalanceSheet(Request $r): array
    {
        $asof = $r->query('asof', now()->toDateString());
        $bal = $this->acc->balances(null, $asof);
        $rows = [];
        $block = function (string $title, string $type) use ($bal, &$rows) {
            $rows[] = ['label' => $title, 'amount' => '', '_style' => 'head'];
            $sum = 0;
            foreach ($bal->filter(fn ($b) => $b->account->type === $type) as $b) {
                if (abs($b->balance) < 0.005) {
                    continue;
                }
                $rows[] = ['label' => $b->account->code.'  '.$b->account->name, 'amount' => $b->balance, '_indent' => 1];
                $sum += $b->balance;
            }

            return $sum;
        };
        $assets = $block('ASET', 'asset');
        $rows[] = ['label' => 'TOTAL ASET', 'amount' => $assets, '_style' => 'grand'];
        $liab = $block('KEWAJIBAN', 'liability');
        $rows[] = ['label' => 'Total Kewajiban', 'amount' => $liab, '_style' => 'total'];
        $equity = $block('EKUITAS', 'equity');
        $profit = (float) $bal->filter(fn ($b) => $b->account->type === 'revenue')->sum('balance') - (float) $bal->filter(fn ($b) => $b->account->type === 'expense')->sum('balance');
        $rows[] = ['label' => 'Laba (Rugi) Berjalan', 'amount' => $profit, '_indent' => 1];
        $rows[] = ['label' => 'Total Ekuitas', 'amount' => $equity + $profit, '_style' => 'total'];
        $rows[] = ['label' => 'TOTAL KEWAJIBAN + EKUITAS', 'amount' => $liab + $equity + $profit, '_style' => 'grand'];
        $diff = round($assets - ($liab + $equity + $profit), 2);

        return ['title' => 'Neraca', 'subtitle' => 'Per '.tgl($asof), 'filters' => ['asof'], 'columns' => [['key' => 'label', 'label' => 'Keterangan'], ['key' => 'amount', 'label' => 'Jumlah (Rp)'] + self::M], 'rows' => $rows,
            'note' => abs($diff) < 0.01 ? 'Neraca seimbang ✓ (Aset = Kewajiban + Ekuitas)' : 'PERHATIAN: neraca tidak seimbang, selisih '.rupiah($diff)];
    }

    private function buildTrialBalance(Request $r): array
    {
        $asof = $r->query('asof', now()->toDateString());
        $bal = $this->acc->balances(null, $asof);
        $rows = [];
        foreach ($bal as $b) {
            $net = $b->debit - $b->credit;
            if (abs($b->debit) < 0.005 && abs($b->credit) < 0.005) {
                continue;
            }
            $rows[] = ['code' => $b->account->code, 'name' => $b->account->name, 'type' => $b->account->typeLabel(), 'debit' => $b->debit, 'credit' => $b->credit, 'dbal' => max(0, $net), 'cbal' => max(0, -$net)];
        }

        return ['title' => 'Neraca Saldo', 'subtitle' => 'Per '.tgl($asof), 'filters' => ['asof'], 'columns' => [
            ['key' => 'code', 'label' => 'Kode'], ['key' => 'name', 'label' => 'Nama Akun'], ['key' => 'type', 'label' => 'Tipe'], ['key' => 'debit', 'label' => 'Total Debit'] + self::M, ['key' => 'credit', 'label' => 'Total Kredit'] + self::M,
            ['key' => 'dbal', 'label' => 'Saldo Debit'] + self::M, ['key' => 'cbal', 'label' => 'Saldo Kredit'] + self::M],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'debit' => array_sum(array_column($rows, 'debit')), 'credit' => array_sum(array_column($rows, 'credit')), 'dbal' => array_sum(array_column($rows, 'dbal')), 'cbal' => array_sum(array_column($rows, 'cbal'))]];
    }

    private function buildCashFlow(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $ids = Account::where('is_cash', true)->pluck('id');
        $opening = (float) JournalLine::join('journals', 'journals.id', '=', 'journal_lines.journal_id')->whereIn('account_id', $ids)->where('journals.date', '<', $from)->sum(DB::raw('debit - credit'));
        $by = JournalLine::join('journals', 'journals.id', '=', 'journal_lines.journal_id')->whereIn('account_id', $ids)->whereBetween('journals.date', [$from, $to])
            ->groupBy('journals.source_type')->selectRaw("COALESCE(journals.source_type,'manual') src, SUM(debit) d, SUM(credit) c")->get();

        $rows = [['label' => 'Saldo kas & bank awal periode', 'in' => '', 'out' => '', 'net' => $opening, '_style' => 'total']];
        $in = $out = 0;
        foreach ($by as $x) {
            if ($x->src === 'cash_transfer' && abs($x->d - $x->c) < 0.01) {
                $rows[] = ['label' => (JournalController::SOURCES[$x->src] ?? $x->src).' (antar akun kas)', 'in' => (float) $x->d, 'out' => (float) $x->c, 'net' => (float) ($x->d - $x->c), '_indent' => 1];
            } else {
                $rows[] = ['label' => JournalController::SOURCES[$x->src] ?? $x->src, 'in' => (float) $x->d, 'out' => (float) $x->c, 'net' => (float) ($x->d - $x->c), '_indent' => 1];
            }
            $in += $x->d;
            $out += $x->c;
        }
        $rows[] = ['label' => 'Total arus kas periode', 'in' => $in, 'out' => $out, 'net' => $in - $out, '_style' => 'total'];
        $rows[] = ['label' => 'Saldo kas & bank akhir periode', 'in' => '', 'out' => '', 'net' => $opening + $in - $out, '_style' => 'grand'];

        return ['title' => 'Laporan Arus Kas', 'subtitle' => $this->period($from, $to), 'filters' => ['date'], 'columns' => [
            ['key' => 'label', 'label' => 'Sumber Transaksi'], ['key' => 'in', 'label' => 'Kas Masuk'] + self::M, ['key' => 'out', 'label' => 'Kas Keluar'] + self::M, ['key' => 'net', 'label' => 'Bersih'] + self::M], 'rows' => $rows];
    }

    private function buildGeneralLedger(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $account = $r->query('account_id') ? Account::find($r->query('account_id')) : Account::where('code', '1-1200')->first();
        $rows = [];
        $opening = 0;
        if ($account) {
            $sign = $account->normal() === 'debit' ? 1 : -1;
            $opening = $sign * (float) JournalLine::join('journals', 'journals.id', '=', 'journal_lines.journal_id')->where('account_id', $account->id)->where('journals.date', '<', $from)->sum(DB::raw('debit - credit'));
            $bal = $opening;
            $rows[] = ['date' => '', 'number' => '', 'desc' => 'Saldo awal', 'debit' => '', 'credit' => '', 'balance' => $bal, '_style' => 'total'];
            foreach (JournalLine::with('journal')->join('journals', 'journals.id', '=', 'journal_lines.journal_id')->where('account_id', $account->id)->whereBetween('journals.date', [$from, $to])
                ->orderBy('journals.date')->orderBy('journal_lines.id')->select('journal_lines.*')->get() as $l) {
                $bal += $sign * ($l->debit - $l->credit);
                $rows[] = ['date' => $l->journal->date, 'number' => $l->journal->number, 'desc' => $l->memo ?: $l->journal->description, 'debit' => $l->debit, 'credit' => $l->credit, 'balance' => $bal];
            }
            $rows[] = ['date' => '', 'number' => '', 'desc' => 'Saldo akhir', 'debit' => array_sum(array_map('floatval', array_column($rows, 'debit'))), 'credit' => array_sum(array_map('floatval', array_column($rows, 'credit'))), 'balance' => $bal, '_style' => 'grand'];
        }

        return ['title' => 'Buku Besar', 'subtitle' => $this->subtitle($account ? $account->code.' '.$account->name : 'Pilih akun', $this->period($from, $to)), 'filters' => ['date', 'account'], 'columns' => [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'number', 'label' => 'No. Jurnal'], ['key' => 'desc', 'label' => 'Keterangan'],
            ['key' => 'debit', 'label' => 'Debit'] + self::M, ['key' => 'credit', 'label' => 'Kredit'] + self::M, ['key' => 'balance', 'label' => 'Saldo'] + self::M], 'rows' => $rows];
    }

    private function buildJournalList(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $rows = [];
        foreach (Journal::with('lines.account')->whereBetween('date', [$from, $to])->orderBy('date')->orderBy('id')->get() as $j) {
            foreach ($j->lines as $i => $l) {
                $rows[] = ['date' => $i === 0 ? $j->date : '', 'number' => $i === 0 ? $j->number : '', 'desc' => $i === 0 ? $j->description : '', 'account' => $l->account->code.' '.$l->account->name, 'debit' => $l->debit ?: '', 'credit' => $l->credit ?: ''];
            }
        }

        return ['title' => 'Jurnal Umum', 'subtitle' => $this->period($from, $to), 'filters' => ['date'], 'columns' => [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'number', 'label' => 'No. Jurnal'], ['key' => 'desc', 'label' => 'Keterangan'], ['key' => 'account', 'label' => 'Akun'],
            ['key' => 'debit', 'label' => 'Debit'] + self::M, ['key' => 'credit', 'label' => 'Kredit'] + self::M], 'rows' => $rows,
            'totals' => ['desc' => 'TOTAL', 'debit' => array_sum(array_map('floatval', array_column($rows, 'debit'))), 'credit' => array_sum(array_map('floatval', array_column($rows, 'credit')))]];
    }

    private function aging(string $type, string $title): array
    {
        $party = $type === 'sales_invoice' ? 'customer' : 'supplier';
        $rows = Document::with($party)->where('type', $type)->whereIn('status', ['open', 'partial'])->orderBy('due_date')->get()->map(function ($d) use ($party) {
            $late = $d->due_date && $d->due_date->lt(today()) ? (int) $d->due_date->diffInDays(today()) : 0;
            $out = $d->outstanding();

            return ['party' => $d->{$party}?->name, 'number' => $d->number, 'date' => $d->date, 'due' => $d->due_date, 'late' => $late, 'current' => $late <= 0 ? $out : '', 'd30' => $late >= 1 && $late <= 30 ? $out : '',
                'd60' => $late >= 31 && $late <= 60 ? $out : '', 'd90' => $late >= 61 && $late <= 90 ? $out : '', 'd90p' => $late > 90 ? $out : '', 'total' => $out];
        })->all();
        $sum = fn ($k) => array_sum(array_map('floatval', array_column($rows, $k)));

        return ['title' => $title, 'subtitle' => 'Per '.tgl(today()), 'filters' => [], 'columns' => [
            ['key' => 'party', 'label' => $party === 'customer' ? 'Pelanggan' : 'Pemasok'], ['key' => 'number', 'label' => 'No. Faktur'], ['key' => 'date', 'label' => 'Tgl Faktur', 'type' => 'date'], ['key' => 'due', 'label' => 'Jatuh Tempo', 'type' => 'date'],
            ['key' => 'late', 'label' => 'Telat (hari)', 'type' => 'num', 'align' => 'right'], ['key' => 'current', 'label' => 'Belum JT'] + self::M, ['key' => 'd30', 'label' => '1–30'] + self::M, ['key' => 'd60', 'label' => '31–60'] + self::M,
            ['key' => 'd90', 'label' => '61–90'] + self::M, ['key' => 'd90p', 'label' => '> 90'] + self::M, ['key' => 'total', 'label' => 'Total'] + self::M],
            'rows' => $rows, 'totals' => ['party' => 'TOTAL', 'current' => $sum('current'), 'd30' => $sum('d30'), 'd60' => $sum('d60'), 'd90' => $sum('d90'), 'd90p' => $sum('d90p'), 'total' => $sum('total')]];
    }

    private function buildArAging(Request $r): array
    {
        return $this->aging('sales_invoice', 'Umur Piutang Usaha');
    }

    private function buildApAging(Request $r): array
    {
        return $this->aging('purchase_invoice', 'Umur Hutang Usaha');
    }

    private function buildBudget(Request $r): array
    {
        $year = (int) $r->query('year', date('Y'));
        $m1 = (int) $r->query('m1', 1);
        $m2 = (int) $r->query('m2', (int) date('n'));
        $accounts = Account::where('type', 'expense')->where('category', 'opex')->orderBy('code')->get();
        $rows = [];
        foreach ($accounts as $a) {
            $budget = (float) Budget::where('account_id', $a->id)->where('year', $year)->whereBetween('month', [$m1, $m2])->sum('amount');
            $actual = (float) JournalLine::join('journals', 'journals.id', '=', 'journal_lines.journal_id')->where('account_id', $a->id)->whereYear('journals.date', $year)->whereMonth('journals.date', '>=', $m1)->whereMonth('journals.date', '<=', $m2)->sum(DB::raw('debit - credit'));
            if ($budget == 0 && abs($actual) < 0.005) {
                continue;
            }
            $rows[] = ['account' => $a->code.' '.$a->name, 'budget' => $budget, 'actual' => $actual, 'diff' => $budget - $actual, 'pct' => $budget > 0 ? $actual / $budget * 100 : 0];
        }

        return ['title' => 'Anggaran vs Realisasi', 'subtitle' => "Tahun {$year}, bulan {$m1}–{$m2}", 'filters' => ['budget'], 'columns' => [
            ['key' => 'account', 'label' => 'Akun'], ['key' => 'budget', 'label' => 'Anggaran'] + self::M, ['key' => 'actual', 'label' => 'Realisasi'] + self::M, ['key' => 'diff', 'label' => 'Sisa / (Lebih)'] + self::M, ['key' => 'pct', 'label' => 'Terpakai %', 'type' => 'pct', 'align' => 'right']],
            'rows' => $rows, 'totals' => ['account' => 'TOTAL', 'budget' => array_sum(array_column($rows, 'budget')), 'actual' => array_sum(array_column($rows, 'actual')), 'diff' => array_sum(array_column($rows, 'diff'))]];
    }

    private function buildVat(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $out = (float) Document::where('type', 'sales_invoice')->where('status', '!=', 'void')->whereBetween('date', [$from, $to])->sum('tax_total');
        $in = (float) Document::where('type', 'purchase_invoice')->where('status', '!=', 'void')->whereBetween('date', [$from, $to])->sum('tax_total');
        $outBase = (float) Document::where('type', 'sales_invoice')->where('status', '!=', 'void')->whereBetween('date', [$from, $to])->sum('subtotal');
        $inBase = (float) Document::where('type', 'purchase_invoice')->where('status', '!=', 'void')->whereBetween('date', [$from, $to])->sum('subtotal');
        $rows = [
            ['label' => 'PPN Keluaran (faktur penjualan)', 'base' => $outBase, 'vat' => $out],
            ['label' => 'PPN Masukan (faktur pembelian)', 'base' => $inBase, 'vat' => $in],
            ['label' => $out - $in >= 0 ? 'PPN KURANG BAYAR (harus disetor)' : 'PPN LEBIH BAYAR (dapat dikompensasi)', 'base' => '', 'vat' => $out - $in, '_style' => 'grand'],
        ];

        return ['title' => 'Rekap PPN', 'subtitle' => $this->period($from, $to).' · tarif '.setting('tax_rate', 11).'%', 'filters' => ['date'], 'columns' => [
            ['key' => 'label', 'label' => 'Keterangan'], ['key' => 'base', 'label' => 'Dasar Pengenaan Pajak'] + self::M, ['key' => 'vat', 'label' => 'PPN'] + self::M], 'rows' => $rows,
            'note' => 'Rekap bersifat informatif dari faktur di aplikasi; bukan pengganti SPT Masa PPN resmi.'];
    }

    // ================================================================ PENJUALAN

    private function invoiceList(Request $r, string $type, string $title, string $partyKey): array
    {
        [$from, $to] = $this->range($r);
        $docs = Document::with([$partyKey])->where('type', $type)->where('status', '!=', 'void')->whereBetween('date', [$from, $to])
            ->when($r->customer_id, fn ($q, $v) => $q->where('customer_id', $v))->when($r->supplier_id, fn ($q, $v) => $q->where('supplier_id', $v))->orderBy('date')->get();
        $rows = $docs->map(fn ($d) => ['date' => $d->date, 'number' => $d->number, 'party' => $d->{$partyKey}?->name, 'status' => $d->statusLabel(), 'due' => $d->due_date, 'subtotal' => $d->subtotal, 'tax' => $d->tax_total, 'total' => $d->total, 'paid' => $d->paid + $d->credited, 'out' => $d->outstanding()])->all();

        return ['title' => $title, 'subtitle' => $this->period($from, $to), 'filters' => ['date', $partyKey === 'customer' ? 'customer' : 'supplier'], 'columns' => [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'number', 'label' => 'No. Faktur'], ['key' => 'party', 'label' => $partyKey === 'customer' ? 'Pelanggan' : 'Pemasok'], ['key' => 'status', 'label' => 'Status'],
            ['key' => 'due', 'label' => 'Jatuh Tempo', 'type' => 'date'], ['key' => 'subtotal', 'label' => 'Subtotal'] + self::M, ['key' => 'tax', 'label' => 'PPN'] + self::M, ['key' => 'total', 'label' => 'Total'] + self::M,
            ['key' => 'paid', 'label' => 'Dibayar/Retur'] + self::M, ['key' => 'out', 'label' => 'Sisa'] + self::M],
            'rows' => $rows, 'totals' => ['party' => 'TOTAL', 'subtotal' => array_sum(array_column($rows, 'subtotal')), 'tax' => array_sum(array_column($rows, 'tax')), 'total' => array_sum(array_column($rows, 'total')), 'paid' => array_sum(array_column($rows, 'paid')), 'out' => array_sum(array_column($rows, 'out'))]];
    }

    private function buildSalesSummary(Request $r): array
    {
        return $this->invoiceList($r, 'sales_invoice', 'Rekap Faktur Penjualan', 'customer');
    }

    private function buildPurchaseSummary(Request $r): array
    {
        return $this->invoiceList($r, 'purchase_invoice', 'Rekap Faktur Pembelian', 'supplier');
    }

    private function buildSalesByProduct(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $cogs = DB::table('document_items as i')->join('documents as d', 'd.id', '=', 'i.document_id')->where('d.type', 'delivery')->whereBetween('d.date', [$from, $to])->groupBy('i.product_id')->selectRaw('i.product_id, SUM(i.quantity*i.unit_cost) c')->pluck('c', 'product_id');
        $rows = $this->bi->salesByProduct($from, $to, 500)->map(function ($x) use ($cogs) {
            $cost = (float) ($cogs[$x->id] ?? 0);

            return ['sku' => $x->sku, 'name' => $x->name, 'qty' => (float) $x->qty, 'revenue' => (float) $x->revenue, 'cost' => $cost, 'margin' => $x->revenue - $cost, 'pct' => $x->revenue > 0 ? ($x->revenue - $cost) / $x->revenue * 100 : 0];
        })->all();

        return ['title' => 'Penjualan per Produk', 'subtitle' => $this->period($from, $to), 'filters' => ['date'], 'columns' => [
            ['key' => 'sku', 'label' => 'SKU'], ['key' => 'name', 'label' => 'Produk'], ['key' => 'qty', 'label' => 'Qty Terjual', 'type' => 'num', 'align' => 'right'], ['key' => 'revenue', 'label' => 'Omzet'] + self::M,
            ['key' => 'cost', 'label' => 'HPP'] + self::M, ['key' => 'margin', 'label' => 'Laba Kotor'] + self::M, ['key' => 'pct', 'label' => 'Margin %', 'type' => 'pct', 'align' => 'right']],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'qty' => array_sum(array_column($rows, 'qty')), 'revenue' => array_sum(array_column($rows, 'revenue')), 'cost' => array_sum(array_column($rows, 'cost')), 'margin' => array_sum(array_column($rows, 'margin'))]];
    }

    private function buildSalesByCustomer(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $rows = $this->bi->topCustomers($from, $to, 500)->map(fn ($x) => ['name' => $x->name, 'invoices' => (int) $x->invoices, 'revenue' => (float) $x->revenue, 'receivable' => Customer::find($x->id)->receivable()])->all();

        return ['title' => 'Penjualan per Pelanggan', 'subtitle' => $this->period($from, $to), 'filters' => ['date'], 'columns' => [
            ['key' => 'name', 'label' => 'Pelanggan'], ['key' => 'invoices', 'label' => 'Jumlah Faktur', 'type' => 'num', 'align' => 'right'], ['key' => 'revenue', 'label' => 'Omzet'] + self::M, ['key' => 'receivable', 'label' => 'Piutang Saat Ini'] + self::M],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'invoices' => array_sum(array_column($rows, 'invoices')), 'revenue' => array_sum(array_column($rows, 'revenue')), 'receivable' => array_sum(array_column($rows, 'receivable'))]];
    }

    private function buildSalesBacklog(Request $r): array
    {
        $rows = [];
        foreach (Document::with(['customer', 'items'])->where('type', 'sales_order')->whereIn('status', ['approved', 'partial', 'pending'])->orderBy('date')->get() as $d) {
            $ordered = $d->items->sum('quantity');
            $done = $d->items->sum('qty_done');
            $rows[] = ['date' => $d->date, 'number' => $d->number, 'customer' => $d->customer?->name, 'status' => $d->statusLabel(), 'ordered' => $ordered, 'done' => $done, 'left' => $ordered - $done, 'age' => (int) $d->date->diffInDays(today()), 'total' => $d->total];
        }

        return ['title' => 'Backlog Pesanan Penjualan', 'subtitle' => 'Per '.tgl(today()), 'filters' => [], 'columns' => [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'number', 'label' => 'No. SO'], ['key' => 'customer', 'label' => 'Pelanggan'], ['key' => 'status', 'label' => 'Status'],
            ['key' => 'ordered', 'label' => 'Qty Pesan', 'type' => 'num', 'align' => 'right'], ['key' => 'done', 'label' => 'Terkirim', 'type' => 'num', 'align' => 'right'], ['key' => 'left', 'label' => 'Sisa', 'type' => 'num', 'align' => 'right'],
            ['key' => 'age', 'label' => 'Umur (hari)', 'type' => 'num', 'align' => 'right'], ['key' => 'total', 'label' => 'Nilai'] + self::M], 'rows' => $rows, 'totals' => ['customer' => 'TOTAL', 'left' => array_sum(array_column($rows, 'left')), 'total' => array_sum(array_column($rows, 'total'))]];
    }

    private function buildPipeline(Request $r): array
    {
        $rows = \App\Models\Lead::with('owner')->orderByRaw("FIELD(stage,'negotiation','proposal','contacted','new','won','lost')")->orderByDesc('value')->get()
            ->map(fn ($l) => ['name' => $l->name, 'company' => $l->company, 'stage' => $l->stageLabel(), 'source' => \App\Models\Lead::SOURCES[$l->source] ?? $l->source, 'owner' => $l->owner?->name, 'close' => $l->expected_close, 'value' => $l->value, 'prob' => $l->probability, 'weighted' => $l->value * $l->probability / 100])->all();

        return ['title' => 'Pipeline CRM', 'subtitle' => 'Per '.tgl(today()), 'filters' => [], 'columns' => [
            ['key' => 'name', 'label' => 'Kontak'], ['key' => 'company', 'label' => 'Perusahaan'], ['key' => 'stage', 'label' => 'Tahap'], ['key' => 'source', 'label' => 'Sumber'], ['key' => 'owner', 'label' => 'PIC'],
            ['key' => 'close', 'label' => 'Target Closing', 'type' => 'date'], ['key' => 'value', 'label' => 'Nilai'] + self::M, ['key' => 'prob', 'label' => 'Prob. %', 'type' => 'num', 'align' => 'right'], ['key' => 'weighted', 'label' => 'Nilai Tertimbang'] + self::M],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'value' => array_sum(array_column($rows, 'value')), 'weighted' => array_sum(array_column($rows, 'weighted'))]];
    }

    // ================================================================ PENGADAAN

    private function buildPurchaseBySupplier(Request $r): array
    {
        [$from, $to] = $this->range($r, 'year');
        $rows = Supplier::orderBy('name')->get()->map(function ($s) use ($from, $to) {
            $pos = Document::where('type', 'purchase_order')->where('supplier_id', $s->id)->whereBetween('date', [$from, $to])->whereNotIn('status', ['cancelled', 'rejected']);
            $bills = Document::where('type', 'purchase_invoice')->where('supplier_id', $s->id)->where('status', '!=', 'void')->whereBetween('date', [$from, $to]);

            return ['name' => $s->name, 'rating' => $s->rating, 'pos' => (clone $pos)->count(), 'ordered' => (float) (clone $pos)->sum('total'), 'billed' => (float) (clone $bills)->sum('total'), 'payable' => $s->payable()];
        })->filter(fn ($x) => $x['pos'] > 0 || $x['payable'] > 0)->sortByDesc('billed')->values()->all();

        return ['title' => 'Pembelian per Pemasok', 'subtitle' => $this->period($from, $to), 'filters' => ['date'], 'columns' => [
            ['key' => 'name', 'label' => 'Pemasok'], ['key' => 'rating', 'label' => 'Rating', 'type' => 'num', 'align' => 'right'], ['key' => 'pos', 'label' => 'Jumlah PO', 'type' => 'num', 'align' => 'right'],
            ['key' => 'ordered', 'label' => 'Nilai PO'] + self::M, ['key' => 'billed', 'label' => 'Nilai Faktur'] + self::M, ['key' => 'payable', 'label' => 'Hutang Saat Ini'] + self::M],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'pos' => array_sum(array_column($rows, 'pos')), 'ordered' => array_sum(array_column($rows, 'ordered')), 'billed' => array_sum(array_column($rows, 'billed')), 'payable' => array_sum(array_column($rows, 'payable'))]];
    }

    private function buildPoOutstanding(Request $r): array
    {
        $rows = [];
        foreach (Document::with(['supplier', 'items'])->where('type', 'purchase_order')->whereIn('status', ['approved', 'partial', 'pending'])->orderBy('date')->get() as $d) {
            $ordered = $d->items->sum('quantity');
            $done = $d->items->sum('qty_done');
            $rows[] = ['date' => $d->date, 'number' => $d->number, 'supplier' => $d->supplier?->name, 'status' => $d->statusLabel(), 'ordered' => $ordered, 'done' => $done, 'left' => $ordered - $done, 'age' => (int) $d->date->diffInDays(today()), 'total' => $d->total];
        }

        return ['title' => 'PO Belum Diterima', 'subtitle' => 'Per '.tgl(today()), 'filters' => [], 'columns' => [
            ['key' => 'date', 'label' => 'Tanggal', 'type' => 'date'], ['key' => 'number', 'label' => 'No. PO'], ['key' => 'supplier', 'label' => 'Pemasok'], ['key' => 'status', 'label' => 'Status'],
            ['key' => 'ordered', 'label' => 'Qty Pesan', 'type' => 'num', 'align' => 'right'], ['key' => 'done', 'label' => 'Diterima', 'type' => 'num', 'align' => 'right'], ['key' => 'left', 'label' => 'Sisa', 'type' => 'num', 'align' => 'right'],
            ['key' => 'age', 'label' => 'Umur (hari)', 'type' => 'num', 'align' => 'right'], ['key' => 'total', 'label' => 'Nilai'] + self::M], 'rows' => $rows, 'totals' => ['supplier' => 'TOTAL', 'left' => array_sum(array_column($rows, 'left')), 'total' => array_sum(array_column($rows, 'total'))]];
    }

    // ================================================================ PERSEDIAAN

    private function buildStockPosition(Request $r): array
    {
        $wh = $r->query('warehouse_id');
        $rows = Product::with(['category', 'unit', 'stocks'])->where('type', 'goods')->where('is_active', true)->when($r->category_id, fn ($q, $v) => $q->where('category_id', $v))->orderBy('name')->get()
            ->map(function ($p) use ($wh) {
                $s = (float) ($wh ? $p->stocks->where('warehouse_id', (int) $wh)->sum('quantity') : $p->stocks->sum('quantity'));

                return ['sku' => $p->sku, 'name' => $p->name, 'category' => $p->category?->name ?? '-', 'unit' => $p->unit?->short ?? '-', 'stock' => $s, 'min' => $p->min_stock,
                    'status' => $s <= 0 ? 'Habis' : ($s <= $p->min_stock ? 'Menipis' : 'Aman'), 'cost' => $p->avg_cost, 'value' => $s * $p->avg_cost];
            })->when($r->status, fn ($c, $s) => $c->filter(fn ($x) => ['low' => 'Menipis', 'out' => 'Habis', 'ok' => 'Aman'][$s] === $x['status']))->values()->all();

        return ['title' => 'Posisi Stok', 'subtitle' => $this->subtitle($wh ? 'Gudang: '.Warehouse::find($wh)?->name : 'Semua gudang', $r->category_id ? 'Kategori: '.Category::find($r->category_id)?->name : null), 'filters' => ['warehouse', 'category', 'stockstatus'],
            'columns' => [['key' => 'sku', 'label' => 'SKU'], ['key' => 'name', 'label' => 'Produk'], ['key' => 'category', 'label' => 'Kategori'], ['key' => 'unit', 'label' => 'Satuan'], ['key' => 'stock', 'label' => 'Stok', 'type' => 'num', 'align' => 'right'],
                ['key' => 'min', 'label' => 'Min', 'type' => 'num', 'align' => 'right'], ['key' => 'status', 'label' => 'Status', 'type' => 'status'], ['key' => 'cost', 'label' => 'Biaya Rata-rata'] + self::M, ['key' => 'value', 'label' => 'Nilai Stok'] + self::M],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'stock' => array_sum(array_column($rows, 'stock')), 'value' => array_sum(array_column($rows, 'value'))]];
    }

    private function buildInventoryValuation(Request $r): array
    {
        $wh = $r->query('warehouse_id');
        $rows = DB::table('stocks')->join('products', 'products.id', '=', 'stocks.product_id')->leftJoin('categories', 'categories.id', '=', 'products.category_id')
            ->when($wh, fn ($q, $v) => $q->where('stocks.warehouse_id', $v))
            ->selectRaw("COALESCE(categories.name,'Tanpa Kategori') category, COUNT(DISTINCT products.id) items, SUM(stocks.quantity) units, SUM(stocks.quantity*products.avg_cost) cost, SUM(stocks.quantity*products.sell_price) retail")
            ->groupBy('category')->orderByDesc('cost')->get()->map(fn ($x) => ['category' => $x->category, 'items' => (int) $x->items, 'units' => (float) $x->units, 'cost' => (float) $x->cost, 'retail' => (float) $x->retail, 'margin' => $x->retail - $x->cost, 'pct' => $x->cost > 0 ? ($x->retail - $x->cost) / $x->cost * 100 : 0])->all();

        return ['title' => 'Nilai Persediaan', 'subtitle' => $wh ? 'Gudang: '.Warehouse::find($wh)?->name : 'Semua gudang', 'filters' => ['warehouse'], 'columns' => [
            ['key' => 'category', 'label' => 'Kategori'], ['key' => 'items', 'label' => 'Jenis', 'type' => 'num', 'align' => 'right'], ['key' => 'units', 'label' => 'Total Unit', 'type' => 'num', 'align' => 'right'], ['key' => 'cost', 'label' => 'Nilai (Biaya Rata-rata)'] + self::M,
            ['key' => 'retail', 'label' => 'Potensi Jual'] + self::M, ['key' => 'margin', 'label' => 'Potensi Margin'] + self::M, ['key' => 'pct', 'label' => 'Margin %', 'type' => 'pct', 'align' => 'right']],
            'rows' => $rows, 'totals' => ['category' => 'TOTAL', 'items' => array_sum(array_column($rows, 'items')), 'units' => array_sum(array_column($rows, 'units')), 'cost' => array_sum(array_column($rows, 'cost')), 'retail' => array_sum(array_column($rows, 'retail')), 'margin' => array_sum(array_column($rows, 'margin'))],
            'note' => 'Nilai persediaan ini sama dengan saldo akun 1-1400 pada neraca (metode biaya rata-rata bergerak).'];
    }

    private function buildStockMutation(Request $r): array
    {
        [$from, $to] = $this->range($r);
        $wh = $r->query('warehouse_id');
        $mv = StockMovement::when($wh, fn ($q, $v) => $q->where('warehouse_id', $v))->selectRaw('product_id,
            SUM(CASE WHEN moved_on < ? THEN quantity ELSE 0 END) opening, SUM(CASE WHEN moved_on BETWEEN ? AND ? AND quantity > 0 THEN quantity ELSE 0 END) qin,
            SUM(CASE WHEN moved_on BETWEEN ? AND ? AND quantity < 0 THEN -quantity ELSE 0 END) qout', [$from, $from, $to, $from, $to])->groupBy('product_id')->get()->keyBy('product_id');
        $rows = Product::with('unit')->where('type', 'goods')->orderBy('name')->get()->map(function ($p) use ($mv) {
            $m = $mv->get($p->id);
            $o = (float) ($m->opening ?? 0);
            $i = (float) ($m->qin ?? 0);
            $x = (float) ($m->qout ?? 0);

            return ['sku' => $p->sku, 'name' => $p->name, 'unit' => $p->unit?->short, 'opening' => $o, 'in' => $i, 'out' => $x, 'closing' => $o + $i - $x];
        })->filter(fn ($x) => $x['opening'] || $x['in'] || $x['out'])->values()->all();

        return ['title' => 'Mutasi Stok', 'subtitle' => $this->subtitle($wh ? 'Gudang: '.Warehouse::find($wh)?->name : 'Semua gudang', $this->period($from, $to)), 'filters' => ['date', 'warehouse'], 'columns' => [
            ['key' => 'sku', 'label' => 'SKU'], ['key' => 'name', 'label' => 'Produk'], ['key' => 'unit', 'label' => 'Satuan'], ['key' => 'opening', 'label' => 'Stok Awal', 'type' => 'num', 'align' => 'right'],
            ['key' => 'in', 'label' => 'Masuk', 'type' => 'num', 'align' => 'right'], ['key' => 'out', 'label' => 'Keluar', 'type' => 'num', 'align' => 'right'], ['key' => 'closing', 'label' => 'Stok Akhir', 'type' => 'num', 'align' => 'right']],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'opening' => array_sum(array_column($rows, 'opening')), 'in' => array_sum(array_column($rows, 'in')), 'out' => array_sum(array_column($rows, 'out')), 'closing' => array_sum(array_column($rows, 'closing'))]];
    }

    private function buildLowStock(Request $r): array
    {
        $rows = $this->bi->lowStock()->load(['category', 'unit'])->map(function ($p) {
            $s = $p->totalStock();
            $suggest = max(0, ceil($p->min_stock * 3 - $s));

            return ['sku' => $p->sku, 'name' => $p->name, 'category' => $p->category?->name, 'unit' => $p->unit?->short, 'stock' => $s, 'min' => $p->min_stock, 'status' => $s <= 0 ? 'Habis' : 'Menipis', 'suggest' => $suggest, 'est' => $suggest * $p->buy_price];
        })->values()->all();

        return ['title' => 'Stok Menipis & Habis', 'subtitle' => 'Per '.tgl(today()).' — saran pembelian = 3× stok minimum dikurangi stok saat ini', 'filters' => [], 'columns' => [
            ['key' => 'sku', 'label' => 'SKU'], ['key' => 'name', 'label' => 'Produk'], ['key' => 'category', 'label' => 'Kategori'], ['key' => 'unit', 'label' => 'Satuan'], ['key' => 'stock', 'label' => 'Stok', 'type' => 'num', 'align' => 'right'],
            ['key' => 'min', 'label' => 'Min', 'type' => 'num', 'align' => 'right'], ['key' => 'status', 'label' => 'Status', 'type' => 'status'], ['key' => 'suggest', 'label' => 'Saran Beli', 'type' => 'num', 'align' => 'right'], ['key' => 'est', 'label' => 'Estimasi Biaya'] + self::M],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'suggest' => array_sum(array_column($rows, 'suggest')), 'est' => array_sum(array_column($rows, 'est'))]];
    }

    // ================================================================ SDM

    private function buildEmployees(Request $r): array
    {
        $rows = Employee::with(['department', 'position'])->when($r->department_id, fn ($q, $v) => $q->where('department_id', $v))->orderBy('code')->get()
            ->map(fn ($e) => ['code' => $e->code, 'name' => $e->name, 'dept' => $e->department?->name, 'pos' => $e->position?->name, 'status' => $e->statusLabel(), 'join' => $e->join_date, 'basic' => $e->basic_salary, 'allowance' => $e->allowanceTotal(), 'total' => $e->basic_salary + $e->allowanceTotal()])->all();

        return ['title' => 'Daftar Karyawan', 'subtitle' => 'Per '.tgl(today()), 'filters' => ['department'], 'columns' => [
            ['key' => 'code', 'label' => 'Kode'], ['key' => 'name', 'label' => 'Nama'], ['key' => 'dept', 'label' => 'Departemen'], ['key' => 'pos', 'label' => 'Jabatan'], ['key' => 'status', 'label' => 'Status'], ['key' => 'join', 'label' => 'Bergabung', 'type' => 'date'],
            ['key' => 'basic', 'label' => 'Gaji Pokok'] + self::M, ['key' => 'allowance', 'label' => 'Tunjangan'] + self::M, ['key' => 'total', 'label' => 'Total'] + self::M],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'basic' => array_sum(array_column($rows, 'basic')), 'allowance' => array_sum(array_column($rows, 'allowance')), 'total' => array_sum(array_column($rows, 'total'))]];
    }

    private function buildAttendanceMonthly(Request $r): array
    {
        $month = $r->query('month', now()->format('Y-m'));
        $att = Attendance::where('date', 'like', $month.'%')->get()->groupBy('employee_id');
        $rows = Employee::with('department')->where('is_active', true)->when($r->department_id, fn ($q, $v) => $q->where('department_id', $v))->orderBy('code')->get()->map(function ($e) use ($att) {
            $g = $att->get($e->id, collect());

            return ['code' => $e->code, 'name' => $e->name, 'dept' => $e->department?->name, 'present' => $g->whereIn('status', ['present', 'late'])->count(), 'late' => $g->where('status', 'late')->count(), 'late_min' => $g->sum('late_minutes'),
                'leave' => $g->where('status', 'leave')->count(), 'sick' => $g->where('status', 'sick')->count(), 'permit' => $g->where('status', 'permit')->count(), 'absent' => $g->where('status', 'absent')->count(), 'ot' => round($g->sum('overtime_minutes') / 60, 1)];
        })->all();

        return ['title' => 'Rekap Absensi Bulanan', 'subtitle' => 'Periode '.tgl($month.'-01', 'F Y'), 'filters' => ['month', 'department'], 'columns' => [
            ['key' => 'code', 'label' => 'Kode'], ['key' => 'name', 'label' => 'Nama'], ['key' => 'dept', 'label' => 'Departemen'], ['key' => 'present', 'label' => 'Hadir', 'type' => 'num', 'align' => 'right'], ['key' => 'late', 'label' => 'Terlambat', 'type' => 'num', 'align' => 'right'],
            ['key' => 'late_min', 'label' => 'Menit Telat', 'type' => 'num', 'align' => 'right'], ['key' => 'leave', 'label' => 'Cuti', 'type' => 'num', 'align' => 'right'], ['key' => 'sick', 'label' => 'Sakit', 'type' => 'num', 'align' => 'right'],
            ['key' => 'permit', 'label' => 'Izin', 'type' => 'num', 'align' => 'right'], ['key' => 'absent', 'label' => 'Alpa', 'type' => 'num', 'align' => 'right'], ['key' => 'ot', 'label' => 'Lembur (jam)', 'type' => 'num', 'align' => 'right']],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'present' => array_sum(array_column($rows, 'present')), 'late' => array_sum(array_column($rows, 'late')), 'absent' => array_sum(array_column($rows, 'absent')), 'ot' => array_sum(array_column($rows, 'ot'))]];
    }

    private function buildLeaveSummary(Request $r): array
    {
        $year = (int) $r->query('year', date('Y'));
        $rows = Employee::with('department')->where('is_active', true)->orderBy('code')->get()->map(function ($e) use ($year) {
            $l = Leave::where('employee_id', $e->id)->where('status', 'approved')->whereYear('from_date', $year)->get();

            return ['code' => $e->code, 'name' => $e->name, 'dept' => $e->department?->name, 'quota' => $e->leave_quota, 'used' => $l->where('type', 'annual')->sum('days'), 'left' => $e->leaveBalance($year), 'sick' => $l->where('type', 'sick')->sum('days'),
                'other' => $l->whereNotIn('type', ['annual', 'sick'])->sum('days'), 'pending' => Leave::where('employee_id', $e->id)->where('status', 'pending')->count()];
        })->all();

        return ['title' => 'Rekap Cuti', 'subtitle' => "Tahun {$year}", 'filters' => ['year'], 'columns' => [
            ['key' => 'code', 'label' => 'Kode'], ['key' => 'name', 'label' => 'Nama'], ['key' => 'dept', 'label' => 'Departemen'], ['key' => 'quota', 'label' => 'Jatah', 'type' => 'num', 'align' => 'right'], ['key' => 'used', 'label' => 'Terpakai', 'type' => 'num', 'align' => 'right'],
            ['key' => 'left', 'label' => 'Sisa', 'type' => 'num', 'align' => 'right'], ['key' => 'sick', 'label' => 'Sakit', 'type' => 'num', 'align' => 'right'], ['key' => 'other', 'label' => 'Lainnya', 'type' => 'num', 'align' => 'right'], ['key' => 'pending', 'label' => 'Menunggu', 'type' => 'num', 'align' => 'right']], 'rows' => $rows];
    }

    private function buildPayrollSummary(Request $r): array
    {
        $run = $r->query('period') ? PayrollRun::where('period', $r->query('period'))->first() : PayrollRun::orderByDesc('period')->first();
        $rows = [];
        if ($run) {
            $rows = $run->payslips()->with('employee.department')->get()->sortBy(fn ($p) => $p->employee->code)->map(fn ($p) => ['code' => $p->employee->code, 'name' => $p->employee->name, 'dept' => $p->employee->department?->name, 'basic' => $p->basic, 'allowance' => $p->allowance,
                'overtime' => $p->overtime + $p->bonus, 'gross' => $p->gross, 'bpjs' => $p->bpjs_health + $p->bpjs_labor, 'tax' => $p->tax, 'absence' => $p->absence_deduction, 'net' => $p->net])->values()->all();
        }

        return ['title' => 'Rekap Payroll', 'subtitle' => $run ? $run->periodLabel().' · '.$run->number.' · '.$run->statusLabel() : 'Belum ada payroll', 'filters' => ['period'], 'columns' => [
            ['key' => 'code', 'label' => 'Kode'], ['key' => 'name', 'label' => 'Nama'], ['key' => 'dept', 'label' => 'Departemen'], ['key' => 'basic', 'label' => 'Gaji Pokok'] + self::M, ['key' => 'allowance', 'label' => 'Tunjangan'] + self::M,
            ['key' => 'overtime', 'label' => 'Lembur+Bonus'] + self::M, ['key' => 'gross', 'label' => 'Bruto'] + self::M, ['key' => 'bpjs', 'label' => 'BPJS'] + self::M, ['key' => 'tax', 'label' => 'PPh 21'] + self::M,
            ['key' => 'absence', 'label' => 'Pot. Absen'] + self::M, ['key' => 'net', 'label' => 'Gaji Bersih'] + self::M],
            'rows' => $rows, 'totals' => ['name' => 'TOTAL', 'basic' => array_sum(array_column($rows, 'basic')), 'allowance' => array_sum(array_column($rows, 'allowance')), 'overtime' => array_sum(array_column($rows, 'overtime')), 'gross' => array_sum(array_column($rows, 'gross')),
                'bpjs' => array_sum(array_column($rows, 'bpjs')), 'tax' => array_sum(array_column($rows, 'tax')), 'absence' => array_sum(array_column($rows, 'absence')), 'net' => array_sum(array_column($rows, 'net'))],
            'runs' => PayrollRun::orderByDesc('period')->pluck('period')->all()];
    }
}
