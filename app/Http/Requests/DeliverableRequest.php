<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeliverableRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // who may submit is checked in DeliverableService
    }

    public function rules(): array
    {
        $rules = [
            'file' => ['required', 'file', 'max:10240', 'mimes:pdf,doc,docx,zip,png,jpg,jpeg,txt,xlsx,pptx'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];

        // A title is needed only for the first submission, not for new versions.
        if ($this->isMethod('post') && $this->routeIs('milestones.deliverables.store')) {
            $rules['title'] = ['required', 'string', 'max:255'];
            $rules['description'] = ['nullable', 'string', 'max:2000'];
        }

        return $rules;
    }
}