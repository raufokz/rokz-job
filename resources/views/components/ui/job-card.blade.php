{{-- Expects $job with company, city and jobType eager-loaded. --}}
@props([
    'job',
    'featured' => false,
    'headingLevel' => 3,
])

@php
$isFeatured = $featured || (bool) ($job->is_featured ?? false);
$companyName = $job->company?->name;
$logo = $job->company?->logoUrl();
$salary = $job->salaryLabel();
$tag = 'h'.max(2, min(4, (int) $headingLevel));
@endphp

<article {{ $attributes->merge(['class' => 'relative bg-canvas border rounded-cards p-4 shadow-sm flex flex-col gap-4 '.($isFeatured ? 'border-primary/40' : 'border-line')]) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="flex items-start gap-3 min-w-0">
            <div aria-hidden="true" class="w-11 h-11 rounded-controls bg-wash border border-line flex items-center justify-center font-semibold text-slate overflow-hidden shrink-0">
                @if($logo)
                    <img src="{{ $logo }}" alt="" width="44" height="44" loading="lazy" class="w-full h-full object-cover">
                @else
                    {{ mb_strtoupper(mb_substr($companyName ?? '?', 0, 1)) }}
                @endif
            </div>
            <div class="min-w-0">
                <{{ $tag }} class="text-lg font-semibold text-ink leading-tight break-words">
                    {{-- The stretched link makes the whole card the touch target. --}}
                    <a href="{{ route('jobs.show', $job->slug) }}" class="after:absolute after:inset-0 after:rounded-cards hover:underline underline-offset-4">
                        {{ $job->title }}
                    </a>
                </{{ $tag }}>
                @if($companyName)
                    <p class="text-sm text-slate mt-1">
                        {{ $companyName }}
                        @if($job->company?->is_government)
                            <span class="text-primary-dark">· {{ __('Government') }}</span>
                        @elseif($job->company?->is_verified)
                            <span class="text-primary-dark">· {{ __('Verified') }}</span>
                        @endif
                    </p>
                @endif
            </div>
        </div>

        @if($isFeatured)
            <x-ui.badge variant="primary" size="sm" class="shrink-0">{{ __('Featured') }}</x-ui.badge>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2">
        @if($job->city)
            <x-ui.badge size="sm">{{ $job->city->name }}</x-ui.badge>
        @endif
        <x-ui.badge :variant="$job->remote_type === \App\Enums\RemoteType::ONSITE ? 'neutral' : 'primary'" size="sm">{{ $job->remote_type->label() }}</x-ui.badge>
        @if($job->jobType)
            <x-ui.badge size="sm">{{ $job->jobType->name }}</x-ui.badge>
        @endif
    </div>

    @if($salary || $job->published_at)
        <div class="flex flex-wrap items-center justify-between gap-2 text-sm text-slate">
            @if($salary)
                <span class="font-semibold text-ink">{{ $salary }}</span>
            @endif
            @if($job->published_at)
                <time datetime="{{ $job->published_at->toIso8601String() }}">{{ __('Posted :time', ['time' => $job->published_at->diffForHumans()]) }}</time>
            @endif
        </div>
    @endif
</article>
