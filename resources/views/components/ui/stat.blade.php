{{-- A real number only. Never pass a placeholder or invented figure. --}}
@props([
    'label',
    'value',
    'trend' => null, // e.g. "+12%"
    'trendDirection' => 'neutral', // up, down, neutral
    'icon' => null,
])

@php
$trendLabel = match($trendDirection) {
    'up' => __('Up'),
    'down' => __('Down'),
    default => __('No change'),
};
@endphp

<div {{ $attributes->merge(['class' => 'bg-canvas border border-line rounded-cards p-4 shadow-sm']) }}>
    <div class="flex items-center justify-between gap-2">
        <span class="text-sm font-medium text-slate">{{ $label }}</span>
        @if($icon)
            <span aria-hidden="true" class="w-8 h-8 rounded-pills bg-primary-wash flex items-center justify-center text-primary">{{ $icon }}</span>
        @endif
    </div>

    <div class="mt-2 flex items-baseline justify-between gap-2">
        <span class="text-2xl font-bold text-ink">{{ $value }}</span>

        @if($trend)
            <span class="inline-flex items-center gap-1 text-sm font-semibold {{ $trendDirection === 'down' ? 'text-danger' : 'text-ink' }}">
                <span aria-hidden="true">{{ $trendDirection === 'up' ? '↑' : ($trendDirection === 'down' ? '↓' : '→') }}</span>
                <span class="sr-only">{{ $trendLabel }}</span>
                {{ $trend }}
            </span>
        @endif
    </div>
</div>
