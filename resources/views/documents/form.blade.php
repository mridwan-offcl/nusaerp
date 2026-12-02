@extends('layouts.app')
@section('title', 'Buat '.$cfg['label'])

@section('content')
@php
    $slug = $cfg['route'];
    $party = $cfg['party'];
    $isTransfer = $type === 'transfer';
    $isAdjust = $type === 'adjustment';
    $needsWarehouse = $isTransfer || $isAdjust;
    // pulihkan item saat validasi gagal
    $oldItems = collect(old('items', []))->map(function ($i) {
        $p = \App\Models\Product::with('unit')->find($i['product_id'] ?? 0);
        return $p ? ['product_id' => $p->id, 'sku' => $p->sku, 'name' => $p->name, 'unit' => $p->unit?->short, 'type' => $p->type, 'qty' => (float) ($i['quantity'] ?? 1), 'price' => (float) ($i['unit_price'] ?? 0), 'disc' => (float) ($i['discount_pct'] ?? 0), 'taxable' => (bool) $p->is_taxable, 'stock' => null] : null;
    })->filter()->values()->all();
    $items = $oldItems ?: $form['items'];
    $jsCfg = array_merge($form, ['items' => $items, 'warehouseId' => old('warehouse_id', $warehouses->first()?->id),
        'urls' => ['search' => route('api.products.search'), 'lookup' => route('api.products.lookup')]]);
    $backRoute = route('documents.index', $slug);
@endphp

<x-page-header :title="'Buat '.$cfg['label']" :subtitle="$parent ? 'Dibuat dari '.$parent->number.' — periksa & ubah bila perlu.' : 'Tambahkan produk lalu simpan.'" :back="$backRoute" />

<form method="POST" action="{{ route('documents.store', $slug) }}" x-data="docForm(@js($jsCfg))" @submit="if (!items.length) { $event.preventDefault(); alert('Tambahkan minimal satu produk.') }" class="grid gap-6 xl:grid-cols-[1fr_20rem]">
    @csrf
    @if ($parent)<input type="hidden" name="parent_id" value="{{ $parent->id }}">@endif

    <div class="space-y-6">
        <div class="card card-pad">
            <h2 class="card-title mb-4">Informasi Dokumen</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                @if ($party === 'supplier')
                    <x-select name="supplier_id" label="Pemasok" required><option value="">— Pilih pemasok —</option>
                        @foreach ($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id', $parent?->supplier_id) == $s->id)>{{ $s->name }}</option>@endforeach</x-select>
                @elseif ($party === 'customer')
                    <x-select name="customer_id" label="Pelanggan" required><option value="">— Pilih pelanggan —</option>
                        @foreach ($customers as $c)<option value="{{ $c->id }}" @selected(old('customer_id', $parent?->customer_id) == $c->id)>{{ $c->name }}@if ($c->credit_limit > 0) (limit {{ rupiah($c->credit_limit) }})@endif</option>@endforeach</x-select>
                @endif
                <x-input name="date" type="date" label="Tanggal" :value="today()->toDateString()" :max="today()->toDateString()" required />

                @if ($needsWarehouse)
                    <div><label class="label">{{ $isTransfer ? 'Gudang Asal' : 'Gudang yang Di-opname' }} <span class="text-rose-500">*</span></label>
                        <select name="warehouse_id" x-model="warehouseId" class="input {{ $errors->has('warehouse_id') ? 'has-error' : '' }}" required>@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->code }} — {{ $w->name }}</option>@endforeach</select>
                        @error('warehouse_id')<p class="error-text">{{ $message }}</p>@enderror</div>
                @endif
                @if ($isTransfer)
                    <x-select name="warehouse_to_id" label="Gudang Tujuan" required><option value="">— Pilih gudang tujuan —</option>
                        @foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected(old('warehouse_to_id') == $w->id)>{{ $w->code }} — {{ $w->name }}</option>@endforeach</x-select>
                @endif
                @if (! $needsWarehouse)
                    <x-input name="reference" :label="$type === 'sales_order' ? 'No. PO Pelanggan (opsional)' : 'Referensi (opsional)'" :value="old('reference')" maxlength="80" />
                @endif
                <x-textarea name="notes" label="Catatan" :value="$parent ? 'Dibuat dari '.$parent->number : ''" span="2" rows="2" maxlength="1000" />
            </div>
        </div>

        <div class="card">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between dark:border-white/[0.06]">
                <div><h2 class="card-title">Daftar Produk</h2><p class="prose-sm-muted">{{ $isAdjust ? 'Isi jumlah fisik hasil penghitungan.' : 'Cari produk berdasarkan nama / SKU, atau scan barcode.' }}</p></div>
                <div class="relative sm:w-56">
                    <x-icon name="scan-barcode" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                    <input x-ref="scan" x-model="scan" @keydown.enter.prevent="scanEnter()" placeholder="Scan barcode + Enter" class="input pl-10">
                    <p x-show="scanMsg" x-cloak class="absolute top-full right-0 left-0 z-10 mt-1 text-xs font-medium" :class="scanOk ? 'text-emerald-600' : 'text-rose-600'" x-text="scanMsg"></p>
                </div>
            </div>
            <div class="relative p-5 pb-3" @click.outside="open = false">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-8 size-4 -translate-y-1/2 text-slate-400" />
                <input x-model="q" @input="search()" @focus="search()" @keydown.arrow-down.prevent="hi = Math.min(hi + 1, results.length - 1)" @keydown.arrow-up.prevent="hi = Math.max(hi - 1, 0)" @keydown.enter.prevent="pickHighlighted()"
                    placeholder="Ketik nama produk atau SKU untuk menambahkan…" class="input pl-10">
                <div x-show="open && results.length" x-cloak class="card absolute right-5 left-5 z-20 mt-2 max-h-72 overflow-y-auto p-1.5 shadow-2xl">
                    <template x-for="(p, idx) in results" :key="p.id">
                        <button type="button" @click="add(p)" @mouseenter="hi = idx" class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-left" :class="hi === idx ? 'bg-indigo-50 dark:bg-white/10' : ''">
                            <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium text-slate-800 dark:text-slate-100" x-text="p.name"></span><span class="font-mono text-xs text-slate-500" x-text="p.sku"></span></span>
                            <span class="text-right text-xs text-slate-500"><span x-show="p.stock !== null" x-text="'Stok ' + num(p.stock) + ' ' + p.unit"></span><br><span class="font-semibold text-slate-700 dark:text-slate-200" x-text="fmt(p[priceField])" x-show="priced"></span></span>
                        </button>
                    </template>
                </div>
                <p x-show="open && !results.length && !loading && q" x-cloak class="mt-2 text-sm text-slate-500">Produk tidak ditemukan.</p>
            </div>

            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Produk</th>
                        <th class="num" x-show="!priced || adjust">Stok Sistem</th>
                        <th class="num w-32">{{ $isAdjust ? 'Jumlah Fisik' : 'Jumlah' }}</th>
                        <th class="num w-40" x-show="priced">{{ $type === 'purchase_request' ? 'Estimasi Harga' : 'Harga Satuan' }}</th>
                        <th class="num w-24" x-show="priced && withTax">Diskon %</th>
                        <th class="num" x-show="priced">Subtotal</th>
                        <th class="num" x-show="adjust">Selisih</th><th class="w-12"></th></tr></thead>
                    <tbody>
                        <template x-for="(it, idx) in items" :key="it.product_id">
                            <tr>
                                <td><input type="hidden" :name="`items[${idx}][product_id]`" :value="it.product_id">
                                    <p class="font-medium text-slate-900 dark:text-white" x-text="it.name"></p><p class="font-mono text-xs text-slate-500"><span x-text="it.sku"></span> · <span x-text="it.unit"></span></p></td>
                                <td class="num" x-show="!priced || adjust"><span x-text="it.stock === null ? '—' : num(it.stock)"></span></td>
                                <td class="num"><input type="number" step="any" min="0" :name="`items[${idx}][quantity]`" x-model="it.qty" class="input num py-1.5" :class="over(it) ? 'has-error' : ''">
                                    <p x-show="over(it)" class="error-text">Melebihi stok</p></td>
                                <td class="num" x-show="priced"><input type="number" step="any" min="0" :name="`items[${idx}][unit_price]`" x-model="it.price" class="input num py-1.5"></td>
                                <td class="num" x-show="priced && withTax"><input type="number" step="any" min="0" max="100" :name="`items[${idx}][discount_pct]`" x-model="it.disc" class="input num py-1.5"></td>
                                <td class="num font-semibold" x-show="priced" x-text="fmt(line(it))"></td>
                                <td class="num" x-show="adjust"><span class="font-semibold" :class="diff(it) < 0 ? 'text-rose-600' : (diff(it) > 0 ? 'text-emerald-600' : 'text-slate-400')" x-text="(diff(it) > 0 ? '+' : '') + num(diff(it))"></span></td>
                                <td><button type="button" class="btn-icon hover:!bg-rose-50 hover:!text-rose-600" @click="remove(idx)" aria-label="Hapus"><x-icon name="trash-2" class="size-4" /></button></td>
                            </tr>
                        </template>
                        <tr x-show="!items.length"><td colspan="8"><x-empty icon="package-search" title="Belum ada produk" text="Cari produk di kolom atas atau scan barcode untuk mulai menambahkan." /></td></tr>
                    </tbody>
                </table>
            </div>
            @error('items')<p class="error-text px-5 pb-4">{{ $message }}</p>@enderror
            @foreach ($errors->get('items.*') as $msgs)@foreach ($msgs as $m)<p class="error-text px-5 pb-1">{{ $m }}</p>@endforeach @endforeach
        </div>
    </div>

    <aside class="space-y-4 xl:sticky xl:top-24 xl:self-start">
        <div class="card card-pad">
            <h2 class="card-title mb-3">Ringkasan</h2>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Jumlah baris</dt><dd class="font-semibold" x-text="items.length"></dd></div>
                <div class="flex justify-between" x-show="priced"><dt class="text-slate-500">Subtotal</dt><dd class="font-semibold tabular-nums" x-text="fmt(subtotal)"></dd></div>
                <div class="flex justify-between" x-show="priced && withTax"><dt class="text-slate-500">PPN ({{ setting('tax_rate', 11) }}%)</dt><dd class="font-semibold tabular-nums" x-text="fmt(tax)"></dd></div>
                <div class="divider"></div>
                <div class="flex items-baseline justify-between" x-show="priced"><dt class="font-semibold text-slate-900 dark:text-white">Total</dt><dd class="text-xl font-bold tabular-nums text-slate-900 dark:text-white" x-text="fmt(total)"></dd></div>
            </dl>
            @if ($type === 'purchase_order')<p class="hint mt-3">PO akan menunggu persetujuan {{ (float) setting('po_approval_threshold', 0) > 0 ? 'bila nilainya di atas '.rupiah(setting('po_approval_threshold')) : '' }}. Pembuat tidak dapat menyetujui PO-nya sendiri.</p>@endif
            @if ($type === 'sales_order')<p class="hint mt-3">Bila total piutang pelanggan melampaui limit kredit, pesanan tertahan sampai disetujui.</p>@endif
            @if ($isAdjust)<p class="hint mt-3">Selisih opname akan diposting ke stok & jurnal setelah disetujui.</p>@endif
            <button class="btn btn-primary mt-5 w-full py-3"><x-icon name="check" class="size-4" /> Simpan {{ $cfg['label'] }}</button>
            <a href="{{ $backRoute }}" class="btn btn-secondary mt-2 w-full">Batal</a>
        </div>
    </aside>
</form>
@endsection
