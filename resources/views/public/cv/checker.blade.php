<x-public-layout :seo="$seo">
    <x-public.cv-hero :title="__('Free ATS resume checker')"
        :intro="__('Build your CV on ROKZ and get a score out of 100, with what to fix and where. It scores CVs made in our builder, not uploaded files.')"
        :action="__('Build and check my CV')" :linkUrl="route('cv.templates')" :linkLabel="__('See the templates')" />

    <div class="max-w-6xl mx-auto px-4 py-12 space-y-12">
        <section aria-labelledby="checks-heading" class="space-y-4">
            <h2 id="checks-heading" class="text-2xl font-bold text-ink">{{ __('What the score checks') }}</h2>
            <p class="text-base text-slate max-w-2xl">{{ __('Seven parts add up to 100 points. Here is what each is worth, with one tip for it.') }}</p>
            <x-ui.card>
                <ul class="divide-y divide-line" role="list">
                    @foreach($checks as $check)
                        <li class="py-4 first:pt-0 last:pb-0">
                            <div class="flex items-baseline justify-between gap-4">
                                <h3 class="text-base font-semibold text-ink">{{ $check['label'] }}</h3>
                                <p class="text-base text-slate shrink-0">{{ __(':points points', ['points' => $check['points']]) }}</p>
                            </div>
                            <p class="text-base text-slate mt-1">{{ $check['tip'] }}</p>
                        </li>
                    @endforeach
                </ul>
            </x-ui.card>
            <p class="text-base text-slate max-w-2xl">{{ __('New to work? Your projects count in place of jobs.') }}</p>
        </section>

        <section aria-labelledby="limits-heading" class="space-y-2">
            <h2 id="limits-heading" class="text-2xl font-bold text-ink">{{ __('What a score cannot tell you') }}</h2>
            <p class="text-base text-slate max-w-2xl">{{ __('It is a guide, not a promise. It cannot tell whether what you wrote is true, or whether you fit a particular job. Companies use different software and their own rules.') }}</p>
        </section>

        <x-public.faq :faqs="$faqs" :title="__('Questions about the ATS checker')" />
    </div>
</x-public-layout>
