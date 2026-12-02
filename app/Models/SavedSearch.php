<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * FEATURE: F5 | Saved searches and opportunity alerts | OWNER: Adiyat Shaik
 */
class SavedSearch extends Model
{
    public const MAX_PER_USER = 10;

    protected $fillable = [
        'user_id',
        'name',
        'criteria',
        'is_active',
        'last_checked_at',
    ];

    protected function casts(): array
    {
        return [
            'criteria'        => 'array',
            'is_active'       => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
