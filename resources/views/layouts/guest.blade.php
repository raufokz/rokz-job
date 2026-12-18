<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-wash">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? config('app.name', 'ROKZ') }} — Hire & Build Resumes</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased text-ink bg-wash h-full flex flex-col justify-between">

    <!-- Header / Brand -->
    <header class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto w-full flex items-center justify-between">
        <a href="/" class="flex items-center gap-2 font-bold text-2xl tracking-tight text-ink">
            <div class="w-9 h-9 rounded-controls bg-primary text-white flex items-center justify-center font-black text-xl shadow-sm">
                R
            </div>
            <span>ROKZ</span>
        </a>

        <div class="flex items-center gap-4 text-sm font-medium">
            @if(request()->routeIs('login'))
                <span class="text-slate">Don't have an account?</span>
                <a href="{{ route('register.candidate') }}" class="text-primary hover:text-primary-dark font-semibold">Sign up free</a>
            @else
                <span class="text-slate">Already registered?</span>
                <a href="{{ route('login') }}" class="text-primary hover:text-primary-dark font-semibold">Sign in</a>
            @endif
        </div>
    </header>

    <!-- Main Auth Card Container -->
    <main class="flex-1 flex items-center justify-center p-4 sm:p-6 lg:p-8">
        <div class="w-full max-w-md">
            {{ $slot }}
        </div>
    </main>

    <!-- Footer -->
    <footer class="py-6 text-center text-xs text-mute">
        <p>&copy; {{ date('Y') }} ROKZ Job Platform. All rights reserved.</p>
    </footer>

    @livewireScripts
</body>
</html>
