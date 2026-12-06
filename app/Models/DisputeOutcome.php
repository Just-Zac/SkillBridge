<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DisputeOutcome extends Model
{
    use HasFactory;

    public const OUTCOME_FAVORABLE = 'favorable';
    public const OUTCOME_UNFAVORABLE = 'unfavorable';
    public const OUTCOME_SPLIT = 'split';
    public const OUTCOME_CANCELLED = 'cancelled';

    protected $fillable = [
        'project_id',
        'user_id',
        'outcome',
        'notes',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}