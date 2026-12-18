@props([
    'variant' => 'primary', // primary, secondary, outline, ghost, danger
    'size' => 'md', // sm, md, lg
    'type' => 'button',
])

@php
$baseClasses = 'inline-flex items-center justify-center font-semibold rounded-controls transition-all duration-150 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed';

$sizeClasses = match($size) {
    'sm' => 'px-3 py-1.5 text-xs gap-1.5',
    'lg' => 'px-6 py-3 text-base gap-2.5',
    default => 'px-4 py-2 text-sm gap-2',
};

$variantClasses = match($variant) {
    'secondary' => 'bg-wash text-ink hover:bg-line border border-line focus:ring-slate',
    'outline' => 'bg-transparent text-ink border border-line hover:bg-wash focus:ring-primary',
    'ghost' => 'bg-transparent text-slate hover:bg-wash hover:text-ink focus:ring-slate',
    'danger' => 'bg-danger text-white hover:bg-red-700 focus:ring-danger',
    default => 'bg-primary text-white hover:bg-primary-dark focus:ring-primary shadow-sm',
};
@endphp

<button {{ $attributes->merge(['type' => $type, 'class' => "$baseClasses $sizeClasses $variantClasses"]) }}>
    {{ $slot }}
</button>
