@extends('layouts.app')
@section('title', 'Kartu Stok')

@section('content')
<x-page-header title="Kartu Stok" subtitle="Riwayat mutasi satu produk lengkap dengan saldo berjalan." />

<form method="GET" class="card mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[2fr_1fr_1fr_1fr_auto]"
    x-data="productSelectLocal({{ \Illuminate\Support\Js::from(['url' => route('api.products.search').'?mode=goods', 'value' => $product?->id, 'label' => $product ? $product->sku.' — '.$product->name : '']) }})">
    <div class="relative" @click.outside="open = false"><label class="label">Produk</label>
        <input type="hidden" name="product_id" :value="value">
        <input x-model="q" @input="search()" @focus="search()" placeholder="Ketik nama / SKU produk…" class="input" autocomplete="off">
        <div x-show="open && results.length" x-cloak class="card absolute z-20 mt-1 max-h-64 w-full overflow-y-auto p-1.5 shadow-2xl">
            <template x-for="p in results" :key="p.id"><button type="button" @click="pick(p)" class="flex w-full items-center justify-between gap-3 rounded-xl px-3 py-2 text-left hover:bg-indigo-50 dark:hover:bg-white/10"><span class="truncate text-sm font-medium" x-text="p.name"></span><span class="font-mono text-xs text-slate-500" x-text="p.sku"></span></button></template>
        </div></div>
    <div><label class="label">Gudang</label><select name="warehouse_id" class="input"><option value="">Semua gudang</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>
    <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
    <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
    <div class="flex items-end"><button class="btn btn-primary w-full"><x-icon name="search" class="size-4" /> Tampilkan</button></div>
</form>

@if ($product)
    <div class="mb-6 grid gap-4 sm:grid-cols-4">
        <x-stat label="Stok Awal" :value="qty($opening).' '.$product->unit?->short" icon="history" tone="slate" />
        <x-stat label="Total Masuk" :value="'+'.qty($rows->where('quantity', '>', 0)->sum('quantity'))" icon="arrow-down-to-line" tone="emerald" />
        <x-stat label="Total Keluar" :value="'-'.qty(abs($rows->where('quantity', '<', 0)->sum('quantity')))" icon="arrow-up-from-line" tone="rose" />
        <x-stat label="Stok Akhir" :value="qty($opening + $rows->sum('quantity')).' '.$product->unit?->short" icon="boxes" tone="indigo" />
    </div>
    <div class="card">
        <div class="flex items-center gap-3 p-5 pb-3"><x-product-thumb :product="$product" /><div><h2 class="card-title">{{ $product->name }}</h2><p class="font-mono text-xs text-slate-500">{{ $product->sku }}</p></div></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Tanggal</th><th>Dokumen</th><th>Keterangan</th><th>Gudang</th><th class="num">Masuk</th><th class="num">Keluar</th><th class="num">Biaya Satuan</th><th class="num">Saldo</th></tr></thead>
            <tbody>
                <tr class="bg-slate-50/70 dark:bg-white/[0.03]"><td colspan="7" class="font-semibold">Saldo awal ({{ tgl($from) }})</td><td class="num font-bold">{{ qty($opening) }}</td></tr>
                @forelse ($rows as $m)
                    <tr><td class="whitespace-nowrap">{{ tgl($m->moved_on) }}</td><td class="font-mono text-[13px] font-semibold">{{ $m->ref_number ?: '—' }}</td><td class="max-w-xs truncate text-slate-500">{{ $m->notes }}</td><td>{{ $m->warehouse->name }}</td>
                        <td class="num font-semibold text-emerald-600">{{ $m->quantity > 0 ? qty($m->quantity) : '' }}</td><td class="num font-semibold text-rose-600">{{ $m->quantity < 0 ? qty(abs($m->quantity)) : '' }}</td>
                        <td class="num text-slate-500">{{ rupiah($m->unit_cost) }}</td><td class="num font-bold text-slate-900 dark:text-white">{{ qty($m->running) }}</td></tr>
                @empty
                    <tr><td colspan="8"><x-empty icon="history" title="Tidak ada mutasi" text="Tidak ada pergerakan stok pada rentang tanggal ini." /></td></tr>
                @endforelse
            </tbody></table></div>
    </div>
@else
    <div class="card"><x-empty icon="book-text" title="Pilih produk" text="Cari dan pilih produk di atas untuk menampilkan kartu stoknya." /></div>
@endif

@push('scripts')
<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('productSelectLocal', (cfg) => ({
        q: cfg.label || '', open: false, results: [], value: cfg.value || '', timer: null,
        search() { clearTimeout(this.timer); this.timer = setTimeout(async () => {
            const sep = cfg.url.includes('?') ? '&' : '?';
            try { this.results = await (await fetch(`${cfg.url}${sep}q=${encodeURIComponent(this.q)}`, { headers: { Accept: 'application/json' } })).json(); } catch (e) { this.results = []; }
            this.open = true; }, 200); },
        pick(p) { this.value = p.id; this.q = `${p.sku} — ${p.name}`; this.open = false; },
    }));
});
</script>
@endpush
@endsection
