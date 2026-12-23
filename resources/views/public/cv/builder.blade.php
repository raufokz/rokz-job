<x-public-layout :seo="$seo">
    <x-public.cv-hero :title="__('Free CV maker for an ATS-friendly CV')"
        :intro="__('Answer eight short steps, choose a template and download your CV as a PDF. Free, with no watermark.')"
        :action="__('Build my CV free')" :linkUrl="route('cv.templates')" :linkLabel="__('See the templates')" />

    <div class="max-w-6xl mx-auto px-4 py-12 space-y-12">
        <section aria-labelledby="steps-heading" class="space-y-4">
            <h2 id="steps-heading" class="text-2xl font-bold text-ink">{{ __('How to make your CV') }}</h2>
            <p class="text-base text-slate max-w-2xl">{{ __('Every change is saved as you go. Skip any step and come back later.') }}</p>
            <ol class="grid grid-cols-2 lg:grid-cols-4 gap-3" role="list">
                @foreach($steps as $number => $label)
                    <li class="p-4 bg-canvas border border-line rounded-cards">
                        <span class="block text-sm font-semibold text-primary-dark">{{ __('Step :n', ['n' => $number]) }}</span>
                        <span class="block text-base font-semibold text-ink">{{ $label }}</span>
                    </li>
                @endforeach
            </ol>
        </section>

        <section aria-labelledby="why-heading" class="space-y-4">
            <h2 id="why-heading" class="text-2xl font-bold text-ink">{{ __('What you get') }}</h2>
            <ul class="grid gap-4 sm:grid-cols-2" role="list">
                @foreach([
                    [__('A PDF software can read'), __('Real text in one column under clear headings, with no photos or tables to confuse screening software.')],
                    [__('A score with fixes'), __('See your ATS score out of 100, what is missing, and a button that takes you to the right step.')],
                    [__('Started from your profile'), __('Details already in your ROKZ profile are filled in for you. Changing a CV never changes your profile.')],
                    [__('Ready to apply'), __('Pick your CV when you apply for a job on ROKZ. The employer gets the copy you sent, even if you edit it later.')],
                ] as [$title, $body])
                    <li>
                        <x-ui.card class="h-full">
                            <h3 class="text-lg font-semibold text-ink">{{ $title }}</h3>
                            <p class="text-base text-slate mt-2">{{ $body }}</p>
                        </x-ui.card>
                    </li>
                @endforeach
            </ul>
            <p><a href="{{ route('cv.checker') }}" class="inline-flex items-center min-h-11 text-primary-dark underline">{{ __('See how the ATS score works') }}</a></p>
        </section>

        <x-public.faq :faqs="$faqs" :title="__('Questions about the CV maker')" />
    </div>
</x-public-layout>
