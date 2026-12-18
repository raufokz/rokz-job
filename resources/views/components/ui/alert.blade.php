@props([
    'type' => 'info', // info, success, warning, danger
    'title' => null,
    'dismissible' => false,
])

@php
$typeClasses = match($type) {
    'success' => 'bg-success/10 border-success/30 text-ink',
    'warning' => 'bg-warn/10 border-warn/30 text-ink',
    'danger' => 'bg-danger/10 border-danger/30 text-ink',
    default => 'bg-primary-wash border-primary/30 text-ink',
};
$role = in_array($type, ['danger', 'warning'], true) ? 'alert' : 'status';
@endphp

<div
    x-data="{ show: true }"
    x-show="show"
    role="{{ $role }}"
    {{ $attributes->merge(['class' => "p-4 border rounded-cards flex items-start gap-3 text-base $typeClasses"]) }}
>
    <div class="flex-1">
        @if($title)
            <p class="font-semibold">{{ $title }}</p>
        @endif
        <div>{{ $slot }}</div>
    </div>

    @if($dismissible)
        <button
            type="button"
            x-on:click="show = false"
            aria-label="{{ __('Dismiss') }}"
            class="-m-2 min-h-11 min-w-11 inline-flex items-center justify-center rounded-controls text-slate hover:text-ink"
        >
            <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    @endif
</div>
