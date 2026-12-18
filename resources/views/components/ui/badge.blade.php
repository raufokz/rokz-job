@props([
    'variant' => 'neutral', // primary, success, warn, danger, neutral, accent
    'size' => 'md', // sm, md
])

@php
$sizeClasses = match($size) {
    'sm' => 'px-2 py-1 text-xs',
    default => 'px-3 py-1 text-sm',
};

// Text stays dark enough for 4.5:1 on the tinted background; the colour carries in the border.
$variantClasses = match($variant) {
    'primary' => 'bg-primary-wash text-primary-dark border border-primary/30',
    // success (#0E8F5A) is about 4.1:1 on white, under 4.5:1, so it is never the text colour.
    'success' => 'bg-success/10 text-ink border border-success/40',
    'warn' => 'bg-warn/10 text-warn border border-warn/30',
    'danger' => 'bg-danger/10 text-danger border border-danger/30',
    'accent' => 'bg-accent/10 text-ink border border-accent/40',
    default => 'bg-wash text-slate border border-line',
};
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-pills font-semibold leading-none $sizeClasses $variantClasses"]) }}>
    {{ $slot }}
</span>
