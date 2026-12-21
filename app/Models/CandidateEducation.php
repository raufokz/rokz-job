<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A candidate profile section entry. user_id and sort_order are set by the Actions only. */
class CandidateEducation extends Model
{
    protected $table = 'candidate_educations';

    protected $fillable = ['degree', 'institute', 'field_of_study', 'start_year', 'end_year', 'grade'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
