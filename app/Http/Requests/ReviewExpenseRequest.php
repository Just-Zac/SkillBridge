<?php

namespace App\Http\Requests;

use App\Models\ExpenseItem;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ReviewExpenseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status' => [
                'required',
                'string',
                Rule::in([ExpenseItem::STATUS_APPROVED, ExpenseItem::STATUS_REJECTED]),
            ],
        ];
    }
}