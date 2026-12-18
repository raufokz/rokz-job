@props([
    'type' => 'text', // text, card, avatar, table-row
    'count' => 1,
])

<div {{ $attributes->merge(['class' => 'animate-pulse space-y-3']) }}>
    @for($i = 0; $i < $count; $i++)
        @if($type === 'card')
            <div class="p-6 bg-canvas border border-line rounded-cards space-y-4">
                <div class="h-5 bg-line rounded w-1/3"></div>
                <div class="space-y-2">
                    <div class="h-4 bg-wash rounded w-full"></div>
                    <div class="h-4 bg-wash rounded w-4/5"></div>
                </div>
            </div>
        @elseif($type === 'avatar')
            <div class="w-12 h-12 bg-line rounded-full"></div>
        @elseif($type === 'table-row')
            <div class="flex items-center gap-4 py-3 border-b border-line">
                <div class="w-8 h-8 bg-line rounded-full"></div>
                <div class="h-4 bg-line rounded w-1/4"></div>
                <div class="h-4 bg-wash rounded w-1/3"></div>
                <div class="h-4 bg-wash rounded w-1/6 ml-auto"></div>
            </div>
        @else
            <div class="h-4 bg-line rounded w-full"></div>
        @endif
    @endfor
</div>
