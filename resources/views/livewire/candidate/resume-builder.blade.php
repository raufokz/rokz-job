@php
    $C = \App\Support\ResumeContent::class;
    $sections = [
        'experience' => ['title' => __('Experience'), 'empty' => __('No jobs yet. New to work? Skip this and add projects under Extras.'), 'add' => __('Add a job')],
        'education' => ['title' => __('Education'), 'empty' => __('No qualifications yet. Start with the most recent one.'), 'add' => __('Add a qualification')],
        'projects' => ['title' => __('Projects (optional)'), 'empty' => __('Work you did for study, a client or yourself.'), 'add' => __('Add a project')],
        'certifications' => ['title' => __('Certifications (optional)'), 'empty' => __('Courses and certificates that matter for the job you want.'), 'add' => __('Add a certificate')],
        'languages' => ['title' => __('Languages (optional)'), 'empty' => __('The languages you speak, and how well.'), 'add' => __('Add a language')],
    ];
    $shown = match ($step) {
        $C::EXPERIENCE => ['experience'],
        $C::EDUCATION => ['education'],
        $C::EXTRAS => ['projects', 'certifications', 'languages'],
        default => [],
    };
    $removeText = __('This entry will be removed from this CV.');
    if ($removing) {
        $entry = $content[$removing['section']][$removing['index']] ?? [];
        $label = ($entry['title'] ?? '') ?: ($entry['degree'] ?? '') ?: ($entry['name'] ?? '') ?: __('this entry');
        $removeText = __('Remove ":entry" from this CV? What you wrote for it is lost. Your profile does not change.', ['entry' => $label]);
    }
@endphp

<div class="space-y-6 max-w-3xl">
    <div>
        <h1 class="text-2xl font-bold text-ink">{{ __('CV builder') }}</h1>
        <p class="text-base text-slate mt-1" aria-live="polite">{{ __('Step :step of :total: :name', ['step' => $step, 'total' => count($steps), 'name' => $steps[$step]]) }}</p>
    </div>

    @if($full)
        <x-ui.empty-state :title="__('No room for another CV')" :description="__('You have as many CVs as you can keep. Delete one to build another.')" icon="document"
            :actionUrl="route('candidate.resumes')" :actionLabel="__('See my CVs')" />
    @else
        <x-ui.request-error :message="__('Your last change was not saved. Check your connection and try again.')" />

        <nav aria-label="{{ __('CV steps') }}">
            <ol class="grid grid-cols-8 gap-1 sm:gap-2">
                @foreach($steps as $number => $label)
                    <li>
                        <button type="button" wire:click="goTo({{ $number }})" @if($number === $step) aria-current="step" @endif class="w-full min-h-11 flex flex-col items-start gap-1 text-left rounded-controls">
                            <span class="block h-1 w-full rounded-pills {{ $number <= $step ? 'bg-primary' : 'bg-line' }}"></span>
                            <span class="sr-only sm:not-sr-only text-sm {{ $number === $step ? 'font-semibold text-ink' : 'text-primary-dark underline' }}">{{ $label }}</span>
                        </button>
                    </li>
                @endforeach
            </ol>
        </nav>

        <form wire:submit="next" novalidate class="space-y-4"
              x-data x-on:cv-step-changed.window="$nextTick(() => { window.scrollTo(0, 0); $el.querySelector('input, textarea, select, button')?.focus({ preventScroll: true }) })">
            <x-ui.error-summary :show="$attempted" :fields="array_fill_keys($errors->keys(), '')" />

            @if($step === $C::PERSONAL)
                <x-ui.card>
                    <div class="space-y-4">
                        <p class="text-base text-slate">{{ __('Filled in from your profile. Changes here stay in this CV.') }}</p>
                        <x-ui.input :label="__('Full name')" wire:model.blur="content.personal.name" :error="$errors->first('content.personal.name')" autocomplete="name" maxlength="120" />
                        <x-ui.input :label="__('Headline')" wire:model.blur="content.personal.headline" :error="$errors->first('content.personal.headline')" maxlength="120" :hint="__('The job you want, for example: Accounts Officer')" />
                        <x-ui.input type="email" :label="__('Email')" wire:model.blur="content.personal.email" :error="$errors->first('content.personal.email')" autocomplete="email" />
                        <x-ui.input type="tel" inputmode="tel" :label="__('Phone number')" wire:model.blur="content.personal.phone" :error="$errors->first('content.personal.phone')" autocomplete="tel" placeholder="+92 300 1234567" />
                        <x-ui.input :label="__('City')" wire:model.blur="content.personal.city" :error="$errors->first('content.personal.city')" maxlength="100" :hint="__('The city is enough. Leave out your full address.')" />
                        <x-ui.input type="url" inputmode="url" placeholder="https://www.linkedin.com/in/…" :label="__('LinkedIn (optional)')" wire:model.blur="content.personal.linkedin" :error="$errors->first('content.personal.linkedin')" />
                        <x-ui.input type="url" inputmode="url" placeholder="https://github.com/…" :label="__('GitHub (optional)')" wire:model.blur="content.personal.github" :error="$errors->first('content.personal.github')" />
                        <x-ui.input type="url" inputmode="url" placeholder="https://" :label="__('Portfolio (optional)')" wire:model.blur="content.personal.portfolio" :error="$errors->first('content.personal.portfolio')" />
                    </div>
                </x-ui.card>
            @elseif($step === $C::SUMMARY)
                <x-ui.card>
                    <div x-data="{ count: {{ mb_strlen($content['summary']) }} }">
                        <x-ui.textarea :label="__('Summary')" rows="6" wire:model.blur="content.summary" x-on:input="count = $event.target.value.length" :error="$errors->first('content.summary')" maxlength="2000"
                            :hint="__('Two or three lines: your role, your experience and your strongest skill.')" />
                        <p class="mt-2 text-sm text-slate"><span x-text="count">{{ mb_strlen($content['summary']) }}</span> {{ __('of 2,000 characters') }}</p>
                    </div>
                </x-ui.card>
            @elseif($step === $C::SKILLS)
                <x-ui.card>
                    <h2 id="cv-skills" class="text-lg font-semibold text-ink">{{ __('Skills') }}</h2>
                    <p class="text-sm text-slate mt-1">{{ __('Use the words from the job ad where they are true for you. Up to :max.', ['max' => $C::MAX_SKILLS]) }}</p>
                    @if($content['skills'] === [])
                        <p class="text-base text-slate mt-3">{{ __('No skills yet. Add at least three.') }}</p>
                    @else
                        <ul class="mt-3 flex flex-wrap gap-2" role="list" aria-labelledby="cv-skills">
                            @foreach($content['skills'] as $i => $name)
                                <li wire:key="skill-{{ $name }}" class="inline-flex items-center min-h-11 pl-4 pr-1 rounded-pills bg-primary-wash text-primary-dark text-base break-words">
                                    {{ $name }}
                                    <button type="button" wire:click="removeSkill({{ $i }})" aria-label="{{ __('Remove :skill', ['skill' => $name]) }}" class="ml-1 min-h-11 min-w-11 inline-flex items-center justify-center rounded-pills hover:bg-canvas">
                                        <svg aria-hidden="true" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                    @if(count($content['skills']) < $C::MAX_SKILLS)
                        <div class="mt-4 space-y-3">
                            <div class="flex items-start gap-2">
                                <x-ui.input :label="__('Add a skill')" wire:model.live.debounce.300ms="skill" wire:keydown.enter.prevent="addSkill" :error="$errors->first('skill')" autocomplete="off" maxlength="200" :hint="__('Type it and press Enter.')" />
                                <x-ui.button variant="outline" class="mt-7 shrink-0" wire:click="addSkill">{{ __('Add') }}</x-ui.button>
                            </div>
                            @if($suggestions->isNotEmpty())
                                <p class="text-sm text-slate">{{ trim($skill) === '' ? __('Popular skills') : __('Matching skills') }}</p>
                                <ul class="flex flex-wrap gap-2" role="list">
                                    @foreach($suggestions as $name)
                                        <li wire:key="suggest-{{ $name }}">
                                            <button type="button" wire:click="addSkill(@js($name))" aria-label="{{ __('Add :skill', ['skill' => $name]) }}" class="inline-flex items-center gap-1 min-h-11 px-4 rounded-pills bg-canvas border border-line text-base text-ink hover:border-primary hover:text-primary-dark"><span aria-hidden="true">+</span> {{ $name }}</button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                </x-ui.card>
            @elseif($step === $C::TEMPLATE)
                <fieldset>
                    <legend class="text-lg font-semibold text-ink">{{ __('Choose a template') }}</legend>
                    <p class="mt-1 text-base text-slate">{{ __('All three are plain text in one column, so screening software can read them.') }}</p>
                    <div class="mt-4 grid gap-3 sm:grid-cols-3">
                        @foreach($templates as $option)
                            <label class="flex items-start gap-3 p-4 bg-canvas rounded-cards border cursor-pointer border-line has-checked:border-primary has-checked:bg-primary-wash">
                                <input type="radio" name="template" value="{{ $option->value }}" wire:model.live="template" class="mt-1 w-5 h-5 shrink-0 border-slate text-primary">
                                <span>
                                    <span class="block text-base font-semibold text-ink">{{ $option->label() }}</span>
                                    <span class="block text-sm text-slate">{{ $option->description() }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @elseif($step === $C::REVIEW)
                @if($missing)
                    <x-ui.alert type="warning" :title="__('Finish these to download your CV')">
                        <ul class="space-y-1" role="list">
                            @foreach($missing as $item)
                                <li><button type="button" wire:click="goTo({{ $item['step'] }})" class="min-h-11 text-left underline">{{ $item['text'] }}</button></li>
                            @endforeach
                        </ul>
                    </x-ui.alert>
                @else
                    <x-ui.alert type="success">{{ __('Your CV is ready. Download it free, or pick it when you apply for a job.') }}</x-ui.alert>
                @endif
                @include('livewire.candidate.partials.ats-score')
            @endif

            @foreach($shown as $section)
                <x-ui.card :title="$sections[$section]['title']">
                    @if($content[$section] === [])
                        <p class="text-base text-slate">{{ $sections[$section]['empty'] }}</p>
                    @else
                        <div class="divide-y divide-line">
                            @foreach($content[$section] as $i => $entry)
                                <div wire:key="{{ $section }}-{{ $i }}" class="py-6 first:pt-0">
                                    @include('livewire.candidate.partials.cv-entry', ['count' => count($content[$section])])
                                </div>
                            @endforeach
                        </div>
                    @endif
                    @if(count($content[$section]) < $C::MAX_ENTRIES)
                        <x-ui.button variant="outline" class="mt-4 w-full sm:w-auto" wire:click="addEntry('{{ $section }}')">{{ $sections[$section]['add'] }}</x-ui.button>
                    @endif
                </x-ui.card>
            @endforeach

            @if($preview !== null)
                {{-- Sandboxed: the preview is a page of its own and can run nothing. --}}
                <div class="relative">
                    <iframe srcdoc="{{ $preview }}" sandbox="" title="{{ __('Preview of your CV') }}" class="w-full h-[32rem] bg-canvas border border-line rounded-cards" wire:key="preview-{{ md5($preview) }}"></iframe>
                    <div wire:loading.delay wire:target="template" class="absolute inset-0 p-4 bg-canvas rounded-cards"><x-ui.skeleton :count="4" /></div>
                </div>
            @endif

            {{-- Stays under the thumb on a phone. --}}
            <div class="sticky bottom-0 -mx-4 px-4 py-3 bg-wash border-t border-line sm:static sm:mx-0 sm:px-0 sm:border-0">
                <p class="mb-2 text-sm text-slate" role="status">
                    <span wire:loading.delay>{{ __('Saving…') }}</span>
                    <span wire:loading.remove.delay>
                        @if($errors->any())
                            {{ __('Not saved yet. Fix the marked field.') }}
                        @elseif($saved)
                            {{ __('Saved') }} ✓
                        @else
                            {{ __('Every change is saved as you go.') }}
                        @endif
                    </span>
                </p>
                <div class="flex gap-3">
                    @if($step > $C::PERSONAL)
                        <x-ui.button variant="secondary" wire:click="goTo({{ $step - 1 }})">{{ __('Back') }}</x-ui.button>
                    @endif
                    @if($step === $C::REVIEW)
                        <x-ui.button class="flex-1 sm:flex-none" wire:click="download" :disabled="$missing !== []" wire:loading.attr="disabled" wire:target="download">
                            <span wire:loading.remove wire:target="download">{{ __('Download PDF, free') }}</span>
                            <span wire:loading wire:target="download">{{ __('Making your PDF…') }}</span>
                        </x-ui.button>
                    @else
                        <x-ui.button type="submit" class="flex-1 sm:flex-none">{{ __('Next: :step', ['step' => $steps[$step + 1]]) }}</x-ui.button>
                    @endif
                </div>
            </div>
        </form>

        <x-ui.confirm-dialog name="cv-entry-remove" :title="__('Remove this entry?')" :description="$removeText" :confirmText="__('Remove')" onConfirm="removeEntry" />
    @endif
</div>
