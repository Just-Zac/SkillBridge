<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DeliverableVersion extends Model
{
    protected $fillable = [
        'deliverable_id', 'version_no', 'file_path', 'original_name',
        'file_size', 'note', 'uploaded_by',
    ];

    public function deliverable()
    {
        return $this->belongsTo(Deliverable::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function reviews()
    {
        return $this->hasMany(DeliverableReview::class);
    }
}