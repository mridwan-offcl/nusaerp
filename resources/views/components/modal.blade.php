@props(['show', 'title' => '', 'width' => 'max-w-lg', 'close' => null])
@php $closeExpr = $close ?: $show.' = false'; @endphp
<div x-show="{{ $show }}" x-cloak class="fixed inset-0 z-[60] flex items-end justify-center p-0 sm:items-center sm:p-4" @keydown.escape.window="{{ $closeExpr }}" role="dialog" aria-modal="true">
    <div x-show="{{ $show }}" x-transition.opacity class="absolute inset-0 bg-slate-950/60 backdrop-blur-sm" @click="{{ $closeExpr }}"></div>
    <div x-show="{{ $show }}" x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-6 opacity-0 sm:scale-95" x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
        class="card relative max-h-[92vh] w-full {{ $width }} overflow-y-auto rounded-b-none shadow-2xl sm:rounded-2xl">
        <div class="sticky top-0 z-10 flex items-center justify-between border-b border-slate-100 bg-white/90 px-5 py-4 backdrop-blur dark:border-white/[0.06] dark:bg-[#101626]/90">
            <h3 class="text-base font-semibold text-slate-900 dark:text-white">{{ $title }}</h3>
            <button type="button" class="btn-icon -mr-2" @click="{{ $closeExpr }}" aria-label="Tutup"><x-icon name="x" class="size-5" /></button>
        </div>
        <div class="p-5">{{ $slot }}</div>
    </div>
</div>
