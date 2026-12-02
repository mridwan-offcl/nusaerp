@extends('layouts.app')
@section('title', $kind === 'ar' ? 'Piutang Usaha' : 'Hutang Usaha')

@section('content')
@php $ar = $kind === 'ar'; $slug = $cfg['route']; $total = array_sum($buckets); @endphp

<x-page-header :title="$ar ? 'Piutang Usaha' : 'Hutang Usaha'" :subtitle="$docs->count().' faktur belum lunas · total '.rupiah($total)">
    <x-slot:actions>
        <a href="{{ route('reports.show', $ar ? 'ar_aging' : 'ap_aging') }}" class="btn btn-secondary"><x-icon name="chart-column" class="size-4" /> Laporan Umur</a>
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    @foreach ([['current', 'Belum jatuh tempo', 'emerald', 'circle-check'], ['d30', '1–30 hari', 'amber', 'clock'], ['d60', '31–60 hari', 'orange', 'clock'], ['d90', '61–90 hari', 'rose', 'triangle-alert'], ['d90p', '> 90 hari', 'rose', 'triangle-alert']] as [$k, $label, $tone, $icon])
        <x-stat :label="$label" :value="rupiah($buckets[$k])" :icon="$icon" :tone="$tone" :hint="$total > 0 ? number_format($buckets[$k] / $total * 100, 0).'% dari total' : null" />
    @endforeach
</div>

<div class="card" x-data="{ pay: null }">
    <form method="GET" class="flex gap-3 border-b border-slate-100 p-4 dark:border-white/[0.06]">
        <input type="hidden" name="kind" value="{{ $kind }}">
        <div class="relative flex-1"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" /><input name="q" value="{{ $q }}" placeholder="Cari nomor faktur atau {{ $ar ? 'pelanggan' : 'pemasok' }}…" class="input pl-10"></div>
        <button class="btn btn-secondary">Cari</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Faktur</th><th>{{ $ar ? 'Pelanggan' : 'Pemasok' }}</th><th>Tgl Faktur</th><th>Jatuh Tempo</th><th>Status</th><th class="num">Total</th><th class="num">Sisa</th><th></th></tr></thead>
        <tbody>
        @forelse ($docs as $d)
            <tr>
                <td><a href="{{ route('documents.show', ['slug' => $slug, 'document' => $d]) }}" class="font-mono text-[13px] font-semibold text-indigo-600 hover:underline dark:text-indigo-400">{{ $d->number }}</a></td>
                <td class="font-medium text-slate-800 dark:text-slate-100">{{ ($ar ? $d->customer : $d->supplier)?->name }}</td>
                <td>{{ tgl($d->date) }}</td>
                <td class="whitespace-nowrap {{ $d->late_days > 0 ? 'font-semibold text-rose-600' : '' }}">{{ tgl($d->due_date) }}@if ($d->late_days > 0)<span class="block text-xs font-normal">{{ $d->late_days }} hari lewat</span>@endif</td>
                <td><x-doc-status :doc="$d" /></td>
                <td class="num">{{ rupiah($d->total) }}</td>
                <td class="num font-bold text-amber-600 dark:text-amber-400">{{ rupiah($d->outstanding()) }}</td>
                <td class="text-right">@if ($canPay)<button type="button" class="btn btn-success btn-sm" @click="pay = {{ $d->id }}">{{ $ar ? 'Terima' : 'Bayar' }}</button>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8"><x-empty icon="circle-check" :title="$ar ? 'Tidak ada piutang' : 'Tidak ada hutang'" text="Semua faktur sudah lunas." /></td></tr>
        @endforelse
        </tbody></table></div>

    @foreach ($docs as $d)
        <x-modal :show="'pay === '.$d->id" :title="($ar ? 'Terima Pembayaran ' : 'Bayar Faktur ').$d->number" width="max-w-lg" close="pay = null">
            @include('documents._payment-form', ['doc' => $d, 'cashAccounts' => $cashAccounts, 'close' => 'pay = null'])
        </x-modal>
    @endforeach
</div>
@endsection
