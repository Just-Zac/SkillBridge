<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MilestonePayment extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'funded_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    public function escrowLedger(): BelongsTo
    {
        return $this->belongsTo(EscrowLedger::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }
}