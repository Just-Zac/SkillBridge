<?php

namespace App\Http\Requests;

use App\Models\Dispute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'milestone_id' => ['nullable', 'integer'],
            'reason' => ['required', 'string', 'max:120'],
            'description' => ['required', 'string', 'max:4000'],
            'reviewer_type' => ['nullable', 'string', Rule::in([Dispute::REVIEWER_SYSTEM, Dispute::REVIEWER_HUMAN])],
            'assigned_reviewer_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }
}