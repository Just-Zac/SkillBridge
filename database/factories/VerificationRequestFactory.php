<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\VerificationRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VerificationRequest> */
class VerificationRequestFactory extends Factory
{
    public function definition(): array
    {
        return ['user_id' => User::factory()->state(['role' => 'freelancer']), 'kind' => 'identity', 'status' => 'pending', 'submission' => 1, 'notes' => 'Please review my supporting evidence.', 'submitted_at' => now()];
    }
}
