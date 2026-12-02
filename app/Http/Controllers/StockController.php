<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Warehouse;
use Illuminate\Http\Request;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $wh = $request->query('warehouse_id');
        $q = trim((string) $request->query('q'));
        $warehouses = Warehouse::where('is_active', true)->orderBy('code')->get();

        $products = Product::with(['category', 'unit', 'stocks'])->where('type', 'goods')->where('is_active', true)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%")))
            ->when($request->category_id, fn ($w, $v) => $w->where('category_id', $v))->orderBy('name')->get()
            ->map(function ($p) use ($wh) {
                $p->qty = (float) ($wh ? $p->stocks->where('warehouse_id', (int) $wh)->sum('quantity') : $p->stocks->sum('quantity'));
                $p->value = $p->qty * $p->avg_cost;
                $p->state = $p->qty <= 0 ? 'out' : ($p->qty <= $p->min_stock ? 'low' : 'ok');

                return $p;
            })
            ->when($request->status, fn ($c, $s) => $c->filter(fn ($p) => $p->state === $s))->values();

        $page = (int) $request->query('page', 1);
        $per = $this->perPage();
        $paged = new \Illuminate\Pagination\LengthAwarePaginator($products->forPage($page, $per)->values(), $products->count(), $per, $page, ['path' => $request->url(), 'query' => $request->query()]);

        $summary = [
            'items' => $products->count(), 'units' => $products->sum('qty'), 'value' => $products->sum('value'),
            'low' => $products->where('state', 'low')->count(), 'out' => $products->where('state', 'out')->count(),
        ];

        return view('stock.index', ['products' => $paged, 'warehouses' => $warehouses, 'categories' => Category::orderBy('name')->get(), 'summary' => $summary, 'q' => $q]);
    }

    public function card(Request $request)
    {
        $product = $request->product_id ? Product::with('unit')->find($request->product_id) : null;
        $rows = collect();
        $opening = 0.0;
        $from = $request->query('from', now()->subDays(90)->toDateString());
        $to = $request->query('to', now()->toDateString());

        if ($product) {
            $base = StockMovement::where('product_id', $product->id)->when($request->warehouse_id, fn ($w, $v) => $w->where('warehouse_id', $v));
            $opening = (float) (clone $base)->where('moved_on', '<', $from)->sum('quantity');
            $balance = $opening;
            $rows = (clone $base)->with(['warehouse', 'user'])->whereBetween('moved_on', [$from, $to])->orderBy('moved_on')->orderBy('id')->get()->map(function ($m) use (&$balance) {
                $balance += $m->quantity;
                $m->running = $balance;

                return $m;
            });
        }

        return view('stock.card', [
            'product' => $product, 'rows' => $rows, 'opening' => $opening, 'from' => $from, 'to' => $to,
            'warehouses' => Warehouse::orderBy('code')->get(),
        ]);
    }

    public function movements(Request $request)
    {
        $movements = StockMovement::with(['product.unit', 'warehouse', 'user'])
            ->when($request->warehouse_id, fn ($w, $v) => $w->where('warehouse_id', $v))
            ->when($request->type, fn ($w, $v) => $w->where('type', $v))
            ->when($request->from, fn ($w, $v) => $w->whereDate('moved_on', '>=', $v))
            ->when($request->to, fn ($w, $v) => $w->whereDate('moved_on', '<=', $v))
            ->when($request->q, fn ($w, $v) => $w->where(fn ($x) => $x->where('ref_number', 'like', "%{$v}%")->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$v}%")->orWhere('sku', 'like', "%{$v}%"))))
            ->latest('moved_on')->latest('id')->paginate(20)->withQueryString();

        return view('stock.movements', ['movements' => $movements, 'warehouses' => Warehouse::orderBy('code')->get()]);
    }
}
