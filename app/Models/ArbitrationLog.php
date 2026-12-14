<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArbitrationLog extends Model
{
    use HasFactory;

    public const ACTOR_SYSTEM = 'system';
    public const ACTOR_HUMAN = 'human';
    public const ACTOR_PARTICIPANT = 'participant';

    public const ACTION_OPENED = 'opened';
    public const ACTION_REVIEWER_ASSIGNED = 'reviewer_assigned';
    public const ACTION_EVIDENCE_SUBMITTED = 'evidence_submitted';
    public const ACTION_OUTCOME_RECORDED = 'outcome_recorded';

    protected $fillable = [
        'dispute_id',
        'actor_id',
        'actor_type',
        'action',
        'from_status',
        'to_status',
        'outcome',
        'notes',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'recorded_at' => 'datetime',
        ];
    }

    public function dispute(): BelongsTo
    {
        return $this->belongsTo(Dispute::class);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}