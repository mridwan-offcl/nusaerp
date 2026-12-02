@extends('layouts.app')
@section('title', 'Keamanan & Integrasi')

@section('content')
@php $score = collect($checks)->filter(fn ($c) => $c[1])->count(); @endphp
<div x-data="{ tab: '{{ $newToken ? 'api' : 'overview' }}', tokenModal: false }">
<x-page-header title="Keamanan & Integrasi" subtitle="Pantau keamanan, kelola cadangan data, dan hubungkan sistem lain lewat REST API.">
    <x-slot:actions><x-badge :tone="$score >= 6 ? 'emerald' : ($score >= 4 ? 'amber' : 'rose')" dot class="!px-3 !py-1.5 !text-sm">Skor keamanan {{ $score }}/{{ count($checks) }}</x-badge></x-slot:actions>
</x-page-header>

<div class="mb-6 inline-flex flex-wrap rounded-xl bg-slate-200/60 p-1 dark:bg-white/[0.06]">
    @foreach (['overview' => 'Ringkasan', 'backup' => 'Cadangan Data', 'api' => 'API & Integrasi', 'logins' => 'Riwayat Login'] as $k => $l)
        <button type="button" @click="tab = '{{ $k }}'" class="rounded-lg px-4 py-1.5 text-sm font-semibold transition" :class="tab === '{{ $k }}' ? 'bg-white text-slate-900 shadow dark:bg-white/10 dark:text-white' : 'text-slate-500'">{{ $l }}</button>
    @endforeach
</div>

{{-- Ringkasan --}}
<div x-show="tab === 'overview'" class="space-y-6">
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Login Berhasil (7 hari)" :value="$stats['ok']" icon="circle-check" tone="emerald" /><x-stat label="Login Gagal (7 hari)" :value="$stats['fail']" icon="triangle-alert" :tone="$stats['fail'] > 5 ? 'rose' : 'amber'" />
        <x-stat label="Pengguna dengan 2FA" :value="$stats['twofa'].' / '.$stats['users']" icon="shield-check" tone="indigo" /><x-stat label="API Token Aktif" :value="$tokens->where('is_active', true)->count()" icon="key" tone="violet" />
    </div>
    <div class="card card-pad"><h2 class="card-title mb-4">Daftar Periksa Keamanan</h2>
        <ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">@foreach ($checks as [$label, $ok, $hint])
            <li class="flex items-start gap-3 py-3"><span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full text-white {{ $ok ? 'bg-emerald-500' : 'bg-amber-500' }}"><x-icon :name="$ok ? 'check' : 'triangle-alert'" class="size-3.5" /></span>
                <div><p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $label }}</p><p class="text-xs text-slate-500">{{ $hint }}</p></div></li>@endforeach</ul></div>
    <div class="card card-pad"><h2 class="card-title mb-2">Siap untuk Cloud</h2><p class="prose-sm-muted">Aplikasi ini dapat dipasang di VPS / hosting cloud: konfigurasi seluruhnya lewat file <code class="rounded bg-slate-100 px-1.5 py-0.5 dark:bg-white/10">.env</code>, sesi & cache berbasis file, antrean sinkron, dan header keamanan standar aktif. Aktifkan "Paksa HTTPS" setelah SSL terpasang, arahkan document root ke folder <code class="rounded bg-slate-100 px-1.5 py-0.5 dark:bg-white/10">public</code>, dan jadwalkan cadangan database rutin. Panduan langkah demi langkah ada di Panduan PDF (bab pindah ke hosting).</p></div>
</div>

{{-- Cadangan --}}
<div x-show="tab === 'backup'" x-cloak class="card">
    <div class="flex flex-wrap items-center justify-between gap-3 p-5 pb-3"><div><h2 class="card-title">Cadangan Database</h2><p class="prose-sm-muted">File .sql utuh (struktur + data) — dapat dipulihkan lewat phpMyAdmin → Import.</p></div>
        <form method="POST" action="{{ route('security.backup') }}">@csrf<button class="btn btn-primary"><x-icon name="database" class="size-4" /> Buat Cadangan Sekarang</button></form></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>Berkas</th><th>Dibuat</th><th class="num">Ukuran</th><th></th></tr></thead><tbody>
        @forelse ($files as $f)
            <tr><td class="font-mono text-[13px]">{{ $f['name'] }}</td><td>{{ \Illuminate\Support\Carbon::createFromTimestamp($f['time'])->diffForHumans() }}</td><td class="num">{{ number_format($f['size'] / 1024, 0, ',', '.') }} KB</td>
                <td class="text-right whitespace-nowrap"><a href="{{ route('security.backup.download', $f['name']) }}" class="btn btn-secondary btn-sm"><x-icon name="download" class="size-4" /> Unduh</a>
                    <form method="POST" action="{{ route('security.backup.delete', $f['name']) }}" class="inline" data-confirm="Hapus cadangan {{ $f['name'] }}?" data-confirm-button="Ya, hapus">@csrf @method('DELETE')<button class="btn-icon hover:!text-rose-600"><x-icon name="trash-2" class="size-4" /></button></form></td></tr>
        @empty
            <tr><td colspan="4"><x-empty icon="database" title="Belum ada cadangan" text="Buat cadangan pertama Anda sekarang." /></td></tr>
        @endforelse</tbody></table></div>
</div>

{{-- API --}}
<div x-show="tab === 'api'" x-cloak class="space-y-6">
    @if ($newToken)
        <div class="rounded-2xl bg-emerald-500/10 p-5 ring-1 ring-emerald-500/30"><p class="font-semibold text-emerald-800 dark:text-emerald-200">Token baru — salin sekarang, tidak akan ditampilkan lagi:</p>
            <p class="mt-2 rounded-lg bg-white p-3 font-mono text-sm break-all text-slate-900 select-all dark:bg-white/10 dark:text-white">{{ $newToken }}</p></div>
    @endif
    <div class="card">
        <div class="flex flex-wrap items-center justify-between gap-3 p-5 pb-3"><div><h2 class="card-title">API Token</h2><p class="prose-sm-muted">Token mewarisi hak akses role pembuatnya. Hanya hash yang disimpan.</p></div><button type="button" class="btn btn-primary" @click="tokenModal = true"><x-icon name="plus" class="size-4" /> Buat Token</button></div>
        <div class="table-wrap"><table class="table"><thead><tr><th>Nama</th><th>Token</th><th>Pemilik</th><th>Terakhir dipakai</th><th>Kedaluwarsa</th><th></th></tr></thead><tbody>
            @forelse ($tokens as $t)
                <tr><td class="font-semibold text-slate-900 dark:text-white">{{ $t->name }}</td><td class="font-mono text-xs">{{ $t->token_hint }}</td><td>{{ $t->user->name }}</td><td>{{ $t->last_used_at?->diffForHumans() ?? 'Belum pernah' }}</td><td>{{ $t->expires_at ? tgl($t->expires_at) : 'Tidak ada' }}</td>
                    <td class="text-right"><form method="POST" action="{{ route('security.tokens.destroy', $t) }}" class="inline" data-confirm="Cabut token {{ $t->name }}? Aplikasi yang memakainya akan ditolak." data-confirm-button="Ya, cabut">@csrf @method('DELETE')<button class="btn-icon hover:!text-rose-600"><x-icon name="trash-2" class="size-4" /></button></form></td></tr>
            @empty
                <tr><td colspan="6"><x-empty icon="key" title="Belum ada token" /></td></tr>
            @endforelse</tbody></table></div>
    </div>
    <div class="card card-pad"><h2 class="card-title mb-3">Contoh Penggunaan REST API v1</h2>
        <pre class="overflow-x-auto rounded-xl bg-slate-900 p-4 text-xs leading-relaxed text-slate-100"><code>curl -H "Authorization: Bearer erp_xxxxxxxx" {{ $baseUrl }}/kpi
curl -H "Authorization: Bearer erp_xxxxxxxx" "{{ $baseUrl }}/invoices?status=open&amp;per_page=20"</code></pre>
        <div class="mt-4 grid gap-2 text-sm sm:grid-cols-2">@foreach (['/ping' => 'Uji koneksi', '/kpi' => 'KPI real-time sesuai role', '/products' => 'Produk & stok (q, per_page)', '/products/{sku}' => 'Detail produk + stok per gudang', '/customers' => 'Pelanggan & piutang', '/suppliers' => 'Pemasok & hutang', '/invoices' => 'Faktur penjualan (status, from, to)', '/sales-orders' => 'Pesanan penjualan & item', '/summary/sales' => 'Laba rugi + produk/pelanggan teratas'] as $path => $desc)<p><code class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-xs dark:bg-white/10">GET {{ $path }}</code> <span class="text-slate-500">— {{ $desc }}</span></p>@endforeach</div></div>
</div>

{{-- Login --}}
<div x-show="tab === 'logins'" x-cloak class="card">
    <div class="p-5 pb-3"><h2 class="card-title">Riwayat Login Terakhir</h2></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>Waktu</th><th>Akun</th><th>Hasil</th><th>IP</th><th>Perangkat</th></tr></thead><tbody>
        @foreach ($logs as $l)
            <tr><td class="whitespace-nowrap">{{ $l->created_at->format('d M Y H:i') }}</td><td>{{ $l->user?->name ?? $l->email }}</td><td>@if ($l->success)<x-badge tone="emerald" dot>Berhasil</x-badge>@else<x-badge tone="rose" dot>Gagal</x-badge><span class="ml-1 text-xs text-slate-500">{{ $l->reason }}</span>@endif</td><td class="font-mono text-xs">{{ $l->ip_address }}</td><td class="max-w-xs truncate text-xs text-slate-500">{{ $l->user_agent }}</td></tr>
        @endforeach</tbody></table></div>
</div>

<x-modal show="tokenModal" title="Buat API Token" width="max-w-md">
    <form method="POST" action="{{ route('security.tokens.store') }}" class="space-y-4">@csrf
        <x-input name="name" label="Nama / Keperluan" required maxlength="100" placeholder="mis. Integrasi Toko Online" />
        <x-input name="days" type="number" min="1" max="3650" label="Masa berlaku (hari, kosong = tanpa batas)" />
        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="tokenModal = false">Batal</button><button class="btn btn-primary">Buat Token</button></div>
    </form>
</x-modal>
</div>
@endsection
