@props([
    'job',
    'featured' => false,
])

<div {{ $attributes->merge(['class' => 'group bg-canvas border ' . ($featured ? 'border-primary/40 bg-primary-wash/30 shadow-md' : 'border-line shadow-sm hover:border-slate/40') . ' rounded-cards p-5 transition-all duration-200 hover:-translate-y-0.5 flex flex-col justify-between']) }}>
    <div>
        <div class="flex items-start justify-between gap-4 mb-3">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 rounded-controls bg-wash border border-line flex items-center justify-center font-bold text-slate overflow-hidden shrink-0">
                    @if(isset($job->company) && $job->company->logo)
                        <img src="{{ Storage::url($job->company->logo) }}" alt="{{ $job->company->name }}" class="w-full h-full object-cover">
                    @else
                        {{ substr($job->company->name ?? 'C', 0, 2) }}
                    @endif
                </div>
                <div>
                    <h4 class="text-base font-bold text-ink group-hover:text-primary transition-colors line-clamp-1">
                        {{ $job->title }}
                    </h4>
                    <p class="text-xs text-slate font-medium">
                        {{ $job->company->name ?? 'Company' }}
                        @if(isset($job->company) && $job->company->is_verified)
                            <span class="inline-block text-primary ml-1" title="Verified Company">✓</span>
                        @endif
                    </p>
                </div>
            </div>

            @if($featured || (isset($job->is_featured) && $job->is_featured))
                <x-ui.badge variant="accent" size="sm">Featured</x-ui.badge>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 mb-4">
            <x-ui.badge variant="neutral" size="sm">
                {{ $job->city->name ?? 'Location' }}
            </x-ui.badge>

            @if($job->is_remote)
                <x-ui.badge variant="primary" size="sm">Remote</x-ui.badge>
            @endif

            @if(isset($job->jobType))
                <x-ui.badge variant="neutral" size="sm">
                    {{ $job->jobType->name }}
                </x-ui.badge>
            @endif

            @if(! $job->hide_salary && $job->salary_min)
                <span class="text-xs font-bold text-ink ml-auto">
                    {{ $job->salary_currency }} {{ number_format($job->salary_min) }} @if($job->salary_max) - {{ number_format($job->salary_max) }} @endif / {{ $job->salary_period?->value ?? 'mo' }}
                </span>
            @endif
        </div>
    </div>

    <div class="pt-3 border-t border-line flex items-center justify-between text-xs text-mute">
        <span>Posted {{ $job->published_at ? $job->published_at->diffForHumans() : 'recently' }}</span>
        <a href="{{ route('jobs.show', $job->slug ?? '#') }}" class="font-semibold text-primary hover:text-primary-dark inline-flex items-center gap-1">
            View Job →
        </a>
    </div>
</div>
