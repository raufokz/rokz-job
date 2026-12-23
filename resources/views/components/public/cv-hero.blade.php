{{-- Top of the CV pages: heading, one line, the builder button and an optional second link. --}}
@props(['title', 'intro', 'action', 'linkUrl' => null, 'linkLabel' => null])
<section aria-labelledby="cv-heading" class="bg-canvas border-b border-line">
    <div class="max-w-6xl mx-auto px-4 py-12 sm:py-16">
        <h1 id="cv-heading" class="text-3xl sm:text-4xl font-bold text-ink leading-tight max-w-2xl">{{ $title }}</h1>
        <p class="text-lg text-slate mt-3 max-w-2xl">{{ $intro }}</p>
        <div class="mt-8 flex flex-col sm:flex-row gap-3">
            <x-ui.button :href="route('candidate.resumes.create')" size="lg">{{ $action }}</x-ui.button>
            @if($linkUrl)
                <x-ui.button :href="$linkUrl" variant="outline" size="lg">{{ $linkLabel }}</x-ui.button>
            @endif
        </div>
        @guest
            <p class="text-base text-slate mt-4">{{ __('You log in or sign up free first, so your CV is saved.') }}</p>
        @endguest
    </div>
</section>
