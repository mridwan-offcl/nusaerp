@extends('layouts.app')
@section('title', $lead->name)

@section('content')
@php
    $canManage = auth()->user()->can('crm.manage');
    $form = ['name' => $lead->name, 'company' => $lead->company, 'email' => $lead->email, 'phone' => $lead->phone, 'source' => $lead->source, 'stage' => $lead->stage, 'value' => $lead->value, 'probability' => $lead->probability,
        'expected_close' => $lead->expected_close?->toDateString(), 'owner_id' => $lead->owner_id, 'lost_reason' => $lead->lost_reason, 'notes' => $lead->notes];
@endphp
<div x-data="{ modal: {{ $errors->any() && ! $errors->has('subject') ? 'true' : 'false' }}, act: false, form: @js(old() && ! $errors->has('subject') ? array_merge($form, old()) : $form) }">
<x-page-header :title="$lead->company ?: $lead->name" :subtitle="$lead->company ? $lead->name : 'Lead'" :back="route('leads.index')">
    <x-slot:actions>
        <x-badge :tone="$lead->stageColor()" dot class="!px-3 !py-1.5 !text-sm">{{ $lead->stageLabel() }}</x-badge>
        @if ($canManage)
            <button type="button" class="btn btn-secondary" @click="modal = true"><x-icon name="pencil" class="size-4" /> Ubah</button>
            @unless ($lead->customer_id)
                <form method="POST" action="{{ route('leads.convert', $lead) }}" data-confirm="Buat pelanggan baru dari lead ini? Data kontak akan disalin." data-confirm-title="Konversi ke Pelanggan" data-confirm-button="Ya, konversi" data-confirm-tone="primary">@csrf<button class="btn btn-success"><x-icon name="user-plus" class="size-4" /> Jadikan Pelanggan</button></form>
            @else<a href="{{ route('customers.show', $lead->customer_id) }}" class="btn btn-secondary"><x-icon name="users" class="size-4" /> Lihat Pelanggan</a>@endunless
            <form method="POST" action="{{ route('leads.destroy', $lead) }}" data-confirm="Hapus lead ini beserta aktivitasnya?" data-confirm-title="Hapus Lead" data-confirm-button="Ya, hapus">@csrf @method('DELETE')<button class="btn btn-ghost text-rose-600"><x-icon name="trash-2" class="size-4" /></button></form>
        @endif
    </x-slot:actions>
</x-page-header>

<div class="grid gap-6 xl:grid-cols-[22rem_1fr]">
    <div class="space-y-6">
        <div class="card card-pad">
            <div class="grid grid-cols-2 gap-3 text-center"><div class="rounded-xl bg-indigo-500/10 p-3"><p class="text-lg font-bold text-indigo-600 dark:text-indigo-300">{{ rupiah($lead->value) }}</p><p class="text-xs text-slate-500">Nilai peluang</p></div>
                <div class="rounded-xl bg-emerald-500/10 p-3"><p class="text-lg font-bold text-emerald-600 dark:text-emerald-300">{{ $lead->probability }}%</p><p class="text-xs text-slate-500">Probabilitas</p></div></div>
            <dl class="mt-5 space-y-3 text-sm">
                @foreach ([['Email', $lead->email], ['Telepon', $lead->phone], ['Sumber', \App\Models\Lead::SOURCES[$lead->source] ?? $lead->source], ['PIC', $lead->owner?->name], ['Target closing', $lead->expected_close ? tgl($lead->expected_close) : null], ['Alasan kalah', $lead->lost_reason]] as [$l, $v])
                    @if ($v)<div><dt class="text-xs text-slate-500">{{ $l }}</dt><dd class="font-medium text-slate-800 dark:text-slate-100">{{ $v }}</dd></div>@endif
                @endforeach
                @if ($lead->notes)<div><dt class="text-xs text-slate-500">Catatan</dt><dd class="whitespace-pre-line text-slate-700 dark:text-slate-300">{{ $lead->notes }}</dd></div>@endif
            </dl>
            @if ($canManage)
                <p class="mt-5 mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Pindahkan tahap</p>
                <div class="flex flex-wrap gap-1.5">
                    @foreach (\App\Models\Lead::STAGES as $k => $m)
                        <form method="POST" action="{{ route('leads.stage', $lead) }}">@csrf<input type="hidden" name="stage" value="{{ $k }}"><button class="tone-{{ $m[1] }} badge {{ $lead->stage === $k ? 'ring-2 ring-current' : 'opacity-70 hover:opacity-100' }}">{{ $m[0] }}</button></form>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <div class="card">
        <div class="flex items-center justify-between p-5 pb-3"><h2 class="card-title">Aktivitas</h2>@if ($canManage)<button type="button" class="btn btn-primary btn-sm" @click="act = true"><x-icon name="plus" class="size-4" /> Catat Aktivitas</button>@endif</div>
        <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
            @forelse ($lead->activities as $a)
                @php $t = \App\Models\CrmActivity::TYPES[$a->type]; @endphp
                <li class="flex items-start gap-3 px-5 py-4">
                    <span class="tone-{{ $t[2] }} tile size-10"><x-icon :name="$t[1]" class="size-5" /></span>
                    <div class="min-w-0 flex-1"><p class="font-semibold {{ $a->done_at ? 'text-slate-400 line-through' : 'text-slate-900 dark:text-white' }}">{{ $a->subject }}</p>
                        @if ($a->notes)<p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">{{ $a->notes }}</p>@endif
                        <p class="mt-1 text-xs text-slate-500">{{ $t[0] }} · {{ $a->user?->name }} · @if ($a->done_at)selesai {{ $a->done_at->diffForHumans() }}@elseif ($a->due_at)<span class="{{ $a->isOverdue() ? 'font-semibold text-rose-500' : '' }}">jatuh tempo {{ tgl($a->due_at, 'd M Y H:i') }}</span>@else dicatat {{ $a->created_at->diffForHumans() }}@endif</p></div>
                    @if ($canManage)<div class="flex gap-1"><form method="POST" action="{{ route('activities.toggle', $a) }}">@csrf<button class="btn-icon" title="{{ $a->done_at ? 'Buka kembali' : 'Tandai selesai' }}"><x-icon :name="$a->done_at ? 'repeat' : 'check'" class="size-4" /></button></form>
                        <form method="POST" action="{{ route('activities.destroy', $a) }}" data-confirm="Hapus aktivitas ini?" data-confirm-button="Ya, hapus">@csrf @method('DELETE')<button class="btn-icon hover:!text-rose-600"><x-icon name="trash-2" class="size-4" /></button></form></div>@endif
                </li>
            @empty
                <li><x-empty icon="clock" title="Belum ada aktivitas" text="Catat telepon, meeting, atau tugas tindak lanjut." /></li>
            @endforelse
        </ul>
    </div>
</div>

@if ($canManage)
<x-modal show="modal" title="Ubah Lead" width="max-w-xl">
    <form method="POST" action="{{ route('leads.update', $lead) }}" class="space-y-4">@csrf @method('PUT')
        @include('crm._lead-fields', ['owners' => $owners])
        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="modal = false">Batal</button><button class="btn btn-primary"><x-icon name="check" class="size-4" /> Simpan</button></div>
    </form>
</x-modal>
<x-modal show="act" title="Catat Aktivitas" width="max-w-lg">
    <form method="POST" action="{{ route('activities.store') }}" class="space-y-4">@csrf<input type="hidden" name="lead_id" value="{{ $lead->id }}">
        <div class="grid gap-4 sm:grid-cols-2">
            <x-select name="type" label="Jenis" required>@foreach (\App\Models\CrmActivity::TYPES as $k => $t)<option value="{{ $k }}">{{ $t[0] }}</option>@endforeach</x-select>
            <x-input name="due_at" type="datetime-local" label="Jadwal / Batas Waktu" />
            <x-input name="subject" label="Judul" required span="2" maxlength="200" />
            <x-textarea name="notes" label="Catatan" span="2" rows="3" />
            <label class="flex items-center gap-2 text-sm text-slate-600 sm:col-span-2 dark:text-slate-300"><input type="checkbox" name="done" value="1" class="check"> Sudah dilakukan</label>
        </div>
        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="act = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
    </form>
</x-modal>
@endif
</div>
@endsection
