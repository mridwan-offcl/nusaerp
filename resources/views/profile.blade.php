@extends('layouts.app')
@section('title', 'Profil Saya')

@section('content')
<x-page-header title="Profil Saya" subtitle="Perbarui data diri, foto, dan password akun Anda." />

<div class="grid gap-6 lg:grid-cols-3">
    <div class="card card-pad h-fit text-center">
        @if ($user->avatarUrl())<img src="{{ $user->avatarUrl() }}" class="mx-auto size-28 rounded-full object-cover ring-4 ring-indigo-100 dark:ring-indigo-500/20" alt="">
        @else<span class="tone-{{ $user->roleColor() }} tile tile-solid mx-auto size-28 !rounded-full text-3xl font-bold">{{ $user->initials() }}</span>@endif
        <h2 class="mt-4 text-xl font-bold text-slate-900 dark:text-white">{{ $user->name }}</h2>
        <p class="text-sm text-slate-500">{{ $user->email }}</p>
        <x-badge :tone="$user->roleColor()" class="mt-3">{{ $user->roleLabel() }}</x-badge>
        <p class="mt-4 text-sm text-slate-500">{{ config("permissions.roles.{$user->role}.desc") }}</p>
        <p class="mt-4 border-t border-slate-100 pt-4 text-xs text-slate-400 dark:border-white/[0.06]">Login terakhir: {{ $user->last_login_at?->diffForHumans() ?? '—' }}</p>
    </div>

    <div class="space-y-6 lg:col-span-2">
        <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="card card-pad">
            @csrf @method('PUT')
            <h2 class="card-title mb-5">Data Diri</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="name" label="Nama Lengkap" :value="$user->name" required />
                <x-input name="email" type="email" label="Email" :value="$user->email" required />
                <x-input name="phone" label="No. Telepon" :value="$user->phone" />
                <div><label class="label">Foto Profil</label><input type="file" name="avatar" accept="image/*" class="input !py-2 file:mr-3 file:rounded-lg file:border-0 file:bg-indigo-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-indigo-700">
                    @error('avatar')<p class="error-text">{{ $message }}</p>@enderror</div>
            </div>
            <div class="mt-5 flex justify-end"><button class="btn btn-primary"><x-icon name="check" class="size-4" /> Simpan Profil</button></div>
        </form>

        <form method="POST" action="{{ route('profile.password') }}" class="card card-pad">
            @csrf @method('PUT')
            <h2 class="card-title mb-5">Ganti Password</h2>
            <div class="grid gap-4 sm:grid-cols-2">
                <x-input name="current_password" type="password" label="Password Saat Ini" span="2" required autocomplete="current-password" />
                <x-input name="password" type="password" label="Password Baru" required hint="Minimal {{ setting('password_min_length', 8) }} karakter, kombinasi huruf & angka." autocomplete="new-password" />
                <x-input name="password_confirmation" type="password" label="Ulangi Password Baru" required autocomplete="new-password" />
            </div>
            <div class="mt-5 flex justify-end"><button class="btn btn-primary"><x-icon name="lock-keyhole" class="size-4" /> Ganti Password</button></div>
        </form>

        {{-- Autentikasi dua faktor --}}
        <div class="card card-pad">
            <div class="flex items-start justify-between gap-4">
                <div><h2 class="card-title">Autentikasi Dua Faktor (2FA)</h2><p class="prose-sm-muted mt-1">Lapisan keamanan tambahan: login wajib memasukkan kode 6 digit dari aplikasi autentikator.</p></div>
                <x-badge :tone="$user->two_factor_enabled ? 'emerald' : 'slate'" dot>{{ $user->two_factor_enabled ? 'Aktif' : 'Nonaktif' }}</x-badge>
            </div>
            @if ($user->two_factor_enabled)
                <form method="POST" action="{{ route('profile.2fa.disable') }}" class="mt-5 grid gap-4 sm:grid-cols-[1fr_auto] sm:items-end" data-confirm="Nonaktifkan autentikasi dua faktor?" data-confirm-title="Nonaktifkan 2FA" data-confirm-button="Ya, nonaktifkan">@csrf
                    <x-input name="current_password" type="password" label="Konfirmasi dengan password Anda" required autocomplete="current-password" />
                    <button class="btn btn-danger">Nonaktifkan 2FA</button></form>
            @elseif ($twoFactor)
                <div class="mt-5 grid gap-5 sm:grid-cols-2">
                    <div class="rounded-xl bg-slate-50 p-4 dark:bg-white/[0.04]">
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">1. Tambahkan ke aplikasi autentikator</p>
                        <p class="mt-1 text-xs text-slate-500">Pilih "Masukkan kunci setup" lalu isi kunci di bawah (akun: {{ $user->email }}, jenis: berbasis waktu).</p>
                        <p class="mt-3 rounded-lg bg-white p-3 text-center font-mono text-base font-bold tracking-widest break-all text-slate-900 ring-1 ring-slate-200 select-all dark:bg-white/5 dark:text-white dark:ring-white/10">{{ $twoFactor['secret'] }}</p>
                    </div>
                    <form method="POST" action="{{ route('profile.2fa.enable') }}" class="space-y-3">@csrf
                        <p class="text-sm font-semibold text-slate-800 dark:text-slate-100">2. Masukkan kode untuk verifikasi</p>
                        <x-input name="code" label="Kode 6 digit" inputmode="numeric" maxlength="7" placeholder="000000" required autocomplete="one-time-code" />
                        <button class="btn btn-primary"><x-icon name="shield-check" class="size-4" /> Aktifkan 2FA</button>
                    </form>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
