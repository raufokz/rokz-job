<?php

namespace App\Models;

use App\Enums\AlertFrequency;
use App\Enums\RemoteType;
use App\Services\Search\JobFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A saved search a candidate wants emailed. user_id and last_sent_at are set by the Actions only.
 *
 * @property AlertFrequency $frequency
 * @property int|null $salary_min
 * @property Carbon|null $last_sent_at when it was last checked for new jobs, whether or not any were found
 */
class JobAlert extends Model
{
    /** Loaded wherever filters() is called. */
    public const RELATIONS = ['city:id,name,slug', 'category:id,name,slug', 'jobType:id,name,slug', 'experienceLevel:id,name,slug'];

    protected $fillable = [
        'name',
        'keywords',
        'job_category_id',
        'city_id',
        'job_type_id',
        'experience_level_id',
        'is_remote',
        'salary_min',
        'frequency',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_remote' => 'boolean',
            'is_active' => 'boolean',
            'salary_min' => 'integer',
            'frequency' => AlertFrequency::class,
            'last_sent_at' => 'datetime',
        ];
    }

    /** The same search the public job page runs. */
    public function filters(): JobFilters
    {
        return new JobFilters(
            q: $this->keywords,
            city: $this->city?->slug,
            category: $this->category?->slug,
            type: $this->jobType?->slug,
            mode: $this->is_remote ? RemoteType::REMOTE : null,
            level: $this->experienceLevel?->slug,
            salaryMin: $this->salary_min,
        );
    }

    /**
     * Alerts to check now: not yet checked today, and for a weekly one it is Monday or a week
     * has gone by (so a missed Monday is made up). Days are counted in $now's timezone.
     *
     * @param  Builder<JobAlert>  $query
     */
    public function scopeDue(Builder $query, Carbon $now): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $q) => $q->whereNull('last_sent_at')->orWhere('last_sent_at', '<', $now->copy()->startOfDay()->utc()));

        if (! $now->isMonday()) {
            $query->where(fn (Builder $q) => $q->where('frequency', AlertFrequency::DAILY)
                ->orWhereRaw('COALESCE(last_sent_at, created_at) <= ?', [$now->copy()->subWeek()->utc()]));
        }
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

    /** @return BelongsTo<JobType, $this> */
    public function jobType(): BelongsTo
    {
        return $this->belongsTo(JobType::class);
    }

    /** @return BelongsTo<ExperienceLevel, $this> */
    public function experienceLevel(): BelongsTo
    {
        return $this->belongsTo(ExperienceLevel::class);
    }
}
