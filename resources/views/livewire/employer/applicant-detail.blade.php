@php
    $withdrawn = $application->status === \App\Enums\ApplicationStatus::WITHDRAWN;
    $rejected = $application->status === \App\Enums\ApplicationStatus::REJECTED;
@endphp

<div class="space-y-6">
    <a href="{{ route('employer.applicants') }}" class="inline-flex items-center min-h-11 text-base text-primary-dark underline-offset-4 hover:underline">{{ __('All applicants') }}</a>

    <div>
        <h1 class="text-2xl font-bold text-ink break-words">{{ $application->candidate?->name ?? __('Deleted account') }}</h1>
        <p class="text-base text-slate mt-1 break-words">{{ $application->job?->title }}</p>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <x-ui.badge :variant="$application->status->badge()">{{ $application->status->employerLabel() }}</x-ui.badge>
            <span class="text-sm text-slate">{{ __('Applied :date', ['date' => auth()->user()->localTime($application->applied_at)->toFormattedDateString()]) }}</span>
        </div>
    </div>

    @if($notice)
        <x-ui.alert type="success">{{ $notice }}</x-ui.alert>
    @endif
    <x-ui.request-error :message="__('We could not update this applicant. Check your connection and try again.')" />

    <div class="grid gap-6 lg:grid-cols-[1fr_20rem] lg:grid-rows-[auto_1fr] items-start">
        <div class="min-w-0">
            <x-ui.card :title="__('Application')">
                <div class="space-y-4">
                    @if($canDownload)
                        <x-ui.button wire:click="download" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="download">{{ __('Open the CV') }}</x-ui.button>
                    @else
                        <p class="text-base text-slate">{{ __('This CV is not available.') }}</p>
                    @endif
                    <dl class="space-y-4 text-base">
                        @if($application->expected_salary !== null)
                            <div>
                                <dt class="text-sm font-semibold text-ink">{{ __('Expected salary a month') }}</dt>
                                <dd class="text-slate">{{ $application->job?->salary_currency }} {{ number_format((float) $application->expected_salary) }}</dd>
                            </div>
                        @endif
                        <div>
                            <dt class="text-sm font-semibold text-ink">{{ __('Cover letter') }}</dt>
                            <dd class="text-slate whitespace-pre-line break-words">{{ $application->cover_letter_text ?? __('None') }}</dd>
                        </div>
                    </dl>
                </div>
            </x-ui.card>
        </div>

        {{-- Before the notes, so on a phone the decision sits right under the CV. --}}
        <div class="space-y-6 min-w-0 lg:col-start-2 lg:row-start-1 lg:row-span-2">
            @if($withdrawn)
                <x-ui.alert type="info">{{ __('The candidate withdrew this application.') }}</x-ui.alert>
            @elseif($canManage)
                <x-ui.card :title="__('Next step')" :subtitle="__('The candidate gets an email each time you change the stage.')">
                    <form wire:submit="move" novalidate class="space-y-4">
                        <x-ui.select id="stage" :label="__('Move to')" wire:model="stage" :error="$errors->first('stage')">
                            <option value="">{{ __('Choose a stage') }}</option>
                            @foreach($stages as $option)
                                <option value="{{ $option->value }}">{{ $option->employerLabel() }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.button type="submit" class="w-full" wire:loading.attr="disabled" wire:target="move">{{ __('Update stage') }}</x-ui.button>
                        @unless($rejected)
                            <x-ui.button variant="outline" class="w-full" x-on:click="$dispatch('open-modal', 'reject')">{{ __('Reject') }}</x-ui.button>
                        @endunless
                    </form>
                </x-ui.card>
            @endif

            <x-ui.card :title="__('Progress')">
                <ol class="space-y-4">
                    @foreach($application->statusHistories as $step)
                        <li wire:key="step-{{ $step->id }}" class="text-base">
                            <span class="block {{ $loop->last ? 'font-semibold text-ink' : 'text-slate' }}">{{ \App\Enums\ApplicationStatus::tryFrom($step->to_status)?->employerLabel() ?? $step->to_status }}</span>
                            <span class="block text-sm text-slate">{{ $step->actor?->name }} · <time datetime="{{ $step->created_at->toIso8601String() }}">{{ auth()->user()->localTime($step->created_at)->toFormattedDateString() }}</time></span>
                        </li>
                    @endforeach
                </ol>
                @if($rejected)
                    <div class="mt-4 pt-4 border-t border-line text-base text-slate">
                        <p>{{ __('Reason: :reason', ['reason' => \App\Enums\ApplicationRejectionReason::tryFrom((string) $application->rejection_reason_code)?->label() ?? __('Not given')]) }}</p>
                        @if($application->rejection_message)
                            <p class="mt-1 whitespace-pre-line break-words">{{ $application->rejection_message }}</p>
                        @endif
                    </div>
                @endif
            </x-ui.card>
        </div>

        <div class="min-w-0">
            <x-ui.card :title="__('Team notes')" :subtitle="__('Only your team sees these, never the candidate.')">
                <div class="space-y-6">
                    @if($canManage)
                        <form wire:submit="addNote" novalidate class="space-y-3">
                            <x-ui.textarea id="note" wire:model="note" rows="3" maxlength="2000" :label="__('Add a note')" :error="$errors->first('note')" />
                            <x-ui.button type="submit" variant="outline" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="addNote">{{ __('Save note') }}</x-ui.button>
                        </form>
                    @endif
                    @if($application->notes->isEmpty())
                        <p class="text-base text-slate">{{ __('No notes yet.') }}</p>
                    @else
                        <ul class="space-y-4" role="list">
                            @foreach($application->notes as $item)
                                <li wire:key="note-{{ $item->id }}" class="pt-4 border-t border-line">
                                    <p class="text-base text-ink whitespace-pre-line break-words">{{ $item->note }}</p>
                                    <p class="mt-1 text-sm text-slate">{{ $item->author?->name }} · <time datetime="{{ $item->created_at->toIso8601String() }}">{{ $item->created_at->diffForHumans() }}</time></p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </x-ui.card>
        </div>
    </div>

    @if($canManage && ! $withdrawn && ! $rejected)
        <x-ui.modal name="reject" :title="__('Reject this application?')">
            <form wire:submit="reject" novalidate class="space-y-6">
                <p class="text-base text-slate">{{ __('The candidate gets an email, and sees the reason and message on their application page.') }}</p>
                <x-ui.select id="reason" :label="__('Reason')" wire:model.blur="reason" :error="$errors->first('reason')">
                    <option value="">{{ __('Choose a reason') }}</option>
                    @foreach($reasons as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.textarea id="message" wire:model.blur="message" rows="4" maxlength="1000" :label="__('Message to the candidate (optional)')" :error="$errors->first('message')" />
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                    <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'reject')">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit" variant="danger" wire:loading.attr="disabled" wire:target="reject">{{ __('Reject and tell the candidate') }}</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endif
</div>
