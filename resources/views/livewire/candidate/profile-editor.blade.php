<div class="space-y-6 max-w-3xl">
    @php($S = \App\Actions\Candidate\UpdateCandidateProfile::class)
    <x-ui.request-error />

    <div>
        <h1 class="text-2xl font-bold text-ink">{{ __('Your profile') }}</h1>
        <p class="text-base text-slate mt-1" aria-live="polite">
            {{ __('Step :step of :total: :name', ['step' => $step, 'total' => count($steps), 'name' => $steps[$step]]) }}
        </p>
    </div>

    @if($completion)
        <x-ui.card>
            <div class="flex items-center justify-between gap-4">
                <p id="completion-label" class="text-base font-semibold text-ink">{{ __('Profile complete') }}</p>
                <p class="text-base font-semibold text-ink">{{ $completion->percent() }}%</p>
            </div>
            <div class="mt-2 h-2 w-full rounded-pills bg-line overflow-hidden" role="meter" aria-labelledby="completion-label"
                aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $completion->percent() }}">
                <div class="h-full rounded-pills {{ $completion->percent() >= 80 ? 'bg-success' : 'bg-primary' }}" style="width: {{ $completion->percent() }}%"></div>
            </div>
        </x-ui.card>
    @endif

    {{-- Every step is optional, so every step is a link. --}}
    <nav aria-label="{{ __('Profile steps') }}">
        <ol class="grid grid-cols-5 gap-2">
            @foreach($steps as $number => $label)
                <li>
                    <button type="button" wire:click="goTo({{ $number }})" @if($number === $step) aria-current="step" @endif
                        class="w-full min-h-11 flex flex-col items-start gap-1 text-left rounded-controls">
                        <span class="block h-1 w-full rounded-pills {{ $number <= $step ? 'bg-primary' : 'bg-line' }}"></span>
                        {{-- On a phone the bars carry the steps; the current name is in the heading above. --}}
                        <span class="sr-only sm:not-sr-only text-sm {{ $number === $step ? 'font-semibold text-ink' : 'text-primary-dark underline' }}">{{ $label }}</span>
                    </button>
                </li>
            @endforeach
        </ol>
    </nav>

    {{-- Outside the form below: it has forms of its own. --}}
    @if($step === $S::BACKGROUND)
        <livewire:candidate.profile-sections />
    @endif

    <form wire:submit="save" novalidate class="space-y-4"
          x-data x-on:profile-step-changed.window="$nextTick(() => $el.querySelector('input, select, textarea')?.focus())">
        <x-ui.error-summary :show="$attempted" :fields="array_fill_keys(array_keys($this->getRules()), '')" />

        @if($step !== $S::BACKGROUND)
        <x-ui.card>
            <div class="space-y-4">
                @if($step === $S::BASICS)
                    <x-ui.input :label="__('Full name')" wire:model.blur="name" :error="$errors->first('name')" autocomplete="name" required />
                    <x-ui.input :label="__('Phone number (optional)')" type="tel" inputmode="tel" wire:model.blur="phone" :error="$errors->first('phone')" autocomplete="tel" :hint="__('Only employers you apply to can see it.')" />
                    <x-ui.select :label="__('City (optional)')" wire:model.blur="city_id" :error="$errors->first('city_id')">
                        <option value="">{{ __('Choose a city') }}</option>
                        @foreach($cities as $id => $cityName)
                            <option value="{{ $id }}">{{ $cityName }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input :label="__('Headline (optional)')" wire:model.blur="headline" :error="$errors->first('headline')" maxlength="120" :hint="__('One line about you, for example: Laravel developer with 3 years of experience')" />
                @elseif($step === $S::WORK)
                    <x-ui.textarea :label="__('Summary (optional)')" rows="5" wire:model.blur="summary" :error="$errors->first('summary')" maxlength="2000" :hint="__('Two or three lines: the role you want, your experience and your strongest skill.')" />
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-ui.select :label="__('Kind of work (optional)')" wire:model.blur="job_category_id" :error="$errors->first('job_category_id')">
                            <option value="">{{ __('Choose one') }}</option>
                            @foreach($categories as $id => $categoryName)
                                <option value="{{ $id }}">{{ $categoryName }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.select :label="__('Experience level (optional)')" wire:model.blur="experience_level_id" :error="$errors->first('experience_level_id')">
                            <option value="">{{ __('Choose one') }}</option>
                            @foreach($experienceLevels as $id => $levelName)
                                <option value="{{ $id }}">{{ $levelName }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.select :label="__('Education (optional)')" wire:model.blur="education_level_id" :error="$errors->first('education_level_id')">
                            <option value="">{{ __('Choose one') }}</option>
                            @foreach($educationLevels as $id => $levelName)
                                <option value="{{ $id }}">{{ $levelName }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input :label="__('Years of experience')" type="number" inputmode="numeric" min="0" max="60" wire:model.blur="total_experience_years" :error="$errors->first('total_experience_years')" />
                    </div>
                    <x-ui.input :label="__('LinkedIn (optional)')" type="url" inputmode="url" placeholder="https://www.linkedin.com/in/…" wire:model.blur="linkedin" :error="$errors->first('linkedin')" />
                    <x-ui.input :label="__('GitHub (optional)')" type="url" inputmode="url" placeholder="https://github.com/…" wire:model.blur="github" :error="$errors->first('github')" />
                    <x-ui.input :label="__('Portfolio (optional)')" type="url" inputmode="url" placeholder="https://" wire:model.blur="portfolio_url" :error="$errors->first('portfolio_url')" />
                @elseif($step === $S::PREFERENCES)
                    <div class="grid gap-4 grid-cols-[1fr_8rem]">
                        <x-ui.input :label="__('Expected salary a month (optional)')" type="number" inputmode="numeric" min="0" wire:model.blur="expected_salary" :error="$errors->first('expected_salary')" />
                        <x-ui.select :label="__('Currency')" wire:model.blur="salary_currency" :error="$errors->first('salary_currency')">
                            <option value="PKR">PKR</option>
                            <option value="USD">USD</option>
                        </x-ui.select>
                    </div>
                    <x-ui.select :label="__('When can you start?')" wire:model.blur="availability" :error="$errors->first('availability')">
                        @foreach($availabilities as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input :label="__('Notice period in days')" type="number" inputmode="numeric" min="0" max="365" wire:model.blur="notice_period_days" :error="$errors->first('notice_period_days')" :hint="__('0 if you can start right away.')" />
                    <label class="flex items-start gap-3 min-h-11 py-2 cursor-pointer">
                        <input type="checkbox" wire:model="is_open_to_work" class="mt-1 w-5 h-5 rounded border-slate text-primary">
                        <span>
                            <span class="block text-base font-semibold text-ink">{{ __('I am open to work') }}</span>
                            <span class="block text-sm text-slate">{{ __('Turn this off when you are not looking for a new job. Your profile and CVs stay as they are.') }}</span>
                        </span>
                    </label>
                @else
                    <fieldset class="space-y-3">
                        <legend class="text-base font-semibold text-ink">{{ __('Who can see your profile?') }}</legend>
                        @foreach($visibilities as $option)
                            <label class="flex items-start gap-3 p-4 min-h-11 rounded-cards border cursor-pointer {{ $visibility === $option->value ? 'border-primary bg-primary-wash' : 'border-line bg-canvas' }}">
                                <input type="radio" name="visibility" value="{{ $option->value }}" wire:model.live="visibility" class="mt-1 w-5 h-5 border-slate text-primary">
                                <span>
                                    <span class="block text-base font-semibold text-ink">{{ $option->label() }}</span>
                                    <span class="block text-sm text-slate">{{ $option->description() }}</span>
                                </span>
                            </label>
                        @endforeach
                        @error('visibility')
                            <p id="visibility-error" class="text-sm text-danger">{{ $message }}</p>
                        @enderror
                    </fieldset>
                @endif
            </div>
        </x-ui.card>
        @endif

        {{-- On a phone the main button stays under the thumb. --}}
        <div class="sticky bottom-0 z-30 -mx-4 px-4 py-3 bg-canvas border-t border-line sm:static sm:mx-0 sm:p-0 sm:bg-transparent sm:border-0">
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-3">
                    @if($step > 1)
                        <x-ui.button variant="outline" wire:click="goTo({{ $step - 1 }})" class="w-full sm:w-auto">{{ __('Back') }}</x-ui.button>
                    @endif
                    <p class="text-sm font-semibold text-success shrink-0" aria-live="polite">
                        @if($saved)
                            {{ __('Saved') }} <span aria-hidden="true">✓</span>
                        @endif
                    </p>
                </div>
                <x-ui.button type="submit" size="lg" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="save">
                    <span wire:loading.remove wire:target="save">{{ $step === $S::BACKGROUND ? __('Continue') : ($step < count($steps) ? __('Save and continue') : __('Save')) }}</span>
                    <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
                </x-ui.button>
            </div>
        </div>
    </form>

    @if($step === $S::PRIVACY)
        <x-ui.card :title="__('Blocked companies')" :subtitle="__('A blocked company never sees your profile or your CVs, even if you change who can see your profile.')">
            <div class="space-y-4">
                @if($blocked->count() < $blockLimit)
                    <x-ui.input type="search" :label="__('Find a company to block')" wire:model.live.debounce.300ms="blockSearch" :error="$errors->first('blockSearch')" autocomplete="off" maxlength="100" :hint="__('Type at least two letters of the company name.')" />

                    <div wire:loading wire:target="blockSearch" class="w-full">
                        <x-ui.skeleton :count="2" />
                    </div>

                    <div wire:loading.remove wire:target="blockSearch">
                        @if(mb_strlen(trim($blockSearch)) >= 2)
                            @if($matches->isEmpty())
                                <p class="text-base text-slate">{{ __('No approved company matches ":term".', ['term' => $blockSearch]) }}</p>
                            @else
                                <ul class="divide-y divide-line" role="list">
                                    @foreach($matches as $company)
                                        <li class="flex items-center justify-between gap-3 py-2">
                                            <span class="text-base text-ink">{{ $company->name }}</span>
                                            <x-ui.button size="sm" variant="outline" wire:click="block({{ $company->id }})" wire:loading.attr="disabled" :aria-label="__('Block :company', ['company' => $company->name])">{{ __('Block') }}</x-ui.button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        @endif
                    </div>
                @else
                    <x-ui.alert type="info">{{ __('You can block up to :max companies. Unblock one to add another.', ['max' => $blockLimit]) }}</x-ui.alert>
                @endif

                @if($blocked->isEmpty())
                    <p class="text-base text-slate">{{ __('You have not blocked any company.') }}</p>
                @else
                    <ul class="divide-y divide-line border-t border-line" role="list" aria-label="{{ __('Companies you blocked') }}">
                        @foreach($blocked as $company)
                            <li class="flex items-center justify-between gap-3 py-2">
                                <span class="text-base text-ink">{{ $company->name }}</span>
                                <x-ui.button size="sm" variant="ghost" wire:click="unblock({{ $company->id }})" wire:loading.attr="disabled" :aria-label="__('Unblock :company', ['company' => $company->name])">{{ __('Unblock') }}</x-ui.button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </x-ui.card>
    @endif
</div>
