<?php

use App\Support\Seo;
use App\Support\Str;

it('cannot be broken out of its script element', function () {
    $json = (new Seo('t'))->withSchema(['@type' => 'Thing', 'name' => '</script><script>alert(1)</script>'])->jsonLd()[0];

    expect($json)->not->toContain('</script>')
        ->and(json_decode($json, true)['name'])->toBe('</script><script>alert(1)</script>');
});

it('turns html into a short plain description cut on a word', function () {
    $text = Str::limitWords('<p>We build <strong>payments</strong> software &amp; tools for '.str_repeat('small shops ', 30).'</p>');

    expect($text)->toStartWith('We build payments software & tools for small')
        ->and(mb_strlen($text))->toBeLessThanOrEqual(160)
        ->and($text)->toEndWith('…');
});

it('adds the site name to every title but the home page', function () {
    expect((new Seo('Jobs'))->fullTitle())->toBe('Jobs — ROKZ')
        ->and((new Seo('ROKZ'))->fullTitle())->toBe('ROKZ');
});
