{{-- Public, indexable pages. Expects $seo (App\Support\Seo). --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $seo->fullTitle() }}</title>
    @if($seo->description !== '')
        <meta name="description" content="{{ $seo->description }}">
    @endif
    <meta name="robots" content="{{ $seo->index ? 'index, follow' : 'noindex, follow' }}">
    @if($seo->canonical)
        <link rel="canonical" href="{{ $seo->canonical }}">
    @endif

    <meta property="og:site_name" content="ROKZ">
    <meta property="og:type" content="{{ $seo->type }}">
    <meta property="og:title" content="{{ $seo->fullTitle() }}">
    @if($seo->description !== '')
        <meta property="og:description" content="{{ $seo->description }}">
    @endif
    @if($seo->canonical)
        <meta property="og:url" content="{{ $seo->canonical }}">
    @endif
    @if($seo->image)
        <meta property="og:image" content="{{ $seo->image }}">
    @endif
    <meta name="twitter:card" content="summary">

    @foreach($seo->jsonLd() as $json)
        <script type="application/ld+json">{!! $json !!}</script>
    @endforeach

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full flex flex-col bg-wash {{ $bodyClass ?? '' }}">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:bg-canvas focus:px-4 focus:py-2 focus:rounded-controls">
        {{ __('Skip to content') }}
    </a>

    @php
        $user = auth()->user();
        $nav = array_values(array_filter([
            ['route' => 'jobs.index', 'match' => 'jobs.*', 'label' => __('Jobs')],
            ['route' => 'companies.index', 'match' => 'companies.*', 'label' => __('Companies')],
            ['route' => 'cv.builder', 'match' => 'cv.*', 'label' => __('CV maker')],
        ], fn (array $link) => Route::has($link['route'])));
    @endphp

    <header class="bg-canvas border-b border-line">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-2">
            <div class="flex items-center gap-4 min-w-0">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 min-h-11 text-xl font-bold rounded-controls shrink-0">
                    <span aria-hidden="true" class="w-8 h-8 rounded-controls bg-primary text-canvas flex items-center justify-center">R</span>
                    <span>ROKZ</span>
                </a>
                <nav aria-label="{{ __('Main') }}" class="hidden sm:flex items-center gap-1">
                    @foreach($nav as $link)
                        @php($active = request()->routeIs($link['match']))
                        <a href="{{ route($link['route']) }}" @if($active) aria-current="page" @endif
                           class="inline-flex items-center min-h-11 px-3 rounded-controls text-base font-medium {{ $active ? 'text-primary-dark bg-primary-wash' : 'text-slate hover:text-ink hover:bg-wash' }}">{{ $link['label'] }}</a>
                    @endforeach
                </nav>
            </div>

            <div class="flex items-center gap-2 shrink-0">
                @auth
                    <x-ui.button :href="\App\Services\AuthRedirectService::redirectUrl($user)" variant="outline" size="sm">{{ __('My account') }}</x-ui.button>
                @else
                    <x-ui.button :href="route('login')" variant="ghost" size="sm">{{ __('Log in') }}</x-ui.button>
                    <x-ui.button :href="route('register.candidate')" size="sm">{{ __('Sign up free') }}</x-ui.button>
                @endauth
            </div>
        </div>

        {{-- Mobile: the same links in a row under the bar, never hidden behind a menu. --}}
        <nav aria-label="{{ __('Main') }}" class="sm:hidden border-t border-line">
            <div class="max-w-6xl mx-auto px-4 flex gap-1 py-1">
                @foreach($nav as $link)
                    @php($active = request()->routeIs($link['match']))
                    <a href="{{ route($link['route']) }}" @if($active) aria-current="page" @endif
                       class="inline-flex items-center min-h-11 px-3 rounded-controls text-base font-medium {{ $active ? 'text-primary-dark bg-primary-wash' : 'text-slate hover:text-ink hover:bg-wash' }}">{{ $link['label'] }}</a>
                @endforeach
            </div>
        </nav>
    </header>

    <main id="main" class="flex-1 w-full">
        {{ $slot }}
    </main>

    <footer class="bg-canvas border-t border-line">
        <div class="max-w-6xl mx-auto px-4 py-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4 text-base">
            <div>
                <p class="font-bold text-ink">ROKZ</p>
                <p class="text-slate mt-2">{{ __('Free for candidates. Find a job, apply, and track every application.') }}</p>
            </div>
            <nav aria-label="{{ __('Find work') }}">
                <p class="font-semibold text-ink">{{ __('Find work') }}</p>
                <ul class="mt-2 space-y-1">
                    <li><a href="{{ route('jobs.index') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('All jobs') }}</a></li>
                    <li><a href="{{ route('categories.index') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('Categories') }}</a></li>
                    <li><a href="{{ route('salary-guide') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('Salary guide') }}</a></li>
                    <li><a href="{{ route('articles.index') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('Career advice') }}</a></li>
                    @if(Route::has('companies.index'))
                        <li><a href="{{ route('companies.index') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('Companies') }}</a></li>
                    @endif
                </ul>
            </nav>
            <nav aria-label="{{ __('Your CV') }}">
                <p class="font-semibold text-ink">{{ __('Your CV') }}</p>
                <ul class="mt-2 space-y-1">
                    <li><a href="{{ route('cv.builder') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('Free CV maker') }}</a></li>
                    <li><a href="{{ route('cv.templates') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('CV templates') }}</a></li>
                    <li><a href="{{ route('cv.checker') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('ATS resume checker') }}</a></li>
                </ul>
            </nav>
            <nav aria-label="{{ __('For employers') }}">
                <p class="font-semibold text-ink">{{ __('For employers') }}</p>
                <ul class="mt-2 space-y-1">
                    <li><a href="{{ route('government-jobs') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('Government jobs') }}</a></li>
                    <li><a href="{{ route('for-employers') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('Hire on ROKZ') }}</a></li>
                    <li><a href="{{ route('register.employer') }}" class="inline-flex items-center min-h-11 text-slate hover:text-ink underline-offset-4 hover:underline">{{ __('Post a job') }}</a></li>
                </ul>
            </nav>
        </div>
        <div class="max-w-6xl mx-auto px-4 pb-6 text-sm text-slate">&copy; {{ date('Y') }} ROKZ</div>
    </footer>

    @livewireScripts
</body>
</html>
