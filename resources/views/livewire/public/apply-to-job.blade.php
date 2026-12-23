@php
    // Phones: the button stays under the thumb. Wide screens: it sits in the side card.
    $bar = 'fixed inset-x-0 bottom-0 z-40 p-4 bg-canvas border-t border-line lg:static lg:z-auto lg:p-0 lg:border-0';
    $open = \App\Actions\Application\SubmitApplication::takesApplications($job);
@endphp

<div>
    @if($application)
        <div class="space-y-3">
            <p class="text-base font-semibold text-ink">
                {{ $application->status === \App\Enums\ApplicationStatus::WITHDRAWN ? __('You withdrew your application') : __('You applied for this job') }}
            </p>
            <x-ui.button :href="route('candidate.applications.show', $application->id)" variant="outline" class="w-full">{{ __('View application') }}</x-ui.button>
        </div>
    @elseif(! $open)
        <p class="text-base text-slate">{{ __('This job is no longer taking applications.') }}</p>
    @elseif($candidate === null && auth()->check())
        <p class="text-base text-slate">{{ __('Only candidate accounts can apply for jobs.') }}</p>
    @else
        <div class="{{ $bar }}">
            @if($candidate === null || ! $verified)
                <x-ui.button :href="route('jobs.apply', $job->slug)" size="lg" class="w-full">{{ __('Apply now') }}</x-ui.button>
            @else
                <x-ui.button size="lg" class="w-full" x-data x-on:click="$dispatch('open-modal', 'apply')">{{ __('Apply now') }}</x-ui.button>
            @endif
        </div>
        <p class="text-sm text-slate">
            {{ $candidate ? __('Never pay a fee to apply for a job.') : __('You will sign in or create a free account first. Never pay a fee to apply for a job.') }}
        </p>
    @endif

    @if($candidate && ($open || $sent))
        <x-ui.modal name="apply" :title="$sent ? __('Application sent') : __('Apply for :title', ['title' => $job->title])">
            @if($sent)
                <div class="space-y-6" role="status">
                    <p class="text-base text-ink">{{ __('Your application for ":title" was sent to :company. We will show every change to it under Applications.', ['title' => $job->title, 'company' => $job->company->name]) }}</p>
                    <div class="flex flex-col sm:flex-row-reverse sm:justify-start gap-3">
                        <x-ui.button :href="route('candidate.applications.show', $application->id)">{{ __('View application') }}</x-ui.button>
                        <x-ui.button :href="route('jobs.index')" variant="secondary">{{ __('Keep browsing') }}</x-ui.button>
                    </div>
                </div>
            @elseif($application)
                <p class="text-base text-slate">{{ __('You have already applied for this job.') }}</p>
            @elseif(! $verified)
                <div class="space-y-4">
                    <p class="text-base text-slate">{{ __('Verify your email address before you apply. The link in our email brings you back here.') }}</p>
                    <x-ui.button :href="route('verification.notice')" class="w-full">{{ __('Verify my email') }}</x-ui.button>
                </div>
            @elseif($problem)
                <div class="space-y-4">
                    <p class="text-base text-slate">{{ $problem }}</p>
                    <x-ui.button :href="route('candidate.profile', ['step' => \App\Actions\Candidate\UpdateCandidateProfile::PRIVACY])" variant="outline" class="w-full">{{ __('Open privacy settings') }}</x-ui.button>
                </div>
            @else
                <form wire:submit="submit" novalidate class="space-y-6">
                    <x-ui.error-summary :show="$attempted" :fields="['resume_id' => '', 'cover_letter_text' => '', 'expected_salary' => '', 'file' => '']" />
                    <x-ui.request-error :message="__('Your application was not sent. Check your connection and send it again.')" />

                    @if($resumes->isEmpty())
                        <div class="space-y-3">
                            <p class="text-base text-slate">{{ __('Add a CV first. It is saved under My CVs for your next application.') }}</p>
                            @include('livewire.candidate.partials.cv-upload')
                            <p class="text-base text-slate">{{ __('No CV yet?') }} <a href="{{ route('candidate.resumes.create') }}" class="inline-flex items-center min-h-11 text-primary-dark underline">{{ __('Build one free, then come back to apply') }}</a></p>
                        </div>
                    @else
                        <fieldset class="space-y-2" @error('resume_id') aria-describedby="resume_id-error" @enderror>
                            <legend class="text-sm font-semibold text-ink">{{ __('CV to send') }}</legend>
                            @foreach($resumes as $resume)
                                <label wire:key="apply-cv-{{ $resume->id }}" class="flex items-center gap-3 px-4 py-2 min-h-11 rounded-controls border cursor-pointer border-line has-checked:border-primary has-checked:bg-primary-wash">
                                    <input type="radio" id="{{ $loop->first ? 'resume_id' : 'resume_id-'.$resume->id }}" name="resume_id" value="{{ $resume->id }}" wire:model="resume_id" class="w-5 h-5 shrink-0 border-slate text-primary">
                                    <span class="min-w-0 flex-1 text-base text-ink break-words">{{ $resume->title }}</span>
                                    @if($resume->is_default)
                                        <x-ui.badge size="sm">{{ __('Default') }}</x-ui.badge>
                                    @endif
                                </label>
                            @endforeach
                            @error('resume_id')
                                <p id="resume_id-error" class="text-sm font-medium text-danger">{{ $message }}</p>
                            @enderror
                        </fieldset>

                        <x-ui.textarea id="cover_letter_text" wire:model.blur="cover_letter_text" rows="4" maxlength="3000" :label="__('Cover letter (optional)')" :hint="__('A few lines on why you fit this job.')" :error="$errors->first('cover_letter_text')" />

                        <x-ui.input id="expected_salary" type="number" inputmode="numeric" min="0" wire:model.blur="expected_salary" :label="__('Expected salary a month in :currency (optional)', ['currency' => $job->salary_currency])" :hint="__('The employer sees this.')" :error="$errors->first('expected_salary')" />

                        <x-ui.button type="submit" size="lg" class="w-full" wire:loading.attr="disabled" wire:target="submit">
                            <span wire:loading.remove wire:target="submit">{{ __('Send application') }}</span>
                            <span wire:loading wire:target="submit">{{ __('Sending…') }}</span>
                        </x-ui.button>
                    @endif
                </form>
            @endif
        </x-ui.modal>

        @if($openSheet)
            <div x-data x-init="$nextTick(() => $dispatch('open-modal', 'apply'))"></div>
        @endif
    @endif
</div>
