<x-ui.card>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-ink">{{ __('Reset your password') }}</h1>
        <p class="text-base text-slate mt-2">{{ __('Enter your email and we will send you a link to choose a new password.') }}</p>
    </div>

    @if ($sent)
        <x-ui.alert type="success" :title="__('Check your email')">
            {{ __('If :email has a ROKZ account, a reset link is on its way. It expires in 60 minutes.', ['email' => $email]) }}
        </x-ui.alert>
    @else
        <form wire:submit="sendResetLink" class="space-y-4" novalidate>
            <x-ui.error-summary :show="$attempted" :fields="['email' => '']" />

            <x-ui.input :label="__('Email')" type="email" wire:model="email" :error="$errors->first('email')" autocomplete="email" inputmode="email" required autofocus />

            <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="sendResetLink">
                <span wire:loading.remove wire:target="sendResetLink">{{ __('Send reset link') }}</span>
                <span wire:loading wire:target="sendResetLink">{{ __('Sending…') }}</span>
            </x-ui.button>
        </form>
    @endif

    <p class="mt-6 pt-6 border-t border-line">
        <a href="{{ route('login') }}" class="inline-flex items-center min-h-11 text-base font-semibold text-primary-dark underline">{{ __('Back to log in') }}</a>
    </p>
</x-ui.card>
