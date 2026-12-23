@php
    $full = $resumes->count() >= $max;
    $busy = 'makeDefault, delete, rename';
    $deleteDescription = match (true) {
        $deleting === null => __('This CV will be removed from your list.'),
        $deleting->applications_count > 0 => trans_choice(
            '{1} Delete ":title"? You sent it with :count application. That employer keeps the copy you sent, but you can no longer use it to apply.|[2,*] Delete ":title"? You sent it with :count applications. Those employers keep the copy you sent, but you can no longer use it to apply.',
            $deleting->applications_count,
            ['title' => $deleting->title],
        ),
        default => __('Delete ":title"? It is erased and cannot be recovered.', ['title' => $deleting->title]),
    };
@endphp

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-ink">{{ __('My CVs') }}</h1>
            <p class="text-base text-slate mt-1">{{ __('Never public. A company can open a CV only after you send it with an application.') }}</p>
        </div>
        @unless($full)
            <x-ui.button :href="route('candidate.resumes.create')" class="w-full sm:w-auto shrink-0">{{ __('Build a CV') }}</x-ui.button>
        @endunless
    </div>

    @if($status)
        <x-ui.alert type="success">{{ $status }}</x-ui.alert>
    @endif

    <x-ui.request-error />

    @if($full)
        <x-ui.alert type="info">{{ __('You have :max CVs, the most you can keep. Delete one to add another.', ['max' => $max]) }}</x-ui.alert>
    @else
        @include('livewire.candidate.partials.cv-upload')
    @endif

    <div wire:loading.delay wire:target="{{ $busy }}" class="w-full">
        <x-ui.skeleton type="card" :count="max(1, min(3, $resumes->count()))" />
    </div>

    <div wire:loading.remove.delay wire:target="{{ $busy }}">
        @if($resumes->isEmpty())
            <x-ui.empty-state
                :title="__('No CVs yet')"
                :description="__('Build one here for free, or upload your own, to have it ready when you apply.')"
                icon="document"
            >
                <x-ui.button :href="route('candidate.resumes.create')">{{ __('Build a CV') }}</x-ui.button>
            </x-ui.empty-state>
        @else
            <ul class="space-y-4" role="list">
                @foreach($resumes as $resume)
                    @php
                        $built = $resume->type === \App\Enums\ResumeType::BUILT;
                        $ready = $resume->isReady();
                    @endphp
                    <li wire:key="cv-{{ $resume->id }}">
                        <x-ui.card>
                            <div class="flex flex-wrap items-start justify-between gap-2">
                                <h2 class="min-w-0 text-lg font-semibold text-ink break-words">{{ $resume->title }}</h2>
                                <span class="flex flex-wrap gap-2">
                                    @if($ready && $resume->ats_score !== null)
                                        <x-ui.badge :variant="$resume->ats_score >= 80 ? 'success' : 'neutral'" size="sm">{{ __('ATS score :score', ['score' => $resume->ats_score]) }}</x-ui.badge>
                                    @endif
                                    @if($built && ! $ready)
                                        <x-ui.badge variant="warn" size="sm">{{ __('Not finished') }}</x-ui.badge>
                                    @endif
                                    @if($resume->is_default)
                                        <x-ui.badge variant="primary" size="sm">{{ __('Default') }}</x-ui.badge>
                                    @endif
                                </span>
                            </div>
                            <p class="mt-1 text-sm text-slate">
                                @if($built)
                                    {{ __('Built on ROKZ') }} · {{ $resume->template_key->label() }} ·
                                @elseif($resume->file_path)
                                    {{ strtoupper(pathinfo($resume->file_path, PATHINFO_EXTENSION)) }} · {{ Number::fileSize((int) $resume->file_size) }} ·
                                @endif
                                {{ __('Added :time', ['time' => $resume->created_at->diffForHumans()]) }}
                                @if($resume->applications_count > 0)
                                    · {{ trans_choice('{1} Sent with :count application|[2,*] Sent with :count applications', $resume->applications_count) }}
                                @endif
                            </p>

                            <div class="mt-4 flex flex-wrap gap-2">
                                @if($built)
                                    <x-ui.button size="sm" variant="outline" :href="route('candidate.resumes.edit', $resume->id)" aria-label="{{ __('Edit :title', ['title' => $resume->title]) }}">{{ $ready ? __('Edit') : __('Finish it') }}</x-ui.button>
                                @endif
                                @if($ready)
                                    <x-ui.button size="sm" variant="outline" wire:click="download({{ $resume->id }})" aria-label="{{ __('Download :title', ['title' => $resume->title]) }}">{{ __('Download') }}</x-ui.button>
                                @endif
                                @unless($resume->is_default)
                                    <x-ui.button size="sm" variant="outline" wire:click="makeDefault({{ $resume->id }})" aria-label="{{ __('Make :title the default CV', ['title' => $resume->title]) }}">{{ __('Make default') }}</x-ui.button>
                                @endunless
                                <x-ui.button size="sm" variant="ghost" wire:click="startRename({{ $resume->id }})" aria-label="{{ __('Rename :title', ['title' => $resume->title]) }}">{{ __('Rename') }}</x-ui.button>
                                <x-ui.button size="sm" variant="ghost" wire:click="confirmDelete({{ $resume->id }})" aria-label="{{ __('Delete :title', ['title' => $resume->title]) }}">{{ __('Delete') }}</x-ui.button>
                            </div>
                        </x-ui.card>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <x-ui.modal name="cv-rename" :title="__('Rename CV')" maxWidth="md">
        <form wire:submit="rename" novalidate class="space-y-6">
            <x-ui.input id="cv-title" :label="__('Name')" wire:model.blur="title" :error="$errors->first('title')" :hint="__('Employers may see this name when you apply.')" maxlength="100" autocomplete="off" />
            <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3">
                <x-ui.button variant="secondary" x-on:click="$dispatch('close-modal', 'cv-rename')">{{ __('Cancel') }}</x-ui.button>
                <x-ui.button type="submit" wire:loading.attr="disabled" wire:target="rename">{{ __('Save') }}</x-ui.button>
            </div>
        </form>
    </x-ui.modal>

    <x-ui.confirm-dialog
        name="cv-delete"
        :title="__('Delete this CV?')"
        :description="$deleteDescription"
        :confirmText="__('Delete')"
        onConfirm="delete"
    />
</div>
