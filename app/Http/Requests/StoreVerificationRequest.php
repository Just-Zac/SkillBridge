<?php

namespace App\Http\Requests;

use App\Models\VerificationRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isFreelancer();
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(array_keys(VerificationRequest::KINDS))],
            'notes' => ['required', 'string', 'min:10', 'max:3000'],
            'submission' => ['required', 'integer', 'min:0'],
            'documents' => ['nullable', 'array', 'max:5'],
            'documents.*' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048'],
            'portfolio_item_ids' => ['nullable', 'array', 'max:10'],
            'portfolio_item_ids.*' => ['required', 'integer', 'distinct'],
        ];
    }
}
