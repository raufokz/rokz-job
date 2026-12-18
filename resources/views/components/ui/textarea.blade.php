@props([
    'label' => null,
    'error' => null,
    'hint' => null,
    'rows' => 4,
    'id' => null,
])

@php
$id = $id ?? $attributes->get('name') ?? $attributes->wire('model')->value() ?? uniqid('textarea_');
$describedBy = $error ? "{$id}-error" : ($hint ? "{$id}-hint" : null);
@endphp

<div class="w-full space-y-2">
    @if($label)
        <label for="{{ $id }}" class="block text-sm font-semibold text-ink">{{ $label }}</label>
    @endif

    <textarea
        id="{{ $id }}"
        rows="{{ $rows }}"
        @if($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @if($error) aria-invalid="true" @endif
        {{ $attributes->merge([
            'class' => 'block w-full px-3 py-2 bg-canvas border rounded-controls text-base text-ink placeholder:text-mute transition-colors duration-150 ease-out focus:border-primary focus:ring-primary '
                . ($error ? 'border-danger' : 'border-line'),
        ]) }}
    >{{ $slot }}</textarea>

    @if($error)
        <p id="{{ $id }}-error" class="text-sm font-medium text-danger">{{ $error }}</p>
    @elseif($hint)
        <p id="{{ $id }}-hint" class="text-sm text-slate">{{ $hint }}</p>
    @endif
</div>
