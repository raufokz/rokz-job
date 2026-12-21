<x-public-layout :seo="$seo">
    @php($tz = auth()->user()?->timezone ?? config('app.timezone'))
    <div class="max-w-3xl mx-auto px-4 py-8 space-y-8">
        @if($preview)
            <x-ui.alert type="warning" :title="__('Preview')">
                {{ __('This article is not published. Only ROKZ staff can see this page, and search engines are told not to index it.') }}
            </x-ui.alert>
        @endif

        <nav aria-label="{{ __('Breadcrumb') }}">
            <ol class="flex flex-wrap items-center gap-1 text-sm text-slate">
                <li><a href="{{ route('articles.index') }}" class="inline-flex items-center min-h-11 underline-offset-4 hover:underline hover:text-ink">{{ __('Career advice') }}</a></li>
                <li aria-hidden="true">/</li>
                <li><a href="{{ $topicUrl }}" class="inline-flex items-center min-h-11 underline-offset-4 hover:underline hover:text-ink">{{ $article->category->name }}</a></li>
            </ol>
        </nav>

        <article class="space-y-6">
            <header class="space-y-3">
                <h1 class="text-3xl sm:text-4xl font-bold text-ink leading-tight">{{ $article->title }}</h1>
                <p class="text-lg text-slate">{{ $article->excerpt }}</p>
                <p class="text-sm text-slate">
                    @if($article->published_at)
                        <time datetime="{{ $article->published_at->toAtomString() }}">{{ $article->published_at->timezone($tz)->translatedFormat('j F Y') }}</time>
                        <span aria-hidden="true">·</span>
                    @endif
                    {{ trans_choice(':count min read|:count min read', $minutes, ['count' => $minutes]) }}
                    @if($article->published_at && $article->updated_at && $article->updated_at->gt($article->published_at->copy()->addDay()))
                        <span aria-hidden="true">·</span>
                        {{ __('Updated :date', ['date' => $article->updated_at->timezone($tz)->translatedFormat('j F Y')]) }}
                    @endif
                </p>
            </header>

            {{-- Purified by SaveArticle (config/purifier.php "article") before it was stored. --}}
            <div class="rich-text article-body text-base text-ink leading-relaxed">{!! $article->body !!}</div>
        </article>

        <x-ui.card>
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-xl font-bold text-ink">{{ __('Put it into practice') }}</h2>
                    <p class="text-base text-slate mt-1">{{ __('Find open jobs from approved employers, and see what roles advertise as pay.') }}</p>
                </div>
                <div class="flex flex-col sm:flex-row gap-2 shrink-0">
                    <x-ui.button :href="route('jobs.index')">{{ __('Browse jobs') }}</x-ui.button>
                    <x-ui.button :href="route('salary-guide')" variant="outline">{{ __('Salary guide') }}</x-ui.button>
                </div>
            </div>
        </x-ui.card>

        @if($related->isNotEmpty())
            <section aria-labelledby="related-articles" class="space-y-3">
                <h2 id="related-articles" class="text-lg font-semibold text-ink">{{ __('More on :topic', ['topic' => $article->category->name]) }}</h2>
                <ul class="space-y-2" role="list">
                    @foreach($related as $item)
                        <li><a href="{{ route('articles.show', $item->slug) }}" class="inline-flex items-center min-h-11 text-base font-semibold text-primary-dark underline-offset-4 hover:underline">{{ $item->title }}</a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-public-layout>
