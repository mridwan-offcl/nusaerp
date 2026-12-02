@extends('layouts.app')
@section('title', $cfg['label'])

@section('content')
@php
    $isInvoice = in_array($type, ['sales_invoice', 'purchase_invoice']);
    $party = $cfg['party'];
    $slug = $cfg['route'];
    $statusLabels = config('documents.statuses') + ['overdue' => ['Jatuh Tempo', 'rose']];
@endphp

<x-page-header :title="$cfg['label']" :subtitle="$stats->n.' dokumen · total '.rupiah($stats->total).($isInvoice ? ' · sisa tagihan '.rupiah($stats->outstanding) : '')">
    <x-slot:actions>
        @if ($creatable && $canCreate)
            <a href="{{ route('documents.create', $slug) }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Buat {{ $cfg['label'] }}</a>
        @endif
    </x-slot:actions>
</x-page-header>

@if (! $creatable)
    <div class="mb-4 flex items-start gap-3 rounded-2xl bg-sky-500/10 p-4 text-sm text-sky-800 ring-1 ring-sky-500/20 dark:text-sky-200">
        <x-icon name="info" class="mt-0.5 size-5 shrink-0" />
        <p>
            @switch($type)
                @case('goods_receipt') Penerimaan barang dibuat dari halaman <b>Purchase Order</b> yang sudah disetujui (tombol "Terima Barang"). @break
                @case('purchase_invoice') Faktur pembelian dibuat dari <b>Purchase Order</b> untuk barang yang sudah diterima. @break
                @case('purchase_return') Retur pembelian dibuat dari halaman <b>Faktur Pembelian</b>. @break
                @case('delivery') Surat jalan dibuat dari <b>Pesanan Penjualan</b> yang sudah disetujui (tombol "Buat Surat Jalan"). @break
                @case('sales_invoice') Faktur penjualan dibuat dari <b>Pesanan Penjualan</b> untuk barang yang sudah dikirim. @break
                @case('sales_return') Retur penjualan dibuat dari halaman <b>Faktur Penjualan</b>. @break
            @endswitch
        </p>
    </div>
@endif

<div class="card">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-6 dark:border-white/[0.06]">
        <div class="relative lg:col-span-2">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
            <input name="q" value="{{ $q }}" placeholder="Cari nomor, referensi, atau nama…" class="input pl-10">
        </div>
        <select name="status" class="input"><option value="">Semua status</option>
            @foreach ($statuses as $s)<option value="{{ $s }}" @selected(request('status') === $s)>{{ $statusLabels[$s][0] ?? $s }}</option>@endforeach</select>
        @if ($party === 'customer')
            <select name="customer_id" class="input"><option value="">Semua pelanggan</option>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected(request('customer_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        @elseif ($party === 'supplier')
            <select name="supplier_id" class="input"><option value="">Semua pemasok</option>@foreach ($suppliers as $c)<option value="{{ $c->id }}" @selected(request('supplier_id') == $c->id)>{{ $c->name }}</option>@endforeach</select>
        @else
            <div class="hidden lg:block"></div>
        @endif
        <input type="date" name="from" value="{{ request('from') }}" class="input" title="Dari tanggal">
        <div class="flex gap-2"><input type="date" name="to" value="{{ request('to') }}" class="input" title="Sampai tanggal"><button class="btn btn-secondary" aria-label="Terapkan"><x-icon name="filter" class="size-4" /></button></div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr>
                <th>Nomor</th><th>Tanggal</th>
                @if ($party !== 'none')<th>{{ $party === 'customer' ? 'Pelanggan' : 'Pemasok' }}</th>@endif
                @if (in_array($type, ['transfer', 'adjustment', 'goods_receipt', 'delivery']))<th>Gudang</th>@endif
                @if ($isInvoice)<th>Jatuh Tempo</th>@endif
                <th>Status</th>
                @if ($type !== 'transfer' && $type !== 'adjustment')<th class="num">Total</th>@endif
                @if ($isInvoice)<th class="num">Sisa</th>@endif
                <th>Dibuat Oleh</th>
            </tr></thead>
            <tbody>
            @forelse ($docs as $d)
                <tr>
                    <td><a href="{{ route('documents.show', ['slug' => $slug, 'document' => $d]) }}" class="font-mono text-[13px] font-semibold text-indigo-600 hover:underline dark:text-indigo-400">{{ $d->number }}</a>
                        @if ($d->reference)<p class="text-xs text-slate-500">Ref: {{ $d->reference }}</p>@endif</td>
                    <td class="whitespace-nowrap">{{ tgl($d->date) }}</td>
                    @if ($party !== 'none')<td class="max-w-[16rem] truncate font-medium text-slate-800 dark:text-slate-100">{{ $d->party()?->name ?? '—' }}</td>@endif
                    @if (in_array($type, ['transfer', 'adjustment', 'goods_receipt', 'delivery']))<td class="text-xs">{{ $d->warehouse?->name }}@if ($d->warehouseTo) <x-icon name="arrow-right" class="inline size-3" /> {{ $d->warehouseTo->name }}@endif</td>@endif
                    @if ($isInvoice)<td class="whitespace-nowrap {{ $d->isOverdue() ? 'font-semibold text-rose-600' : '' }}">{{ tgl($d->due_date) }}</td>@endif
                    <td><x-doc-status :doc="$d" /></td>
                    @if ($type !== 'transfer' && $type !== 'adjustment')<td class="num font-semibold text-slate-800 dark:text-slate-100">{{ rupiah($d->total) }}</td>@endif
                    @if ($isInvoice)<td class="num {{ $d->outstanding() > 0 ? 'font-semibold text-amber-600 dark:text-amber-400' : 'text-slate-400' }}">{{ $d->status === 'void' ? '—' : rupiah($d->outstanding()) }}</td>@endif
                    <td class="text-xs text-slate-500">{{ $d->creator?->name }}</td>
                </tr>
            @empty
                <tr><td colspan="9"><x-empty :icon="$cfg['icon']" :title="'Belum ada '.strtolower($cfg['label'])" text="Dokumen akan muncul di sini setelah dibuat.">
                    @if ($creatable && $canCreate)<a href="{{ route('documents.create', $slug) }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Buat {{ $cfg['label'] }}</a>@endif</x-empty></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $docs->links() }}
</div>
@endsection
