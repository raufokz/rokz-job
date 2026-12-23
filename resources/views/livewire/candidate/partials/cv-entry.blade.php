{{-- One repeatable entry in the CV builder. Needs: $section, $i, $entry, $count, $levels, $languageNames. --}}
@php
    $key = "content.{$section}.{$i}";
    $icon = 'min-h-11 min-w-11 inline-flex items-center justify-center rounded-controls text-slate hover:text-ink hover:bg-wash disabled:opacity-40';
    $heading = match ($section) {
        'experience' => implode(', ', array_filter([$entry['title'], $entry['company']])),
        'education' => $entry['degree'],
        default => $entry['name'],
    } ?: __('New entry');
    $thisMonth = now()->format('Y-m');
@endphp
<div class="space-y-4">
    <div class="flex items-start justify-between gap-2">
        <h3 class="min-w-0 pt-2 text-base font-semibold text-ink break-words">{{ $heading }}</h3>
        <div class="flex shrink-0">
            @if($count > 1)
                <button type="button" class="{{ $icon }}" wire:click="moveEntry('{{ $section }}', {{ $i }}, -1)" @disabled($i === 0) aria-label="{{ __('Move :entry up', ['entry' => $heading]) }}">
                    <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m18 15-6-6-6 6"/></svg>
                </button>
                <button type="button" class="{{ $icon }}" wire:click="moveEntry('{{ $section }}', {{ $i }}, 1)" @disabled($i === $count - 1) aria-label="{{ __('Move :entry down', ['entry' => $heading]) }}">
                    <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="m6 9 6 6 6-6"/></svg>
                </button>
            @endif
            <button type="button" class="{{ $icon }}" wire:click="askRemove('{{ $section }}', {{ $i }})" aria-label="{{ __('Remove :entry', ['entry' => $heading]) }}">
                <svg aria-hidden="true" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14"/></svg>
            </button>
        </div>
    </div>

    @switch($section)
        @case('experience')
            <x-ui.input :id="$key.'.title'" :label="__('Job title')" wire:model.blur="{{ $key }}.title" :error="$errors->first($key.'.title')" maxlength="120" :placeholder="__('Accounts Officer')" />
            <x-ui.input :id="$key.'.company'" :label="__('Company')" wire:model.blur="{{ $key }}.company" :error="$errors->first($key.'.company')" maxlength="120" />
            <x-ui.input :id="$key.'.city'" :label="__('City (optional)')" wire:model.blur="{{ $key }}.city" :error="$errors->first($key.'.city')" maxlength="100" />
            <div class="grid sm:grid-cols-2 gap-4">
                <x-ui.input :id="$key.'.start_month'" type="month" :label="__('Started')" wire:model.blur="{{ $key }}.start_month" :error="$errors->first($key.'.start_month')" :max="$thisMonth" />
                <x-ui.input :id="$key.'.end_month'" type="month" :label="__('Ended')" wire:model.blur="{{ $key }}.end_month" :error="$errors->first($key.'.end_month')" :max="$thisMonth" :hint="__('Empty if you still work here.')" />
            </div>
            <x-ui.textarea :id="$key.'.description'" :label="__('What you did')" rows="5" wire:model.blur="{{ $key }}.description" :error="$errors->first($key.'.description')" maxlength="2000"
                :hint="__('One achievement per line, starting with a verb. For example: Cut month-end closing from 10 days to 6.')" />
            @break
        @case('education')
            <x-ui.input :id="$key.'.degree'" :label="__('Degree or qualification')" wire:model.blur="{{ $key }}.degree" :error="$errors->first($key.'.degree')" maxlength="150" :placeholder="__('BS Computer Science')" />
            <x-ui.input :id="$key.'.institute'" :label="__('School, college or university')" wire:model.blur="{{ $key }}.institute" :error="$errors->first($key.'.institute')" maxlength="150" />
            <x-ui.input :id="$key.'.field_of_study'" :label="__('Field of study (optional)')" wire:model.blur="{{ $key }}.field_of_study" :error="$errors->first($key.'.field_of_study')" maxlength="150" />
            <div class="grid grid-cols-2 gap-4">
                <x-ui.input :id="$key.'.start_year'" inputmode="numeric" maxlength="4" :label="__('Start year')" wire:model.blur="{{ $key }}.start_year" :error="$errors->first($key.'.start_year')" />
                <x-ui.input :id="$key.'.end_year'" inputmode="numeric" maxlength="4" :label="__('End year')" wire:model.blur="{{ $key }}.end_year" :error="$errors->first($key.'.end_year')" :hint="__('Expected year if still studying.')" />
            </div>
            <x-ui.input :id="$key.'.grade'" :label="__('Grade (optional)')" wire:model.blur="{{ $key }}.grade" :error="$errors->first($key.'.grade')" maxlength="50" :placeholder="__('3.4 CGPA')" />
            @break
        @case('projects')
            <x-ui.input :id="$key.'.name'" :label="__('Project name')" wire:model.blur="{{ $key }}.name" :error="$errors->first($key.'.name')" maxlength="120" />
            <x-ui.input :id="$key.'.url'" type="url" inputmode="url" placeholder="https://" :label="__('Link (optional)')" wire:model.blur="{{ $key }}.url" :error="$errors->first($key.'.url')" />
            <x-ui.textarea :id="$key.'.description'" :label="__('What it is and your part in it')" rows="4" wire:model.blur="{{ $key }}.description" :error="$errors->first($key.'.description')" maxlength="1000" />
            @break
        @case('certifications')
            <x-ui.input :id="$key.'.name'" :label="__('Certificate or course')" wire:model.blur="{{ $key }}.name" :error="$errors->first($key.'.name')" maxlength="150" />
            <x-ui.input :id="$key.'.issuer'" :label="__('Issued by (optional)')" wire:model.blur="{{ $key }}.issuer" :error="$errors->first($key.'.issuer')" maxlength="150" />
            <x-ui.input :id="$key.'.issued_month'" type="month" :label="__('Issued (optional)')" wire:model.blur="{{ $key }}.issued_month" :error="$errors->first($key.'.issued_month')" :max="$thisMonth" />
            <x-ui.input :id="$key.'.credential_url'" type="url" inputmode="url" placeholder="https://" :label="__('Credential link (optional)')" wire:model.blur="{{ $key }}.credential_url" :error="$errors->first($key.'.credential_url')" />
            @break
        @case('languages')
            <div class="grid sm:grid-cols-2 gap-4">
                <x-ui.select :id="$key.'.name'" :label="__('Language')" wire:model.change="{{ $key }}.name" :error="$errors->first($key.'.name')">
                    <option value="">{{ __('Choose a language') }}</option>
                    @foreach($languageNames as $name)
                        <option value="{{ $name }}">{{ $name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.select :id="$key.'.level'" :label="__('How well')" wire:model.change="{{ $key }}.level" :error="$errors->first($key.'.level')">
                    @foreach($levels as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </x-ui.select>
            </div>
            @break
    @endswitch
</div>
