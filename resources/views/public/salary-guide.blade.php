<x-public-layout :seo="$seo">
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">{{ __('Salary guide for jobs in Pakistan') }}</h1>
            <p class="text-base text-slate mt-1 max-w-3xl">{{ __('Typical monthly pay in PKR by job category, worked out from live jobs on ROKZ that show their salary.') }}</p>
        </div>

        @if($rows->isEmpty())
            <x-ui.empty-state
                :title="__('Not enough salary data yet')"
                :description="__('A category appears here once :count live jobs in it show their pay.', ['count' => $minJobs])"
                icon="briefcase"
                :actionUrl="route('jobs.index')"
                :actionLabel="__('Browse open jobs')"
            />
        @else
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="list">
                @foreach($rows as $row)
                    <li>
                        <x-ui.card class="h-full">
                            <h2 class="text-lg font-semibold text-ink">
                                <a href="{{ route('jobs.index', ['category' => $row['category']->slug]) }}" class="inline-flex items-center min-h-11 hover:underline underline-offset-4">{{ $row['category']->name }}</a>
                            </h2>
                            <dl class="mt-2 space-y-2">
                                <div>
                                    <dt class="text-sm font-medium text-slate">{{ __('Median per month') }}</dt>
                                    <dd class="text-2xl font-bold text-ink">PKR {{ number_format($row['median']) }}</dd>
                                </div>
                                <div>
                                    <dt class="text-sm font-medium text-slate">{{ __('Typical range') }}</dt>
                                    <dd class="text-base text-ink">PKR {{ number_format($row['low']) }} – {{ number_format($row['high']) }}</dd>
                                </div>
                            </dl>
                            <p class="text-sm text-slate mt-3">{{ trans_choice('Based on :count live job|Based on :count live jobs', $row['jobs'], ['count' => $row['jobs']]) }}</p>
                        </x-ui.card>
                    </li>
                @endforeach
            </ul>
        @endif

        <x-ui.card>
            <h2 class="text-lg font-semibold text-ink">{{ __('Where these numbers come from') }}</h2>
            <ul class="mt-2 space-y-1 text-base text-slate list-disc pl-6">
                <li>{{ __('Only jobs live on ROKZ today, in PKR, whose employer chose to show the salary.') }}</li>
                <li>{{ __('Each job counts once, at the middle of its pay range. Hourly, daily and yearly pay is converted to a month.') }}</li>
                <li>{{ __('The typical range is the middle half of those jobs. Figures are rounded to the nearest thousand.') }}</li>
                <li>{{ __('This is a guide to advertised pay, not a survey of what people earn.') }}</li>
            </ul>
            <p class="text-sm text-slate mt-3">{{ __('Updated :date', ['date' => $asOf->timezone(auth()->user()?->timezone ?? config('app.timezone'))->translatedFormat('j F Y')]) }}</p>
        </x-ui.card>
    </div>
</x-public-layout>
