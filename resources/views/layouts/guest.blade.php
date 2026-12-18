<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? __('Account') }} — ROKZ</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full flex flex-col">
    <header class="bg-canvas border-b border-line">
        <div class="max-w-5xl mx-auto px-4 h-16 flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 min-h-11 text-xl font-bold rounded-controls">
                <span aria-hidden="true" class="w-8 h-8 rounded-controls bg-primary text-canvas flex items-center justify-center">R</span>
                <span>ROKZ</span>
            </a>

            @if(request()->routeIs('login'))
                <x-ui.button :href="route('register.candidate')" variant="ghost" size="sm">{{ __('Sign up free') }}</x-ui.button>
            @else
                <x-ui.button :href="route('login')" variant="ghost" size="sm">{{ __('Log in') }}</x-ui.button>
            @endif
        </div>
    </header>

    <!-- Main Auth Card Container -->
    <main id="main" class="flex-1 flex items-start sm:items-center justify-center px-4 py-8">
        <div class="w-full max-w-md">
            {{ $slot }}
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-6 text-center text-sm text-slate">
        <p>&copy; {{ date('Y') }} ROKZ</p>
    </footer>

    @livewireScripts
</body>
</html>
