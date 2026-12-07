<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Access;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccountApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    public function test_pending_user_cannot_sign_in(): void
    {
        $user = User::factory()->pending()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_rejected_user_cannot_sign_in(): void
    {
        $user = User::factory()->create(['status' => User::STATUS_REJECTED]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_user_whose_access_is_revoked_is_signed_out(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        $user->forceFill(['status' => User::STATUS_REJECTED])->save();

        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_member_cannot_open_admin_pages(): void
    {
        $member = $this->userWithRole(Access::MEMBER);

        $this->actingAs($member)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.gallery.index'))->assertForbidden();
        $this->actingAs($member)->get(route('admin.newcomers.index'))->assertForbidden();
    }

    public function test_user_without_role_cannot_delete_gallery_items(): void
    {
        $user = User::factory()->create();
        $gallery = \App\Models\Gallery::create([
            'event_name' => 'Retreat',
            'event_description' => 'Test',
            'event_images' => [],
            'event_type' => 'Retreat',
        ]);

        $this->actingAs($user)->delete(route('admin.gallery.destroy', $gallery))->assertForbidden();
        $this->assertModelExists($gallery);
    }

    public function test_president_can_approve_but_not_manage_gallery(): void
    {
        $president = $this->userWithRole(Access::PRESIDENT);
        $pending = User::factory()->pending()->create();

        $this->actingAs($president)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($president)->post(route('admin.users.approve', $pending))->assertRedirect();

        $pending->refresh();
        $this->assertSame(User::STATUS_APPROVED, $pending->status);
        $this->assertSame($president->id, $pending->approved_by);
        $this->assertTrue($pending->hasRole(Access::MEMBER));

        $this->actingAs($president)->get(route('admin.gallery.index'))->assertForbidden();
    }

    public function test_only_super_admin_can_change_roles(): void
    {
        $admin = $this->userWithRole(Access::ADMIN);
        $super = $this->userWithRole(Access::SUPER_ADMIN);
        $member = $this->userWithRole(Access::MEMBER);

        $this->actingAs($admin)
            ->put(route('admin.users.roles', $member), ['roles' => [Access::ADMIN]])
            ->assertForbidden();

        $this->actingAs($super)
            ->put(route('admin.users.roles', $member), ['roles' => [Access::TREASURER]])
            ->assertRedirect();

        $this->assertTrue($member->fresh()->hasRole(Access::TREASURER));
    }

    public function test_admin_cannot_revoke_a_super_admin(): void
    {
        $admin = $this->userWithRole(Access::ADMIN);
        $super = $this->userWithRole(Access::SUPER_ADMIN);

        $this->actingAs($admin)->post(route('admin.users.reject', $super))->assertForbidden();
        $this->assertTrue($super->fresh()->isApproved());
    }

    public function test_no_officer_can_revoke_or_delete_a_super_admin(): void
    {
        $super = $this->userWithRole(Access::SUPER_ADMIN);

        foreach ([Access::ADMIN, Access::PRESIDENT, Access::VICE_PRESIDENT] as $role) {
            $officer = $this->userWithRole($role);
            $this->actingAs($officer)->post(route('admin.users.reject', $super))->assertForbidden();
            $this->actingAs($officer)->delete(route('admin.users.destroy', $super))->assertForbidden();
            $this->actingAs($officer)->put(route('admin.users.roles', $super), ['roles' => []])->assertForbidden();
        }

        $this->assertTrue($super->fresh()->isApproved());
        $this->assertTrue($super->fresh()->hasRole(Access::SUPER_ADMIN));
    }

    public function test_users_cannot_change_their_own_roles_or_reject_themselves(): void
    {
        $super = $this->userWithRole(Access::SUPER_ADMIN);

        $this->actingAs($super)->put(route('admin.users.roles', $super), ['roles' => []])->assertForbidden();
        $this->actingAs($super)->post(route('admin.users.reject', $super))->assertForbidden();
    }

    public function test_super_admin_can_create_an_approved_account(): void
    {
        $super = $this->userWithRole(Access::SUPER_ADMIN);

        $this->actingAs($super)->post(route('admin.users.store'), [
            'name' => 'New Secretary',
            'email' => 'sec@example.com',
            'password' => 'temporary-pass',
            'role' => Access::SECRETARY,
        ])->assertRedirect();

        $created = User::where('email', 'sec@example.com')->firstOrFail();
        $this->assertTrue($created->isApproved());
        $this->assertTrue($created->hasRole(Access::SECRETARY));
        $this->assertTrue($created->can(Access::WRITE_NOTES));
        $this->assertFalse($created->can(Access::EDIT_BUDGET));
    }
}
