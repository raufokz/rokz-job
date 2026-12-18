<x-ui.card>
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-ink">{{ __('Verify your email') }}</h1>
        <p class="text-base text-slate mt-2">
            {{ __('We sent a link to :email. Open it to verify your address. You need a verified email before you can apply for jobs.', ['email' => auth()->user()->email]) }}
        </p>
    </div>

    @if (session('status') === 'verification-link-sent')
        <x-ui.alert type="success" class="mb-4">{{ __('A new verification link is on its way.') }}</x-ui.alert>
    @endif

    <div class="space-y-3">
        <x-ui.button wire:click="sendVerificationNotification" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="sendVerificationNotification">
            {{ __('Send the link again') }}
        </x-ui.button>
        <x-ui.button wire:click="logout" variant="ghost" class="w-full">{{ __('Log out') }}</x-ui.button>
    </div>
</x-ui.card>
