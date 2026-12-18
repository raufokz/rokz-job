<x-ui.card padding="p-8">
    <div class="mb-6 text-center">
        <h2 class="text-2xl font-bold text-ink">Welcome back</h2>
        <p class="text-xs text-slate mt-1">Sign in to your ROKZ account</p>
    </div>

    @if (session('status'))
        <x-ui.alert type="success" class="mb-4">
            {{ session('status') }}
        </x-ui.alert>
    @endif

    <form wire:submit="login" class="space-y-4">
        <x-ui.input
            label="Email Address"
            type="email"
            wire:model="email"
            :error="$errors->first('email')"
            placeholder="you@example.com"
            required
            autofocus
        />

        <div class="space-y-1">
            <x-ui.input
                label="Password"
                type="password"
                wire:model="password"
                :error="$errors->first('password')"
                placeholder="••••••••"
                required
            />
            <div class="flex justify-end">
                <a href="{{ route('password.request') }}" class="text-xs font-semibold text-primary hover:text-primary-dark">
                    Forgot password?
                </a>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <input
                type="checkbox"
                id="remember"
                wire:model="remember"
                class="w-4 h-4 rounded text-primary border-line focus:ring-primary"
            />
            <label for="remember" class="text-xs text-slate font-medium">Keep me signed in</label>
        </div>

        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
            Sign In
        </x-ui.button>
    </form>

    <div class="mt-6 pt-6 border-t border-line text-center">
        <p class="text-xs text-slate">
            Need an account?
            <a href="{{ route('register.candidate') }}" class="font-semibold text-primary hover:underline">Register as Candidate</a>
            or
            <a href="{{ route('register.employer') }}" class="font-semibold text-primary hover:underline">Post a Job (Employer)</a>
        </p>
    </div>
</x-ui.card>
