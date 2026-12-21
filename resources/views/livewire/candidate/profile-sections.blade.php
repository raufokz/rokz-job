<div class="space-y-4">
    <x-ui.request-error />

    @if($status)
        <x-ui.alert type="success">{{ $status }}</x-ui.alert>
    @endif

    @php
        $sections = [
            'experience' => ['title' => __('Experience'), 'empty' => __('Add the jobs you have had, newest first.'), 'add' => __('Add experience'), 'entries' => $user->experiences],
            'education' => ['title' => __('Education'), 'empty' => __('Add your degrees, diplomas and schooling.'), 'add' => __('Add education'), 'entries' => $user->educations],
            'project' => ['title' => __('Projects'), 'empty' => __('Show work you are proud of, with a link if it is online.'), 'add' => __('Add a project'), 'entries' => $user->projects],
            'certification' => ['title' => __('Certifications'), 'empty' => __('Add courses and certificates that matter for the work you want.'), 'add' => __('Add a certification'), 'entries' => $user->certifications],
            'language' => ['title' => __('Languages'), 'empty' => __('Add the languages you speak and how well.'), 'add' => __('Add a language'), 'entries' => $user->candidateLanguages],
        ];
        $iconButton = 'min-h-11 min-w-11 inline-flex items-center justify-center rounded-controls text-slate hover:text-ink hover:bg-wash disabled:opacity-40';
    @endphp

    @foreach($sections as $key => $meta)
        <x-ui.card>
            <div class="flex items-center justify-between gap-4">
                <h2 id="section-{{ $key }}" class="text-lg font-semibold text-ink">{{ $meta['title'] }}</h2>
                @if($meta['entries']->count() < $max)
                    <x-ui.button size="sm" variant="outline"
                        x-on:click="$wire.add('{{ $key }}').then(() => $dispatch('open-sheet', 'profile-entry'))">
                        {{ $meta['add'] }}
                    </x-ui.button>
                @endif
            </div>

            @if($meta['entries']->isEmpty())
                <p class="text-base text-slate mt-2">{{ $meta['empty'] }}</p>
            @else
                <ul class="mt-2 divide-y divide-line" role="list" aria-labelledby="section-{{ $key }}">
                    @foreach($meta['entries'] as $entry)
                        @php
                            [$heading, $detail] = match ($key) {
                                'experience' => [
                                    __(':title at :company', ['title' => $entry->title, 'company' => $entry->company]),
                                    $entry->start_date->translatedFormat('M Y').' – '.($entry->end_date?->translatedFormat('M Y') ?? __('Present')).($entry->city ? ' · '.$entry->city : ''),
                                ],
                                'education' => [
                                    $entry->degree.($entry->field_of_study ? ', '.$entry->field_of_study : ''),
                                    $entry->institute.(($entry->start_year || $entry->end_year) ? ' · '.trim(($entry->start_year ?? '').' – '.($entry->end_year ?? __('Present')), ' –') : ''),
                                ],
                                'project' => [$entry->name, $entry->url],
                                'certification' => [$entry->name, trim(($entry->issuer ?? '').($entry->issued_on ? ' · '.$entry->issued_on->translatedFormat('M Y') : ''), ' ·')],
                                'language' => [(string) $entry->language?->name, $entry->level->label()],
                            };
                        @endphp
                        <li class="py-3 flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-base font-semibold text-ink break-words">{{ $heading }}</p>
                                @if($detail)
                                    <p class="text-sm text-slate break-words">{{ $detail }}</p>
                                @endif
                            </div>
                            <div class="flex items-center shrink-0">
                                @if($meta['entries']->count() > 1)
                                    <button type="button" class="{{ $iconButton }}" wire:click="move('{{ $key }}', {{ $entry->id }}, -1)" @disabled($loop->first)
                                        aria-label="{{ __('Move :entry up', ['entry' => $heading]) }}">
                                        <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
                                    </button>
                                    <button type="button" class="{{ $iconButton }}" wire:click="move('{{ $key }}', {{ $entry->id }}, 1)" @disabled($loop->last)
                                        aria-label="{{ __('Move :entry down', ['entry' => $heading]) }}">
                                        <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                                    </button>
                                @endif
                                <button type="button" class="{{ $iconButton }}" aria-label="{{ __('Edit :entry', ['entry' => $heading]) }}"
                                    x-on:click="$wire.edit('{{ $key }}', {{ $entry->id }}).then(() => $dispatch('open-sheet', 'profile-entry'))">
                                    <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                </button>
                                <button type="button" class="{{ $iconButton }}" aria-label="{{ __('Remove :entry', ['entry' => $heading]) }}"
                                    x-on:click="$wire.askDelete('{{ $key }}', {{ $entry->id }}).then(() => $dispatch('open-modal', 'entry-delete'))">
                                    <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/></svg>
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-ui.card>
    @endforeach

    {{-- Skills --}}
    <x-ui.card>
        <h2 id="section-skills" class="text-lg font-semibold text-ink">{{ __('Skills') }}</h2>
        <p class="text-sm text-slate mt-1">{{ __('Pick up to :max. Employers and CV screening software look for these words.', ['max' => $maxSkills]) }}</p>

        @if($user->skills->isEmpty())
            <p class="text-base text-slate mt-3">{{ __('No skills yet. Add at least three.') }}</p>
        @else
            <ul class="mt-3 flex flex-wrap gap-2" role="list" aria-labelledby="section-skills">
                @foreach($user->skills as $skill)
                    <li class="inline-flex items-center min-h-11 pl-4 pr-1 rounded-pills bg-primary-wash text-primary-dark text-base">
                        {{ $skill->name }}
                        <button type="button" wire:click="removeSkill({{ $skill->id }})" aria-label="{{ __('Remove :skill', ['skill' => $skill->name]) }}"
                            class="ml-1 min-h-11 min-w-11 inline-flex items-center justify-center rounded-pills hover:bg-canvas">
                            <svg aria-hidden="true" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                        </button>
                    </li>
                @endforeach
            </ul>
        @endif

        @if($user->skills->count() < $maxSkills)
            <div class="mt-4 space-y-3">
                <x-ui.input type="search" :label="__('Find a skill')" wire:model.live.debounce.300ms="skillSearch" :error="$errors->first('skillSearch')" autocomplete="off" maxlength="100" />
                <div wire:loading wire:target="skillSearch" class="w-full">
                    <x-ui.skeleton />
                </div>
                <div wire:loading.remove wire:target="skillSearch">
                    @if($suggestions->isEmpty())
                        <p class="text-base text-slate">
                            {{ trim($skillSearch) === '' ? __('No more suggestions.') : __('No skill matches ":term" in our list yet.', ['term' => $skillSearch]) }}
                        </p>
                    @else
                        <p class="text-sm text-slate mb-2">{{ trim($skillSearch) === '' ? __('Popular skills') : __('Matching skills') }}</p>
                        <ul class="flex flex-wrap gap-2" role="list">
                            @foreach($suggestions as $skill)
                                <li>
                                    <button type="button" wire:click="addSkill({{ $skill->id }})" aria-label="{{ __('Add :skill', ['skill' => $skill->name]) }}"
                                        class="inline-flex items-center gap-1 min-h-11 px-4 rounded-pills bg-canvas border border-line text-base text-ink hover:border-primary hover:text-primary-dark">
                                        <span aria-hidden="true">+</span> {{ $skill->name }}
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>
        @endif
    </x-ui.card>

    {{-- Add / edit sheet --}}
    <x-ui.sheet name="profile-entry" :title="$section ? $titles[$section] : __('Profile entry')">
        @if($section)
            <form wire:submit="save" novalidate class="space-y-4">
                @if($attempted && $errors->any())
                    <div role="alert" tabindex="-1" x-data x-init="$el.focus()" class="p-4 border border-danger/30 bg-danger/10 rounded-cards text-base text-ink">
                        <p class="font-semibold">{{ trans_choice('{1} There is 1 problem with this form|[2,*] There are :count problems with this form', count($errors->messages()), ['count' => count($errors->messages())]) }}</p>
                        <ul class="mt-2 list-disc pl-6 space-y-1">
                            @foreach($errors->messages() as $key => $messages)
                                <li>
                                    @if($key === 'form')
                                        {{ $messages[0] }}
                                    @else
                                        <a href="#{{ str_replace('.', '-', $key) }}" class="underline">{{ $messages[0] }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if($section === 'experience')
                    <x-ui.input id="form-title" :label="__('Job title')" wire:model.blur="form.title" :error="$errors->first('form.title')" maxlength="120" :hint="__('For example: Accounts Officer')" required />
                    <x-ui.input id="form-company" :label="__('Company')" wire:model.blur="form.company" :error="$errors->first('form.company')" maxlength="120" required />
                    <x-ui.input id="form-city" :label="__('City (optional)')" wire:model.blur="form.city" :error="$errors->first('form.city')" maxlength="100" />
                    <div class="grid grid-cols-2 gap-4">
                        <x-ui.input id="form-start_month" type="month" :label="__('Started')" wire:model.blur="form.start_month" :error="$errors->first('form.start_month')" :max="now()->format('Y-m')" required />
                        <x-ui.input id="form-end_month" type="month" :label="__('Ended')" wire:model.blur="form.end_month" :error="$errors->first('form.end_month')" :max="now()->format('Y-m')" :hint="__('Empty if you still work here.')" />
                    </div>
                    <x-ui.textarea id="form-description" :label="__('What you did (optional)')" rows="5" wire:model.blur="form.description" :error="$errors->first('form.description')" maxlength="2000"
                        :hint="__('One achievement per line, starting with a verb. For example: Cut month-end closing from 10 days to 6.')" />
                @elseif($section === 'education')
                    <x-ui.input id="form-degree" :label="__('Degree or qualification')" wire:model.blur="form.degree" :error="$errors->first('form.degree')" maxlength="150" :hint="__('For example: BS Computer Science, or Intermediate (FSc)')" required />
                    <x-ui.input id="form-institute" :label="__('School, college or university')" wire:model.blur="form.institute" :error="$errors->first('form.institute')" maxlength="150" required />
                    <x-ui.input id="form-field_of_study" :label="__('Field of study (optional)')" wire:model.blur="form.field_of_study" :error="$errors->first('form.field_of_study')" maxlength="150" />
                    <div class="grid grid-cols-2 gap-4">
                        <x-ui.input id="form-start_year" type="number" inputmode="numeric" :label="__('Start year')" wire:model.blur="form.start_year" :error="$errors->first('form.start_year')" min="1950" />
                        <x-ui.input id="form-end_year" type="number" inputmode="numeric" :label="__('End year')" wire:model.blur="form.end_year" :error="$errors->first('form.end_year')" min="1950" :hint="__('Expected year if still studying.')" />
                    </div>
                    <x-ui.input id="form-grade" :label="__('Grade (optional)')" wire:model.blur="form.grade" :error="$errors->first('form.grade')" maxlength="50" :hint="__('For example: 3.4 CGPA or A grade')" />
                @elseif($section === 'project')
                    <x-ui.input id="form-name" :label="__('Project name')" wire:model.blur="form.name" :error="$errors->first('form.name')" maxlength="120" required />
                    <x-ui.input id="form-url" type="url" inputmode="url" placeholder="https://" :label="__('Link (optional)')" wire:model.blur="form.url" :error="$errors->first('form.url')" />
                    <x-ui.textarea id="form-description" :label="__('What it is and your part in it (optional)')" rows="4" wire:model.blur="form.description" :error="$errors->first('form.description')" maxlength="1000" />
                @elseif($section === 'certification')
                    <x-ui.input id="form-name" :label="__('Certificate or course')" wire:model.blur="form.name" :error="$errors->first('form.name')" maxlength="150" required />
                    <x-ui.input id="form-issuer" :label="__('Issued by (optional)')" wire:model.blur="form.issuer" :error="$errors->first('form.issuer')" maxlength="150" />
                    <x-ui.input id="form-issued_month" type="month" :label="__('Issued (optional)')" wire:model.blur="form.issued_month" :error="$errors->first('form.issued_month')" :max="now()->format('Y-m')" />
                    <x-ui.input id="form-credential_url" type="url" inputmode="url" placeholder="https://" :label="__('Credential link (optional)')" wire:model.blur="form.credential_url" :error="$errors->first('form.credential_url')" />
                @elseif($section === 'language')
                    <x-ui.select id="form-language_id" :label="__('Language')" wire:model.blur="form.language_id" :error="$errors->first('form.language_id')" required>
                        <option value="">{{ __('Choose a language') }}</option>
                        @foreach($languages as $id => $languageName)
                            <option value="{{ $id }}">{{ $languageName }}</option>
                        @endforeach
                    </x-ui.select>
                    <fieldset class="space-y-2">
                        <legend class="text-sm font-semibold text-ink">{{ __('How well') }}</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach($levels as $value => $levelLabel)
                                <label class="flex items-center gap-3 px-4 min-h-11 rounded-controls border cursor-pointer {{ ($form['level'] ?? null) === $value ? 'border-primary bg-primary-wash' : 'border-line' }}">
                                    <input type="radio" name="level" value="{{ $value }}" wire:model.live="form.level" class="w-5 h-5 border-slate text-primary">
                                    <span class="text-base text-ink">{{ $levelLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endif

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-2">
                    <x-ui.button variant="outline" x-on:click="$dispatch('close-sheet', 'profile-entry')" class="w-full sm:w-auto">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit" class="w-full sm:w-auto" wire:loading.attr="disabled" wire:target="save">
                        <span wire:loading.remove wire:target="save">{{ __('Save') }}</span>
                        <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
                    </x-ui.button>
                </div>
            </form>
        @else
            <x-ui.skeleton :count="3" />
        @endif
    </x-ui.sheet>

    @php
        $deleteDescription = $deleting
            ? __('Remove ":entry" from your profile? This cannot be undone.', ['entry' => $deleting['label']])
            : __('This entry will be removed from your profile.');
    @endphp
    <x-ui.confirm-dialog
        name="entry-delete"
        :title="__('Remove this entry?')"
        :description="$deleteDescription"
        :confirmText="__('Remove')"
        onConfirm="delete"
    />
</div>
