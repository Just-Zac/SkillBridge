<?php

namespace Tests\Feature;

use App\Models\FreelancerProfile;
use App\Models\PortfolioItem;
use App\Models\Project;
use App\Models\Skill;
use App\Models\SkillEndorsement;
use App\Models\User;
use App\Models\UserSkill;
use App\Models\VerificationRequest;
use App\Services\MatchingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * FEATURE: F1 | Skill-based freelancer matching | OWNER: Adiyat Shaik
 */
class MatchingTest extends TestCase
{
    use RefreshDatabase;

    public function test_owning_client_can_view_matches_page_and_other_users_receive_403(): void
    {
        $owner      = User::factory()->create(['role' => 'client']);
        $other      = User::factory()->create(['role' => 'client']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $project = Project::create([
            'client_id' => $owner->id,
            'title'     => 'Laravel App',
            'status'    => 'open',
        ]);

        $this->actingAs($owner)
            ->get(route('projects.matches.index', $project))
            ->assertOk()
            ->assertSee('This project has no required skills yet');

        $this->actingAs($other)
            ->get(route('projects.matches.index', $project))
            ->assertForbidden();

        $this->actingAs($freelancer)
            ->get(route('projects.matches.index', $project))
            ->assertForbidden();
    }

    public function test_matching_service_ranks_freelancers_with_known_inputs_and_excludes_unskilled(): void
    {
        $client  = User::factory()->create(['role' => 'client']);
        $laravel = Skill::create(['name' => 'Laravel', 'category' => 'Web Development']);
        $vue     = Skill::create(['name' => 'Vue.js', 'category' => 'Web Development']);
        $figma   = Skill::create(['name' => 'Figma', 'category' => 'Design & Creative']);

        $project = Project::create([
            'client_id'        => $client->id,
            'title'            => 'Laravel + Vue Portal',
            'category'         => 'web_development',
            'experience_level' => 'senior',
            'status'           => 'open',
        ]);
        $project->skills()->sync([
            $laravel->id => ['min_proficiency' => 4],
            $vue->id     => ['min_proficiency' => 3],
        ]);

        // Candidate A: Expert in both, 6 yrs exp, relevant portfolio + endorsement, full_time, verified
        $strong = User::factory()->create(['role' => 'freelancer', 'name' => 'Strong Dev']);
        $pA     = FreelancerProfile::create([
            'user_id'          => $strong->id,
            'hourly_rate'      => 1000,
            'availability'     => 'full_time',
            'years_experience' => 6,
        ]);
        $usA = UserSkill::create(['user_id' => $strong->id, 'skill_id' => $laravel->id, 'proficiency' => 5]);
        UserSkill::create(['user_id' => $strong->id, 'skill_id' => $vue->id, 'proficiency' => 5]);
        PortfolioItem::create(['freelancer_profile_id' => $pA->id, 'title' => 'Laravel SaaS', 'type' => 'project']);
        SkillEndorsement::create(['user_skill_id' => $usA->id, 'endorsed_by_id' => $client->id]);
        $strong->verificationRequests()->create([
            'kind'         => 'identity',
            'status'       => 'approved',
            'notes'        => 'Verified',
            'submitted_at' => now(),
        ]);

        // Candidate B: Only 1 of 2 skills, proficiency 2, 1 yr exp, part_time, unverified
        $weak = User::factory()->create(['role' => 'freelancer', 'name' => 'Junior Dev']);
        FreelancerProfile::create([
            'user_id'          => $weak->id,
            'hourly_rate'      => 1800,
            'availability'     => 'part_time',
            'years_experience' => 1,
        ]);
        UserSkill::create(['user_id' => $weak->id, 'skill_id' => $laravel->id, 'proficiency' => 2]);

        // Candidate C: Only has Figma (none of the required skills) -> must be excluded
        $unrelated = User::factory()->create(['role' => 'freelancer', 'name' => 'Designer Only']);
        FreelancerProfile::create(['user_id' => $unrelated->id, 'hourly_rate' => 700, 'years_experience' => 4]);
        UserSkill::create(['user_id' => $unrelated->id, 'skill_id' => $figma->id, 'proficiency' => 5]);

        $ranked = app(MatchingService::class)->rankForProject($project);

        $this->assertCount(2, $ranked);
        $this->assertSame($strong->id, $ranked[0]['user']->id);
        $this->assertSame($weak->id, $ranked[1]['user']->id);
        $this->assertGreaterThan($ranked[1]['total_score'], $ranked[0]['total_score']);
        $this->assertTrue($ranked[0]['is_verified']);
        $this->assertFalse($ranked[1]['is_verified']);

        // Smoke test the HTTP page renders the ranked results with Taka symbol
        $this->actingAs($client)
            ->get(route('projects.matches.index', $project))
            ->assertOk()
            ->assertSee('Strong Dev')
            ->assertSee('Junior Dev')
            ->assertDontSee('Designer Only')
            ->assertSee('৳1,000/hr')
            ->assertSee('Identity Verified');
    }

    public function test_preference_filters_filter_candidates_correctly(): void
    {
        $client  = User::factory()->create(['role' => 'client']);
        $laravel = Skill::create(['name' => 'Laravel', 'category' => 'Web Development']);

        $project = Project::create([
            'client_id' => $client->id,
            'title'     => 'API Project',
            'status'    => 'open',
        ]);
        $project->skills()->sync([$laravel->id => ['min_proficiency' => 3]]);

        $verifiedCheap = User::factory()->create(['role' => 'freelancer', 'name' => 'Verified Affordable']);
        FreelancerProfile::create([
            'user_id'          => $verifiedCheap->id,
            'hourly_rate'      => 800,
            'availability'     => 'full_time',
            'years_experience' => 4,
        ]);
        UserSkill::create(['user_id' => $verifiedCheap->id, 'skill_id' => $laravel->id, 'proficiency' => 5]);
        $verifiedCheap->verificationRequests()->create([
            'kind'         => 'identity',
            'status'       => 'approved',
            'notes'        => 'OK',
            'submitted_at' => now(),
        ]);

        $unverifiedExpensive = User::factory()->create(['role' => 'freelancer', 'name' => 'Unverified Pricy']);
        FreelancerProfile::create([
            'user_id'          => $unverifiedExpensive->id,
            'hourly_rate'      => 2000,
            'availability'     => 'part_time',
            'years_experience' => 2,
        ]);
        UserSkill::create(['user_id' => $unverifiedExpensive->id, 'skill_id' => $laravel->id, 'proficiency' => 4]);

        $service = app(MatchingService::class);

        $onlyVerified = $service->rankForProject($project, ['verified_only' => '1']);
        $this->assertCount(1, $onlyVerified);
        $this->assertSame($verifiedCheap->id, $onlyVerified[0]['user']->id);

        $underBudget = $service->rankForProject($project, ['max_hourly_rate' => 1000]);
        $this->assertCount(1, $underBudget);
        $this->assertSame($verifiedCheap->id, $underBudget[0]['user']->id);

        $partTimeOnly = $service->rankForProject($project, ['availability' => 'part_time']);
        $this->assertCount(1, $partTimeOnly);
        $this->assertSame($unverifiedExpensive->id, $partTimeOnly[0]['user']->id);

        $highScoreOnly = $service->rankForProject($project, ['min_score' => 95]);
        $this->assertCount(0, $highScoreOnly);
    }

    public function test_freelancer_can_update_years_experience_on_profile(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $this->actingAs($freelancer)
            ->patch(route('freelancer.profile.update'), [
                'headline'         => 'Backend Dev',
                'hourly_rate'      => 900,
                'availability'     => 'full_time',
                'years_experience' => 7,
            ])
            ->assertRedirect(route('freelancer.profile.edit'));

        $this->assertSame(7, $freelancer->freelancerProfile()->first()->years_experience);
    }
}
