<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WorshipService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Weekly worship flow (songs, readings, sermon…). Requires "manage worship". */
class WorshipServiceController extends Controller
{
    public const MAX_ITEMS = 40;

    public function index(): Response
    {
        $services = WorshipService::query()
            ->latestFirst()
            ->paginate(15)
            ->through(fn (WorshipService $s) => [
                'id' => $s->id,
                'service_date' => $s->service_date->toDateString(),
                'title' => $s->title,
                'leader' => $s->leader,
                'song_count' => collect($s->items)->where('type', 'song')->count(),
                'item_count' => count($s->items ?? []),
                'is_upcoming' => $s->service_date->gte(today()),
            ]);

        return Inertia::render('Admin/Worship/Index', ['services' => $services]);
    }

    public function create(Request $request): Response
    {
        // "Start from" an earlier service: copy its flow, new date.
        $source = $request->integer('from') ? WorshipService::find($request->integer('from')) : null;

        return Inertia::render('Admin/Worship/Form', [
            'service' => $source ? [
                ...$this->present($source),
                'id' => null,
                'service_date' => today()->next('Sunday')->toDateString(),
            ] : null,
            'copiedFrom' => $source?->service_date->toFormattedDateString(),
            'itemTypes' => WorshipService::ITEM_TYPES,
            'nextSunday' => (today()->isSunday() ? today() : today()->next('Sunday'))->toDateString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $service = new WorshipService($this->validated($request));
        $service->user_id = $request->user()->id;
        $service->save();

        return redirect()->route('admin.worship.index')->with('success', 'Worship flow saved.');
    }

    public function edit(WorshipService $worship): Response
    {
        return Inertia::render('Admin/Worship/Form', [
            'service' => $this->present($worship),
            'copiedFrom' => null,
            'itemTypes' => WorshipService::ITEM_TYPES,
            'nextSunday' => null,
        ]);
    }

    public function update(Request $request, WorshipService $worship): RedirectResponse
    {
        $worship->update($this->validated($request));

        return redirect()->route('admin.worship.index')->with('success', 'Worship flow updated.');
    }

    public function destroy(WorshipService $worship): RedirectResponse
    {
        $worship->delete();

        return back()->with('success', 'Worship flow deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'service_date' => ['required', 'date'],
            'title' => ['nullable', 'string', 'max:150'],
            'leader' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'items.*.type' => ['required', Rule::in(array_keys(WorshipService::ITEM_TYPES))],
            'items.*.title' => ['required', 'string', 'max:150'],
            'items.*.detail' => ['nullable', 'string', 'max:150'],
            'items.*.link' => ['nullable', 'url:https,http', 'max:500'],
        ], [
            'items.required' => 'Add at least one item to the flow.',
            'items.min' => 'Add at least one item to the flow.',
            'items.*.title.required' => 'Each item needs a title.',
            'items.*.link.url' => 'Links must start with https://',
        ]);

        // Keep only known keys so nothing unexpected ends up in the JSON.
        $data['items'] = array_map(fn ($item) => [
            'type' => $item['type'],
            'title' => $item['title'],
            'detail' => $item['detail'] ?? null,
            'link' => $item['link'] ?? null,
        ], array_values($data['items']));

        return $data;
    }

    /** @return array<string, mixed> */
    private function present(WorshipService $s): array
    {
        return [
            'id' => $s->id,
            'service_date' => $s->service_date->toDateString(),
            'title' => $s->title,
            'leader' => $s->leader,
            'notes' => $s->notes,
            'items' => $s->items ?? [],
        ];
    }
}
