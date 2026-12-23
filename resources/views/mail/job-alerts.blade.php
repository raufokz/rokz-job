{{--
    Titles and names are written by employers. They are printed as text beside a link, never
    as the link's own text, so nothing in them can change where a link goes.
--}}
<x-mail::message>
# {{ __('New jobs for you') }}

@foreach($groups as $group)
## {{ $group['name'] }}

@foreach($group['jobs'] as $job)
**{{ $job['title'] }}**<br>
{{ $job['details'] }}<br>
[{{ __('See this job') }}]({{ $job['url'] }})

@endforeach
@if($group['total'] > count($group['jobs']))
[{{ __('See all :count new jobs for this alert', ['count' => $group['total']]) }}]({{ $group['url'] }})

@endif
@endforeach
{{ __('Never pay a fee to get a job. If anyone asks you for money, report the job on ROKZ.') }}

<x-mail::subcopy>
{{ __('You get this email because you set up job alerts on ROKZ.') }}
[{{ __('Change my alerts') }}]({{ route('candidate.alerts') }}) · [{{ __('Unsubscribe from job alerts') }}]({{ $unsubscribe }})
</x-mail::subcopy>
</x-mail::message>
