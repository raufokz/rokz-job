<div>
    <!-- Page Header -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink">Candidate Dashboard</h1>
            <p class="text-xs text-slate mt-1">Welcome back, {{ $user->name }}! Manage your resumes, applications, and job alerts.</p>
        </div>
        <div>
            <a href="{{ route('cv.builder') }}">
                <x-ui.button variant="primary" size="md">
                    + Build New ATS Resume
                </x-ui.button>
            </a>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
        <x-ui.stat label="Resumes Created" :value="$resumesCount" trend="0 new" trendDirection="neutral" />
        <x-ui.stat label="Applications Sent" :value="$applicationsCount" trend="0 this week" trendDirection="neutral" />
        <x-ui.stat label="Saved Jobs" value="0" trend="0 total" trendDirection="neutral" />
    </div>

    <!-- Main Content Sections -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left 2 Cols: Recent Applications -->
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card title="Recent Applications">
                @if($applicationsCount > 0)
                    <p class="text-xs text-slate">Your submitted job applications will appear here.</p>
                @else
                    <x-ui.empty-state
                        title="No job applications yet"
                        description="Browse active jobs across Pakistan and apply directly using your ROKZ ATS resume."
                        icon="briefcase"
                        actionUrl="{{ route('jobs.index') }}"
                        actionLabel="Search Open Jobs"
                    />
                @endif
            </x-ui.card>
        </div>

        <!-- Right 1 Col: Quick Tools & Profile Card -->
        <div class="space-y-6">
            <x-ui.card title="Free ATS CV Builder">
                <p class="text-xs text-slate mb-4">
                    Create a high-scoring, ATS-formatted resume template designed specifically to pass recruiter screeners.
                </p>
                <a href="{{ route('cv.builder') }}">
                    <x-ui.button variant="primary" size="md" class="w-full">
                        Open CV Builder
                    </x-ui.button>
                </a>
            </x-ui.card>
        </div>
    </div>
</div>
