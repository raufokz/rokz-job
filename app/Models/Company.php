<?php

namespace App\Models;

use App\Enums\CompanyStatus;
use App\Enums\CompanyTrustTier;
use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/**
 * @property CompanyStatus $status
 * @property CompanyTrustTier $trust_tier
 */
class Company extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Note: is_verified, trust_tier, status, and job_credits are excluded from $fillable per security rules.
     */
    protected $fillable = [
        'name',
        'slug',
        'logo',
        'cover_image',
        'website',
        'email',
        'phone',
        'about',
        'industry_id',
        'company_size',
        'founded_year',
        'address',
        'city_id',
        'country_id',
        'linkedin',
        'twitter',
    ];

    protected function casts(): array
    {
        return [
            'is_verified' => 'boolean',
            'is_government' => 'boolean',
            'verified_at' => 'datetime',
            'trust_tier' => CompanyTrustTier::class,
            'status' => CompanyStatus::class,
            'job_credits' => 'integer',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_user')
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    /**
     * Careful: Job carries CompanyScope. Public pages go through JobSearchService instead.
     *
     * @return HasMany<Job, $this>
     */
    public function jobs(): HasMany
    {
        return $this->hasMany(Job::class);
    }

    /**
     * Jobs live on the public site right now.
     *
     * @return HasMany<Job, $this>
     */
    public function liveJobs(): HasMany
    {
        return $this->hasMany(Job::class)->withoutGlobalScope(CompanyScope::class)->live();
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** @return BelongsTo<Industry, $this> */
    public function industry(): BelongsTo
    {
        return $this->belongsTo(Industry::class);
    }

    /** @return BelongsTo<City, $this> */
    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    /** Public logo URL, or null to show the company initial. */
    public function logoUrl(): ?string
    {
        return $this->logo ? Storage::disk(config('rokz.companies.logo.disk'))->url($this->logo) : null;
    }
}
