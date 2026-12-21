<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A candidate profile section entry. user_id and sort_order are set by the Actions only. */
class CandidateProject extends Model
{
    protected $table = 'candidate_projects';

    protected $fillable = ['name', 'url', 'description'];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
