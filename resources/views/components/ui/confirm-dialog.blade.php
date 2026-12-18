@props([
    'name' => 'confirm',
    'title' => 'Are you sure?',
    'description' => 'This action cannot be undone.',
    'confirmText' => 'Confirm',
    'cancelText' => 'Cancel',
    'onConfirm' => null,
])

<x-ui.modal :name="$name" :title="$title" maxWidth="md">
    <p class="text-sm text-slate mb-6">{{ $description }}</p>

    <div class="flex items-center justify-end gap-3">
        <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', '{{ $name }}')">
            {{ $cancelText }}
        </x-ui.button>

        @if($onConfirm)
            <x-ui.button variant="danger" wire:click="{{ $onConfirm }}" x-on:click="$dispatch('close-modal', '{{ $name }}')">
                {{ $confirmText }}
            </x-ui.button>
        @else
            <x-ui.button variant="danger" x-on:click="$dispatch('confirm-action', '{{ $name }}'); $dispatch('close-modal', '{{ $name }}')">
                {{ $confirmText }}
            </x-ui.button>
        @endif
    </div>
</x-ui.modal>
