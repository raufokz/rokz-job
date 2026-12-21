<x-public-layout :seo="$seo">
    <section aria-labelledby="employers-heading" class="bg-canvas border-b border-line">
        <div class="max-w-6xl mx-auto px-4 py-12 sm:py-16">
            <h1 id="employers-heading" class="text-3xl sm:text-4xl font-bold text-ink leading-tight max-w-2xl">
                {{ __('Post jobs free and hire in Pakistan') }}
            </h1>
            <p class="text-lg text-slate mt-3 max-w-2xl">{{ __('Create a company page, post a job in four short steps, and reach candidates looking for work across Pakistan.') }}</p>
            <div class="mt-8 flex flex-col sm:flex-row gap-3">
                <x-ui.button :href="route('register.employer')" size="lg">{{ __('Post a job free') }}</x-ui.button>
                @guest
                    <x-ui.button :href="route('login')" variant="outline" size="lg">{{ __('Log in to your company') }}</x-ui.button>
                @endguest
            </div>
        </div>
    </section>

    <div class="max-w-6xl mx-auto px-4 py-12 space-y-12">
        <section aria-labelledby="how-heading" class="space-y-4">
            <h2 id="how-heading" class="text-2xl font-bold text-ink">{{ __('How hiring on ROKZ works') }}</h2>
            <ol class="grid gap-4 md:grid-cols-3" role="list">
                @foreach([
                    [__('Set up your company'), __('Sign up and add your company page: logo, website, size and what you do. An email on your company website\'s domain lets us verify you.')],
                    [__('Post a job'), __('A four-step form covers the role, requirements, pay and how to apply. A quality meter shows what candidates will want to know.')],
                    [__('Go live'), __('Our moderators review each new job. Once approved it is live for :days days, with the structured data Google uses for job search.', ['days' => (int) config('rokz.jobs.lifetime_days')])],
                ] as $i => [$title, $body])
                    <li>
                        <x-ui.card class="h-full">
                            <p class="text-sm font-semibold text-primary-dark">{{ __('Step :n', ['n' => $i + 1]) }}</p>
                            <h3 class="text-lg font-semibold text-ink mt-1">{{ $title }}</h3>
                            <p class="text-base text-slate mt-2">{{ $body }}</p>
                        </x-ui.card>
                    </li>
                @endforeach
            </ol>
        </section>

        <section aria-labelledby="why-heading" class="space-y-4">
            <h2 id="why-heading" class="text-2xl font-bold text-ink">{{ __('Why post on ROKZ') }}</h2>
            <ul class="grid gap-4 sm:grid-cols-2" role="list">
                @foreach([
                    [__('Free to post'), __('No fee to post a job or keep a company page.')],
                    [__('Found on Google'), __('Every job page is server-rendered with JobPosting structured data, so search engines can read it.')],
                    [__('A company page'), __('Your approved company gets a public page listing every open job you have.')],
                    [__('Trusted listings'), __('Every job is checked before it goes live, so your post sits next to real jobs from real employers.')],
                ] as [$title, $body])
                    <li>
                        <x-ui.card class="h-full">
                            <h3 class="text-lg font-semibold text-ink">{{ $title }}</h3>
                            <p class="text-base text-slate mt-2">{{ $body }}</p>
                        </x-ui.card>
                    </li>
                @endforeach
            </ul>
        </section>

        <section aria-labelledby="faq-heading" class="space-y-4">
            <h2 id="faq-heading" class="text-2xl font-bold text-ink">{{ __('Questions employers ask') }}</h2>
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

        <section aria-labelledby="cta-heading">
            <x-ui.card>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 id="cta-heading" class="text-xl font-bold text-ink">{{ __('Ready to hire?') }}</h2>
                        <p class="text-base text-slate mt-1">{{ __('Your first job can be in review today.') }}</p>
                    </div>
                    <x-ui.button :href="route('register.employer')">{{ __('Post a job free') }}</x-ui.button>
                </div>
            </x-ui.card>
        </section>
    </div>
</x-public-layout>
