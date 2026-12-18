<div>
    <!-- Meta tag for noindex -->
    @section('meta')
        <meta name="robots" content="noindex, nofollow">
    @endsection

    <!-- Page Header -->
    <div class="mb-8 flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <x-ui.badge variant="warn" class="mb-2">Admin Portal</x-ui.badge>
            <h1 class="text-2xl font-bold text-ink">ROKZ System Administration</h1>
            <p class="text-xs text-slate mt-1">Platform management, queue jobs, taxonomies, and company verifications</p>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-4 gap-6 mb-8">
        <x-ui.stat label="Total Users" :value="$totalUsers" trend="Candidates & Employers" trendDirection="neutral" />
        <x-ui.stat label="Total Jobs" :value="$totalJobs" trend="All statuses" trendDirection="neutral" />
        <x-ui.stat label="Pending Job Approvals" :value="$pendingJobs" trend="Needs Review" trendDirection="up" />
        <x-ui.stat label="Pending Companies" :value="$pendingCompanies" trend="Verification Queue" trendDirection="neutral" />
    </div>

    <!-- Queue & System Status Cards -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        <x-ui.card title="System Operations Queue">
            <div class="space-y-4 text-xs text-slate">
                <div class="flex items-center justify-between p-3 bg-wash rounded-controls">
                    <span class="font-bold text-ink">Queue Jobs Table</span>
                    <x-ui.badge variant="success">queue_jobs configured</x-ui.badge>
                </div>
                <div class="flex items-center justify-between p-3 bg-wash rounded-controls">
                    <span class="font-bold text-ink">ROKZ Taxonomies</span>
                    <x-ui.badge variant="success">15 Categories / 100 Skills</x-ui.badge>
                </div>
                <div class="flex items-center justify-between p-3 bg-wash rounded-controls">
                    <span class="font-bold text-ink">Global Employer Scoping</span>
                    <x-ui.badge variant="primary">CompanyScope active</x-ui.badge>
                </div>
            </div>
        </x-ui.card>

        <x-ui.card title="Quick Admin Links">
            <div class="space-y-3">
                <a href="{{ route('style-guide') }}" class="block p-3 border border-line rounded-controls hover:bg-wash transition-colors">
                    <div class="text-xs font-bold text-ink">🎨 UI Design System & Component Matrix</div>
                    <div class="text-[11px] text-slate">View all x-ui buttons, badges, forms, and cards</div>
                </a>
            </div>
        </x-ui.card>
    </div>
</div>
