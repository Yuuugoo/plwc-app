<?php

namespace Tests\Feature;

use App\Models\Gallery;
use App\Models\NewFriend;
use App\Models\User;
use App\Support\Access;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminContentTest extends TestCase
{
    use RefreshDatabase;

    private User $secretary;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        Storage::fake('public');
        $this->secretary = User::factory()->create()->assignRole(Access::SECRETARY);
    }

    public function test_creating_an_album_stores_photos_as_a_plain_array(): void
    {
        $this->actingAs($this->secretary)->post(route('admin.gallery.store'), [
            'name' => 'Youth Retreat',
            'type' => 'Retreat',
            'description' => 'Fun weekend',
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertRedirect(route('admin.gallery.index'));

        $album = Gallery::firstOrFail();
        $this->assertCount(2, $album->event_images);
        $this->assertIsArray($album->event_images);
        foreach ($album->event_images as $path) {
            Storage::disk('public')->assertExists($path);
        }
    }

    public function test_svg_and_oversized_files_are_rejected(): void
    {
        $this->actingAs($this->secretary)->post(route('admin.gallery.store'), [
            'name' => 'Bad',
            'type' => 'Other',
            'images' => [
                UploadedFile::fake()->create('evil.svg', 5, 'image/svg+xml'),
                UploadedFile::fake()->image('huge.jpg')->size(9000),
            ],
        ])->assertSessionHasErrors(['images.0', 'images.1']);

        $this->assertDatabaseCount('galleries', 0);
    }

    public function test_updating_an_album_adds_and_removes_photos(): void
    {
        $keep = UploadedFile::fake()->image('keep.jpg')->store(Gallery::IMAGE_DIRECTORY, 'public');
        $drop = UploadedFile::fake()->image('drop.jpg')->store(Gallery::IMAGE_DIRECTORY, 'public');
        $album = Gallery::create(['event_name' => 'Camp', 'event_type' => 'Retreat', 'event_images' => [$keep, $drop]]);

        $this->actingAs($this->secretary)->post(route('admin.gallery.update', $album), [
            '_method' => 'put',
            'name' => 'Camp 2026',
            'type' => 'Retreat',
            'remove_images' => [$drop],
            'images' => [UploadedFile::fake()->image('new.jpg')],
        ])->assertRedirect(route('admin.gallery.index'));

        $album->refresh();
        $this->assertSame('Camp 2026', $album->event_name);
        $this->assertCount(2, $album->event_images);
        $this->assertContains($keep, $album->event_images);
        $this->assertNotContains($drop, $album->event_images);
        Storage::disk('public')->assertMissing($drop);
        Storage::disk('public')->assertExists($keep);
    }

    public function test_cannot_remove_files_that_do_not_belong_to_the_album(): void
    {
        $album = Gallery::create(['event_name' => 'Camp', 'event_type' => 'Retreat', 'event_images' => []]);

        $this->actingAs($this->secretary)->post(route('admin.gallery.update', $album), [
            '_method' => 'put',
            'name' => 'Camp',
            'type' => 'Retreat',
            'remove_images' => ['../.env'],
        ])->assertSessionHasErrors('remove_images.0');
    }

    public function test_deleting_an_album_deletes_its_photos(): void
    {
        $path = UploadedFile::fake()->image('a.jpg')->store(Gallery::IMAGE_DIRECTORY, 'public');
        $album = Gallery::create(['event_name' => 'Camp', 'event_type' => 'Retreat', 'event_images' => [$path]]);

        $this->actingAs($this->secretary)->delete(route('admin.gallery.destroy', $album))->assertRedirect();

        $this->assertModelMissing($album);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_public_gallery_receives_image_urls(): void
    {
        $path = UploadedFile::fake()->image('a.jpg')->store(Gallery::IMAGE_DIRECTORY, 'public');
        Gallery::create(['event_name' => 'Camp', 'event_type' => 'Retreat', 'event_images' => [$path]]);

        $this->get(route('gallery'))->assertInertia(fn ($page) => $page
            ->component('Gallery')
            ->where('events.0.images.0', Storage::disk('public')->url($path)));
    }

    public function test_newcomer_update_saves_the_right_fields_and_replaces_the_photo(): void
    {
        $old = UploadedFile::fake()->image('old.jpg')->store(NewFriend::AVATAR_DIRECTORY, 'public');
        $friend = NewFriend::create([
            'name' => 'Mark', 'grade_level' => NewFriend::GRADE_LEVELS[0],
            'introduction_content' => 'Hi', 'friend_avatar' => $old,
        ]);

        $this->actingAs($this->secretary)->post(route('admin.newcomers.update', $friend), [
            '_method' => 'put',
            'name' => 'Mark Cruz',
            'grade_level' => NewFriend::GRADE_LEVELS[3],
            'introduction_content' => 'Hello everyone',
            'avatar' => UploadedFile::fake()->image('new.jpg'),
        ])->assertRedirect(route('admin.newcomers.index'));

        $friend->refresh();
        $this->assertSame('Mark Cruz', $friend->name);
        $this->assertSame(NewFriend::GRADE_LEVELS[3], $friend->grade_level);
        $this->assertSame('Hello everyone', $friend->introduction_content);
        $this->assertNotSame($old, $friend->friend_avatar);
        Storage::disk('public')->assertMissing($old);
        Storage::disk('public')->assertExists($friend->friend_avatar);
    }

    public function test_newcomer_photo_can_be_removed_and_is_deleted_with_the_record(): void
    {
        $photo = UploadedFile::fake()->image('p.jpg')->store(NewFriend::AVATAR_DIRECTORY, 'public');
        $friend = NewFriend::create([
            'name' => 'Ana', 'grade_level' => NewFriend::GRADE_LEVELS[1],
            'introduction_content' => 'Hi', 'friend_avatar' => $photo,
        ]);

        $this->actingAs($this->secretary)->post(route('admin.newcomers.update', $friend), [
            '_method' => 'put', 'name' => 'Ana', 'grade_level' => NewFriend::GRADE_LEVELS[1],
            'introduction_content' => 'Hi', 'remove_avatar' => 1,
        ]);
        $this->assertNull($friend->fresh()->friend_avatar);
        Storage::disk('public')->assertMissing($photo);

        $other = UploadedFile::fake()->image('q.jpg')->store(NewFriend::AVATAR_DIRECTORY, 'public');
        $friend->update(['friend_avatar' => $other]);
        $this->actingAs($this->secretary)->delete(route('admin.newcomers.destroy', $friend));
        Storage::disk('public')->assertMissing($other);
    }

    public function test_treasurer_cannot_manage_gallery_or_newcomers(): void
    {
        $treasurer = User::factory()->create()->assignRole(Access::TREASURER);

        $this->actingAs($treasurer)->get(route('admin.gallery.index'))->assertForbidden();
        $this->actingAs($treasurer)->get(route('admin.newcomers.index'))->assertForbidden();
        $this->actingAs($treasurer)->get(route('dashboard'))->assertOk();
    }
}
