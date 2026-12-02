@extends('layouts.app')
@section('title', 'Log Aktivitas')

@section('content')
<x-page-header title="Log Aktivitas" subtitle="Jejak audit seluruh aktivitas pengguna: siapa melakukan apa, dan kapan." />

<div class="card">
    <form method="GET" class="grid gap-3 border-b border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_12rem_11rem_9.5rem_9.5rem_auto] dark:border-white/[0.06]">
        <div class="relative"><x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-slate-400" />
            <input name="q" value="{{ request('q') }}" placeholder="Cari deskripsi aktivitas…" class="input pl-10"></div>
        <select name="user_id" class="input" onchange="this.form.submit()"><option value="">Semua pengguna</option>
            @foreach ($users as $u)<option value="{{ $u->id }}" @selected(request('user_id') == $u->id)>{{ $u->name }}</option>@endforeach</select>
        <select name="action" class="input" onchange="this.form.submit()"><option value="">Semua aksi</option>
            @foreach (\App\Models\ActivityLog::ACTIONS as $k => [$l])<option value="{{ $k }}" @selected(request('action') === $k)>{{ $l }}</option>@endforeach</select>
        <input type="date" name="from" value="{{ request('from') }}" class="input" onchange="this.form.submit()">
        <input type="date" name="to" value="{{ request('to') }}" class="input" onchange="this.form.submit()">
        <div class="flex gap-2"><button class="btn btn-secondary flex-1">Cari</button>@if (request()->hasAny(['q', 'user_id', 'action', 'from', 'to']))<a href="{{ route('logs.index') }}" class="btn btn-ghost">Reset</a>@endif</div>
    </form>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Deskripsi</th><th>IP</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td class="whitespace-nowrap"><p class="font-medium text-slate-800 dark:text-slate-100">{{ $l->created_at->format('d M Y, H:i') }}</p><p class="text-xs text-slate-500">{{ $l->created_at->diffForHumans() }}</p></td>
                    <td>@if ($l->user)<span class="flex items-center gap-2"><span class="tone-{{ $l->user->roleColor() }} tile tile-solid size-8 !rounded-full text-[10px] font-bold">{{ $l->user->initials() }}</span><span class="font-medium">{{ $l->user->name }}</span></span>@else<span class="text-slate-400">Sistem</span>@endif</td>
                    <td><x-badge :tone="$l->actionColor()">{{ $l->actionLabel() }}</x-badge></td>
                    <td class="text-slate-700 dark:text-slate-300">{{ $l->description }}</td>
                    <td class="font-mono text-xs text-slate-500">{{ $l->ip_address }}</td>
                </tr>
            @empty
                <tr><td colspan="5"><x-empty icon="history" title="Belum ada aktivitas" /></td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $logs->links() }}
</div>
@endsection
