<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * FEATURE: F1 | Skill-based freelancer matching | OWNER: Adiyat Shaik
 */
class MatchPreferencesRequest extends FormRequest
{
    public function authorize(): bool
    {
        $project = $this->route('project');

        return $this->user() !== null
            && $project !== null
            && $this->user()->isClient()
            && $this->user()->id === $project->client_id;
    }

    public function rules(): array
    {
        $availabilityOpts = array_keys(config('skillbridge.availability_options'));

        return [
            'min_score'       => ['nullable', 'numeric', 'min:0', 'max:100'],
            'max_hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'availability'    => ['nullable', Rule::in($availabilityOpts)],
            'verified_only'   => ['nullable', 'boolean'],
        ];
    }
}
