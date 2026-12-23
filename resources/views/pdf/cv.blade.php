{{--
    A CV as one column of text: no tables, images, icons or columns, so screening software
    reads it in order. DomPDF prints it; the builder shows the same page as a preview.
--}}
@php
    use App\Support\ResumeContent as Content;
    $p = $cv['personal'];
    $contact = array_filter([$p['email'], $p['phone'], $p['city']]);
    $links = array_filter([$p['linkedin'], $p['github'], $p['portfolio']]);
    $range = fn (string $from, string $to, string $open): string => implode(' – ', array_filter([$from, $to !== '' ? $to : ($from !== '' ? $open : '')]));
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $p['name'] !== '' ? __(':name – CV', ['name' => $p['name']]) : __('CV') }}</title>
    <style>
        @page { margin: 16mm 18mm; }
        body { margin: {{ $screen ? '20px' : '0' }}; font-family: "DejaVu Sans", Verdana, sans-serif; font-size: 9.5pt; line-height: 1.4; color: {{ $colors['text'] }}; background: white; overflow-wrap: break-word; }
        h1 { margin: 0; font-size: 19pt; line-height: 1.2; }
        h2 { margin: 14pt 0 5pt; padding-bottom: 2pt; font-size: 11pt; border-bottom: 1px solid {{ $colors['line'] }}; page-break-after: avoid; }
        h3 { margin: 10pt 0 0; font-size: 9.5pt; page-break-after: avoid; }
        p { margin: 2pt 0; }
        /* A typed bullet, not a list: DomPDF draws list markers as shapes, and software reading the text would see the lines run together. */
        .item { margin: 3pt 0 0; padding-left: 10pt; text-indent: -10pt; }
        a { color: {{ $colors['text'] }}; text-decoration: none; }
        .soft { color: {{ $colors['soft'] }}; }
        @if($template === 'classic')
            body { font-family: "DejaVu Serif", Georgia, serif; }
            header { text-align: center; }
            h2 { border-bottom-color: {{ $colors['text'] }}; }
        @elseif($template === 'modern')
            h1, h2 { color: {{ $colors['accent'] }}; }
        @else
            body { font-size: 8.5pt; line-height: 1.3; }
            h1 { font-size: 15pt; }
            h2 { margin: 9pt 0 3pt; font-size: 9.5pt; }
            h3 { margin-top: 7pt; font-size: 8.5pt; }
        @endif
    </style>
</head>
<body>
    <header>
        <h1>{{ $p['name'] }}</h1>
        @if($p['headline'] !== '')<p>{{ $p['headline'] }}</p>@endif
        @if($contact)<p class="soft">{{ implode(' | ', $contact) }}</p>@endif
        @foreach($links as $link)<p class="soft"><a href="{{ $link }}">{{ $link }}</a></p>@endforeach
    </header>

    @if($cv['summary'] !== '')
        <h2>{{ __('Summary') }}</h2>
        @foreach(Content::lines($cv['summary']) as $line)<p>{{ $line }}</p>@endforeach
    @endif

    @if($cv['experience'])
        <h2>{{ __('Work experience') }}</h2>
        @foreach($cv['experience'] as $job)
            <h3>{{ implode(', ', array_filter([$job['title'], $job['company']])) }}</h3>
            <p class="soft">{{ implode(' | ', array_filter([$range(Content::month($job['start_month']), Content::month($job['end_month']), __('Present')), $job['city']])) }}</p>
            @if($lines = Content::lines($job['description']))
                @foreach($lines as $line)<p class="item">• {{ $line }}</p>@endforeach
            @endif
        @endforeach
    @endif

    @if($cv['projects'])
        <h2>{{ __('Projects') }}</h2>
        @foreach($cv['projects'] as $project)
            <h3>{{ $project['name'] }}</h3>
            @if($project['url'] !== '')<p class="soft"><a href="{{ $project['url'] }}">{{ $project['url'] }}</a></p>@endif
            @if($lines = Content::lines($project['description']))
                @foreach($lines as $line)<p class="item">• {{ $line }}</p>@endforeach
            @endif
        @endforeach
    @endif

    @if($cv['education'])
        <h2>{{ __('Education') }}</h2>
        @foreach($cv['education'] as $school)
            <h3>{{ implode(', ', array_filter([$school['degree'], $school['field_of_study']])) }}</h3>
            <p>{{ $school['institute'] }}</p>
            <p class="soft">{{ implode(' | ', array_filter([$range($school['start_year'], $school['end_year'], __('Present')), $school['grade']])) }}</p>
        @endforeach
    @endif

    @if($cv['skills'])
        <h2>{{ __('Skills') }}</h2>
        <p>{{ implode(', ', $cv['skills']) }}</p>
    @endif

    @if($cv['certifications'])
        <h2>{{ __('Certifications') }}</h2>
        @foreach($cv['certifications'] as $certificate)
            <p>{{ implode(' | ', array_filter([$certificate['name'], $certificate['issuer'], Content::month($certificate['issued_month'])])) }}</p>
            @if($certificate['credential_url'] !== '')<p class="soft"><a href="{{ $certificate['credential_url'] }}">{{ $certificate['credential_url'] }}</a></p>@endif
        @endforeach
    @endif

    @if($cv['languages'])
        <h2>{{ __('Languages') }}</h2>
        <p>{{ collect($cv['languages'])->map(fn ($l) => $l['name'].' ('.(\App\Enums\LanguageLevel::tryFrom($l['level'])?->label() ?? '').')')->implode(', ') }}</p>
    @endif
</body>
</html>
