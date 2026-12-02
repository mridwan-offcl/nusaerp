@extends('layouts.app')
@section('title', 'Karyawan')

@section('content')
<x-page-header title="Karyawan" :subtitle="$summary['total'].' karyawan aktif · beban gaji bulanan '.rupiah($summary['payroll'])">
    <x-slot:actions>
        <a href="{{ route('reports.show', 'employees') }}" class="btn btn-secondary"><x-icon name="chart-column" class="size-4" /> Laporan</a>
        @can('hr.manage')<a href="{{ route('employees.create') }}" class="btn btn-primary"><x-icon name="user-plus" class="size-4" /> Tambah Karyawan</a>@endcan
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 sm:grid-cols-3">
    <x-stat label="Karyawan Aktif" :value="$summary['total']" icon="users" tone="pink" />
    <x-stat label="Tetap" :value="$summary['permanent']" icon="shield-check" tone="emerald" />
    <x-stat label="Kontrak" :value="$summary['contract']" icon="clock" tone="sky" />
</div>

<div class="card">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-4 dark:border-white/[0.06]">
        <div class="relative"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" /><input name="q" value="{{ $q }}" placeholder="Cari nama / kode…" class="input pl-10"></div>
        <select name="department_id" class="input" onchange="this.form.submit()"><option value="">Semua departemen</option>@foreach ($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>@endforeach</select>
        <select name="status" class="input" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (\App\Models\Employee::STATUSES as $k => $s)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $s[0] }}</option>@endforeach</select>
        <button class="btn btn-secondary">Cari</button>
    </form>
    <div class="grid gap-4 p-5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($employees as $e)
            <a href="{{ route('employees.show', $e) }}" class="group card flex items-center gap-4 p-4 transition hover:-translate-y-0.5 hover:shadow-lg {{ $e->is_active ? '' : 'opacity-60' }}">
                @if ($e->photoUrl())<img src="{{ $e->photoUrl() }}" class="size-14 rounded-2xl object-cover" alt="">@else<span class="tone-pink tile tile-solid size-14 !rounded-2xl text-base font-bold">{{ $e->initials() }}</span>@endif
                <div class="min-w-0 flex-1"><p class="truncate font-semibold text-slate-900 group-hover:text-indigo-600 dark:text-white">{{ $e->name }}</p><p class="truncate text-sm text-slate-500">{{ $e->position?->name ?? '—' }}</p>
                    <div class="mt-1.5 flex flex-wrap items-center gap-1.5"><x-badge :tone="$e->statusColor()" dot>{{ $e->statusLabel() }}</x-badge><span class="text-xs text-slate-400">{{ $e->department?->name }}</span>@if ($e->user)<x-icon name="key" class="size-3.5 text-indigo-400" title="Punya akun login" />@endif</div></div>
            </a>
        @empty
            <div class="sm:col-span-2 xl:col-span-3"><x-empty icon="users" title="Karyawan tidak ditemukan" /></div>
        @endforelse
    </div>
    {{ $employees->links() }}
</div>
@endsection
