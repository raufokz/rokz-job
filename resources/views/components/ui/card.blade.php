@props([
    'title' => null,
    'subtitle' => null,
    'headerAction' => null,
    'padding' => 'p-4 sm:p-6',
])

<div {{ $attributes->merge(['class' => 'bg-canvas border border-line rounded-cards shadow-sm']) }}>
    @if($title || $headerAction)
        <div class="px-4 sm:px-6 py-4 border-b border-line flex items-start justify-between gap-4">
            <div class="min-w-0">
                @if($title)
                    <h2 class="text-lg font-semibold text-ink">{{ $title }}</h2>
                @endif
                @if($subtitle)
                    <p class="text-sm text-slate mt-1">{{ $subtitle }}</p>
                @endif
            </div>
            @if($headerAction)
                <div class="shrink-0">{{ $headerAction }}</div>
            @endif
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>
</div>
