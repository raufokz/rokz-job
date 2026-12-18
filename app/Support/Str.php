<?php

namespace App\Support;

/** Small text helpers for page metadata. */
final class Str
{
    /** Plain text, single spaces, cut on a word boundary to fit a meta description. */
    public static function limitWords(?string $text, int $max = 160): string
    {
        $plain = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5)) ?? '');

        if (mb_strlen($plain) <= $max) {
            return $plain;
        }

        $cut = mb_substr($plain, 0, $max - 1);
        $space = mb_strrpos($cut, ' ');

        return rtrim($space !== false ? mb_substr($cut, 0, $space) : $cut, ' ,.;:').'…';
    }
}
