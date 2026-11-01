{{-- Paginasi Creativly untuk komponen Livewire.
     Pemakaian: {{ $items->links('partials.pagination') }} --}}
@if ($paginator->hasPages())
    @php $pageName = $paginator->getPageName(); @endphp

    <nav role="navigation" aria-label="Navigasi halaman" class="flex flex-col items-center gap-4 sm:flex-row sm:justify-between">
        <p class="text-sm text-moon-2">
            Menampilkan <span class="font-bold text-moon">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
            dari <span class="font-bold text-moon">{{ $paginator->total() }}</span>
        </p>

        <div class="flex items-center gap-1 rounded-full border border-mat-line bg-mat-2 p-1">
            <button type="button" class="page-btn"
                    wire:click="previousPage('{{ $pageName }}')" wire:loading.attr="disabled"
                    @disabled($paginator->onFirstPage()) aria-label="Halaman sebelumnya">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 6l-6 6 6 6"/></svg>
            </button>

            {{-- Nomor halaman (desktop) --}}
            <div class="hidden items-center gap-1 sm:flex">
                @foreach ($elements as $element)
                    @if (is_string($element))
                        <span class="page-btn cursor-default" aria-hidden="true">…</span>
                    @endif

                    @if (is_array($element))
                        @foreach ($element as $page => $url)
                            @if ($page == $paginator->currentPage())
                                <span class="page-btn is-active" aria-current="page">{{ $page }}</span>
                            @else
                                <button type="button" class="page-btn"
                                        wire:click="gotoPage({{ $page }}, '{{ $pageName }}')"
                                        aria-label="Ke halaman {{ $page }}">{{ $page }}</button>
                            @endif
                        @endforeach
                    @endif
                @endforeach
            </div>

            {{-- Ringkas (HP) --}}
            <span class="px-3 text-sm font-bold tabular-nums text-moon sm:hidden">
                {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
            </span>

            <button type="button" class="page-btn"
                    wire:click="nextPage('{{ $pageName }}')" wire:loading.attr="disabled"
                    @disabled(! $paginator->hasMorePages()) aria-label="Halaman berikutnya">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
            </button>
        </div>
    </nav>
@endif