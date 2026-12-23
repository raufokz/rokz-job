<?php

namespace App\Models;

use App\Enums\ResumeTemplate;
use App\Enums\ResumeType;
use App\Models\Scopes\CompanyScope;
use App\Support\ResumeContent;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property ResumeType $type
 * @property ResumeTemplate $template_key
 * @property array<array-key, mixed>|null $content
 * @property int|null $ats_score
 */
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
            'template_key' => ResumeTemplate::class,
            'is_default' => 'boolean',
            'content' => 'array',
            'ats_report' => 'array',
            'parsed_data' => 'array',
            'last_rendered_at' => 'datetime',
        ];
    }

    /** Can it be sent? An uploaded CV needs its file; a built one needs its essentials filled in. */
    public function isReady(): bool
    {
        return $this->type === ResumeType::BUILT
            ? ResumeContent::missing($this->content) === []
            : $this->file_path !== null;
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
