<x-ui.card padding="p-8">
    <div class="mb-6 text-center">
        <h2 class="text-2xl font-bold text-ink">Set new password</h2>
        <p class="text-xs text-slate mt-1">
            Enter your email and your new password below.
        </p>
    </div>

    <form wire:submit="resetPassword" class="space-y-4">
        <input type="hidden" wire:model="token">

        <x-ui.input
            label="Email Address"
            type="email"
            wire:model="email"
            :error="$errors->first('email')"
            required
        />

        <x-ui.input
            label="New Password"
            type="password"
            wire:model="password"
            :error="$errors->first('password')"
            placeholder="••••••••"
            required
        />

        <x-ui.input
            label="Confirm New Password"
            type="password"
            wire:model="password_confirmation"
            placeholder="••••••••"
            required
        />

        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
            Reset Password
        </x-ui.button>
    </form>
</x-ui.card>
