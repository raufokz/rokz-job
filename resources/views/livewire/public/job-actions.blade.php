<div class="space-y-3">
    @if($status)
        <x-ui.alert type="success">{{ $status }}</x-ui.alert>
    @endif

    <div class="flex flex-wrap gap-2">
        @if($canSave && $job->isLive())
            @auth
                <x-ui.button variant="outline" size="sm" wire:click="toggleSave" wire:loading.attr="disabled" aria-pressed="{{ $saved ? 'true' : 'false' }}">
                    {{ $saved ? __('Saved') : __('Save job') }}
                </x-ui.button>
            @else
                <x-ui.button variant="outline" size="sm" :href="route('jobs.sign-in', $job->slug)">{{ __('Sign in to save') }}</x-ui.button>
            @endauth
        @endif

        @unless($ownCompany)
            @auth
                @if($reported)
                    <span class="inline-flex items-center min-h-11 text-sm text-slate">{{ __('Reported') }}</span>
                @else
                    <x-ui.button variant="ghost" size="sm" x-data x-on:click="$dispatch('open-modal', 'report-job')">{{ __('Report this job') }}</x-ui.button>
                @endif
            @else
                <x-ui.button variant="ghost" size="sm" :href="route('jobs.sign-in', $job->slug)">{{ __('Sign in to report') }}</x-ui.button>
            @endauth
        @endunless
    </div>

    @auth
        <x-ui.modal name="report-job" :title="__('Report this job')">
            <form wire:submit="report" class="space-y-4" novalidate>
                <x-ui.error-summary :fields="['reason' => __('What is wrong?'), 'description' => __('Details')]" />

                <p class="text-base text-slate">{{ __('Moderators check every report. The employer is not told who reported the job.') }}</p>

                <fieldset class="space-y-2" @error('reason') aria-describedby="report-reason-error" @enderror>
                    <legend class="text-sm font-semibold text-ink">{{ __('What is wrong?') }}</legend>
                    @foreach($reasons as $value => $label)
                        <label class="flex items-center gap-3 min-h-11 text-base text-ink">
                            <input type="radio" id="{{ $loop->first ? 'reason' : 'reason-'.$value }}" name="report-reason" value="{{ $value }}" wire:model.blur="reason" class="w-5 h-5 border-slate text-primary">
                            {{ $label }}
                        </label>
                    @endforeach
                    @error('reason')
                        <p id="report-reason-error" class="text-sm text-danger">{{ $message }}</p>
                    @enderror
                </fieldset>

                <x-ui.textarea id="description" wire:model.blur="description" rows="4" maxlength="1000"
                    :label="__('Details')" :hint="__('Required for “Something else”. At least 10 characters.')" :error="$errors->first('description')" />

                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-2">
                    <x-ui.button variant="outline" x-on:click="$dispatch('close-modal', 'report-job')">{{ __('Cancel') }}</x-ui.button>
                    <x-ui.button type="submit" wire:loading.attr="disabled">{{ __('Send report') }}</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    @endauth
</div>
