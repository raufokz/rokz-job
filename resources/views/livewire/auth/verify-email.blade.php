<x-ui.card padding="p-8">
    <div class="mb-6 text-center">
        <div class="w-12 h-12 rounded-full bg-primary-wash text-primary mx-auto mb-3 flex items-center justify-center font-bold text-xl">
            ✉
        </div>
        <h2 class="text-2xl font-bold text-ink">Verify your email address</h2>
        <p class="text-xs text-slate mt-2">
            Thanks for signing up! Before getting started, please verify your email address by clicking on the link we just emailed to you.
        </p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <x-ui.alert type="success" class="mb-6">
            A new verification link has been sent to the email address you provided during registration.
        </x-ui.alert>
    @endif

    <div class="space-y-3">
        <x-ui.button wire:click="sendVerificationNotification" variant="primary" size="lg" class="w-full">
            Resend Verification Email
        </x-ui.button>

        <x-ui.button wire:click="logout" variant="ghost" size="md" class="w-full">
            Log Out
        </x-ui.button>
    </div>
</x-ui.card>
