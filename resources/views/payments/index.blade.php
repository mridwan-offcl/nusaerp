@extends('layouts.app')
@section('title', 'Pembayaran')

@section('content')
<x-page-header title="Pembayaran" subtitle="Seluruh penerimaan dari pelanggan dan pembayaran ke pemasok. Pembayaran dicatat dari halaman faktur." />

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-stat label="Total Penerimaan" :value="rupiah($sum->incoming)" icon="arrow-down-to-line" tone="emerald" hint="Dari pelanggan" />
    <x-stat label="Total Pembayaran" :value="rupiah($sum->outgoing)" icon="arrow-up-from-line" tone="rose" hint="Ke pemasok" />
    <x-stat label="Selisih" :value="rupiah($sum->incoming - $sum->outgoing)" icon="scale" tone="indigo" hint="Penerimaan − pembayaran" />
</div>

<div class="card">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-6 dark:border-white/[0.06]">
        <div class="relative lg:col-span-2"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" /><input name="q" value="{{ request('q') }}" placeholder="Cari nomor / referensi / faktur…" class="input pl-10"></div>
        <select name="direction" class="input"><option value="">Semua arah</option><option value="in" @selected(request('direction') === 'in')>Penerimaan</option><option value="out" @selected(request('direction') === 'out')>Pembayaran</option></select>
        <select name="account_id" class="input"><option value="">Semua akun</option>@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected(request('account_id') == $a->id)>{{ $a->name }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ request('from') }}" class="input"><div class="flex gap-2"><input type="date" name="to" value="{{ request('to') }}" class="input"><button class="btn btn-secondary" aria-label="Terapkan"><x-icon name="filter" class="size-4" /></button></div>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Nomor</th><th>Tanggal</th><th>Faktur</th><th>Pihak</th><th>Akun</th><th>Metode</th><th class="num">Jumlah</th><th>Status</th></tr></thead>
        <tbody>
        @forelse ($payments as $p)
            @php $d = $p->document; $in = $p->direction === 'in'; @endphp
            <tr class="{{ $p->status === 'void' ? 'opacity-50' : '' }}">
                <td class="font-mono text-[13px] font-semibold">{{ $p->number }}</td><td>{{ tgl($p->date) }}</td>
                <td><a href="{{ route('documents.show', ['slug' => $d->cfg()['route'], 'document' => $d]) }}" class="font-mono text-[13px] text-indigo-600 hover:underline">{{ $d->number }}</a></td>
                <td>{{ ($in ? $d->customer : $d->supplier)?->name }}</td><td>{{ $p->account->name }}</td><td>{{ \App\Models\Payment::METHODS[$p->method] ?? $p->method }}</td>
                <td class="num font-semibold {{ $in ? 'text-emerald-600' : 'text-rose-600' }}">{{ $in ? '+' : '-' }}{{ rupiah($p->amount) }}</td>
                <td>@if ($p->status === 'void')<x-badge tone="slate">Batal</x-badge>@else<x-badge :tone="$in ? 'emerald' : 'rose'" dot>{{ $in ? 'Terima' : 'Bayar' }}</x-badge>@endif</td>
            </tr>
        @empty
            <tr><td colspan="8"><x-empty icon="wallet" title="Belum ada pembayaran" /></td></tr>
        @endforelse
        </tbody></table></div>
    {{ $payments->links() }}
</div>
@endsection
