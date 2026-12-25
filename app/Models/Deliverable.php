<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Deliverable extends Model
{
    public const STATUSES = ['submitted', 'revision_requested', 'accepted'];

    protected $fillable = ['milestone_id', 'submitted_by', 'title', 'description', 'status'];

    public function milestone()
    {
        return $this->belongsTo(Milestone::class);
    }

    public function submitter()
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function versions()
    {
        return $this->hasMany(DeliverableVersion::class)->orderByDesc('version_no');
    }

    public function latestVersion()
    {
        return $this->hasOne(DeliverableVersion::class)->orderByDesc('version_no');
    }

    public function reviews()
    {
        return $this->hasMany(DeliverableReview::class)->latest();
    }
}