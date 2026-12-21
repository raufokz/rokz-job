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

        @if($jobs->total() > 0)
            <section aria-label="{{ __('At a glance') }}" class="space-y-4">
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3">
                    <x-ui.stat :label="__('Open jobs')" :value="number_format($jobs->total())" />
                    <x-ui.stat :label="__('Companies hiring')" :value="number_format($insights['companyCount'])" />
                    @if($insights['pay'])
                        <x-ui.stat class="col-span-2 sm:col-span-1" :label="__('Typical pay a month')" :value="'PKR '.number_format($insights['pay']['median'])" />
                    @endif
                </div>
                @if($insights['pay'])
                    <p class="text-sm text-slate">
                        {{ trans_choice('Median of :count live job that shows its salary. Range PKR :low – :high.|Median of :count live jobs that show their salary. Range PKR :low – :high.', $insights['pay']['jobs'], ['count' => $insights['pay']['jobs'], 'low' => number_format($insights['pay']['low']), 'high' => number_format($insights['pay']['high'])]) }}
                        <a href="{{ route('salary-guide') }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark underline-offset-4 hover:underline">{{ __('How we work this out') }}</a>
                    </p>
                @endif
                @if($insights['companies']->isNotEmpty())
                    <div>
                        <h2 class="text-lg font-semibold text-ink">{{ __('Hiring now') }}</h2>
                        <ul class="mt-2 flex flex-wrap gap-2" role="list">
                            @foreach($insights['companies'] as $company)
                                <li><a href="{{ route('companies.show', $company->slug) }}" class="inline-flex items-center min-h-11 px-4 rounded-pills bg-canvas border border-line text-base text-ink hover:border-primary hover:text-primary-dark">{{ $company->name }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </section>
        @endif

        @foreach($related as $group)
            <section aria-labelledby="related-{{ $loop->index }}" class="space-y-3">
                <h2 id="related-{{ $loop->index }}" class="text-lg font-semibold text-ink">{{ $group['heading'] }}</h2>
                <ul class="flex flex-wrap gap-2" role="list">
                    @foreach($group['links'] as $link)
                        <li><a href="{{ $link['url'] }}" class="inline-flex items-center min-h-11 px-4 rounded-pills bg-canvas border border-line text-base text-ink hover:border-primary hover:text-primary-dark">{{ $link['label'] }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endforeach
    </div>
</x-public-layout>
