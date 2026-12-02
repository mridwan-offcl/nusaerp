@extends('layouts.app')
@section('title', 'Lead & Pipeline')

@section('content')
@php
    $canManage = auth()->user()->can('crm.manage');
    $blank = ['name' => '', 'company' => '', 'email' => '', 'phone' => '', 'source' => 'website', 'stage' => 'new', 'value' => 0, 'probability' => '', 'expected_close' => '', 'owner_id' => auth()->id(), 'lost_reason' => '', 'notes' => ''];
@endphp
<div x-data="{ modal: {{ $errors->any() ? 'true' : 'false' }}, form: @js(old() ? array_merge($blank, old()) : $blank) }">
<x-page-header title="Lead & Pipeline" subtitle="Seret kartu antar kolom untuk memindahkan tahap penjualan.">
    <x-slot:actions>
        <a href="{{ route('reports.show', 'pipeline') }}" class="btn btn-secondary"><x-icon name="chart-column" class="size-4" /> Laporan</a>
        @if ($canManage)<button type="button" class="btn btn-primary" @click="modal = true"><x-icon name="plus" class="size-4" /> Tambah Lead</button>@endif
    </x-slot:actions>
</x-page-header>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <x-stat label="Lead Aktif" :value="number_format($summary['open'])" icon="target" tone="indigo" hint="Belum menang / kalah" />
    <x-stat label="Nilai Pipeline" :value="rupiah($summary['pipeline'])" icon="wallet" tone="sky" hint="Total nilai peluang terbuka" />
    <x-stat label="Prakiraan Tertimbang" :value="rupiah($summary['weighted'])" icon="sparkles" tone="violet" hint="Nilai × probabilitas" />
    <x-stat label="Win Rate" :value="$summary['win_rate'].'%'" icon="trending-up" tone="emerald" :hint="'Menang '.rupiah($summary['won_value'])" />
</div>

<form method="GET" class="card mb-6 flex flex-wrap gap-3 p-4">
    <div class="relative min-w-[14rem] flex-1"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" /><input name="q" value="{{ $q }}" placeholder="Cari nama, perusahaan, email…" class="input pl-10"></div>
    <select name="owner_id" class="input !w-48" onchange="this.form.submit()"><option value="">Semua PIC</option>@foreach ($owners as $o)<option value="{{ $o->id }}" @selected(request('owner_id') == $o->id)>{{ $o->name }}</option>@endforeach</select>
    <select name="source" class="input !w-48" onchange="this.form.submit()"><option value="">Semua sumber</option>@foreach (\App\Models\Lead::SOURCES as $k => $l)<option value="{{ $k }}" @selected(request('source') === $k)>{{ $l }}</option>@endforeach</select>
    <button class="btn btn-secondary">Cari</button>
</form>

<div class="-mx-4 overflow-x-auto px-4 pb-4 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8" x-data="kanban({ stageUrl: '{{ route('leads.stage', '__ID__') }}' })">
    <div class="flex gap-4" style="min-width: max-content">
        @foreach ($stages as $s)
            <section class="tone-{{ $s['color'] }} flex w-72 shrink-0 flex-col rounded-2xl bg-slate-200/50 p-3 transition dark:bg-white/[0.04]" data-stage="{{ $s['key'] }}"
                :class="over === '{{ $s['key'] }}' ? 'ring-2 ring-indigo-400' : ''" @dragover.prevent="over = '{{ $s['key'] }}'" @dragleave="over = null" @drop.prevent="{{ $canManage ? "drop('".$s['key']."')" : '' }}">
                <header class="mb-3 flex items-center justify-between px-1">
                    <div class="flex items-center gap-2"><span class="size-2.5 rounded-full" style="background: var(--tone-solid)"></span><h3 class="text-sm font-semibold text-slate-800 dark:text-slate-100">{{ $s['label'] }}</h3><span class="rounded-full bg-white px-2 py-0.5 text-xs font-bold text-slate-500 dark:bg-white/10">{{ $s['items']->count() }}</span></div>
                    <span class="text-xs font-semibold tabular-nums text-slate-500">{{ short_money($s['value']) }}</span>
                </header>
                <div class="min-h-24 flex-1 space-y-3">
                    @foreach ($s['items'] as $l)
                        <article data-lead="{{ $l->id }}" @if ($canManage) draggable="true" @dragstart="start({{ $l->id }}, $event)" @endif class="card cursor-grab p-3.5 transition hover:shadow-lg active:cursor-grabbing">
                            <a href="{{ route('leads.show', $l) }}" class="block"><p class="font-semibold leading-snug text-slate-900 dark:text-white">{{ $l->company ?: $l->name }}</p><p class="text-xs text-slate-500">{{ $l->company ? $l->name : '' }}</p></a>
                            <div class="mt-2.5 flex items-center justify-between"><span class="text-sm font-bold tabular-nums text-slate-900 dark:text-white">{{ rupiah($l->value) }}</span><span class="text-xs font-semibold text-slate-500">{{ $l->probability }}%</span></div>
                            <div class="mt-2 h-1 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10"><div class="h-full rounded-full" style="width: {{ $l->probability }}%; background: var(--tone-solid)"></div></div>
                            <div class="mt-2.5 flex items-center justify-between text-xs text-slate-500">
                                <span class="inline-flex items-center gap-1"><x-icon name="user-round" class="size-3" />{{ $l->owner?->name ? explode(' ', $l->owner->name)[0] : '—' }}</span>
                                @if ($l->expected_close)<span class="inline-flex items-center gap-1 {{ $l->expected_close->isPast() && ! in_array($l->stage, ['won', 'lost']) ? 'font-semibold text-rose-500' : '' }}"><x-icon name="clock" class="size-3" />{{ tgl($l->expected_close, 'd M') }}</span>@endif
                                @if ($l->open_activities)<span class="rounded-full bg-amber-500/15 px-1.5 font-semibold text-amber-600">{{ $l->open_activities }} tugas</span>@endif
                            </div>
                            @if ($l->customer_id)<p class="mt-2 inline-flex items-center gap-1 text-[11px] font-semibold text-emerald-600"><x-icon name="circle-check" class="size-3" /> Sudah jadi pelanggan</p>@endif
                        </article>
                    @endforeach
                    @if ($s['items']->isEmpty())<p class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-xs text-slate-400 dark:border-white/10">Kosong</p>@endif
                </div>
            </section>
        @endforeach
    </div>
</div>

@if ($canManage)
<x-modal show="modal" title="Tambah Lead" width="max-w-xl">
    <form method="POST" action="{{ route('leads.store') }}" class="space-y-4">@csrf
        @include('crm._lead-fields', ['owners' => $owners])
        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="modal = false">Batal</button><button class="btn btn-primary"><x-icon name="check" class="size-4" /> Simpan</button></div>
    </form>
</x-modal>
@endif
</div>
@endsection
