<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\User;
use App\Support\Access;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePictureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');
    }

    private function userWithRole(string $role): User
    {
        return User::factory()->create()->assignRole($role);
    }

    public function test_members_can_upload_replace_and_remove_their_picture(): void
    {
        $member = $this->userWithRole(Access::MEMBER);

        $this->actingAs($member)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('me.jpg', 1200, 1200),
        ])->assertSessionHas('success', 'Profile picture updated.');

        $first = $member->fresh()->avatar;
        $this->assertStringStartsWith(User::AVATAR_DIRECTORY.'/', $first);
        Storage::disk('public')->assertExists($first);

        // Shared with every page, so the menus can show it.
        $this->actingAs($member)->get(route('members.home'))
            ->assertInertia(fn ($p) => $p->where('auth.user.avatar_url', $member->fresh()->avatarUrl()));

        // Replacing deletes the old file.
        $this->actingAs($member)->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->image('new.png', 400, 400)]);
        $second = $member->fresh()->avatar;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);

        $this->actingAs($member)->delete(route('profile.avatar.destroy'))->assertSessionHas('success');
        $this->assertNull($member->fresh()->avatar);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_only_photos_up_to_4mb_are_accepted(): void
    {
        $member = $this->userWithRole(Access::MEMBER);

        $this->actingAs($member)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->create('evil.svg', 5, 'image/svg+xml'),
        ])->assertSessionHasErrors('avatar');

        $this->actingAs($member)->post(route('profile.avatar.update'), [
            'avatar' => UploadedFile::fake()->image('huge.jpg')->size(5000),
        ])->assertSessionHasErrors('avatar');

        $this->assertNull($member->fresh()->avatar);
    }

    public function test_deleting_an_account_deletes_the_picture(): void
    {
        $member = $this->userWithRole(Access::MEMBER);
        $this->actingAs($member)->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->image('me.jpg')]);
        $path = $member->fresh()->avatar;

        $member->fresh()->delete();

        Storage::disk('public')->assertMissing($path);
    }

    public function test_announcements_show_the_author_picture(): void
    {
        $secretary = $this->userWithRole(Access::SECRETARY);
        $this->actingAs($secretary)->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->image('me.jpg')]);
        Announcement::create(['title' => 'Hello', 'body' => 'x', 'published_at' => now()->subHour()])->forceFill(['user_id' => $secretary->id])->save();

        $member = $this->userWithRole(Access::MEMBER);
        $this->actingAs($member)->get(route('members.announcements'))->assertInertia(fn ($p) => $p
            ->where('announcements.data.0.author', $secretary->name)
            ->where('announcements.data.0.author_avatar', $secretary->fresh()->avatarUrl()));
    }

    public function test_officers_can_remove_an_unsuitable_picture_but_not_a_super_admins(): void
    {
        $member = $this->userWithRole(Access::MEMBER);
        $this->actingAs($member)->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->image('me.jpg')]);
        $super = $this->userWithRole(Access::SUPER_ADMIN);
        $this->actingAs($super)->post(route('profile.avatar.update'), ['avatar' => UploadedFile::fake()->image('boss.jpg')]);

        $admin = $this->userWithRole(Access::ADMIN);
        $this->actingAs($admin)->delete(route('admin.users.avatar.destroy', $member))->assertSessionHas('success');
        $this->assertNull($member->fresh()->avatar);

        $this->actingAs($admin)->delete(route('admin.users.avatar.destroy', $super))->assertForbidden();
        $this->assertNotNull($super->fresh()->avatar);

        // Members and treasurers cannot remove other people's pictures.
        $treasurer = $this->userWithRole(Access::TREASURER);
        $this->actingAs($treasurer)->delete(route('admin.users.avatar.destroy', $super))->assertForbidden();
    }
}
