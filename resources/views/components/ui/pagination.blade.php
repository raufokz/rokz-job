{{--
    Usage: <x-ui.pagination :paginator="$jobs" />
    Works with LengthAwarePaginator and simple Paginator, inside Livewire (WithPagination) or plain pages.
    On a phone it shows Previous / "Page X of Y" / Next; from sm up it also lists the page numbers.
    :links="true" renders real links even inside Livewire, so crawlers can follow public listings.
--}}
@props(['paginator', 'links' => false])

@if($paginator->hasPages())
    @php
        $isLivewire = ! $links && isset($this) && method_exists($this, 'gotoPage');
        $pageName = $paginator->getPageName();
        $current = $paginator->currentPage();
        $last = method_exists($paginator, 'lastPage') ? $paginator->lastPage() : null;
        $window = $last ? collect(range(max(1, $current - 2), min($last, $current + 2))) : collect();
        $base = 'inline-flex items-center justify-center min-h-11 min-w-11 px-3 rounded-controls text-base font-medium border';
        $idle = 'bg-canvas border-line text-ink hover:bg-wash';
        $disabled = 'bg-wash border-line text-slate cursor-not-allowed';
    @endphp

    <nav role="navigation" aria-label="{{ __('Page navigation') }}" {{ $attributes->merge(['class' => 'flex items-center justify-between gap-2']) }}>
        {{-- Previous --}}
        @if($paginator->onFirstPage())
            <span class="{{ $base }} {{ $disabled }}" aria-disabled="true">{{ __('Previous') }}</span>
        @elseif($isLivewire)
            <button type="button" wire:click="previousPage('{{ $pageName }}')" wire:loading.attr="disabled" class="{{ $base }} {{ $idle }}">{{ __('Previous') }}</button>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="{{ $base }} {{ $idle }}">{{ __('Previous') }}</a>
        @endif

        {{-- Phone: position only --}}
        <p class="sm:hidden text-base text-slate">
            @if($last)
                {{ __('Page :current of :last', ['current' => $current, 'last' => $last]) }}
            @else
                {{ __('Page :current', ['current' => $current]) }}
            @endif
        </p>

        {{-- Wider: page numbers --}}
        @if($last)
            <ul class="hidden sm:flex items-center gap-1">
                @if($window->first() > 1)
                    <li><span class="px-2 text-slate" aria-hidden="true">…</span></li>
                @endif
                @foreach($window as $page)
                    <li>
                        @if($page === $current)
                            <span aria-current="page" class="{{ $base }} bg-primary border-primary text-canvas">{{ $page }}</span>
                        @elseif($isLivewire)
                            <button type="button" wire:click="gotoPage({{ $page }}, '{{ $pageName }}')" class="{{ $base }} {{ $idle }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</button>
                        @else
                            <a href="{{ $paginator->url($page) }}" class="{{ $base }} {{ $idle }}" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                        @endif
                    </li>
                @endforeach
                @if($window->last() < $last)
                    <li><span class="px-2 text-slate" aria-hidden="true">…</span></li>
                @endif
            </ul>
        @endif

        {{-- Next --}}
        @if(! $paginator->hasMorePages())
            <span class="{{ $base }} {{ $disabled }}" aria-disabled="true">{{ __('Next') }}</span>
        @elseif($isLivewire)
            <button type="button" wire:click="nextPage('{{ $pageName }}')" wire:loading.attr="disabled" class="{{ $base }} {{ $idle }}">{{ __('Next') }}</button>
        @else
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="{{ $base }} {{ $idle }}">{{ __('Next') }}</a>
        @endif
    </nav>
@endif
