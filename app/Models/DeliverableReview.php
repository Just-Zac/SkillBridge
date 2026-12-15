<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliverableReview extends Model
{
    public const DECISIONS = ['revision_requested', 'accepted'];

    protected $fillable = ['deliverable_id', 'deliverable_version_id', 'reviewer_id', 'decision', 'feedback'];

    public function deliverable()
    {
        return $this->belongsTo(Deliverable::class);
    }

    public function version()
    {
        return $this->belongsTo(DeliverableVersion::class, 'deliverable_version_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}