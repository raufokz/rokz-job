<?php

namespace App\Models;

use App\Enums\LanguageLevel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A candidate profile section entry. user_id and sort_order are set by the Actions only.
 *
 * @property LanguageLevel $level
 */
class CandidateLanguage extends Model
{
    protected $table = 'candidate_languages';

    protected $fillable = ['language_id', 'level'];

    protected function casts(): array
    {
        return ['level' => LanguageLevel::class];
    }

    /** @return BelongsTo<Language, $this> */
    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
