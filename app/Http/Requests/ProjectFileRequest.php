<?php

namespace App\Http\Requests;

use App\Models\ProjectFile;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectFileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // who may upload is checked in ProjectFileService
    }

    public function rules(): array
    {
        return [
            'file'         => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,zip,png,jpg,jpeg,txt,xlsx,pptx,csv,svg'],
            'name'         => ['nullable', 'string', 'max:255'],
            'category'     => ['required', Rule::in(ProjectFile::CATEGORIES)],
            'milestone_id' => ['nullable', 'integer', 'exists:milestones,id'],
        ];
    }
}