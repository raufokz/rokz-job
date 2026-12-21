{{-- The 11 filters minus the keyword. Included twice (sidebar, mobile sheet), so every id takes $p. --}}
@php($posted = \App\Livewire\Public\JobsIndex::postedOptions())
<div class="space-y-6">
    <x-ui.select :id="$p.'city'" wire:model.live="city" :label="__('City')">
        <option value="">{{ __('Any city') }}</option>
        @foreach($cities as $option)
            <option value="{{ $option->slug }}">{{ $option->name }}</option>
        @endforeach
    </x-ui.select>

    <x-ui.select :id="$p.'category'" wire:model.live="category" :label="__('Category')">
        <option value="">{{ __('Any category') }}</option>
        @foreach($categories as $option)
            <option value="{{ $option->slug }}">{{ $option->name }}</option>
        @endforeach
    </x-ui.select>

    <x-ui.select :id="$p.'type'" wire:model.live="type" :label="__('Job type')">
        <option value="">{{ __('Any job type') }}</option>
        @foreach($types as $option)
            <option value="{{ $option->slug }}">{{ $option->name }}</option>
        @endforeach
    </x-ui.select>

    <fieldset class="space-y-2">
        <legend class="text-sm font-semibold text-ink">{{ __('Work mode') }}</legend>
        <div class="space-y-1">
            <label class="flex items-center gap-3 min-h-11 text-base text-ink">
                <input type="radio" value="" wire:model.live="mode" name="{{ $p }}mode" class="w-5 h-5 border-slate text-primary">
                {{ __('Any') }}
            </label>
            @foreach(\App\Livewire\Public\JobsIndex::modeOptions() as $value => $label)
                <label class="flex items-center gap-3 min-h-11 text-base text-ink">
                    <input type="radio" value="{{ $value }}" wire:model.live="mode" name="{{ $p }}mode" class="w-5 h-5 border-slate text-primary">
                    {{ $label }}
                </label>
            @endforeach
        </div>
    </fieldset>

    <x-ui.select :id="$p.'level'" wire:model.live="level" :label="__('Experience level')">
        <option value="">{{ __('Any level') }}</option>
        @foreach($levels as $option)
            <option value="{{ $option->slug }}">{{ $option->name }}</option>
        @endforeach
    </x-ui.select>

    <x-ui.select :id="$p.'education'" wire:model.live="education" :label="__('Education')">
        <option value="">{{ __('Any education') }}</option>
        @foreach($educations as $option)
            <option value="{{ $option->slug }}">{{ $option->name }}</option>
        @endforeach
    </x-ui.select>

    <x-ui.select :id="$p.'salary'" wire:model.live="salaryMin" :label="__('Minimum pay')" :hint="__('PKR a month. Jobs that hide their pay are left out.')">
        <option value="">{{ __('Any pay') }}</option>
        @foreach([50_000, 100_000, 150_000, 200_000, 300_000, 500_000] as $amount)
            <option value="{{ $amount }}">{{ __('PKR :amount+', ['amount' => number_format($amount)]) }}</option>
        @endforeach
    </x-ui.select>

    <x-ui.select :id="$p.'posted'" wire:model.live="posted" :label="__('Date posted')">
        <option value="">{{ __('Any time') }}</option>
        @foreach($posted as $value => $label)
            <option value="{{ $value }}">{{ $label }}</option>
        @endforeach
    </x-ui.select>

    <fieldset class="space-y-1">
        <legend class="sr-only">{{ __('More filters') }}</legend>
        <label class="flex items-center gap-3 min-h-11 text-base text-ink">
            <input type="checkbox" wire:model.live="verified" class="w-5 h-5 rounded border-slate text-primary">
            {{ __('Verified companies only') }}
        </label>
        <label class="flex items-center gap-3 min-h-11 text-base text-ink">
            <input type="checkbox" wire:model.live="withSalary" class="w-5 h-5 rounded border-slate text-primary">
            {{ __('Salary shown only') }}
        </label>
        <label class="flex items-center gap-3 min-h-11 text-base text-ink">
            <input type="checkbox" wire:model.live="government" class="w-5 h-5 rounded border-slate text-primary">
            {{ __('Government jobs only') }}
        </label>
    </fieldset>
</div>
