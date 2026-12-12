<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Folder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FolderControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $officer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'username' => 'admin',
            'name'     => 'Administrator',
            'role'     => UserRole::Admin->value,
            'password' => bcrypt('password'),
        ]);

        $this->officer = User::create([
            'username' => 'officer1',
            'name'     => 'Officer One',
            'role'     => UserRole::Officer->value,
            'password' => bcrypt('password'),
        ]);
    }

    // ─── duplicate() ────────────────────────────────────────────────────────

    public function test_duplicate_creates_copy_folder(): void
    {
        $folder = Folder::create(['name' => 'Sprint']);

        $response = $this->actingAs($this->admin)
            ->post("/folders/{$folder->id}/duplicate");

        $response->assertRedirect('/folders');
        $this->assertDatabaseHas('folders', ['name' => 'Sprint (Copy)']);
    }

    public function test_duplicate_avoids_name_collision(): void
    {
        $original = Folder::create(['name' => 'Sprint']);
        Folder::create(['name' => 'Sprint (Copy)']);

        $this->actingAs($this->admin)
            ->post("/folders/{$original->id}/duplicate");

        $this->assertDatabaseHas('folders', ['name' => 'Sprint (Copy 2)']);
        $this->assertDatabaseMissing('folders', ['name' => 'Sprint (Copy 3)']);
    }

    public function test_duplicate_multiple_collisions_increments_counter(): void
    {
        $original = Folder::create(['name' => 'Sprint']);
        Folder::create(['name' => 'Sprint (Copy)']);
        Folder::create(['name' => 'Sprint (Copy 2)']);

        $this->actingAs($this->admin)
            ->post("/folders/{$original->id}/duplicate");

        $this->assertDatabaseHas('folders', ['name' => 'Sprint (Copy 3)']);
    }

    public function test_duplicate_does_not_copy_assigned_users(): void
    {
        $folder = Folder::create(['name' => 'Team A']);
        $folder->assignedUsers()->attach($this->officer->id);

        $this->actingAs($this->admin)
            ->post("/folders/{$folder->id}/duplicate");

        $copy = Folder::where('name', 'Team A (Copy)')->firstOrFail();
        $this->assertCount(0, $copy->assignedUsers);
    }

    public function test_duplicate_requires_admin(): void
    {
        $folder = Folder::create(['name' => 'Sprint']);

        $response = $this->actingAs($this->officer)
            ->post("/folders/{$folder->id}/duplicate");

        $response->assertStatus(403);
    }

    // ─── assignUsers() ──────────────────────────────────────────────────────

    public function test_assign_users_syncs_officer_to_folder(): void
    {
        $folder = Folder::create(['name' => 'Folder A']);

        $response = $this->actingAs($this->admin)
            ->post("/folders/{$folder->id}/assign-users", [
                'user_ids' => [$this->officer->id],
            ]);

        $response->assertRedirect('/folders');
        $this->assertDatabaseHas('folder_user', [
            'folder_id' => $folder->id,
            'user_id'   => $this->officer->id,
        ]);
    }

    public function test_assign_users_sync_replaces_existing_assignments(): void
    {
        $officer2 = User::create([
            'username' => 'officer2',
            'name'     => 'Officer Two',
            'role'     => UserRole::Officer->value,
            'password' => bcrypt('password'),
        ]);

        $folder = Folder::create(['name' => 'Folder B']);
        $folder->assignedUsers()->attach($this->officer->id);

        $this->actingAs($this->admin)
            ->post("/folders/{$folder->id}/assign-users", [
                'user_ids' => [$officer2->id],
            ]);

        // officer1 should be removed, officer2 added
        $this->assertDatabaseMissing('folder_user', [
            'folder_id' => $folder->id,
            'user_id'   => $this->officer->id,
        ]);
        $this->assertDatabaseHas('folder_user', [
            'folder_id' => $folder->id,
            'user_id'   => $officer2->id,
        ]);
    }

    public function test_assign_users_with_empty_list_removes_all(): void
    {
        $folder = Folder::create(['name' => 'Folder C']);
        $folder->assignedUsers()->attach($this->officer->id);

        $this->actingAs($this->admin)
            ->post("/folders/{$folder->id}/assign-users", [
                'user_ids' => [],
            ]);

        $this->assertDatabaseMissing('folder_user', ['folder_id' => $folder->id]);
    }

    public function test_assign_users_rejects_non_officer_id(): void
    {
        $folder = Folder::create(['name' => 'Folder D']);

        $response = $this->actingAs($this->admin)
            ->post("/folders/{$folder->id}/assign-users", [
                'user_ids' => [$this->admin->id],
            ]);

        $response->assertSessionHasErrors('user_ids.0');
    }

    public function test_assign_users_requires_admin(): void
    {
        $folder = Folder::create(['name' => 'Folder E']);

        $response = $this->actingAs($this->officer)
            ->post("/folders/{$folder->id}/assign-users", [
                'user_ids' => [$this->officer->id],
            ]);

        $response->assertStatus(403);
    }

    // ─── Officer visibility — show() ────────────────────────────────────────

    public function test_officer_assigned_to_folder_can_view_it_without_athletes(): void
    {
        $folder = Folder::create(['name' => 'Officer Folder']);
        $folder->assignedUsers()->attach($this->officer->id);

        $response = $this->actingAs($this->officer)
            ->get("/folders/{$folder->id}");

        // Should not be 403; allow 200 or any non-forbidden response
        $response->assertStatus(200);
    }

    public function test_officer_not_assigned_and_no_athletes_gets_403(): void
    {
        $folder = Folder::create(['name' => 'Hidden Folder']);

        $response = $this->actingAs($this->officer)
            ->get("/folders/{$folder->id}");

        $response->assertStatus(403);
    }

    // ─── Officer visibility — index() OR condition ───────────────────────────

    public function test_officer_sees_assigned_folder_in_index(): void
    {
        $folder = Folder::create(['name' => 'Assigned Folder']);
        $folder->assignedUsers()->attach($this->officer->id);

        $response = $this->actingAs($this->officer)->get('/folders');

        $response->assertStatus(200);
        $response->assertSee('Assigned Folder');
    }

    public function test_officer_does_not_see_unassigned_folder_with_no_athletes_in_index(): void
    {
        Folder::create(['name' => 'Hidden Folder']);

        $response = $this->actingAs($this->officer)->get('/folders');

        $response->assertStatus(200);
        $response->assertDontSee('Hidden Folder');
    }
}
