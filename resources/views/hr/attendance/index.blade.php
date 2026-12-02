@extends('layouts.app')
@section('title', 'Absensi')

@section('content')
@php $canManage = auth()->user()->can('hr.manage'); @endphp
<div x-data="{ modal: {{ $errors->any() ? 'true' : 'false' }}, emp: '{{ old('employee_id') }}', empName: '', status: '{{ old('status', 'present') }}', inT: '{{ old('check_in') }}', outT: '{{ old('check_out') }}', notes: '{{ old('notes') }}',
    open(id, name, s, i, o) { this.emp = id; this.empName = name; this.status = s || 'present'; this.inT = i || ''; this.outT = o || ''; this.modal = true } }">
<x-page-header title="Absensi" :subtitle="$view === 'day' ? tgl($date, 'l, d F Y') : 'Rekap '.tgl($month.'-01', 'F Y')">
    <x-slot:actions>
        <div class="inline-flex rounded-xl bg-slate-200/60 p-1 dark:bg-white/[0.06]">
            <a href="{{ route('attendance.index', ['view' => 'day', 'date' => $date]) }}" class="rounded-lg px-4 py-1.5 text-sm font-semibold {{ $view === 'day' ? 'bg-white text-slate-900 shadow dark:bg-white/10 dark:text-white' : 'text-slate-500' }}">Harian</a>
            <a href="{{ route('attendance.index', ['view' => 'month', 'month' => $month]) }}" class="rounded-lg px-4 py-1.5 text-sm font-semibold {{ $view === 'month' ? 'bg-white text-slate-900 shadow dark:bg-white/10 dark:text-white' : 'text-slate-500' }}">Bulanan</a>
        </div>
        <form method="GET">@if ($view === 'day')<input type="hidden" name="view" value="day"><input type="date" name="date" value="{{ $date }}" max="{{ today()->toDateString() }}" class="input" onchange="this.form.submit()">
            @else<input type="hidden" name="view" value="month"><input type="month" name="month" value="{{ $month }}" class="input" onchange="this.form.submit()">@endif</form>
    </x-slot:actions>
</x-page-header>

@if ($view === 'day')
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
        <x-stat label="Hadir" :value="$summary['present']" icon="circle-check" tone="emerald" /><x-stat label="Terlambat" :value="$summary['late']" icon="clock" tone="amber" />
        <x-stat label="Cuti / Sakit / Izin" :value="$summary['away']" icon="calendar" tone="sky" /><x-stat label="Alpa" :value="$summary['absent']" icon="circle-x" tone="rose" /><x-stat label="Belum Ada Data" :value="$summary['none']" icon="info" tone="slate" />
    </div>
    <div class="card"><div class="table-wrap"><table class="table">
        <thead><tr><th>Karyawan</th><th>Departemen</th><th>Masuk</th><th>Pulang</th><th>Status</th><th class="num">Telat</th><th class="num">Lembur</th>@if ($canManage)<th></th>@endif</tr></thead>
        <tbody>
        @foreach ($rows as $r)
            @php $e = $r['employee']; $a = $r['att']; @endphp
            <tr><td><a href="{{ route('employees.show', $e) }}" class="flex items-center gap-3"><span class="tone-pink tile tile-solid size-9 !rounded-full text-[11px] font-bold">{{ $e->initials() }}</span><span class="font-semibold text-slate-900 hover:text-indigo-600 dark:text-white">{{ $e->name }}</span></a></td>
                <td class="text-slate-500">{{ $e->department?->name }}</td><td class="tabular-nums">{{ $a?->check_in ? substr($a->check_in, 0, 5) : '—' }}</td><td class="tabular-nums">{{ $a?->check_out ? substr($a->check_out, 0, 5) : '—' }}</td>
                <td>@if ($a)<x-badge :tone="$a->statusColor()" dot>{{ $a->statusLabel() }}</x-badge>@else<span class="text-slate-400">Belum ada</span>@endif</td>
                <td class="num">{{ $a && $a->late_minutes ? $a->late_minutes.' mnt' : '—' }}</td><td class="num">{{ $a && $a->overtime_minutes ? round($a->overtime_minutes / 60, 1).' jam' : '—' }}</td>
                @if ($canManage)<td class="text-right"><button type="button" class="btn-icon" title="Input / ubah" @click="open({{ $e->id }}, @js($e->name), '{{ $a?->status }}', '{{ $a?->check_in ? substr($a->check_in, 0, 5) : '' }}', '{{ $a?->check_out ? substr($a->check_out, 0, 5) : '' }}')"><x-icon name="pencil" class="size-4" /></button></td>@endif</tr>
        @endforeach
        </tbody></table></div></div>
@else
    <div class="card"><div class="table-wrap"><table class="table">
        <thead><tr><th>Karyawan</th><th class="num">Hadir</th><th class="num">Terlambat</th><th class="num">Menit Telat</th><th class="num">Cuti</th><th class="num">Sakit</th><th class="num">Izin</th><th class="num">Alpa</th><th class="num">Lembur (jam)</th></tr></thead>
        <tbody>@foreach ($recap as $r)<tr><td><p class="font-semibold text-slate-900 dark:text-white">{{ $r['employee']->name }}</p><p class="text-xs text-slate-500">{{ $r['employee']->department?->name }}</p></td>
            <td class="num font-semibold text-emerald-600">{{ $r['present'] }}</td><td class="num">{{ $r['late'] }}</td><td class="num">{{ $r['late_min'] }}</td><td class="num">{{ $r['leave'] }}</td><td class="num">{{ $r['sick'] }}</td><td class="num">{{ $r['permit'] }}</td>
            <td class="num {{ $r['absent'] ? 'font-semibold text-rose-600' : '' }}">{{ $r['absent'] }}</td><td class="num">{{ round($r['overtime'] / 60, 1) }}</td></tr>@endforeach</tbody></table></div></div>
@endif

@if ($canManage)
<x-modal show="modal" title="Input / Ubah Absensi" width="max-w-md">
    <form method="POST" action="{{ route('attendance.store') }}" class="space-y-4">@csrf
        <input type="hidden" name="employee_id" :value="emp"><input type="hidden" name="date" value="{{ $date }}">
        <p class="text-sm"><b x-text="empName"></b> · {{ tgl($date, 'd F Y') }}</p>
        <div><label class="label">Status</label><select name="status" x-model="status" class="input">@foreach (\App\Models\Attendance::STATUSES as $k => $s)<option value="{{ $k }}">{{ $s[0] }}</option>@endforeach</select></div>
        <div class="grid grid-cols-2 gap-4" x-show="['present','late'].includes(status)"><div><label class="label">Jam Masuk</label><input type="time" name="check_in" x-model="inT" class="input"></div><div><label class="label">Jam Pulang</label><input type="time" name="check_out" x-model="outT" class="input"></div></div>
        <div><label class="label">Catatan</label><input name="notes" x-model="notes" class="input" maxlength="200"></div>
        @error('check_out')<p class="error-text">{{ $message }}</p>@enderror
        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="modal = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form>
</x-modal>
@endif
</div>
@endsection
