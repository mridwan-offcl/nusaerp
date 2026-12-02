<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\BiService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Dasbor analitik / business intelligence dengan pembanding periode dan drill-down. */
class AnalyticsController extends Controller
{
    public const RANGES = ['this_month' => 'Bulan ini', 'last_month' => 'Bulan lalu', 'last_30' => '30 hari terakhir', 'last_90' => '90 hari terakhir', 'ytd' => 'Tahun berjalan', 'custom' => 'Kustom'];

    public function __construct(private BiService $bi) {}

    public function index(Request $request)
    {
        $range = $request->query('range', 'last_90');
        [$from, $to] = $this->resolve($range, $request);
        $days = Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1;
        $prevTo = Carbon::parse($from)->subDay()->toDateString();
        $prevFrom = Carbon::parse($prevTo)->subDays($days - 1)->toDateString();
        $user = $request->user();

        $cur = $this->bi->pnl($from, $to);
        $prev = $this->bi->pnl($prevFrom, $prevTo);
        $inv = Document::where('type', 'sales_invoice')->where('status', '!=', 'void');
        $orders = Document::where('type', 'sales_order')->whereNotIn('status', ['cancelled', 'rejected']);
        $ordersCur = (clone $orders)->whereBetween('date', [$from, $to])->count();
        $ordersPrev = (clone $orders)->whereBetween('date', [$prevFrom, $prevTo])->count();
        $revCur = (float) (clone $inv)->whereBetween('date', [$from, $to])->sum('subtotal');
        $revPrev = (float) (clone $inv)->whereBetween('date', [$prevFrom, $prevTo])->sum('subtotal');
        $invCount = (clone $inv)->whereBetween('date', [$from, $to])->count();

        // tren penjualan harian / bulanan
        $monthly = $days > 62;
        $trend = (clone $inv)->whereBetween('date', [$from, $to])
            ->selectRaw($monthly ? "DATE_FORMAT(date,'%Y-%m') k, SUM(subtotal) v" : "DATE_FORMAT(date,'%Y-%m-%d') k, SUM(subtotal) v")->groupBy('k')->orderBy('k')->pluck('v', 'k');
        $labels = [];
        $values = [];
        if ($monthly) {
            for ($m = Carbon::parse($from)->startOfMonth(); $m->lte(Carbon::parse($to)); $m->addMonth()) {
                $labels[] = $m->locale('id')->translatedFormat('M y');
                $values[] = round((float) ($trend[$m->format('Y-m')] ?? 0));
            }
        } else {
            for ($dte = Carbon::parse($from); $dte->lte(Carbon::parse($to)); $dte->addDay()) {
                $labels[] = $dte->format('d/m');
                $values[] = round((float) ($trend[$dte->format('Y-m-d')] ?? 0));
            }
        }

        // laba kotor per produk (pendapatan faktur - HPP dari surat jalan)
        $cogs = DB::table('document_items as i')->join('documents as d', 'd.id', '=', 'i.document_id')->where('d.type', 'delivery')->whereBetween('d.date', [$from, $to])
            ->groupBy('i.product_id')->selectRaw('i.product_id, SUM(i.quantity * i.unit_cost) cost')->pluck('cost', 'product_id');
        $products = $this->bi->salesByProduct($from, $to, 12)->map(function ($r) use ($cogs) {
            $r->cost = (float) ($cogs[$r->id] ?? 0);
            $r->margin = $r->revenue - $r->cost;
            $r->margin_pct = $r->revenue > 0 ? $r->margin / $r->revenue * 100 : 0;

            return $r;
        });

        // analisis ABC persediaan
        $stock = Product::where('type', 'goods')->withTotals()->get()->map(fn ($p) => ['name' => $p->name, 'sku' => $p->sku, 'qty' => $p->totalStock(), 'value' => $p->totalStock() * $p->avg_cost])->sortByDesc('value')->values();
        $totalValue = max(1, $stock->sum('value'));
        $acc = 0;
        $abc = $stock->map(function ($r) use (&$acc, $totalValue) {
            $acc += $r['value'];
            $pct = $acc / $totalValue * 100;
            $r['class'] = $pct <= 80 ? 'A' : ($pct <= 95 ? 'B' : 'C');
            $r['share'] = $r['value'] / $totalValue * 100;

            return $r;
        });
        $inventory = $this->bi->inventoryValue();
        $turnover = $inventory > 0 ? $cur['cogs'] / $inventory * (365 / max(1, $days)) : 0;

        // kinerja pemasok
        $suppliers = Supplier::all()->map(function ($s) use ($from, $to) {
            $pos = Document::where('type', 'purchase_order')->where('supplier_id', $s->id)->whereBetween('date', [$from, $to])->whereNotIn('status', ['cancelled', 'rejected']);
            $lead = DB::table('documents as g')->join('documents as p', 'p.id', '=', 'g.parent_id')->where('g.type', 'goods_receipt')->where('p.supplier_id', $s->id)
                ->whereBetween('p.date', [$from, $to])->selectRaw('AVG(DATEDIFF(g.date, p.date)) lead')->value('lead');

            return ['supplier' => $s, 'orders' => (clone $pos)->count(), 'value' => (float) (clone $pos)->sum('total'), 'lead' => $lead === null ? null : round((float) $lead, 1), 'payable' => $s->payable()];
        })->filter(fn ($r) => $r['orders'] > 0)->sortByDesc('value')->values();

        return view('analytics.index', [
            'range' => $range, 'ranges' => self::RANGES, 'from' => $from, 'to' => $to, 'prevFrom' => $prevFrom, 'prevTo' => $prevTo,
            'cur' => $cur, 'prev' => $prev, 'rev' => ['cur' => $revCur, 'prev' => $revPrev], 'orders' => ['cur' => $ordersCur, 'prev' => $ordersPrev], 'invCount' => $invCount,
            'avgInvoice' => $invCount ? $revCur / $invCount : 0, 'trend' => ['labels' => $labels, 'values' => $values, 'monthly' => $monthly],
            'products' => $products, 'byCategory' => $this->bi->salesByCategory($from, $to), 'customers' => $this->bi->topCustomers($from, $to), 'salespeople' => $this->bi->salesBySalesperson($from, $to),
            'abc' => $abc, 'abcSummary' => ['A' => $abc->where('class', 'A')->count(), 'B' => $abc->where('class', 'B')->count(), 'C' => $abc->where('class', 'C')->count()],
            'turnover' => $turnover, 'inventory' => $inventory, 'suppliers' => $suppliers, 'pipeline' => $this->bi->pipeline(),
            'aging' => $this->bi->agingBuckets('sales_invoice'), 'agingAp' => $this->bi->agingBuckets('purchase_invoice'),
            'series' => $this->bi->monthlySeries(6), 'cashflow' => $this->bi->cashFlowSeries(6),
        ]);
    }

    private function resolve(string $range, Request $request): array
    {
        $today = now();
        $from = match ($range) {
            'this_month' => $today->copy()->startOfMonth(), 'last_month' => $today->copy()->subMonthNoOverflow()->startOfMonth(), 'last_30' => $today->copy()->subDays(29),
            'ytd' => $today->copy()->startOfYear(), 'custom' => Carbon::parse($request->query('from', $today->copy()->subDays(89)->toDateString())), default => $today->copy()->subDays(89),
        };
        $to = match ($range) {
            'last_month' => $today->copy()->subMonthNoOverflow()->endOfMonth(), 'custom' => Carbon::parse($request->query('to', $today->toDateString())), default => $today->copy(),
        };
        if ($to->lt($from)) {
            [$from, $to] = [$to, $from];
        }

        return [$from->toDateString(), $to->toDateString()];
    }
}
