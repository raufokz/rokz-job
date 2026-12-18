{{--
    Error state for a Livewire data view. Put it inside the component's root element.
    If one of this component's requests fails, it says what happened and offers a retry,
    instead of Livewire's default error modal.
--}}
@props(['message' => null])

<div
    x-data="{ failed: false }"
    x-init="
        Livewire.hook('commit', ({ component, succeed, fail }) => {
            if (component.id !== $wire.$id) return;
            succeed(() => failed = false);
            fail(() => failed = true);
        });
        Livewire.hook('request', ({ fail }) => {
            fail(({ status, preventDefault }) => { if (status >= 500 || status === 0) preventDefault(); });
        });
    "
    x-show="failed"
    x-cloak
>
    <x-ui.alert type="danger" :title="__('Something went wrong')">
        <p>{{ $message ?? __('We could not update this list. Check your connection and try again.') }}</p>
        <x-ui.button variant="outline" class="mt-3" x-on:click="failed = false; $wire.$refresh()">{{ __('Try again') }}</x-ui.button>
    </x-ui.alert>
</div>
