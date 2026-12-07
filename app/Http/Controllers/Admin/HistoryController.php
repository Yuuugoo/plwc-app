<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HistoryMilestone;
use App\Models\HistoryPhoto;
use App\Models\HistoryPhotoGroup;
use App\Models\SiteSetting;
use App\Support\Activity;
use App\Support\Images;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The public "Our history" page: intro text, timeline and photo gallery.
 */
class HistoryController extends Controller
{
    public const MAX_IMAGE_KB = 8192;
    public const MAX_PHOTOS_PER_UPLOAD = 20;

    public function edit(): Response
    {
        return Inertia::render('Admin/History/Edit', [
            'intro' => SiteSetting::group('history'),
            'milestones' => HistoryMilestone::orderBy('position')->orderBy('id')->get()->map->present(),
            'groups' => HistoryPhotoGroup::with('photos')->orderBy('position')->orderBy('id')->get()->map->present(),
            'maxPhotos' => self::MAX_PHOTOS_PER_UPLOAD,
            'maxImageMb' => self::MAX_IMAGE_KB / 1024,
        ]);
    }

    public function updateIntro(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:400'],
            'story' => ['nullable', 'string', 'max:10000'],
        ]);

        SiteSetting::put([
            'history.title' => $data['title'],
            'history.description' => $data['description'] ?? '',
            'history.story' => $data['story'] ?? '',
        ]);
        Activity::log('history', 'updated', 'Edited the church history page text');

        return back()->with('success', 'Page text saved.');
    }

    /** Replace the whole timeline (it is edited as one list). */
    public function updateTimeline(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'milestones' => ['present', 'array', 'max:100'],
            'milestones.*.period' => ['required', 'string', 'max:50'],
            'milestones.*.title' => ['required', 'string', 'max:150'],
            'milestones.*.description' => ['nullable', 'string', 'max:3000'],
            'milestones.*.details' => ['nullable', 'array', 'max:50'],
            'milestones.*.details.*.year' => ['nullable', 'string', 'max:20'],
            'milestones.*.details.*.text' => ['required', 'string', 'max:300'],
        ], [
            'milestones.*.period.required' => 'Add the year or period.',
            'milestones.*.title.required' => 'Add a title.',
            'milestones.*.details.*.text.required' => 'Describe the event or remove this row.',
        ]);

        DB::transaction(function () use ($data) {
            HistoryMilestone::query()->delete();
            foreach (array_values($data['milestones']) as $i => $m) {
                HistoryMilestone::create([
                    'period' => $m['period'],
                    'title' => $m['title'],
                    'description' => $m['description'] ?? null,
                    'details' => array_map(fn ($d) => ['year' => $d['year'] ?? '', 'text' => $d['text']], array_values($m['details'] ?? [])),
                    'position' => $i,
                ]);
            }
        });
        Activity::log('history', 'updated', 'Edited the church history timeline');

        return back()->with('success', 'Timeline saved.');
    }

    // ---- Photo groups (eras) ----

    public function storeGroup(Request $request): RedirectResponse
    {
        $data = $request->validate(['title' => ['required', 'string', 'max:100']]);
        HistoryPhotoGroup::create([...$data, 'position' => (int) HistoryPhotoGroup::max('position') + 1]);

        return back()->with('success', "\"{$data['title']}\" added. Now upload its photos.");
    }

    public function updateGroup(Request $request, HistoryPhotoGroup $group): RedirectResponse
    {
        $group->update($request->validate(['title' => ['required', 'string', 'max:100']]));

        return back()->with('success', 'Section renamed.');
    }

    public function destroyGroup(HistoryPhotoGroup $group): RedirectResponse
    {
        $group->delete(); // photos and their files go with it

        return back()->with('success', "\"{$group->title}\" and its photos were deleted.");
    }

    public function moveGroup(Request $request, HistoryPhotoGroup $group): RedirectResponse
    {
        $this->move(HistoryPhotoGroup::query(), $group, $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction']);

        return back();
    }

    // ---- Photos ----

    public function storePhotos(Request $request, HistoryPhotoGroup $group): RedirectResponse
    {
        $request->validate([
            'images' => ['required', 'array', 'min:1', 'max:'.self::MAX_PHOTOS_PER_UPLOAD],
            'images.*' => ['file', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_IMAGE_KB],
        ], ['images.*.max' => 'Each photo must be '.(self::MAX_IMAGE_KB / 1024).' MB or smaller.']);

        $position = (int) $group->photos()->max('position');
        foreach ($request->file('images') as $file) {
            $group->photos()->create([
                'path' => Images::store($file, HistoryPhoto::IMAGE_DIRECTORY),
                'position' => ++$position,
            ]);
        }

        $count = count($request->file('images'));
        Activity::log('history', 'created', ($count === 1 ? 'Added a photo' : "Added {$count} photos")." to history group “{$group->title}”", $group);

        return back()->with('success', $count === 1 ? 'Photo added.' : "{$count} photos added.");
    }

    public function updatePhoto(Request $request, HistoryPhoto $photo): RedirectResponse
    {
        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:200'],
            'group_id' => ['required', Rule::exists('history_photo_groups', 'id')],
        ]);

        $photo->caption = $data['caption'] ?? null;
        if ((int) $data['group_id'] !== $photo->history_photo_group_id) {
            $photo->history_photo_group_id = $data['group_id'];
            $photo->position = (int) HistoryPhoto::where('history_photo_group_id', $data['group_id'])->max('position') + 1;
        }
        if ($photo->isDirty(['caption', 'history_photo_group_id'])) {
            Activity::log('history', 'updated', 'Edited a history photo in “'.($photo->group?->title ?? 'a group').'”', $photo);
        }
        $photo->save();

        return back()->with('success', 'Photo updated.');
    }

    public function movePhoto(Request $request, HistoryPhoto $photo): RedirectResponse
    {
        $direction = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]])['direction'];
        $this->move(HistoryPhoto::where('history_photo_group_id', $photo->history_photo_group_id), $photo, $direction);

        return back();
    }

    public function destroyPhoto(HistoryPhoto $photo): RedirectResponse
    {
        $photo->delete(); // file removed by the model
        Activity::log('history', 'deleted', 'Deleted a history photo from “'.($photo->group?->title ?? 'a group').'”');

        return back()->with('success', 'Photo deleted.');
    }

    /** Swap a record with its neighbour, renumbering positions 0..n. */
    private function move($query, Model $item, string $direction): void
    {
        DB::transaction(function () use ($query, $item, $direction) {
            $items = $query->orderBy('position')->orderBy('id')->get()->values();
            $index = $items->search(fn ($i) => $i->is($item));
            $target = $direction === 'up' ? $index - 1 : $index + 1;
            if ($index === false || $target < 0 || $target >= $items->count()) {
                return;
            }
            $ordered = $items->all();
            [$ordered[$index], $ordered[$target]] = [$ordered[$target], $ordered[$index]];
            foreach ($ordered as $position => $record) {
                if ($record->position !== $position) {
                    $record->forceFill(['position' => $position])->save();
                }
            }
        });
    }
}
