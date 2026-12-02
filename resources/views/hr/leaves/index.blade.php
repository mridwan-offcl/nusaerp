@extends('layouts.app')
@section('title', 'Cuti')

@section('content')
<div x-data="{ review: null, decision: 'approve' }">
<x-page-header title="Pengajuan Cuti" :subtitle="$pending.' pengajuan menunggu persetujuan'" />

<div class="card">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-4 dark:border-white/[0.06]">
        <div class="relative"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" /><input name="q" value="{{ request('q') }}" placeholder="Cari nama karyawan…" class="input pl-10"></div>
        <select name="status" class="input" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (\App\Models\Leave::STATUSES as $k => $s)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $s[0] }}</option>@endforeach</select>
        <select name="type" class="input" onchange="this.form.submit()"><option value="">Semua jenis</option>@foreach (\App\Models\Leave::TYPES as $k => $l)<option value="{{ $k }}" @selected(request('type') === $k)>{{ $l }}</option>@endforeach</select>
        <button class="btn btn-secondary">Cari</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Karyawan</th><th>Jenis</th><th>Tanggal</th><th class="num">Hari</th><th>Alasan</th><th>Status</th>@if ($canReview)<th></th>@endif</tr></thead>
        <tbody>
        @forelse ($leaves as $l)
            <tr><td><p class="font-semibold text-slate-900 dark:text-white">{{ $l->employee->name }}</p><p class="text-xs text-slate-500">{{ $l->employee->department?->name }} · sisa cuti {{ $l->employee->leaveBalance() }} hari</p></td>
                <td>{{ $l->typeLabel() }}</td><td class="whitespace-nowrap">{{ tgl($l->from_date, 'd M') }} – {{ tgl($l->to_date, 'd M Y') }}</td><td class="num font-semibold">{{ $l->days }}</td><td class="max-w-xs truncate text-slate-500">{{ $l->reason }}</td>
                <td><x-badge :tone="$l->statusColor()" dot>{{ $l->statusLabel() }}</x-badge>@if ($l->review_note)<p class="mt-1 text-xs text-slate-500">{{ $l->review_note }}</p>@endif</td>
                @if ($canReview)<td class="text-right">@if ($l->status === 'pending')<button type="button" class="btn btn-primary btn-sm" @click="review = {{ $l->id }}">Tinjau</button>@endif</td>@endif</tr>
        @empty
            <tr><td colspan="7"><x-empty icon="calendar" title="Belum ada pengajuan cuti" /></td></tr>
        @endforelse
        </tbody></table></div>
    {{ $leaves->links() }}
</div>

@if ($canReview)
    @foreach ($leaves->where('status', 'pending') as $l)
        <x-modal :show="'review === '.$l->id" title="Tinjau Pengajuan Cuti" width="max-w-md" close="review = null">
            <form method="POST" action="{{ route('hr.leaves.review', $l) }}" class="space-y-4" x-data="{ d: 'approve' }">@csrf
                <div class="rounded-xl bg-slate-50 p-4 text-sm dark:bg-white/[0.04]"><p class="font-semibold">{{ $l->employee->name }}</p><p class="text-slate-500">{{ $l->typeLabel() }} · {{ $l->days }} hari · {{ tgl($l->from_date, 'd M') }} – {{ tgl($l->to_date, 'd M Y') }}</p><p class="mt-2 text-slate-600 dark:text-slate-300">“{{ $l->reason }}”</p></div>
                <div class="grid grid-cols-2 gap-3"><label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl p-3 text-sm font-semibold ring-1 ring-slate-200 dark:ring-white/10" :class="d === 'approve' ? '!bg-emerald-500 text-white ring-0' : ''"><input type="radio" name="decision" value="approve" x-model="d" class="sr-only">Setujui</label>
                    <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl p-3 text-sm font-semibold ring-1 ring-slate-200 dark:ring-white/10" :class="d === 'reject' ? '!bg-rose-500 text-white ring-0' : ''"><input type="radio" name="decision" value="reject" x-model="d" class="sr-only">Tolak</label></div>
                <x-textarea name="note" label="Catatan (opsional)" rows="2" maxlength="250" />
                <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="review = null">Batal</button><button class="btn btn-primary">Kirim Keputusan</button></div>
            </form>
        </x-modal>
    @endforeach
@endif
</div>
@endsection
