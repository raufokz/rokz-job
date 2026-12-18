{{-- Empty state: icon + one-line explanation + one call to action. --}}
@props([
    'title',
    'description',
    'icon' => 'inbox', // inbox, briefcase, document, users, alert
    'actionUrl' => null,
    'actionLabel' => null,
])

@php
$paths = [
    'briefcase' => 'M20 7h-4V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v2H4a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2ZM10 5h4v2h-4V5Z',
    'document' => 'M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Zm0 0v5h5M9 13h6M9 17h6',
    'users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Zm13 10v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75',
    'alert' => 'M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z',
    'inbox' => 'M22 12h-6l-2 3h-4l-2-3H2m3.45-6.89L2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11Z',
];
@endphp

<div {{ $attributes->merge(['class' => 'text-center py-12 px-4 bg-canvas border border-line border-dashed rounded-cards']) }}>
    <div aria-hidden="true" class="w-12 h-12 mx-auto mb-4 rounded-pills bg-wash flex items-center justify-center text-slate">
        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
            <path d="{{ $paths[$icon] ?? $paths['inbox'] }}"/>
        </svg>
    </div>

    <h3 class="text-lg font-semibold text-ink">{{ $title }}</h3>
    <p class="mt-2 text-base text-slate max-w-md mx-auto">{{ $description }}</p>

    @if($actionUrl && $actionLabel)
        <div class="mt-6">
            <x-ui.button :href="$actionUrl">{{ $actionLabel }}</x-ui.button>
        </div>
    @elseif($slot->isNotEmpty())
        <div class="mt-6">{{ $slot }}</div>
    @endif
</div>
