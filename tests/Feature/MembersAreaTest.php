<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Event;
use App\Models\User;
use App\Models\WorshipService;
use App\Support\Access;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MembersAreaTest extends TestCase
{
    use RefreshDatabase;

    private User $member;
    private User $secretary;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->member = User::factory()->create()->assignRole(Access::MEMBER);
        $this->secretary = User::factory()->create()->assignRole(Access::SECRETARY);
    }

    public function test_guests_are_sent_to_login(): void
    {
        $this->get(route('members.home'))->assertRedirect(route('login'));
        $this->get(route('members.newcomers'))->assertRedirect(route('login'));
    }

    public function test_signing_in_lands_on_the_members_area(): void
    {
        $this->post('/login', ['email' => $this->member->email, 'password' => 'password'])
            ->assertRedirect('/members');
    }

    public function test_members_are_redirected_from_the_admin_dashboard(): void
    {
        $this->actingAs($this->member)->get(route('dashboard'))->assertRedirect(route('members.home'));
        $this->actingAs($this->secretary)->get(route('dashboard'))->assertOk();
    }

    public function test_every_members_page_loads(): void
    {
        $service = WorshipService::create(['service_date' => today()->addDays(2), 'items' => [['type' => 'song', 'title' => 'Way Maker']]]);

        foreach (['members.home', 'members.announcements', 'members.worship', 'members.events', 'members.newcomers'] as $name) {
            $this->actingAs($this->member)->get(route($name))->assertOk();
        }
        $this->actingAs($this->member)->get(route('members.worship.show', $service))->assertOk();
    }

    public function test_old_newcomers_link_redirects(): void
    {
        $this->get('/new-friends-all')->assertRedirect('/members/newcomers');
    }

    public function test_only_live_announcements_are_shown_pinned_first(): void
    {
        Announcement::create(['title' => 'Old live', 'body' => 'x', 'published_at' => now()->subDays(3)]);
        Announcement::create(['title' => 'Pinned', 'body' => 'x', 'published_at' => now()->subDays(5), 'is_pinned' => true]);
        Announcement::create(['title' => 'Draft', 'body' => 'x', 'published_at' => null]);
        Announcement::create(['title' => 'Scheduled', 'body' => 'x', 'published_at' => now()->addDay()]);
        Announcement::create(['title' => 'Expired', 'body' => 'x', 'published_at' => now()->subDays(9), 'expires_at' => now()->subDay()]);

        $this->actingAs($this->member)->get(route('members.announcements'))
            ->assertInertia(fn ($page) => $page
                ->component('Members/Announcements')
                ->has('announcements.data', 2)
                ->where('announcements.data.0.title', 'Pinned')
                ->where('announcements.data.1.title', 'Old live'));
    }

    public function test_secretary_can_schedule_an_announcement(): void
    {
        $this->actingAs($this->secretary)->post(route('admin.announcements.store'), [
            'title' => 'Christmas',
            'body' => "Line one\nLine two",
            'publish' => 'schedule',
            'published_at' => now()->addDays(2)->format('Y-m-d\TH:i'),
        ])->assertRedirect(route('admin.announcements.index'));

        $this->assertSame('scheduled', Announcement::firstOrFail()->status());
    }

    public function test_current_worship_service_is_the_next_upcoming_one(): void
    {
        WorshipService::create(['service_date' => today()->subWeek(), 'items' => [['type' => 'song', 'title' => 'Old']]]);
        $next = WorshipService::create(['service_date' => today()->addDays(3), 'items' => [['type' => 'song', 'title' => 'Next']]]);
        WorshipService::create(['service_date' => today()->addDays(10), 'items' => [['type' => 'song', 'title' => 'Later']]]);

        $this->assertTrue(WorshipService::current()->is($next));

        $this->actingAs($this->member)->get(route('members.home'))
            ->assertInertia(fn ($page) => $page->where('worship.id', $next->id)->where('worship.items.0.title', 'Next'));
    }

    public function test_worship_flow_is_validated_and_cleaned(): void
    {
        $this->actingAs($this->secretary)->post(route('admin.worship.store'), [
            'service_date' => today()->addDays(3)->toDateString(),
            'items' => [
                ['type' => 'song', 'title' => 'Way Maker', 'detail' => 'Key of E', 'link' => 'https://youtu.be/x', 'evil' => '<script>'],
                ['type' => 'sermon', 'title' => 'Hope'],
            ],
        ])->assertRedirect(route('admin.worship.index'));

        $items = WorshipService::firstOrFail()->items;
        $this->assertCount(2, $items);
        $this->assertSame(['type', 'title', 'detail', 'link'], array_keys($items[0]));

        $this->actingAs($this->secretary)->post(route('admin.worship.store'), [
            'service_date' => today()->toDateString(),
            'items' => [['type' => 'dance', 'title' => ''], ['type' => 'song', 'title' => 'X', 'link' => 'javascript:alert(1)']],
        ])->assertSessionHasErrors(['items.0.type', 'items.0.title', 'items.1.link']);
    }

    public function test_worship_template_copies_items_with_a_new_date(): void
    {
        $source = WorshipService::create(['service_date' => today()->subWeek(), 'items' => [['type' => 'song', 'title' => 'Way Maker']]]);

        $this->actingAs($this->secretary)->get(route('admin.worship.create', ['from' => $source->id]))
            ->assertInertia(fn ($page) => $page
                ->where('service.id', null)
                ->where('service.items.0.title', 'Way Maker')
                ->whereNot('service.service_date', $source->service_date->toDateString()));
    }

    public function test_events_end_must_be_after_start_and_past_events_are_hidden(): void
    {
        $this->actingAs($this->secretary)->post(route('admin.events.store'), [
            'title' => 'Retreat',
            'starts_at' => now()->addDays(5)->format('Y-m-d\TH:i'),
            'ends_at' => now()->addDays(4)->format('Y-m-d\TH:i'),
        ])->assertSessionHasErrors('ends_at');

        Event::create(['title' => 'Past', 'starts_at' => now()->subDays(3)]);
        Event::create(['title' => 'Soon', 'starts_at' => now()->addDays(2)]);

        $this->actingAs($this->member)->get(route('members.events'))
            ->assertInertia(fn ($page) => $page->has('events', 1)->where('events.0.title', 'Soon'));
    }

    public function test_members_and_treasurers_cannot_manage_members_content(): void
    {
        $treasurer = User::factory()->create()->assignRole(Access::TREASURER);

        foreach ([$this->member, $treasurer] as $user) {
            $this->actingAs($user)->get(route('admin.announcements.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.worship.index'))->assertForbidden();
            $this->actingAs($user)->get(route('admin.events.index'))->assertForbidden();
        }
    }
}
