<div class="space-y-8">
    @if(! $company)
        <x-ui.empty-state
            :title="__('No company linked to this account')"
            :description="__('Your employer account is not attached to a company yet, so there is nothing to manage.')"
            icon="alert"
            :actionUrl="route('employer.company')"
            :actionLabel="__('Set up your company')"
        />
    @else
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold text-ink">{{ $company->name }}</h1>
                <p class="text-base text-slate mt-1">{{ __('Your jobs and applicants.') }}</p>
            </div>
            @if($canPost)
                <x-ui.button :href="route('employer.jobs.create')">{{ __('Post a job') }}</x-ui.button>
            @endif
        </div>

        @unless(auth()->user()->hasVerifiedEmail())
            <x-ui.alert type="warning" :title="__('Confirm your email address')">
                {{ __('You can post jobs once your email address is confirmed.') }}
                <a href="{{ route('verification.notice') }}" class="font-semibold underline">{{ __('Send the link again') }}</a>
            </x-ui.alert>
        @endunless

        @switch($company->status)
            @case(\App\Enums\CompanyStatus::PENDING)
                <x-ui.alert type="info" :title="__('Your company is waiting for review')">
                    {{ __('A moderator checks every new company. You can post jobs once it is approved.') }}
                </x-ui.alert>
                @break
            @case(\App\Enums\CompanyStatus::REJECTED)
                <x-ui.alert type="danger" :title="__('Your company was not approved')">
                    {{ __('You cannot post jobs. Contact support if you think this is a mistake.') }}
                </x-ui.alert>
                @break
            @case(\App\Enums\CompanyStatus::SUSPENDED)
                <x-ui.alert type="danger" :title="__('Your company is suspended')">
                    {{ __('You cannot post new jobs. Contact support to find out why.') }}
                </x-ui.alert>
                @break
        @endswitch

        <section aria-label="{{ __('Summary') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <x-ui.stat :label="__('Live jobs')" :value="$company->live_jobs_count" />
            <x-ui.stat :label="__('Applicants')" :value="$company->applications_count" />
        </section>

        @if($company->applications_count > 0)
            <x-ui.button :href="route('employer.applicants')" class="w-full sm:w-auto">{{ __('See applicants') }}</x-ui.button>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <x-ui.card :title="__('Your jobs')" class="lg:col-span-2">
                @if($company->live_jobs_count === 0 && $company->status !== \App\Enums\CompanyStatus::APPROVED)
                    <p class="text-base text-slate">{{ __('Your jobs will appear here once your company is approved.') }}</p>
                @elseif($company->live_jobs_count === 0 && $canPost)
                    <x-ui.empty-state
                        :title="__('No live jobs')"
                        :description="__('Post a job to start receiving applicants.')"
                        icon="briefcase"
                        :actionUrl="route('employer.jobs.create')"
                        :actionLabel="__('Post your first job')"
                    />
                @else
                    <x-ui.button :href="route('employer.jobs')" variant="outline">{{ __('Manage jobs') }}</x-ui.button>
                @endif
            </x-ui.card>

            <x-ui.card :title="__('Verification')">
                <x-ui.badge :variant="$company->is_verified ? 'success' : 'warn'">
                    {{ $company->is_verified ? __('Verified') : __('Not verified yet') }}
                </x-ui.badge>
                <p class="text-base text-slate mt-4">{{ __('Verification shows candidates that your company is real.') }}</p>
                <x-ui.button :href="route('employer.company')" variant="outline" class="w-full mt-4">{{ __('Company details') }}</x-ui.button>
            </x-ui.card>
        </div>
    @endif
</div>
