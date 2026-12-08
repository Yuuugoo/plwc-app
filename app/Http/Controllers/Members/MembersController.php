<?php

namespace App\Http\Controllers\Members;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use App\Models\Event;
use App\Models\NewFriend;
use App\Models\WorshipService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The members area: everything a signed-in, approved member can see.
 * Requires the "access members area" permission (every role has it).
 */
class MembersController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('Members/Home', [
            'worship' => ($service = WorshipService::current()) ? $this->presentService($service) : null,
            'announcements' => Announcement::visible()->with('author:id,name,avatar')->take(3)->get()->map(fn ($a) => $this->presentAnnouncement($a)),
            'events' => Event::upcoming()->take(4)->get()->map->present(),
            'newcomers' => NewFriend::latest()->take(4)->get()->map(fn ($f) => $this->presentNewcomer($f)),
        ]);
    }

    public function announcements(): Response
    {
        return Inertia::render('Members/Announcements', [
            'announcements' => Announcement::visible()->with('author:id,name,avatar')->paginate(10)
                ->through(fn ($a) => $this->presentAnnouncement($a)),
        ]);
    }

    public function worship(): Response
    {
        $current = WorshipService::current();

        return Inertia::render('Members/Worship/Index', [
            'current' => $current ? $this->presentService($current) : null,
            'services' => WorshipService::latestFirst()->paginate(12)->through(fn (WorshipService $s) => [
                'id' => $s->id,
                'service_date' => $s->service_date->toDateString(),
                'title' => $s->title,
                'leader' => $s->leader,
                'songs' => array_slice($s->songTitles(), 0, 4),
                'is_current' => $current?->is($s) ?? false,
            ]),
        ]);
    }

    public function worshipShow(WorshipService $service): Response
    {
        return Inertia::render('Members/Worship/Show', ['service' => $this->presentService($service)]);
    }

    public function events(): Response
    {
        return Inertia::render('Members/Events', [
            'events' => Event::upcoming()->take(60)->get()->map->present(),
        ]);
    }

    public function newcomers(): Response
    {
        return Inertia::render('Members/Newcomers', [
            'newcomers' => NewFriend::latest()->get()->map(fn ($f) => $this->presentNewcomer($f)),
        ]);
    }

    /** @return array<string, mixed> */
    private function presentService(WorshipService $s): array
    {
        return [
            'id' => $s->id,
            'service_date' => $s->service_date->toDateString(),
            'title' => $s->title,
            'leader' => $s->leader,
            'notes' => $s->notes,
            'items' => $s->items ?? [],
            'ministries' => $s->ministries ?? [],
            'ministry_blocks' => $s->ministry_blocks ?? [],
            'is_upcoming' => $s->service_date->gte(today()),
        ];
    }

    /** @return array<string, mixed> */
    private function presentAnnouncement(Announcement $a): array
    {
        return [
            'id' => $a->id,
            'title' => $a->title,
            'body' => $a->body,
            'is_pinned' => $a->is_pinned,
            'published_at' => $a->published_at?->toIso8601String(),
            'author' => $a->author?->name,
            'author_avatar' => $a->author?->avatarUrl(),
        ];
    }

    /** @return array<string, mixed> */
    private function presentNewcomer(NewFriend $f): array
    {
        return [
            'id' => $f->id,
            'name' => $f->name,
            'grade_level' => $f->grade_level,
            'introduction_content' => $f->introduction_content,
            'avatar_url' => $f->avatarUrl(),
            'created_at' => $f->created_at?->toIso8601String(),
        ];
    }
}
