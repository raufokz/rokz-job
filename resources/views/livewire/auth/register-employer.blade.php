<x-ui.card padding="p-8">
    <div class="mb-6 text-center">
        <x-ui.badge variant="accent" class="mb-2">Employer & Recruiter Signup</x-ui.badge>
        <h2 class="text-2xl font-bold text-ink">Hire Top Pakistani Talent</h2>
        <p class="text-xs text-slate mt-1">Post jobs, manage applicants, and streamline your recruitment</p>
    </div>

    <form wire:submit="register" class="space-y-4">
        <x-ui.input
            label="Your Full Name"
            wire:model="name"
            :error="$errors->first('name')"
            placeholder="Jane Smith"
            required
            autofocus
        />

        <x-ui.input
            label="Company Name"
            wire:model="company_name"
            :error="$errors->first('company_name')"
            placeholder="Acme Tech Solutions"
            required
        />

        <x-ui.input
            label="Work Email Address"
            type="email"
            wire:model="email"
            :error="$errors->first('email')"
            placeholder="jane@acme.com"
            required
        />

        <x-ui.input
            label="Phone Number"
            type="tel"
            wire:model="phone"
            :error="$errors->first('phone')"
            placeholder="+92 300 1234567"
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
                I agree to the <a href="#" class="text-primary hover:underline">Terms of Service</a> and <a href="#" class="text-primary hover:underline">Employer Agreement</a>.
            </label>
        </div>
        @error('terms')
            <p class="text-xs text-danger">{{ $message }}</p>
        @enderror

        <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
            Create Employer Account & Post Jobs
        </x-ui.button>
    </form>

    <div class="mt-6 pt-6 border-t border-line text-center">
        <p class="text-xs text-slate">
            Looking for a job instead?
            <a href="{{ route('register.candidate') }}" class="font-semibold text-primary hover:underline">Create Candidate Account →</a>
        </p>
    </div>
</x-ui.card>
