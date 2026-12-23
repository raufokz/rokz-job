<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A candidate profile section entry. user_id and sort_order are set by the Actions only.
 *
 * @property Carbon|null $issued_on
 */
class CandidateCertification extends Model
{
    protected $table = 'candidate_certifications';

    protected $fillable = ['name', 'issuer', 'issued_on', 'credential_url'];

    protected function casts(): array
    {
        return ['issued_on' => 'date'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
