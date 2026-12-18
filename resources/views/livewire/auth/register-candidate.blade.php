<x-ui.card>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-ink">{{ __('Create your free account') }}</h1>
        <p class="text-base text-slate mt-2">{{ __('Build an ATS-ready CV and apply for jobs in two taps.') }}</p>
    </div>

    <form wire:submit="register" class="space-y-4" novalidate>
        <x-ui.error-summary :show="$attempted" :fields="['name' => '', 'email' => '', 'password' => '', 'terms' => '']" />

        <x-ui.input :label="__('Full name')" wire:model.blur="name" :error="$errors->first('name')" autocomplete="name" required />
        <x-ui.input :label="__('Email')" type="email" wire:model.blur="email" :error="$errors->first('email')" autocomplete="email" inputmode="email" required />
        <x-ui.input :label="__('Password')" type="password" wire:model.blur="password" :error="$errors->first('password')" :hint="__('At least 8 characters.')" autocomplete="new-password" required />
        <x-ui.input :label="__('Confirm password')" type="password" wire:model.blur="password_confirmation" autocomplete="new-password" required />

        @include('livewire.auth.partials.terms')

        <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="register">
            <span wire:loading.remove wire:target="register">{{ __('Create account') }}</span>
            <span wire:loading wire:target="register">{{ __('Creating your account…') }}</span>
        </x-ui.button>
    </form>

    <p class="mt-6 pt-6 border-t border-line text-base text-slate">
        {{ __('Hiring?') }}
        <a href="{{ route('register.employer') }}" class="font-semibold text-primary-dark underline">{{ __('Create an employer account') }}</a>
    </p>
</x-ui.card>
