<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DocumentItem;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\Unit;
use App\Models\Warehouse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $query = Product::with(['category', 'unit'])->withTotals()
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%")->orWhere('barcode', 'like', "%{$q}%")))
            ->when($request->category_id, fn ($w, $v) => $w->where('category_id', $v))
            ->when($request->type, fn ($w, $v) => $w->where('type', $v))
            ->when($request->status === 'inactive', fn ($w) => $w->where('is_active', false), fn ($w) => $w->where('is_active', true));

        $stock = $request->query('stock');
        if ($stock) {
            $ids = Product::where('type', 'goods')->where('is_active', true)->withTotals()->get()->filter(fn ($p) => match ($stock) {
                'out' => $p->totalStock() <= 0, 'low' => $p->totalStock() > 0 && $p->totalStock() <= $p->min_stock, 'ok' => $p->totalStock() > $p->min_stock, default => true,
            })->pluck('id');
            $query = Product::with(['category', 'unit'])->withTotals()->whereIn('id', $ids)
                ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%")))
                ->when($request->category_id, fn ($w, $v) => $w->where('category_id', $v));
        }

        $products = $query->orderBy('name')->paginate($this->perPage())->withQueryString();
        $summary = [
            'total' => Product::where('is_active', true)->count(),
            'low' => Product::where('type', 'goods')->where('is_active', true)->withTotals()->get()->filter(fn ($p) => in_array($p->stockStatus(), ['low', 'out']))->count(),
        ];

        return view('products.index', ['products' => $products, 'categories' => Category::orderBy('name')->get(), 'q' => $q, 'summary' => $summary]);
    }

    public function create()
    {
        return view('products.form', ['product' => new Product(['is_active' => true, 'is_taxable' => true, 'type' => 'goods', 'min_stock' => setting('default_min_stock', 10)]), ...$this->lookups()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if (empty($data['sku'])) {
            $data['sku'] = $this->nextSku();
        }
        if ($request->hasFile('image')) {
            $data['image'] = upload_image($request->file('image'), 'products');
        }
        $data['avg_cost'] = $data['buy_price'] ?? 0;
        $product = Product::create($data);

        return redirect()->route('products.show', $product)->with('success', 'Produk berhasil ditambahkan.');
    }

    public function show(Product $product)
    {
        $product->load(['category', 'unit', 'stocks.warehouse']);
        $movements = StockMovement::with(['warehouse', 'user'])->where('product_id', $product->id)->latest('moved_on')->latest('id')->limit(15)->get();

        return view('products.show', compact('product', 'movements'));
    }

    public function edit(Product $product)
    {
        return view('products.form', ['product' => $product, ...$this->lookups()]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $this->validated($request, $product);
        if (empty($data['sku'])) {
            $data['sku'] = $product->sku;
        }
        if ($request->hasFile('image')) {
            delete_upload($product->image);
            $data['image'] = upload_image($request->file('image'), 'products');
        } elseif ($request->boolean('remove_image')) {
            delete_upload($product->image);
            $data['image'] = null;
        }
        $product->update($data);

        return redirect()->route('products.show', $product)->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Product $product)
    {
        if (DocumentItem::where('product_id', $product->id)->exists() || StockMovement::where('product_id', $product->id)->exists()) {
            return back()->with('error', 'Produk sudah dipakai pada transaksi dan tidak dapat dihapus. Nonaktifkan saja produknya.');
        }
        delete_upload($product->image);
        $product->delete();

        return redirect()->route('products.index')->with('success', 'Produk berhasil dihapus.');
    }

    // ---------------------------------------------------------------- API internal (pemilih produk di form)

    public function search(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $wh = $request->query('warehouse_id');
        $mode = $request->query('mode');
        $query = Product::with('unit')->where('is_active', true)
            ->when($mode === 'goods', fn ($w) => $w->where('type', 'goods'))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('sku', 'like', "%{$q}%")->orWhere('barcode', 'like', "%{$q}%")))
            ->orderBy('name')->limit(12);

        return response()->json($query->get()->map(fn ($p) => $this->payload($p, $wh)));
    }

    public function lookup(Request $request)
    {
        $code = trim((string) $request->query('code'));
        $p = Product::with('unit')->where('is_active', true)->where(fn ($w) => $w->where('barcode', $code)->orWhere('sku', $code))->first();
        abort_unless($p, 404);

        return response()->json($this->payload($p, $request->query('warehouse_id')));
    }

    private function payload(Product $p, $wh): array
    {
        return [
            'id' => $p->id, 'sku' => $p->sku, 'name' => $p->name, 'unit' => $p->unit?->short ?? '', 'type' => $p->type,
            'stock' => $p->isGoods() ? (float) ($wh ? $p->stocks()->where('warehouse_id', $wh)->sum('quantity') : $p->stocks()->sum('quantity')) : null,
            'buy_price' => (float) $p->buy_price, 'sell_price' => (float) $p->sell_price, 'avg_cost' => (float) $p->avg_cost,
            'taxable' => (bool) $p->is_taxable, 'image' => $p->imageUrl(),
        ];
    }

    // ---------------------------------------------------------------- import / ekspor CSV

    public function importForm()
    {
        return view('products.import');
    }

    public function template()
    {
        return $this->csvExport('template-produk', self::HEADERS, [
            ['CONTOH-001', '8991234567890', 'Contoh Produk A', 'Kategori Umum', 'Pcs', 'barang', 50000, 75000, 10, 'ya', 'Deskripsi singkat'],
            ['CONTOH-002', '', 'Contoh Jasa Konsultasi', 'Jasa & Layanan', 'Jam', 'jasa', 0, 250000, 0, 'ya', ''],
        ]);
    }

    private const HEADERS = ['SKU', 'Barcode', 'Nama', 'Kategori', 'Satuan', 'Tipe (barang/jasa)', 'Harga Beli', 'Harga Jual', 'Stok Minimum', 'Kena Pajak (ya/tidak)', 'Deskripsi'];

    public function export()
    {
        return $this->csvExport('produk', array_merge(self::HEADERS, ['Stok Total', 'Biaya Rata-rata']),
            Product::with(['category', 'unit'])->withTotals()->orderBy('name')->get()->map(fn ($p) => [
                $p->sku, $p->barcode, $p->name, $p->category?->name, $p->unit?->name, $p->type === 'goods' ? 'barang' : 'jasa', $p->buy_price, $p->sell_price,
                $p->min_stock, $p->is_taxable ? 'ya' : 'tidak', $p->description, $p->totalStock(), $p->avg_cost,
            ])->all());
    }

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:4096']]);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $first = fgets($handle);
        $delimiter = substr_count((string) $first, ';') >= substr_count((string) $first, ',') ? ';' : ',';
        rewind($handle);
        $first = fread($handle, 3);
        if ($first !== "\xEF\xBB\xBF") {
            rewind($handle);
        }
        fgetcsv($handle, 0, $delimiter); // header

        $created = $updated = 0;
        $errors = [];
        $line = 1;
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            $line++;
            if (count(array_filter($row, fn ($v) => trim((string) $v) !== '')) === 0) {
                continue;
            }
            $row = array_pad(array_map(fn ($v) => trim((string) $v), $row), 11, '');
            [$sku, $barcode, $name, $cat, $unit, $type, $buy, $sell, $min, $tax, $desc] = $row;
            $v = Validator::make(['sku' => $sku, 'name' => $name, 'buy' => $buy, 'sell' => $sell, 'min' => $min], [
                'sku' => 'required|max:40', 'name' => 'required|max:150', 'buy' => 'nullable|numeric|min:0', 'sell' => 'nullable|numeric|min:0', 'min' => 'nullable|numeric|min:0',
            ]);
            if ($v->fails()) {
                $errors[] = "Baris {$line}: ".$v->errors()->first();
                continue;
            }
            $p = Product::where('sku', $sku)->first();
            $attrs = [
                'name' => $name, 'barcode' => $barcode ?: null, 'type' => in_array(strtolower($type), ['jasa', 'service'], true) ? 'service' : 'goods',
                'buy_price' => (float) $buy, 'sell_price' => (float) $sell, 'min_stock' => (float) $min, 'is_taxable' => ! in_array(strtolower($tax), ['tidak', 'no', '0', 'n'], true),
                'description' => $desc ?: null, 'category_id' => $cat ? Category::firstOrCreate(['name' => $cat])->id : null,
                'unit_id' => $unit ? Unit::firstOrCreate(['name' => $unit], ['short' => mb_strtolower(mb_substr($unit, 0, 6))])->id : null,
            ];
            if ($barcode && Product::where('barcode', $barcode)->where('sku', '!=', $sku)->exists()) {
                $errors[] = "Baris {$line}: barcode {$barcode} sudah dipakai produk lain.";
                continue;
            }
            if ($p) {
                $p->update($attrs);
                $updated++;
            } else {
                Product::create($attrs + ['sku' => $sku, 'avg_cost' => (float) $buy, 'is_active' => true]);
                $created++;
            }
        }
        fclose($handle);
        activity('import', "Import produk: {$created} baru, {$updated} diperbarui, ".count($errors).' gagal');

        return back()->with($errors && ! ($created + $updated) ? 'error' : 'success', "Import selesai: {$created} produk baru, {$updated} diperbarui, ".count($errors).' baris gagal.')->with('import_errors', array_slice($errors, 0, 30));
    }

    // ---------------------------------------------------------------- util

    private function lookups(): array
    {
        return ['categories' => Category::orderBy('name')->get(), 'units' => Unit::orderBy('name')->get()];
    }

    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'sku' => ['nullable', 'string', 'max:40', Rule::unique('products', 'sku')->ignore($product?->id)],
            'barcode' => ['nullable', 'string', 'max:60', Rule::unique('products', 'barcode')->ignore($product?->id)],
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'unit_id' => ['nullable', 'exists:units,id'],
            'type' => ['required', 'in:goods,service'],
            'buy_price' => ['required', 'numeric', 'min:0'],
            'sell_price' => ['required', 'numeric', 'min:0'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);
        unset($data['image']);
        $data['min_stock'] = $data['min_stock'] ?? 0;
        $data['is_taxable'] = $request->boolean('is_taxable');
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }

    private function nextSku(): string
    {
        $n = (int) Product::max('id') + 1;
        do {
            $sku = 'PRD-'.str_pad((string) $n++, 5, '0', STR_PAD_LEFT);
        } while (Product::where('sku', $sku)->exists());

        return $sku;
    }
}
