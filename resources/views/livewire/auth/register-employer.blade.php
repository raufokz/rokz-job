<x-ui.card>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-ink">{{ __('Create an employer account') }}</h1>
        <p class="text-base text-slate mt-2">{{ __('Post jobs and manage applicants in one place.') }}</p>
    </div>

    <form wire:submit="register" class="space-y-4" novalidate>
        <x-ui.error-summary :show="$attempted" :fields="['name' => '', 'company_name' => '', 'email' => '', 'phone' => '', 'password' => '', 'terms' => '']" />

        <x-ui.input :label="__('Your full name')" wire:model.blur="name" :error="$errors->first('name')" autocomplete="name" required />
        <x-ui.input :label="__('Company name')" wire:model.blur="company_name" :error="$errors->first('company_name')" autocomplete="organization" required />
        <x-ui.input :label="__('Work email')" type="email" wire:model.blur="email" :error="$errors->first('email')" autocomplete="email" inputmode="email" required />
        <x-ui.input :label="__('Phone (optional)')" type="tel" wire:model.blur="phone" :error="$errors->first('phone')" autocomplete="tel" inputmode="tel" />
        <x-ui.input :label="__('Password')" type="password" wire:model.blur="password" :error="$errors->first('password')" :hint="__('At least 8 characters.')" autocomplete="new-password" required />
        <x-ui.input :label="__('Confirm password')" type="password" wire:model.blur="password_confirmation" autocomplete="new-password" required />

        @include('livewire.auth.partials.terms')

        <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="register">
            <span wire:loading.remove wire:target="register">{{ __('Create employer account') }}</span>
            <span wire:loading wire:target="register">{{ __('Creating your account…') }}</span>
        </x-ui.button>
    </form>

    <p class="mt-6 pt-6 border-t border-line text-base text-slate">
        {{ __('Looking for a job?') }}
        <a href="{{ route('register.candidate') }}" class="font-semibold text-primary-dark underline">{{ __('Create a candidate account') }}</a>
    </p>
</x-ui.card>
