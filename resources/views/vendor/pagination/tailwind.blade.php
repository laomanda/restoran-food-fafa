{{-- resources/views/vendor/pagination/tailwind.blade.php --}}
@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Navigasi halaman" class="w-full">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            
            {{-- Page controls --}}
            <div class="flex items-center gap-2">
                {{-- Previous --}}
                @if ($paginator->onFirstPage())
                    <span class="inline-flex items-center justify-center h-9 px-3 rounded-xl border border-slate-200 text-slate-400 bg-white select-none cursor-not-allowed">
                        ‹
                        <span class="ml-2 hidden sm:inline">Sebelumnya</span>
                    </span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}"
                       class="inline-flex items-center justify-center h-9 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700">
                        ‹
                        <span class="ml-2 hidden sm:inline">Sebelumnya</span>
                    </a>
                @endif

                {{-- Numbers --}}
                <ol class="flex items-center gap-1">
                    @foreach ($elements as $element)
                        {{-- "Three Dots" Separator --}}
                        @if (is_string($element))
                            <li class="w-9 h-9 grid place-items-center text-slate-400">…</li>
                        @endif

                        {{-- Array Of Links --}}
                        @if (is_array($element))
                            @foreach ($element as $page => $url)
                                @if ($page == $paginator->currentPage())
                                    <li>
                                        <span class="w-9 h-9 grid place-items-center rounded-xl font-semibold
                                                     bg-gold-leaf text-dark-shrine border border-transparent">
                                            {{ $page }}
                                        </span>
                                    </li>
                                @else
                                    <li>
                                        <a href="{{ $url }}"
                                           class="w-9 h-9 grid place-items-center rounded-xl border border-slate-200 bg-white
                                                  hover:bg-slate-50 text-slate-700">
                                            {{ $page }}
                                        </a>
                                    </li>
                                @endif
                            @endforeach
                        @endif
                    @endforeach
                </ol>

                {{-- Next --}}
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}"
                       class="inline-flex items-center justify-center h-9 px-3 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700">
                        <span class="mr-2 hidden sm:inline">Berikutnya</span>
                        ›
                    </a>
                @else
                    <span class="inline-flex items-center justify-center h-9 px-3 rounded-xl border border-slate-200 text-slate-400 bg-white select-none cursor-not-allowed">
                        <span class="mr-2 hidden sm:inline">Berikutnya</span>
                        ›
                    </span>
                @endif
            </div>
        </div>
    </nav>
@endif
