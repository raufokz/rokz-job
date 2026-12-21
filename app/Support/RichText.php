<?php

namespace App\Support;

use Mews\Purifier\Facades\Purifier;

/**
 * Cleans rich text (employer posts, staff articles) before it is stored.
 * Anything rendered with {!! !!} must have passed through here.
 */
final class RichText
{
    /** @param  string  $profile  a config/purifier.php settings key: 'job' or 'article' */
    public static function clean(?string $html, string $profile = 'job'): ?string
    {
        if ($html === null || trim($html) === '') {
            return null;
        }

        $clean = trim((string) Purifier::clean($html, $profile));

        return $clean === '' ? null : $clean;
    }

    /** Visible text length, for minimum-length checks and the quality meter. */
    public static function textLength(?string $html): int
    {
        return mb_strlen(trim(html_entity_decode(strip_tags((string) $html))));
    }

    /**
     * Plain text from the posting form to safe HTML. Blank lines split
     * paragraphs; a block whose lines all start with -, * or • becomes a list.
     */
    public static function fromPlainText(?string $text): ?string
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", (string) $text));

        if ($text === '') {
            return null;
        }

        $html = collect(preg_split("/\n\s*\n/", $text))
            ->map(function (string $block) {
                $lines = array_values(array_filter(array_map('trim', explode("\n", $block)), fn ($l) => $l !== ''));
                $isList = $lines !== [] && collect($lines)->every(fn ($l) => preg_match('/^[-*\x{2022}]\s+/u', $l));

                if ($isList) {
                    return '<ul>'.collect($lines)
                        ->map(fn ($l) => '<li>'.e(preg_replace('/^[-*\x{2022}]\s+/u', '', $l)).'</li>')
                        ->implode('').'</ul>';
                }

                return '<p>'.implode('<br>', array_map(fn ($l) => e($l), $lines)).'</p>';
            })
            ->implode('');

        return self::clean($html);
    }

    /** Stored HTML back to the plain text the form edits. */
    public static function toPlainText(?string $html): string
    {
        $text = (string) $html;
        $text = preg_replace('/<li[^>]*>/i', '- ', $text);
        $text = preg_replace('/<\/li>/i', "\n", $text);
        $text = preg_replace('/<br\s*\/?>/i', "\n", $text);
        $text = preg_replace('/<\/(p|ul|ol|h3|h4)>/i', "\n\n", $text);
        $text = html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace("/\n{3,}/", "\n\n", preg_replace('/[ \t]+\n/', "\n", $text)));
    }
}
