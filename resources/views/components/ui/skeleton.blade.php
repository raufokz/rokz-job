{{-- Loading state. Never a spinner. Pulse stops under prefers-reduced-motion (app.css). --}}
@props([
    'type' => 'text', // text, card, avatar, table-row
    'count' => 1,
])

<div role="status" aria-live="polite" {{ $attributes->merge(['class' => 'animate-pulse space-y-3']) }}>
    <span class="sr-only">{{ __('Loading…') }}</span>
    @for($i = 0; $i < $count; $i++)
        @if($type === 'card')
            <div aria-hidden="true" class="p-4 sm:p-6 bg-canvas border border-line rounded-cards space-y-4">
                <div class="h-5 bg-line rounded-controls w-1/3"></div>
                <div class="space-y-2">
                    <div class="h-4 bg-line rounded-controls w-full"></div>
                    <div class="h-4 bg-line rounded-controls w-4/5"></div>
                </div>
            </div>
        @elseif($type === 'avatar')
            <div aria-hidden="true" class="w-12 h-12 bg-line rounded-pills"></div>
        @elseif($type === 'table-row')
            <div aria-hidden="true" class="flex items-center gap-4 py-3 border-b border-line">
                <div class="w-8 h-8 bg-line rounded-pills"></div>
                <div class="h-4 bg-line rounded-controls w-1/4"></div>
                <div class="h-4 bg-line rounded-controls w-1/3"></div>
                <div class="h-4 bg-line rounded-controls w-1/6 ml-auto"></div>
            </div>
        @else
            <div aria-hidden="true" class="h-4 bg-line rounded-controls w-full"></div>
        @endif
    @endfor
</div>
