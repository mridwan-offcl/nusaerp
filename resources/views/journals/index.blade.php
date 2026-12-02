@extends('layouts.app')
@section('title', 'Jurnal Umum')

@section('content')
<x-page-header title="Jurnal Umum" subtitle="Seluruh jurnal double-entry — otomatis dari transaksi maupun manual.">
    <x-slot:actions>
        <a href="{{ route('reports.show', 'journal_list') }}" class="btn btn-secondary"><x-icon name="chart-column" class="size-4" /> Laporan</a>
        @can('finance.manage')<a href="{{ route('journals.create') }}" class="btn btn-primary"><x-icon name="plus" class="size-4" /> Jurnal Manual</a>@endcan
    </x-slot:actions>
</x-page-header>

<div class="card">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-6 dark:border-white/[0.06]">
        <div class="relative lg:col-span-2"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" /><input name="q" value="{{ request('q') }}" placeholder="Cari nomor / keterangan…" class="input pl-10"></div>
        <select name="source" class="input"><option value="">Semua sumber</option>@foreach ($sources as $k => $l)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $l }}</option>@endforeach</select>
        <select name="account_id" class="input"><option value="">Semua akun</option>@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected(request('account_id') == $a->id)>{{ $a->code }} {{ $a->name }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ request('from') }}" class="input"><div class="flex gap-2"><input type="date" name="to" value="{{ request('to') }}" class="input"><button class="btn btn-secondary" aria-label="Terapkan"><x-icon name="filter" class="size-4" /></button></div>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Nomor</th><th>Tanggal</th><th>Keterangan</th><th>Sumber</th><th>Akun</th><th class="num">Nilai</th></tr></thead>
        <tbody>
        @forelse ($journals as $j)
            <tr class="{{ $j->status === 'reversed' ? 'opacity-60' : '' }}">
                <td><a href="{{ route('journals.show', $j) }}" class="font-mono text-[13px] font-semibold text-indigo-600 hover:underline dark:text-indigo-400">{{ $j->number }}</a>@if ($j->status === 'reversed')<x-badge tone="slate" class="ml-1">Dibalik</x-badge>@elseif ($j->reversal_of)<x-badge tone="amber" class="ml-1">Pembalik</x-badge>@endif</td>
                <td class="whitespace-nowrap">{{ tgl($j->date) }}</td><td class="max-w-sm truncate text-slate-700 dark:text-slate-200">{{ $j->description }}</td>
                <td><x-badge :tone="$j->source_type ? 'sky' : 'violet'">{{ $sources[$j->source_type ?? 'manual'] ?? $j->source_type }}</x-badge></td>
                <td class="text-xs text-slate-500">{{ $j->lines->pluck('account.code')->unique()->take(4)->implode(' · ') }}</td>
                <td class="num font-semibold text-slate-900 dark:text-white">{{ rupiah($j->total) }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><x-empty icon="book-open" title="Belum ada jurnal" /></td></tr>
        @endforelse
        </tbody></table></div>
    {{ $journals->links() }}
</div>
@endsection
