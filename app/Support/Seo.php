<?php

namespace App\Support;

/** Everything a public page puts in <head> for search engines and link previews. */
final class Seo
{
    /** @var list<array<string, mixed>> */
    private array $schemas = [];

    public function __construct(
        public string $title,
        public string $description = '',
        public ?string $canonical = null,
        public bool $index = true,
        public ?string $image = null,
        public string $type = 'website',
    ) {
        $this->description = Str::limitWords($description);
    }

    /** @param  array<string, mixed>  $schema  one JSON-LD object (without @context) */
    public function withSchema(array $schema): self
    {
        $this->schemas[] = ['@context' => 'https://schema.org'] + $schema;

        return $this;
    }

    /** @param  list<array{q: string, a: string}>  $faqs  the same questions and answers the page shows */
    public function withFaqs(array $faqs): self
    {
        return $this->withSchema([
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $faq) => [
                '@type' => 'Question',
                'name' => $faq['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $faq['a']],
            ], $faqs),
        ]);
    }

    public function noindex(): self
    {
        $this->index = false;

        return $this;
    }

    public function fullTitle(): string
    {
        return $this->title === 'ROKZ' ? $this->title : $this->title.' — ROKZ';
    }

    /** @return list<string> JSON safe to print inside a <script> element */
    public function jsonLd(): array
    {
        return array_map(
            fn (array $schema) => (string) json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
            $this->schemas,
        );
    }
}
