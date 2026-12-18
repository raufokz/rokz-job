<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('ROKZ — Free ATS CV builder and jobs') }}</title>
    <meta name="description" content="{{ __('Build an ATS-ready CV for free, find jobs, apply in two taps and track every application.') }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col bg-wash text-ink font-sans antialiased">
    <header class="bg-canvas border-b border-line">
        <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 min-h-11 text-xl font-bold rounded-controls">
                <span aria-hidden="true" class="w-8 h-8 rounded-controls bg-primary text-canvas flex items-center justify-center">R</span>
                <span>ROKZ</span>
            </a>

            <nav aria-label="{{ __('Account') }}" class="flex items-center gap-2">
                @auth
                    <x-ui.button :href="\App\Services\AuthRedirectService::redirectUrl(auth()->user())" size="sm">{{ __('Dashboard') }}</x-ui.button>
                @else
                    <x-ui.button :href="route('login')" variant="ghost" size="sm">{{ __('Log in') }}</x-ui.button>
                    <x-ui.button :href="route('register.candidate')" size="sm">{{ __('Sign up') }}</x-ui.button>
                @endauth
            </nav>
        </div>
    </header>

    <main class="flex-1">
        <section class="max-w-5xl mx-auto px-4 py-12 md:py-16">
            <h1 class="text-3xl md:text-5xl font-bold leading-tight max-w-2xl">
                {{ __('Build an ATS-ready CV. Apply in two taps. Track every application.') }}
            </h1>
            <p class="mt-4 text-lg text-slate max-w-xl">
                {{ __('ROKZ is free for candidates. Employers post jobs, get approved and manage applicants in one place.') }}
            </p>

            <div class="mt-8 flex flex-col sm:flex-row gap-3">
                <x-ui.button :href="route('register.candidate')" size="lg">{{ __('Create your free CV') }}</x-ui.button>
                <x-ui.button :href="route('register.employer')" variant="outline" size="lg">{{ __('I am hiring') }}</x-ui.button>
            </div>
        </section>
    </main>

    <footer class="bg-canvas border-t border-line">
        <div class="max-w-5xl mx-auto px-4 py-6 text-sm text-slate">
            &copy; {{ date('Y') }} ROKZ
        </div>
    </footer>
</body>
</html>
