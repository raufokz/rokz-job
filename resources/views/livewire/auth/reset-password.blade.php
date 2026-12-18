<x-ui.card>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-ink">{{ __('Choose a new password') }}</h1>
    </div>

    <form wire:submit="resetPassword" class="space-y-4" novalidate>
        <x-ui.error-summary :show="$errors->any()" :fields="['email' => '', 'password' => '']" />

        <x-ui.input :label="__('Email')" type="email" wire:model="email" :error="$errors->first('email')" autocomplete="email" inputmode="email" required />
        <x-ui.input :label="__('New password')" type="password" wire:model="password" :error="$errors->first('password')" :hint="__('At least 8 characters.')" autocomplete="new-password" required />
        <x-ui.input :label="__('Confirm new password')" type="password" wire:model="password_confirmation" autocomplete="new-password" required />

        <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="resetPassword">
            <span wire:loading.remove wire:target="resetPassword">{{ __('Save new password') }}</span>
            <span wire:loading wire:target="resetPassword">{{ __('Saving…') }}</span>
        </x-ui.button>
    </form>
</x-ui.card>
