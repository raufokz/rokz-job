@props([
    'name' => 'modal',
    'title' => null,
    'show' => false,
    'maxWidth' => 'lg',
])

@php
$maxWidthClasses = match($maxWidth) {
    'sm' => 'sm:max-w-sm',
    'md' => 'sm:max-w-md',
    'xl' => 'sm:max-w-xl',
    '2xl' => 'sm:max-w-2xl',
    default => 'sm:max-w-lg',
};
$titleId = $name.'-title';
@endphp

<div
    x-data="{ open: @js($show), opener: null }"
    {{-- Focus goes into the dialog when it opens (also when a Livewire response opened it)
         and back to whatever opened it when it closes. --}}
    x-init="$watch('open', value => {
        if (value) {
            opener = document.activeElement;
            // Livewire may put focus back on the opener after its request; check again shortly after.
            const into = () => { if (open && ! $refs.panel.contains(document.activeElement)) $focus.within($refs.panel).first() };
            $nextTick(() => requestAnimationFrame(into));
            setTimeout(into, 150);
        } else if (opener && document.contains(opener)) {
            $nextTick(() => opener.focus());
        }
    })"
    x-on:open-modal.window="if (($event.detail?.name ?? $event.detail) === '{{ $name }}') open = true"
    x-on:close-modal.window="if (($event.detail?.name ?? $event.detail) === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 flex items-end sm:items-center justify-center sm:px-4"
>
    <div
        x-show="open"
        x-transition.opacity.duration.200ms
        class="fixed inset-0 bg-ink/50"
        x-on:click="open = false"
        aria-hidden="true"
    ></div>

    <div
        x-show="open"
        x-ref="panel"
        x-trap.noscroll="open"
        x-transition.opacity.duration.200ms
        role="dialog"
        aria-modal="true"
        @if($title) aria-labelledby="{{ $titleId }}" @endif
        class="relative w-full {{ $maxWidthClasses }} max-h-full overflow-y-auto bg-canvas border border-line rounded-t-cards sm:rounded-cards shadow-md"
    >
        @if($title)
            <div class="px-4 sm:px-6 py-3 border-b border-line flex items-center justify-between gap-4">
                <h2 id="{{ $titleId }}" class="text-lg font-semibold text-ink">{{ $title }}</h2>
                <button
                    type="button"
                    x-on:click="open = false"
                    aria-label="{{ __('Close') }}"
                    class="-mr-2 min-h-11 min-w-11 inline-flex items-center justify-center rounded-controls text-slate hover:text-ink hover:bg-wash"
                >
                    <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        @endif

        <div class="p-4 sm:p-6">
            {{ $slot }}
        </div>
    </div>
</div>
