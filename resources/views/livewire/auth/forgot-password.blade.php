<x-ui.card padding="p-8">
    <div class="mb-6 text-center">
        <h2 class="text-2xl font-bold text-ink">Reset password</h2>
        <p class="text-xs text-slate mt-1">
            Forgot your password? No problem. Enter your email address and we will email you a password reset link.
        </p>
    </div>

    @if ($status)
        <x-ui.alert type="success" class="mb-6">
            {{ $status }}
        </x-ui.alert>
    @endif

    <form wire:submit="sendResetLink" class="space-y-4">
        <x-ui.input
            label="Email Address"
            type="email"
            wire:model="email"
            :error="$errors->first('email')"
            placeholder="you@example.com"
            required
            autofocus
        />

        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
            Email Password Reset Link
        </x-ui.button>
    </form>

    <div class="mt-6 pt-6 border-t border-line text-center">
        <a href="{{ route('login') }}" class="text-xs font-semibold text-primary hover:underline">
            ← Back to Sign in
        </a>
    </div>
</x-ui.card>
