@extends('layouts.app')
@section('title', $product->name)

@section('content')
@php $st = $product->stockStatus(); $total = $product->totalStock(); $margin = $product->sell_price - $product->avg_cost; @endphp

<x-page-header :title="$product->name" :subtitle="$product->sku.($product->category ? ' · '.$product->category->name : '')" :back="route('products.index')">
    <x-slot:actions>
        @can('inventory.view')@if ($product->isGoods())<a href="{{ route('stock.card', ['product_id' => $product->id]) }}" class="btn btn-secondary"><x-icon name="book-text" class="size-4" /> Kartu Stok</a>@endif @endcan
        @can('products.manage')<a href="{{ route('products.edit', $product) }}" class="btn btn-primary"><x-icon name="pencil" class="size-4" /> Ubah</a>@endcan
    </x-slot:actions>
</x-page-header>

<div class="grid gap-6 xl:grid-cols-[22rem_1fr]">
    <div class="space-y-6">
        <div class="card card-pad text-center">
            <div class="mx-auto w-fit"><x-product-thumb :product="$product" size="size-40 !rounded-3xl" /></div>
            <h2 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white">{{ $product->name }}</h2>
            <div class="mt-2 flex flex-wrap justify-center gap-2">
                @if ($product->category)<x-badge :tone="$product->category->color">{{ $product->category->name }}</x-badge>@endif
                @if (! $product->is_active)<x-badge tone="slate">Nonaktif</x-badge>@elseif ($product->type === 'service')<x-badge tone="violet" dot>Jasa</x-badge>@else<x-badge :tone="['out' => 'rose', 'low' => 'amber', 'ok' => 'emerald'][$st]" dot>{{ ['out' => 'Habis', 'low' => 'Menipis', 'ok' => 'Aman'][$st] }}</x-badge>@endif
            </div>
            @if ($product->description)<p class="mt-4 text-sm text-slate-500 dark:text-slate-400">{{ $product->description }}</p>@endif
            @if ($product->barcode)
                <div class="mt-4 rounded-xl bg-white p-3 ring-1 ring-slate-200">{!! \App\Support\Barcode::svg($product->barcode, 56) !!}<p class="mt-1 font-mono text-xs text-slate-600">{{ $product->barcode }}</p></div>
            @endif
        </div>
        <div class="card card-pad">
            <h3 class="card-title mb-3">Harga</h3>
            <dl class="space-y-2.5 text-sm">
                <div class="flex justify-between"><dt class="text-slate-500">Harga jual</dt><dd class="font-bold tabular-nums text-slate-900 dark:text-white">{{ rupiah($product->sell_price) }}</dd></div>
                @if ($product->isGoods())
                    <div class="flex justify-between"><dt class="text-slate-500">Harga beli terakhir</dt><dd class="font-semibold tabular-nums">{{ rupiah($product->buy_price) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Biaya rata-rata</dt><dd class="font-semibold tabular-nums">{{ rupiah($product->avg_cost, 0) }}</dd></div>
                    <div class="flex justify-between"><dt class="text-slate-500">Margin kotor</dt><dd class="font-semibold tabular-nums {{ $margin < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ rupiah($margin) }} ({{ $product->sell_price > 0 ? number_format($margin / $product->sell_price * 100, 1, ',', '.') : 0 }}%)</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-slate-500">PPN</dt><dd>{{ $product->is_taxable ? setting('tax_rate', 11).'%' : 'Tidak kena' }}</dd></div>
            </dl>
        </div>
    </div>

    <div class="space-y-6">
        @if ($product->isGoods())
            <div class="grid gap-4 sm:grid-cols-3">
                <x-stat label="Total Stok" :value="qty($total).' '.($product->unit?->short)" icon="boxes" :tone="['out' => 'rose', 'low' => 'amber', 'ok' => 'emerald'][$st]" :hint="'Minimum '.qty($product->min_stock)" />
                <x-stat label="Nilai Persediaan" :value="rupiah($total * $product->avg_cost)" icon="wallet" tone="indigo" hint="Stok × biaya rata-rata" />
                <x-stat label="Potensi Penjualan" :value="rupiah($total * $product->sell_price)" icon="trending-up" tone="violet" hint="Stok × harga jual" />
            </div>
            <div class="card">
                <div class="p-5 pb-3"><h2 class="card-title">Stok per Gudang</h2></div>
                <div class="table-wrap"><table class="table"><thead><tr><th>Gudang</th><th class="num">Stok</th><th class="num">Nilai</th></tr></thead><tbody>
                    @forelse ($product->stocks->where('quantity', '!=', 0) as $s)
                        <tr><td class="font-medium text-slate-800 dark:text-slate-100">{{ $s->warehouse->name }}</td><td class="num font-semibold">{{ qty($s->quantity) }}</td><td class="num">{{ rupiah($s->quantity * $product->avg_cost) }}</td></tr>
                    @empty
                        <tr><td colspan="3"><x-empty icon="warehouse" title="Belum ada stok" text="Stok akan muncul setelah penerimaan barang atau opname." /></td></tr>
                    @endforelse</tbody></table></div>
            </div>
            <div class="card">
                <div class="flex items-center justify-between p-5 pb-3"><h2 class="card-title">Mutasi Terakhir</h2><a href="{{ route('stock.card', ['product_id' => $product->id]) }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Kartu stok lengkap</a></div>
                <div class="table-wrap"><table class="table"><thead><tr><th>Tanggal</th><th>Dokumen</th><th>Gudang</th><th class="num">Qty</th><th class="num">Saldo</th></tr></thead><tbody>
                    @forelse ($movements as $m)
                        <tr><td>{{ tgl($m->moved_on) }}</td><td class="font-mono text-[13px]">{{ $m->ref_number ?: '—' }}<span class="block font-sans text-xs text-slate-500">{{ $m->notes }}</span></td><td>{{ $m->warehouse->name }}</td>
                            <td class="num font-semibold {{ $m->quantity < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ qty($m->quantity) }}</td><td class="num">{{ qty($m->balance) }}</td></tr>
                    @empty
                        <tr><td colspan="5"><x-empty icon="history" title="Belum ada mutasi" /></td></tr>
                    @endforelse</tbody></table></div>
            </div>
        @else
            <x-empty icon="wrench" title="Produk jasa" text="Jasa tidak memiliki stok. Gunakan pada penawaran, pesanan, dan faktur penjualan." />
        @endif
    </div>
</div>
@endsection
