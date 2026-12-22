<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-ink">{{ __('Applications') }}</h1>
        <p class="text-base text-slate mt-1">{{ __('Every job you applied for and where it stands.') }}</p>
    </div>

    <x-ui.request-error />

    <div role="group" aria-label="{{ __('Filter by status') }}" class="flex flex-wrap gap-2">
        @foreach(['' => ['label' => __('All')]] + $groups as $key => $group)
            <button type="button" wire:click="filter('{{ $key }}')" aria-pressed="{{ $status === $key ? 'true' : 'false' }}"
                class="min-h-11 px-4 rounded-pills border text-sm font-semibold transition-colors duration-150 ease-out focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary {{ $status === $key ? 'bg-primary-wash border-primary text-primary-dark' : 'bg-canvas border-line text-slate hover:bg-wash' }}">
                {{ $group['label'] }}
            </button>
        @endforeach
    </div>

    <div wire:loading.delay wire:target="filter, gotoPage, nextPage, previousPage" class="w-full">
        <x-ui.skeleton type="card" :count="3" />
    </div>

    <div wire:loading.remove.delay wire:target="filter, gotoPage, nextPage, previousPage" class="space-y-4">
        @if($applications->isEmpty() && $filtered)
            <x-ui.empty-state :title="__('Nothing here')" :description="__('None of your applications are at this stage.')" icon="briefcase">
                <x-ui.button variant="outline" wire:click="filter('')">{{ __('Show all applications') }}</x-ui.button>
            </x-ui.empty-state>
        @elseif($applications->isEmpty())
            <x-ui.empty-state
                :title="__('No applications yet')"
                :description="__('When you apply for a job, you will see where it stands here.')"
                icon="briefcase"
                :actionUrl="route('jobs.index')"
                :actionLabel="__('Find jobs')"
            />
        @else
            <ul class="space-y-4" role="list">
                @foreach($applications as $application)
                    <li wire:key="application-{{ $application->id }}">@include('livewire.candidate.partials.application-card')</li>
                @endforeach
            </ul>

            <x-ui.pagination :paginator="$applications" />
        @endif
    </div>
</div>
