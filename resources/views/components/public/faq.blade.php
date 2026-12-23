{{-- Questions and answers on a public page. Pair with Seo::withFaqs() so the schema matches the text. --}}
@props(['faqs', 'title'])
<section aria-labelledby="faq-heading" class="space-y-4">
    <h2 id="faq-heading" class="text-2xl font-bold text-ink">{{ $title }}</h2>
    <x-ui.card>
        <dl class="divide-y divide-line">
            @foreach($faqs as $faq)
                <div class="py-4 first:pt-0 last:pb-0">
                    <dt class="text-base font-semibold text-ink">{{ $faq['q'] }}</dt>
                    <dd class="text-base text-slate mt-1">{{ $faq['a'] }}</dd>
                </div>
            @endforeach
        </dl>
    </x-ui.card>
</section>
