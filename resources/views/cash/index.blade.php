@extends('layouts.app')
@section('title', 'Kas & Bank')

@section('content')
<x-page-header title="Kas & Bank" :subtitle="'Total saldo '.rupiah($total).' di '.$accounts->count().' akun'">
    <x-slot:actions>
        <a href="{{ route('reports.show', 'cash_flow') }}" class="btn btn-secondary"><x-icon name="chart-column" class="size-4" /> Arus Kas</a>
    </x-slot:actions>
</x-page-header>

<div x-data="{ transfer: false }">
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($accounts as $a)
            <a href="{{ route('cash.index', ['account_id' => $a->id]) }}" class="tone-{{ ['1-1100' => 'amber', '1-1200' => 'indigo', '1-1210' => 'violet'][$a->code] ?? 'sky' }} card relative block overflow-hidden p-5 transition hover:-translate-y-0.5 hover:shadow-lg {{ $selected?->id === $a->id ? 'ring-2 !ring-indigo-500' : '' }}">
                <div class="pointer-events-none absolute -top-8 -right-8 size-28 rounded-full opacity-20 blur-2xl" style="background: var(--tone-solid)"></div>
                <div class="flex items-start justify-between"><div><p class="text-[11px] font-semibold tracking-wide text-slate-500 uppercase">{{ $a->code }}</p><p class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $a->name }}</p></div>
                    <span class="tile tile-solid size-10"><x-icon :name="$a->code === '1-1100' ? 'wallet' : 'landmark'" class="size-5" /></span></div>
                <p class="mt-3 text-2xl font-bold tabular-nums {{ $a->bal < 0 ? 'text-rose-600' : 'text-slate-900 dark:text-white' }}">{{ rupiah($a->bal) }}</p>
            </a>
        @endforeach
        @can('finance.manage')
            <button type="button" @click="transfer = true" class="card flex flex-col items-center justify-center gap-2 border-2 !border-dashed !shadow-none p-5 text-slate-500 transition hover:text-indigo-600 hover:!border-indigo-400">
                <x-icon name="arrow-left-right" class="size-6" /><span class="text-sm font-semibold">Transfer Antar Kas / Bank</span></button>
        @endcan
    </div>

    @if ($selected)
    <div class="card">
        <div class="flex items-center justify-between p-5 pb-3"><div><h2 class="card-title">Mutasi {{ $selected->name }}</h2><p class="prose-sm-muted">40 transaksi terakhir pada akun ini</p></div>
            <a href="{{ route('reports.show', ['report' => 'general_ledger', 'account_id' => $selected->id, 'from' => now()->startOfYear()->toDateString()]) }}" class="btn btn-secondary btn-sm">Buku Besar</a></div>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Tanggal</th><th>Jurnal</th><th>Keterangan</th><th class="num">Masuk</th><th class="num">Keluar</th></tr></thead>
            <tbody>
            @forelse ($lines as $l)
                <tr><td class="whitespace-nowrap">{{ tgl($l->journal->date) }}</td><td><a href="{{ route('journals.show', $l->journal) }}" class="font-mono text-[13px] font-semibold text-indigo-600 hover:underline">{{ $l->journal->number }}</a></td>
                    <td class="max-w-md truncate text-slate-600 dark:text-slate-300">{{ $l->journal->description }}</td>
                    <td class="num font-semibold text-emerald-600">{{ $l->debit > 0 ? rupiah($l->debit) : '' }}</td><td class="num font-semibold text-rose-600">{{ $l->credit > 0 ? rupiah($l->credit) : '' }}</td></tr>
            @empty
                <tr><td colspan="5"><x-empty icon="landmark" title="Belum ada mutasi" /></td></tr>
            @endforelse
            </tbody></table></div>
    </div>
    @endif

    @can('finance.manage')
    <x-modal show="transfer" title="Transfer Antar Kas / Bank" width="max-w-lg">
        <form method="POST" action="{{ route('cash.transfer') }}" class="space-y-4">@csrf
            <div class="grid gap-4 sm:grid-cols-2">
                <x-select name="from_id" label="Dari akun" required>@foreach ($accounts as $a)<option value="{{ $a->id }}">{{ $a->name }} ({{ rupiah($a->bal) }})</option>@endforeach</x-select>
                <x-select name="to_id" label="Ke akun" required>@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected($loop->index === 1)>{{ $a->name }}</option>@endforeach</x-select>
                <x-input name="amount" type="number" step="any" min="1" label="Jumlah (Rp)" required />
                <x-input name="date" type="date" label="Tanggal" :value="today()->toDateString()" :max="today()->toDateString()" required />
                <x-input name="notes" label="Catatan" span="2" maxlength="150" />
            </div>
            <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="transfer = false">Batal</button><button class="btn btn-primary">Transfer</button></div>
        </form>
    </x-modal>
    @endcan
</div>
@endsection
