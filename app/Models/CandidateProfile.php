<?php

namespace App\Models;

use App\Enums\Availability;
use App\Enums\ProfileVisibility;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property Availability $availability
 * @property ProfileVisibility $visibility
 */
class CandidateProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'headline',
        'summary',
        'country_id',
        'city_id',
        'address',
        'job_category_id',
        'experience_level_id',
        'education_level_id',
        'total_experience_years',
        'expected_salary',
        'salary_currency',
        'notice_period_days',
        'availability',
        'default_resume_id',
        'linkedin',
        'github',
        'portfolio_url',
        'visibility',
        'is_open_to_work',
        'profile_completion',
    ];

    protected function casts(): array
    {
        return [
            'is_open_to_work' => 'boolean',
            'availability' => Availability::class,
            'visibility' => ProfileVisibility::class,
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return BelongsTo<JobCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(JobCategory::class, 'job_category_id');
    }
}
