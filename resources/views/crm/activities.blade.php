@extends('layouts.app')
@section('title', 'Aktivitas CRM')

@section('content')
@php $canManage = auth()->user()->can('crm.manage'); @endphp
<div x-data="{ modal: {{ $errors->any() ? 'true' : 'false' }} }">
<x-page-header title="Aktivitas CRM" subtitle="Telepon, meeting, kunjungan, dan tugas tindak lanjut tim sales.">
    <x-slot:actions>@if ($canManage)<button type="button" class="btn btn-primary" @click="modal = true"><x-icon name="plus" class="size-4" /> Catat Aktivitas</button>@endif</x-slot:actions>
</x-page-header>

<div class="mb-4 inline-flex rounded-xl bg-slate-200/60 p-1 dark:bg-white/[0.06]">
    @foreach (['open' => 'Terbuka', 'overdue' => 'Terlambat', 'done' => 'Selesai', 'all' => 'Semua'] as $k => $l)
        <a href="{{ route('activities.index', ['filter' => $k] + (request('mine') ? ['mine' => 1] : [])) }}" class="rounded-lg px-4 py-1.5 text-sm font-semibold transition {{ $filter === $k ? 'bg-white text-slate-900 shadow dark:bg-white/10 dark:text-white' : 'text-slate-500' }}">{{ $l }} @isset($counts[$k])<span class="ml-1 text-xs {{ $k === 'overdue' && $counts[$k] ? 'text-rose-500' : 'text-slate-400' }}">{{ $counts[$k] }}</span>@endisset</a>
    @endforeach
</div>
<a href="{{ route('activities.index', ['filter' => $filter, 'mine' => request('mine') ? null : 1]) }}" class="ml-2 text-sm font-medium {{ request('mine') ? 'text-indigo-600' : 'text-slate-500' }}">{{ request('mine') ? '✓ ' : '' }}Hanya milik saya</a>

<div class="card mt-4">
    <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
        @forelse ($activities as $a)
            @php $t = \App\Models\CrmActivity::TYPES[$a->type]; @endphp
            <li class="flex items-start gap-3 px-5 py-4">
                <span class="tone-{{ $t[2] }} tile size-10"><x-icon :name="$t[1]" class="size-5" /></span>
                <div class="min-w-0 flex-1">
                    <p class="font-semibold {{ $a->done_at ? 'text-slate-400 line-through' : 'text-slate-900 dark:text-white' }}">{{ $a->subject }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">{{ $t[0] }} · @if ($a->lead)<a href="{{ route('leads.show', $a->lead) }}" class="font-medium text-indigo-600 hover:underline">{{ $a->lead->company ?: $a->lead->name }}</a>@elseif ($a->customer)<a href="{{ route('customers.show', $a->customer_id) }}" class="font-medium text-indigo-600 hover:underline">{{ $a->customer->name }}</a>@else Umum @endif · {{ $a->user?->name }}</p>
                    @if ($a->notes)<p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $a->notes }}</p>@endif
                </div>
                <div class="text-right text-xs">@if ($a->done_at)<x-badge tone="emerald" dot>Selesai</x-badge>@elseif ($a->due_at)<span class="{{ $a->isOverdue() ? 'font-semibold text-rose-500' : 'text-slate-500' }}">{{ tgl($a->due_at, 'd M Y') }}<br>{{ $a->due_at->format('H:i') }}</span>@endif</div>
                @if ($canManage)<form method="POST" action="{{ route('activities.toggle', $a) }}">@csrf<button class="btn-icon" title="{{ $a->done_at ? 'Buka kembali' : 'Tandai selesai' }}"><x-icon :name="$a->done_at ? 'repeat' : 'check'" class="size-4" /></button></form>@endif
            </li>
        @empty
            <li><x-empty icon="check-check" title="Tidak ada aktivitas" text="Tidak ada aktivitas pada filter ini." /></li>
        @endforelse
    </ul>
    {{ $activities->links() }}
</div>

@if ($canManage)
<x-modal show="modal" title="Catat Aktivitas" width="max-w-lg">
    <form method="POST" action="{{ route('activities.store') }}" class="space-y-4">@csrf
        <div class="grid gap-4 sm:grid-cols-2">
            <x-select name="type" label="Jenis" required>@foreach (\App\Models\CrmActivity::TYPES as $k => $t)<option value="{{ $k }}">{{ $t[0] }}</option>@endforeach</x-select>
            <x-select name="lead_id" label="Terkait Lead"><option value="">— Umum —</option>@foreach ($leads as $l)<option value="{{ $l->id }}">{{ $l->company ?: $l->name }}</option>@endforeach</x-select>
            <x-input name="subject" label="Judul" required span="2" maxlength="200" />
            <x-input name="due_at" type="datetime-local" label="Jadwal / Batas Waktu" span="2" />
            <x-textarea name="notes" label="Catatan" span="2" rows="3" />
        </div>
        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="modal = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form>
</x-modal>
@endif
</div>
@endsection
