<x-ui.card padding="p-8">
    <div class="mb-6 text-center">
        <x-ui.badge variant="primary" class="mb-2">Candidate Signup</x-ui.badge>
        <h2 class="text-2xl font-bold text-ink">Build Your Resume & Get Hired</h2>
        <p class="text-xs text-slate mt-1">Create your free account to access ATS templates and apply to jobs</p>
    </div>

    <form wire:submit="register" class="space-y-4">
        <x-ui.input
            label="Full Name"
            wire:model="name"
            :error="$errors->first('name')"
            placeholder="John Doe"
            required
            autofocus
        />

        <x-ui.input
            label="Email Address"
            type="email"
            wire:model="email"
            :error="$errors->first('email')"
            placeholder="john@example.com"
            required
        />

        <x-ui.input
            label="Password"
            type="password"
            wire:model="password"
            :error="$errors->first('password')"
            placeholder="••••••••"
            required
        />

        <x-ui.input
            label="Confirm Password"
            type="password"
            wire:model="password_confirmation"
            placeholder="••••••••"
            required
        />

        <div class="flex items-start gap-2 pt-1">
            <input
                type="checkbox"
                id="terms"
                wire:model="terms"
                class="w-4 h-4 rounded text-primary border-line focus:ring-primary mt-0.5"
                required
            />
            <label for="terms" class="text-xs text-slate">
                I agree to the <a href="#" class="text-primary hover:underline">Terms of Service</a> and <a href="#" class="text-primary hover:underline">Privacy Policy</a>.
            </label>
        </div>
        @error('terms')
            <p class="text-xs text-danger">{{ $message }}</p>
        @enderror

        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
            Create Free Candidate Account
        </x-ui.button>
    </form>

    <div class="mt-6 pt-6 border-t border-line text-center">
        <p class="text-xs text-slate">
            Hiring talent?
            <a href="{{ route('register.employer') }}" class="font-semibold text-primary hover:underline">Create Employer Account →</a>
        </p>
    </div>
</x-ui.card>
