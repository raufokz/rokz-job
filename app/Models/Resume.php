<?php

namespace App\Models;

use App\Enums\ResumeType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resume extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * Note: ats_score, user_id, and parsed_data are excluded from $fillable per security rules.
     */
    protected $fillable = [
        'title',
        'type',
        'is_default',
        'file_path',
        'file_name',
        'file_size',
        'mime_type',
        'template_key',
        'content',
        'rendered_pdf_path',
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
}
