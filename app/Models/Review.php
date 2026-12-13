<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Review extends Model
{
    use HasFactory;

    public const ROLE_CLIENT = 'client';
    public const ROLE_FREELANCER = 'freelancer';

    protected $fillable = [
        'project_id',
        'project_completion_id',
        'reviewer_id',
        'reviewee_id',
        'reviewer_role',
        'rating',
        'communication_rating',
        'quality_rating',
        'timeliness_rating',
        'is_verified',
        'comment',
        'weight',
        'reviewed_at',
        'submitted_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'communication_rating' => 'integer',
            'quality_rating' => 'integer',
            'timeliness_rating' => 'integer',
            'is_verified' => 'boolean',
            'weight' => 'decimal:2',
            'reviewed_at' => 'datetime',
            'submitted_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function completion(): BelongsTo
    {
        return $this->belongsTo(ProjectCompletion::class, 'project_completion_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function reviewee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewee_id');
    }
}