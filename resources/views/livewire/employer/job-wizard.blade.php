<div class="space-y-6 max-w-3xl">
    @if($blocked)
        <x-ui.empty-state
            :title="__('You cannot post jobs yet')"
            :description="auth()->user()->hasVerifiedEmail()
                ? __('Your company cannot post jobs right now. Contact support if you think this is a mistake.')
                : __('Confirm your email address first, using the link we emailed you. Then you can post jobs.')"
            icon="alert"
            :actionUrl="route('employer.dashboard')"
            :actionLabel="__('Back to dashboard')"
        />
    @elseif($locked)
        <x-ui.empty-state
            :title="__('This job can no longer be edited')"
            :description="__('It is :status. Only drafts and jobs sent back by a moderator can be changed.', ['status' => mb_strtolower($job->status->label())])"
            icon="alert"
            :actionUrl="route('employer.jobs')"
            :actionLabel="__('Back to your jobs')"
        />
    @else
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ $job ? __('Edit job') : __('Post a job') }}</h1>
            <p class="text-base text-slate mt-1" aria-live="polite">
                {{ __('Step :step of :total: :name', ['step' => $step, 'total' => count($steps), 'name' => $steps[$step]]) }}
            </p>
        </div>

        @if($job?->status === \App\Enums\JobStatus::CHANGES_REQUESTED || $job?->status === \App\Enums\JobStatus::REJECTED)
            <x-ui.alert type="warning" :title="$job->status === \App\Enums\JobStatus::REJECTED ? __('A moderator rejected this job') : __('A moderator asked for changes')">
                @if($job->rejection_reason_code)
                    <p>{{ \App\Enums\RejectionReason::tryFrom($job->rejection_reason_code)?->label() }}</p>
                @endif
                @if($job->rejection_note)
                    <p class="mt-1">{{ $job->rejection_note }}</p>
                @endif
                <p class="mt-1">{{ __('Fix it and submit again.') }}</p>
            </x-ui.alert>
        @endif

        {{-- Step list: earlier steps are links, later ones are plain text. --}}
        <nav aria-label="{{ __('Posting steps') }}">
            <ol class="grid grid-cols-4 gap-2">
                @foreach($steps as $number => $name)
                    <li>
                        @if($number <= $reached && $number !== $step)
                            <button type="button" wire:click="goTo({{ $number }})"
                                class="w-full min-h-11 flex flex-col items-start gap-1 text-left rounded-controls">
                                <span class="block h-1 w-full rounded-pills bg-primary"></span>
                                <span class="text-sm font-semibold text-primary-dark underline">{{ $name }}</span>
                            </button>
                        @else
                            <div class="w-full min-h-11 flex flex-col items-start gap-1" @if($number === $step) aria-current="step" @endif>
                                <span class="block h-1 w-full rounded-pills {{ $number === $step ? 'bg-primary' : 'bg-line' }}"></span>
                                <span class="text-sm {{ $number === $step ? 'font-semibold text-ink' : 'text-slate' }}">{{ $name }}</span>
                            </div>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>

        @if($quality)
            <x-ui.card>
                <div class="flex items-center justify-between gap-4">
                    <p id="quality-label" class="text-base font-semibold text-ink">{{ __('Job quality') }}</p>
                    <p class="text-base font-semibold text-ink">{{ __(':score of 100', ['score' => $quality['score']]) }}</p>
                </div>
                <div class="mt-2 h-2 w-full rounded-pills bg-line overflow-hidden" role="meter" aria-labelledby="quality-label"
                    aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $quality['score'] }}">
                    <div class="h-full rounded-pills {{ $quality['score'] >= 75 ? 'bg-success' : 'bg-primary' }}" style="width: {{ $quality['score'] }}%"></div>
                </div>
                @if($quality['missing'])
                    <ul class="mt-4 list-disc pl-6 space-y-1 text-base text-slate">
                        @foreach($quality['missing'] as $tip)
                            <li>{{ $tip }}</li>
                        @endforeach
                    </ul>
                @endif
            </x-ui.card>
        @endif

        @if($draftSaved)
            <x-ui.alert type="success" :title="__('Draft saved')" role="status" />
        @endif

        <form wire:submit="{{ $step === 4 ? 'submit' : 'continue' }}" novalidate class="space-y-4"
            x-data x-on:wizard-step-changed.window="$nextTick(() => document.getElementById('wizard-heading')?.focus())">
            <x-ui.error-summary :show="$attempted" :fields="array_fill_keys(array_keys($this->getRules()), '')" />

            <x-ui.card>
                <h2 id="wizard-heading" tabindex="-1" class="text-xl font-semibold text-ink mb-4">{{ $steps[$step] }}</h2>

                @if($step === 1)
                    <div class="space-y-4">
                        <x-ui.input :label="__('Job title')" wire:model.blur="title" :error="$errors->first('title')" :hint="__('For example: Senior Laravel Developer')" required />

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-ui.select :label="__('Category')" wire:model.blur="job_category_id" :error="$errors->first('job_category_id')" required>
                                <option value="">{{ __('Choose a category') }}</option>
                                @foreach($categories as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.select :label="__('Job type')" wire:model.blur="job_type_id" :error="$errors->first('job_type_id')" required>
                                <option value="">{{ __('Choose a job type') }}</option>
                                @foreach($jobTypes as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.select :label="__('Experience level')" wire:model.blur="experience_level_id" :error="$errors->first('experience_level_id')" required>
                                <option value="">{{ __('Choose a level') }}</option>
                                @foreach($experienceLevels as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.select :label="__('Education')" wire:model.blur="education_level_id" :error="$errors->first('education_level_id')" required>
                                <option value="">{{ __('Choose the minimum education') }}</option>
                                @foreach($educationLevels as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.input :label="__('Number of openings')" type="number" inputmode="numeric" min="1" wire:model.blur="vacancies" :error="$errors->first('vacancies')" required />

                            <x-ui.input :label="__('Minimum years of experience')" type="number" inputmode="numeric" min="0" wire:model.blur="min_experience_years" :error="$errors->first('min_experience_years')" required />
                        </div>
                    </div>
                @elseif($step === 2)
                    <div class="space-y-4">
                        <p class="text-base text-slate">{{ __('Leave a blank line between paragraphs. Start lines with "- " to make a list.') }}</p>
                        <x-ui.textarea :label="__('Description')" rows="8" wire:model.blur="description" :error="$errors->first('description')" :hint="__('At least 150 characters. What the role is and why it matters.')" required />
                        <x-ui.textarea :label="__('Responsibilities (optional)')" rows="6" wire:model.blur="responsibilities" :error="$errors->first('responsibilities')" />
                        <x-ui.textarea :label="__('Requirements (optional)')" rows="6" wire:model.blur="requirements" :error="$errors->first('requirements')" />
                        <x-ui.textarea :label="__('Benefits (optional)')" rows="4" wire:model.blur="benefits" :error="$errors->first('benefits')" />
                    </div>
                @elseif($step === 3)
                    <div class="space-y-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <x-ui.select :label="__('City')" wire:model.blur="city_id" :error="$errors->first('city_id')" required>
                                <option value="">{{ __('Choose a city') }}</option>
                                @foreach($cities as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.select :label="__('Workplace')" wire:model.blur="remote_type" :error="$errors->first('remote_type')" required>
                                @foreach($remoteTypes as $type)
                                    <option value="{{ $type->value }}">{{ $type->label() }}</option>
                                @endforeach
                            </x-ui.select>
                        </div>

                        <fieldset class="space-y-4">
                            <legend class="text-base font-semibold text-ink">{{ __('Salary') }}</legend>
                            <div class="grid grid-cols-2 gap-4">
                                <x-ui.input :label="__('From')" type="number" inputmode="numeric" min="0" wire:model.blur="salary_min" :error="$errors->first('salary_min')" />
                                <x-ui.input :label="__('To (optional)')" type="number" inputmode="numeric" min="0" wire:model.blur="salary_max" :error="$errors->first('salary_max')" />
                                <x-ui.select :label="__('Currency')" wire:model.blur="salary_currency" :error="$errors->first('salary_currency')">
                                    <option value="PKR">PKR</option>
                                    <option value="USD">USD</option>
                                </x-ui.select>
                                <x-ui.select :label="__('Pay period')" wire:model.blur="salary_period" :error="$errors->first('salary_period')">
                                    @foreach($periods as $period)
                                        <option value="{{ $period->value }}">{{ $period->label() }}</option>
                                    @endforeach
                                </x-ui.select>
                            </div>

                            <label class="flex items-center gap-3 min-h-11 text-base text-ink">
                                <input type="checkbox" wire:model.live="hide_salary" class="w-5 h-5 rounded border-slate text-primary">
                                {{ __('Hide the salary from candidates') }}
                            </label>

                            @if($hide_salary || $salary_min === null)
                                <x-ui.alert type="info" :title="__('Consider showing the pay')">
                                    {{ __('Candidates use the salary to decide whether a job is worth applying for. A range is enough.') }}
                                </x-ui.alert>
                            @endif
                        </fieldset>

                        <fieldset class="space-y-2">
                            <legend class="text-base font-semibold text-ink">{{ __('How should candidates apply?') }}</legend>
                            @foreach($applyMethods as $method)
                                <label class="flex items-center gap-3 min-h-11 text-base text-ink">
                                    <input type="radio" name="apply_method" value="{{ $method->value }}" wire:model.live="apply_method" class="w-5 h-5 border-slate text-primary">
                                    {{ $method->label() }}
                                </label>
                            @endforeach

                            @if($apply_method === 'external_url')
                                <x-ui.alert type="warning" :title="__('Candidates leave ROKZ to apply')">
                                    {{ __('You will not see these applications in ROKZ, and candidates cannot track them here.') }}
                                </x-ui.alert>
                                <x-ui.input :label="__('Application link')" type="url" inputmode="url" placeholder="https://" wire:model.blur="external_url" :error="$errors->first('external_url')" required />
                            @elseif($apply_method === 'email')
                                <x-ui.alert type="warning" :title="__('Applications arrive by email')">
                                    {{ __('You will not see these applications in ROKZ, and candidates cannot track them here.') }}
                                </x-ui.alert>
                                <x-ui.input :label="__('Application email')" type="email" inputmode="email" wire:model.blur="apply_email" :error="$errors->first('apply_email')" required />
                            @endif
                        </fieldset>
                    </div>
                @else
                    <p class="text-base text-slate mb-6">{{ __('This is what candidates will see. Check it, then submit.') }}</p>
                    @if($job)
                        <div class="border border-line rounded-cards p-4 sm:p-6">
                            @include('jobs.partials.detail', ['job' => $job])
                        </div>
                    @endif
                    <p class="text-base text-slate mt-6">
                        {{ $job?->company?->trust_tier->value >= config('rokz.jobs.auto_approve_tier')
                            ? __('The job goes live as soon as you submit. If our automatic checks spot something, a moderator looks at it first.')
                            : __('A moderator reviews every job before it goes live. We will email you the decision.') }}
                    </p>
                @endif
            </x-ui.card>

            <div class="flex flex-col-reverse sm:flex-row sm:justify-between gap-3">
                <div class="flex flex-col-reverse sm:flex-row gap-3">
                    @if($step > 1)
                        <x-ui.button variant="outline" wire:click="back" class="w-full sm:w-auto">{{ __('Back') }}</x-ui.button>
                    @endif
                    @if($step < 4)
                        <x-ui.button variant="ghost" wire:click="saveDraft" wire:target="saveDraft" wire:loading.attr="disabled" class="w-full sm:w-auto">{{ __('Save draft') }}</x-ui.button>
                    @endif
                </div>
                <x-ui.button type="submit" size="lg" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="continue,submit">
                    <span wire:loading.remove wire:target="continue,submit">{{ $step === 4 ? __('Submit job') : __('Continue') }}</span>
                    <span wire:loading wire:target="continue,submit">{{ __('Saving…') }}</span>
                </x-ui.button>
            </div>
        </form>
    @endif
</div>
