<x-public-layout :seo="$seo">
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="flex flex-wrap items-center gap-1 text-sm text-slate">
                @foreach($trail as $crumb)
                    @if($loop->last)
                        <li aria-current="page" class="text-ink">{{ $crumb['name'] }}</li>
                    @else
                        <li><a href="{{ $crumb['url'] }}" class="inline-flex items-center min-h-11 underline-offset-4 hover:underline hover:text-ink">{{ $crumb['name'] }}</a></li>
                        <li aria-hidden="true">/</li>
                    @endif
                @endforeach
            </ol>
        </nav>

        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl sm:text-3xl font-bold text-ink">{{ $heading }}</h1>
                <p class="text-base text-slate mt-1">{{ $intro }}</p>
            </div>
            <x-ui.button :href="$refineUrl" variant="outline">{{ __('Refine with filters') }}</x-ui.button>
        </div>

        @if($jobs->isEmpty())
            <x-ui.empty-state
                :title="__('No open jobs here right now')"
                :description="__('Browse every open job instead.')"
                icon="briefcase"
                :actionUrl="route('jobs.index')"
                :actionLabel="__('See all jobs')"
            />
        @else
            <ul class="space-y-4" role="list">
                @foreach($jobs as $job)
                    <li><x-ui.job-card :job="$job" :heading-level="2" /></li>
                @endforeach
            </ul>
            <x-ui.pagination :paginator="$jobs" />
        @endif

        @if($related)
            <section aria-labelledby="related-pages" class="space-y-3">
                <h2 id="related-pages" class="text-lg font-semibold text-ink">{{ __('Related searches') }}</h2>
                <ul class="flex flex-wrap gap-2" role="list">
                    @foreach($related as $link)
                        <li><a href="{{ $link['url'] }}" class="inline-flex items-center min-h-11 px-4 rounded-pills bg-canvas border border-line text-base text-ink hover:border-primary hover:text-primary-dark">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-public-layout>
