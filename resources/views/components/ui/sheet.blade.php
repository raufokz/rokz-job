@props([
    'name' => 'sheet',
    'title' => null,
    'side' => 'right', // right, left
])

@php
$titleId = $name.'-title';
@endphp

<div
    x-data="{ open: false, opener: null }"
    {{-- Same focus handling as x-ui.modal: into the panel on open, back to the opener on close. --}}
    x-init="$watch('open', value => {
        if (value) {
            opener = document.activeElement;
            const into = () => { if (open && ! $refs.panel.contains(document.activeElement)) $focus.within($refs.panel).first() };
            $nextTick(() => requestAnimationFrame(into));
            setTimeout(into, 250);
        } else if (opener && document.contains(opener)) {
            $nextTick(() => opener.focus());
        }
    })"
    x-on:open-sheet.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-sheet.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    x-cloak
    class="fixed inset-0 z-50 overflow-hidden"
>
    <div
        x-show="open"
        x-transition.opacity.duration.200ms
        class="fixed inset-0 bg-ink/50"
        x-on:click="open = false"
        aria-hidden="true"
    ></div>

    <div class="fixed inset-y-0 {{ $side === 'left' ? 'left-0' : 'right-0' }} flex w-full max-w-md">
        <div
            x-show="open"
            x-ref="panel"
            x-trap.noscroll="open"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="{{ $side === 'left' ? '-translate-x-full' : 'translate-x-full' }}"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transition ease-out duration-200"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="{{ $side === 'left' ? '-translate-x-full' : 'translate-x-full' }}"
            role="dialog"
            aria-modal="true"
            @if($title) aria-labelledby="{{ $titleId }}" @endif
            class="w-full bg-canvas {{ $side === 'left' ? 'border-r' : 'border-l' }} border-line shadow-md flex flex-col"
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

            <div class="p-4 sm:p-6 flex-1 overflow-y-auto">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
