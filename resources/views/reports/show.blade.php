@extends('layouts.app')
@section('title', $title)

@section('content')
@php
    $canExport = auth()->user()->can('reports.export');
    $q = request()->query();
    $filters = $filters ?? [];
    $statusTone = ['Habis' => 'rose', 'Menipis' => 'amber', 'Aman' => 'emerald'];
@endphp

<x-page-header :title="$title" :subtitle="$subtitle" :back="route('reports.index')">
    <x-slot:actions>
        <button type="button" onclick="window.print()" class="btn btn-secondary"><x-icon name="printer" class="size-4" /> Cetak</button>
        @if ($canExport)
            <a href="{{ route('reports.show', ['report' => $key] + $q + ['format' => 'csv']) }}" class="btn btn-secondary"><x-icon name="file-spreadsheet" class="size-4 text-emerald-600" /> CSV</a>
            <a href="{{ route('reports.show', ['report' => $key] + $q + ['format' => 'pdf']) }}" class="btn btn-primary"><x-icon name="file-down" class="size-4" /> Unduh PDF</a>
        @endif
    </x-slot:actions>
</x-page-header>

@if ($filters)
<form method="GET" class="card no-print mb-6 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
    @if (in_array('date', $filters))
        <div><label class="label">Dari tanggal</label><input type="date" name="from" value="{{ request('from', now()->startOfMonth()->toDateString()) }}" class="input"></div>
        <div><label class="label">Sampai tanggal</label><input type="date" name="to" value="{{ request('to', now()->toDateString()) }}" class="input"></div>
    @endif
    @if (in_array('asof', $filters))<div><label class="label">Per tanggal</label><input type="date" name="asof" value="{{ request('asof', now()->toDateString()) }}" class="input"></div>@endif
    @if (in_array('month', $filters))<div><label class="label">Bulan</label><input type="month" name="month" value="{{ request('month', now()->format('Y-m')) }}" class="input"></div>@endif
    @if (in_array('year', $filters))<div><label class="label">Tahun</label><input type="number" name="year" min="2000" max="2100" value="{{ request('year', date('Y')) }}" class="input"></div>@endif
    @if (in_array('budget', $filters))
        <div><label class="label">Tahun</label><input type="number" name="year" value="{{ request('year', date('Y')) }}" class="input"></div>
        <div><label class="label">Bulan dari</label><select name="m1" class="input">@foreach (range(1, 12) as $m)<option value="{{ $m }}" @selected(request('m1', 1) == $m)>{{ $m }}</option>@endforeach</select></div>
        <div><label class="label">Bulan sampai</label><select name="m2" class="input">@foreach (range(1, 12) as $m)<option value="{{ $m }}" @selected(request('m2', date('n')) == $m)>{{ $m }}</option>@endforeach</select></div>
    @endif
    @if (in_array('period', $filters))<div><label class="label">Periode payroll</label><select name="period" class="input">@foreach ($runs ?? [] as $p)<option value="{{ $p }}" @selected(request('period', $runs[0] ?? null) === $p)>{{ $p }}</option>@endforeach</select></div>@endif
    @if (in_array('account', $filters))<div class="lg:col-span-2"><label class="label">Akun</label><select name="account_id" class="input">@foreach ($accounts as $a)<option value="{{ $a->id }}" @selected(request('account_id', $accounts->firstWhere('code', '1-1200')?->id) == $a->id)>{{ $a->code }} — {{ $a->name }}</option>@endforeach</select></div>@endif
    @if (in_array('warehouse', $filters))<div><label class="label">Gudang</label><select name="warehouse_id" class="input"><option value="">Semua gudang</option>@foreach ($warehouses as $w)<option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>@endif
    @if (in_array('category', $filters))<div><label class="label">Kategori</label><select name="category_id" class="input"><option value="">Semua kategori</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>@endif
    @if (in_array('stockstatus', $filters))<div><label class="label">Kondisi stok</label><select name="status" class="input"><option value="">Semua</option><option value="ok" @selected(request('status') === 'ok')>Aman</option><option value="low" @selected(request('status') === 'low')>Menipis</option><option value="out" @selected(request('status') === 'out')>Habis</option></select></div>@endif
    @if (in_array('customer', $filters))<div><label class="label">Pelanggan</label><select name="customer_id" class="input"><option value="">Semua</option>@foreach ($customers as $c)<option value="{{ $c->id }}" @selected(request('customer_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>@endif
    @if (in_array('supplier', $filters))<div><label class="label">Pemasok</label><select name="supplier_id" class="input"><option value="">Semua</option>@foreach ($suppliers as $c)<option value="{{ $c->id }}" @selected(request('supplier_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>@endif
    @if (in_array('department', $filters))<div><label class="label">Departemen</label><select name="department_id" class="input"><option value="">Semua</option>@foreach ($departments as $d)<option value="{{ $d->id }}" @selected(request('department_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>@endif
    <div class="flex items-end"><button class="btn btn-primary w-full"><x-icon name="filter" class="size-4" /> Terapkan</button></div>
</form>
@endif

<div class="card">
    <div class="hidden border-b border-slate-200 px-6 py-5 print:block"><h2 class="text-xl font-bold">{{ setting('company_name') }}</h2><p class="text-sm">{{ $title }} — {{ $subtitle }}</p></div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr>@foreach ($columns as $c)<th class="{{ ($c['align'] ?? '') === 'right' ? 'num' : '' }}">{{ $c['label'] }}</th>@endforeach</tr></thead>
            <tbody>
            @forelse ($rows as $row)
                @php $style = $row['_style'] ?? null; @endphp
                <tr class="{{ match ($style) { 'head' => '!bg-slate-50 dark:!bg-white/[0.04]', 'total' => 'font-semibold', 'grand' => '!bg-indigo-50 font-bold dark:!bg-indigo-500/10', default => '' } }}">
                    @foreach ($columns as $c)
                        @php $v = $row[$c['key']] ?? ''; $type = $c['type'] ?? 'text'; @endphp
                        <td class="{{ ($c['align'] ?? '') === 'right' ? 'num' : '' }} {{ in_array($style, ['head', 'grand']) ? 'text-slate-900 dark:text-white' : '' }}" @if ($loop->first && ! empty($row['_indent'])) style="padding-left: {{ 1 + $row['_indent'] * 1.5 }}rem" @endif>
                            @if ($type === 'status')<x-badge :tone="$statusTone[$v] ?? 'slate'" dot>{{ $v }}</x-badge>
                            @elseif ($type === 'money' && $v !== '' && $v !== null)<span class="{{ (float) $v < 0 ? 'text-rose-600' : '' }}">{{ rupiah($v) }}</span>
                            @else{{ report_cell($type, $v) }}@endif
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="{{ count($columns) }}"><x-empty icon="file-search" title="Tidak ada data" text="Tidak ada data yang sesuai dengan filter ini." /></td></tr>
            @endforelse
            </tbody>
            @if (! empty($totals) && count($rows))
                <tfoot><tr class="bg-slate-50 font-bold dark:bg-white/[0.04]">
                    @foreach ($columns as $c)<td class="px-4 py-3.5 {{ ($c['align'] ?? '') === 'right' ? 'num' : '' }} text-slate-900 dark:text-white">{{ isset($totals[$c['key']]) ? report_cell($c['type'] ?? 'text', $totals[$c['key']]) : '' }}</td>@endforeach
                </tr></tfoot>
            @endif
        </table>
    </div>
    @if (! empty($note))<p class="border-t border-slate-100 bg-indigo-50/50 px-5 py-3 text-sm font-medium text-indigo-800 dark:border-white/[0.06] dark:bg-indigo-500/10 dark:text-indigo-200">{{ $note }}</p>@endif
    <p class="border-t border-slate-100 px-5 py-3 text-xs text-slate-400 dark:border-white/[0.06]">{{ count($rows) }} baris · dibuat {{ now()->translatedFormat('d F Y H:i') }} oleh {{ auth()->user()->name }}</p>
</div>
@endsection
