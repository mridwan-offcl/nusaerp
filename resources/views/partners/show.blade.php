@extends('layouts.app')
@section('title', $partner->name)

@section('content')
@php $isC = $kind === 'customer'; @endphp

<x-page-header :title="$partner->name" :subtitle="$partner->code.($partner->city ? ' · '.$partner->city : '')" :back="route($isC ? 'customers.index' : 'suppliers.index')">
    <x-slot:actions>
        <x-badge :tone="$partner->is_active ? 'emerald' : 'slate'" dot>{{ $partner->is_active ? 'Aktif' : 'Nonaktif' }}</x-badge>
        @if ($isC)@can('sales.create')<a href="{{ route('documents.create', 'sales-orders') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Pesanan Baru</a>@endcan
        @else @can('purchasing.create')<a href="{{ route('documents.create', 'purchase-orders') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> PO Baru</a>@endcan @endif
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat :label="$isC ? 'Piutang Saat Ini' : 'Hutang Saat Ini'" :value="rupiah($isC ? $stats['receivable'] : $stats['payable'])" icon="wallet" tone="amber" :hint="$isC && $partner->credit_limit > 0 ? 'Limit '.rupiah($partner->credit_limit) : null" />
    <x-stat label="Jatuh Tempo" :value="rupiah($stats['overdue'])" icon="triangle-alert" :tone="$stats['overdue'] > 0 ? 'rose' : 'emerald'" :hint="$stats['overdue'] > 0 ? 'Perlu ditagih / dibayar' : 'Tidak ada yang terlambat'" />
    <x-stat :label="$isC ? 'Total Penjualan' : 'Total Pembelian'" :value="rupiah($isC ? $stats['revenue'] : $stats['purchases'])" icon="trending-up" tone="indigo" hint="Sebelum PPN, semua waktu" />
    <x-stat :label="$isC ? 'Pesanan' : 'Purchase Order'" :value="number_format($stats['orders'])" icon="shopping-bag" tone="violet" />
</div>

<div class="grid gap-6 xl:grid-cols-[22rem_1fr]">
    <div class="space-y-6">
        <div class="card card-pad">
            <h2 class="card-title mb-3">Informasi</h2>
            <dl class="space-y-3 text-sm">
                @foreach ([['Kontak Person', $partner->contact_person], ['Telepon', $partner->phone], ['Email', $partner->email], ['Alamat', trim($partner->address.' '.$partner->city)], ['NPWP', $partner->npwp], ['Termin Bayar', $partner->term_days.' hari']] as [$l, $v])
                    @if ($v)<div><dt class="text-xs text-slate-500">{{ $l }}</dt><dd class="font-medium text-slate-800 dark:text-slate-100">{{ $v }}</dd></div>@endif
                @endforeach
                @if ($isC)<div><dt class="text-xs text-slate-500">Limit Kredit</dt><dd class="font-medium">{{ $partner->credit_limit > 0 ? rupiah($partner->credit_limit) : 'Tanpa batas' }}</dd></div>
                    <div><dt class="text-xs text-slate-500">Sales</dt><dd class="font-medium">{{ $partner->salesUser?->name ?? '—' }}</dd></div>
                @else<div><dt class="text-xs text-slate-500">Penilaian</dt><dd class="inline-flex items-center gap-1 font-medium text-amber-500"><x-icon name="star" class="size-4 fill-current" /> {{ $partner->rating }}/5</dd></div>@endif
                @if ($partner->notes)<div><dt class="text-xs text-slate-500">Catatan</dt><dd class="text-slate-700 dark:text-slate-300">{{ $partner->notes }}</dd></div>@endif
            </dl>
        </div>
        @if ($isC && $activities->isNotEmpty())
            <div class="card card-pad"><h2 class="card-title mb-3">Aktivitas CRM</h2>
                <ul class="space-y-3">@foreach ($activities as $a)<li class="flex gap-3 text-sm"><span class="tone-{{ \App\Models\CrmActivity::TYPES[$a->type][2] }} tile size-8"><x-icon :name="\App\Models\CrmActivity::TYPES[$a->type][1]" class="size-4" /></span><span><span class="block font-medium text-slate-800 dark:text-slate-100">{{ $a->subject }}</span><span class="text-xs text-slate-500">{{ $a->created_at->diffForHumans() }}</span></span></li>@endforeach</ul></div>
        @endif
    </div>

    <div class="space-y-6">
        <div class="card">
            <div class="p-5 pb-3"><h2 class="card-title">{{ $isC ? 'Faktur Penjualan' : 'Faktur Pembelian' }} Terbaru</h2></div>
            <div class="table-wrap"><table class="table"><thead><tr><th>Nomor</th><th>Tanggal</th><th>Jatuh Tempo</th><th>Status</th><th class="num">Total</th><th class="num">Sisa</th></tr></thead><tbody>
                @forelse ($invoices as $d)
                    <tr><td><a href="{{ route('documents.show', ['slug' => $d->cfg()['route'], 'document' => $d]) }}" class="font-mono text-[13px] font-semibold text-indigo-600 hover:underline">{{ $d->number }}</a></td><td>{{ tgl($d->date) }}</td><td class="{{ $d->isOverdue() ? 'font-semibold text-rose-600' : '' }}">{{ tgl($d->due_date) }}</td><td><x-doc-status :doc="$d" /></td><td class="num">{{ rupiah($d->total) }}</td><td class="num font-semibold">{{ rupiah($d->outstanding()) }}</td></tr>
                @empty
                    <tr><td colspan="6"><x-empty icon="receipt" title="Belum ada faktur" /></td></tr>
                @endforelse</tbody></table></div>
        </div>
        <div class="card">
            <div class="p-5 pb-3"><h2 class="card-title">{{ $isC ? 'Pesanan Penjualan' : 'Purchase Order' }} Terbaru</h2></div>
            <div class="table-wrap"><table class="table"><thead><tr><th>Nomor</th><th>Tanggal</th><th>Status</th><th class="num">Total</th></tr></thead><tbody>
                @forelse ($orders as $d)
                    <tr><td><a href="{{ route('documents.show', ['slug' => $d->cfg()['route'], 'document' => $d]) }}" class="font-mono text-[13px] font-semibold text-indigo-600 hover:underline">{{ $d->number }}</a></td><td>{{ tgl($d->date) }}</td><td><x-doc-status :doc="$d" /></td><td class="num">{{ rupiah($d->total) }}</td></tr>
                @empty
                    <tr><td colspan="4"><x-empty icon="shopping-bag" title="Belum ada pesanan" /></td></tr>
                @endforelse</tbody></table></div>
        </div>
    </div>
</div>
@endsection
