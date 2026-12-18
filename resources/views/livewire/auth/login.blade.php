<x-ui.card>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-ink">{{ __('Log in') }}</h1>
        <p class="text-base text-slate mt-2">{{ __('Welcome back to ROKZ.') }}</p>
    </div>

    @if (session('status'))
        <x-ui.alert type="success" class="mb-4">{{ session('status') }}</x-ui.alert>
    @endif

    <form wire:submit="login" class="space-y-4" novalidate>
        {{-- Errors from a redirect (e.g. a suspended account) show even before a submit. --}}
        <x-ui.error-summary :show="$attempted || $errors->any()" :fields="['email' => '', 'password' => '']" />

        <x-ui.input :label="__('Email')" type="email" wire:model="email" :error="$errors->first('email')" autocomplete="email" inputmode="email" required autofocus />
        <x-ui.input :label="__('Password')" type="password" wire:model="password" :error="$errors->first('password')" autocomplete="current-password" required />

        <div class="flex flex-wrap items-center justify-between gap-2">
            <label for="remember" class="flex items-center gap-3 min-h-11 cursor-pointer">
                <input type="checkbox" id="remember" wire:model="remember" class="w-5 h-5 rounded-controls border-slate text-primary focus:ring-primary" />
                <span class="text-base text-slate">{{ __('Keep me signed in') }}</span>
            </label>
            <a href="{{ route('password.request') }}" class="inline-flex items-center min-h-11 text-base font-semibold text-primary-dark underline">{{ __('Forgot password?') }}</a>
        </div>

        <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="login">
            <span wire:loading.remove wire:target="login">{{ __('Log in') }}</span>
            <span wire:loading wire:target="login">{{ __('Logging in…') }}</span>
        </x-ui.button>
    </form>

    <div class="mt-6 pt-6 border-t border-line text-base text-slate space-y-2">
        <p>{{ __('New to ROKZ?') }} <a href="{{ route('register.candidate') }}" class="font-semibold text-primary-dark underline">{{ __('Create a free account') }}</a></p>
        <p>{{ __('Hiring?') }} <a href="{{ route('register.employer') }}" class="font-semibold text-primary-dark underline">{{ __('Create an employer account') }}</a></p>
    </div>
</x-ui.card>
