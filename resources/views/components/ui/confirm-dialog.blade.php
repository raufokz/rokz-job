{{--
    Destructive confirmation. The description must name the consequence, e.g.
    "Close this job? 42 applicants will no longer be able to apply." It has no default on purpose.
--}}
@props([
    'name' => 'confirm',
    'title',
    'description',
    'confirmText' => null,
    'cancelText' => null,
    'onConfirm' => null,
])

<x-ui.modal :name="$name" :title="$title" maxWidth="md">
    <p class="text-base text-slate">{{ $description }}</p>

    <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', '{{ $name }}')">
            {{ $cancelText ?? __('Cancel') }}
        </x-ui.button>

        @if($onConfirm)
            <x-ui.button variant="danger" wire:click="{{ $onConfirm }}" x-on:click="$dispatch('close-modal', '{{ $name }}')">
                {{ $confirmText ?? __('Confirm') }}
            </x-ui.button>
        @else
            <x-ui.button variant="danger" x-on:click="$dispatch('confirm-action', '{{ $name }}'); $dispatch('close-modal', '{{ $name }}')">
                {{ $confirmText ?? __('Confirm') }}
            </x-ui.button>
        @endif
    </div>
</x-ui.modal>
