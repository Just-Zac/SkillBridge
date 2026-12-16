<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DiscussionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // who may take part is checked in DiscussionService
    }

    public function rules(): array
    {
        // A thread (new or edited) needs a title; a comment or reply is just a body.
        if ($this->routeIs('projects.discussions.store', 'discussions.update')) {
            return [
                'title' => ['required', 'string', 'max:255'],
                'body'  => ['required', 'string', 'max:5000'],
            ];
        }

        return [
            'body'      => ['required', 'string', 'max:3000'],
            'parent_id' => ['nullable', 'integer', 'exists:comments,id'],
        ];
    }
}