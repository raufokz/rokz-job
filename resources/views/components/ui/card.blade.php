@props([
    'title' => null,
    'subtitle' => null,
    'headerAction' => null,
    'padding' => 'p-6',
])

<div {{ $attributes->merge(['class' => 'bg-canvas border border-line rounded-cards shadow-sm overflow-hidden']) }}>
    @if($title || $headerAction)
        <div class="px-6 py-4 border-b border-line flex items-center justify-between">
            <div>
                @if($title)
                    <h3 class="text-base font-bold text-ink">{{ $title }}</h3>
                @endif
                @if($subtitle)
                    <p class="text-xs text-slate mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @if($headerAction)
                <div>{{ $headerAction }}</div>
            @endif
        </div>
    @endif

    <div class="{{ $padding }}">
        {{ $slot }}
    </div>
</div>
