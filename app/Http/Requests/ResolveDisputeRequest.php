<?php

namespace App\Http\Requests;

use App\Models\Dispute;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ResolveDisputeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'outcome' => [
                'required',
                'string',
                Rule::in([
                    Dispute::OUTCOME_FAVOR_CLIENT,
                    Dispute::OUTCOME_FAVOR_FREELANCER,
                    Dispute::OUTCOME_SPLIT,
                    Dispute::OUTCOME_DISMISSED,
                ]),
            ],
            'resolution_summary' => ['required', 'string', 'max:3000'],
        ];
    }
}