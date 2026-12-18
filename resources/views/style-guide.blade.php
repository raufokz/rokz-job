<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('Style guide') }} — ROKZ</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-full">
<main class="max-w-5xl mx-auto px-4 py-8 space-y-12">
    <header class="border-b border-line pb-6">
        <h1 class="text-3xl font-bold">{{ __('ROKZ style guide') }}</h1>
        <p class="text-base text-slate mt-2">{{ __('Every x-ui component, and the four states each data view must handle. Local only.') }}</p>
    </header>

    {{-- Tokens --}}
    <section class="space-y-4" aria-labelledby="sg-tokens">
        <h2 id="sg-tokens" class="text-xl font-bold">{{ __('Colour tokens') }}</h2>
        <ul class="grid grid-cols-2 sm:grid-cols-4 gap-3">
            @foreach(['ink' => 'bg-ink', 'slate' => 'bg-slate', 'mute' => 'bg-mute', 'line' => 'bg-line', 'canvas' => 'bg-canvas', 'wash' => 'bg-wash', 'primary' => 'bg-primary', 'primary-dark' => 'bg-primary-dark', 'primary-wash' => 'bg-primary-wash', 'success' => 'bg-success', 'warn' => 'bg-warn', 'danger' => 'bg-danger', 'accent' => 'bg-accent'] as $name => $class)
                <li class="bg-canvas border border-line rounded-cards p-2">
                    <div class="{{ $class }} h-12 rounded-controls border border-line"></div>
                    <p class="text-sm font-medium mt-2">{{ $name }}</p>
                </li>
            @endforeach
        </ul>
    </section>

    {{-- Buttons --}}
    <section class="space-y-4" aria-labelledby="sg-buttons">
        <h2 id="sg-buttons" class="text-xl font-bold">x-ui.button</h2>
        <x-ui.card>
            <div class="flex flex-wrap gap-3">
                <x-ui.button>{{ __('Primary') }}</x-ui.button>
                <x-ui.button variant="secondary">{{ __('Secondary') }}</x-ui.button>
                <x-ui.button variant="outline">{{ __('Outline') }}</x-ui.button>
                <x-ui.button variant="ghost">{{ __('Ghost') }}</x-ui.button>
                <x-ui.button variant="danger">{{ __('Danger') }}</x-ui.button>
                <x-ui.button disabled>{{ __('Disabled') }}</x-ui.button>
                <x-ui.button href="#sg-buttons" variant="outline">{{ __('As a link') }}</x-ui.button>
            </div>
            <div class="flex flex-wrap items-center gap-3 mt-4">
                <x-ui.button size="sm">{{ __('Small') }}</x-ui.button>
                <x-ui.button>{{ __('Medium') }}</x-ui.button>
                <x-ui.button size="lg">{{ __('Large') }}</x-ui.button>
            </div>
        </x-ui.card>
    </section>

    {{-- Form controls --}}
    <section class="space-y-4" aria-labelledby="sg-forms">
        <h2 id="sg-forms" class="text-xl font-bold">x-ui.input · x-ui.select · x-ui.textarea</h2>
        <x-ui.card>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <x-ui.input id="sg-input" :label="__('Full name')" :hint="__('As it appears on your CV.')" />
                <x-ui.input id="sg-input-error" :label="__('Email')" type="email" :error="__('Enter a valid email address.')" />
                <x-ui.select id="sg-select" :label="__('City')">
                    <option>Lahore</option>
                    <option>Karachi</option>
                </x-ui.select>
                <x-ui.textarea id="sg-textarea" :label="__('Summary')" :hint="__('Two or three sentences.')" />
            </div>
        </x-ui.card>
    </section>

    {{-- Badges --}}
    <section class="space-y-4" aria-labelledby="sg-badges">
        <h2 id="sg-badges" class="text-xl font-bold">x-ui.badge</h2>
        <x-ui.card>
            <div class="flex flex-wrap gap-2">
                <x-ui.badge>{{ __('Neutral') }}</x-ui.badge>
                <x-ui.badge variant="primary">{{ __('Primary') }}</x-ui.badge>
                <x-ui.badge variant="success">{{ __('Success') }}</x-ui.badge>
                <x-ui.badge variant="warn">{{ __('Warning') }}</x-ui.badge>
                <x-ui.badge variant="danger">{{ __('Danger') }}</x-ui.badge>
                <x-ui.badge variant="accent">{{ __('Accent') }}</x-ui.badge>
            </div>
        </x-ui.card>
    </section>

    {{-- Alerts --}}
    <section class="space-y-4" aria-labelledby="sg-alerts">
        <h2 id="sg-alerts" class="text-xl font-bold">x-ui.alert</h2>
        <div class="space-y-3">
            <x-ui.alert :title="__('Information')">{{ __('A neutral notice.') }}</x-ui.alert>
            <x-ui.alert type="success" :title="__('Saved')">{{ __('Your CV was saved.') }}</x-ui.alert>
            <x-ui.alert type="warning" :title="__('Check this')">{{ __('Your company domain is not verified.') }}</x-ui.alert>
            <x-ui.alert type="danger" :title="__('Something went wrong')" dismissible>{{ __('We could not save your changes.') }}</x-ui.alert>
        </div>
    </section>

    {{-- Stat --}}
    <section class="space-y-4" aria-labelledby="sg-stat">
        <h2 id="sg-stat" class="text-xl font-bold">x-ui.stat</h2>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <x-ui.stat :label="__('Sample up')" value="12" trend="+3" trendDirection="up" />
            <x-ui.stat :label="__('Sample down')" value="4" trend="-1" trendDirection="down" />
            <x-ui.stat :label="__('Sample, no trend')" value="0" />
        </div>
    </section>

    {{-- Job card --}}
    <section class="space-y-4" aria-labelledby="sg-job-card">
        <h2 id="sg-job-card" class="text-xl font-bold">x-ui.job-card</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-ui.job-card :job="$sampleJob" featured />
            <x-ui.job-card :job="$sampleJob" />
        </div>
    </section>

    {{-- Pagination --}}
    <section class="space-y-4" aria-labelledby="sg-pagination">
        <h2 id="sg-pagination" class="text-xl font-bold">x-ui.pagination</h2>
        <x-ui.card>
            <x-ui.pagination :paginator="$paginator" />
        </x-ui.card>
    </section>

    {{-- The four states --}}
    <section class="space-y-4" aria-labelledby="sg-states">
        <h2 id="sg-states" class="text-xl font-bold">{{ __('The four states of a data view') }}</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-ui.card :title="__('Loading')" :subtitle="__('x-ui.skeleton, never a spinner')">
                <x-ui.skeleton type="table-row" :count="3" />
            </x-ui.card>

            <x-ui.card :title="__('Empty')" :subtitle="__('x-ui.empty-state: icon, one line, one action')">
                <x-ui.empty-state
                    :title="__('No saved jobs')"
                    :description="__('Save a job to come back to it later.')"
                    icon="briefcase"
                    actionUrl="#sg-states"
                    :actionLabel="__('Find jobs')"
                />
            </x-ui.card>

            <x-ui.card :title="__('Error')" :subtitle="__('What happened, what to do, retry')">
                <x-ui.alert type="danger" :title="__('We could not load your applications')">
                    <p>{{ __('Check your connection and try again.') }}</p>
                    <x-ui.button variant="outline" size="sm" class="mt-3">{{ __('Retry') }}</x-ui.button>
                </x-ui.alert>
            </x-ui.card>

            <x-ui.card :title="__('Success')" :subtitle="__('The data itself')">
                <x-ui.job-card :job="$sampleJob" />
            </x-ui.card>
        </div>
    </section>

    {{-- Overlays --}}
    <section class="space-y-4" aria-labelledby="sg-overlays">
        <h2 id="sg-overlays" class="text-xl font-bold">x-ui.modal · x-ui.sheet · x-ui.confirm-dialog</h2>
        <x-ui.card>
            <div class="flex flex-wrap gap-3">
                <x-ui.button variant="outline" x-data x-on:click="$dispatch('open-modal', 'sg-modal')">{{ __('Open modal') }}</x-ui.button>
                <x-ui.button variant="outline" x-data x-on:click="$dispatch('open-sheet', 'sg-sheet')">{{ __('Open sheet') }}</x-ui.button>
                <x-ui.button variant="danger" x-data x-on:click="$dispatch('open-modal', 'sg-confirm')">{{ __('Close a job') }}</x-ui.button>
            </div>
        </x-ui.card>

        <x-ui.modal name="sg-modal" :title="__('Modal')">
            <p>{{ __('Focus stays inside until you close it with Escape or the close button.') }}</p>
        </x-ui.modal>

        <x-ui.sheet name="sg-sheet" :title="__('Sheet')">
            <p>{{ __('Used for filters on a phone.') }}</p>
        </x-ui.sheet>

        <x-ui.confirm-dialog
            name="sg-confirm"
            :title="__('Close this job?')"
            :description="__('42 applicants will no longer be able to apply.')"
            :confirmText="__('Close job')"
        />
    </section>
</main>
@livewireScripts
</body>
</html>
