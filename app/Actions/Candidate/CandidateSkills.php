<?php

namespace App\Actions\Candidate;

use App\Models\Skill;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

/** A candidate's skills, picked from the approved skills list. */
class CandidateSkills
{
    public const MAX = 30;

    /** Suggestions shown per search, and popular skills shown before typing. */
    public const SUGGESTIONS = 8;

    public function add(User $user, int $skillId): void
    {
        $this->ensureCandidate($user);

        $skill = Skill::query()->whereKey($skillId)->where('is_approved', true)->first();
        if ($skill === null) {
            throw ValidationException::withMessages(['skillSearch' => __('That skill cannot be found.')]);
        }

        $skills = $user->skills();
        if ($skills->whereKey($skill->id)->exists()) {
            return;
        }

        if ($user->skills()->count() >= self::MAX) {
            throw ValidationException::withMessages(['skillSearch' => __('You can add up to :max skills. Remove one to add another.', ['max' => self::MAX])]);
        }

        $user->skills()->attach($skill->id, [
            'sort_order' => ((int) $user->skills()->max('candidate_skill.sort_order')) + 1,
            'created_at' => now(),
        ]);
        ProfileCompletion::store($user);
    }

    public function remove(User $user, int $skillId): void
    {
        $this->ensureCandidate($user);
        $user->skills()->detach($skillId);
        ProfileCompletion::store($user);
    }

    /**
     * Approved skills matching the term, or the most used ones when it is empty; never ones already added.
     *
     * @return Collection<int, Skill>
     */
    public function suggest(User $user, string $term): Collection
    {
        $term = trim($term);

        return Skill::query()->where('is_approved', true)
            ->whereNotIn('id', $user->skills()->select('skills.id'))
            ->when($term !== '', fn ($q) => $q->where('name', 'like', '%'.addcslashes($term, '%_\\').'%'))
            ->orderByDesc('usage_count')->orderBy('name')
            ->limit(self::SUGGESTIONS)
            ->get(['id', 'name']);
    }

    private function ensureCandidate(User $user): void
    {
        if (! $user->isCandidate()) {
            throw new AuthorizationException(__('Only candidates have a profile.'));
        }
    }
}
