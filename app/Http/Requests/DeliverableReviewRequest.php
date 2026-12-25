<?php

namespace App\Http\Requests;

use App\Models\DeliverableReview;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DeliverableReviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in(DeliverableReview::DECISIONS)],
            'feedback' => ['nullable', 'string', 'max:2000'],
        ];
    }
}