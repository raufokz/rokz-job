<?php

namespace App\Models;

use App\Enums\EmailPreference;
use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Notifications\ResetPassword;
use App\Notifications\VerifyEmail;
use Carbon\CarbonInterface;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

/**
 * @property UserType $user_type
 * @property UserStatus $status
 */
class User extends Authenticatable implements FilamentUser, MustVerifyEmail
{
    use HasFactory, HasRoles, Notifiable, SoftDeletes;

    /** Same as the column's default, so a user created in this request has it too. */
    protected $attributes = ['timezone' => 'Asia/Karachi'];

    /**
     * The attributes that are mass assignable.
     * Note: user_type, status and pending_email are explicitly excluded from $fillable per security rules.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'avatar',
        'locale',
        'timezone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'password' => 'hashed',
            'user_type' => UserType::class,
            'status' => UserStatus::class,
        ];
    }

    /** Queued, per the rule that no email is sent inside a request. */
    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmail);
    }

    /** Queued, per the rule that no email is sent inside a request. */
    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        $this->notify(new ResetPassword($token));
    }

    /** /admin is for active admin accounts holding the super_admin or moderator role. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isAdmin()
            && $this->status === UserStatus::ACTIVE
            && $this->hasAnyRole(['super_admin', 'moderator']);
    }

    public function isCandidate(): bool
    {
        return $this->user_type === UserType::CANDIDATE;
    }

    public function isEmployer(): bool
    {
        return $this->user_type === UserType::EMPLOYER;
    }

    public function isAdmin(): bool
    {
        return $this->user_type === UserType::ADMIN;
    }

    /** @return HasOne<CandidateProfile, $this> */
    public function candidateProfile(): HasOne
    {
        return $this->hasOne(CandidateProfile::class);
    }

    /** @return HasMany<CandidateExperience, $this> */
    public function experiences(): HasMany
    {
        return $this->hasMany(CandidateExperience::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<CandidateEducation, $this> */
    public function educations(): HasMany
    {
        return $this->hasMany(CandidateEducation::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<CandidateProject, $this> */
    public function projects(): HasMany
    {
        return $this->hasMany(CandidateProject::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<CandidateCertification, $this> */
    public function certifications(): HasMany
    {
        return $this->hasMany(CandidateCertification::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return HasMany<CandidateLanguage, $this> */
    public function candidateLanguages(): HasMany
    {
        return $this->hasMany(CandidateLanguage::class)->orderBy('sort_order')->orderBy('id');
    }

    /** @return BelongsToMany<Skill, $this> */
    public function skills(): BelongsToMany
    {
        return $this->belongsToMany(Skill::class, 'candidate_skill')->withPivot('sort_order')->orderByPivot('sort_order')->orderBy('candidate_skill.id');
    }

    /** @return HasMany<Resume, $this> */
    public function resumes(): HasMany
    {
        return $this->hasMany(Resume::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /** @return HasMany<JobAlert, $this> */
    public function jobAlerts(): HasMany
    {
        return $this->hasMany(JobAlert::class);
    }

    /** Emails are on unless the user turned that kind off. */
    public function wantsEmail(EmailPreference $type): bool
    {
        return ! $this->notificationPreferences()
            ->where(['channel' => 'email', 'type' => $type->value, 'is_enabled' => false])->exists();
    }

    /** A stored (UTC) time as this user's clock shows it. */
    public function localTime(CarbonInterface $time): CarbonInterface
    {
        return $time->copy()->setTimezone($this->timezone);
    }

    /** @return HasMany<NotificationPreference, $this> */
    public function notificationPreferences(): HasMany
    {
        return $this->hasMany(NotificationPreference::class);
    }

    public function savedJobs(): HasMany
    {
        return $this->hasMany(SavedJob::class);
    }

    /** @return BelongsToMany<Company, $this> */
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_user')
            ->withPivot('role', 'joined_at')
            ->withTimestamps();
    }

    /** @var array<int, string|null> company id => role on company_user, cached per request */
    protected array $companyRoles = [];

    public function primaryCompany(): ?Company
    {
        return $this->companies()->first();
    }

    public function isSuperAdmin(): bool
    {
        return $this->isAdmin() && $this->hasRole('super_admin');
    }

    /** This user's role at a company (owner, recruiter, interviewer), or null if not staff there. */
    public function roleAtCompany(int $companyId): ?string
    {
        if (! array_key_exists($companyId, $this->companyRoles)) {
            $this->companyRoles[$companyId] = $this->companies()
                ->where('companies.id', $companyId)
                ->value('company_user.role');
        }

        return $this->companyRoles[$companyId];
    }

    public function isStaffOf(int $companyId): bool
    {
        return $this->isEmployer() && $this->roleAtCompany($companyId) !== null;
    }

    /** Owners and recruiters manage jobs and applicants; interviewers only read. */
    public function canManageHiringAt(int $companyId): bool
    {
        return $this->isEmployer() && in_array($this->roleAtCompany($companyId), ['owner', 'recruiter'], true);
    }
}
