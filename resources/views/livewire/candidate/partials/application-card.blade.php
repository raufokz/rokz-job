{{-- Expects $application from Application::forCandidateList(). The whole card is one link. --}}
<a href="{{ route('candidate.applications.show', $application->id) }}" class="block p-4 bg-canvas border border-line rounded-cards shadow-sm transition-colors duration-150 ease-out hover:bg-wash focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary">
    <span class="flex flex-wrap items-start justify-between gap-2">
        <span class="min-w-0 text-base font-semibold text-ink break-words">{{ $application->job?->title ?? __('Job removed') }}</span>
        <x-ui.badge size="sm" :variant="$application->status->badge()">{{ $application->status->label() }}</x-ui.badge>
    </span>
    <span class="block mt-1 text-sm text-slate">{{ $application->company?->name }}</span>
    <span class="block mt-1 text-sm text-slate">{{ __('Applied :date', ['date' => auth()->user()->localTime($application->applied_at)->toFormattedDateString()]) }}</span>
</a>
