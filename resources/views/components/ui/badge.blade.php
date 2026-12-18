@props([
    'variant' => 'neutral', // primary, success, warn, danger, neutral, accent
    'size' => 'md', // sm, md
])

@php
$sizeClasses = match($size) {
    'sm' => 'px-2 py-0.5 text-[10px]',
    default => 'px-2.5 py-1 text-xs',
};

$variantClasses = match($variant) {
    'primary' => 'bg-primary-wash text-primary font-semibold',
    'success' => 'bg-emerald-50 text-success font-semibold border border-emerald-200',
    'warn' => 'bg-amber-50 text-warn font-semibold border border-amber-200',
    'danger' => 'bg-rose-50 text-danger font-semibold border border-rose-200',
    'accent' => 'bg-teal-50 text-accent font-semibold border border-teal-200',
    default => 'bg-wash text-slate font-medium border border-line',
};
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-pills tracking-wide leading-none $sizeClasses $variantClasses"]) }}>
    {{ $slot }}
</span>
