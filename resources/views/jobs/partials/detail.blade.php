{{--
    The body of a job page: header facts and the four text sections.
    Shared by the employer preview (heading level 2) and the public job page (level 1).
    Expects company, category, jobType, experienceLevel, educationLevel and city eager-loaded.
    Text sections are purified on save (RichText), which is what makes {!! !!} safe here.
--}}
@props(['job', 'headingLevel' => 2])
@php($titleTag = $headingLevel === 1 ? 'h1' : 'h2')
@php($sectionTag = $headingLevel === 1 ? 'h2' : 'h3')

<article class="space-y-6">
    <header class="flex items-start gap-4">
        <div class="w-14 h-14 shrink-0 rounded-controls border border-line bg-wash flex items-center justify-center overflow-hidden">
            @if($job->company?->logoUrl())
                <img src="{{ $job->company->logoUrl() }}" alt="{{ __(':company logo', ['company' => $job->company->name]) }}" class="w-full h-full object-contain">
            @else
                <span class="text-xl font-bold text-slate" aria-hidden="true">{{ mb_substr((string) $job->company?->name, 0, 1) }}</span>
            @endif
        </div>
        <div class="min-w-0">
            <{{ $titleTag }} class="text-2xl sm:text-3xl font-bold text-ink break-words">{{ $job->title }}</{{ $titleTag }}>
            <p class="text-base text-slate mt-1">{{ $job->company?->name }}</p>
        </div>
    </header>

    <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-base">
        <div>
            <dt class="text-sm font-semibold text-slate">{{ __('Location') }}</dt>
            <dd class="text-ink">{{ $job->locationLabel() ?: __('Not set yet') }}</dd>
        </div>
        <div>
            <dt class="text-sm font-semibold text-slate">{{ __('Salary') }}</dt>
            <dd class="text-ink">{{ $job->salaryLabel() ?? __('Not shown') }}</dd>
        </div>
        <div>
            <dt class="text-sm font-semibold text-slate">{{ __('Job type') }}</dt>
            <dd class="text-ink">{{ $job->jobType?->name }}</dd>
        </div>
        <div>
            <dt class="text-sm font-semibold text-slate">{{ __('Experience') }}</dt>
            <dd class="text-ink">
                {{ $job->experienceLevel?->name }}
                @if($job->min_experience_years > 0)
                    · {{ trans_choice('{1} at least :count year|[2,*] at least :count years', $job->min_experience_years, ['count' => $job->min_experience_years]) }}
                @endif
            </dd>
        </div>
        <div>
            <dt class="text-sm font-semibold text-slate">{{ __('Education') }}</dt>
            <dd class="text-ink">{{ $job->educationLevel?->name }}</dd>
        </div>
        <div>
            <dt class="text-sm font-semibold text-slate">{{ __('Openings') }}</dt>
            <dd class="text-ink">{{ $job->vacancies }}</dd>
        </div>
    </dl>

    @foreach([
        'description' => __('About the job'),
        'responsibilities' => __('Responsibilities'),
        'requirements' => __('Requirements'),
        'benefits' => __('Benefits'),
    ] as $field => $heading)
        @if($job->{$field})
            <section class="space-y-2">
                <{{ $sectionTag }} class="text-lg font-semibold text-ink">{{ $heading }}</{{ $sectionTag }}>
                <div class="rich-text text-base text-ink">{!! $job->{$field} !!}</div>
            </section>
        @endif
    @endforeach
</article>
