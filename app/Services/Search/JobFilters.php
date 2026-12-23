<?php

namespace App\Services\Search;

use App\Enums\RemoteType;

/**
 * The 12 public job filters, read from the URL.
 * Anything malformed is dropped rather than rejected: a hand-edited URL still shows jobs.
 */
final readonly class JobFilters
{
    public const POSTED = ['24h' => 1, '7d' => 7, '30d' => 30];

    public function __construct(
        public ?string $q = null,
        public ?string $city = null,
        public ?string $category = null,
        public ?string $type = null,
        public ?RemoteType $mode = null,
        public ?string $level = null,
        public ?string $education = null,
        public ?int $salaryMin = null,
        public ?string $posted = null,
        public bool $verified = false,
        public bool $withSalary = false,
        public bool $government = false,
    ) {}

    /** @param  array<string, mixed>  $input */
    public static function fromArray(array $input): self
    {
        $q = self::text($input['q'] ?? null, 100);
        $salary = filter_var($input['salary_min'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100_000_000]]);
        $posted = is_string($input['posted'] ?? null) && isset(self::POSTED[$input['posted']]) ? $input['posted'] : null;

        return new self(
            q: $q,
            city: self::slug($input['city'] ?? null),
            category: self::slug($input['category'] ?? null),
            type: self::slug($input['type'] ?? null),
            mode: is_string($input['mode'] ?? null) ? RemoteType::tryFrom($input['mode']) : null,
            level: self::slug($input['level'] ?? null),
            education: self::slug($input['education'] ?? null),
            salaryMin: $salary === false ? null : $salary,
            posted: $posted,
            verified: self::flag($input['verified'] ?? null),
            withSalary: self::flag($input['with_salary'] ?? null),
            government: self::flag($input['govt'] ?? null),
        );
    }

    /**
     * The non-empty filters as URL parameters, in a fixed order (one canonical URL per search).
     *
     * @return array<string, string|int>
     */
    public function toQuery(): array
    {
        return array_filter([
            'q' => $this->q,
            'city' => $this->city,
            'category' => $this->category,
            'type' => $this->type,
            'mode' => $this->mode?->value,
            'level' => $this->level,
            'education' => $this->education,
            'salary_min' => $this->salaryMin,
            'posted' => $this->posted,
            'verified' => $this->verified ? 1 : null,
            'with_salary' => $this->withSalary ? 1 : null,
            'govt' => $this->government ? 1 : null,
        ], fn ($v) => $v !== null && $v !== '');
    }

    /** Only what a job alert can repeat (it always looks at new jobs, so no date). */
    public function forAlert(): self
    {
        return new self(
            q: $this->q,
            city: $this->city,
            category: $this->category,
            type: $this->type,
            mode: $this->mode === RemoteType::REMOTE ? $this->mode : null,
            level: $this->level,
            salaryMin: $this->salaryMin,
        );
    }

    public function isEmpty(): bool
    {
        return $this->toQuery() === [];
    }

    /** Filters other than the keyword (shown as a count on the mobile "Filters" button). */
    public function activeFilterCount(): int
    {
        return count($this->toQuery()) - ($this->q === null ? 0 : 1);
    }

    private static function text(mixed $value, int $max): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');

        return $value === '' ? null : mb_substr($value, 0, $max);
    }

    private static function slug(mixed $value): ?string
    {
        return is_string($value) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $value) && strlen($value) <= 100 ? $value : null;
    }

    private static function flag(mixed $value): bool
    {
        return in_array($value, [1, '1', true, 'true', 'on'], true);
    }
}
