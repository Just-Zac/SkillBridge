<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Dispute extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_UNDER_REVIEW = 'under_review';
    public const STATUS_RESOLVED = 'resolved';
    public const STATUS_DISMISSED = 'dismissed';

    public const REVIEWER_SYSTEM = 'system';
    public const REVIEWER_HUMAN = 'human';

    public const OUTCOME_FAVOR_CLIENT = 'favor_client';
    public const OUTCOME_FAVOR_FREELANCER = 'favor_freelancer';
    public const OUTCOME_SPLIT = 'split';
    public const OUTCOME_DISMISSED = 'dismissed';

    protected $fillable = [
        'project_id',
        'milestone_id',
        'raised_by',
        'respondent_id',
        'assigned_reviewer_id',
        'reviewer_type',
        'status',
        'outcome',
        'reason',
        'description',
        'resolution_summary',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }

    public function raiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by');
    }

    public function respondent(): BelongsTo
    {
        return $this->belongsTo(User::class, 'respondent_id');
    }

    public function assignedReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_reviewer_id');
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(DisputeEvidence::class)->latest();
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ArbitrationLog::class)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id');
    }
}