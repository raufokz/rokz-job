<?php

namespace App\Services;

use App\Support\ResumeContent;

/**
 * Scores a CV built on ROKZ out of 100 against fixed rules, so the same CV always gets the
 * same score and every lost point comes with the step that wins it back.
 *
 * @phpstan-type Report array<string, array{points: int, max: int, fixes: list<string>}>
 */
class AtsScoreService
{
    public const MAX = ['contact' => 15, 'summary' => 10, 'experience' => 30, 'impact' => 15, 'education' => 10, 'skills' => 15, 'length' => 5];

    private const SUMMARY_WORDS = [15, 100];

    private const TOTAL_WORDS = [120, 900];

    private const GOOD_SKILLS = 6;

    /** Strong openings that do not end in "ed"; those are recognised by their ending. */
    private const VERBS = [
        'led', 'built', 'ran', 'won', 'grew', 'cut', 'made', 'wrote', 'taught', 'sold', 'kept', 'set', 'drove', 'began', 'oversaw', 'brought', 'met', 'took', 'found', 'gave', 'held',
        'achieve', 'administer', 'analyse', 'analyze', 'answer', 'assist', 'build', 'coach', 'create', 'deliver', 'design', 'develop', 'drive', 'handle', 'improve', 'increase',
        'lead', 'maintain', 'manage', 'negotiate', 'organise', 'organize', 'oversee', 'plan', 'prepare', 'process', 'produce', 'reconcile', 'reduce', 'repair', 'resolve', 'review',
        'run', 'sell', 'serve', 'supervise', 'support', 'teach', 'test', 'train', 'write',
    ];

    /**
     * Points and what would raise them, per category.
     *
     * @param  array<array-key, mixed>|null  $content
     * @return Report
     */
    public function report(?array $content): array
    {
        $cv = ResumeContent::printable($content);
        $lines = [];
        foreach ([...$cv['experience'], ...$cv['projects']] as $entry) {
            array_push($lines, ...ResumeContent::lines($entry['description']));
        }

        return [
            'contact' => $this->category('contact', [
                'name' => [3, $cv['personal']['name'] !== ''],
                'email' => [5, $cv['personal']['email'] !== ''],
                'phone' => [5, $cv['personal']['phone'] !== ''],
                'city' => [2, $cv['personal']['city'] !== ''],
            ]),
            'summary' => $this->category('summary', $cv['summary'] === ''
                ? ['summary' => [10, false]]
                : ['summary' => [5, true], 'summary_length' => [5, $this->between($this->words($cv['summary']), self::SUMMARY_WORDS)]]),
            'experience' => $this->category('experience', $this->experience($cv)),
            'impact' => $this->category('impact', $this->impact($lines)),
            'education' => $this->category('education', $cv['education'] === []
                ? ['education' => [10, false]]
                : ['education' => [6, true], 'education_years' => [4, $this->all($cv['education'], ['end_year'])]]),
            'skills' => $this->category('skills', match (true) {
                count($cv['skills']) < 3 => ['skills' => [15, false]],
                default => ['skills' => [8, true], 'more_skills' => [7, count($cv['skills']) >= self::GOOD_SKILLS]],
            }),
            'length' => $this->category('length', $this->length($cv)),
        ];
    }

    /** @param  Report  $report */
    public function total(array $report): int
    {
        return array_sum(array_column($report, 'points'));
    }

    /**
     * The jobs, or for someone new to work their projects instead.
     *
     * @param  array<string, mixed>  $cv
     * @return array<string, array{int, bool}>
     */
    private function experience(array $cv): array
    {
        if ($cv['experience'] !== []) {
            return [
                'experience' => [15, true],
                'experience_details' => [10, $this->all($cv['experience'], ['title', 'company', 'start_month'])],
                'experience_lines' => [5, $this->all($cv['experience'], ['description'])],
            ];
        }
        if ($cv['projects'] !== []) {
            return [
                'experience' => [15, true],
                'project_lines' => [10, $this->all($cv['projects'], ['name', 'description'])],
                'more_projects' => [5, count($cv['projects']) + count($cv['certifications']) >= 2],
            ];
        }

        return ['experience' => [30, false]];
    }

    /**
     * @param  list<string>  $lines
     * @return array<string, array{int, bool}>
     */
    private function impact(array $lines): array
    {
        if ($lines === []) {
            return ['impact' => [15, false]];
        }

        // A year says when, not how much.
        $measured = count(array_filter($lines, fn (string $l) => preg_match('/\d/', (string) preg_replace('/\b(19|20)\d{2}\b/', '', $l)) === 1));
        $active = count(array_filter($lines, function (string $l): bool {
            $first = mb_strtolower((string) preg_replace('/[^\p{L}].*$/us', '', $l));

            return in_array($first, self::VERBS, true) || (mb_strlen($first) > 4 && str_ends_with($first, 'ed'));
        }));

        return [
            'numbers' => [4, $measured >= 1],
            'more_numbers' => [4, $measured >= 2],
            'verbs' => [7, $active * 2 >= count($lines)],
        ];
    }

    /**
     * @param  array<string, mixed>  $cv
     * @return array<string, array{int, bool}>
     */
    private function length(array $cv): array
    {
        unset($cv['step']);
        $text = '';
        array_walk_recursive($cv, function (mixed $value) use (&$text): void {
            $text .= ' '.$value;
        });
        $words = $this->words($text);

        return [$words > self::TOTAL_WORDS[1] ? 'too_long' : 'too_short' => [5, $this->between($words, self::TOTAL_WORDS)]];
    }

    /**
     * @param  array<string, array{int, bool}>  $checks
     * @return array{points: int, max: int, fixes: list<string>}
     */
    private function category(string $key, array $checks): array
    {
        $failed = array_filter($checks, fn (array $check) => ! $check[1]);
        // One missing number is one piece of advice, not two.
        if (isset($failed['numbers'])) {
            unset($failed['more_numbers']);
        }

        return [
            'points' => array_sum(array_map(fn (array $check) => $check[1] ? $check[0] : 0, $checks)),
            'max' => self::MAX[$key],
            'fixes' => array_keys($failed),
        ];
    }

    /**
     * @param  list<array<string, string>>  $entries
     * @param  list<string>  $fields
     */
    private function all(array $entries, array $fields): bool
    {
        foreach ($entries as $entry) {
            foreach ($fields as $field) {
                if ($entry[$field] === '') {
                    return false;
                }
            }
        }

        return true;
    }

    private function words(string $text): int
    {
        return (int) preg_match_all('/[\p{L}\p{N}][^\s]*/u', $text);
    }

    /** @param  array{int, int}  $range */
    private function between(int $value, array $range): bool
    {
        return $value >= $range[0] && $value <= $range[1];
    }

    public static function label(string $category): string
    {
        return match ($category) {
            'contact' => __('Contact details'),
            'summary' => __('Summary'),
            'experience' => __('Experience'),
            'impact' => __('Results in your own words'),
            'education' => __('Education'),
            'skills' => __('Skills'),
            default => __('Length'),
        };
    }

    public static function verdict(int $score): string
    {
        return match (true) {
            $score >= 80 => __('Strong'),
            $score >= 60 => __('Good, with room to improve'),
            default => __('Needs work'),
        };
    }

    /**
     * What to do about a failed check, and on which step. Someone with projects but no jobs
     * writes their results under the projects.
     *
     * @param  array<string, mixed>  $content
     * @return array{step: int, text: string}
     */
    public static function fix(string $code, array $content = []): array
    {
        $work = ($content['experience'] ?? []) === [] && ($content['projects'] ?? []) !== [] ? ResumeContent::EXTRAS : ResumeContent::EXPERIENCE;
        [$step, $text] = match ($code) {
            'name' => [ResumeContent::PERSONAL, __('Add your full name.')],
            'email' => [ResumeContent::PERSONAL, __('Add an email address.')],
            'phone' => [ResumeContent::PERSONAL, __('Add a phone number, so an employer can call you.')],
            'city' => [ResumeContent::PERSONAL, __('Add your city. Many employers filter by it.')],
            'summary' => [ResumeContent::SUMMARY, __('Add two or three lines about your role, experience and strongest skill.')],
            'summary_length' => [ResumeContent::SUMMARY, __('Keep the summary between :min and :max words.', ['min' => self::SUMMARY_WORDS[0], 'max' => self::SUMMARY_WORDS[1]])],
            'experience' => [ResumeContent::EXPERIENCE, __('Add a job. New to work? Add a project under Extras instead.')],
            'experience_details' => [ResumeContent::EXPERIENCE, __('Give every job a title, a company and a start month.')],
            'experience_lines' => [ResumeContent::EXPERIENCE, __('Write what you did in every job, one line for each achievement.')],
            'project_lines' => [ResumeContent::EXTRAS, __('Say what each project is and what your part in it was.')],
            'more_projects' => [ResumeContent::EXTRAS, __('Add another project or a certificate.')],
            'impact' => [$work, __('Write what you did under your jobs or projects, one achievement per line.')],
            'numbers', 'more_numbers' => [$work, __('Put a true number in at least two lines: how many, how much or how fast.')],
            'verbs' => [$work, __('Start your lines with an action word, such as Prepared, Managed or Reduced.')],
            'education' => [ResumeContent::EDUCATION, __('Add your most recent qualification.')],
            'education_years' => [ResumeContent::EDUCATION, __('Add the end year for every qualification.')],
            'skills' => [ResumeContent::SKILLS, __('Add at least three skills.')],
            'more_skills' => [ResumeContent::SKILLS, __('Add skills until you have at least :count. Only ones you really have.', ['count' => self::GOOD_SKILLS])],
            'too_long' => [$work, __('Shorten it to under :max words. Cut the oldest and least relevant lines.', ['max' => self::TOTAL_WORDS[1]])],
            default => [$work, __('Add more detail. Under :min words tells an employer very little.', ['min' => self::TOTAL_WORDS[0]])],
        };

        return ['step' => $step, 'text' => $text];
    }
}
