@props([
    'label' => null,
    'error' => null,
    'hint' => null,
    'type' => 'text',
    'id' => null,
])

@php
$id = $id ?? $attributes->get('name') ?? $attributes->wire('model')->value() ?? uniqid('input_');
@endphp

<div class="w-full space-y-1.5">
    @if($label)
        <label for="{{ $id }}" class="block text-xs font-semibold text-slate uppercase tracking-wider">
            {{ $label }}
        </label>
    @endif

    <div class="relative rounded-controls shadow-sm">
        <input
            id="{{ $id }}"
            type="{{ $type }}"
            {{ $attributes->merge([
                'class' => 'w-full px-3.5 py-2.5 bg-canvas border ' . ($error ? 'border-danger focus:ring-danger focus:border-danger' : 'border-line focus:ring-primary focus:border-primary') . ' rounded-controls text-sm text-ink placeholder:text-mute focus:outline-none focus:ring-2 focus:ring-offset-0 transition-colors'
            ]) }}
        />
    </div>

    @if($error)
        <p class="text-xs font-medium text-danger">{{ $error }}</p>
    @elseif($hint)
        <p class="text-xs text-mute">{{ $hint }}</p>
    @endif
</div>
