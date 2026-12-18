<?php

namespace App\Models;

use App\Enums\JobReportReason;
use App\Enums\JobReportStatus;
use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * job_id, reported_by, status and handled_by are set by Actions only.
 *
 * @property JobReportReason $reason_code
 * @property JobReportStatus $status
 * @property Carbon|null $handled_at
 */
class JobReport extends Model
{
    protected $fillable = ['reason_code', 'description'];

    protected function casts(): array
    {
        return [
            'reason_code' => JobReportReason::class,
            'status' => JobReportStatus::class,
            'handled_at' => 'datetime',
        ];
    }

    /**
     * Reports cover every company's jobs, so the scope is lifted.
     *
     * @return BelongsTo<Job, $this>
     */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class)->withoutGlobalScope(CompanyScope::class);
    }

    /** @return BelongsTo<User, $this> */
    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    /** @return BelongsTo<User, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
