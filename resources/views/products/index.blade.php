@extends('layouts.app')
@section('title', 'Produk')

@section('content')
@php $canManage = auth()->user()->can('products.manage'); @endphp

<x-page-header title="Produk & Jasa" :subtitle="$summary['total'].' item aktif · '.$summary['low'].' perlu pengisian stok'">
    <x-slot:actions>
        @can('products.import')
            <a href="{{ route('products.import') }}" class="btn btn-secondary"><x-icon name="upload" class="size-4" /> Import</a>
            <a href="{{ route('products.export') }}" class="btn btn-secondary"><x-icon name="file-spreadsheet" class="size-4 text-emerald-600" /> Ekspor</a>
        @endcan
        @if ($canManage)<a href="{{ route('products.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Tambah Produk</a>@endif
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-5 dark:border-white/[0.06]">
        <div class="relative lg:col-span-2"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" /><input name="q" value="{{ $q }}" placeholder="Cari nama, SKU, atau barcode…" class="input pl-10"></div>
        <select name="category_id" class="input"><option value="">Semua kategori</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        <select name="stock" class="input"><option value="">Semua kondisi stok</option><option value="ok" @selected(request('stock') === 'ok')>Aman</option><option value="low" @selected(request('stock') === 'low')>Menipis</option><option value="out" @selected(request('stock') === 'out')>Habis</option></select>
        <div class="flex gap-2"><select name="type" class="input"><option value="">Semua jenis</option><option value="goods" @selected(request('type') === 'goods')>Barang</option><option value="service" @selected(request('type') === 'service')>Jasa</option></select>
            <button class="btn btn-secondary" aria-label="Terapkan"><x-icon name="filter" class="size-4" /></button></div>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Produk</th><th>Kategori</th><th class="num">Harga Beli</th><th class="num">Harga Jual</th><th class="num">Stok</th><th>Status</th>@if ($canManage)<th class="w-24"></th>@endif</tr></thead>
        <tbody>
        @forelse ($products as $p)
            @php $st = $p->stockStatus(); @endphp
            <tr>
                <td><a href="{{ route('products.show', $p) }}" class="flex items-center gap-3"><x-product-thumb :product="$p" /><span><span class="block font-semibold text-slate-900 hover:text-indigo-600 dark:text-white">{{ $p->name }}</span><span class="font-mono text-xs text-slate-500">{{ $p->sku }}@if ($p->type === 'service') · jasa @endif</span></span></a></td>
                <td>@if ($p->category)<x-badge :tone="$p->category->color">{{ $p->category->name }}</x-badge>@else<span class="text-slate-400">—</span>@endif</td>
                <td class="num">{{ $p->type === 'goods' ? rupiah($p->buy_price) : '—' }}</td>
                <td class="num font-medium text-slate-900 dark:text-white">{{ rupiah($p->sell_price) }}</td>
                <td class="num">@if ($p->type === 'goods')<span class="font-semibold">{{ qty($p->totalStock()) }}</span> <span class="text-xs text-slate-400">{{ $p->unit?->short }}</span>@else<span class="text-slate-400">—</span>@endif</td>
                <td>@if (! $p->is_active)<x-badge tone="slate">Nonaktif</x-badge>@elseif ($p->type === 'service')<x-badge tone="violet" dot>Jasa</x-badge>@else<x-badge :tone="['out' => 'rose', 'low' => 'amber', 'ok' => 'emerald'][$st]" dot>{{ ['out' => 'Habis', 'low' => 'Menipis', 'ok' => 'Aman'][$st] }}</x-badge>@endif</td>
                @if ($canManage)<td class="text-right whitespace-nowrap"><a href="{{ route('products.edit', $p) }}" class="btn-icon" title="Ubah"><x-icon name="pencil" class="size-4" /></a>
                    <form method="POST" action="{{ route('products.destroy', $p) }}" class="inline" data-confirm="Hapus produk &quot;{{ $p->name }}&quot;?" data-confirm-title="Hapus Produk" data-confirm-button="Ya, hapus">@csrf @method('DELETE')<button class="btn-icon hover:!bg-rose-50 hover:!text-rose-600 dark:hover:!bg-rose-500/10" title="Hapus"><x-icon name="trash-2" class="size-4" /></button></form></td>@endif
            </tr>
        @empty
            <tr><td colspan="7"><x-empty icon="package-search" title="Produk tidak ditemukan" text="Ubah kata kunci / filter, atau tambahkan produk baru.">@if ($canManage)<a href="{{ route('products.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Tambah Produk</a>@endif</x-empty></td></tr>
        @endforelse
        </tbody></table></div>
    {{ $products->links() }}
</div>
@endsection
