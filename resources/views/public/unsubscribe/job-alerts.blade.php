<x-public-layout :seo="$seo">
    <div class="max-w-xl mx-auto px-4 py-12">
        <x-ui.card>
            @if($done)
                <h1 class="text-2xl font-bold text-ink">{{ __('Job alert emails are off') }}</h1>
                <p class="mt-2 text-base text-slate">{{ __('You will not get any more job alerts. Emails about your own applications still arrive. Your alerts are kept, so you can turn them back on.') }}</p>
                <x-ui.button :href="route('candidate.alerts')" variant="outline" class="mt-6">{{ __('Go to my alerts') }}</x-ui.button>
            @else
                <h1 class="text-2xl font-bold text-ink">{{ __('Stop job alert emails?') }}</h1>
                <p class="mt-2 text-base text-slate">{{ __('You will stop getting emails for all your job alerts. Emails about your own applications still arrive.') }}</p>
                {{-- Posts back to this same signed address. --}}
                <form method="POST" action="{{ url()->full() }}" class="mt-6">
                    <x-ui.button type="submit">{{ __('Unsubscribe') }}</x-ui.button>
                </form>
            @endif
        </x-ui.card>
    </div>
</x-public-layout>
