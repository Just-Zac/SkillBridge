<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProjectAccount extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'client_id',
        'freelancer_id',
        'currency',
        'budget_total',
        'total_invoiced',
        'total_paid',
        'approved_expenses_total',
        'outstanding_balance',
    ];

    protected function casts(): array
    {
        return [
            'budget_total' => 'decimal:2',
            'total_invoiced' => 'decimal:2',
            'total_paid' => 'decimal:2',
            'approved_expenses_total' => 'decimal:2',
            'outstanding_balance' => 'decimal:2',
        ];
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function freelancer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'freelancer_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(ExpenseItem::class);
    }
}