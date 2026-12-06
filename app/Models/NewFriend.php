<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Support\Images;
use Illuminate\Support\Facades\Storage;

class NewFriend extends Model
{
    use HasFactory;

    public const AVATAR_DIRECTORY = 'friend_avatars';

    public const GRADE_LEVELS = [
        'Elementary',
        'Highschool - 1st Year College',
        '2nd Year College - 3rd Year College',
        '4th Year College',
    ];

    protected $fillable = [
        'name', 'introduction_content', 'friend_avatar', 'grade_level',
    ];

    public function avatarUrl(): ?string
    {
        if (! $this->friend_avatar) {
            return null;
        }

        return str_starts_with($this->friend_avatar, 'http')
            ? $this->friend_avatar
            : Storage::disk('public')->url($this->friend_avatar);
    }

    /** Delete an uploaded avatar file (never touches external URLs). */
    public static function deleteAvatarFile(?string $path): void
    {
        if ($path && str_starts_with($path, self::AVATAR_DIRECTORY.'/')) {
            Images::delete([$path]);
        }
    }

    protected static function booted(): void
    {
        static::deleted(fn (NewFriend $friend) => self::deleteAvatarFile($friend->friend_avatar));
    }
}
