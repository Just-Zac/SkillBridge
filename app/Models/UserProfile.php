<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserProfile extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'reputation_score',
        'reliability_score',
        'completed_count',
        'on_time_rate',
        'average_rating',
        'cancellation_count',
        'dispute_favorable_rate',
        'last_scored_at',
    ];

    protected function casts(): array
    {
        return [
            'reputation_score' => 'decimal:2',
            'reliability_score' => 'decimal:2',
            'completed_count' => 'integer',
            'on_time_rate' => 'decimal:2',
            'average_rating' => 'decimal:2',
            'cancellation_count' => 'integer',
            'dispute_favorable_rate' => 'decimal:2',
            'last_scored_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}