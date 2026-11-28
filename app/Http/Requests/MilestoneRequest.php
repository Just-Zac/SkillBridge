<?php

namespace App\Http\Requests;

use App\Models\Milestone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MilestoneRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('project'));
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'acceptance_criteria' => ['required', 'string'],
            'amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['required', 'date'],
            'status' => ['required', Rule::in(Milestone::STATUSES)],
            'dependencies' => ['nullable', 'array'],
            'dependencies.*' => ['integer', 'distinct', Rule::exists('milestones', 'id')->where('project_id', $this->route('project')->id)],
        ];
    }
}
