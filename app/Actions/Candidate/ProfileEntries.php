<?php

namespace App\Actions\Candidate;

use App\Enums\LanguageLevel;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Adds, edits, deletes and reorders a candidate's profile section entries:
 * experience, education, projects, certifications and languages.
 * Entries are always looked up through the candidate's own relation, so one
 * candidate can never reach another's.
 */
class ProfileEntries
{
    public const SECTIONS = ['experience', 'education', 'project', 'certification', 'language'];

    /** Entries per section. */
    public const MAX = 20;

    /** @return array<string, mixed> */
    public static function rules(string $section, User $user, ?int $id = null): array
    {
        $thisMonth = now()->format('Y-m');
        $year = (int) now()->format('Y');

        return match ($section) {
            'experience' => [
                'title' => ['required', 'string', 'max:120'],
                'company' => ['required', 'string', 'max:120'],
                'city' => ['nullable', 'string', 'max:100'],
                'start_month' => ['required', 'date_format:Y-m', 'before_or_equal:'.$thisMonth],
                'end_month' => ['nullable', 'date_format:Y-m', 'after_or_equal:start_month', 'before_or_equal:'.$thisMonth],
                'description' => ['nullable', 'string', 'max:2000'],
            ],
            'education' => [
                'degree' => ['required', 'string', 'max:150'],
                'institute' => ['required', 'string', 'max:150'],
                'field_of_study' => ['nullable', 'string', 'max:150'],
                'start_year' => ['nullable', 'integer', 'min:1950', 'max:'.($year + 1)],
                'end_year' => ['nullable', 'integer', 'min:1950', 'max:'.($year + 8)],
                'grade' => ['nullable', 'string', 'max:50'],
            ],
            'project' => [
                'name' => ['required', 'string', 'max:120'],
                'url' => ['nullable', 'url:http,https', 'max:255'],
                'description' => ['nullable', 'string', 'max:1000'],
            ],
            'certification' => [
                'name' => ['required', 'string', 'max:150'],
                'issuer' => ['nullable', 'string', 'max:150'],
                'issued_month' => ['nullable', 'date_format:Y-m', 'before_or_equal:'.$thisMonth],
                'credential_url' => ['nullable', 'url:http,https', 'max:255'],
            ],
            'language' => [
                'language_id' => ['required', 'integer', Rule::exists('languages', 'id'),
                    Rule::unique('candidate_languages', 'language_id')->where('user_id', $user->id)->ignore($id)],
                'level' => ['required', Rule::enum(LanguageLevel::class)],
            ],
            default => throw new \InvalidArgumentException("Unknown profile section {$section}."),
        };
    }

    /** @return array<string, string> */
    public static function messages(): array
    {
        return [
            'start_month.before_or_equal' => __('The start month cannot be in the future.'),
            'end_month.after_or_equal' => __('The end month must be on or after the start month.'),
            'end_month.before_or_equal' => __('Leave the end month empty if you still work here.'),
            'issued_month.before_or_equal' => __('The issue month cannot be in the future.'),
            'language_id.unique' => __('That language is already on your profile.'),
            '*.url' => __('Paste the full link, starting with https://'),
        ];
    }

    /**
     * Creates the entry when $id is null, otherwise updates the candidate's own entry.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(User $user, string $section, ?int $id, array $data): Model
    {
        $this->ensureCandidate($user);
        $data = Validator::make($data, self::rules($section, $user, $id), self::messages())
            ->after(function ($validator) use ($data) {
                // Only when both years are given: either may be left out.
                $start = $data['start_year'] ?? null;
                $end = $data['end_year'] ?? null;
                if (is_numeric($start) && is_numeric($end) && (int) $end < (int) $start) {
                    $validator->errors()->add('end_year', __('The end year must be on or after the start year.'));
                }
            })
            ->validate();
        $relation = $this->relation($user, $section);

        if ($id === null) {
            if ($relation->count() >= self::MAX) {
                throw ValidationException::withMessages(['entry' => __('You can add up to :max entries here.', ['max' => self::MAX])]);
            }

            $entry = $relation->make();
            $entry->setAttribute('sort_order', ((int) $relation->max('sort_order')) + 1);
        } else {
            $entry = $relation->whereKey($id)->firstOrFail();
        }

        $entry->fill($this->attributes($section, $data))->save();
        ProfileCompletion::store($user);

        return $entry;
    }

    /** The candidate's own entry; 404 for anyone else's. */
    public function find(User $user, string $section, int $id): Model
    {
        return $this->relation($user, $section)->whereKey($id)->firstOrFail();
    }

    /**
     * An entry back to the form fields that edit it.
     *
     * @return array<string, mixed>
     */
    public static function toForm(string $section, ?Model $entry): array
    {
        $month = fn ($date) => $date?->format('Y-m') ?? '';
        $value = fn (string $key, mixed $default = '') => $entry?->getAttribute($key) ?? $default;

        return match ($section) {
            'experience' => [
                'title' => $value('title'), 'company' => $value('company'), 'city' => $value('city'),
                'start_month' => $month($entry?->getAttribute('start_date')), 'end_month' => $month($entry?->getAttribute('end_date')),
                'description' => $value('description'),
            ],
            'education' => [
                'degree' => $value('degree'), 'institute' => $value('institute'), 'field_of_study' => $value('field_of_study'),
                'start_year' => $value('start_year', null), 'end_year' => $value('end_year', null), 'grade' => $value('grade'),
            ],
            'project' => ['name' => $value('name'), 'url' => $value('url'), 'description' => $value('description')],
            'certification' => [
                'name' => $value('name'), 'issuer' => $value('issuer'),
                'issued_month' => $month($entry?->getAttribute('issued_on')), 'credential_url' => $value('credential_url'),
            ],
            'language' => [
                'language_id' => $value('language_id', null),
                'level' => ($entry?->getAttribute('level') instanceof LanguageLevel ? $entry->getAttribute('level') : LanguageLevel::FLUENT)->value,
            ],
            default => throw new \InvalidArgumentException("Unknown profile section {$section}."),
        };
    }

    public function delete(User $user, string $section, int $id): void
    {
        $this->ensureCandidate($user);
        $this->relation($user, $section)->whereKey($id)->firstOrFail()->delete();
        ProfileCompletion::store($user);
    }

    /** Swaps the entry with its neighbour: $direction -1 moves it up, 1 moves it down. */
    public function move(User $user, string $section, int $id, int $direction): void
    {
        $this->ensureCandidate($user);
        $entries = $this->relation($user, $section)->get(['id', 'sort_order'])->values();
        $index = $entries->search(fn (Model $e) => $e->getKey() === $id);

        if ($index === false) {
            throw (new ModelNotFoundException)->setModel($this->relation($user, $section)->getRelated()::class, [$id]);
        }

        $target = $index + ($direction < 0 ? -1 : 1);
        if (! $entries->has($target)) {
            return;
        }

        // Renumber the whole list so ties from equal sort_order values can never stick.
        $ordered = $entries->all();
        [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];

        DB::transaction(function () use ($ordered) {
            foreach (array_values($ordered) as $position => $entry) {
                $entry->forceFill(['sort_order' => $position + 1])->save();
            }
        });
    }

    /** @return HasMany<covariant Model, User> */
    public function relation(User $user, string $section): HasMany
    {
        return match ($section) {
            'experience' => $user->experiences(),
            'education' => $user->educations(),
            'project' => $user->projects(),
            'certification' => $user->certifications(),
            'language' => $user->candidateLanguages(),
            default => throw new \InvalidArgumentException("Unknown profile section {$section}."),
        };
    }

    /**
     * Validated form data to model attributes: blank strings become null, months become dates.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(string $section, array $data): array
    {
        $data = array_map(fn ($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v), $data);
        $month = fn (?string $ym) => $ym === null ? null : $ym.'-01';

        return match ($section) {
            'experience' => [
                'title' => $data['title'], 'company' => $data['company'], 'city' => $data['city'] ?? null,
                'start_date' => $month($data['start_month']), 'end_date' => $month($data['end_month'] ?? null),
                'description' => $data['description'] ?? null,
            ],
            'certification' => [
                'name' => $data['name'], 'issuer' => $data['issuer'] ?? null,
                'issued_on' => $month($data['issued_month'] ?? null), 'credential_url' => $data['credential_url'] ?? null,
            ],
            default => $data,
        };
    }

    private function ensureCandidate(User $user): void
    {
        if (! $user->isCandidate()) {
            throw new AuthorizationException(__('Only candidates have a profile.'));
        }
    }
}
