{{-- The Apply bar is fixed to the bottom on phones, so the page leaves room for it. --}}
<x-public-layout :seo="$seo" :body-class="\App\Actions\Application\SubmitApplication::takesApplications($job) ? 'pb-20 lg:pb-0' : ''">
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="flex flex-wrap items-center gap-1 text-sm text-slate">
                <li><a href="{{ route('jobs.index') }}" class="inline-flex items-center min-h-11 underline-offset-4 hover:underline hover:text-ink">{{ __('Jobs') }}</a></li>
                @if($job->category)
                    <li aria-hidden="true">/</li>
                    <li><a href="{{ route('jobs.index', ['category' => $job->category->slug]) }}" class="inline-flex items-center min-h-11 underline-offset-4 hover:underline hover:text-ink">{{ $job->category->name }}</a></li>
                @endif
                <li aria-hidden="true">/</li>
                <li aria-current="page" class="text-ink truncate max-w-[16rem]">{{ $job->title }}</li>
            </ol>
        </nav>

        @if($state === 'ended')
            <x-ui.alert type="warning" :title="__('This job is no longer open')">
                {{ __('Applications have closed. Similar jobs that are still open are listed below.') }}
            </x-ui.alert>
        @elseif($state === 'paused')
            <x-ui.alert type="info" :title="__('This job is paused')">
                {{ __('The employer is not taking applications right now. It may open again.') }}
            </x-ui.alert>
        @endif

        <div class="grid gap-6 lg:grid-cols-[1fr_20rem] items-start">
            <x-ui.card>
                @include('jobs.partials.detail', ['job' => $job, 'headingLevel' => 1])
            </x-ui.card>

            <aside class="space-y-4" aria-label="{{ __('Applying') }}">
                <x-ui.card>
                    <div class="space-y-4">
                        @if($job->company->is_government)
                            <div class="space-y-2">
                                <x-ui.badge variant="primary" size="sm">{{ __('Government job') }}</x-ui.badge>
                                @if($job->source_reference)
                                    <p class="text-sm text-slate">{{ __('Source: :source', ['source' => $job->source_reference]) }}</p>
                                @endif
                                @if($job->source_url && preg_match('#^https?://#', $job->source_url))
                                    <a href="{{ $job->source_url }}" target="_blank" rel="nofollow noopener noreferrer"
                                        class="inline-flex items-center min-h-11 text-base text-primary-dark underline underline-offset-4">
                                        {{ __('View the official advertisement') }}<span class="sr-only"> {{ __('(opens in a new tab)') }}</span>
                                    </a>
                                @endif
                            </div>
                        @endif

                        @if($state === 'live' && $job->company->is_government)
                            {{-- Government jobs apply on the official site; without an apply link, the ad says how. --}}
                            @if(str_starts_with((string) $job->external_url, 'https://'))
                                <x-ui.button :href="$job->external_url" class="w-full" target="_blank" rel="nofollow noopener noreferrer">
                                    {{ __('Apply on the official site') }}<span class="sr-only"> {{ __('(opens in a new tab)') }}</span>
                                </x-ui.button>
                            @else
                                <p class="text-base text-ink font-semibold">{{ __('Apply as the official advertisement says') }}</p>
                            @endif
                            <p class="text-sm text-slate">{{ __('ROKZ copied this job from the official advertisement: check the details there. Pay any application fee only the way the advertisement says, never to an agent.') }}</p>
                        @elseif($state === 'live')
                            @switch($job->apply_method)
                                @case(\App\Enums\ApplyMethod::EXTERNAL_URL)
                                    {{-- Saved as https only (SaveJobDraft); checked again because it lands in an href. --}}
                                    @if(! str_starts_with((string) $job->external_url, 'https://'))
                                        @break
                                    @endif
                                    <x-ui.button :href="$job->external_url" class="w-full" target="_blank" rel="nofollow noopener noreferrer">
                                        {{ __('Apply on the company site') }}<span class="sr-only"> {{ __('(opens in a new tab)') }}</span>
                                    </x-ui.button>
                                    <p class="text-sm text-slate">{{ __('You will leave ROKZ to apply. Never pay a fee to apply for a job.') }}</p>
                                    @break
                                @case(\App\Enums\ApplyMethod::EMAIL)
                                    <x-ui.button :href="'mailto:'.$job->apply_email.'?subject='.rawurlencode($job->title)" class="w-full">{{ __('Apply by email') }}</x-ui.button>
                                    <p class="text-sm text-slate">{{ __('Send your CV to :email. Never pay a fee to apply for a job.', ['email' => $job->apply_email]) }}</p>
                                    @break
                                @default
                                    <livewire:public.apply-to-job :job="$job" />
                            @endswitch
                        @endif

                        <livewire:public.job-actions :job="$job" />

                        <dl class="space-y-2 text-sm">
                            @if($job->published_at)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-slate">{{ __('Posted') }}</dt>
                                    <dd class="text-ink"><time datetime="{{ $job->published_at->toIso8601String() }}">{{ (auth()->user()?->localTime($job->published_at) ?? $job->published_at)->toFormattedDateString() }}</time></dd>
                                </div>
                            @endif
                            @if($state === 'live' && $job->expires_at)
                                <div class="flex justify-between gap-4">
                                    <dt class="text-slate">{{ $job->company->is_government ? __('Last date') : __('Open until') }}</dt>
                                    <dd class="text-ink"><time datetime="{{ $job->expires_at->toIso8601String() }}">{{ (auth()->user()?->localTime($job->expires_at) ?? $job->expires_at)->toFormattedDateString() }}</time></dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                </x-ui.card>

                <x-ui.card>
                    <div class="space-y-2">
                        <h2 class="text-lg font-semibold text-ink">{{ __('About :company', ['company' => $job->company->name]) }}</h2>
                        @if($job->company->is_verified)
                            <x-ui.badge variant="primary" size="sm">{{ __('Verified company') }}</x-ui.badge>
                        @endif
                        @if($job->company->about)
                            <p class="text-sm text-slate">{{ \App\Support\Str::limitWords($job->company->about, 200) }}</p>
                        @endif
                        @if(Route::has('companies.show'))
                            <a href="{{ route('companies.show', $job->company->slug) }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark underline-offset-4 hover:underline">{{ __('See the company and its jobs') }}</a>
                        @endif
                    </div>
                </x-ui.card>
            </aside>
        </div>

        <section aria-labelledby="related-heading" class="space-y-4">
            <h2 id="related-heading" class="text-xl font-bold text-ink">{{ $state === 'live' ? __('Similar jobs') : __('Open jobs like this one') }}</h2>
            @if($related->isEmpty())
                <x-ui.empty-state
                    :title="__('No similar jobs right now')"
                    :description="__('Browse every open job instead.')"
                    icon="briefcase"
                    :actionUrl="route('jobs.index')"
                    :actionLabel="__('See all jobs')"
                />
            @else
                <ul class="grid gap-4 md:grid-cols-2" role="list">
                    @foreach($related as $other)
                        <li><x-ui.job-card :job="$other" /></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</x-public-layout>
