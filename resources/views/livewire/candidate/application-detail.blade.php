@php
    $job = $application->job;
    $company = $application->company?->name;
    $reason = \App\Enums\ApplicationRejectionReason::tryFrom((string) $application->rejection_reason_code);
    $withdrawText = __('Withdraw your application for ":title"? :company will see that you withdrew, and you cannot apply for this job again.', [
        'title' => $job?->title ?? __('this job'),
        'company' => $company ?? __('The employer'),
    ]);
@endphp

<div class="space-y-6">
    <a href="{{ route('candidate.applications') }}" class="inline-flex items-center min-h-11 text-base text-primary-dark underline-offset-4 hover:underline">{{ __('All applications') }}</a>

    <div>
        <h1 class="text-2xl font-bold text-ink break-words">{{ $job?->title ?? __('Job removed') }}</h1>
        <p class="text-base text-slate mt-1">{{ $company }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <x-ui.badge :variant="$application->status->badge()">{{ $application->status->label() }}</x-ui.badge>
            @if($job?->isLive())
                <a href="{{ route('jobs.show', $job->slug) }}" class="inline-flex items-center min-h-11 text-base text-primary-dark underline-offset-4 hover:underline">{{ __('View the job') }}</a>
            @else
                <span class="text-sm text-slate">{{ __('This job is no longer open') }}</span>
            @endif
        </div>
    </div>

    @if($notice)
        <x-ui.alert type="success">{{ $notice }}</x-ui.alert>
    @endif
    @error('withdraw')
        <x-ui.alert type="danger">{{ $message }}</x-ui.alert>
    @enderror
    <x-ui.request-error :message="__('We could not update this application. Check your connection and try again.')" />

    <x-ui.card :title="__('Progress')">
        <ol class="space-y-4">
            @foreach($application->statusHistories as $step)
                @php
                    $stepStatus = \App\Enums\ApplicationStatus::tryFrom($step->to_status);
                @endphp
                <li wire:key="step-{{ $step->id }}" class="flex gap-3" @if($loop->last) aria-current="step" @endif>
                    <span aria-hidden="true" class="mt-2 w-2 h-2 shrink-0 rounded-pills {{ $loop->last ? 'bg-primary' : 'bg-mute' }}"></span>
                    <span>
                        <span class="block text-base {{ $loop->last ? 'font-semibold text-ink' : 'text-slate' }}">{{ $stepStatus?->label() ?? $step->to_status }}</span>
                        <time datetime="{{ $step->created_at->toIso8601String() }}" class="block text-sm text-slate">{{ auth()->user()->localTime($step->created_at)->toFormattedDateString() }}</time>
                    </span>
                </li>
            @endforeach
        </ol>
        @if($application->status === \App\Enums\ApplicationStatus::REJECTED && ($reason || $application->rejection_message))
            <div class="mt-4 pt-4 border-t border-line">
                <h3 class="text-sm font-semibold text-ink">{{ __('What the employer said') }}</h3>
                @if($reason && $reason !== \App\Enums\ApplicationRejectionReason::OTHER)
                    <p class="mt-1 text-base text-slate">{{ $reason->label() }}</p>
                @endif
                @if($application->rejection_message)
                    <p class="mt-1 text-base text-slate whitespace-pre-line break-words">{{ $application->rejection_message }}</p>
                @endif
            </div>
        @endif
    </x-ui.card>

    <x-ui.card :title="__('What you sent')">
        <dl class="space-y-4 text-base">
            <div>
                <dt class="text-sm font-semibold text-ink">{{ __('CV') }}</dt>
                <dd class="text-slate break-words">{{ $application->resume?->title }}@if($application->resume?->trashed()) {{ __('(deleted from your CVs; the employer keeps this copy)') }}@endif</dd>
            </div>
            @if($application->expected_salary !== null)
                <div>
                    <dt class="text-sm font-semibold text-ink">{{ __('Expected salary a month') }}</dt>
                    <dd class="text-slate">{{ $job?->salary_currency }} {{ number_format((float) $application->expected_salary) }}</dd>
                </div>
            @endif
            <div>
                <dt class="text-sm font-semibold text-ink">{{ __('Cover letter') }}</dt>
                <dd class="text-slate whitespace-pre-line break-words">{{ $application->cover_letter_text ?? __('None') }}</dd>
            </div>
        </dl>
    </x-ui.card>

    @if($application->status->isOpen())
        <x-ui.button variant="outline" class="w-full sm:w-auto" x-data x-on:click="$dispatch('open-modal', 'withdraw')">{{ __('Withdraw application') }}</x-ui.button>
        <x-ui.confirm-dialog name="withdraw" :title="__('Withdraw application?')" :description="$withdrawText" :confirmText="__('Withdraw')" onConfirm="withdraw" />
    @endif
</div>
