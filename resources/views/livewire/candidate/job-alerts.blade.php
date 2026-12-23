<div class="space-y-6 max-w-3xl">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 id="alerts-heading" tabindex="-1" class="text-2xl font-bold text-ink">{{ __('Job alerts') }}</h1>
            <p class="text-base text-slate mt-1">{{ __('New jobs that match your search, by email. One email a day at most.') }}</p>
        </div>
        @if(! $open && ! $full && $alerts->isNotEmpty())
            <x-ui.button wire:click="add" class="w-full sm:w-auto shrink-0">{{ __('Add an alert') }}</x-ui.button>
        @endif
    </div>

    @if($status)
        <x-ui.alert type="success" wire:key="status-{{ md5($status) }}">{{ $status }}</x-ui.alert>
    @endif
    @if(! $verified)
        <x-ui.alert type="warning" :title="__('Confirm your email to get alerts')">
            <a href="{{ route('verification.notice') }}" class="inline-flex items-center min-h-11 underline">{{ __('Send me the link again') }}</a>
        </x-ui.alert>
    @endif
    @if(! $emailsOn)
        <x-ui.alert type="warning" :title="__('Job alert emails are off')">
            <p>{{ __('You unsubscribed, so none of your alerts are being sent.') }}</p>
            <x-ui.button variant="outline" size="sm" class="mt-2" wire:click="turnOnEmails">{{ __('Turn emails on') }}</x-ui.button>
        </x-ui.alert>
    @endif
    @if($full)
        <x-ui.alert type="info">{{ __('You have :max job alerts, the most you can keep. Delete one to add another.', ['max' => $alerts->count()]) }}</x-ui.alert>
    @endif

    <x-ui.request-error />

    {{-- Focus follows the form: into it when it opens, back to the heading when it closes. --}}
    <div x-data x-on:alert-form-opened.window="$nextTick(() => { const f = document.getElementById('form.keywords'); f?.scrollIntoView({ block: 'center' }); f?.focus() })"
         x-on:alert-form-closed.window="$nextTick(() => document.getElementById('alerts-heading').focus())">
        @if($open)
            <x-ui.card :title="$editing ? __('Change alert') : __('New alert')">
                <form wire:submit="save" novalidate class="space-y-4">
                    <x-ui.error-summary :show="$attempted" :fields="array_fill_keys($errors->keys(), '')" />
                    @if($dropped)
                        <x-ui.alert type="info">{{ __('Some filters from your search, such as education or date posted, cannot be part of an alert. The rest is filled in below.') }}</x-ui.alert>
                    @endif

                    <x-ui.input :label="__('Job title or keyword')" wire:model.blur="form.keywords" :error="$errors->first('form.keywords')" maxlength="100" autocomplete="off" :placeholder="__('Accountant')" />
                    <div class="grid sm:grid-cols-2 gap-4">
                        @foreach([
                            ['city_id', __('City'), __('Any city'), $cities],
                            ['job_category_id', __('Category'), __('Any category'), $categories],
                            ['job_type_id', __('Job type'), __('Any type'), $types],
                            ['experience_level_id', __('Experience'), __('Any level'), $levels],
                        ] as [$field, $label, $any, $options])
                            <x-ui.select :label="$label" wire:model.change="form.{{ $field }}" id="form.{{ $field }}" :error="$errors->first('form.'.$field)">
                                <option value="">{{ $any }}</option>
                                @foreach($options as $id => $name)
                                    <option value="{{ $id }}">{{ $name }}</option>
                                @endforeach
                            </x-ui.select>
                        @endforeach
                    </div>
                    <x-ui.input :label="__('Lowest pay a month, in PKR (optional)')" wire:model.blur="form.salary_min" :error="$errors->first('form.salary_min')" inputmode="numeric" maxlength="9" :hint="__('Leaves out jobs that do not show their pay.')" />
                    <label class="flex items-center gap-3 min-h-11 text-base text-ink">
                        <input type="checkbox" wire:model="form.is_remote" class="w-5 h-5 rounded border-slate text-primary">
                        {{ __('Remote jobs only') }}
                    </label>

                    <fieldset>
                        <legend class="text-sm font-semibold text-ink">{{ __('How often') }}</legend>
                        <div class="mt-2 grid gap-3 sm:grid-cols-2">
                            @foreach($frequencies as $option)
                                <label class="flex items-start gap-3 p-4 bg-canvas rounded-cards border cursor-pointer border-line has-checked:border-primary has-checked:bg-primary-wash">
                                    <input type="radio" name="frequency" value="{{ $option->value }}" wire:model="form.frequency" class="mt-1 w-5 h-5 shrink-0 border-slate text-primary">
                                    <span>
                                        <span class="block text-base font-semibold text-ink">{{ $option->label() }}</span>
                                        <span class="block text-sm text-slate">{{ $option->hint() }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    <div class="sticky bottom-0 -mx-4 px-4 py-3 bg-canvas border-t border-line flex gap-3 sm:static sm:mx-0 sm:px-0 sm:border-0">
                        <x-ui.button variant="secondary" wire:click="cancel">{{ __('Cancel') }}</x-ui.button>
                        <x-ui.button type="submit" class="flex-1 sm:flex-none" wire:loading.attr="disabled" wire:target="save">
                            <span wire:loading.remove wire:target="save">{{ __('Save alert') }}</span>
                            <span wire:loading wire:target="save">{{ __('Saving…') }}</span>
                        </x-ui.button>
                    </div>
                </form>
            </x-ui.card>
        @endif
    </div>

    <div wire:loading.delay wire:target="setActive, delete">
        <x-ui.skeleton type="card" :count="2" />
    </div>
    <div wire:loading.remove.delay wire:target="setActive, delete">
        @if($alerts->isEmpty())
            @unless($open)
                <x-ui.empty-state :title="__('No job alerts yet')" :description="__('Tell us what you are looking for and we email you when a new job matches.')" icon="inbox">
                    <x-ui.button wire:click="add">{{ __('Add an alert') }}</x-ui.button>
                </x-ui.empty-state>
            @endunless
        @else
            <ul class="space-y-4" role="list">
                @foreach($alerts as $alert)
                    <li wire:key="alert-{{ $alert->id }}">
                        <x-ui.card>
                            <div class="flex items-start justify-between gap-3">
                                <h2 class="min-w-0 text-lg font-semibold text-ink break-words">{{ $alert->name }}</h2>
                                <x-ui.badge :variant="$alert->is_active ? 'primary' : 'neutral'" size="sm" class="shrink-0">{{ $alert->is_active ? $alert->frequency->label() : __('Paused') }}</x-ui.badge>
                            </div>
                            <p class="mt-1 text-base text-slate">
                                @if($counts[$alert->id] > 0)
                                    <a href="{{ route('jobs.index', $alert->filters()->toQuery()) }}" class="inline-flex items-center min-h-11 text-primary-dark underline">{{ trans_choice('{1} See 1 job open now|[2,*] See :count jobs open now', $counts[$alert->id], ['count' => number_format($counts[$alert->id])]) }}</a>
                                @else
                                    {{ __('No matching job is open right now.') }}
                                @endif
                            </p>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <x-ui.button size="sm" variant="outline" wire:click="edit({{ $alert->id }})" aria-label="{{ __('Change :name', ['name' => $alert->name]) }}">{{ __('Change') }}</x-ui.button>
                                @if($alert->is_active)
                                    <x-ui.button size="sm" variant="ghost" wire:click="setActive({{ $alert->id }}, false)" aria-label="{{ __('Pause :name', ['name' => $alert->name]) }}">{{ __('Pause') }}</x-ui.button>
                                @else
                                    <x-ui.button size="sm" variant="ghost" wire:click="setActive({{ $alert->id }}, true)" aria-label="{{ __('Resume :name', ['name' => $alert->name]) }}">{{ __('Resume') }}</x-ui.button>
                                @endif
                                <x-ui.button size="sm" variant="ghost" wire:click="askDelete({{ $alert->id }})" aria-label="{{ __('Delete :name', ['name' => $alert->name]) }}">{{ __('Delete') }}</x-ui.button>
                            </div>
                        </x-ui.card>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <x-ui.confirm-dialog name="alert-delete" :title="__('Delete this alert?')" :confirmText="__('Delete')" onConfirm="delete"
        :description="__('You will stop getting emails about new jobs for “:name”. To stop for a while, pause it instead.', ['name' => $deletingName ?? ''])" />
</div>
