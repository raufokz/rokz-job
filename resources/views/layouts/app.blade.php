<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-wash">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dashboard' }} — ROKZ</title>

    <!-- Google Fonts: Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="font-sans antialiased text-ink bg-wash min-h-full flex flex-col">

    <!-- Top Navigation Bar -->
    <nav class="bg-canvas border-b border-line sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Brand & Portal Indicator -->
                <div class="flex items-center gap-6">
                    <a href="/" class="flex items-center gap-2 font-bold text-xl tracking-tight text-ink">
                        <div class="w-8 h-8 rounded-controls bg-primary text-white flex items-center justify-center font-black text-lg shadow-sm">
                            R
                        </div>
                        <span>ROKZ</span>
                    </a>

                    @auth
                        @if(auth()->user()->isCandidate())
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-pills text-xs font-semibold bg-primary-wash text-primary">
                                Candidate Portal
                            </span>
                        @elseif(auth()->user()->isEmployer())
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-pills text-xs font-semibold bg-teal-50 text-accent border border-teal-200">
                                Employer Portal
                            </span>
                        @elseif(auth()->user()->isAdmin())
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-pills text-xs font-semibold bg-amber-50 text-warn border border-amber-200">
                                Admin Portal
                            </span>
                        @endif
                    @endauth
                </div>

                <!-- Right Nav: User Profile & Actions -->
                <div class="flex items-center gap-4">
                    @auth
                        <div x-data="{ open: false }" class="relative">
                            <button x-on:click="open = !open" class="flex items-center gap-3 focus:outline-none">
                                <div class="w-9 h-9 rounded-full bg-wash border border-line flex items-center justify-center font-bold text-slate overflow-hidden">
                                    @if(auth()->user()->avatar)
                                        <img src="{{ Storage::url(auth()->user()->avatar) }}" alt="{{ auth()->user()->name }}" class="w-full h-full object-cover">
                                    @else
                                        {{ substr(auth()->user()->name, 0, 2) }}
                                    @endif
                                </div>
                                <div class="hidden sm:block text-left">
                                    <div class="text-xs font-bold text-ink leading-none">{{ auth()->user()->name }}</div>
                                    <div class="text-[11px] text-slate mt-0.5">{{ auth()->user()->email }}</div>
                                </div>
                                <svg class="w-4 h-4 text-slate" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                            </button>

                            <!-- Dropdown Menu -->
                            <div
                                x-show="open"
                                x-on:click.away="open = false"
                                x-transition
                                class="absolute right-0 mt-2 w-56 bg-canvas border border-line rounded-cards shadow-md py-1.5 z-50"
                                style="display: none;"
                            >
                                <div class="px-4 py-2 border-b border-line sm:hidden">
                                    <p class="text-xs font-bold text-ink">{{ auth()->user()->name }}</p>
                                    <p class="text-[11px] text-slate">{{ auth()->user()->email }}</p>
                                </div>

                                @if(auth()->user()->isAdmin())
                                    <a href="/admin" class="block px-4 py-2 text-xs font-semibold text-ink hover:bg-wash">Admin Panel</a>
                                @endif

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit" class="w-full text-left px-4 py-2 text-xs font-semibold text-danger hover:bg-rose-50">
                                        Sign Out
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- Portal Navigation Bar -->
    @auth
        <div class="bg-canvas border-b border-line">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <nav class="flex gap-1 overflow-x-auto py-2">
                    @if(auth()->user()->isCandidate())
                        <a href="{{ route('candidate.dashboard') }}" class="px-3 py-2 text-xs font-semibold rounded-controls {{ request()->routeIs('candidate.dashboard') ? 'bg-primary-wash text-primary' : 'text-slate hover:text-ink hover:bg-wash' }}">
                            Overview
                        </a>
                        <a href="{{ route('candidate.resumes') }}" class="px-3 py-2 text-xs font-semibold rounded-controls {{ request()->routeIs('candidate.resumes*') ? 'bg-primary-wash text-primary' : 'text-slate hover:text-ink hover:bg-wash' }}">
                            My Resumes
                        </a>
                        <a href="{{ route('candidate.applications') }}" class="px-3 py-2 text-xs font-semibold rounded-controls {{ request()->routeIs('candidate.applications*') ? 'bg-primary-wash text-primary' : 'text-slate hover:text-ink hover:bg-wash' }}">
                            Applications
                        </a>
                        <a href="{{ route('candidate.saved-jobs') }}" class="px-3 py-2 text-xs font-semibold rounded-controls {{ request()->routeIs('candidate.saved-jobs*') ? 'bg-primary-wash text-primary' : 'text-slate hover:text-ink hover:bg-wash' }}">
                            Saved Jobs
                        </a>
                        <a href="{{ route('candidate.alerts') }}" class="px-3 py-2 text-xs font-semibold rounded-controls {{ request()->routeIs('candidate.alerts*') ? 'bg-primary-wash text-primary' : 'text-slate hover:text-ink hover:bg-wash' }}">
                            Job Alerts
                        </a>
                    @elseif(auth()->user()->isEmployer())
                        <a href="{{ route('employer.dashboard') }}" class="px-3 py-2 text-xs font-semibold rounded-controls {{ request()->routeIs('employer.dashboard') ? 'bg-teal-50 text-accent font-bold' : 'text-slate hover:text-ink hover:bg-wash' }}">
                            Overview
                        </a>
                        <a href="{{ route('employer.jobs') }}" class="px-3 py-2 text-xs font-semibold rounded-controls {{ request()->routeIs('employer.jobs*') ? 'bg-teal-50 text-accent font-bold' : 'text-slate hover:text-ink hover:bg-wash' }}">
                            Job Postings
                        </a>
                        <a href="{{ route('employer.applicants') }}" class="px-3 py-2 text-xs font-semibold rounded-controls {{ request()->routeIs('employer.applicants*') ? 'bg-teal-50 text-accent font-bold' : 'text-slate hover:text-ink hover:bg-wash' }}">
                            Applicants Pipeline
                        </a>
                        <a href="{{ route('employer.company') }}" class="px-3 py-2 text-xs font-semibold rounded-controls {{ request()->routeIs('employer.company*') ? 'bg-teal-50 text-accent font-bold' : 'text-slate hover:text-ink hover:bg-wash' }}">
                            Company Profile
                        </a>
                    @endif
                </nav>
            </div>
        </div>
    @endauth

    <!-- Main Content Area -->
    <main class="flex-1 max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8">
        {{ $slot }}
    </main>

    <!-- App Footer -->
    <footer class="bg-canvas border-t border-line py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate">
            <div>&copy; {{ date('Y') }} ROKZ Job Platform. Built for Pakistan's top talent.</div>
            <div class="flex items-center gap-4">
                <a href="#" class="hover:text-ink">Terms</a>
                <a href="#" class="hover:text-ink">Privacy</a>
                <a href="#" class="hover:text-ink">Support</a>
            </div>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
