<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSavedSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $savedSearch = $this->route('savedSearch');

        return $this->user() !== null
            && $this->user()->isFreelancer()
            && $savedSearch !== null
            && $this->user()->id === $savedSearch->user_id;
    }

    public function rules(): array
    {
        return [
            'name'      => ['required', 'string', 'max:100'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
