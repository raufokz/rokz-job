<x-public-layout :seo="$seo">
    @php($tz = auth()->user()?->timezone ?? config('app.timezone'))
    <div class="max-w-4xl mx-auto px-4 py-8 space-y-6">
        @if($topic)
            <nav aria-label="{{ __('Breadcrumb') }}">
                <ol class="flex flex-wrap items-center gap-1 text-sm text-slate">
                    <li><a href="{{ route('articles.index') }}" class="inline-flex items-center min-h-11 underline-offset-4 hover:underline hover:text-ink">{{ __('Career advice') }}</a></li>
                    <li aria-hidden="true">/</li>
                    <li aria-current="page" class="text-ink">{{ $topic->name }}</li>
                </ol>
            </nav>
        @endif

        <div>
            <h1 class="text-2xl sm:text-3xl font-bold text-ink">{{ $heading }}</h1>
            <p class="text-base text-slate mt-1">{{ $intro }}</p>
        </div>

        @if($topics->isNotEmpty())
            <nav aria-label="{{ __('Topics') }}">
                <ul class="flex flex-wrap gap-2" role="list">
                    <li>
                        <a href="{{ route('articles.index') }}" @if(! $topic) aria-current="page" @endif
                           class="inline-flex items-center min-h-11 px-4 rounded-pills border text-base {{ $topic ? 'bg-canvas border-line text-ink hover:border-primary hover:text-primary-dark' : 'bg-primary-wash border-primary text-primary-dark' }}">{{ __('All topics') }}</a>
                    </li>
                    @foreach($topics as $t)
                        @php($current = $topic?->id === $t->id)
                        <li>
                            <a href="{{ route('articles.topic', $t->slug) }}" @if($current) aria-current="page" @endif
                               class="inline-flex items-center min-h-11 px-4 rounded-pills border text-base {{ $current ? 'bg-primary-wash border-primary text-primary-dark' : 'bg-canvas border-line text-ink hover:border-primary hover:text-primary-dark' }}">{{ $t->name }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if($articles->isEmpty())
            <x-ui.empty-state
                :title="__('No articles yet')"
                :description="__('Career advice is on its way. Meanwhile, see who is hiring.')"
                icon="document"
                :actionUrl="route('jobs.index')"
                :actionLabel="__('Browse open jobs')"
            />
        @else
            <ul class="space-y-4" role="list">
                @foreach($articles as $article)
                    <li>
                        <x-ui.card>
                            <p class="text-sm text-slate">
                                <a href="{{ route('articles.topic', $article->category->slug) }}" class="inline-flex items-center min-h-11 font-semibold text-primary-dark underline-offset-4 hover:underline">{{ $article->category->name }}</a>
                                <span aria-hidden="true">·</span>
                                <time datetime="{{ $article->published_at?->toAtomString() }}">{{ $article->published_at?->timezone($tz)->translatedFormat('j F Y') }}</time>
                            </p>
                            <h2 class="text-xl font-semibold text-ink leading-tight">
                                <a href="{{ route('articles.show', $article->slug) }}" class="hover:underline underline-offset-4">{{ $article->title }}</a>
                            </h2>
                            <p class="text-base text-slate mt-2">{{ $article->excerpt }}</p>
                        </x-ui.card>
                    </li>
                @endforeach
            </ul>
            <x-ui.pagination :paginator="$articles" />
        @endif
    </div>
</x-public-layout>
