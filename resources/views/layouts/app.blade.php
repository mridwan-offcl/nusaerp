<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name') }}</title>
    <script>try{var t=localStorage.getItem('theme');if(t==='dark'||(!t&&window.matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark')}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen antialiased">
@php
    $user = auth()->user();
    $logo = upload_url(setting('logo'));
@endphp
<div x-data="{ sidebar: false }" class="flex min-h-screen" @keydown.escape.window="sidebar = false">

    {{-- Overlay mobile --}}
    <div x-show="sidebar" x-cloak x-transition.opacity class="fixed inset-0 z-30 bg-slate-950/60 backdrop-blur-sm lg:hidden" @click="sidebar = false"></div>

    {{-- ===== SIDEBAR ===== --}}
    <aside class="no-print fixed inset-y-0 left-0 z-40 flex w-[17rem] -translate-x-full flex-col overflow-hidden bg-[#0b1022] transition-transform duration-300 lg:translate-x-0"
        :class="{ 'translate-x-0': sidebar }">
        <div class="pointer-events-none absolute -top-24 -left-16 size-72 rounded-full bg-indigo-600/30 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -right-20 size-72 rounded-full bg-violet-600/20 blur-3xl"></div>

        <a href="{{ route('dashboard') }}" class="relative flex h-16 shrink-0 items-center gap-3 px-5">
            @if ($logo)
                <img src="{{ $logo }}" alt="Logo" class="size-9 rounded-xl bg-white object-contain p-1">
            @else
                <span class="flex size-9 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-lg shadow-indigo-500/40"><x-icon name="layers" class="size-5" /></span>
            @endif
            <span class="min-w-0 leading-tight">
                <span class="block truncate text-[15px] font-bold tracking-tight text-white">{{ config('app.name') }}</span>
                <span class="block truncate text-[11px] text-slate-400">{{ setting('company_name') }}</span>
            </span>
        </a>

        <nav class="relative flex-1 overflow-y-auto px-3 pb-4">
            @include('partials.sidebar')
        </nav>

        <div class="relative border-t border-white/[0.06] p-3">
            <a href="{{ route('profile') }}" class="flex items-center gap-3 rounded-xl p-2 transition hover:bg-white/[0.06]">
                @if ($user->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}" class="size-9 rounded-full object-cover ring-2 ring-white/10" alt="">
                @else
                    <span class="flex size-9 items-center justify-center rounded-full bg-gradient-to-br from-indigo-400 to-violet-500 text-xs font-bold text-white">{{ $user->initials() }}</span>
                @endif
                <span class="min-w-0 leading-tight">
                    <span class="block truncate text-sm font-semibold text-white">{{ $user->name }}</span>
                    <span class="block truncate text-[11px] text-slate-400">{{ $user->roleLabel() }}</span>
                </span>
            </a>
        </div>
    </aside>

    {{-- ===== KONTEN ===== --}}
    <div class="flex min-w-0 flex-1 flex-col lg:pl-[17rem]">
        <header class="no-print glass sticky top-0 z-20 flex h-16 items-center gap-3 border-b border-slate-200/70 px-4 sm:px-6 lg:px-8 dark:border-white/[0.06]">
            <button type="button" class="btn-icon lg:hidden" @click="sidebar = true" aria-label="Menu"><x-icon name="menu" /></button>

            @can('products.view')
                <form action="{{ route('products.index') }}" method="GET" class="relative hidden max-w-md flex-1 sm:block">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
                    <input name="q" type="search" placeholder="Cari produk, SKU, atau barcode…  ( tekan / )" class="input !rounded-full !bg-slate-100/80 py-2 pl-10 !ring-0 focus:!ring-2 dark:!bg-white/[0.06]"
                        x-data @keydown.window="if ($event.key === '/' && !['INPUT','TEXTAREA','SELECT'].includes(document.activeElement.tagName)) { $event.preventDefault(); $el.focus() }">
                </form>
            @endcan

            <div class="ml-auto flex items-center gap-1.5">
                {{-- Buat dokumen cepat --}}
                @php
                    $quick = collect([
                        ['Penawaran Harga', 'file-text', 'quotations', 'sales.create'], ['Pesanan Penjualan', 'shopping-bag', 'sales-orders', 'sales.create'],
                        ['Permintaan Pembelian', 'clipboard-check', 'purchase-requests', 'purchasing.create'], ['Purchase Order', 'package-plus', 'purchase-orders', 'purchasing.create'],
                        ['Transfer Gudang', 'arrow-left-right', 'transfers', 'inventory.manage'], ['Stok Opname', 'clipboard-check', 'adjustments', 'inventory.manage'],
                    ])->filter(fn ($q) => $user->can($q[3]));
                @endphp
                @if ($quick->isNotEmpty())
                    <div x-data="{ open: false }" @click.outside="open = false" class="relative hidden sm:block">
                        <button type="button" class="btn btn-primary btn-sm" @click="open = !open"><x-icon name="plus" class="size-4" /> Buat Baru</button>
                        <div x-show="open" x-cloak x-transition.origin.top.right class="card absolute right-0 mt-2 w-64 p-1.5 shadow-xl">
                            @foreach ($quick as [$label, $icon, $slugQ])
                                <a href="{{ route('documents.create', $slugQ) }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5">
                                    <span class="tone-indigo tile size-8"><x-icon :name="$icon" class="size-4" /></span>{{ $label }}
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- Tema --}}
                <button type="button" class="btn-icon" x-data @click="$store.theme.toggle()" aria-label="Ganti tema">
                    <x-icon name="moon" class="size-5 dark:hidden" /><x-icon name="sun" class="hidden size-5 dark:block" />
                </button>

                {{-- Notifikasi real-time --}}
                <div x-data="notifBell('{{ route('notifications.feed') }}')" @click.outside="open = false" class="relative">
                    <button type="button" class="btn-icon relative" @click="open = !open; load()" aria-label="Notifikasi">
                        <x-icon name="bell" class="size-5" />
                        <span x-show="unread > 0" x-cloak class="absolute top-1.5 right-1.5 flex size-4 items-center justify-center rounded-full bg-rose-500 text-[9px] font-bold text-white ring-2 ring-white dark:ring-[#0b1020]" x-text="unread > 9 ? '9+' : unread"></span>
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right class="card absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] overflow-hidden shadow-xl">
                        <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-white/[0.06]">
                            <p class="text-sm font-semibold text-slate-900 dark:text-white">Notifikasi</p>
                            <form method="POST" action="{{ route('notifications.readall') }}">@csrf<button class="text-xs font-semibold text-indigo-600 hover:underline dark:text-indigo-400">Tandai dibaca</button></form>
                        </div>
                        <div class="max-h-80 overflow-y-auto">
                            <template x-for="n in items" :key="n.id">
                                <a :href="n.url" class="flex items-start gap-3 px-4 py-3 transition hover:bg-slate-50 dark:hover:bg-white/5" :class="n.read ? 'opacity-60' : ''">
                                    <span class="mt-1.5 size-2 shrink-0 rounded-full" :class="{ 'bg-amber-500': n.type === 'warning', 'bg-emerald-500': n.type === 'success', 'bg-rose-500': n.type === 'danger', 'bg-indigo-500': n.type === 'info' }"></span>
                                    <span class="min-w-0 flex-1"><span class="block truncate text-sm font-medium text-slate-800 dark:text-slate-100" x-text="n.title"></span>
                                        <span class="block truncate text-xs text-slate-500" x-text="n.body"></span><span class="text-[11px] text-slate-400" x-text="n.time"></span></span>
                                </a>
                            </template>
                            <p x-show="loaded && items.length === 0" class="px-4 py-8 text-center text-sm text-slate-500">Belum ada notifikasi 🎉</p>
                        </div>
                        <a href="{{ route('notifications.index') }}" class="block border-t border-slate-100 px-4 py-2.5 text-center text-xs font-semibold text-indigo-600 hover:bg-slate-50 dark:border-white/[0.06] dark:text-indigo-400 dark:hover:bg-white/5">Lihat semua</a>
                    </div>
                </div>

                {{-- Menu user --}}
                <div x-data="{ open: false }" @click.outside="open = false" class="relative ml-1">
                    <button type="button" @click="open = !open" class="flex items-center gap-2 rounded-full p-0.5 pr-2 transition hover:bg-slate-100 dark:hover:bg-white/10">
                        @if ($user->avatarUrl())
                            <img src="{{ $user->avatarUrl() }}" class="size-8 rounded-full object-cover" alt="">
                        @else
                            <span class="flex size-8 items-center justify-center rounded-full bg-gradient-to-br from-indigo-500 to-violet-600 text-xs font-bold text-white">{{ $user->initials() }}</span>
                        @endif
                        <x-icon name="chevron-down" class="hidden size-4 text-slate-400 sm:block" />
                    </button>
                    <div x-show="open" x-cloak x-transition.origin.top.right class="card absolute right-0 mt-2 w-64 overflow-hidden shadow-xl">
                        <div class="border-b border-slate-100 px-4 py-3 dark:border-white/[0.06]">
                            <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $user->name }}</p>
                            <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                            <x-badge :tone="$user->roleColor()" class="mt-2">{{ $user->roleLabel() }}</x-badge>
                        </div>
                        <div class="p-1.5">
                            <a href="{{ route('profile') }}" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm text-slate-700 hover:bg-slate-50 dark:text-slate-200 dark:hover:bg-white/5"><x-icon name="user-round" class="size-4" /> Profil Saya</a>
                            <form action="{{ route('logout') }}" method="POST">@csrf
                                <button class="flex w-full items-center gap-3 rounded-xl px-3 py-2 text-sm text-rose-600 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/10"><x-icon name="log-out" class="size-4" /> Keluar</button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="mx-auto w-full max-w-[1600px] flex-1 px-4 py-6 sm:px-6 lg:px-8">
            @yield('content')
        </main>

        <footer class="no-print px-4 pb-6 text-center text-xs text-slate-400 sm:px-6 lg:px-8">
            © {{ date('Y') }} {{ config('app.name') }} · {{ setting('company_name') }} · Laravel {{ app()->version() }}
        </footer>
    </div>
</div>

{{-- Toast --}}
@php
    $toasts = [];
    if (session('success')) $toasts[] = ['type' => 'success', 'message' => session('success')];
    if (session('error')) $toasts[] = ['type' => 'error', 'message' => session('error')];
    if (session('status')) $toasts[] = ['type' => 'success', 'message' => session('status')];
    if ($errors->any() && ! session('error')) $toasts[] = ['type' => 'error', 'message' => 'Periksa kembali isian form Anda.'];
@endphp
<div x-data='toasts(@json($toasts))' class="no-print pointer-events-none fixed right-4 bottom-4 z-[70] flex w-[22rem] max-w-[calc(100vw-2rem)] flex-col gap-2">
    <template x-for="t in items" :key="t.id">
        <div x-transition:enter="transition duration-300" x-transition:enter-start="translate-x-8 opacity-0" x-transition:leave="transition duration-200" x-transition:leave-end="opacity-0"
            class="card pointer-events-auto flex items-start gap-3 p-4 shadow-xl" :class="t.type === 'error' ? '!ring-rose-300 dark:!ring-rose-500/40' : '!ring-emerald-300 dark:!ring-emerald-500/40'">
            <span class="mt-0.5 flex size-6 shrink-0 items-center justify-center rounded-full text-white" :class="t.type === 'error' ? 'bg-rose-500' : 'bg-emerald-500'">
                <svg x-show="t.type !== 'error'" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
                <svg x-show="t.type === 'error'" class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </span>
            <p class="flex-1 text-sm font-medium text-slate-700 dark:text-slate-200" x-text="t.message"></p>
            <button type="button" @click="remove(t.id)" class="text-slate-400 hover:text-slate-600" aria-label="Tutup"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
        </div>
    </template>
</div>

{{-- Dialog konfirmasi global --}}
<div x-data="confirmDialog()" x-show="open" x-cloak class="fixed inset-0 z-[80] flex items-center justify-center p-4" @keydown.escape.window="open = false">
    <div class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" x-show="open" x-transition.opacity @click="open = false"></div>
    <div x-show="open" x-transition class="card relative w-full max-w-sm p-6 text-center shadow-2xl">
        <span class="mx-auto flex size-14 items-center justify-center rounded-full" :class="danger ? 'bg-rose-100 text-rose-600 dark:bg-rose-500/15 dark:text-rose-400' : 'bg-indigo-100 text-indigo-600 dark:bg-indigo-500/15 dark:text-indigo-300'">
            <x-icon name="triangle-alert" class="size-7" />
        </span>
        <h3 class="mt-4 text-lg font-semibold text-slate-900 dark:text-white" x-text="title"></h3>
        <p class="mt-1.5 text-sm text-slate-500 dark:text-slate-400" x-text="message"></p>
        <div class="mt-6 flex gap-3">
            <button type="button" class="btn btn-secondary flex-1" @click="open = false">Batal</button>
            <button type="button" class="btn flex-1" :class="danger ? 'btn-danger' : 'btn-primary'" @click="accept()" x-text="button"></button>
        </div>
    </div>
</div>
@stack('scripts')
</body>
</html>
