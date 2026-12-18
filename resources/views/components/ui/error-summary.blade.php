{{--
    Error summary at the top of a form. Each message links to its field.
    Usage: <x-ui.error-summary :fields="['name' => __('Full name'), 'email' => __('Email')]" />
    Field ids must match the keys (x-ui.input uses its wire:model name as its id).
--}}
@props(['fields' => [], 'show' => true])

{{-- show: pass the component's $attempted flag so blur validation never moves focus here. --}}
@if($show && $errors->any())
    <div
        role="alert"
        tabindex="-1"
        x-data
        x-init="$el.focus()"
        {{ $attributes->merge(['class' => 'p-4 border border-danger/30 bg-danger/10 rounded-cards text-base text-ink']) }}
    >
        <p class="font-semibold">{{ trans_choice('{1} There is 1 problem with this form|[2,*] There are :count problems with this form', count($errors->messages()), ['count' => count($errors->messages())]) }}</p>
        <ul class="mt-2 list-disc pl-6 space-y-1">
            @foreach($errors->messages() as $field => $messages)
                <li>
                    @if(array_key_exists($field, $fields))
                        <a href="#{{ $field }}" class="underline text-danger">{{ $messages[0] }}</a>
                    @else
                        {{ $messages[0] }}
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
@endif
