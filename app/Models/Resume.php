<?php

namespace App\Models;

use App\Enums\ResumeType;
use App\Models\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resume extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Note: user_id, is_default, ats_score, parsed_data and every file column are excluded from
     * $fillable: only the Resume actions set them, so no request can point a CV at another file.
     */
    protected $fillable = [
        'title',
        'template_key',
        'content',
    ];

    protected function casts(): array
    {
        return [
            'type' => ResumeType::class,
            'is_default' => 'boolean',
            'content' => 'array',
            'ats_report' => 'array',
            'parsed_data' => 'array',
            'last_rendered_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Every application this CV was sent with, whichever company it went to.
     *
     * @return HasMany<Application, $this>
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class)->withoutGlobalScope(CompanyScope::class);
    }
}
