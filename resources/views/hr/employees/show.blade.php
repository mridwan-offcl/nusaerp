@extends('layouts.app')
@section('title', $e->name)

@section('content')
<x-page-header :title="$e->name" :subtitle="$e->code.' · '.($e->position?->name ?? '—').' · '.($e->department?->name ?? '—')" :back="route('employees.index')">
    <x-slot:actions>
        <x-badge :tone="$e->statusColor()" dot class="!px-3 !py-1.5 !text-sm">{{ $e->statusLabel() }}</x-badge>
        @can('hr.manage')
            <a href="{{ route('employees.edit', $e) }}" class="btn btn-primary"><x-icon name="pencil" class="size-4" /> Ubah</a>
            <form method="POST" action="{{ route('employees.destroy', $e) }}" data-confirm="Hapus karyawan {{ $e->name }}? Hanya bisa bila belum punya riwayat absensi / cuti / gaji." data-confirm-title="Hapus Karyawan" data-confirm-button="Ya, hapus">@csrf @method('DELETE')<button class="btn btn-ghost text-rose-600"><x-icon name="trash-2" class="size-4" /></button></form>
        @endcan
    </x-slot:actions>
</x-page-header>

<div class="grid gap-6 xl:grid-cols-[22rem_1fr]">
    <div class="space-y-6">
        <div class="card card-pad text-center">
            @if ($e->photoUrl())<img src="{{ $e->photoUrl() }}" class="mx-auto size-28 rounded-3xl object-cover ring-4 ring-pink-100 dark:ring-pink-500/20" alt="">@else<span class="tone-pink tile tile-solid mx-auto size-28 !rounded-3xl text-3xl font-bold">{{ $e->initials() }}</span>@endif
            <h2 class="mt-4 text-lg font-bold text-slate-900 dark:text-white">{{ $e->name }}</h2><p class="text-sm text-slate-500">{{ $e->email }}</p>
            @if ($e->user)<x-badge :tone="$e->user->roleColor()" class="mt-3">Akun: {{ $e->user->roleLabel() }}</x-badge>@endif
            <dl class="mt-5 space-y-3 border-t border-slate-100 pt-5 text-left text-sm dark:border-white/[0.06]">
                @foreach ([['NIK', $e->nik], ['Telepon', $e->phone], ['Alamat', $e->address], ['Tanggal lahir', $e->birth_date ? tgl($e->birth_date) : null], ['Bergabung', tgl($e->join_date).' ('.$e->join_date->diffForHumans(null, true).')'], ['Status pajak', \App\Models\Employee::MARITAL[$e->marital_status] ?? $e->marital_status], ['Bank', $e->bank_name ? $e->bank_name.' · '.$e->bank_account : null]] as [$l, $v])
                    @if ($v)<div><dt class="text-xs text-slate-500">{{ $l }}</dt><dd class="font-medium text-slate-800 dark:text-slate-100">{{ $v }}</dd></div>@endif
                @endforeach
            </dl>
        </div>
    </div>
    <div class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <x-stat label="Gaji Pokok" :value="rupiah($e->basic_salary)" icon="wallet" tone="emerald" :hint="'Tunjangan '.rupiah($e->allowanceTotal())" />
            <x-stat label="Sisa Cuti Tahunan" :value="$e->leaveBalance().' / '.$e->leave_quota.' hari'" icon="calendar" tone="sky" />
            <x-stat label="Lembur Bulan Ini" :value="round($overtime / 60, 1).' jam'" icon="clock" tone="violet" :hint="$lateMinutes.' menit terlambat'" />
        </div>
        <div class="card card-pad"><h2 class="card-title mb-3">Kehadiran {{ tgl(now(), 'F Y') }}</h2>
            <div class="grid grid-cols-3 gap-3 sm:grid-cols-6 text-center">
                @foreach (\App\Models\Attendance::STATUSES as $k => [$l, $c])<div class="tone-{{ $c }} rounded-xl p-3" style="background: var(--tone-soft)"><p class="text-xl font-bold" style="color: var(--tone-text)">{{ $attSummary[$k] ?? 0 }}</p><p class="text-[11px] text-slate-500">{{ $l }}</p></div>@endforeach
            </div></div>
        <div class="grid gap-6 lg:grid-cols-2">
            <div class="card"><div class="p-5 pb-3"><h2 class="card-title">Riwayat Cuti</h2></div>
                <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">@forelse ($e->leaves as $l)<li class="flex items-center justify-between px-5 py-3 text-sm"><div><p class="font-medium text-slate-800 dark:text-slate-100">{{ $l->typeLabel() }} · {{ $l->days }} hari</p><p class="text-xs text-slate-500">{{ tgl($l->from_date, 'd M') }} – {{ tgl($l->to_date, 'd M Y') }}</p></div><x-badge :tone="$l->statusColor()" dot>{{ $l->statusLabel() }}</x-badge></li>@empty<li><x-empty icon="calendar" title="Belum ada cuti" /></li>@endforelse</ul></div>
            <div class="card"><div class="p-5 pb-3"><h2 class="card-title">Slip Gaji</h2></div>
                <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">@forelse ($payslips as $p)<li><a href="{{ route('payslips.show', $p) }}" class="flex items-center justify-between px-5 py-3 text-sm transition hover:bg-slate-50 dark:hover:bg-white/[0.03]"><div><p class="font-medium text-slate-800 dark:text-slate-100">{{ $p->run->periodLabel() }}</p><p class="text-xs text-slate-500">{{ $p->run->statusLabel() }}</p></div><span class="font-bold tabular-nums">{{ rupiah($p->net) }}</span></a></li>@empty<li><x-empty icon="wallet" title="Belum ada slip gaji" /></li>@endforelse</ul></div>
        </div>
    </div>
</div>
@endsection
