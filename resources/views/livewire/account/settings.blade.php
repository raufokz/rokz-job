<div class="space-y-6 max-w-3xl">
    <h1 class="text-2xl font-bold text-ink">{{ __('Settings') }}</h1>

    <x-ui.request-error />

    <x-ui.card :title="__('Your details')">
        <form wire:submit="saveDetails" novalidate class="space-y-4">
            <x-ui.error-summary :show="$card === 'details'" :fields="['name' => '', 'timezone' => '']" />
            @if($card === 'details' && $saved)
                <x-ui.alert type="success">{{ $saved }}</x-ui.alert>
            @endif
            <x-ui.input :label="__('Full name')" wire:model.blur="name" :error="$errors->first('name')" autocomplete="name" maxlength="255" required />
            <x-ui.select :label="__('Timezone')" wire:model.change="timezone" :error="$errors->first('timezone')" :hint="__('Dates on ROKZ are shown in this timezone.')">
                @foreach($timezones as $zone)
                    <option value="{{ $zone }}">{{ str_replace('_', ' ', $zone) }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="saveDetails">
                <span wire:loading.remove wire:target="saveDetails">{{ __('Save details') }}</span>
                <span wire:loading wire:target="saveDetails">{{ __('Saving…') }}</span>
            </x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card :title="__('Email address')">
        <div class="space-y-4">
            @if($card === 'email' && $saved)
                <x-ui.alert type="success">{{ $saved }}</x-ui.alert>
            @endif
            @if($emailFailed)
                <x-ui.alert type="danger" :title="__('That link no longer works')">{{ __('It was replaced or cancelled, or the address is now used by another account. Enter your new email again to get a fresh link.') }}</x-ui.alert>
            @endif

            <p class="text-base text-slate break-words">{{ __('You sign in with:') }} <span class="font-semibold text-ink">{{ $user->email }}</span></p>

            @if($user->pending_email)
                <x-ui.alert type="info" :title="__('Check your new inbox')">
                    <p class="break-words">{{ __('We sent a link to :email. Your email changes when you open it, within 1 hour. No email? Enter the address again below.', ['email' => $user->pending_email]) }}</p>
                    <x-ui.button variant="outline" size="sm" class="mt-3" wire:click="cancelEmailChange">{{ __('Cancel this change') }}</x-ui.button>
                </x-ui.alert>
            @endif

            <form wire:submit="changeEmail" novalidate class="space-y-4">
                <x-ui.error-summary :show="$card === 'email'" :fields="['new_email' => '', 'email_password' => '']" />
                <x-ui.input :label="__('New email')" type="email" wire:model.blur="new_email" :error="$errors->first('new_email')" autocomplete="email" inputmode="email" maxlength="255" required
                    :hint="$user->isEmployer() ? __('If your company is verified by your work email, a different email domain removes the Verified badge.') : __('Your CVs keep the email written on them.')" />
                <x-ui.input :label="__('Your password')" type="password" wire:model="email_password" :error="$errors->first('email_password')" autocomplete="current-password" required />
                <x-ui.button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="changeEmail">
                    <span wire:loading.remove wire:target="changeEmail">{{ __('Send confirmation link') }}</span>
                    <span wire:loading wire:target="changeEmail">{{ __('Sending…') }}</span>
                </x-ui.button>
            </form>
        </div>
    </x-ui.card>

    <x-ui.card :title="__('Password')">
        <form wire:submit="changePassword" novalidate class="space-y-4">
            <x-ui.error-summary :show="$card === 'password'" :fields="['current_password' => '', 'password' => '']" />
            @if($card === 'password' && $saved)
                <x-ui.alert type="success">{{ $saved }}</x-ui.alert>
            @endif
            {{-- Tells password managers which account this is for. --}}
            <input type="email" value="{{ $user->email }}" autocomplete="username" class="hidden" aria-hidden="true" tabindex="-1" readonly>
            <x-ui.input :label="__('Current password')" type="password" wire:model="current_password" :error="$errors->first('current_password')" autocomplete="current-password" required />
            <x-ui.input :label="__('New password')" type="password" wire:model.blur="password" :error="$errors->first('password')" :hint="__('At least 8 characters.')" autocomplete="new-password" required />
            <x-ui.input :label="__('Confirm new password')" type="password" wire:model.blur="password_confirmation" autocomplete="new-password" required />
            <p class="text-sm text-slate">{{ __('Every other device will be signed out.') }}</p>
            <x-ui.button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="changePassword">
                <span wire:loading.remove wire:target="changePassword">{{ __('Change password') }}</span>
                <span wire:loading wire:target="changePassword">{{ __('Saving…') }}</span>
            </x-ui.button>
        </form>
    </x-ui.card>

    <x-ui.card :title="__('Emails from ROKZ')">
        <div class="space-y-2">
            @if($card === 'emails' && $saved)
                <x-ui.alert type="success" wire:key="emails-{{ md5($saved) }}">{{ $saved }}</x-ui.alert>
            @endif
            @foreach($types as $type)
                <label class="flex items-start gap-3 py-2 min-h-11 cursor-pointer">
                    <input type="checkbox" wire:model.live="emails.{{ $type->value }}" class="mt-1 w-5 h-5 shrink-0 rounded border-slate text-primary">
                    <span>
                        <span class="block text-base font-semibold text-ink">{{ $type->label() }}</span>
                        <span class="block text-sm text-slate">{{ $type->hint() }}</span>
                    </span>
                </label>
            @endforeach
            <p class="text-sm text-slate">{{ $user->isEmployer()
                ? __('Changes save right away. Emails about your password, your email address and reviews of your jobs or company are always sent.')
                : __('Changes save right away. Emails about your password and your email address are always sent.') }}</p>
        </div>
    </x-ui.card>
</div>
