@extends('layouts.app')
@section('title', 'Portal Karyawan')

@section('content')
<div x-data="{ leave: {{ $errors->any() ? 'true' : 'false' }}, clock: '' , init() { const t = () => this.clock = new Date().toLocaleTimeString('id-ID'); t(); setInterval(t, 1000); } }">
<x-page-header :title="'Halo, '.explode(' ', $e->name)[0].'!'" :subtitle="($e->position?->name ?? 'Karyawan').' · '.($e->department?->name ?? '—').' · '.$e->code">
    <x-slot:actions><button type="button" class="btn btn-primary" @click="leave = true"><x-icon name="calendar" class="size-4" /> Ajukan Cuti</button></x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-6 lg:grid-cols-[1fr_1.4fr]">
    <div class="card card-pad text-center">
        <p class="text-xs font-semibold tracking-wide text-slate-500 uppercase">{{ tgl(now(), 'l, d F Y') }}</p>
        <p class="mt-2 text-5xl font-extrabold tabular-nums tracking-tight text-slate-900 dark:text-white" x-text="clock"></p>
        <p class="mt-1 text-sm text-slate-500">Jam kerja {{ setting('work_start') }} – {{ setting('work_end') }}</p>
        <div class="mt-6 grid grid-cols-2 gap-3">
            <form method="POST" action="{{ route('self.clockin') }}">@csrf<button class="btn btn-success w-full py-3" @disabled($today?->check_in)><x-icon name="arrow-down-to-line" class="size-4" /> Absen Masuk</button></form>
            <form method="POST" action="{{ route('self.clockout') }}">@csrf<button class="btn btn-primary w-full py-3" @disabled(! $today?->check_in || $today?->check_out)><x-icon name="arrow-up-from-line" class="size-4" /> Absen Pulang</button></form>
        </div>
        @if ($today)<p class="mt-4 text-sm text-slate-600 dark:text-slate-300">Masuk <b>{{ $today->check_in ? substr($today->check_in, 0, 5) : '—' }}</b> · Pulang <b>{{ $today->check_out ? substr($today->check_out, 0, 5) : '—' }}</b> <x-badge :tone="$today->statusColor()" dot class="ml-1">{{ $today->statusLabel() }}</x-badge></p>@endif
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <x-stat label="Hadir Bulan Ini" :value="$summary['present'].' hari'" icon="circle-check" tone="emerald" /><x-stat label="Terlambat" :value="$summary['late'].' kali'" icon="clock" tone="amber" />
        <x-stat label="Sisa Cuti Tahunan" :value="$balance.' hari'" icon="calendar" tone="sky" :hint="'Jatah '.$e->leave_quota.' hari'" /><x-stat label="Lembur" :value="round($summary['overtime'] / 60, 1).' jam'" icon="zap" tone="violet" />
    </div>
</div>

<div class="grid gap-6 xl:grid-cols-3">
    <div class="card"><div class="p-5 pb-3"><h2 class="card-title">Riwayat Absensi Bulan Ini</h2></div>
        <ul class="max-h-96 divide-y divide-slate-100 overflow-y-auto dark:divide-white/[0.06]">@forelse ($attendances as $a)<li class="flex items-center justify-between px-5 py-2.5 text-sm"><div><p class="font-medium text-slate-800 dark:text-slate-100">{{ tgl($a->date, 'D, d M') }}</p><p class="text-xs text-slate-500">{{ $a->check_in ? substr($a->check_in, 0, 5) : '—' }} – {{ $a->check_out ? substr($a->check_out, 0, 5) : '—' }}</p></div><x-badge :tone="$a->statusColor()" dot>{{ $a->statusLabel() }}</x-badge></li>@empty<li><x-empty icon="clock" title="Belum ada absensi" /></li>@endforelse</ul></div>
    <div class="card"><div class="p-5 pb-3"><h2 class="card-title">Pengajuan Cuti Saya</h2></div>
        <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">@forelse ($leaves as $l)<li class="px-5 py-3 text-sm"><div class="flex items-center justify-between"><p class="font-medium text-slate-800 dark:text-slate-100">{{ $l->typeLabel() }} · {{ $l->days }} hari</p><x-badge :tone="$l->statusColor()" dot>{{ $l->statusLabel() }}</x-badge></div><p class="text-xs text-slate-500">{{ tgl($l->from_date, 'd M') }} – {{ tgl($l->to_date, 'd M Y') }}</p>
            @if ($l->status === 'pending')<form method="POST" action="{{ route('self.leave.cancel', $l) }}" class="mt-1" data-confirm="Batalkan pengajuan cuti ini?" data-confirm-button="Ya, batalkan">@csrf<button class="text-xs font-semibold text-rose-600 hover:underline">Batalkan</button></form>@endif</li>@empty<li><x-empty icon="calendar" title="Belum ada pengajuan" /></li>@endforelse</ul></div>
    <div class="card"><div class="p-5 pb-3"><h2 class="card-title">Slip Gaji</h2></div>
        <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">@forelse ($payslips as $p)<li><a href="{{ route('self.payslip', $p) }}" class="flex items-center justify-between px-5 py-3 text-sm transition hover:bg-slate-50 dark:hover:bg-white/[0.03]"><div><p class="font-medium text-slate-800 dark:text-slate-100">{{ $p->run->periodLabel() }}</p><p class="text-xs text-slate-500">{{ $p->run->statusLabel() }}</p></div><div class="flex items-center gap-2"><span class="font-bold tabular-nums">{{ rupiah($p->net) }}</span><a href="{{ route('self.payslip.pdf', $p) }}" class="btn-icon" title="Unduh PDF" onclick="event.stopPropagation()"><x-icon name="file-down" class="size-4" /></a></div></a></li>@empty<li><x-empty icon="wallet" title="Belum ada slip gaji" /></li>@endforelse</ul></div>
</div>

<x-modal show="leave" title="Ajukan Cuti" width="max-w-md">
    <form method="POST" action="{{ route('self.leave') }}" class="space-y-4">@csrf
        <x-select name="type" label="Jenis" required>@foreach (\App\Models\Leave::TYPES as $k => $l)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $l }}</option>@endforeach</x-select>
        <div class="grid grid-cols-2 gap-4"><x-input name="from_date" type="date" label="Mulai" :value="today()->addDay()->toDateString()" :min="today()->toDateString()" required /><x-input name="to_date" type="date" label="Selesai" :value="today()->addDay()->toDateString()" :min="today()->toDateString()" required /></div>
        <x-textarea name="reason" label="Alasan" rows="2" maxlength="250" required />
        <p class="text-xs text-slate-500">Sisa cuti tahunan Anda: <b>{{ $balance }} hari</b>. Hari Sabtu/Minggu tidak dihitung.</p>
        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="leave = false">Batal</button><button class="btn btn-primary">Kirim Pengajuan</button></div>
    </form>
</x-modal>
</div>
@endsection
