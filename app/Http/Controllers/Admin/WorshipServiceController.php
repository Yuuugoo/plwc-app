<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PosterBackground;
use App\Models\WorshipService;
use App\Support\Images;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Weekly worship flow and ministry announcement (who serves where), plus the
 * poster page that saves both as PNG images. Requires "manage worship".
 */
class WorshipServiceController extends Controller
{
    public const MAX_ITEMS = 40;
    public const MAX_MINISTRIES = 40;
    public const MAX_BLOCKS = 8;
    public const MAX_BACKGROUND_KB = 8192;

    public function index(): Response
    {
        $services = WorshipService::query()
            ->latestFirst()
            ->paginate(15)
            ->through(fn (WorshipService $s) => [
                'id' => $s->id,
                'service_date' => $s->service_date->toDateString(),
                'song_count' => count($s->songTitles()),
                'ministry_count' => count($s->ministries ?? []),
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
            'defaults' => $source ? null : self::defaults(),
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
            'defaults' => null,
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

    /** Poster page: preview the flow and ministry announcement, then save them as PNG. */
    public function poster(WorshipService $worship): Response
    {
        return Inertia::render('Admin/Worship/Poster', [
            'service' => $this->present($worship),
            'backgrounds' => PosterBackground::latest()->get()->map->present(),
        ]);
    }

    public function storeBackground(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['nullable', 'string', 'max:80'],
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_BACKGROUND_KB],
        ], [
            'image.mimes' => 'Use a JPG, PNG or WebP image.',
            'image.max' => 'The image must be 8 MB or smaller.',
        ]);

        $background = PosterBackground::create([
            'name' => ($data['name'] ?? null) ?: pathinfo($request->file('image')->getClientOriginalName(), PATHINFO_FILENAME),
            'path' => Images::store($request->file('image'), PosterBackground::IMAGE_DIRECTORY, 2400, thumbnail: false),
        ]);

        return back()->with('success', "Background “{$background->name}” added.");
    }

    public function destroyBackground(PosterBackground $background): RedirectResponse
    {
        $background->delete();

        return back()->with('success', 'Background deleted.');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'service_date' => ['required', 'date'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:'.self::MAX_ITEMS],
            'items.*.section' => ['required', Rule::in(WorshipService::SECTIONS)],
            'items.*.label' => ['required', 'string', 'max:80'],
            'items.*.type' => ['required', Rule::in(array_keys(WorshipService::ITEM_TYPES))],
            'items.*.value' => ['nullable', 'string', 'max:300'],
            'items.*.note' => ['nullable', 'string', 'max:150'],
            'items.*.link' => ['nullable', 'url:https,http', 'max:500'],
            // Song items: each song with its own link (e.g. YouTube).
            'items.*.songs' => ['nullable', 'array', 'max:10'],
            'items.*.songs.*.title' => ['required', 'string', 'max:150'],
            'items.*.songs.*.link' => ['nullable', 'url:https,http', 'max:500'],
            'ministries' => ['nullable', 'array', 'max:'.self::MAX_MINISTRIES],
            'ministries.*.role' => ['required', 'string', 'max:60'],
            'ministries.*.people' => ['nullable', 'string', 'max:200'],
            'ministry_blocks' => ['nullable', 'array', 'max:'.self::MAX_BLOCKS],
            'ministry_blocks.*.title' => ['required', 'string', 'max:60'],
            'ministry_blocks.*.body' => ['nullable', 'string', 'max:300'],
            'ministry_blocks.*.note' => ['nullable', 'string', 'max:150'],
        ], [
            'items.required' => 'Add at least one item to the flow.',
            'items.min' => 'Add at least one item to the flow.',
            'items.*.label.required' => 'Each item needs a name.',
            'items.*.link.url' => 'Links must start with https://',
            'items.*.songs.*.title.required' => 'Each song needs a title.',
            'items.*.songs.*.link.url' => 'Links must start with https://',
            'ministries.*.role.required' => 'Each ministry row needs a role.',
            'ministry_blocks.*.title.required' => 'Each extra section needs a title.',
        ]);

        // Keep only known keys so nothing unexpected ends up in the JSON.
        $clean = fn (array $rows, array $keys) => array_map(
            fn ($row) => collect($keys)->mapWithKeys(fn ($k) => [$k => ($row[$k] ?? null) === '' ? null : ($row[$k] ?? null)])->all(),
            array_values($rows),
        );
        $data['items'] = array_map(function ($item, $raw) {
            // Song items keep a list of { title, link }; value is the titles in one line
            // (used by the posters and summaries).
            $songs = $item['type'] === 'song' && ! empty($raw['songs'])
                ? array_map(fn ($s) => ['title' => $s['title'], 'link' => ($s['link'] ?? null) ?: null], array_values($raw['songs']))
                : null;
            if ($songs) {
                $item['value'] = implode(', ', array_column($songs, 'title'));
                $item['link'] = null;
            }

            return [...$item, 'songs' => $songs];
        }, $clean($data['items'], ['section', 'label', 'type', 'value', 'note', 'link']), array_values($data['items']));
        $data['ministries'] = $clean($data['ministries'] ?? [], ['role', 'people']);
        $data['ministry_blocks'] = $clean($data['ministry_blocks'] ?? [], ['title', 'body', 'note']);

        return $data;
    }

    /** Starting point for a brand-new service, following the church's usual Sunday. @return array<string, mixed> */
    public static function defaults(): array
    {
        $item = fn ($section, $label, $type = 'text', $value = null) => ['section' => $section, 'label' => $label, 'type' => $type, 'value' => $value, 'note' => null, 'link' => null];
        $from = fn ($section, $label, $role = null) => $item($section, $label, 'ministry', $role ?? $label);

        return [
            'items' => [
                $from('main', 'Bible Study Opening Prayer'),
                $item('main', 'Before Bible Study', 'song'),
                $from('main', 'Lake-wood Church Principle', 'Principles'),
                $item('main', 'After Bible Study', 'song'),
                $item('main', 'Praise', 'song'),
                $item('main', 'Opening Prayer', 'opening'),
                $item('main', 'Praise', 'song'),
                $item('main', "Apostle's Creed", 'plain'),
                $item('main', 'Praise', 'song'),
                $from('main', 'Congregational Prayer'),
                $item('main', 'Performance', 'performance'),
                $item('main', 'Bible Reading', 'scripture'),
                $item('main', 'Praise', 'song'),
                $from('main', 'Sermon'),
                $item('main', 'Praise & Pray', 'song'),
                $item('main', 'Offering & Prayer', 'song'),
                $item('main', 'Praise', 'song'),
                $item('main', 'Benediction', 'scripture'),
                $item('main', 'Praise', 'song'),
                $from('main', 'Announcement'),
            ],
            'ministries' => array_map(fn ($role) => ['role' => $role, 'people' => null], [
                'Emcee', 'Translators', 'Congregational Prayer', 'Powerpoint', 'Offering', 'Announcement',
                'Bible Study Opening Prayer', 'Bible Study Closing Prayer', 'Lazer & Lunch Prayer', 'Principles', 'Sermon',
                'Main Guitarist', 'Main Pianist', 'Back up Pianist', 'Backup Guitarists', 'Singers', 'Uniform',
            ]),
            'ministry_blocks' => [
                ['title' => 'Performances', 'body' => null, 'note' => null],
                ['title' => 'Cleaners', 'body' => null, 'note' => null],
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function present(WorshipService $s): array
    {
        return [
            'id' => $s->id,
            'service_date' => $s->service_date->toDateString(),
            'notes' => $s->notes,
            'items' => $s->items ?? [],
            'ministries' => $s->ministries ?? [],
            'ministry_blocks' => $s->ministry_blocks ?? [],
        ];
    }
}
