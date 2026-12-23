{{-- The CV score on the review step. Needs: $report (AtsScoreService::report), $score, $content. --}}
@php($Ats = \App\Services\AtsScoreService::class)
<x-ui.card>
    <div class="flex items-end justify-between gap-4">
        <div>
            <h2 id="ats-score" class="text-lg font-semibold text-ink">{{ __('ATS score') }}</h2>
            <p class="text-base text-slate">{{ $Ats::verdict($score) }}</p>
        </div>
        <p class="text-ink"><span class="text-3xl font-bold">{{ $score }}</span> <span class="text-base text-slate">{{ __('of 100') }}</span></p>
    </div>
    <div class="mt-2 h-2 w-full rounded-pills bg-line overflow-hidden" role="meter" aria-labelledby="ats-score" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $score }}">
        <div class="h-full rounded-pills {{ $score >= 80 ? 'bg-success' : 'bg-primary' }}" style="width: {{ $score }}%"></div>
    </div>
    <p class="mt-3 text-sm text-slate">{{ __('A guide to what screening software and recruiters look for. It cannot promise an interview, and each company uses its own rules.') }}</p>

    <ul class="mt-4 divide-y divide-line" role="list">
        @foreach($report as $key => $category)
            @php($done = $category['fixes'] === [])
            <li class="py-3">
                <div class="flex items-center gap-3">
                    <svg aria-hidden="true" class="w-5 h-5 shrink-0 {{ $done ? 'text-success' : 'text-warn' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                        <path d="{{ $done ? 'M20 6 9 17l-5-5' : 'M12 8v4m0 4h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z' }}"/>
                    </svg>
                    <span class="flex-1 text-base font-semibold text-ink">{{ $Ats::label($key) }}<span class="sr-only">: {{ $done ? __('complete') : __('can be improved') }}</span></span>
                    <span class="text-base text-slate">{{ $category['points'] }}/{{ $category['max'] }}</span>
                </div>
                @foreach($category['fixes'] as $code)
                    @php($fix = $Ats::fix($code, $content))
                    <div class="mt-1 pl-8 flex items-center justify-between gap-3">
                        <p class="text-base text-slate">{{ $fix['text'] }}</p>
                        <x-ui.button size="sm" variant="outline" class="shrink-0" wire:click="goTo({{ $fix['step'] }})" aria-label="{{ __('Fix: :text', ['text' => $fix['text']]) }}">{{ __('Fix') }}</x-ui.button>
                    </div>
                @endforeach
            </li>
        @endforeach
    </ul>
</x-ui.card>
