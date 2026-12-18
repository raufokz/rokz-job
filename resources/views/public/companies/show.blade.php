<x-public-layout :seo="$seo">
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="flex flex-wrap items-center gap-1 text-sm text-slate">
                <li><a href="{{ route('companies.index') }}" class="inline-flex items-center min-h-11 underline-offset-4 hover:underline hover:text-ink">{{ __('Companies') }}</a></li>
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-ink truncate max-w-[16rem]">{{ $company->name }}</li>
            </ol>
        </nav>

        <x-ui.card>
            <div class="space-y-6">
                <header class="flex items-start gap-4">
                    <div class="w-16 h-16 shrink-0 rounded-controls border border-line bg-wash flex items-center justify-center overflow-hidden">
                        @if($company->logoUrl())
                            <img src="{{ $company->logoUrl() }}" alt="{{ __(':company logo', ['company' => $company->name]) }}" width="64" height="64" class="w-full h-full object-contain">
                        @else
                            <span class="text-2xl font-bold text-slate" aria-hidden="true">{{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}</span>
                        @endif
                    </div>
                    <div class="min-w-0 space-y-2">
                        <h1 class="text-2xl sm:text-3xl font-bold text-ink break-words">{{ $company->name }}</h1>
                        @if($company->is_verified)
                            <x-ui.badge variant="primary" size="sm">{{ __('Verified company') }}</x-ui.badge>
                        @endif
                    </div>
                </header>

                <dl class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-base">
                    @foreach(array_filter([
                        __('Industry') => $company->industry?->name,
                        __('Size') => $size ? __(':size people', ['size' => $size]) : null,
                        __('Based in') => $company->city?->name,
                        __('Founded') => $company->founded_year,
                    ]) as $label => $value)
                        <div>
                            <dt class="text-sm font-semibold text-slate">{{ $label }}</dt>
                            <dd class="text-ink">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                @if($company->about)
                    <section class="space-y-2">
                        <h2 class="text-lg font-semibold text-ink">{{ __('About') }}</h2>
                        {{-- Purified on save (RichText::fromPlainText), which is what makes {!! !!} safe. --}}
                        <div class="rich-text text-base text-ink">{!! $company->about !!}</div>
                    </section>
                @endif

                @php($links = array_filter(['website' => $company->website, 'linkedin' => $company->linkedin], fn ($url) => is_string($url) && preg_match('#^https?://#i', $url)))
                @if($links)
                    <ul class="flex flex-wrap gap-2" role="list">
                        @isset($links['website'])
                            <li><x-ui.button :href="$links['website']" variant="outline" size="sm" target="_blank" rel="nofollow noopener noreferrer">{{ __('Website') }}<span class="sr-only"> {{ __('(opens in a new tab)') }}</span></x-ui.button></li>
                        @endisset
                        @isset($links['linkedin'])
                            <li><x-ui.button :href="$links['linkedin']" variant="outline" size="sm" target="_blank" rel="nofollow noopener noreferrer">{{ __('LinkedIn') }}<span class="sr-only"> {{ __('(opens in a new tab)') }}</span></x-ui.button></li>
                        @endisset
                    </ul>
                @endif
            </div>
        </x-ui.card>

        <section aria-labelledby="company-jobs" class="space-y-4">
            <h2 id="company-jobs" class="text-xl font-bold text-ink">{{ __('Open jobs at :company', ['company' => $company->name]) }}</h2>

            @if($jobs->isEmpty())
                <x-ui.empty-state
                    :title="__(':company has no open jobs right now', ['company' => $company->name])"
                    :description="__('Browse open jobs from other companies.')"
                    icon="briefcase"
                    :actionUrl="route('jobs.index')"
                    :actionLabel="__('See all jobs')"
                />
            @else
                <ul class="grid gap-4 md:grid-cols-2" role="list">
                    @foreach($jobs as $job)
                        <li><x-ui.job-card :job="$job" /></li>
                    @endforeach
                </ul>
                <x-ui.pagination :paginator="$jobs" />
            @endif
        </section>
    </div>
</x-public-layout>
