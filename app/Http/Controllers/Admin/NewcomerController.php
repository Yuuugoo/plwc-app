<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\NewFriend;
use App\Support\Images;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Newcomers ("new friends") shown to signed-in members. Requires "manage newcomers".
 */
class NewcomerController extends Controller
{
    public const MAX_AVATAR_KB = 4096;

    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('search', ''));

        $newcomers = NewFriend::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%"))
            ->latest()
            ->paginate(15)
            ->withQueryString()
            ->through(fn (NewFriend $friend) => $this->present($friend));

        return Inertia::render('Admin/Newcomers/Index', [
            'newcomers' => $newcomers,
            'filters' => ['search' => $search],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('Admin/Newcomers/Form', [
            'newcomer' => null,
            'groups' => NewFriend::GROUPS,
            'maxAvatarMb' => self::MAX_AVATAR_KB / 1024,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate($this->rules(), [], self::ATTRIBUTES);

        if ($request->hasFile('avatar')) {
            $data['friend_avatar'] = Images::store($request->file('avatar'), NewFriend::AVATAR_DIRECTORY, 800, thumbnail: false);
        }

        NewFriend::create([
            'name' => $data['name'],
            'grade_level' => $data['grade_level'],
            'introduction_content' => $data['introduction_content'],
            'friend_avatar' => $data['friend_avatar'] ?? null,
        ]);

        return redirect()->route('admin.newcomers.index')->with('success', 'Newcomer added.');
    }

    public function edit(NewFriend $newcomer): Response
    {
        return Inertia::render('Admin/Newcomers/Form', [
            'newcomer' => $this->present($newcomer),
            'groups' => NewFriend::GROUPS,
            'maxAvatarMb' => self::MAX_AVATAR_KB / 1024,
        ]);
    }

    public function update(Request $request, NewFriend $newcomer): RedirectResponse
    {
        $data = $request->validate([
            ...$this->rules(),
            'remove_avatar' => ['boolean'],
        ], [], self::ATTRIBUTES);

        $oldAvatar = $newcomer->friend_avatar;
        $avatar = $oldAvatar;

        if ($request->hasFile('avatar')) {
            $avatar = Images::store($request->file('avatar'), NewFriend::AVATAR_DIRECTORY, 800, thumbnail: false);
        } elseif ($request->boolean('remove_avatar')) {
            $avatar = null;
        }

        $newcomer->update([
            'name' => $data['name'],
            'grade_level' => $data['grade_level'],
            'introduction_content' => $data['introduction_content'],
            'friend_avatar' => $avatar,
        ]);

        if ($oldAvatar !== $avatar) {
            NewFriend::deleteAvatarFile($oldAvatar);
        }

        return redirect()->route('admin.newcomers.index')->with('success', 'Newcomer updated.');
    }

    public function destroy(NewFriend $newcomer): RedirectResponse
    {
        $newcomer->delete(); // avatar file removed by the model's "deleted" hook

        return redirect()->route('admin.newcomers.index')->with('success', 'Newcomer removed.');
    }

    /** Field names used in error messages. */
    private const ATTRIBUTES = ['grade_level' => 'group'];

    /** @return array<string, mixed> */
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'grade_level' => ['required', 'string', Rule::in(NewFriend::GROUPS)],
            'introduction_content' => ['required', 'string', 'max:2000'],
            'avatar' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.self::MAX_AVATAR_KB],
        ];
    }

    /** @return array<string, mixed> */
    private function present(NewFriend $friend): array
    {
        return [
            'id' => $friend->id,
            'name' => $friend->name,
            'grade_level' => $friend->grade_level,
            'introduction_content' => $friend->introduction_content,
            'avatar_url' => $friend->avatarUrl(),
            'created_at' => $friend->created_at?->toDateString(),
        ];
    }
}
