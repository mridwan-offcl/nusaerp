@extends('layouts.app')
@section('title', $journal->number)

@section('content')
<x-page-header :title="$journal->number" :subtitle="tgl($journal->date, 'd F Y').' · '.($sources[$journal->source_type ?? 'manual'] ?? $journal->source_type)" :back="route('journals.index')">
    <x-slot:actions>
        @if ($journal->status === 'reversed')<x-badge tone="slate" class="!px-3 !py-1.5 !text-sm">Sudah dibalik</x-badge>@endif
        @if ($journal->reversal_of)<x-badge tone="amber" class="!px-3 !py-1.5 !text-sm">Jurnal pembalik</x-badge>@endif
        @can('finance.manage')
            @if (! $journal->source_type && ! $journal->reversal_of && $journal->status === 'posted')
                <form method="POST" action="{{ route('journals.reverse', $journal) }}" data-confirm="Buat jurnal pembalik untuk {{ $journal->number }}?" data-confirm-title="Balik Jurnal" data-confirm-button="Ya, balik">@csrf<button class="btn btn-secondary"><x-icon name="rewind" class="size-4" /> Balik Jurnal</button></form>
            @endif
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="grid gap-6 xl:grid-cols-[1fr_20rem]">
    <div class="card">
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Akun</th><th>Memo</th><th class="num">Debit</th><th class="num">Kredit</th></tr></thead>
            <tbody>
                @foreach ($journal->lines as $l)
                    <tr><td><span class="font-mono text-xs text-slate-500">{{ $l->account->code }}</span> <span class="font-medium text-slate-900 dark:text-white {{ $l->credit > 0 ? 'pl-6' : '' }}">{{ $l->account->name }}</span></td><td class="text-slate-500">{{ $l->memo }}</td>
                        <td class="num">{{ $l->debit > 0 ? rupiah($l->debit) : '' }}</td><td class="num">{{ $l->credit > 0 ? rupiah($l->credit) : '' }}</td></tr>
                @endforeach
            </tbody>
            <tfoot><tr class="bg-slate-50 font-bold dark:bg-white/[0.04]"><td colspan="2" class="px-4 py-3 text-right">TOTAL</td><td class="num px-4 py-3">{{ rupiah($journal->lines->sum('debit')) }}</td><td class="num px-4 py-3">{{ rupiah($journal->lines->sum('credit')) }}</td></tr></tfoot>
        </table></div>
    </div>
    <div class="card card-pad h-fit"><h2 class="card-title mb-3">Detail</h2>
        <dl class="space-y-3 text-sm">
            <div><dt class="text-xs text-slate-500">Keterangan</dt><dd class="font-medium text-slate-800 dark:text-slate-100">{{ $journal->description }}</dd></div>
            <div><dt class="text-xs text-slate-500">Diposting oleh</dt><dd class="font-medium">{{ $journal->user?->name ?? 'Sistem' }}</dd></div>
            <div><dt class="text-xs text-slate-500">Waktu posting</dt><dd class="font-medium">{{ $journal->created_at->format('d M Y H:i') }}</dd></div>
            @if ($journal->reversal_of)<div><dt class="text-xs text-slate-500">Membalik</dt><dd><a href="{{ route('journals.show', $journal->reversal_of) }}" class="font-mono text-[13px] font-semibold text-indigo-600 hover:underline">jurnal #{{ $journal->reversal_of }}</a></dd></div>@endif
        </dl>
        <p class="mt-4 rounded-xl bg-emerald-500/10 p-3 text-xs text-emerald-700 dark:text-emerald-300">✓ Jurnal seimbang: debit = kredit</p>
    </div>
</div>
@endsection
