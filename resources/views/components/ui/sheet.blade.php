@props([
    'name' => 'sheet',
    'title' => null,
    'side' => 'right', // right, left
])

<div
    x-data="{ open: false }"
    x-on:open-sheet.window="if ($event.detail === '{{ $name }}') open = true"
    x-on:close-sheet.window="if ($event.detail === '{{ $name }}') open = false"
    x-on:keydown.escape.window="open = false"
    x-show="open"
    class="fixed inset-0 z-50 overflow-hidden"
    style="display: none;"
>
    <!-- Overlay -->
    <div
        x-show="open"
        x-transition:enter="ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 bg-ink/50 backdrop-blur-xs"
        x-on:click="open = false"
    ></div>

    <div class="fixed inset-y-0 {{ $side === 'left' ? 'left-0' : 'right-0' }} max-w-full flex pl-10">
        <div
            x-show="open"
            x-transition:enter="transform transition ease-in-out duration-300"
            x-transition:enter-start="{{ $side === 'left' ? '-translate-x-full' : 'translate-x-full' }}"
            x-transition:enter-end="translate-x-0"
            x-transition:leave="transform transition ease-in-out duration-300"
            x-transition:leave-start="translate-x-0"
            x-transition:leave-end="{{ $side === 'left' ? '-translate-x-full' : 'translate-x-full' }}"
            class="w-screen max-w-md bg-canvas border-l border-line shadow-md flex flex-col"
        >
            @if($title)
                <div class="px-6 py-4 border-b border-line flex items-center justify-between">
                    <h3 class="text-base font-bold text-ink">{{ $title }}</h3>
                    <button x-on:click="open = false" class="text-slate hover:text-ink">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
            @endif

            <div class="p-6 flex-1 overflow-y-auto">
                {{ $slot }}
            </div>
        </div>
    </div>
</div>
