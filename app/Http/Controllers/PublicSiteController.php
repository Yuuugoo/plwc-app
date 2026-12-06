<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\HistoryMilestone;
use App\Models\HistoryPhotoGroup;
use App\Models\SiteSetting;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Public pages whose content comes from the admin. Only events marked
 * "show on the public website" are sent here.
 */
class PublicSiteController extends Controller
{
    public function home(): Response
    {
        return Inertia::render('LandingPage', [
            'canLogin' => Route::has('login'),
            'events' => $this->publicEvents(3),
        ]);
    }

    public function events(): Response
    {
        return Inertia::render('Event', [
            'canLogin' => Route::has('login'),
            'events' => $this->publicEvents(60),
        ]);
    }

    public function history(): Response
    {
        return Inertia::render('About/History', [
            'canLogin' => Route::has('login'),
            'intro' => SiteSetting::group('history'),
            'milestones' => HistoryMilestone::orderBy('position')->orderBy('id')->get()->map->present(),
            'photoGroups' => HistoryPhotoGroup::with('photos')->orderBy('position')->orderBy('id')->get()
                ->filter(fn (HistoryPhotoGroup $g) => $g->photos->isNotEmpty())
                ->map->present()->values(),
        ]);
    }

    private function publicEvents(int $limit): array
    {
        return Event::public()->upcoming()->take($limit)->get()
            ->map(fn (Event $e) => collect($e->present())->except('is_public')->all())
            ->all();
    }
}
