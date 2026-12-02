<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · {{ config('app.name') }}</title>
    <script>try{var t=localStorage.getItem('theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark')}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased">
@php $logo = upload_url(setting('logo')); @endphp
<div class="grid min-h-screen lg:grid-cols-[1.1fr_1fr]">

    {{-- Panel brand --}}
    <section class="relative hidden overflow-hidden bg-[#0b1022] p-12 text-white lg:flex lg:flex-col lg:justify-between">
        <div class="pointer-events-none absolute -top-32 -left-24 size-[32rem] rounded-full bg-indigo-600/40 blur-[110px]"></div>
        <div class="pointer-events-none absolute -right-24 bottom-0 size-[30rem] rounded-full bg-violet-600/35 blur-[110px]"></div>
        <div class="pointer-events-none absolute inset-0 opacity-[0.07]" style="background-image: linear-gradient(#fff 1px, transparent 1px), linear-gradient(90deg, #fff 1px, transparent 1px); background-size: 44px 44px;"></div>

        <div class="relative flex items-center gap-3">
            @if ($logo)<img src="{{ $logo }}" class="size-11 rounded-xl bg-white object-contain p-1" alt="">
            @else<span class="flex size-11 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 shadow-lg shadow-indigo-500/40"><x-icon name="layers" class="size-6" /></span>@endif
            <span class="text-xl font-bold tracking-tight">{{ config('app.name') }}</span>
        </div>

        <div class="relative max-w-lg">
            <h1 class="text-4xl leading-tight font-extrabold tracking-tight xl:text-5xl">Seluruh bisnis Anda, <span class="bg-gradient-to-r from-indigo-300 to-violet-300 bg-clip-text text-transparent">terhubung dalam satu sistem.</span></h1>
            <p class="mt-5 text-lg text-slate-300">Keuangan, gudang, pengadaan, penjualan, CRM, dan SDM — data real-time, dasbor analitik, dan laporan siap cetak.</p>
            <div class="mt-10 grid grid-cols-2 gap-4">
                @foreach ([['book-open', 'Akuntansi Otomatis', 'Jurnal terbentuk dari setiap transaksi'], ['warehouse', 'Inventori Multi Gudang', 'Stok & nilai persediaan akurat'], ['shopping-bag', 'Pengadaan & Penjualan', 'PR → PO → GRN → faktur → bayar'], ['users', 'SDM & Payroll', 'Absensi, cuti, slip gaji PDF'], ['chart-column', 'Dasbor & BI', 'KPI real-time dan analitik'], ['shield-check', 'Keamanan Berlapis', '9 role, 2FA, log audit, API token']] as [$i, $t, $d])
                    <div class="rounded-2xl bg-white/[0.06] p-4 ring-1 ring-white/10 backdrop-blur">
                        <x-icon :name="$i" class="size-5 text-indigo-300" />
                        <p class="mt-2 text-sm font-semibold">{{ $t }}</p>
                        <p class="text-xs text-slate-400">{{ $d }}</p>
                    </div>
                @endforeach
            </div>
        </div>

        <p class="relative text-xs text-slate-500">Laravel {{ app()->version() }} · PHP {{ PHP_VERSION }} · MySQL</p>
    </section>

    {{-- Form login --}}
    <section class="flex items-center justify-center p-6 sm:p-10">
        <div class="w-full max-w-md animate-fade-up">
            <div class="mb-8 flex items-center gap-3 lg:hidden">
                <span class="flex size-10 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-500/40"><x-icon name="layers" class="size-5" /></span>
                <span class="text-lg font-bold tracking-tight text-slate-900 dark:text-white">{{ config('app.name') }}</span>
            </div>

            <h2 class="text-3xl font-bold tracking-tight text-slate-900 dark:text-white">Selamat datang 👋</h2>
            <p class="mt-2 text-slate-500 dark:text-slate-400">Masuk untuk mengelola operasional perusahaan Anda.</p>

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-8 space-y-5" x-data="{ show: false }">
                @csrf
                <div>
                    <label for="email" class="label">Email</label>
                    <div class="relative">
                        <x-icon name="mail" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus placeholder="nama@perusahaan.com" class="input pl-10 {{ $errors->has('email') ? 'has-error' : '' }}">
                    </div>
                    @error('email')<p class="error-text">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="label">Password</label>
                    <div class="relative">
                        <x-icon name="lock-keyhole" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                        <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password" required placeholder="••••••••" class="input pr-11 pl-10">
                        <button type="button" @click="show = !show" class="absolute top-1/2 right-2 -translate-y-1/2 rounded-lg p-1.5 text-slate-400 hover:text-slate-600" aria-label="Tampilkan password">
                            <x-icon name="eye" class="size-4" x-show="!show" /><x-icon name="eye-off" class="size-4" x-show="show" x-cloak />
                        </button>
                    </div>
                </div>
                <label class="flex cursor-pointer items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
                    <input type="checkbox" name="remember" class="check"> Ingat saya di perangkat ini
                </label>
                <button type="submit" class="btn btn-primary w-full py-3 text-base">Masuk <x-icon name="arrow-right" class="size-4" /></button>
            </form>

            <p class="mt-8 text-center text-xs text-slate-400">Lupa password? Hubungi administrator sistem Anda.</p>
        </div>
    </section>
</div>
</body>
</html>
