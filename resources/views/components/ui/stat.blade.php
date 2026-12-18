@props([
    'label',
    'value',
    'trend' => null, // e.g. "+12%"
    'trendDirection' => 'up', // up, down, neutral
    'icon' => null,
])

<div {{ $attributes->merge(['class' => 'bg-canvas border border-line rounded-cards p-5 shadow-sm']) }}>
    <div class="flex items-center justify-between">
        <span class="text-xs font-semibold text-slate uppercase tracking-wider">{{ $label }}</span>
        @if($icon)
            <div class="w-8 h-8 rounded-full bg-wash flex items-center justify-center text-primary">
                {{ $icon }}
            </div>
        @endif
    </div>

    <div class="mt-2 flex items-baseline justify-between">
        <span class="text-2xl font-bold text-ink">{{ $value }}</span>

        @if($trend)
            <span class="inline-flex items-center text-xs font-bold {{ $trendDirection === 'up' ? 'text-success' : ($trendDirection === 'down' ? 'text-danger' : 'text-slate') }}">
                @if($trendDirection === 'up')
                    ↑
                @elseif($trendDirection === 'down')
                    ↓
                @endif
                {{ $trend }}
            </span>
        @endif
    </div>
</div>
