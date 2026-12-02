<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Document;
use App\Models\Employee;
use App\Models\Lead;
use App\Models\Product;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Perhitungan angka bisnis untuk dasbor, analitik, dan laporan (semua dihitung langsung dari data transaksi = real-time). */
class BiService
{
    public function __construct(private AccountingService $acc) {}

    /** Laba rugi ringkas untuk satu periode. */
    public function pnl(string $from, string $to): array
    {
        $bal = $this->acc->balances($from, $to, ['revenue', 'expense']);
        $sum = fn (string $type, ?string $cat = null) => (float) $bal->filter(fn ($b) => $b->account->type === $type && (! $cat || $b->account->category === $cat))->sum('balance');
        $revenue = $sum('revenue', 'sales');
        $other = $sum('revenue', 'other_income');
        $cogs = $sum('expense', 'cogs');
        $opex = $sum('expense', 'opex');

        return ['revenue' => $revenue, 'other_income' => $other, 'cogs' => $cogs, 'gross' => $revenue - $cogs, 'opex' => $opex, 'net' => $revenue + $other - $cogs - $opex];
    }

    public function cashBalance(): float
    {
        return (float) Account::where('is_cash', true)->where('is_active', true)->get()->sum(fn ($a) => $this->acc->accountBalance($a->id));
    }

    public function receivable(): float
    {
        return (float) Document::where('type', 'sales_invoice')->whereIn('status', ['open', 'partial'])->selectRaw('COALESCE(SUM(total-paid-credited),0) s')->value('s');
    }

    public function payable(): float
    {
        return (float) Document::where('type', 'purchase_invoice')->whereIn('status', ['open', 'partial'])->selectRaw('COALESCE(SUM(total-paid-credited),0) s')->value('s');
    }

    public function overdue(string $type): array
    {
        $r = Document::where('type', $type)->whereIn('status', ['open', 'partial'])->whereDate('due_date', '<', today())
            ->selectRaw('COUNT(*) n, COALESCE(SUM(total-paid-credited),0) s')->first();

        return ['count' => (int) $r->n, 'amount' => (float) $r->s];
    }

    public function inventoryValue(): float
    {
        return (float) DB::table('stocks')->join('products', 'products.id', '=', 'stocks.product_id')->selectRaw('COALESCE(SUM(stocks.quantity * products.avg_cost),0) v')->value('v');
    }

    public function lowStock()
    {
        return Product::where('type', 'goods')->where('is_active', true)->withTotals()->get()->filter(fn ($p) => $p->totalStock() <= $p->min_stock)->sortBy(fn ($p) => $p->totalStock())->values();
    }

    /** Penjualan bersih (sebelum pajak) dari faktur per bulan, beserta biaya & laba dari jurnal. */
    public function monthlySeries(int $months = 6): array
    {
        $labels = $sales = $profit = $expense = $purchases = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $from = $m->toDateString();
            $to = $m->copy()->endOfMonth()->toDateString();
            $p = $this->pnl($from, $to);
            $labels[] = $m->locale('id')->translatedFormat('M y');
            $sales[] = round($p['revenue']);
            $expense[] = round($p['cogs'] + $p['opex']);
            $profit[] = round($p['net']);
            $purchases[] = round((float) Document::where('type', 'goods_receipt')->whereBetween('date', [$from, $to])->sum('subtotal'));
        }

        return ['labels' => $labels, 'sales' => $sales, 'expense' => $expense, 'profit' => $profit, 'purchases' => $purchases];
    }

    public function cashFlowSeries(int $months = 6): array
    {
        $cashIds = Account::where('is_cash', true)->pluck('id');
        $labels = $in = $out = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $m = now()->startOfMonth()->subMonths($i);
            $r = DB::table('journal_lines')->join('journals', 'journals.id', '=', 'journal_lines.journal_id')->whereIn('account_id', $cashIds)
                ->whereBetween('journals.date', [$m->toDateString(), $m->copy()->endOfMonth()->toDateString()])
                ->selectRaw('COALESCE(SUM(debit),0) d, COALESCE(SUM(credit),0) c')->first();
            $labels[] = $m->locale('id')->translatedFormat('M y');
            $in[] = round((float) $r->d);
            $out[] = round((float) $r->c);
        }

        return ['labels' => $labels, 'in' => $in, 'out' => $out];
    }

    public function agingBuckets(string $type): array
    {
        $b = ['Belum jatuh tempo' => 0.0, '1–30 hari' => 0.0, '31–60 hari' => 0.0, '61–90 hari' => 0.0, '> 90 hari' => 0.0];
        foreach (Document::where('type', $type)->whereIn('status', ['open', 'partial'])->get() as $d) {
            $late = $d->due_date && $d->due_date->lt(today()) ? (int) $d->due_date->diffInDays(today()) : 0;
            $k = $late <= 0 ? 'Belum jatuh tempo' : ($late <= 30 ? '1–30 hari' : ($late <= 60 ? '31–60 hari' : ($late <= 90 ? '61–90 hari' : '> 90 hari')));
            $b[$k] += $d->outstanding();
        }

        return $b;
    }

    /** Penjualan per produk dari faktur (periode tertentu). */
    public function salesByProduct(string $from, string $to, int $limit = 10)
    {
        return DB::table('document_items as i')->join('documents as d', 'd.id', '=', 'i.document_id')->join('products as p', 'p.id', '=', 'i.product_id')
            ->where('d.type', 'sales_invoice')->where('d.status', '!=', 'void')->whereBetween('d.date', [$from, $to])
            ->groupBy('p.id', 'p.sku', 'p.name', 'p.category_id')
            ->selectRaw('p.id, p.sku, p.name, p.category_id, SUM(i.quantity - i.qty_returned) qty, SUM(i.line_total) revenue')
            ->orderByDesc('revenue')->limit($limit)->get();
    }

    public function salesByCategory(string $from, string $to)
    {
        return DB::table('document_items as i')->join('documents as d', 'd.id', '=', 'i.document_id')->join('products as p', 'p.id', '=', 'i.product_id')
            ->leftJoin('categories as c', 'c.id', '=', 'p.category_id')
            ->where('d.type', 'sales_invoice')->where('d.status', '!=', 'void')->whereBetween('d.date', [$from, $to])
            ->groupBy('c.name')->selectRaw("COALESCE(c.name,'Tanpa Kategori') name, SUM(i.line_total) value")->orderByDesc('value')->get();
    }

    public function topCustomers(string $from, string $to, int $limit = 8)
    {
        return Document::join('customers as c', 'c.id', '=', 'documents.customer_id')->where('documents.type', 'sales_invoice')->where('documents.status', '!=', 'void')
            ->whereBetween('documents.date', [$from, $to])->groupBy('c.id', 'c.name')->selectRaw('c.id, c.name, COUNT(*) invoices, SUM(documents.subtotal) revenue')
            ->orderByDesc('revenue')->limit($limit)->get();
    }

    public function salesBySalesperson(string $from, string $to)
    {
        return Document::join('customers as c', 'c.id', '=', 'documents.customer_id')->leftJoin('users as u', 'u.id', '=', 'c.sales_user_id')
            ->where('documents.type', 'sales_invoice')->where('documents.status', '!=', 'void')->whereBetween('documents.date', [$from, $to])
            ->groupBy('u.name')->selectRaw("COALESCE(u.name,'Tanpa Sales') name, COUNT(*) invoices, SUM(documents.subtotal) revenue")->orderByDesc('revenue')->get();
    }

    public function pipeline(): array
    {
        $leads = Lead::all()->groupBy('stage');
        $out = [];
        foreach (Lead::STAGES as $key => $meta) {
            $g = $leads->get($key, collect());
            $out[] = ['stage' => $key, 'label' => $meta[0], 'count' => $g->count(), 'value' => (float) $g->sum('value')];
        }

        return $out;
    }

    public function headcountByDepartment()
    {
        return Employee::where('is_active', true)->join('departments as d', 'd.id', '=', 'employees.department_id')->groupBy('d.name')->selectRaw('d.name, COUNT(*) n')->orderByDesc('n')->get();
    }

    public function pendingApprovals(\App\Models\User $user): array
    {
        $out = [];
        $count = fn (array $types) => Document::whereIn('type', $types)->where('status', 'pending')->count();
        if ($user->can('purchasing.approve') && ($n = $count(['purchase_request', 'purchase_order']))) {
            $out[] = ['label' => 'PR / PO menunggu persetujuan', 'count' => $n, 'icon' => 'shopping-bag', 'tone' => 'indigo', 'url' => route('documents.index', ['slug' => 'purchase-orders', 'status' => 'pending'])];
        }
        if ($user->can('sales.approve') && ($n = $count(['sales_order']))) {
            $out[] = ['label' => 'Pesanan tertahan limit kredit', 'count' => $n, 'icon' => 'shield-check', 'tone' => 'amber', 'url' => route('documents.index', ['slug' => 'sales-orders', 'status' => 'pending'])];
        }
        if ($user->can('inventory.approve') && ($n = $count(['adjustment']))) {
            $out[] = ['label' => 'Stok opname menunggu', 'count' => $n, 'icon' => 'clipboard-check', 'tone' => 'sky', 'url' => route('documents.index', ['slug' => 'adjustments', 'status' => 'pending'])];
        }
        if ($user->can('leaves.approve') && ($n = \App\Models\Leave::where('status', 'pending')->count())) {
            $out[] = ['label' => 'Pengajuan cuti menunggu', 'count' => $n, 'icon' => 'clock', 'tone' => 'pink', 'url' => route('hr.leaves.index', ['status' => 'pending'])];
        }

        return $out;
    }

    /** Angka KPI utama untuk pembaruan real-time (kunci => nilai). */
    public function kpis(\App\Models\User $user): array
    {
        $k = [];
        $monthStart = now()->startOfMonth()->toDateString();
        $today = now()->toDateString();
        if ($user->can('finance.view')) {
            $pnl = $this->pnl($monthStart, $today);
            $k += ['cash' => $this->cashBalance(), 'receivable' => $this->receivable(), 'payable' => $this->payable(), 'revenue_mtd' => $pnl['revenue'], 'net_mtd' => $pnl['net']];
        }
        if ($user->can('inventory.view')) {
            $k += ['inventory' => $this->inventoryValue(), 'low_stock' => $this->lowStock()->count()];
        }
        if ($user->can('sales.view')) {
            $k += ['so_open' => Document::where('type', 'sales_order')->whereIn('status', ['approved', 'partial'])->count()];
        }
        if ($user->can('purchasing.view')) {
            $k += ['po_open' => Document::where('type', 'purchase_order')->whereIn('status', ['approved', 'partial'])->count()];
        }

        return $k;
    }
}
