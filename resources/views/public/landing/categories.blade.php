<x-public-layout :seo="$seo">
    <div class="max-w-6xl mx-auto px-4 py-8 space-y-6">
        <h1 class="text-2xl sm:text-3xl font-bold text-ink">{{ __('Job categories') }}</h1>

        <ul class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="list">
            @foreach($categories as $category)
                <li>
                    <x-ui.card class="h-full">
                        <h2 class="text-lg font-semibold text-ink">
                            <a href="{{ route('jobs.index', ['category' => $category->slug]) }}" class="inline-flex items-center min-h-11 hover:underline underline-offset-4">{{ $category->name }}</a>
                        </h2>
                        @if($pages->has($category->id))
                            <ul class="mt-2 space-y-1" role="list">
                                @foreach($pages[$category->id] as $page)
                                    <li><a href="{{ route('landing.category-city', ['category' => $category->slug, 'city' => $page['city']->slug]) }}" class="inline-flex items-center min-h-11 text-base text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('in :city', ['city' => $page['city']->name]) }}</a></li>
                                @endforeach
                            </ul>
                        @endif
                    </x-ui.card>
                </li>
            @endforeach
        </ul>
    </div>
</x-public-layout>
