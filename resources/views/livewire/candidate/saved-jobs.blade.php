<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">{{ __('Saved jobs') }}</h1>
        <p class="text-base text-slate mt-1">{{ __('Jobs you saved to come back to.') }}</p>
    </div>

    @if($status)
        <x-ui.alert type="success">{{ $status }}</x-ui.alert>
    @endif

    <x-ui.request-error />

    <div wire:loading.delay wire:target="remove, gotoPage, nextPage, previousPage">
        <x-ui.skeleton type="card" :count="3" />
    </div>

    <div wire:loading.remove.delay wire:target="remove, gotoPage, nextPage, previousPage" class="space-y-4">
        @if($saved->isEmpty())
            <x-ui.empty-state
                :title="__('No saved jobs yet')"
                :description="__('Tap Save job on any job page to keep it here.')"
                icon="briefcase"
                :actionUrl="route('jobs.index')"
                :actionLabel="__('Browse jobs')"
            />
        @else
            <ul class="space-y-4" role="list">
                @foreach($saved as $item)
                    @php($job = $item->job)
                    <li wire:key="saved-{{ $job->id }}" class="space-y-2">
                        <x-ui.job-card :job="$job" :heading-level="2" />
                        <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                            @if($job->isLive())
                                <span class="text-sm text-slate">{{ __('Saved :time', ['time' => $item->created_at->diffForHumans()]) }}</span>
                            @else
                                <x-ui.badge size="sm">{{ __('No longer open') }}</x-ui.badge>
                            @endif
                            <x-ui.button variant="ghost" size="sm" wire:click="remove({{ $job->id }})" aria-label="{{ __('Remove :title from saved jobs', ['title' => $job->title]) }}">
                                {{ __('Remove') }}
                            </x-ui.button>
                        </div>
                    </li>
                @endforeach
            </ul>

            <x-ui.pagination :paginator="$saved" />
        @endif
    </div>
</div>
