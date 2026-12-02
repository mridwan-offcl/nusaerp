<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi Dua Faktor · {{ config('app.name') }}</title>
    <script>try{var t=localStorage.getItem('theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark')}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
<div class="flex min-h-screen items-center justify-center p-6">
    <div class="card card-pad w-full max-w-md animate-fade-up text-center">
        <span class="tone-indigo tile tile-solid mx-auto size-14 rounded-2xl"><x-icon name="shield-check" class="size-7" /></span>
        <h1 class="mt-5 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Verifikasi dua faktor</h1>
        <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">Masukkan 6 digit kode dari aplikasi autentikator Anda (Google Authenticator, Authy, dsb).</p>
        <form method="POST" action="{{ route('login.2fa.verify') }}" class="mt-6 space-y-4">
            @csrf
            <input name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="7" autofocus required placeholder="000 000" class="input text-center text-2xl font-bold tracking-[0.4em] {{ $errors->has('code') ? 'has-error' : '' }}">
            @error('code')<p class="error-text">{{ $message }}</p>@enderror
            <button class="btn btn-primary w-full py-3">Verifikasi & Masuk</button>
            <a href="{{ route('login') }}" class="block text-sm text-slate-500 hover:text-indigo-600">← Kembali ke halaman login</a>
        </form>
    </div>
</div>
</body>
</html>
