<?php

namespace App\Models;

use App\Enums\ApplicationStatus;
use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[ScopedBy([CompanyScope::class])]
class Application extends Model
{
    use HasFactory;

    /**
     * Note: status, user_id, job_id, company_id are excluded from $fillable per security rules.
     */
    protected $fillable = [
        'resume_id',
        'cover_letter_text',
        'expected_salary',
        'available_from',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'status' => ApplicationStatus::class,
            'is_viewed_by_employer' => 'boolean',
            'viewed_at' => 'datetime',
            'status_updated_at' => 'datetime',
            'applied_at' => 'datetime',
            'available_from' => 'date',
        ];
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class);
    }

    public function candidate(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * The CV that was sent, even if the candidate has since deleted it from their list.
     *
     * @return BelongsTo<Resume, $this>
     */
    public function resume(): BelongsTo
    {
        return $this->belongsTo(Resume::class)->withTrashed();
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(ApplicationStatusHistory::class);
    }

    public function answers(): HasMany
    {
        return $this->hasMany(ApplicationAnswer::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(ApplicationNote::class);
    }
}
