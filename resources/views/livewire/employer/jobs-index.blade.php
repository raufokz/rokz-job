<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('Jobs') }}</h1>
            <p class="text-base text-slate mt-1">{{ __('Everything your company has posted.') }}</p>
        </div>
        @if($canPost)
            <x-ui.button :href="route('employer.jobs.create')" class="w-full sm:w-auto">{{ __('Post a job') }}</x-ui.button>
        @endif
    </div>

    <x-ui.request-error />

    @if($slots)
        @php
            $freeLeft = max(0, $slots['free'] - $slots['open']);
        @endphp
        <p class="text-base text-slate">
            {{ __(':open of :free free open jobs in use.', ['open' => min($slots['open'], $slots['free']), 'free' => $slots['free']]) }}
            @if($slots['credits'] > 0)
                {{ trans_choice('{1} You also have :count job credit.|[2,*] You also have :count job credits.', $slots['credits'], ['count' => $slots['credits']]) }}
            @elseif($freeLeft === 0)
                {{ __('Close a job to post another, or contact us for more.') }}
            @endif
        </p>
    @endif

    @if($status)
        <x-ui.alert type="success" role="status">{{ $status }}</x-ui.alert>
    @endif

    {{-- Filters are links-as-buttons with aria-pressed, scrollable on a phone. --}}
    <div class="-mx-4 px-4 overflow-x-auto" role="group" aria-label="{{ __('Show jobs') }}">
        <div class="flex gap-2 w-max">
            @foreach($filters as $key => $label)
                <button type="button" wire:click="$set('filter', '{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                    class="min-h-11 px-4 rounded-pills border text-base font-semibold transition-colors duration-150 ease-out {{ $filter === $key ? 'bg-primary text-canvas border-primary' : 'bg-canvas text-ink border-line hover:bg-wash' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
    </div>

    <x-ui.skeleton type="card" :count="3" wire:loading.flex wire:target="filter,gotoPage,nextPage,previousPage" class="flex-col" />

    <div wire:loading.remove wire:target="filter,gotoPage,nextPage,previousPage" class="space-y-4">
        @forelse($jobs as $job)
            <x-ui.card wire:key="job-{{ $job->id }}">
                <div class="flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            {{-- Plain text: the buttons below are the (44px) way in. --}}
                            <h2 class="text-lg font-semibold text-ink break-words">{{ $job->title }}</h2>
                            <p class="text-base text-slate">{{ $job->locationLabel() ?: __('Location not set yet') }}</p>
                        </div>
                        <x-ui.badge :variant="$job->status->badge()" class="shrink-0">{{ $job->status->label() }}</x-ui.badge>
                    </div>

                    <dl class="flex flex-wrap gap-x-6 gap-y-1 text-base">
                        <div class="flex gap-1">
                            <dt class="text-slate">{{ __('Applicants') }}:</dt>
                            <dd class="text-ink font-semibold">{{ $job->applications_count }}</dd>
                        </div>
                        @if($job->status === \App\Enums\JobStatus::APPROVED && $job->expires_at)
                            <div class="flex gap-1">
                                <dt class="text-slate">{{ __('Expires') }}:</dt>
                                <dd class="text-ink"><time datetime="{{ $job->expires_at->toIso8601String() }}">{{ auth()->user()->localTime($job->expires_at)->toFormattedDateString() }}</time></dd>
                            </div>
                        @elseif($job->status === \App\Enums\JobStatus::PENDING && $job->submitted_at)
                            <div class="flex gap-1">
                                <dt class="text-slate">{{ __('Submitted') }}:</dt>
                                <dd class="text-ink"><time datetime="{{ $job->submitted_at->toIso8601String() }}">{{ $job->submitted_at->diffForHumans() }}</time></dd>
                            </div>
                        @else
                            <div class="flex gap-1">
                                <dt class="text-slate">{{ __('Updated') }}:</dt>
                                <dd class="text-ink"><time datetime="{{ $job->updated_at->toIso8601String() }}">{{ $job->updated_at->diffForHumans() }}</time></dd>
                            </div>
                        @endif
                    </dl>

                    @if(in_array($job->status, [\App\Enums\JobStatus::CHANGES_REQUESTED, \App\Enums\JobStatus::REJECTED], true) && ($job->rejection_note || $job->rejection_reason_code))
                        <p class="text-base text-ink bg-warn/10 border border-warn/30 rounded-controls p-3">
                            <span class="font-semibold">{{ __('Moderator:') }}</span>
                            {{ collect([\App\Enums\RejectionReason::tryFrom((string) $job->rejection_reason_code)?->label(), $job->rejection_note])->filter()->implode(' · ') }}
                        </p>
                    @endif

                    @if($job->applications_count > 0)
                        <div>
                            <x-ui.button size="sm" variant="outline" :href="route('employer.applicants', ['job' => $job->id])" aria-label="{{ __('See applicants for :title', ['title' => $job->title]) }}">{{ __('See applicants') }}</x-ui.button>
                        </div>
                    @endif

                    @if($canManage)
                        <div class="flex flex-wrap gap-2">
                            @switch($job->status)
                                @case(\App\Enums\JobStatus::DRAFT)
                                    <x-ui.button size="sm" :href="route('employer.jobs.edit', $job)">{{ __('Continue editing') }}</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" x-on:click="$wire.ask('delete', {{ $job->id }}).then(() => $dispatch('open-modal', 'job-confirm'))">{{ __('Delete draft') }}</x-ui.button>
                                    @break
                                @case(\App\Enums\JobStatus::CHANGES_REQUESTED)
                                @case(\App\Enums\JobStatus::REJECTED)
                                    <x-ui.button size="sm" :href="route('employer.jobs.edit', $job)">{{ __('Fix and resubmit') }}</x-ui.button>
                                    @break
                                @case(\App\Enums\JobStatus::APPROVED)
                                    <x-ui.button size="sm" variant="outline" wire:click="pause({{ $job->id }})">{{ __('Pause') }}</x-ui.button>
                                    <x-ui.button size="sm" variant="outline" wire:click="duplicate({{ $job->id }})">{{ __('Duplicate') }}</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" x-on:click="$wire.ask('close', {{ $job->id }}).then(() => $dispatch('open-modal', 'job-confirm'))">{{ __('Close') }}</x-ui.button>
                                    @break
                                @case(\App\Enums\JobStatus::PAUSED)
                                    <x-ui.button size="sm" variant="outline" wire:click="resume({{ $job->id }})">{{ __('Resume') }}</x-ui.button>
                                    <x-ui.button size="sm" variant="outline" wire:click="duplicate({{ $job->id }})">{{ __('Duplicate') }}</x-ui.button>
                                    <x-ui.button size="sm" variant="ghost" x-on:click="$wire.ask('close', {{ $job->id }}).then(() => $dispatch('open-modal', 'job-confirm'))">{{ __('Close') }}</x-ui.button>
                                    @break
                                @case(\App\Enums\JobStatus::PENDING)
                                    <p class="text-base text-slate">{{ __('A moderator is reviewing this job.') }}</p>
                                    @break
                                @default
                                    <x-ui.button size="sm" variant="outline" wire:click="duplicate({{ $job->id }})">{{ __('Duplicate') }}</x-ui.button>
                            @endswitch
                        </div>
                    @endif
                </div>
            </x-ui.card>
        @empty
            @if(! $hasCompany)
                <x-ui.empty-state
                    :title="__('No company linked to this account')"
                    :description="__('Your employer account is not attached to a company. Contact support so we can link it.')"
                    icon="alert"
                    :actionUrl="route('employer.dashboard')"
                    :actionLabel="__('Back to dashboard')"
                />
            @elseif($filter === 'all')
                <x-ui.empty-state
                    :title="__('No jobs yet')"
                    :description="$canPost ? __('Post your first job to start receiving applicants.') : __('Your company cannot post jobs right now. Check your dashboard for why.')"
                    icon="briefcase"
                    :actionUrl="$canPost ? route('employer.jobs.create') : route('employer.dashboard')"
                    :actionLabel="$canPost ? __('Post a job') : __('Back to dashboard')"
                />
            @else
                <x-ui.empty-state
                    :title="__('Nothing here')"
                    :description="__('No jobs match this filter.')"
                    icon="inbox"
                    :actionUrl="route('employer.jobs')"
                    :actionLabel="__('Show all jobs')"
                />
            @endif
        @endforelse

        <x-ui.pagination :paginator="$jobs" />
    </div>

    @php
        $closing = ($confirming['action'] ?? null) === 'close';
        $confirmTitle = __('Confirm');
        $confirmText = '';

        if ($confirmJob && $closing) {
            $confirmTitle = __('Close ":title"?', ['title' => $confirmJob->title]);
            $confirmText = trans_choice(
                '{0} It disappears from search and nobody else can apply. You cannot reopen it, but you can duplicate it.|{1} It disappears from search and nobody else can apply. Its :count applicant stays in your list. You cannot reopen it, but you can duplicate it.|[2,*] It disappears from search and nobody else can apply. Its :count applicants stay in your list. You cannot reopen it, but you can duplicate it.',
                $confirmJob->applications_count,
                ['count' => $confirmJob->applications_count],
            );
        } elseif ($confirmJob) {
            $confirmTitle = __('Delete the draft ":title"?', ['title' => $confirmJob->title]);
            $confirmText = __('The draft and everything typed into it are removed.');
        }
    @endphp
    <x-ui.confirm-dialog
        name="job-confirm"
        :title="$confirmTitle"
        :description="$confirmText"
        :confirmText="$closing ? __('Close job') : __('Delete draft')"
        onConfirm="confirm"
    />
</div>
