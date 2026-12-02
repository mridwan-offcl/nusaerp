@extends('layouts.app')
@section('title', 'Stok Gudang')

@section('content')
<x-page-header title="Stok Gudang" subtitle="Posisi stok seluruh produk barang per gudang, lengkap dengan nilai persediaan.">
    <x-slot:actions>
        <a href="{{ route('reports.show', 'stock_position') }}" class="btn btn-secondary"><x-icon name="chart-column" class="size-4" /> Laporan Stok</a>
        @can('inventory.manage')<a href="{{ route('documents.create', 'transfers') }}" class="btn btn-secondary"><x-icon name="arrow-left-right" class="size-4" /> Transfer</a>
        <a href="{{ route('documents.create', 'adjustments') }}" class="btn btn-primary"><x-icon name="clipboard-check" class="size-4" /> Stok Opname</a>@endcan
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Jenis Produk" :value="number_format($summary['items'])" icon="package" tone="indigo" hint="Barang aktif" />
    <x-stat label="Total Unit" :value="qty($summary['units'])" icon="boxes" tone="sky" hint="Seluruh satuan" />
    <x-stat label="Nilai Persediaan" :value="rupiah($summary['value'])" icon="wallet" tone="emerald" hint="Biaya rata-rata" />
    <x-stat label="Perlu Perhatian" :value="($summary['low'] + $summary['out']).' produk'" icon="triangle-alert" :tone="$summary['out'] ? 'rose' : 'amber'" :hint="$summary['out'].' habis · '.$summary['low'].' menipis'" />
</div>

<div class="card">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-5 dark:border-white/[0.06]">
        <div class="relative lg:col-span-2"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" /><input name="q" value="{{ $q }}" placeholder="Cari produk / SKU…" class="input pl-10"></div>
        <select name="warehouse_id" class="input" onchange="this.form.submit()"><option value="">Semua gudang</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select>
        <select name="category_id" class="input" onchange="this.form.submit()"><option value="">Semua kategori</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <select name="status" class="input" onchange="this.form.submit()"><option value="">Semua kondisi</option><option value="ok" @selected(request('status') === 'ok')>Aman</option><option value="low" @selected(request('status') === 'low')>Menipis</option><option value="out" @selected(request('status') === 'out')>Habis</option></select>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Produk</th><th>Kategori</th>@foreach ($warehouses as $w)@if (! request('warehouse_id'))<th class="num">{{ $w->code }}</th>@endif @endforeach<th class="num">Stok</th><th class="num">Min</th><th>Status</th><th class="num">Nilai</th><th></th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            <tr>
                <td><a href="{{ route('products.show', $p) }}" class="flex items-center gap-3"><x-product-thumb :product="$p" size="size-10" /><span><span class="block font-semibold text-slate-900 hover:text-indigo-600 dark:text-white">{{ $p->name }}</span><span class="font-mono text-xs text-slate-500">{{ $p->sku }}</span></span></a></td>
                <td>@if ($p->category)<x-badge :tone="$p->category->color">{{ $p->category->name }}</x-badge>@endif</td>
                @foreach ($warehouses as $w)@if (! request('warehouse_id'))<td class="num">{{ qty($p->stocks->where('warehouse_id', $w->id)->sum('quantity')) }}</td>@endif @endforeach
                <td class="num"><span class="font-bold text-slate-900 dark:text-white">{{ qty($p->qty) }}</span> <span class="text-xs text-slate-400">{{ $p->unit?->short }}</span></td>
                <td class="num text-slate-500">{{ qty($p->min_stock) }}</td>
                <td><x-badge :tone="['out' => 'rose', 'low' => 'amber', 'ok' => 'emerald'][$p->state]" dot>{{ ['out' => 'Habis', 'low' => 'Menipis', 'ok' => 'Aman'][$p->state] }}</x-badge></td>
                <td class="num">{{ rupiah($p->value) }}</td>
                <td class="text-right"><a href="{{ route('stock.card', ['product_id' => $p->id, 'warehouse_id' => request('warehouse_id')]) }}" class="btn-icon" title="Kartu stok"><x-icon name="book-text" class="size-4" /></a></td>
            </tr>
        @empty
            <tr><td colspan="12"><x-empty icon="warehouse" title="Tidak ada data stok" text="Ubah filter atau catat penerimaan barang terlebih dahulu." /></td></tr>
        @endforelse
        </tbody></table></div>
    {{ $products->links() }}
</div>
@endsection
