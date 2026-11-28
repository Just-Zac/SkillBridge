<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class VerificationRequest extends Model
{
    use HasFactory;

    public const KINDS = ['identity' => 'Identity', 'portfolio' => 'Portfolio'];

    public const STATUSES = ['pending' => 'Pending review', 'more_information' => 'More information requested', 'rejected' => 'Rejected', 'approved' => 'Approved', 'reverification_required' => 'Name changed — new identity review required'];

    protected $fillable = ['kind', 'status', 'submission', 'notes', 'submitted_at'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime', 'submission' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function evidence(): HasMany
    {
        return $this->hasMany(VerificationEvidence::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(VerificationDecision::class)->orderByDesc('id');
    }
}
