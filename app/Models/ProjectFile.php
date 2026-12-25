<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectFile extends Model
{
    public const CATEGORIES = ['document', 'design', 'code', 'other'];

    protected $fillable = [
        'project_id', 'milestone_id', 'uploaded_by', 'name',
        'original_name', 'path', 'size', 'category',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function milestone()
    {
        return $this->belongsTo(Milestone::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}