@extends('layouts.app')
@section('title', 'Anggaran')

@section('content')
@php
    $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $totBudget = $rows->sum(fn ($r) => array_sum($r['budget']));
    $totActual = $rows->sum(fn ($r) => array_sum($r['actual']));
@endphp
<div x-data="{ edit: false }">
<x-page-header title="Anggaran Biaya" :subtitle="'Tahun '.$year.' · anggaran '.rupiah($totBudget).' · realisasi '.rupiah($totActual)">
    <x-slot:actions>
        <form method="GET"><select name="year" class="input" onchange="this.form.submit()">@foreach (range(date('Y') - 2, date('Y') + 1) as $y)<option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>@endforeach</select></form>
        @if ($canManage)<button type="button" class="btn btn-primary" @click="edit = !edit" x-text="edit ? 'Tutup Editor' : 'Ubah Anggaran'"></button>@endif
        <a href="{{ route('reports.show', ['report' => 'budget', 'year' => $year]) }}" class="btn btn-secondary">Laporan</a>
    </x-slot:actions>
</x-page-header>

<div class="mb-6 card card-pad"><div class="flex items-center justify-between"><h2 class="card-title">Realisasi vs Anggaran</h2><p class="text-sm font-semibold {{ $totActual > $totBudget && $totBudget > 0 ? 'text-rose-600' : 'text-emerald-600' }}">{{ $totBudget > 0 ? number_format($totActual / $totBudget * 100, 1, ',', '.') : 0 }}% terpakai</p></div>
    <x-chart class="mt-4 h-64" :config='["type" => "bar", "labels" => $months, "datasets" => [["label" => "Anggaran", "data" => collect(range(1, 12))->map(fn ($m) => $rows->sum(fn ($r) => $r["budget"][$m]))->values(), "color" => "#94a3b8"], ["label" => "Realisasi", "data" => collect(range(1, 12))->map(fn ($m) => $rows->sum(fn ($r) => $r["actual"][$m]))->values(), "color" => "#6366f1"]]]' /></div>

<form method="POST" action="{{ route('budgets.update') }}" class="card">
    @csrf @method('PUT')<input type="hidden" name="year" value="{{ $year }}">
    <div class="table-wrap"><table class="table">
        <thead><tr><th class="min-w-[12rem]">Akun</th>@foreach ($months as $m)<th class="num">{{ $m }}</th>@endforeach<th class="num">Total</th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr><td class="font-medium text-slate-900 dark:text-white">{{ $r['account']->name }}<p class="font-mono text-xs text-slate-500">{{ $r['account']->code }}</p></td>
                @foreach (range(1, 12) as $m)
                    @php $b = $r['budget'][$m]; $a = $r['actual'][$m]; @endphp
                    <td class="num align-top"><template x-if="!edit"><div><p class="text-xs tabular-nums text-slate-500">{{ $b > 0 ? short_money($b) : '—' }}</p><p class="text-xs font-semibold tabular-nums {{ $b > 0 && $a > $b ? 'text-rose-600' : 'text-slate-800 dark:text-slate-100' }}">{{ $a > 0 ? short_money($a) : '' }}</p></div></template>
                        <template x-if="edit"><input type="number" min="0" step="any" name="budget[{{ $r['account']->id }}][{{ $m }}]" value="{{ $b }}" class="input num w-28 py-1 text-xs"></template></td>
                @endforeach
                <td class="num"><p class="text-xs text-slate-500">{{ short_money(array_sum($r['budget'])) }}</p><p class="text-xs font-bold">{{ short_money(array_sum($r['actual'])) }}</p></td></tr>
        @endforeach
        </tbody></table></div>
    <div class="flex items-center justify-between border-t border-slate-100 p-4 dark:border-white/[0.06]"><p class="text-xs text-slate-500">Baris atas = anggaran (abu), baris bawah = realisasi dari jurnal. Merah = melebihi anggaran.</p>
        <button x-show="edit" x-cloak class="btn btn-primary"><x-icon name="check" class="size-4" /> Simpan Anggaran</button></div>
</form>
</div>
@endsection
