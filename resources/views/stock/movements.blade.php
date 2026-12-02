@extends('layouts.app')
@section('title', 'Mutasi Stok')

@section('content')
<x-page-header title="Mutasi Stok" subtitle="Seluruh pergerakan stok: penerimaan, pengiriman, transfer, retur, dan opname." />

<div class="card">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-6 dark:border-white/[0.06]">
        <div class="relative lg:col-span-2"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" /><input name="q" value="{{ request('q') }}" placeholder="Cari produk / nomor dokumen…" class="input pl-10"></div>
        <select name="warehouse_id" class="input"><option value="">Semua gudang</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select>
        <select name="type" class="input"><option value="">Semua jenis</option><option value="in" @selected(request('type') === 'in')>Masuk</option><option value="out" @selected(request('type') === 'out')>Keluar</option><option value="adjust" @selected(request('type') === 'adjust')>Penyesuaian</option></select>
        <input type="date" name="from" value="{{ request('from') }}" class="input"><div class="flex gap-2"><input type="date" name="to" value="{{ request('to') }}" class="input"><button class="btn btn-secondary" aria-label="Terapkan"><x-icon name="filter" class="size-4" /></button></div>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Tanggal</th><th>Produk</th><th>Gudang</th><th>Dokumen</th><th>Jenis</th><th class="num">Qty</th><th class="num">Saldo</th><th class="num">Biaya</th><th>Oleh</th></tr></thead>
        <tbody>
        @forelse ($movements as $m)
            <tr><td class="whitespace-nowrap">{{ tgl($m->moved_on) }}</td>
                <td><a href="{{ route('products.show', $m->product_id) }}" class="font-medium text-slate-900 hover:text-indigo-600 dark:text-white">{{ $m->product->name }}</a><p class="font-mono text-xs text-slate-500">{{ $m->product->sku }}</p></td>
                <td>{{ $m->warehouse->name }}</td><td class="font-mono text-[13px]">{{ $m->ref_number ?: '—' }}<span class="block font-sans text-xs text-slate-500">{{ $m->notes }}</span></td>
                <td><x-badge :tone="['in' => 'emerald', 'out' => 'rose', 'adjust' => 'amber'][$m->type]">{{ ['in' => 'Masuk', 'out' => 'Keluar', 'adjust' => 'Opname'][$m->type] }}</x-badge></td>
                <td class="num font-semibold {{ $m->quantity < 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ qty($m->quantity) }}</td><td class="num">{{ qty($m->balance) }}</td><td class="num text-slate-500">{{ rupiah($m->unit_cost) }}</td><td class="text-xs text-slate-500">{{ $m->user?->name }}</td></tr>
        @empty
            <tr><td colspan="9"><x-empty icon="history" title="Belum ada mutasi" /></td></tr>
        @endforelse
        </tbody></table></div>
    {{ $movements->links() }}
</div>
@endsection
