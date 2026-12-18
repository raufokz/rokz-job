@props([
    'variant' => 'primary', // primary, secondary, outline, ghost, danger
    'size' => 'md', // sm, md, lg
    'type' => 'button',
    'href' => null,
])

@php
$baseClasses = 'inline-flex items-center justify-center min-h-11 font-semibold rounded-controls transition-colors duration-150 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary disabled:opacity-50 disabled:cursor-not-allowed';

$sizeClasses = match($size) {
    'sm' => 'px-3 py-2 text-sm gap-2',
    'lg' => 'px-6 py-3 text-base gap-3',
    default => 'px-4 py-2 text-base gap-2',
};

$variantClasses = match($variant) {
    'secondary' => 'bg-wash text-ink hover:bg-line border border-line',
    'outline' => 'bg-canvas text-ink border border-line hover:bg-wash',
    'ghost' => 'bg-transparent text-slate hover:bg-wash hover:text-ink',
    'danger' => 'bg-danger text-canvas hover:opacity-90',
    default => 'bg-primary text-canvas hover:bg-primary-dark shadow-sm',
};
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => "$baseClasses $sizeClasses $variantClasses"]) }}>
        {{ $slot }}
    </a>
@else
    <button {{ $attributes->merge(['type' => $type, 'class' => "$baseClasses $sizeClasses $variantClasses"]) }}>
        {{ $slot }}
    </button>
@endif
