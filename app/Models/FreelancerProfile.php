<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * FEATURE: SHARED-BASE | Roles, skills, projects, profiles | OWNER: Adiyat Shaik
 */
class FreelancerProfile extends Model
{
    protected $fillable = [
        'user_id', 'headline', 'bio', 'hourly_rate', 'availability', 'years_experience',
    ];

    protected function casts(): array
    {
        return [
            'hourly_rate'      => 'decimal:2',
            'years_experience' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function portfolioItems(): HasMany
    {
        return $this->hasMany(PortfolioItem::class)->orderBy('sort_order');
    }
}

