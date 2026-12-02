<?php

namespace App\Http\Requests;

use App\Models\SavedSearch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * FEATURE: F5 | Saved searches and opportunity alerts | OWNER: Adiyat Shaik
 */
class StoreSavedSearchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null && $this->user()->isFreelancer();
    }

    protected function prepareForValidation(): void
    {
        // Strip pagination key ('page') and empty values before validating/storing.
        $raw = $this->input('criteria', []);
        if (is_array($raw)) {
            unset($raw['page']);
            $cleaned = array_filter($raw, fn ($v) => $v !== null && $v !== '');
            $this->merge(['criteria' => $cleaned]);
        }
    }

    public function rules(): array
    {
        $categories       = array_keys(config('skillbridge.categories'));
        $experienceLevels = array_keys(config('skillbridge.experience_levels'));
        $workArrangements = array_keys(config('skillbridge.work_arrangements'));
        $sortOptions      = ['budget_asc', 'budget_desc', 'deadline_asc', 'newest'];

        return [
            'name'                      => ['required', 'string', 'max:100'],
            'criteria'                  => ['nullable', 'array'],
            'criteria.budget_min'       => ['nullable', 'numeric', 'min:0'],
            'criteria.budget_max'       => ['nullable', 'numeric', 'min:0'],
            'criteria.category'         => ['nullable', Rule::in($categories)],
            'criteria.deadline_before'  => ['nullable', 'date'],
            'criteria.experience_level' => ['nullable', Rule::in($experienceLevels)],
            'criteria.work_arrangement' => ['nullable', Rule::in($workArrangements)],
            'criteria.sort'             => ['nullable', Rule::in($sortOptions)],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->user()->savedSearches()->count() >= SavedSearch::MAX_PER_USER) {
                $validator->errors()->add(
                    'name',
                    'You can save at most ' . SavedSearch::MAX_PER_USER . ' searches. Delete an existing one first.'
                );
            }
        });
    }
}
