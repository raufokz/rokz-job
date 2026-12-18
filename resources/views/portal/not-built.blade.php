{{-- Portal sections that later phases build. Honest about it, and gives one way back. --}}
<x-app-layout :title="__($title)">
    <x-ui.empty-state
        :title="__(':section is not available yet', ['section' => __($title)])"
        :description="__('This part of ROKZ is still being built.')"
        icon="inbox"
        :actionUrl="$back"
        :actionLabel="__('Back to dashboard')"
    />
</x-app-layout>
