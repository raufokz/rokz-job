<x-public-layout :seo="$seo">
    {{-- Search --}}
    <section aria-labelledby="home-heading" class="bg-canvas border-b border-line">
        <div class="max-w-6xl mx-auto px-4 py-12 sm:py-16">
            <h1 id="home-heading" class="text-3xl sm:text-4xl font-bold text-ink leading-tight max-w-2xl">
                {{ __('Find your next job in Pakistan') }}
            </h1>
            <p class="text-lg text-slate mt-3 max-w-2xl">{{ __('Search jobs from verified employers. Apply in two taps and see where every application stands.') }}</p>

            <form method="GET" action="{{ route('jobs.index') }}" role="search" class="mt-8 grid gap-3 sm:grid-cols-[1fr_14rem_auto] sm:items-end max-w-3xl">
                <x-ui.input name="q" id="home-q" type="search" :label="__('Job title or keyword')" autocomplete="off" maxlength="100" />
                <x-ui.select name="city" id="home-city" :label="__('City')">
                    <option value="">{{ __('Any city') }}</option>
                    @foreach($cities as $city)
                        <option value="{{ $city->slug }}">{{ $city->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.button type="submit" size="lg">{{ __('Search jobs') }}</x-ui.button>
            </form>
        </div>
    </section>

    <div class="max-w-6xl mx-auto px-4 py-12 space-y-12">
        {{-- Latest --}}
        <section aria-labelledby="latest-heading" class="space-y-4">
            <div class="flex items-end justify-between gap-4">
                <h2 id="latest-heading" class="text-2xl font-bold text-ink">{{ __('Latest jobs') }}</h2>
                @if($latest->isNotEmpty())
                    <a href="{{ route('jobs.index') }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark underline-offset-4 hover:underline">{{ __('See all jobs') }}</a>
                @endif
            </div>

            @if($latest->isEmpty())
                <x-ui.empty-state
                    :title="__('No jobs are live yet')"
                    :description="__('Employers are setting up. Hiring? Post the first job.')"
                    icon="briefcase"
                    :actionUrl="route('register.employer')"
                    :actionLabel="__('Post a job')"
                />
            @else
                <ul class="grid gap-4 md:grid-cols-2" role="list">
                    @foreach($latest as $job)
                        <li><x-ui.job-card :job="$job" /></li>
                    @endforeach
                </ul>
            @endif
        </section>

        {{-- Browse --}}
        <section aria-labelledby="browse-heading" class="space-y-6">
            <h2 id="browse-heading" class="text-2xl font-bold text-ink">{{ __('Browse jobs') }}</h2>

            <div class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-lg font-semibold text-ink">{{ __('By category') }}</h3>
                    <a href="{{ route('categories.index') }}" class="inline-flex items-center min-h-11 text-base font-semibold text-primary-dark underline-offset-4 hover:underline">{{ __('All categories') }}</a>
                </div>
                <ul class="flex flex-wrap gap-2" role="list">
                    @foreach($categories as $category)
                        <li><a href="{{ route('jobs.index', ['category' => $category->slug]) }}" class="inline-flex items-center min-h-11 px-4 rounded-pills bg-canvas border border-line text-base text-ink hover:border-primary hover:text-primary-dark">{{ $category->name }}</a></li>
                    @endforeach
                </ul>
            </div>

            <div class="space-y-3">
                <h3 class="text-lg font-semibold text-ink">{{ __('By city') }}</h3>
                <ul class="flex flex-wrap gap-2" role="list">
                    @foreach($cities as $city)
                        <li><a href="{{ route('landing.city', $city->slug) }}" class="inline-flex items-center min-h-11 px-4 rounded-pills bg-canvas border border-line text-base text-ink hover:border-primary hover:text-primary-dark">{{ $city->name }}</a></li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Employers --}}
        <section aria-labelledby="employers-heading">
            <x-ui.card>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 id="employers-heading" class="text-xl font-bold text-ink">{{ __('Hiring?') }}</h2>
                        <p class="text-base text-slate mt-1">{{ __('Post a job, get approved and review applicants in one place.') }}</p>
                    </div>
                    <x-ui.button :href="route('register.employer')" variant="outline">{{ __('Post a job') }}</x-ui.button>
                </div>
            </x-ui.card>
        </section>
    </div>
</x-public-layout>
