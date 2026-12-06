<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MeetingMinute;
use App\Support\Access;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Meeting minutes. Secretary writes ("write notes"); president / VP review
 * and approve ("review notes"). Editing approved minutes sends them back
 * to "Needs review".
 */
class MeetingMinuteController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));
        $status = in_array($request->query('status'), ['needs_review', 'approved'], true) ? $request->query('status') : 'all';

        $minutes = MeetingMinute::query()
            ->with('approver:id,name')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('title', 'like', "%{$search}%")
                ->orWhere('discussion', 'like', "%{$search}%")
                ->orWhere('decisions', 'like', "%{$search}%")
                ->orWhere('attendees', 'like', "%{$search}%")))
            ->orderByDesc('meeting_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (MeetingMinute $m) => [
                'id' => $m->id,
                'meeting_date' => $m->meeting_date->toDateString(),
                'title' => $m->title,
                'location' => $m->location,
                'open_actions' => collect($m->action_items)->where('done', false)->count(),
                ...$m->approvalInfo(),
            ]);

        return Inertia::render('Admin/Minutes/Index', [
            'minutes' => $minutes,
            'filters' => ['search' => $search, 'status' => $status],
            'needsReviewCount' => MeetingMinute::needsReview()->count(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Minutes/Form', ['minute' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $minute = new MeetingMinute($this->validated($request));
        $minute->forceFill(['created_by' => $request->user()->id, 'updated_by' => $request->user()->id])->save();

        return redirect()->route('admin.minutes.show', $minute)->with('success', 'Minutes saved and sent for review.');
    }

    public function show(MeetingMinute $minute): Response
    {
        $minute->load('approver:id,name', 'author:id,name', 'editor:id,name');

        return Inertia::render('Admin/Minutes/Show', [
            'minute' => [
                ...$this->present($minute),
                'author' => $minute->author?->name,
                'editor' => $minute->editor?->name,
                'updated_at' => $minute->updated_at?->toIso8601String(),
            ],
        ]);
    }

    public function edit(MeetingMinute $minute): Response
    {
        return Inertia::render('Admin/Minutes/Form', ['minute' => $this->present($minute)]);
    }

    public function update(Request $request, MeetingMinute $minute): RedirectResponse
    {
        $wasApproved = $minute->isApproved();
        $minute->fill($this->validated($request));

        if ($minute->isDirty()) {
            $minute->markNeedsReview();
            $minute->updated_by = $request->user()->id;
            $minute->save();
            $message = $wasApproved ? 'Minutes updated and sent back for review.' : 'Minutes updated.';
        } else {
            $message = 'No changes to save.';
        }

        return redirect()->route('admin.minutes.show', $minute)->with('success', $message);
    }

    public function destroy(MeetingMinute $minute): RedirectResponse
    {
        $minute->delete();

        return redirect()->route('admin.minutes.index')->with('success', 'Minutes deleted.');
    }

    public function approve(Request $request, MeetingMinute $minute): RedirectResponse
    {
        if (! $minute->isApproved()) {
            $minute->approve($request->user());
        }

        return back()->with('success', 'Minutes approved.');
    }

    /**
     * Tick an action item done / not done. This is follow-up tracking, so it
     * does not reset the approval.
     */
    public function toggleAction(Request $request, MeetingMinute $minute, int $index): RedirectResponse
    {
        abort_unless($request->user()->can(Access::WRITE_NOTES) || $request->user()->can(Access::REVIEW_NOTES), 403);

        $items = $minute->action_items ?? [];
        abort_unless(isset($items[$index]), 404);

        $items[$index]['done'] = ! ($items[$index]['done'] ?? false);
        $minute->forceFill(['action_items' => $items])->saveQuietly();

        return back();
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'meeting_date' => ['required', 'date'],
            'title' => ['required', 'string', 'max:150'],
            'location' => ['nullable', 'string', 'max:150'],
            'attendees' => ['nullable', 'string', 'max:2000'],
            'discussion' => ['nullable', 'string', 'max:20000'],
            'decisions' => ['nullable', 'string', 'max:10000'],
            'action_items' => ['nullable', 'array', 'max:50'],
            'action_items.*.task' => ['required', 'string', 'max:255'],
            'action_items.*.owner' => ['nullable', 'string', 'max:100'],
            'action_items.*.due_date' => ['nullable', 'date'],
            'action_items.*.done' => ['boolean'],
        ], ['action_items.*.task.required' => 'Describe the task or remove this row.']);

        $data['action_items'] = array_map(fn ($item) => [
            'task' => $item['task'],
            'owner' => $item['owner'] ?? null,
            'due_date' => $item['due_date'] ?? null,
            'done' => (bool) ($item['done'] ?? false),
        ], array_values($data['action_items'] ?? []));

        return $data;
    }

    /** @return array<string, mixed> */
    private function present(MeetingMinute $m): array
    {
        return [
            'id' => $m->id,
            'meeting_date' => $m->meeting_date->toDateString(),
            'title' => $m->title,
            'location' => $m->location,
            'attendees' => $m->attendees,
            'discussion' => $m->discussion,
            'decisions' => $m->decisions,
            'action_items' => $m->action_items ?? [],
            ...$m->approvalInfo(),
        ];
    }
}
