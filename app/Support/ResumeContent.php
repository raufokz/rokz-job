<?php

namespace App\Support;

use App\Enums\LanguageLevel;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * What a CV built on ROKZ holds: its shape, its rules and what it still needs.
 * It starts as a copy of the profile; after that the two change separately.
 */
class ResumeContent
{
    public const PERSONAL = 1;

    public const SUMMARY = 2;

    public const EXPERIENCE = 3;

    public const EDUCATION = 4;

    public const SKILLS = 5;

    public const EXTRAS = 6;

    public const TEMPLATE = 7;

    public const REVIEW = 8;

    /** Entries per section. */
    public const MAX_ENTRIES = 20;

    public const MAX_SKILLS = 30;

    public const PERSONAL_FIELDS = ['name', 'headline', 'email', 'phone', 'city', 'linkedin', 'github', 'portfolio'];

    public const SECTIONS = [
        'experience' => ['title', 'company', 'city', 'start_month', 'end_month', 'description'],
        'education' => ['degree', 'institute', 'field_of_study', 'start_year', 'end_year', 'grade'],
        'projects' => ['name', 'url', 'description'],
        'certifications' => ['name', 'issuer', 'issued_month', 'credential_url'],
        'languages' => ['name', 'level'],
    ];

    /** @return array<int, string> */
    public static function steps(): array
    {
        return [
            self::PERSONAL => __('Personal'),
            self::SUMMARY => __('Summary'),
            self::EXPERIENCE => __('Experience'),
            self::EDUCATION => __('Education'),
            self::SKILLS => __('Skills'),
            self::EXTRAS => __('Extras'),
            self::TEMPLATE => __('Template'),
            self::REVIEW => __('Review'),
        ];
    }

    /**
     * The full shape, whatever came in: known keys only, every field a string.
     *
     * @param  array<array-key, mixed>|null  $content
     * @return array{step: int, personal: array<string, string>, summary: string, skills: list<string>, experience: list<array<string, string>>, education: list<array<string, string>>, projects: list<array<string, string>>, certifications: list<array<string, string>>, languages: list<array<string, string>>}
     */
    public static function shape(?array $content): array
    {
        $text = fn (mixed $value): string => is_scalar($value) ? trim((string) $value) : '';
        $fields = fn (mixed $row, array $keys): array => collect($keys)
            ->mapWithKeys(fn (string $key) => [$key => $text(is_array($row) ? ($row[$key] ?? '') : '')])->all();
        $rows = fn (string $section): array => collect(is_array($content[$section] ?? null) ? $content[$section] : [])
            ->map(fn (mixed $row) => $fields($row, self::SECTIONS[$section]))->values()->all();

        return [
            'step' => max(self::PERSONAL, min(self::REVIEW, (int) $text($content['step'] ?? 1))),
            'personal' => $fields($content['personal'] ?? [], self::PERSONAL_FIELDS),
            'summary' => $text($content['summary'] ?? ''),
            'skills' => collect(is_array($content['skills'] ?? null) ? $content['skills'] : [])
                ->map($text)->filter(fn (string $s) => $s !== '')
                ->unique(fn (string $s) => mb_strtolower($s))->values()->all(),
            'experience' => $rows('experience'),
            'education' => $rows('education'),
            'projects' => $rows('projects'),
            'certifications' => $rows('certifications'),
            'languages' => $rows('languages'),
        ];
    }

    /** @return array<string, string> */
    public static function blank(string $section): array
    {
        $entry = array_fill_keys(self::SECTIONS[$section], '');

        return $section === 'languages' ? ['level' => LanguageLevel::FLUENT->value] + $entry : $entry;
    }

    /** Nothing typed yet. A language's level is preselected, so it does not count. */
    public static function isBlank(array $entry): bool
    {
        return implode('', array_diff_key($entry, ['level' => true])) === '';
    }

    /**
     * The format of what was typed. Nothing is required: a draft can be saved at any point.
     *
     * @param  array<array-key, mixed>  $content
     */
    public static function validator(array $content): ValidatorContract
    {
        // The PDF writer cannot join Urdu letters, so they would print broken.
        $text = fn (int $max): array => ['nullable', 'string', 'max:'.$max, 'not_regex:/\p{Arabic}/u'];
        $month = ['nullable', 'date_format:Y-m', 'before_or_equal:'.now()->format('Y-m')];
        $url = ['nullable', 'url:http,https', 'max:255'];
        $year = fn (int $ahead): array => ['nullable', 'integer', 'min:1950', 'max:'.((int) now()->format('Y') + $ahead)];

        $rules = [
            'personal.name' => $text(120),
            'personal.headline' => $text(120),
            'personal.email' => ['nullable', 'email', 'max:255'],
            'personal.phone' => ['nullable', 'string', 'regex:/^[0-9+()\-\s]{7,30}$/'],
            'personal.city' => $text(100),
            'personal.linkedin' => $url,
            'personal.github' => $url,
            'personal.portfolio' => $url,
            'summary' => $text(2000),
            'skills' => ['array', 'max:'.self::MAX_SKILLS],
            'skills.*' => $text(60),
            'experience' => ['array', 'max:'.self::MAX_ENTRIES],
            'experience.*.title' => $text(120),
            'experience.*.company' => $text(120),
            'experience.*.city' => $text(100),
            'experience.*.start_month' => $month,
            'experience.*.end_month' => $month,
            'experience.*.description' => $text(2000),
            'education' => ['array', 'max:'.self::MAX_ENTRIES],
            'education.*.degree' => $text(150),
            'education.*.institute' => $text(150),
            'education.*.field_of_study' => $text(150),
            'education.*.start_year' => $year(1),
            'education.*.end_year' => $year(8),
            'education.*.grade' => $text(50),
            'projects' => ['array', 'max:'.self::MAX_ENTRIES],
            'projects.*.name' => $text(120),
            'projects.*.url' => $url,
            'projects.*.description' => $text(1000),
            'certifications' => ['array', 'max:'.self::MAX_ENTRIES],
            'certifications.*.name' => $text(150),
            'certifications.*.issuer' => $text(150),
            'certifications.*.issued_month' => $month,
            'certifications.*.credential_url' => $url,
            'languages' => ['array', 'max:'.self::MAX_ENTRIES],
            'languages.*.name' => $text(60),
            'languages.*.level' => ['required', Rule::enum(LanguageLevel::class)],
        ];

        // Keys match the wizard's field ids, so each message lands on its field.
        return Validator::make(
            ['content' => $content],
            collect($rules)->mapWithKeys(fn (array $rule, string $key) => ['content.'.$key => $rule])->all(),
            [
                'not_regex' => __('Write this in English. Urdu letters do not print correctly in the PDF yet.'),
                'max.string' => __('Keep this under :max characters.'),
                'max.array' => __('You can add up to :max here.'),
                'email' => __('Enter an email address like name@example.com.'),
                'url' => __('Paste the full link, starting with https://'),
                'regex' => __('Use digits, spaces and + ( ) -, for example +92 300 1234567.'),
                'date_format' => __('Choose a month and year.'),
                'before_or_equal' => __('This month cannot be in the future.'),
                'integer' => __('Enter a year, for example 2022.'),
                'min.numeric' => __('Enter a year after :min.'),
                'max.numeric' => __('Enter a year up to :max.'),
                'enum' => __('Choose a level.'),
                'required' => __('Choose a level.'),
            ],
        )->after(function (ValidatorContract $validator) use ($content) {
            foreach ($content['experience'] ?? [] as $i => $job) {
                if ($job['start_month'] !== '' && $job['end_month'] !== '' && $job['end_month'] < $job['start_month']) {
                    $validator->errors()->add("content.experience.{$i}.end_month", __('The end month must be on or after the start month.'));
                }
            }
            foreach ($content['education'] ?? [] as $i => $school) {
                if (is_numeric($school['start_year']) && is_numeric($school['end_year']) && (int) $school['end_year'] < (int) $school['start_year']) {
                    $validator->errors()->add("content.education.{$i}.end_year", __('The end year must be on or after the start year.'));
                }
            }
        });
    }

    /**
     * What stops this CV being downloaded or sent, each with the step that fixes it.
     *
     * @param  array<array-key, mixed>|null  $content
     * @return list<array{step: int, text: string}>
     */
    public static function missing(?array $content): array
    {
        $cv = self::printable($content);
        $missing = [];
        $need = function (int $step, string $text) use (&$missing): void {
            $missing[] = ['step' => $step, 'text' => $text];
        };

        if ($cv['personal']['name'] === '') {
            $need(self::PERSONAL, __('Add your name.'));
        }
        if ($cv['personal']['email'] === '' && $cv['personal']['phone'] === '') {
            $need(self::PERSONAL, __('Add an email address or phone number.'));
        }
        if ($cv['experience'] === [] && $cv['education'] === [] && $cv['skills'] === []) {
            $need(self::EXPERIENCE, __('Add at least one job, qualification or skill.'));
        }

        $required = [
            'experience' => [self::EXPERIENCE, ['title', 'company', 'start_month'], __('Every job needs a title, a company and a start month.')],
            'education' => [self::EDUCATION, ['degree', 'institute'], __('Every qualification needs its name and the school.')],
            'projects' => [self::EXTRAS, ['name'], __('Every project needs a name.')],
            'certifications' => [self::EXTRAS, ['name'], __('Every certificate needs a name.')],
        ];
        foreach ($required as $section => [$step, $fields, $text]) {
            if (collect($cv[$section])->contains(fn (array $entry) => collect($fields)->contains(fn (string $f) => $entry[$f] === ''))) {
                $need($step, $text);
            }
        }

        return $missing;
    }

    /**
     * The content without entries nobody filled in.
     *
     * @param  array<array-key, mixed>|null  $content
     * @return array{step: int, personal: array<string, string>, summary: string, skills: list<string>, experience: list<array<string, string>>, education: list<array<string, string>>, projects: list<array<string, string>>, certifications: list<array<string, string>>, languages: list<array<string, string>>}
     */
    public static function printable(?array $content): array
    {
        $cv = self::shape($content);
        $filled = fn (array $rows): array => array_values(array_filter($rows, fn (array $row) => ! self::isBlank($row)));

        $cv['experience'] = $filled($cv['experience']);
        $cv['education'] = $filled($cv['education']);
        $cv['projects'] = $filled($cv['projects']);
        $cv['certifications'] = $filled($cv['certifications']);
        $cv['languages'] = $filled($cv['languages']);

        return $cv;
    }

    /** A new CV, filled in from the candidate's profile. */
    public static function fromProfile(User $user): array
    {
        $user->loadMissing(['candidateProfile.city', 'experiences', 'educations', 'projects', 'certifications', 'candidateLanguages.language', 'skills']);
        $profile = $user->candidateProfile;

        $content = self::shape([
            'step' => self::PERSONAL,
            'personal' => [
                'name' => $user->name,
                'headline' => $profile?->headline,
                'email' => $user->email,
                'phone' => $user->phone,
                'city' => $profile?->city?->name,
                'linkedin' => $profile?->linkedin,
                'github' => $profile?->github,
                'portfolio' => $profile?->portfolio_url,
            ],
            'summary' => $profile?->summary,
            'skills' => $user->skills->pluck('name')->all(),
            'experience' => $user->experiences->toBase()->map(fn ($e) => [
                'title' => $e->title, 'company' => $e->company, 'city' => $e->city,
                'start_month' => $e->start_date?->format('Y-m'), 'end_month' => $e->end_date?->format('Y-m'),
                'description' => $e->description,
            ])->all(),
            'education' => $user->educations->map->only(self::SECTIONS['education'])->all(),
            'projects' => $user->projects->map->only(self::SECTIONS['projects'])->all(),
            'certifications' => $user->certifications->toBase()->map(fn ($c) => [
                'name' => $c->name, 'issuer' => $c->issuer,
                'issued_month' => $c->issued_on?->format('Y-m'), 'credential_url' => $c->credential_url,
            ])->all(),
            'languages' => $user->candidateLanguages->toBase()->map(fn ($l) => ['name' => $l->language?->name, 'level' => $l->level->value])->all(),
        ]);

        // A profile value a CV cannot hold (Urdu text, say) is left empty rather than blocking the start.
        $data = ['content' => $content];
        foreach (self::validator($content)->errors()->keys() as $key) {
            data_set($data, $key, '');
        }

        return self::shape($data['content']);
    }

    /** "Mar 2021", for the PDF and the preview. */
    public static function month(string $month): string
    {
        return $month === '' ? '' : CarbonImmutable::createFromFormat('!Y-m', $month)->translatedFormat('M Y');
    }

    /** @return list<string> one achievement per line, without bullets the candidate typed */
    public static function lines(string $text): array
    {
        return collect(preg_split('/\R/u', $text) ?: [])
            ->map(fn (string $line) => trim((string) preg_replace('/^\s*[-*•–]+\s+/u', '', $line)))
            ->filter(fn (string $line) => $line !== '')->values()->all();
    }
}
