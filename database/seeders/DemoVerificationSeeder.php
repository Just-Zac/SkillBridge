<?php

namespace Database\Seeders;

use App\Models\FreelancerProfile;
use App\Models\User;
use App\Services\VerificationService;
use Illuminate\Database\Seeder;

class DemoVerificationSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command->warn('Demo verification accounts are only available outside production.');

            return;
        }
        User::firstOrCreate(['email' => 'reviewer@skillbridge.test'], ['name' => 'Demo Verification Reviewer', 'password' => 'password', 'role' => 'admin', 'email_verified_at' => now()]);
        $user = User::firstOrCreate(['email' => 'verification@skillbridge.test'], ['name' => 'Demo Verification Applicant', 'password' => 'password', 'role' => 'freelancer', 'email_verified_at' => now()]);
        $profile = FreelancerProfile::firstOrCreate(['user_id' => $user->id], ['headline' => 'Web developer']);
        $item = $profile->portfolioItems()->firstOrCreate(['title' => 'Verification demo portfolio'], ['type' => 'project', 'description' => 'Sample work for exercising the review workflow. This is demo evidence.', 'url' => 'https://example.com']);
        if (! $user->verificationRequests()->where('kind', 'portfolio')->exists()) {
            app(VerificationService::class)->submit($user, ['kind' => 'portfolio', 'submission' => 0, 'notes' => 'Please review this demonstration portfolio item.', 'portfolio_item_ids' => [$item->id]]);
        }
        $this->command->info('Demo reviewer: reviewer@skillbridge.test; applicant: verification@skillbridge.test. Password: password');
    }
}
