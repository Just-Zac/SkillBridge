<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * FEATURE: F3 | Portfolio and evidence management | OWNER: Adiyat Shaik
 */
class SkillEndorsement extends Model
{
    protected $fillable = ['user_skill_id', 'endorsed_by_id', 'note'];

    public function userSkill(): BelongsTo
    {
        return $this->belongsTo(UserSkill::class);
    }

    /** The user who gave this endorsement. */
    public function endorser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'endorsed_by_id');
    }
}

