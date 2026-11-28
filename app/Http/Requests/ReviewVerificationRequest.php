<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('review', $this->route('verificationRequest'));
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(['approved', 'rejected', 'more_information'])],
            'reason' => ['required', 'string', 'min:10', 'max:3000'],
            'submission' => ['required', 'integer', 'min:1'],
        ];
    }
}
