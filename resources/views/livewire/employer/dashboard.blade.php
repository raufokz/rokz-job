<div>
    <!-- Page Header -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink">Employer Dashboard</h1>
            <p class="text-xs text-slate mt-1">Managing recruitment for <span class="font-bold text-ink">{{ $company->name ?? 'Your Company' }}</span></p>
        </div>
        <div>
            <a href="{{ route('employer.jobs.create') }}">
                <x-ui.button variant="primary" size="md">
                    + Post a New Job
                </x-ui.button>
            </a>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-6 mb-8">
        <x-ui.stat label="Active Jobs" :value="$activeJobsCount" trend="0 active" trendDirection="neutral" />
        <x-ui.stat label="Total Applicants" :value="$totalApplicantsCount" trend="0 new" trendDirection="neutral" />
        <x-ui.stat label="Job Credits" value="5 Free" trend="Available" trendDirection="up" />
    </div>

    <!-- Main Content Sections -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <!-- Left 2 Cols: Active Job Postings -->
        <div class="lg:col-span-2 space-y-6">
            <x-ui.card title="Your Job Postings">
                @if($activeJobsCount > 0)
                    <p class="text-xs text-slate">Your published jobs will appear here.</p>
                @else
                    <x-ui.empty-state
                        title="No active job postings"
                        description="Reach qualified candidates across Pakistan. Post your first job listing today."
                        icon="briefcase"
                        actionUrl="{{ route('employer.jobs.create') }}"
                        actionLabel="Post Your First Job"
                    />
                @endif
            </x-ui.card>
        </div>

        <!-- Right 1 Col: Company Status -->
        <div class="space-y-6">
            <x-ui.card title="Company Verification">
                <div class="flex items-center gap-3 mb-4">
                    <x-ui.badge variant="{{ $company?->is_verified ? 'success' : 'warn' }}">
                        {{ $company?->is_verified ? 'Verified Company' : 'Unverified (Tier 0)' }}
                    </x-ui.badge>
                </div>
                <p class="text-xs text-slate mb-4">
                    Verify your company domain or documents to get auto-approved job listings and higher applicant trust.
                </p>
                <a href="{{ route('employer.company') }}">
                    <x-ui.button variant="outline" size="sm" class="w-full">
                        Manage Company Details
                    </x-ui.button>
                </a>
            </x-ui.card>
        </div>
    </div>
</div>
