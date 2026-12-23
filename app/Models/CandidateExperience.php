<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A candidate profile section entry. user_id and sort_order are set by the Actions only.
 *
 * @property Carbon|null $start_date
 * @property Carbon|null $end_date
 */
class CandidateExperience extends Model
{
    protected $table = 'candidate_experiences';

    protected $fillable = ['title', 'company', 'city', 'start_date', 'end_date', 'description'];

    protected function casts(): array
    {
        return ['start_date' => 'date', 'end_date' => 'date'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
