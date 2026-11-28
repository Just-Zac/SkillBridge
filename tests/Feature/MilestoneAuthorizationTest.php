<?php

namespace Tests\Feature;

use App\Models\Milestone;
use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MilestoneAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Project $project;

    private Milestone $milestone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['role' => 'client']);
        $this->project = Project::create(['client_id' => $this->owner->id, 'title' => 'Owner project']);
        $this->milestone = $this->project->milestones()->create($this->data());
    }

    private function data(array $overrides = []): array
    {
        return array_replace(['title' => 'Original milestone', 'acceptance_criteria' => 'Owner approval', 'due_date' => today()->addDay()->toDateString(), 'status' => 'pending'], $overrides);
    }

    public function test_guests_and_nonowners_cannot_manage_milestones(): void
    {
        $this->post(route('projects.milestones.store', $this->project), $this->data())->assertRedirect('/login');
        foreach (['client', 'freelancer', 'admin'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]));
            $this->get(route('projects.milestones.index', $this->project))->assertOk()->assertDontSee('Add milestone')->assertDontSee('>Delete<', false);
            $this->get(route('projects.milestones.create', $this->project))->assertForbidden();
            $this->get(route('projects.milestones.edit', [$this->project, $this->milestone]))->assertForbidden();
            $this->post(route('projects.milestones.store', $this->project), $this->data(['title' => 'Unauthorized create']))->assertForbidden();
            $this->patch(route('projects.milestones.update', [$this->project, $this->milestone]), $this->data(['status' => 'completed']))->assertForbidden();
            $this->delete(route('projects.milestones.destroy', [$this->project, $this->milestone]))->assertForbidden();
        }
        $this->assertDatabaseCount('milestones', 1);
        $this->assertSame('pending', $this->milestone->fresh()->status);
    }

    public function test_owner_can_create_edit_update_and_delete_milestones(): void
    {
        $this->actingAs($this->owner)->get(route('projects.milestones.index', $this->project))->assertOk()->assertSee('Add milestone');
        $this->get(route('projects.milestones.create', $this->project))->assertOk();
        $this->post(route('projects.milestones.store', $this->project), $this->data(['title' => 'Second milestone', 'dependencies' => [$this->milestone->id]]))->assertSessionHasNoErrors()->assertRedirect();
        $second = $this->project->milestones()->where('title', 'Second milestone')->sole();
        $this->assertTrue($second->dependencies()->whereKey($this->milestone->id)->exists());
        $this->get(route('projects.milestones.edit', [$this->project, $second]))->assertOk();
        $this->patch(route('projects.milestones.update', [$this->project, $second]), $this->data(['title' => 'Updated milestone', 'status' => 'in_progress', 'dependencies' => null]))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame('in_progress', $second->fresh()->status);
        $this->assertSame(0, $second->dependencies()->count());
        $this->delete(route('projects.milestones.destroy', [$this->project, $second]))->assertRedirect();
        $this->assertDatabaseMissing('milestones', ['id' => $second->id]);
    }

    public function test_dependencies_must_belong_to_the_same_project_and_cycles_stay_blocked(): void
    {
        $otherProject = Project::create(['client_id' => $this->owner->id, 'title' => 'Other project']);
        $other = $otherProject->milestones()->create($this->data());
        $this->actingAs($this->owner)->post(route('projects.milestones.store', $this->project), $this->data(['dependencies' => [$other->id]]))->assertSessionHasErrors('dependencies.0');
        $this->patch(route('projects.milestones.update', [$this->project, $this->milestone]), $this->data(['dependencies' => [$other->id]]))->assertSessionHasErrors('dependencies.0');
        $second = $this->project->milestones()->create($this->data(['title' => 'Dependent milestone']));
        $second->dependencies()->attach($this->milestone);
        $this->patch(route('projects.milestones.update', [$this->project, $this->milestone]), $this->data(['dependencies' => [$second->id]]))->assertSessionHasErrors('dependencies');
        $this->assertSame(0, $this->milestone->dependencies()->count());
        $this->get(route('projects.milestones.edit', [$this->project, $other]))->assertNotFound();
        $this->delete(route('projects.milestones.destroy', [$this->project, $other]))->assertNotFound();
        $this->assertDatabaseHas('milestones',['id' => $other->id]);
    }
}
