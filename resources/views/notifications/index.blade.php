@extends('layouts.app')
@section('title', 'Notifikasi')

@section('content')
<x-page-header title="Notifikasi" subtitle="Permintaan persetujuan dan pemberitahuan penting untuk Anda.">
    <x-slot:actions><form method="POST" action="{{ route('notifications.readall') }}">@csrf<button class="btn btn-secondary"><x-icon name="check-check" class="size-4" /> Tandai semua dibaca</button></form></x-slot:actions>
</x-page-header>
<div class="card"><ul class="divide-y divide-slate-100 dark:divide-white/[0.06]">
    @forelse ($items as $n)
        <li><a href="{{ route('notifications.open', $n) }}" class="flex items-start gap-3 px-5 py-4 transition hover:bg-slate-50 dark:hover:bg-white/[0.03] {{ $n->read_at ? 'opacity-60' : '' }}">
            <span class="mt-1.5 size-2.5 shrink-0 rounded-full {{ ['warning' => 'bg-amber-500', 'success' => 'bg-emerald-500', 'danger' => 'bg-rose-500'][$n->type] ?? 'bg-indigo-500' }}"></span>
            <div class="min-w-0 flex-1"><p class="font-semibold text-slate-900 dark:text-white">{{ $n->title }}</p>@if ($n->body)<p class="text-sm text-slate-600 dark:text-slate-300">{{ $n->body }}</p>@endif<p class="mt-0.5 text-xs text-slate-400">{{ $n->created_at->diffForHumans() }}</p></div>
            @unless ($n->read_at)<x-badge tone="indigo">Baru</x-badge>@endunless</a></li>
    @empty
        <li><x-empty icon="bell" title="Belum ada notifikasi" text="Notifikasi muncul saat ada dokumen yang menunggu persetujuan Anda." /></li>
    @endforelse
</ul>{{ $items->links() }}</div>
@endsection
