<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('Welcome, :name', ['name' => $user->name]) }}</h1>
            <p class="text-base text-slate mt-1">{{ __('Your CVs, applications and saved jobs in one place.') }}</p>
        </div>
        <x-ui.button :href="route('cv.builder')">{{ __('Build a CV') }}</x-ui.button>
    </div>

    <section aria-label="{{ __('Summary') }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-ui.stat :label="__('CVs')" :value="$user->resumes_count" />
        <x-ui.stat :label="__('Applications')" :value="$user->applications_count" />
        <x-ui.stat :label="__('Saved jobs')" :value="$user->saved_jobs_count" />
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <x-ui.card :title="__('Recent applications')" class="lg:col-span-2">
            @if($user->applications_count === 0)
                <x-ui.empty-state
                    :title="__('No applications yet')"
                    :description="__('When you apply for a job, you will see where it stands here.')"
                    icon="briefcase"
                    :actionUrl="route('jobs.index')"
                    :actionLabel="__('Find jobs')"
                />
            @else
                <x-ui.button :href="route('candidate.applications')" variant="outline">{{ __('See all applications') }}</x-ui.button>
            @endif
        </x-ui.card>

        <x-ui.card :title="__('Free ATS CV builder')">
            <p class="text-base text-slate">{{ __('Build a CV that applicant tracking systems can read, then apply with it in two taps.') }}</p>
            <x-ui.button :href="route('cv.builder')" variant="outline" class="w-full mt-4">{{ __('Open the CV builder') }}</x-ui.button>
        </x-ui.card>
    </div>
</div>
