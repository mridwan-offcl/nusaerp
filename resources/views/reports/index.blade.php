@extends('layouts.app')
@section('title', 'Laporan')

@section('content')
<x-page-header title="Pusat Laporan" subtitle="Pilih laporan, atur filter, lalu lihat, cetak, atau ekspor ke PDF / CSV. Semua angka dihitung langsung dari transaksi." />

@foreach ($groups as $group => $reports)
    <h2 class="mt-2 mb-3 text-sm font-semibold tracking-wide text-slate-500 uppercase">{{ $group }}</h2>
    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @foreach ($reports as $key => $r)
            <a href="{{ route('reports.show', $key) }}" class="tone-{{ $r[3] }} card group relative flex gap-4 overflow-hidden p-5 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-900/10 dark:hover:ring-white/15">
                <div class="pointer-events-none absolute -top-10 -right-10 size-32 rounded-full opacity-20 blur-3xl transition group-hover:opacity-50" style="background: var(--tone-solid)"></div>
                <span class="tile tile-solid size-11 shrink-0"><x-icon :name="$r[2]" class="size-5" /></span>
                <div class="min-w-0"><h3 class="font-semibold text-slate-900 dark:text-white">{{ $r[0] }}</h3><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $r[1] }}</p>
                    <span class="mt-2 inline-flex items-center gap-1 text-sm font-semibold" style="color: var(--tone-text)">Buka <x-icon name="arrow-right" class="size-4 transition group-hover:translate-x-1" /></span></div>
            </a>
        @endforeach
    </div>
@endforeach
@can('inventory.view')
    <h2 class="mb-3 text-sm font-semibold tracking-wide text-slate-500 uppercase">Lainnya</h2>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        <a href="{{ route('stock.card') }}" class="tone-sky card group flex gap-4 p-5 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-900/10"><span class="tile tile-solid size-11 shrink-0"><x-icon name="book-text" class="size-5" /></span><div><h3 class="font-semibold text-slate-900 dark:text-white">Kartu Stok</h3><p class="mt-1 text-sm text-slate-500">Riwayat pergerakan satu produk dengan saldo berjalan.</p></div></a>
        @can('analytics.view')<a href="{{ route('analytics.index') }}" class="tone-violet card group flex gap-4 p-5 transition hover:-translate-y-1 hover:shadow-xl hover:shadow-slate-900/10"><span class="tile tile-solid size-11 shrink-0"><x-icon name="chart-pie" class="size-5" /></span><div><h3 class="font-semibold text-slate-900 dark:text-white">Analitik & BI</h3><p class="mt-1 text-sm text-slate-500">Tren, profitabilitas, ABC, dan kinerja pemasok.</p></div></a>@endcan
    </div>
@endcan
@endsection
