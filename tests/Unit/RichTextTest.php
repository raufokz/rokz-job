<?php

use App\Support\RichText;

it('keeps basic formatting', function () {
    expect(RichText::clean('<p>Build <strong>APIs</strong></p><ul><li>PHP</li></ul>'))
        ->toContain('<strong>APIs</strong>')
        ->toContain('<li>PHP</li>');
});

it('strips scripts, event handlers, styles and images', function () {
    $clean = RichText::clean('<p onclick="x()" style="color:red">Hi<script>alert(1)</script><img src="x" onerror="y()"></p>');

    expect($clean)
        ->not->toContain('script')
        ->not->toContain('onclick')
        ->not->toContain('style')
        ->not->toContain('<img')
        ->toContain('Hi');
});

it('drops javascript links but keeps https links as nofollow', function () {
    expect(RichText::clean('<a href="javascript:alert(1)">bad</a>'))->not->toContain('javascript');
    expect(RichText::clean('<a href="https://rokz.test">ok</a>'))->toContain('nofollow');
});

it('turns empty input into null', function (?string $input) {
    expect(RichText::clean($input))->toBeNull();
})->with([null, '', '   ', '<p></p>']);

it('measures visible text only', function () {
    expect(RichText::textLength('<p>Hello <b>you</b></p>'))->toBe(9);
});
