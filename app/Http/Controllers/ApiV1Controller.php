<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Document;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\BiService;
use Illuminate\Http\Request;

/** REST API v1 (hanya baca). Hak akses mengikuti role pemilik token. */
class ApiV1Controller extends Controller
{
    private function need(Request $request, string $permission): void
    {
        abort_unless($request->user()->can($permission), 403, 'Role pemilik token tidak memiliki akses ke data ini.');
    }

    private function limit(Request $r): int
    {
        return max(1, min(200, (int) $r->query('per_page', 50)));
    }

    public function ping(Request $request)
    {
        return response()->json(['app' => config('app.name'), 'version' => 'v1', 'user' => $request->user()->email, 'role' => $request->user()->role, 'time' => now()->toIso8601String()]);
    }

    public function kpi(Request $request, BiService $bi)
    {
        return response()->json(['data' => $bi->kpis($request->user()), 'generated_at' => now()->toIso8601String()]);
    }

    public function products(Request $request)
    {
        $this->need($request, 'products.view');
        $p = Product::with(['category', 'unit'])->withTotals()->when($request->query('q'), fn ($w, $v) => $w->where(fn ($x) => $x->where('name', 'like', "%{$v}%")->orWhere('sku', 'like', "%{$v}%")))->orderBy('sku')->paginate($this->limit($request));

        return response()->json($p->through(fn ($x) => [
            'sku' => $x->sku, 'barcode' => $x->barcode, 'name' => $x->name, 'category' => $x->category?->name, 'unit' => $x->unit?->short, 'type' => $x->type,
            'buy_price' => $x->buy_price, 'sell_price' => $x->sell_price, 'avg_cost' => $x->avg_cost, 'stock' => $x->totalStock(), 'min_stock' => $x->min_stock, 'active' => $x->is_active,
        ]));
    }

    public function product(Request $request, string $sku)
    {
        $this->need($request, 'products.view');
        $p = Product::with(['category', 'unit', 'stocks.warehouse'])->where('sku', $sku)->firstOrFail();

        return response()->json(['data' => [
            'sku' => $p->sku, 'name' => $p->name, 'category' => $p->category?->name, 'unit' => $p->unit?->short, 'sell_price' => $p->sell_price, 'avg_cost' => $p->avg_cost,
            'stock_by_warehouse' => $p->stocks->map(fn ($s) => ['warehouse' => $s->warehouse->name, 'quantity' => (float) $s->quantity]),
        ]]);
    }

    public function customers(Request $request)
    {
        $this->need($request, 'masters.view');

        return response()->json(Customer::orderBy('code')->paginate($this->limit($request))->through(fn ($c) => ['code' => $c->code, 'name' => $c->name, 'city' => $c->city, 'email' => $c->email, 'phone' => $c->phone, 'credit_limit' => $c->credit_limit, 'term_days' => $c->term_days, 'receivable' => $c->receivable()]));
    }

    public function suppliers(Request $request)
    {
        $this->need($request, 'masters.view');

        return response()->json(Supplier::orderBy('code')->paginate($this->limit($request))->through(fn ($s) => ['code' => $s->code, 'name' => $s->name, 'city' => $s->city, 'email' => $s->email, 'phone' => $s->phone, 'term_days' => $s->term_days, 'payable' => $s->payable()]));
    }

    public function invoices(Request $request)
    {
        $this->need($request, 'sales.view');
        $docs = Document::with('customer')->where('type', 'sales_invoice')->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))
            ->when($request->query('from'), fn ($q, $v) => $q->whereDate('date', '>=', $v))->when($request->query('to'), fn ($q, $v) => $q->whereDate('date', '<=', $v))->latest('date')->paginate($this->limit($request));

        return response()->json($docs->through(fn ($d) => ['number' => $d->number, 'date' => $d->date->toDateString(), 'due_date' => $d->due_date?->toDateString(), 'customer' => $d->customer?->name, 'status' => $d->status,
            'subtotal' => $d->subtotal, 'tax' => $d->tax_total, 'total' => $d->total, 'paid' => $d->paid, 'outstanding' => $d->outstanding()]));
    }

    public function salesOrders(Request $request)
    {
        $this->need($request, 'sales.view');
        $docs = Document::with(['customer', 'items.product'])->where('type', 'sales_order')->when($request->query('status'), fn ($q, $v) => $q->where('status', $v))->latest('date')->paginate($this->limit($request));

        return response()->json($docs->through(fn ($d) => ['number' => $d->number, 'date' => $d->date->toDateString(), 'customer' => $d->customer?->name, 'status' => $d->status, 'total' => $d->total,
            'items' => $d->items->map(fn ($i) => ['sku' => $i->product?->sku, 'quantity' => $i->quantity, 'delivered' => $i->qty_done, 'unit_price' => $i->unit_price])]));
    }

    public function salesSummary(Request $request, BiService $bi)
    {
        $this->need($request, 'finance.view');
        $from = $request->query('from', now()->startOfMonth()->toDateString());
        $to = $request->query('to', now()->toDateString());

        return response()->json(['period' => compact('from', 'to'), 'income_statement' => $bi->pnl($from, $to), 'top_products' => $bi->salesByProduct($from, $to, 10), 'top_customers' => $bi->topCustomers($from, $to, 10)]);
    }
}
