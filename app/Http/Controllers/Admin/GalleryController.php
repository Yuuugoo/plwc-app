<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Gallery;
use App\Support\Images;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Gallery albums (an event with its photos). Requires "manage gallery".
 */
class GalleryController extends Controller
{
    /** Suggested album types; admins may also type their own. */
    public const SUGGESTED_TYPES = [
        'Worship Service', 'Retreat', 'Youth', 'Parents', 'Outreach',
        'Fellowship', 'Sports Fest', 'Dance Competition', 'Special Event',
    ];

    /** Per-photo limit in kilobytes and photos per save (PHP's max_file_uploads). */
    public const MAX_IMAGE_KB = 8192;
    public const MAX_IMAGES_PER_SAVE = 20;

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $albums = Gallery::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('event_name', 'like', "%{$search}%")
                ->orWhere('event_type', 'like', "%{$search}%")))
            ->latest()
            ->paginate(12)
            ->withQueryString()
            ->through(fn (Gallery $album) => [
                'id' => $album->id,
                'name' => $album->event_name,
                'type' => $album->event_type,
                'description' => $album->event_description,
                'cover_url' => $album->thumbUrls()[0] ?? null,
                'image_count' => count($album->imagePaths()),
                'created_at' => $album->created_at?->toDateString(),
            ]);

        return Inertia::render('Admin/Gallery/Index', [
            'albums' => $albums,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Gallery/Form', [
            'album' => null,
            ...$this->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules());

        $paths = $this->storeUploads($request);

        Gallery::create([
            'event_name' => $data['name'],
            'event_type' => $data['type'],
            'event_description' => $data['description'] ?? null,
            'event_images' => $paths,
        ]);

        return redirect()->route('admin.gallery.index')->with('success', 'Album created.');
    }

    public function edit(Gallery $gallery): Response
    {
        return Inertia::render('Admin/Gallery/Form', [
            'album' => [
                'id' => $gallery->id,
                'name' => $gallery->event_name,
                'type' => $gallery->event_type,
                'description' => $gallery->event_description,
                'images' => array_map(
                    fn ($path, $url) => ['path' => $path, 'url' => $url],
                    $gallery->imagePaths(),
                    $gallery->thumbUrls(),
                ),
            ],
            ...$this->formOptions(),
        ]);
    }

    public function update(Request $request, Gallery $gallery): RedirectResponse
    {
        $current = $gallery->imagePaths();

        $data = $request->validate([
            ...$this->rules(),
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['string', Rule::in($current)],
        ]);

        $removed = $data['remove_images'] ?? [];
        $kept = array_values(array_diff($current, $removed));
        $added = $this->storeUploads($request);

        $gallery->update([
            'event_name' => $data['name'],
            'event_type' => $data['type'],
            'event_description' => $data['description'] ?? null,
            'event_images' => [...$kept, ...$added],
        ]);

        // Only delete files once the record no longer points at them.
        Gallery::deleteImageFiles($removed);

        return redirect()->route('admin.gallery.index')->with('success', 'Album updated.');
    }

    public function destroy(Gallery $gallery): RedirectResponse
    {
        $gallery->delete(); // photos are removed by the model's "deleted" hook

        return redirect()->route('admin.gallery.index')->with('success', 'Album deleted.');
    }

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'type' => ['required', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:2000'],
            'images' => ['nullable', 'array', 'max:'.self::MAX_IMAGES_PER_SAVE],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_IMAGE_KB],
        ];
    }

    /** @return array<int, string> */
    private function storeUploads(Request $request): array
    {
        return collect($request->file('images', []))
            ->map(fn ($file) => Images::store($file, Gallery::IMAGE_DIRECTORY))
            ->all();
    }

    /** @return array<string, mixed> */
    private function formOptions(): array
    {
        $used = Gallery::query()->whereNotNull('event_type')->distinct()->pluck('event_type')->all();

        return [
            'types' => collect([...self::SUGGESTED_TYPES, ...$used])->unique()->sort()->values(),
            'limits' => [
                'maxImageMb' => self::MAX_IMAGE_KB / 1024,
                'maxImagesPerSave' => self::MAX_IMAGES_PER_SAVE,
            ],
        ];
    }
}
