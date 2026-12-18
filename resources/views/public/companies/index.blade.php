<x-public-layout :seo="$seo">
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">{{ __('Companies') }}</h1>
            <p class="text-base text-slate mt-1">{{ __('Every company here was checked by a moderator before it could post.') }}</p>
        </div>

        @if($companies->isEmpty())
            <x-ui.empty-state
                :title="__('No companies yet')"
                :description="__('Approved employers will be listed here. Hiring? Add your company.')"
                icon="briefcase"
                :actionUrl="route('register.employer')"
                :actionLabel="__('Create an employer account')"
            />
        @else
            <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="list">
                @foreach($companies as $company)
                    <li>
                        <article class="relative h-full bg-canvas border border-line rounded-cards p-4 shadow-sm flex items-start gap-3">
                            <div aria-hidden="true" class="w-12 h-12 rounded-controls bg-wash border border-line flex items-center justify-center font-semibold text-slate overflow-hidden shrink-0">
                                @if($company->logoUrl())
                                    <img src="{{ $company->logoUrl() }}" alt="" width="48" height="48" loading="lazy" class="w-full h-full object-cover">
                                @else
                                    {{ mb_strtoupper(mb_substr($company->name, 0, 1)) }}
                                @endif
                            </div>
                            <div class="min-w-0 space-y-1">
                                <h2 class="text-lg font-semibold text-ink leading-tight break-words">
                                    <a href="{{ route('companies.show', $company->slug) }}" class="after:absolute after:inset-0 after:rounded-cards hover:underline underline-offset-4">{{ $company->name }}</a>
                                </h2>
                                <p class="text-sm text-slate">{{ collect([$company->industry?->name, $company->city?->name])->filter()->implode(' · ') }}</p>
                                <div class="flex flex-wrap gap-2 pt-1">
                                    @if($company->hiring)
                                        <x-ui.badge variant="primary" size="sm">{{ __('Hiring now') }}</x-ui.badge>
                                    @endif
                                    @if($company->is_verified)
                                        <x-ui.badge size="sm">{{ __('Verified') }}</x-ui.badge>
                                    @endif
                                </div>
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <x-ui.pagination :paginator="$companies" />
        @endif
    </div>
</x-public-layout>
