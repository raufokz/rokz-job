<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">{{ __('Applicants') }}</h1>
        <p class="text-base text-slate mt-1">{{ __('Everyone who applied to your jobs on ROKZ.') }}</p>
    </div>

    <x-ui.request-error />

    @if(! $hasCompany)
        <x-ui.empty-state
            :title="__('No company linked to this account')"
            :description="__('Your employer account is not attached to a company. Contact support so we can link it.')"
            icon="alert"
            :actionUrl="route('employer.dashboard')"
            :actionLabel="__('Back to dashboard')"
        />
    @elseif($applications->isEmpty() && ! $filtered)
        <x-ui.empty-state
            :title="__('No applicants yet')"
            :description="__('When someone applies to one of your jobs, they appear here and you get an email.')"
            icon="users"
            :actionUrl="$canPost ? route('employer.jobs.create') : route('employer.jobs')"
            :actionLabel="$canPost ? __('Post a job') : __('See your jobs')"
        />
    @else
        <div class="-mx-4 px-4 overflow-x-auto" role="group" aria-label="{{ __('Filter by stage') }}">
            <div class="flex gap-2 w-max">
                @foreach($filters as $key => $label)
                    <button type="button" wire:click="$set('filter', '{{ $key }}')" aria-pressed="{{ $filter === $key ? 'true' : 'false' }}"
                        class="min-h-11 px-4 rounded-pills border text-base font-semibold transition-colors duration-150 ease-out {{ $filter === $key ? 'bg-primary text-canvas border-primary' : 'bg-canvas text-ink border-line hover:bg-wash' }}">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        <x-ui.select :label="__('Job')" id="applicants-job" wire:model.live="job">
            <option value="">{{ __('All jobs') }}</option>
            @foreach($jobs as $id => $title)
                <option value="{{ $id }}">{{ $title }}</option>
            @endforeach
        </x-ui.select>

        <div wire:loading.delay wire:target="filter, job, clear, gotoPage, nextPage, previousPage" class="w-full">
            <x-ui.skeleton type="card" :count="3" />
        </div>

        <div wire:loading.remove.delay wire:target="filter, job, clear, gotoPage, nextPage, previousPage" class="space-y-4">
            @if($applications->isEmpty())
                <x-ui.empty-state :title="__('Nobody here')" :description="__('No applicants match this stage and job.')" icon="users">
                    <x-ui.button variant="outline" wire:click="clear">{{ __('Show all applicants') }}</x-ui.button>
                </x-ui.empty-state>
            @else
                <ul class="space-y-4" role="list">
                    @foreach($applications as $application)
                        <li wire:key="applicant-{{ $application->id }}">
                            <a href="{{ route('employer.applicants.show', $application->id) }}" class="block p-4 bg-canvas border border-line rounded-cards shadow-sm transition-colors duration-150 ease-out hover:bg-wash focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
                                <span class="flex flex-wrap items-start justify-between gap-2">
                                    <span class="min-w-0 text-base font-semibold text-ink break-words">{{ $application->candidate?->name ?? __('Deleted account') }}</span>
                                    @if($application->status === \App\Enums\ApplicationStatus::APPLIED)
                                        <x-ui.badge size="sm" variant="primary">{{ __('New') }}</x-ui.badge>
                                    @else
                                        <x-ui.badge size="sm" :variant="$application->status->badge()">{{ $application->status->employerLabel() }}</x-ui.badge>
                                    @endif
                                </span>
                                <span class="block mt-1 text-sm text-slate break-words">{{ $application->job?->title }}</span>
                                <span class="block mt-1 text-sm text-slate">{{ __('Applied :time', ['time' => $application->applied_at->diffForHumans()]) }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>

                <x-ui.pagination :paginator="$applications" />
            @endif
        </div>
    @endif
</div>
