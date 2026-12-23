<x-public-layout :seo="$seo">
    <x-public.cv-hero :title="__('Free CV templates in an ATS-friendly format')"
        :intro="__('Three simple CV formats that people and screening software can both read. Choose one now and switch whenever you like.')"
        :action="__('Build my CV free')" :linkUrl="route('cv.builder')" :linkLabel="__('How the CV maker works')" />

    <div class="max-w-6xl mx-auto px-4 py-12 space-y-12">
        <section aria-labelledby="templates-heading" class="space-y-4">
            <h2 id="templates-heading" class="text-2xl font-bold text-ink">{{ __('Choose a CV template') }}</h2>
            <p class="text-base text-slate">{{ __('The previews show placeholder text. Your own details take its place.') }}</p>
            <ul class="grid gap-6 lg:grid-cols-3" role="list">
                @foreach($templates as $item)
                    @php($template = $item['template'])
                    <li id="{{ $template->value }}">
                        <x-ui.card class="h-full">
                            <h3 class="text-lg font-semibold text-ink">{{ __(':name CV template', ['name' => $template->label()]) }}</h3>
                            <p class="text-base text-slate mt-1">{{ $template->description() }}</p>
                            {{-- Sandboxed: the preview is a page of its own and can run nothing. --}}
                            <iframe srcdoc="{{ $item['preview'] }}" sandbox="" loading="lazy" title="{{ __('Preview of the :name template', ['name' => $template->label()]) }}" class="mt-4 w-full h-96 bg-canvas border border-line rounded-controls"></iframe>
                            <x-ui.button :href="route('candidate.resumes.create', ['template' => $template->value])" class="mt-4 w-full">{{ __('Use the :name template', ['name' => $template->label()]) }}</x-ui.button>
                        </x-ui.card>
                    </li>
                @endforeach
            </ul>
        </section>

        <x-public.faq :faqs="$faqs" :title="__('Questions about CV formats')" />
    </div>
</x-public-layout>
