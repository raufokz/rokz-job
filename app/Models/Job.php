<?php

namespace App\Models;

use App\Enums\ApplyMethod;
use App\Enums\CompanyStatus;
use App\Enums\JobStatus;
use App\Enums\RemoteType;
use App\Enums\SalaryPeriod;
use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * @property JobStatus $status
 * @property RemoteType $remote_type
 * @property SalaryPeriod $salary_period
 * @property ApplyMethod $apply_method
 * @property list<string>|null $moderation_flags
 * @property Carbon|null $expires_at
 * @property Carbon|null $submitted_at
 * @property Carbon|null $published_at
 * @property string|null $source_url
 * @property string|null $source_reference
 */
#[ScopedBy([CompanyScope::class])]
class Job extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Note: status, approved_by, company_id, and created_by are excluded from $fillable per security rules.
     * So are source_url and source_reference: only SaveGovernmentJob sets them.
     */
    protected $fillable = [
        'title',
        'slug',
        'description',
        'responsibilities',
        'requirements',
        'benefits',
        'job_category_id',
        'job_type_id',
        'experience_level_id',
        'education_level_id',
        'country_id',
        'city_id',
        'address',
        'is_remote',
        'remote_type',
        'salary_min',
        'salary_max',
        'salary_currency',
        'salary_period',
        'hide_salary',
        'vacancies',
        'min_experience_years',
        'apply_method',
        'external_url',
        'apply_email',
        'requires_cover_letter',
        'requires_resume',
        'meta_title',
        'meta_description',
    ];

    protected function casts(): array
    {
        return [
            'is_remote' => 'boolean',
            'hide_salary' => 'boolean',
            'requires_cover_letter' => 'boolean',
            'requires_resume' => 'boolean',
            'is_featured' => 'boolean',
            'is_urgent' => 'boolean',
            'remote_type' => RemoteType::class,
            'salary_period' => SalaryPeriod::class,
            'apply_method' => ApplyMethod::class,
            'status' => JobStatus::class,
            'published_at' => 'datetime',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
            'approved_at' => 'datetime',
            'submitted_at' => 'datetime',
            'moderation_flags' => 'array',
        ];
    }

    /** @return BelongsTo<Company, $this> */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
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

    /** @return BelongsTo<EducationLevel, $this> */
    public function educationLevel(): BelongsTo
    {
        return $this->belongsTo(EducationLevel::class);
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'job_skill')->withPivot('is_required');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    public function screeningQuestions(): HasMany
    {
        return $this->hasMany(ScreeningQuestion::class)->orderBy('sort_order');
    }

    /**
     * What candidates may see: approved, not past expiry, from an approved company.
     * Public listings (Phase 3) start from this scope.
     *
     * @param  Builder<Job>  $query
     */
    #[Scope]
    protected function live(Builder $query): void
    {
        $query->where('jobs.status', JobStatus::APPROVED)
            ->where(fn (Builder $q) => $q->whereNull('jobs.expires_at')->orWhere('jobs.expires_at', '>', now()))
            ->whereHas('company', fn (Builder $q) => $q->where('status', CompanyStatus::APPROVED));
    }

    /** The same rule as the live scope, for one loaded job (expects company loaded). */
    public function isLive(): bool
    {
        return $this->status === JobStatus::APPROVED
            && ($this->expires_at === null || $this->expires_at->isFuture())
            && $this->company?->status === CompanyStatus::APPROVED;
    }

    /** "PKR 80,000 – 120,000 per month", or null when the employer hides it or gave none. */
    public function salaryLabel(): ?string
    {
        if ($this->hide_salary || $this->salary_min === null) {
            return null;
        }

        $amount = number_format((float) $this->salary_min);

        if ($this->salary_max !== null && (float) $this->salary_max > (float) $this->salary_min) {
            $amount .= ' – '.number_format((float) $this->salary_max);
        }

        return trim($this->salary_currency.' '.$amount.' '.$this->salary_period->label());
    }

    /** "Lahore · Hybrid". Expects city to be eager-loaded on lists. */
    public function locationLabel(): string
    {
        return collect([$this->city?->name, $this->remote_type->label()])->filter()->implode(' · ');
    }
}
