<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Announcement;
use App\Models\MeetingMinute;
use App\Models\User;
use App\Support\Access;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role);
    }

    private function descriptions(): array
    {
        return ActivityLog::orderBy('id')->pluck('description')->all();
    }

    public function test_only_the_super_admin_can_open_the_activity_log(): void
    {
        foreach ([Access::ADMIN, Access::PRESIDENT, Access::VICE_PRESIDENT, Access::SECRETARY, Access::TREASURER, Access::MEMBER] as $role) {
            $this->actingAs($this->userWithRole($role))->get(route('admin.activity.index'))->assertForbidden();
        }
        $this->get(route('admin.activity.index'))->assertForbidden();
        auth()->logout();
        $this->get(route('admin.activity.index'))->assertRedirect(route('login'));

        $super = $this->userWithRole(Access::SUPER_ADMIN);
        $this->actingAs($super)->get(route('admin.activity.index'))
            ->assertOk()
            ->assertInertia(fn ($p) => $p->component('Admin/Activity/Index')->where('auth.can.view activity log', true));

        $this->actingAs($this->userWithRole(Access::ADMIN))->get(route('admin.users.index'))
            ->assertInertia(fn ($p) => $p->where('auth.can.view activity log', false));
    }

    public function test_sign_ins_and_failed_attempts_are_logged(): void
    {
        $member = $this->userWithRole(Access::MEMBER, ['name' => 'Ana', 'email' => 'ana@example.test']);
        $pending = User::factory()->create(['email' => 'new@example.test', 'status' => User::STATUS_PENDING]);

        $this->post(route('login'), ['email' => 'ana@example.test', 'password' => 'wrong']);
        $this->post(route('login'), ['email' => 'nobody@example.test', 'password' => 'wrong']);
        $this->post(route('login'), ['email' => 'new@example.test', 'password' => 'password']);
        $this->post(route('login'), ['email' => 'ana@example.test', 'password' => 'password']);
        $this->post(route('logout'));

        $this->assertSame([
            'Failed sign-in: wrong password',
            'Failed sign-in with unknown email nobody@example.test',
            'Tried to sign in, but the account is still waiting for approval',
            'Signed in',
            'Signed out',
        ], $this->descriptions());

        $this->assertSame($member->id, ActivityLog::where('action', 'signed_in')->value('user_id'));
        $this->assertSame($pending->id, ActivityLog::where('action', 'sign_in_blocked')->value('user_id'));
    }

    public function test_content_changes_are_logged_with_who_did_them(): void
    {
        $secretary = $this->userWithRole(Access::SECRETARY, ['name' => 'Sec']);
        $payload = ['title' => 'Christmas party', 'body' => 'Bring food', 'publish' => 'now'];

        $this->actingAs($secretary)->post(route('admin.announcements.store'), $payload);
        $announcement = Announcement::firstOrFail();
        $this->actingAs($secretary)->put(route('admin.announcements.update', $announcement), [...$payload, 'body' => 'Bring a dish']);
        $this->actingAs($secretary)->put(route('admin.announcements.update', $announcement), [...$payload, 'body' => 'Bring a dish']); // no change
        $this->actingAs($secretary)->delete(route('admin.announcements.destroy', $announcement));

        $this->assertSame([
            'Added announcement “Christmas party”',
            'Edited announcement “Christmas party” (body)',
            'Deleted announcement “Christmas party”',
        ], $this->descriptions());
        $this->assertSame(['Sec'], ActivityLog::distinct()->pluck('user_name')->all());
        $this->assertSame(['announcements'], ActivityLog::distinct()->pluck('area')->all());
    }

    public function test_approvals_and_role_changes_are_logged(): void
    {
        $secretary = $this->userWithRole(Access::SECRETARY);
        $this->actingAs($secretary)->post(route('admin.minutes.store'), [
            'meeting_date' => '2026-12-06', 'title' => 'Officers meeting', 'discussion' => 'Program',
        ]);
        $president = $this->userWithRole(Access::PRESIDENT, ['name' => 'Pres']);
        $this->actingAs($president)->post(route('admin.minutes.approve', MeetingMinute::firstOrFail()));

        $super = $this->userWithRole(Access::SUPER_ADMIN);
        $member = $this->userWithRole(Access::MEMBER, ['name' => 'Ben']);
        $this->actingAs($super)->put(route('admin.users.roles', $member), ['roles' => [Access::TREASURER]]);

        $this->assertSame([
            'Added meeting minutes “Officers meeting”',
            'Approved meeting minutes “Officers meeting”',
            "Changed Ben's role from Member to Treasurer",
        ], $this->descriptions());
        $this->assertSame('Pres', ActivityLog::where('action', 'approved')->value('user_name'));
    }

    public function test_entries_stay_readable_after_the_account_is_deleted_and_can_be_filtered(): void
    {
        $admin = $this->userWithRole(Access::ADMIN, ['name' => 'Old Admin']);
        $this->actingAs($admin)->post(route('admin.announcements.store'), ['title' => 'Hi', 'body' => 'x', 'publish' => 'now']);

        $super = $this->userWithRole(Access::SUPER_ADMIN);
        $this->actingAs($super)->delete(route('admin.users.destroy', $admin));

        $this->actingAs($super)->get(route('admin.activity.index', ['area' => 'announcements']))
            ->assertInertia(fn ($p) => $p
                ->has('logs.data', 1)
                ->where('logs.data.0.user', 'Old Admin')
                ->where('logs.data.0.user_id', null));

        $this->actingAs($super)->get(route('admin.activity.index', ['search' => 'Deleted the account']))
            ->assertInertia(fn ($p) => $p->has('logs.data', 1));
    }

    public function test_seeders_and_the_command_line_do_not_fill_the_log(): void
    {
        Announcement::create(['title' => 'Seeded', 'body' => 'x']);

        $this->assertSame(0, ActivityLog::count());
    }
}
