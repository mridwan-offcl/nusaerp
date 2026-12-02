@if ($paginator->hasPages())
    <nav class="flex flex-col items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 text-sm sm:flex-row dark:border-white/[0.06]" role="navigation" aria-label="Pagination">
        <p class="text-slate-500 dark:text-slate-400">
            Menampilkan <span class="font-semibold text-slate-700 dark:text-slate-200">{{ $paginator->firstItem() }}-{{ $paginator->lastItem() }}</span>
            dari <span class="font-semibold text-slate-700 dark:text-slate-200">{{ number_format($paginator->total(), 0, ',', '.') }}</span> data
        </p>
        <div class="flex items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn-icon cursor-not-allowed opacity-40"><x-icon name="chevron-left" class="size-4" /></span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn-icon" aria-label="Sebelumnya"><x-icon name="chevron-left" class="size-4" /></a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-1 text-slate-400">…</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="inline-flex size-9 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-sm font-semibold text-white shadow-md shadow-indigo-500/30">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="hidden size-9 items-center justify-center rounded-xl text-sm font-medium text-slate-600 transition hover:bg-slate-100 sm:inline-flex dark:text-slate-300 dark:hover:bg-white/10">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn-icon" aria-label="Berikutnya"><x-icon name="chevron-right" class="size-4" /></a>
            @else
                <span class="btn-icon cursor-not-allowed opacity-40"><x-icon name="chevron-right" class="size-4" /></span>
            @endif
        </div>
    </nav>
@endif
