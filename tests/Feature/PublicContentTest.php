<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\HistoryMilestone;
use App\Models\HistoryPhoto;
use App\Models\HistoryPhotoGroup;
use App\Models\User;
use App\Support\Access;
use App\Support\Images;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicContentTest extends TestCase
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

    // ---- Events on the public site ----

    public function test_only_upcoming_public_events_reach_the_public_site(): void
    {
        Event::create(['title' => 'Members only', 'starts_at' => now()->addDays(2), 'is_public' => false]);
        Event::create(['title' => 'Past public', 'starts_at' => now()->subDays(5), 'is_public' => true]);
        foreach (range(1, 4) as $i) {
            Event::create(['title' => "Public {$i}", 'starts_at' => now()->addDays($i), 'is_public' => true]);
        }

        $this->get(route('home'))->assertInertia(fn ($p) => $p
            ->component('LandingPage')
            ->has('events', 3)
            ->where('events.0.title', 'Public 1')
            ->missing('events.0.is_public'));

        $this->get(route('event'))->assertInertia(fn ($p) => $p->component('Event')->has('events', 4));
    }

    public function test_event_cover_photo_upload_replace_and_remove(): void
    {
        $this->actingAs($this->secretary)->post(route('admin.events.store'), [
            'title' => 'Retreat', 'starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'is_public' => 1,
            'image' => UploadedFile::fake()->image('cover.jpg', 1200, 800),
        ])->assertRedirect(route('admin.events.index'));

        $event = Event::firstOrFail();
        $first = $event->image;
        Storage::disk('public')->assertExists($first);
        $this->assertTrue($event->is_public);

        $this->actingAs($this->secretary)->post(route('admin.events.update', $event), [
            '_method' => 'put', 'title' => 'Retreat', 'starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'),
            'image' => UploadedFile::fake()->image('new.jpg', 600, 400),
        ]);
        $second = $event->fresh()->image;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);

        $this->actingAs($this->secretary)->post(route('admin.events.update', $event), [
            '_method' => 'put', 'title' => 'Retreat', 'starts_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'remove_image' => 1,
        ]);
        $this->assertNull($event->fresh()->image);
        Storage::disk('public')->assertMissing($second);
    }

    // ---- Image processing ----

    public function test_large_photos_are_scaled_down_with_a_thumbnail(): void
    {
        if (! Images::canProcess()) {
            $this->markTestSkipped('GD is not enabled.');
        }

        $path = Images::store(UploadedFile::fake()->image('big.jpg', 4000, 3000), 'event_images');

        [$width, $height] = getimagesize(Storage::disk('public')->path($path));
        $this->assertSame([2560, 1920], [$width, $height]);

        $thumb = Images::thumbPath($path);
        Storage::disk('public')->assertExists($thumb);
        $this->assertSame(Images::THUMB_SIZE, getimagesize(Storage::disk('public')->path($thumb))[0]);
        $this->assertStringContainsString('/thumbs/', Images::thumbUrl($path));

        Images::delete([$path]);
        Storage::disk('public')->assertMissing($path);
        Storage::disk('public')->assertMissing($thumb);
    }

    public function test_thumbnail_command_backfills_existing_photos(): void
    {
        if (! Images::canProcess()) {
            $this->markTestSkipped('GD is not enabled.');
        }

        $path = UploadedFile::fake()->image('old.jpg', 1600, 1200)->store('history', 'public');
        HistoryPhotoGroup::create(['title' => 'Early years'])->photos()->create(['path' => $path]);

        $this->artisan('images:thumbnails')->assertSuccessful();
        Storage::disk('public')->assertExists(Images::thumbPath($path));
    }

    // ---- Church history ----

    public function test_history_page_uses_defaults_then_admin_content(): void
    {
        $this->get(route('about.history'))->assertInertia(fn ($p) => $p
            ->component('About/History')
            ->where('intro.title', 'A Legacy of Faith')
            ->has('milestones', 0)
            ->has('photoGroups', 0));

        $this->actingAs($this->secretary)->put(route('admin.history.intro'), [
            'title' => 'Our story since 1998', 'description' => 'Short', 'story' => "Para 1\n\nPara 2",
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->secretary)->put(route('admin.history.timeline'), ['milestones' => [
            ['period' => '1998', 'title' => 'Founded', 'description' => 'Started in a home', 'details' => [['year' => '1998', 'text' => 'First service'], ['text' => 'No year']]],
            ['period' => '2020–2022', 'title' => 'Online church', 'details' => []],
        ]])->assertSessionHasNoErrors();

        $empty = HistoryPhotoGroup::create(['title' => 'Empty', 'position' => 0]);
        $group = HistoryPhotoGroup::create(['title' => 'Early years', 'position' => 1]);
        $group->photos()->create(['path' => 'history/a.jpg', 'caption' => 'First building']);

        $this->get(route('about.history'))->assertInertia(fn ($p) => $p
            ->where('intro.title', 'Our story since 1998')
            ->where('intro.story', "Para 1\n\nPara 2")
            ->has('milestones', 2)
            ->where('milestones.0.details.1', ['year' => '', 'text' => 'No year'])
            ->has('photoGroups', 1) // sections without photos are hidden
            ->where('photoGroups.0.title', 'Early years')
            ->where('photoGroups.0.photos.0.caption', 'First building'));
    }

    public function test_timeline_save_replaces_the_list_and_validates(): void
    {
        HistoryMilestone::create(['period' => 'Old', 'title' => 'Old']);

        $this->actingAs($this->secretary)->put(route('admin.history.timeline'), ['milestones' => [
            ['period' => '', 'title' => '', 'details' => [['year' => '2000', 'text' => '']]],
        ]])->assertSessionHasErrors(['milestones.0.period', 'milestones.0.title', 'milestones.0.details.0.text']);
        $this->assertSame(1, HistoryMilestone::count());

        $this->actingAs($this->secretary)->put(route('admin.history.timeline'), ['milestones' => []])->assertSessionHasNoErrors();
        $this->assertSame(0, HistoryMilestone::count());
    }

    public function test_history_photos_upload_edit_reorder_and_delete(): void
    {
        $this->actingAs($this->secretary)->post(route('admin.history.groups.store'), ['title' => 'The early years']);
        $this->actingAs($this->secretary)->post(route('admin.history.groups.store'), ['title' => 'Today']);
        [$early, $today] = HistoryPhotoGroup::orderBy('position')->get();

        $this->actingAs($this->secretary)->post(route('admin.history.photos.store', $early), [
            'images' => [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')],
        ])->assertSessionHas('success', '2 photos added.');
        [$a, $b] = $early->photos()->get();
        Storage::disk('public')->assertExists($a->path);

        // Reorder photos and sections.
        $this->actingAs($this->secretary)->post(route('admin.history.photos.move', $b), ['direction' => 'up']);
        $this->assertSame([$b->id, $a->id], $early->photos()->pluck('id')->all());
        $this->actingAs($this->secretary)->post(route('admin.history.groups.move', $today), ['direction' => 'up']);
        $this->assertSame([$today->id, $early->id], HistoryPhotoGroup::orderBy('position')->pluck('id')->all());

        // Caption and move to another section.
        $this->actingAs($this->secretary)->put(route('admin.history.photos.update', $a), ['caption' => 'First building', 'group_id' => $today->id]);
        $a->refresh();
        $this->assertSame('First building', $a->caption);
        $this->assertSame($today->id, $a->history_photo_group_id);

        // Deleting a photo, then a section, removes the files.
        $this->actingAs($this->secretary)->delete(route('admin.history.photos.destroy', $a));
        Storage::disk('public')->assertMissing($a->path);
        $this->actingAs($this->secretary)->delete(route('admin.history.groups.destroy', $early));
        $this->assertSame(0, HistoryPhoto::count());
        Storage::disk('public')->assertMissing($b->path);
    }

    public function test_svg_uploads_are_rejected_and_only_content_managers_can_edit(): void
    {
        $group = HistoryPhotoGroup::create(['title' => 'X']);
        $this->actingAs($this->secretary)->post(route('admin.history.photos.store', $group), [
            'images' => [UploadedFile::fake()->create('evil.svg', 5, 'image/svg+xml')],
        ])->assertSessionHasErrors('images.0');

        foreach ([Access::TREASURER, Access::PRESIDENT, Access::MEMBER] as $role) {
            $user = User::factory()->create()->assignRole($role);
            $this->actingAs($user)->get(route('admin.history.edit'))->assertForbidden();
            $this->actingAs($user)->put(route('admin.history.intro'), ['title' => 'Hacked'])->assertForbidden();
        }
        $this->actingAs($this->secretary)->get(route('admin.history.edit'))->assertOk();
    }
}
