<div class="space-y-6 max-w-3xl">
    @if(! $company)
        <x-ui.empty-state
            :title="__('No company linked to this account')"
            :description="__('Your employer account is not attached to a company. Contact support so we can link it.')"
            icon="alert"
            :actionUrl="route('employer.dashboard')"
            :actionLabel="__('Back to dashboard')"
        />
    @else
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('Company profile') }}</h1>
            <p class="text-base text-slate mt-1">{{ __('Candidates see this on every job you post.') }}</p>
        </div>

        @if($saved)
            <x-ui.alert type="success" :title="__('Company profile saved')" role="status" />
        @endif

        @unless($canEdit)
            <x-ui.alert type="info" :title="__('Only the company owner can change these details')" />
        @endunless

        <x-ui.card :title="__('Verification')">
            @switch($company->trust_tier)
                @case(\App\Enums\CompanyTrustTier::TIER_0)
                    <p class="text-base text-ink font-semibold">{{ __('Not verified yet') }}</p>
                    <p class="text-base text-slate mt-1">
                        {{ __('You can post jobs now. Verified companies get a Verified badge, show higher in search and appear in Google job search. Add your company website: if your email uses the same domain, you are verified automatically. Otherwise a moderator can verify you by hand.') }}
                    </p>
                    @break
                @case(\App\Enums\CompanyTrustTier::TIER_1)
                    <x-ui.badge variant="primary">{{ __('Domain verified') }}</x-ui.badge>
                    <p class="text-base text-slate mt-2">{{ __('Your work email matches your website. Your jobs carry the Verified badge, rank higher in search and appear in Google job search.') }}</p>
                    @break
                @default
                    <x-ui.badge variant="success">{{ __('Verified company') }}</x-ui.badge>
                    <p class="text-base text-slate mt-2">{{ __('Your jobs carry the Verified badge, rank higher in search and appear in Google job search.') }}</p>
            @endswitch
        </x-ui.card>

        <form wire:submit="save" novalidate>
            <fieldset @disabled(! $canEdit) class="space-y-4">
                <legend class="sr-only">{{ __('Company details') }}</legend>

                <x-ui.error-summary :show="$attempted" :fields="['name' => '', 'website' => '', 'industry_id' => '', 'company_size' => '', 'founded_year' => '', 'city_id' => '', 'phone' => '', 'linkedin' => '', 'about' => '', 'logo' => '']" />

                <x-ui.card>
                    <div class="space-y-4">
                        <x-ui.input :label="__('Company name')" wire:model.blur="name" :error="$errors->first('name')" autocomplete="organization" required />

                        <x-ui.input :label="__('Website (optional)')" type="url" wire:model.blur="website" :error="$errors->first('website')" inputmode="url" placeholder="https://" :hint="($domainMatches && $company->trust_tier === \App\Enums\CompanyTrustTier::TIER_0) ? __('Matches your work email. Saving will verify your domain.') : __('Use the address candidates can visit, starting with https://')" />

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-ui.select :label="__('Industry')" wire:model.blur="industry_id" :error="$errors->first('industry_id')" required>
                                <option value="">{{ __('Choose an industry') }}</option>
                                @foreach($industries as $id => $label)
                                    <option value="{{ $id }}">{{ $label }}</option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.select :label="__('Company size')" wire:model.blur="company_size" :error="$errors->first('company_size')" required>
                                <option value="">{{ __('Choose a size') }}</option>
                                @foreach($sizes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.select :label="__('City')" wire:model.blur="city_id" :error="$errors->first('city_id')" required>
                                <option value="">{{ __('Choose a city') }}</option>
                                @foreach($cities as $id => $label)
                                    <option value="{{ $id }}">{{ $label }}</option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.input :label="__('Year founded (optional)')" type="number" inputmode="numeric" wire:model.blur="founded_year" :error="$errors->first('founded_year')" />

                            <x-ui.input :label="__('Phone (optional)')" type="tel" inputmode="tel" wire:model.blur="phone" :error="$errors->first('phone')" autocomplete="tel" />

                            <x-ui.input :label="__('LinkedIn page (optional)')" type="url" inputmode="url" wire:model.blur="linkedin" :error="$errors->first('linkedin')" placeholder="https://" />
                        </div>

                        <x-ui.textarea :label="__('About the company')" rows="6" wire:model.blur="about" :error="$errors->first('about')" :hint="__('At least 80 characters. What you do, who you hire, and what working there is like.')" required />
                    </div>
                </x-ui.card>

                <x-ui.card :title="__('Logo')">
                    <div class="flex flex-col sm:flex-row sm:items-center gap-4">
                        <div class="w-16 h-16 shrink-0 rounded-controls border border-line bg-wash flex items-center justify-center overflow-hidden">
                            @if($logo && ! $errors->has('logo'))
                                <img src="{{ $logo->temporaryUrl() }}" alt="{{ __('New logo preview') }}" class="w-full h-full object-contain">
                            @elseif($company->logoUrl())
                                <img src="{{ $company->logoUrl() }}" alt="{{ __(':company logo', ['company' => $company->name]) }}" class="w-full h-full object-contain">
                            @else
                                <span class="text-2xl font-bold text-slate" aria-hidden="true">{{ mb_substr($company->name, 0, 1) }}</span>
                            @endif
                        </div>

                        <div class="w-full space-y-2">
                            <label for="logo" class="block text-sm font-semibold text-ink">{{ __('Upload a logo (optional)') }}</label>
                            <input id="logo" type="file" wire:model="logo" accept="image/png,image/jpeg,image/webp"
                                @if($errors->has('logo')) aria-invalid="true" aria-describedby="logo-error" @else aria-describedby="logo-hint" @endif
                                class="block w-full min-h-11 text-base text-ink file:mr-3 file:min-h-11 file:px-4 file:rounded-controls file:border file:border-line file:bg-canvas file:text-ink file:font-semibold">
                            <p wire:loading wire:target="logo" class="text-sm text-slate" role="status">{{ __('Uploading…') }}</p>
                            @error('logo')
                                <p id="logo-error" class="text-sm font-medium text-danger">{{ $message }}</p>
                            @else
                                <p id="logo-hint" class="text-sm text-slate">{{ __('PNG, JPG or WebP, up to 1 MB. Square works best.') }}</p>
                            @enderror
                        </div>
                    </div>
                </x-ui.card>

                @if($canEdit)
                    <div class="flex justify-end">
                        <x-ui.button type="submit" size="lg" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="save,logo">
                            <span wire:loading.remove wire:target="save">{{ __('Save company profile') }}</span>
                            <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
                        </x-ui.button>
                    </div>
                @endif
            </fieldset>
        </form>
    @endif
</div>
