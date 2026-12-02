<?php

namespace Tests\Feature;

use App\Models\NotificationPreference;
use App\Models\Project;
use App\Models\SavedSearch;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

/**
 * FEATURE: F5 | Saved searches and opportunity alerts | OWNER: Adiyat Shaik
 */
class SavedSearchTest extends TestCase
{
    use RefreshDatabase;

    public function test_freelancer_can_view_saved_searches_page_and_see_readable_criteria(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        SavedSearch::create([
            'user_id'  => $freelancer->id,
            'name'     => 'Remote Laravel Work',
            'criteria' => [
                'category'         => 'web_development',
                'budget_min'       => '5000',
                'work_arrangement' => 'remote',
            ],
            'is_active' => true,
        ]);

        $response = $this->actingAs($freelancer)->get(route('saved-searches.index'));

        $response->assertOk()
            ->assertSee('Remote Laravel Work')
            ->assertSee('Category: Web Development')
            ->assertSee('Min budget: ৳5,000')
            ->assertSee('Arrangement: Remote');
    }

    public function test_clients_receive_403_for_saved_searches(): void
    {
        $client = User::factory()->create(['role' => 'client']);

        $this->actingAs($client)->get(route('saved-searches.index'))->assertForbidden();

        $this->actingAs($client)->post(route('saved-searches.store'), [
            'name'     => 'Client Attempt',
            'criteria' => ['category' => 'web_development'],
        ])->assertForbidden();
    }

    public function test_freelancer_cannot_modify_another_users_saved_search(): void
    {
        $owner = User::factory()->create(['role' => 'freelancer']);
        $other = User::factory()->create(['role' => 'freelancer']);

        $search = SavedSearch::create([
            'user_id'   => $owner->id,
            'name'      => 'Owner Search',
            'criteria'  => [],
            'is_active' => true,
        ]);

        $this->actingAs($other)
            ->patch(route('saved-searches.update', $search), ['name' => 'Hacked'])
            ->assertForbidden();

        $this->actingAs($other)
            ->patch(route('saved-searches.toggle', $search))
            ->assertForbidden();

        $this->actingAs($other)
            ->delete(route('saved-searches.destroy', $search))
            ->assertForbidden();
    }

    public function test_freelancer_can_create_rename_toggle_and_delete_saved_search_and_page_param_is_stripped(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $this->actingAs($freelancer)->post(route('saved-searches.store'), [
            'name'     => 'Design Gigs',
            'criteria' => [
                'category' => 'design',
                'page'     => '3',
            ],
        ])->assertRedirect(route('saved-searches.index'));

        $search = SavedSearch::firstOrFail();
        $this->assertSame(['category' => 'design'], $search->criteria);
        $this->assertArrayNotHasKey('page', $search->criteria);

        $this->actingAs($freelancer)
            ->patch(route('saved-searches.update', $search), ['name' => 'UI/UX Gigs'])
            ->assertRedirect(route('saved-searches.index'));
        $this->assertSame('UI/UX Gigs', $search->fresh()->name);

        $this->actingAs($freelancer)
            ->patch(route('saved-searches.toggle', $search))
            ->assertRedirect(route('saved-searches.index'));
        $this->assertFalse($search->fresh()->is_active);

        $this->actingAs($freelancer)
            ->delete(route('saved-searches.destroy', $search))
            ->assertRedirect(route('saved-searches.index'));
        $this->assertDatabaseMissing('saved_searches', ['id' => $search->id]);
    }

    public function test_saved_search_validation_and_max_10_limit(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $this->actingAs($freelancer)
            ->post(route('saved-searches.store'), ['name' => '', 'criteria' => ['category' => 'invalid']])
            ->assertSessionHasErrors(['name', 'criteria.category']);

        for ($i = 1; $i <= SavedSearch::MAX_PER_USER; $i++) {
            SavedSearch::create([
                'user_id'   => $freelancer->id,
                'name'      => "Search {$i}",
                'criteria'  => [],
                'is_active' => true,
            ]);
        }

        $this->actingAs($freelancer)
            ->post(route('saved-searches.store'), ['name' => 'Search 11', 'criteria' => []])
            ->assertSessionHasErrors('name');

        $this->assertSame(SavedSearch::MAX_PER_USER, $freelancer->savedSearches()->count());
    }

    public function test_command_sends_one_notification_per_search_with_new_matches_and_never_duplicates(): void
    {
        $client     = User::factory()->create(['role' => 'client']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $search = SavedSearch::create([
            'user_id'         => $freelancer->id,
            'name'            => 'Laravel Projects',
            'criteria'        => ['category' => 'web_development'],
            'is_active'       => true,
            'last_checked_at' => now()->subHour(),
        ]);

        // Two matching open projects created since last_checked_at
        Project::create([
            'client_id' => $client->id,
            'title'     => 'Laravel Portal',
            'category'  => 'web_development',
            'status'    => 'open',
        ]);
        Project::create([
            'client_id' => $client->id,
            'title'     => 'Laravel API',
            'category'  => 'web_development',
            'status'    => 'open',
        ]);

        // Non-matching project (different category) and closed project
        Project::create([
            'client_id' => $client->id,
            'title'     => 'Logo Design',
            'category'  => 'design',
            'status'    => 'open',
        ]);
        Project::create([
            'client_id' => $client->id,
            'title'     => 'Closed Web',
            'category'  => 'web_development',
            'status'    => 'closed',
        ]);

        $this->artisan('saved-searches:send-alerts')->assertExitCode(0);

        // Exactly ONE notification for this search per run
        $this->assertSame(1, $freelancer->notifications()->count());
        $this->assertSame('saved_searches', $freelancer->notifications()->first()->type);

        // Running again with no new projects sends nothing
        $this->artisan('saved-searches:send-alerts')->assertExitCode(0);
        $this->assertSame(1, $freelancer->notifications()->count());
    }

    public function test_command_calls_notification_service_only_when_matches_exist(): void
    {
        $client     = User::factory()->create(['role' => 'client']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $matchingSearch = SavedSearch::create([
            'user_id'         => $freelancer->id,
            'name'            => 'Matching',
            'criteria'        => ['category' => 'devops'],
            'is_active'       => true,
            'last_checked_at' => now()->subHour(),
        ]);

        SavedSearch::create([
            'user_id'         => $freelancer->id,
            'name'            => 'No Matches',
            'criteria'        => ['category' => 'video_audio'],
            'is_active'       => true,
            'last_checked_at' => now()->subHour(),
        ]);

        $project = Project::create([
            'client_id' => $client->id,
            'title'     => 'Docker Setup',
            'category'  => 'devops',
            'status'    => 'open',
        ]);

        $mock = Mockery::mock(NotificationService::class);
        $mock->shouldReceive('send')
            ->once()
            ->withArgs(function (User $u, string $type, string $title, string $url, ?string $eventKey) use ($freelancer, $matchingSearch, $project) {
                return $u->id === $freelancer->id
                    && $type === 'saved_searches'
                    && str_contains($title, $matchingSearch->name)
                    && $url === route('projects.show', $project, absolute: false)
                    && $eventKey === "saved-search:{$matchingSearch->id}:{$project->id}";
            })
            ->andReturn(null);

        $this->app->instance(NotificationService::class, $mock);

        $this->artisan('saved-searches:send-alerts')->assertExitCode(0);
    }

    public function test_command_respects_saved_searches_notification_preference(): void
    {
        $client     = User::factory()->create(['role' => 'client']);
        $freelancer = User::factory()->create(['role' => 'freelancer']);

        $freelancer->notificationPreference()->create([
            'messages'         => true,
            'proposals'        => true,
            'task_assignments' => true,
            'review_requests'  => true,
            'deadlines'        => true,
            'verification'     => true,
            'saved_searches'   => false,
        ]);

        SavedSearch::create([
            'user_id'         => $freelancer->id,
            'name'            => 'Disabled Pref Search',
            'criteria'        => ['category' => 'web_development'],
            'is_active'       => true,
            'last_checked_at' => now()->subHour(),
        ]);

        Project::create([
            'client_id' => $client->id,
            'title'     => 'New Web App',
            'category'  => 'web_development',
            'status'    => 'open',
        ]);

        $this->artisan('saved-searches:send-alerts')->assertExitCode(0);

        $this->assertSame(0, $freelancer->notifications()->count());
    }

    public function test_projects_index_shows_save_this_search_only_to_freelancers(): void
    {
        $freelancer = User::factory()->create(['role' => 'freelancer']);
        $client     = User::factory()->create(['role' => 'client']);

        $this->actingAs($freelancer)->get(route('projects.index'))
            ->assertOk()
            ->assertSee('Save this search');

        $this->actingAs($client)->get(route('projects.index'))
            ->assertOk()
            ->assertDontSee('Save this search');
    }
}
