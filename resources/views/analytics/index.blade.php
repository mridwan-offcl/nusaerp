@extends('layouts.app')
@section('title', 'Analitik & BI')

@section('content')
@php
    $pct = fn ($cur, $prev) => $prev != 0 ? (($cur - $prev) / abs($prev)) * 100 : null;
    $margin = $cur['revenue'] > 0 ? $cur['gross'] / $cur['revenue'] * 100 : 0;
    $netMargin = $cur['revenue'] > 0 ? $cur['net'] / $cur['revenue'] * 100 : 0;
@endphp

<x-page-header title="Analitik & Business Intelligence" :subtitle="'Periode '.tgl($from).' – '.tgl($to).' · dibandingkan dengan '.tgl($prevFrom).' – '.tgl($prevTo)">
    <x-slot:actions>
        <a href="{{ route('reports.index') }}" class="btn btn-secondary"><x-icon name="chart-column" class="size-4" /> Laporan Rinci</a>
    </x-slot:actions>
</x-page-header>

<form method="GET" class="card mb-6 flex flex-wrap items-end gap-3 p-4" x-data="{ range: '{{ $range }}' }">
    <div><label class="label">Rentang waktu</label>
        <select name="range" x-model="range" class="input" @change="if (range !== 'custom') $el.form.submit()">@foreach ($ranges as $k => $l)<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
    <template x-if="range === 'custom'"><div class="flex flex-wrap items-end gap-3">
        <div><label class="label">Dari</label><input type="date" name="from" value="{{ $from }}" class="input"></div>
        <div><label class="label">Sampai</label><input type="date" name="to" value="{{ $to }}" class="input"></div>
        <button class="btn btn-primary"><x-icon name="filter" class="size-4" /> Terapkan</button></div></template>
    <p class="ml-auto hidden text-xs text-slate-500 md:block">Data dihitung langsung dari transaksi — selalu mutakhir.</p>
</form>

<div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
    <x-stat label="Penjualan (Faktur)" :value="rupiah($rev['cur'])" icon="trending-up" tone="indigo" :delta="$pct($rev['cur'], $rev['prev'])" :hint="$invCount.' faktur'" />
    <x-stat label="Laba Kotor" :value="rupiah($cur['gross'])" icon="sparkles" tone="emerald" :delta="$pct($cur['gross'], $prev['gross'])" :hint="'Margin '.number_format($margin, 1, ',', '.').'%'" />
    <x-stat label="Laba Bersih" :value="rupiah($cur['net'])" icon="wallet" :tone="$cur['net'] >= 0 ? 'violet' : 'rose'" :delta="$pct($cur['net'], $prev['net'])" :hint="'Margin '.number_format($netMargin, 1, ',', '.').'%'" />
    <x-stat label="Pesanan Penjualan" :value="number_format($orders['cur'])" icon="shopping-bag" tone="sky" :delta="$pct($orders['cur'], $orders['prev'])" hint="SO yang dibuat" />
    <x-stat label="Rata-rata Nilai Faktur" :value="rupiah($avgInvoice)" icon="receipt" tone="amber" hint="Sebelum PPN" />
</div>

<div class="mb-6 grid gap-6 xl:grid-cols-3">
    <div class="card card-pad xl:col-span-2">
        <h2 class="card-title">Tren Penjualan {{ $trend['monthly'] ? 'Bulanan' : 'Harian' }}</h2><p class="prose-sm-muted mb-4">Total nilai faktur sebelum PPN</p>
        <x-chart class="h-72" :config='["type" => "line", "labels" => $trend["labels"], "datasets" => [["label" => "Penjualan", "data" => $trend["values"], "color" => "#6366f1"]], "legend" => false]' />
    </div>
    <div class="card card-pad">
        <h2 class="card-title">Komposisi Penjualan per Kategori</h2><p class="prose-sm-muted mb-4">Berdasarkan omzet</p>
        <x-chart class="h-52" :config='["type" => "doughnut", "labels" => $byCategory->pluck("name"), "datasets" => [["data" => $byCategory->pluck("value")->map(fn ($v) => (float) $v)]]]' />
        <ul class="mt-4 space-y-1.5 text-sm">
            @foreach ($byCategory as $i => $c)
                <li class="flex items-center justify-between gap-3"><span class="flex min-w-0 items-center gap-2"><span class="size-2.5 shrink-0 rounded-full" style="background: {{ ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#0ea5e9', '#8b5cf6', '#f97316', '#14b8a6'][$i % 8] }}"></span><span class="truncate text-slate-600 dark:text-slate-300">{{ $c->name }}</span></span><span class="font-semibold tabular-nums text-slate-800 dark:text-slate-100">{{ rupiah($c->value) }}</span></li>
            @endforeach
        </ul>
    </div>
</div>

<div class="mb-6 card">
    <div class="flex items-center justify-between p-5 pb-3"><div><h2 class="card-title">Profitabilitas Produk</h2><p class="prose-sm-muted">Omzet faktur dikurangi HPP dari surat jalan pada periode yang sama</p></div>
        <a href="{{ route('reports.show', ['report' => 'sales_by_product', 'from' => $from, 'to' => $to]) }}" class="btn btn-secondary btn-sm">Lihat laporan lengkap</a></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Produk</th><th class="num">Qty</th><th class="num">Omzet</th><th class="num">HPP</th><th class="num">Laba Kotor</th><th class="w-48">Margin</th></tr></thead>
        <tbody>
        @forelse ($products as $p)
            <tr><td><p class="font-medium text-slate-900 dark:text-white">{{ $p->name }}</p><p class="font-mono text-xs text-slate-500">{{ $p->sku }}</p></td>
                <td class="num">{{ qty($p->qty) }}</td><td class="num">{{ rupiah($p->revenue) }}</td><td class="num">{{ rupiah($p->cost) }}</td>
                <td class="num font-semibold {{ $p->margin < 0 ? 'text-rose-600' : 'text-slate-800 dark:text-slate-100' }}">{{ rupiah($p->margin) }}</td>
                <td><div class="flex items-center gap-2"><div class="h-2 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10"><div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-emerald-600" style="width: {{ max(2, min(100, $p->margin_pct)) }}%"></div></div><span class="w-12 text-right text-xs font-semibold tabular-nums">{{ number_format($p->margin_pct, 1, ',', '.') }}%</span></div></td></tr>
        @empty
            <tr><td colspan="6"><x-empty icon="package" title="Belum ada penjualan pada periode ini" /></td></tr>
        @endforelse
        </tbody></table></div>
</div>

<div class="mb-6 grid gap-6 lg:grid-cols-2">
    <div class="card"><div class="p-5 pb-3"><h2 class="card-title">Pelanggan Teratas</h2></div>
        <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
            @php $maxC = max(1, $customers->max('revenue') ?? 1); @endphp
            @forelse ($customers as $c)
                <li class="px-5 py-3"><div class="flex items-center justify-between gap-3 text-sm"><a href="{{ route('customers.show', $c->id) }}" class="truncate font-medium text-slate-800 hover:text-indigo-600 dark:text-slate-100">{{ $c->name }}</a><span class="font-semibold tabular-nums">{{ rupiah($c->revenue) }}</span></div>
                    <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100 dark:bg-white/10"><div class="h-full rounded-full bg-indigo-500" style="width: {{ $c->revenue / $maxC * 100 }}%"></div></div><p class="mt-1 text-xs text-slate-500">{{ $c->invoices }} faktur</p></li>
            @empty
                <li><x-empty icon="users" title="Belum ada data" /></li>
            @endforelse
        </ul></div>
    <div class="card"><div class="p-5 pb-3"><h2 class="card-title">Kinerja Sales</h2><p class="prose-sm-muted">Omzet berdasarkan sales penanggung jawab pelanggan</p></div>
        <div class="px-5 pb-5"><x-chart class="h-56" :config='["type" => "hbar", "labels" => $salespeople->pluck("name"), "datasets" => [["label" => "Omzet", "data" => $salespeople->pluck("revenue")->map(fn ($v) => (float) $v), "color" => "#8b5cf6"]], "legend" => false]' /></div></div>
</div>

<div class="mb-6 grid gap-6 lg:grid-cols-2">
    <div class="card card-pad">
        <div class="flex items-start justify-between"><div><h2 class="card-title">Analisis ABC Persediaan</h2><p class="prose-sm-muted">Kelas A = 80% nilai stok, B = 15%, C = 5%</p></div>
            <div class="text-right"><p class="text-xs text-slate-500">Perputaran persediaan</p><p class="text-xl font-bold text-slate-900 dark:text-white">{{ number_format($turnover, 1, ',', '.') }}×/tahun</p></div></div>
        <div class="mt-4 grid grid-cols-3 gap-3 text-center">
            @foreach (['A' => 'emerald', 'B' => 'amber', 'C' => 'slate'] as $cl => $tone)
                <div class="tone-{{ $tone }} rounded-xl p-3" style="background: var(--tone-soft)"><p class="text-2xl font-bold" style="color: var(--tone-text)">{{ $abcSummary[$cl] }}</p><p class="text-xs text-slate-500">Kelas {{ $cl }}</p></div>
            @endforeach
        </div>
        <div class="table-wrap mt-4"><table class="table">
            <thead><tr><th>Produk</th><th class="num">Nilai Stok</th><th class="num">Porsi</th><th>Kelas</th></tr></thead>
            <tbody>@foreach ($abc->take(8) as $r)
                <tr><td class="font-medium text-slate-800 dark:text-slate-100">{{ $r['name'] }}</td><td class="num">{{ rupiah($r['value']) }}</td><td class="num">{{ number_format($r['share'], 1, ',', '.') }}%</td>
                    <td><x-badge :tone="['A' => 'emerald', 'B' => 'amber', 'C' => 'slate'][$r['class']]">{{ $r['class'] }}</x-badge></td></tr>
            @endforeach</tbody></table></div>
    </div>
    <div class="card card-pad">
        <h2 class="card-title">Kinerja Pemasok</h2><p class="prose-sm-muted mb-3">PO pada periode dan rata-rata lead time sampai barang diterima</p>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Pemasok</th><th class="num">PO</th><th class="num">Nilai</th><th class="num">Lead time</th><th class="num">Hutang</th></tr></thead>
            <tbody>@forelse ($suppliers as $r)
                <tr><td><a href="{{ route('suppliers.show', $r['supplier']->id) }}" class="font-medium text-slate-800 hover:text-indigo-600 dark:text-slate-100">{{ $r['supplier']->name }}</a></td><td class="num">{{ $r['orders'] }}</td><td class="num">{{ rupiah($r['value']) }}</td>
                    <td class="num">{{ $r['lead'] !== null ? number_format($r['lead'], 1, ',', '.').' hr' : '—' }}</td><td class="num">{{ rupiah($r['payable']) }}</td></tr>
            @empty
                <tr><td colspan="5"><x-empty icon="truck" title="Belum ada PO pada periode ini" /></td></tr>
            @endforelse</tbody></table></div>
    </div>
</div>

<div class="mb-6 grid gap-6 lg:grid-cols-3">
    <div class="card card-pad"><h2 class="card-title">Umur Piutang</h2><p class="prose-sm-muted mb-3">Tagihan pelanggan</p>
        <x-chart class="h-52" :config='["type" => "bar", "labels" => array_keys($aging), "datasets" => [["label" => "Piutang", "data" => array_values($aging), "colors" => ["#10b981", "#f59e0b", "#f97316", "#f43f5e", "#be123c"]]], "legend" => false]' /></div>
    <div class="card card-pad"><h2 class="card-title">Umur Hutang</h2><p class="prose-sm-muted mb-3">Tagihan pemasok</p>
        <x-chart class="h-52" :config='["type" => "bar", "labels" => array_keys($agingAp), "datasets" => [["label" => "Hutang", "data" => array_values($agingAp), "colors" => ["#0ea5e9", "#f59e0b", "#f97316", "#f43f5e", "#be123c"]]], "legend" => false]' /></div>
    <div class="card card-pad"><h2 class="card-title">Funnel CRM</h2><p class="prose-sm-muted mb-3">Nilai peluang per tahap</p>
        <x-chart class="h-52" :config='["type" => "hbar", "labels" => collect($pipeline)->pluck("label"), "datasets" => [["label" => "Nilai", "data" => collect($pipeline)->pluck("value"), "colors" => ["#94a3b8", "#0ea5e9", "#8b5cf6", "#f59e0b", "#10b981", "#f43f5e"]]], "legend" => false]' /></div>
</div>

<div class="card card-pad">
    <h2 class="card-title">Arus Kas & Laba 6 Bulan</h2><p class="prose-sm-muted mb-4">Kas masuk, kas keluar, dan laba bersih bulanan</p>
    <x-chart class="h-72" :config='["type" => "bar", "labels" => $cashflow["labels"], "datasets" => [["label" => "Kas masuk", "data" => $cashflow["in"], "color" => "#10b981"], ["label" => "Kas keluar", "data" => $cashflow["out"], "color" => "#f43f5e"], ["label" => "Laba bersih", "data" => $series["profit"], "color" => "#6366f1"]]]' />
</div>
@endsection
