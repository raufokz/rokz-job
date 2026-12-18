<?php

namespace App\Support;

use Mews\Purifier\Facades\Purifier;

/**
 * Cleans employer-supplied rich text before it is stored.
 * Anything rendered with {!! !!} must have passed through here.
 */
final class RichText
{
    public static function clean(?string $html): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $clean = trim((string) Purifier::clean($html, 'job'));

        return $clean === '' ? null : $clean;
    }

    /** Visible text length, for minimum-length checks and the quality meter. */
    public static function textLength(?string $html): int
    {
        return mb_strlen(trim(html_entity_decode(strip_tags((string) $html))));
    }
}
