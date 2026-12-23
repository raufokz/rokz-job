<div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
    <div class="space-y-4">
        <h1 class="text-2xl sm:text-3xl font-bold text-ink">{{ $heading }}</h1>

        <form wire:submit="search" role="search" class="flex gap-2 max-w-2xl">
            <div class="flex-1">
                <label for="jobs-q" class="sr-only">{{ __('Job title or keyword') }}</label>
                <input id="jobs-q" type="search" wire:model="keyword" maxlength="100" autocomplete="off"
                       placeholder="{{ __('Job title or keyword') }}"
                       class="block w-full min-h-11 px-3 py-2 bg-canvas border border-line rounded-controls text-base text-ink focus:border-primary focus:ring-primary">
            </div>
            <x-ui.button type="submit">{{ __('Search') }}</x-ui.button>
        </form>

        <div class="flex flex-wrap items-center gap-2">
            <x-ui.button variant="outline" size="sm" class="lg:hidden" x-data x-on:click="$dispatch('open-sheet', 'job-filters')">
                {{ $filters->activeFilterCount() > 0 ? __('Filters (:count)', ['count' => $filters->activeFilterCount()]) : __('Filters') }}
            </x-ui.button>

            @foreach($chips as $chip)
                <button type="button" x-data x-on:click="$wire.remove('{{ $chip['key'] }}').then(() => document.getElementById('results-heading').focus())"
                        class="inline-flex items-center gap-2 min-h-11 px-3 rounded-pills bg-primary-wash text-primary-dark text-sm font-medium hover:bg-line"
                        aria-label="{{ __('Remove filter: :filter', ['filter' => $chip['label']]) }}">
                    {{ $chip['label'] }}
                    <svg aria-hidden="true" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            @endforeach

            @if(count($chips) > 1)
                <button type="button" x-data x-on:click="$wire.clearAll().then(() => document.getElementById('results-heading').focus())" class="inline-flex items-center min-h-11 px-2 text-sm font-semibold text-slate underline underline-offset-4 hover:text-ink">{{ __('Clear all') }}</button>
            @endif
        </div>
    </div>

    <div class="grid gap-8 lg:grid-cols-[18rem_1fr] items-start">
        <aside aria-labelledby="filters-heading" class="hidden lg:block bg-canvas border border-line rounded-cards p-4">
            <h2 id="filters-heading" class="text-lg font-semibold text-ink mb-4">{{ __('Filters') }}</h2>
            @include('livewire.public.partials.job-filters', ['p' => 'd-'])
        </aside>

        <section aria-labelledby="results-heading" class="space-y-4 min-w-0">
            <h2 id="results-heading" tabindex="-1" class="sr-only">{{ __('Results') }}</h2>

            <x-ui.request-error />

            @if($alertUrl)
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 p-4 bg-primary-wash rounded-cards">
                    <p class="text-base text-ink">{{ __('Get new jobs for this search by email.') }}</p>
                    <x-ui.button :href="$alertUrl" variant="outline" size="sm" class="shrink-0">{{ __('Email me jobs like this') }}</x-ui.button>
                </div>
            @endif

            @if($throttled)
                <x-ui.alert type="warning" :title="__('Too many searches')">
                    {{ __('Wait a minute, then change a filter again.') }}
                </x-ui.alert>
            @else
                <div wire:loading.delay wire:target="search, remove, clearAll, city, category, type, mode, level, education, salaryMin, posted, verified, withSalary, government">
                    <x-ui.skeleton type="card" :count="3" />
                </div>

                <div wire:loading.remove.delay wire:target="search, remove, clearAll, city, category, type, mode, level, education, salaryMin, posted, verified, withSalary, government" class="space-y-4">
                    @if($jobs->isEmpty())
                        @if($filters->isEmpty())
                            <x-ui.empty-state
                                :title="__('No jobs are live yet')"
                                :description="__('Employers are setting up. Hiring? Post the first job.')"
                                icon="briefcase"
                                :actionUrl="route('register.employer')"
                                :actionLabel="__('Post a job')"
                            />
                        @else
                            <div class="text-center py-12 px-4 bg-canvas border border-line border-dashed rounded-cards space-y-3">
                                <p class="text-lg font-semibold text-ink">{{ __('No jobs match these filters') }}</p>
                                <p class="text-base text-slate">{{ __('Remove a filter or try a broader keyword.') }}</p>
                                <x-ui.button variant="outline" wire:click="clearAll">{{ __('Clear all filters') }}</x-ui.button>
                            </div>
                        @endif
                    @else
                        <ul class="space-y-4" role="list">
                            @foreach($jobs as $job)
                                <li wire:key="job-{{ $job->id }}"><x-ui.job-card :job="$job" /></li>
                            @endforeach
                        </ul>

                        <x-ui.pagination :paginator="$jobs" :links="true" />
                    @endif
                </div>
            @endif
        </section>
    </div>

    <x-ui.sheet name="job-filters" :title="__('Filters')" side="right">
        @include('livewire.public.partials.job-filters', ['p' => 'm-'])
        <div class="sticky bottom-0 bg-canvas pt-4 mt-6 border-t border-line flex gap-2">
            <x-ui.button variant="outline" class="flex-1" wire:click="clearAll">{{ __('Clear all') }}</x-ui.button>
            <x-ui.button class="flex-1" x-on:click="$dispatch('close-sheet', 'job-filters')">{{ __('Show jobs') }}</x-ui.button>
        </div>
    </x-ui.sheet>
</div>
