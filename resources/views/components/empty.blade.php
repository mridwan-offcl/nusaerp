@props(['icon' => 'inbox', 'title' => 'Belum ada data', 'text' => null])
<div class="flex flex-col items-center justify-center px-6 py-14 text-center">
    <span class="tone-indigo tile size-16 rounded-2xl"><x-icon :name="$icon" class="size-7" /></span>
    <h3 class="mt-4 text-base font-semibold text-slate-900 dark:text-white">{{ $title }}</h3>
    @if ($text)
        <p class="mt-1 max-w-sm text-sm text-slate-500 dark:text-slate-400">{{ $text }}</p>
    @endif
    @if (! $slot->isEmpty())
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
