<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

/** Announcements for the members area. Requires "manage announcements". */
class AnnouncementController extends Controller
{
    public function index(): Response
    {
        $announcements = Announcement::with('author:id,name')
            ->orderByDesc('is_pinned')
            ->orderByRaw('published_at is null desc')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->through(fn (Announcement $a) => [
                ...$this->present($a),
                'author' => $a->author?->name,
            ]);

        return Inertia::render('Admin/Announcements/Index', ['announcements' => $announcements]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Announcements/Form', ['announcement' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $announcement = new Announcement($this->validated($request));
        $announcement->user_id = $request->user()->id;
        $announcement->save();

        return redirect()->route('admin.announcements.index')->with('success', $this->message($announcement, 'saved'));
    }

    public function edit(Announcement $announcement): Response
    {
        return Inertia::render('Admin/Announcements/Form', ['announcement' => $this->present($announcement)]);
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $announcement->update($this->validated($request, $announcement));

        return redirect()->route('admin.announcements.index')->with('success', $this->message($announcement, 'updated'));
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $announcement->delete();

        return back()->with('success', 'Announcement deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Announcement $existing = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'is_pinned' => ['boolean'],
            'publish' => ['required', 'in:now,schedule,draft'],
            'published_at' => ['nullable', 'required_if:publish,schedule', 'date', 'after:now'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ], [
            'published_at.required_if' => 'Choose when to publish it.',
            'published_at.after' => 'The publish time must be in the future.',
            'expires_at.after' => 'The hide date must be in the future.',
        ]);

        $publishedAt = match ($data['publish']) {
            'draft' => null,
            'schedule' => Carbon::parse($data['published_at']),
            // Keep the original date when editing something already live.
            'now' => ($existing?->published_at && $existing->published_at->isPast()) ? $existing->published_at : now(),
        };

        return [
            'title' => $data['title'],
            'body' => $data['body'],
            'is_pinned' => (bool) ($data['is_pinned'] ?? false),
            'published_at' => $publishedAt,
            'expires_at' => isset($data['expires_at']) ? Carbon::parse($data['expires_at']) : null,
        ];
    }

    private function message(Announcement $a, string $verb): string
    {
        return match ($a->status()) {
            'draft' => "Draft {$verb}.",
            'scheduled' => 'Announcement scheduled for '.$a->published_at->format('M j, g:i A').'.',
            default => "Announcement {$verb} and visible to members.",
        };
    }

    /** @return array<string, mixed> */
    private function present(Announcement $a): array
    {
        return [
            'id' => $a->id,
            'title' => $a->title,
            'body' => $a->body,
            'is_pinned' => $a->is_pinned,
            'status' => $a->status(),
            'published_at' => $a->published_at?->toIso8601String(),
            'expires_at' => $a->expires_at?->toIso8601String(),
        ];
    }
}
