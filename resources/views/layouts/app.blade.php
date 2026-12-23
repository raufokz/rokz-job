<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">

    <title>{{ $title ?? __('Dashboard') }} — ROKZ</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full flex flex-col">
    <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:top-2 focus:left-2 focus:z-50 focus:bg-canvas focus:px-4 focus:py-2 focus:rounded-controls">
        {{ __('Skip to content') }}
    </a>

    @php
        $user = auth()->user();
        $links = match (true) {
            $user?->isCandidate() => [
                ['route' => 'candidate.dashboard', 'match' => 'candidate.dashboard', 'label' => __('Overview')],
                ['route' => 'candidate.profile', 'match' => 'candidate.profile*', 'label' => __('Profile')],
                ['route' => 'candidate.resumes', 'match' => 'candidate.resumes*', 'label' => __('My CVs')],
                ['route' => 'candidate.applications', 'match' => 'candidate.applications*', 'label' => __('Applications')],
                ['route' => 'candidate.saved-jobs', 'match' => 'candidate.saved-jobs*', 'label' => __('Saved jobs')],
                ['route' => 'candidate.alerts', 'match' => 'candidate.alerts*', 'label' => __('Job alerts')],
            ],
            $user?->isEmployer() => [
                ['route' => 'employer.dashboard', 'match' => 'employer.dashboard', 'label' => __('Overview')],
                ['route' => 'employer.jobs', 'match' => 'employer.jobs*', 'label' => __('Jobs')],
                ['route' => 'employer.applicants', 'match' => 'employer.applicants*', 'label' => __('Applicants')],
                ['route' => 'employer.company', 'match' => 'employer.company*', 'label' => __('Company')],
            ],
            default => [],
        };
        $portal = match (true) {
            $user?->isCandidate() => __('Candidate'),
            $user?->isEmployer() => __('Employer'),
            default => null,
        };
    @endphp

    <header class="bg-canvas border-b border-line sticky top-0 z-40">
        <div class="max-w-6xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3 min-w-0">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-2 min-h-11 text-xl font-bold rounded-controls">
                    <span aria-hidden="true" class="w-8 h-8 rounded-controls bg-primary text-canvas flex items-center justify-center">R</span>
                    <span>ROKZ</span>
                </a>
                @if($portal)
                    <x-ui.badge variant="primary" size="sm">{{ $portal }}</x-ui.badge>
                @endif
            </div>

            @auth
                <div x-data="{ open: false }" class="relative" x-on:keydown.escape="open = false">
                    <button
                        type="button"
                        x-on:click="open = !open"
                        x-bind:aria-expanded="open"
                        aria-haspopup="true"
                        aria-controls="account-menu"
                        class="inline-flex items-center gap-2 min-h-11 px-2 rounded-controls hover:bg-wash"
                    >
                        <span aria-hidden="true" class="w-9 h-9 rounded-pills bg-wash border border-line flex items-center justify-center font-semibold text-slate">
                            {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
                        </span>
                        <span class="hidden sm:block text-base font-medium text-ink max-w-48 truncate">{{ $user->name }}</span>
                        <span class="sr-only sm:hidden">{{ __('Account menu') }}</span>
                    </button>

                    <div
                        id="account-menu"
                        x-cloak
                        x-show="open"
                        x-on:click.outside="open = false"
                        x-transition.opacity.duration.200ms
                        class="absolute right-0 mt-2 w-64 bg-canvas border border-line rounded-cards shadow-md py-2 z-50"
                    >
                        <div class="px-4 py-2 border-b border-line">
                            <p class="font-semibold text-ink truncate">{{ $user->name }}</p>
                            <p class="text-sm text-slate truncate">{{ $user->email }}</p>
                        </div>
                        @if($portal)
                            <a href="{{ route($user->isCandidate() ? 'candidate.settings' : 'employer.settings') }}" @if(request()->routeIs('*.settings')) aria-current="page" @endif class="flex items-center min-h-11 px-4 py-2 text-base font-medium text-ink hover:bg-wash">
                                {{ __('Settings') }}
                            </a>
                        @endif
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left min-h-11 px-4 py-2 text-base font-medium text-danger hover:bg-wash">
                                {{ __('Sign out') }}
                            </button>
                        </form>
                    </div>
                </div>
            @endauth
        </div>

        @if($links)
            <nav aria-label="{{ __('Portal') }}" class="border-t border-line">
                <div class="max-w-6xl mx-auto px-4 flex gap-1 overflow-x-auto py-2">
                    @foreach($links as $link)
                        @php($active = request()->routeIs($link['match']))
                        <a
                            href="{{ route($link['route']) }}"
                            @if($active) aria-current="page" @endif
                            class="shrink-0 inline-flex items-center min-h-11 px-3 rounded-controls text-base font-medium {{ $active ? 'bg-primary-wash text-primary-dark' : 'text-slate hover:text-ink hover:bg-wash' }}"
                        >{{ $link['label'] }}</a>
                    @endforeach
                </div>
            </nav>
        @endif
    </header>

    <main id="main" class="flex-1 max-w-6xl w-full mx-auto px-4 py-8">
        {{ $slot }}
    </main>

    <footer class="bg-canvas border-t border-line">
        <div class="max-w-6xl mx-auto px-4 py-6 text-sm text-slate">&copy; {{ date('Y') }} ROKZ</div>
    </footer>

    @livewireScripts
</body>
</html>
