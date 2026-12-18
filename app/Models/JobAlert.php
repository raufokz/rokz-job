<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JobAlert extends Model
{
    use HasFactory;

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
            'last_sent_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
