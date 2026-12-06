<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Support\Images;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Church calendar. Requires "manage events". */
class EventController extends Controller
{
    public const MAX_IMAGE_KB = 8192;

    public function index(Request $request): Response
    {
        $when = $request->query('when') === 'past' ? 'past' : 'upcoming';

        $events = Event::query()
            ->when($when === 'upcoming', fn ($q) => $q->upcoming())
            ->when($when === 'past', fn ($q) => $q
                ->where('starts_at', '<', now()->startOfDay())
                ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '<', now()))
                ->orderByDesc('starts_at'))
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Event $e) => $e->present());

        return Inertia::render('Admin/Events/Index', [
            'events' => $events,
            'when' => $when,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Events/Form', ['event' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = new Event($this->validated($request));
        $event->user_id = $request->user()->id;
        if ($request->hasFile('image')) {
            $event->image = Images::store($request->file('image'), Event::IMAGE_DIRECTORY);
        }
        $event->save();

        return redirect()->route('admin.events.index')->with('success', 'Event added.');
    }

    public function edit(Event $event): Response
    {
        return Inertia::render('Admin/Events/Form', ['event' => $event->present()]);
    }

    public function update(Request $request, Event $event): RedirectResponse
    {
        $event->fill($this->validated($request));

        $oldImage = $event->image;
        if ($request->hasFile('image')) {
            $event->image = Images::store($request->file('image'), Event::IMAGE_DIRECTORY);
        } elseif ($request->boolean('remove_image')) {
            $event->image = null;
        }
        $event->save();

        if ($oldImage && $oldImage !== $event->image) {
            Images::delete([$oldImage]);
        }

        return redirect()->route('admin.events.index')->with('success', 'Event updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return back()->with('success', 'Event deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:3000'],
            'location' => ['nullable', 'string', 'max:150'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'is_public' => ['boolean'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_IMAGE_KB],
            'remove_image' => ['boolean'],
        ], ['ends_at.after' => 'The end must be after the start.']);

        $data['is_public'] = (bool) ($data['is_public'] ?? false);
        unset($data['image'], $data['remove_image']);

        return $data;
    }
}
