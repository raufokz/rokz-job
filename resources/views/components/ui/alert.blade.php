@props([
    'type' => 'info', // info, success, warning, danger
    'title' => null,
    'dismissible' => false,
])

@php
$typeClasses = match($type) {
    'success' => 'bg-emerald-50 border-emerald-200 text-emerald-900',
    'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
    'danger' => 'bg-rose-50 border-rose-200 text-rose-900',
    default => 'bg-primary-wash border-primary/20 text-primary-dark',
};
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    {{ $attributes->merge(['class' => "p-4 border rounded-cards flex items-start gap-3 text-sm transition-all $typeClasses"]) }}
>
    <div class="flex-1">
        @if($title)
            <h4 class="font-bold mb-0.5">{{ $title }}</h4>
        @endif
        <div>{{ $slot }}</div>
    </div>

    @if($dismissible)
        <button x-on:click="show = false" class="opacity-60 hover:opacity-100">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    @endif
</div>
