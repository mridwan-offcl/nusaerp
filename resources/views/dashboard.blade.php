@extends('layouts.app')
@section('title', 'Dasbor')

@section('content')
@php
    $user = auth()->user();
    $pct = fn ($cur, $prev) => $prev != 0 ? (($cur - $prev) / abs($prev)) * 100 : null;
    $hour = (int) now()->format('H');
    $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 19 ? 'Selamat sore' : 'Selamat malam'));
    $k = $kpi;
@endphp

<div x-data="liveKpi('{{ route('dashboard.summary') }}', {{ $refresh }})">
    <x-page-header :title="$greet.', '.explode(' ', $user->name)[0].' 👋'" :subtitle="tgl(now(), 'l, d F Y').' · '.$user->roleLabel()">
        <x-slot:actions>
            <span class="inline-flex items-center gap-2 rounded-full bg-emerald-500/10 px-3 py-1.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300" title="Angka diperbarui otomatis setiap {{ $refresh }} detik">
                <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-emerald-500 opacity-60" :class="loading ? '' : 'hidden'"></span><span class="relative inline-flex size-2 rounded-full bg-emerald-500"></span></span>
                Real-time · <span x-text="time"></span>
            </span>
            <button type="button" class="btn btn-secondary btn-sm" @click="refresh()"><x-icon name="repeat" class="size-4" /> Segarkan</button>
        </x-slot:actions>
    </x-page-header>

    {{-- Tindakan yang menunggu --}}
    @if (! empty($approvals))
        <div class="mb-6 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            @foreach ($approvals as $a)
                <a href="{{ $a['url'] }}" class="tone-{{ $a['tone'] }} card flex items-center gap-3 p-4 transition hover:-translate-y-0.5 hover:shadow-lg">
                    <span class="tile tile-solid size-11"><x-icon :name="$a['icon']" class="size-5" /></span>
                    <span class="min-w-0"><span class="block text-2xl leading-none font-bold text-slate-900 dark:text-white">{{ $a['count'] }}</span><span class="text-xs text-slate-500 dark:text-slate-400">{{ $a['label'] }}</span></span>
                    <x-icon name="arrow-right" class="ml-auto size-4 text-slate-400" />
                </a>
            @endforeach
        </div>
    @endif

    {{-- KPI --}}
    <div class="mb-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @isset($k['cash'])
            <x-stat label="Kas & Bank" :value="rupiah($k['cash'])" icon="landmark" tone="emerald" kpi="cash" hint="Saldo seluruh akun kas" :href="route('cash.index')" />
            <x-stat label="Penjualan Bulan Ini" :value="rupiah($k['revenue_mtd'])" icon="trending-up" tone="indigo" kpi="revenue_mtd" :delta="$pct($pnl['revenue'], $pnlLast['revenue'])" :href="route('reports.show', 'income_statement')" />
            <x-stat label="Laba Bersih Bulan Ini" :value="rupiah($k['net_mtd'])" icon="sparkles" :tone="$k['net_mtd'] >= 0 ? 'violet' : 'rose'" kpi="net_mtd" hint="Laba kotor {{ rupiah($pnl['gross']) }}" :href="route('reports.show', 'income_statement')" />
            <x-stat label="Piutang Usaha" :value="rupiah($k['receivable'])" icon="wallet" tone="amber" kpi="receivable" :hint="$overdueAr['count'] ? $overdueAr['count'].' faktur jatuh tempo ('.rupiah($overdueAr['amount']).')' : 'Tidak ada yang terlambat'" :href="route('documents.outstanding', ['kind' => 'ar'])" />
            <x-stat label="Hutang Usaha" :value="rupiah($k['payable'])" icon="receipt" tone="orange" kpi="payable" :hint="$overdueAp['count'] ? $overdueAp['count'].' tagihan jatuh tempo ('.rupiah($overdueAp['amount']).')' : 'Tidak ada yang terlambat'" :href="route('documents.outstanding', ['kind' => 'ap'])" />
        @endisset
        @isset($k['inventory'])
            <x-stat label="Nilai Persediaan" :value="rupiah($k['inventory'])" icon="boxes" tone="sky" kpi="inventory" hint="Biaya rata-rata bergerak" :href="route('reports.show', 'inventory_valuation')" />
            <x-stat label="Produk Stok Menipis" :value="number_format($k['low_stock'])" icon="triangle-alert" :tone="$k['low_stock'] ? 'rose' : 'emerald'" kpi="low_stock" format="int" :hint="$k['low_stock'] ? 'Perlu pengisian ulang' : 'Semua stok aman'" :href="route('reports.show', 'low_stock')" />
        @endisset
        @isset($k['so_open'])
            <x-stat label="Pesanan Perlu Dikirim" :value="number_format($k['so_open'])" icon="truck" tone="violet" kpi="so_open" format="int" hint="SO disetujui / sebagian" :href="route('documents.index', ['slug' => 'sales-orders', 'status' => 'approved'])" />
        @endisset
        @isset($k['po_open'])
            <x-stat label="PO Menunggu Barang" :value="number_format($k['po_open'])" icon="package-search" tone="teal" kpi="po_open" format="int" hint="PO disetujui / sebagian" :href="route('reports.show', 'po_outstanding')" />
        @endisset
    </div>

    @isset($series)
        <div class="mb-6 grid gap-6 xl:grid-cols-3">
            <div class="card card-pad xl:col-span-2">
                <div class="mb-4 flex items-start justify-between"><div><h2 class="card-title">Penjualan, Biaya & Laba</h2><p class="prose-sm-muted">6 bulan terakhir (dari jurnal akuntansi)</p></div>
                    <a href="{{ route('analytics.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Analitik lengkap →</a></div>
                <x-chart class="h-72" :config='["type" => "bar", "labels" => $series["labels"], "datasets" => [["label" => "Penjualan", "data" => $series["sales"], "color" => "#6366f1"], ["label" => "Biaya (HPP + operasional)", "data" => $series["expense"], "color" => "#f59e0b"], ["label" => "Laba bersih", "data" => $series["profit"], "color" => "#10b981"]]]' />
            </div>
            <div class="card card-pad">
                <h2 class="card-title">Umur Piutang</h2><p class="prose-sm-muted mb-4">Total piutang berdasarkan keterlambatan</p>
                <x-chart class="h-72" :config='["type" => "doughnut", "labels" => array_keys($aging), "datasets" => [["data" => array_values($aging)]], "colors" => ["#10b981", "#f59e0b", "#f97316", "#f43f5e", "#be123c"]]' />
            </div>
        </div>

        <div class="mb-6 grid gap-6 xl:grid-cols-3">
            <div class="card card-pad xl:col-span-2">
                <h2 class="card-title">Arus Kas</h2><p class="prose-sm-muted mb-4">Kas masuk vs kas keluar per bulan</p>
                <x-chart class="h-64" :config='["type" => "line", "labels" => $cashflow["labels"], "datasets" => [["label" => "Kas masuk", "data" => $cashflow["in"], "color" => "#10b981"], ["label" => "Kas keluar", "data" => $cashflow["out"], "color" => "#f43f5e"]]]' />
            </div>
            @isset($byCategory)
            <div class="card card-pad">
                <h2 class="card-title">Penjualan per Kategori</h2><p class="prose-sm-muted mb-4">90 hari terakhir</p>
                <x-chart class="h-48" :config='["type" => "doughnut", "labels" => $byCategory->pluck("name"), "datasets" => [["data" => $byCategory->pluck("value")->map(fn ($v) => (float) $v)]]]' />
                <ul class="mt-4 space-y-1.5 text-sm">
                    @foreach ($byCategory->take(5) as $i => $c)
                        <li class="flex items-center justify-between gap-3"><span class="flex min-w-0 items-center gap-2"><span class="size-2.5 shrink-0 rounded-full" style="background: {{ ['#6366f1', '#10b981', '#f59e0b', '#ec4899', '#0ea5e9', '#8b5cf6', '#f97316'][$i % 7] }}"></span><span class="truncate text-slate-600 dark:text-slate-300">{{ $c->name }}</span></span><span class="font-semibold tabular-nums text-slate-800 dark:text-slate-100">{{ rupiah($c->value) }}</span></li>
                    @endforeach
                </ul>
            </div>
            @endisset
        </div>
    @endisset

    <div class="grid gap-6 lg:grid-cols-2 xl:grid-cols-3">
        @isset($topProducts)
            <div class="card">
                <div class="flex items-center justify-between p-5 pb-3"><h2 class="card-title">Produk Terlaris</h2><span class="text-xs text-slate-500">90 hari</span></div>
                <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($topProducts as $i => $p)
                        <li class="flex items-center gap-3 px-5 py-3">
                            <span class="flex size-7 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-500 dark:bg-white/10">{{ $i + 1 }}</span>
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $p->name }}</p><p class="text-xs text-slate-500">{{ qty($p->qty) }} terjual</p></div>
                            <span class="text-sm font-semibold tabular-nums text-slate-800 dark:text-slate-100">{{ rupiah($p->revenue) }}</span>
                        </li>
                    @empty
                        <li><x-empty icon="package" title="Belum ada penjualan" /></li>
                    @endforelse
                </ul>
            </div>
        @endisset

        @isset($recentInvoices)
            <div class="card">
                <div class="flex items-center justify-between p-5 pb-3"><h2 class="card-title">Faktur Penjualan Terbaru</h2><a href="{{ route('documents.index', 'sales-invoices') }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Semua</a></div>
                <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @foreach ($recentInvoices as $d)
                        <li><a href="{{ route('documents.show', ['slug' => 'sales-invoices', 'document' => $d]) }}" class="flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $d->number }}</p><p class="truncate text-xs text-slate-500">{{ $d->customer?->name }} · {{ tgl($d->date) }}</p></div>
                            <div class="text-right"><p class="text-sm font-semibold tabular-nums text-slate-800 dark:text-slate-100">{{ rupiah($d->total) }}</p><x-doc-status :doc="$d" /></div>
                        </a></li>
                    @endforeach
                </ul>
            </div>
        @endisset

        @isset($lowStock)
            <div class="card">
                <div class="flex items-center justify-between p-5 pb-3"><h2 class="card-title">Peringatan Stok</h2><a href="{{ route('reports.show', 'low_stock') }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Laporan</a></div>
                <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($lowStock as $p)
                        <li><a href="{{ route('products.show', $p) }}" class="flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                            <x-product-thumb :product="$p" size="size-9" />
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $p->name }}</p><p class="text-xs text-slate-500">Min {{ qty($p->min_stock) }}</p></div>
                            <x-badge :tone="$p->totalStock() <= 0 ? 'rose' : 'amber'" dot>{{ $p->totalStock() <= 0 ? 'Habis' : qty($p->totalStock()) }}</x-badge>
                        </a></li>
                    @empty
                        <li><x-empty icon="circle-check" title="Semua stok aman" text="Tidak ada produk di bawah stok minimum." /></li>
                    @endforelse
                </ul>
            </div>
        @endisset

        @isset($pipeline)
            <div class="card card-pad">
                <div class="mb-4 flex items-center justify-between"><h2 class="card-title">Pipeline Penjualan</h2><a href="{{ route('leads.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Kanban →</a></div>
                <x-chart class="h-56" :config='["type" => "hbar", "labels" => collect($pipeline)->pluck("label"), "datasets" => [["label" => "Nilai peluang", "data" => collect($pipeline)->pluck("value"), "colors" => ["#94a3b8", "#0ea5e9", "#8b5cf6", "#f59e0b", "#10b981", "#f43f5e"]]], "legend" => false]' />
                @if (isset($tasks) && $tasks->isNotEmpty())
                    <p class="mt-4 mb-2 text-xs font-semibold tracking-wide text-slate-500 uppercase">Tugas CRM berikutnya</p>
                    <ul class="space-y-2">
                        @foreach ($tasks as $t)
                            <li class="flex items-center gap-2 text-sm"><x-icon name="clock" class="size-4 shrink-0 {{ $t->isOverdue() ? 'text-rose-500' : 'text-slate-400' }}" /><span class="min-w-0 flex-1 truncate text-slate-700 dark:text-slate-200">{{ $t->subject }}</span><span class="text-xs {{ $t->isOverdue() ? 'font-semibold text-rose-500' : 'text-slate-500' }}">{{ $t->due_at ? tgl($t->due_at, 'd M') : '' }}</span></li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endisset

        @isset($hr)
            <div class="card card-pad">
                <div class="mb-4 flex items-center justify-between"><h2 class="card-title">Kehadiran Hari Ini</h2><a href="{{ route('attendance.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Absensi →</a></div>
                <div class="grid grid-cols-3 gap-3 text-center">
                    <div class="rounded-xl bg-emerald-500/10 p-3"><p class="text-2xl font-bold text-emerald-600 dark:text-emerald-300">{{ $hr['present'] }}</p><p class="text-xs text-slate-500">Hadir</p></div>
                    <div class="rounded-xl bg-sky-500/10 p-3"><p class="text-2xl font-bold text-sky-600 dark:text-sky-300">{{ $hr['away'] }}</p><p class="text-xs text-slate-500">Cuti / Izin</p></div>
                    <div class="rounded-xl bg-slate-500/10 p-3"><p class="text-2xl font-bold text-slate-700 dark:text-slate-200">{{ $hr['headcount'] }}</p><p class="text-xs text-slate-500">Karyawan</p></div>
                </div>
                <x-chart class="mt-4 h-40" :config='["type" => "hbar", "labels" => $hr["byDept"]->pluck("name"), "datasets" => [["label" => "Karyawan", "data" => $hr["byDept"]->pluck("n"), "color" => "#ec4899"]], "legend" => false, "money" => false]' />
            </div>
        @endisset

        @isset($openPo)
            <div class="card">
                <div class="flex items-center justify-between p-5 pb-3"><h2 class="card-title">Purchase Order Berjalan</h2><a href="{{ route('documents.index', 'purchase-orders') }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Semua</a></div>
                <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @forelse ($openPo as $d)
                        <li><a href="{{ route('documents.show', ['slug' => 'purchase-orders', 'document' => $d]) }}" class="flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50 dark:hover:bg-white/[0.03]">
                            <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $d->number }}</p><p class="truncate text-xs text-slate-500">{{ $d->supplier?->name }}</p></div>
                            <div class="text-right"><p class="text-sm font-semibold tabular-nums text-slate-800 dark:text-slate-100">{{ rupiah($d->total) }}</p><x-doc-status :doc="$d" /></div>
                        </a></li>
                    @empty
                        <li><x-empty icon="shopping-bag" title="Tidak ada PO berjalan" /></li>
                    @endforelse
                </ul>
            </div>
        @endisset

        @isset($activity)
            <div class="card">
                <div class="flex items-center justify-between p-5 pb-3"><h2 class="card-title">Aktivitas Terbaru</h2><a href="{{ route('logs.index') }}" class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Log</a></div>
                <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
                    @foreach ($activity as $l)
                        <li class="flex items-start gap-3 px-5 py-3">
                            <x-badge :tone="$l->actionColor()" class="mt-0.5">{{ $l->actionLabel() }}</x-badge>
                            <div class="min-w-0 flex-1"><p class="text-sm text-slate-700 dark:text-slate-200">{{ $l->description }}</p><p class="text-xs text-slate-500">{{ $l->user?->name ?? 'Sistem' }} · {{ $l->created_at->diffForHumans() }}</p></div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endisset
    </div>

    @if (empty($k) && empty($approvals) && ! isset($hr) && ! isset($pipeline))
        <x-empty icon="layout-dashboard" title="Selamat datang di {{ config('app.name') }}" text="Gunakan menu di sebelah kiri untuk mengakses fitur sesuai role Anda." />
    @endif
</div>
@endsection
