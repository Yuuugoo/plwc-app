<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Support\Images;
use Illuminate\Support\Facades\Storage;

class NewFriend extends Model
{
    use HasFactory, RecordsActivity;

    public function activityArea(): string
    {
        return 'newcomers';
    }

    public function activityNoun(): string
    {
        return 'newcomer';
    }

    public function activityLabel(): ?string
    {
        return $this->name;
    }

    public const AVATAR_DIRECTORY = 'friend_avatars';

    /** Church groups a newcomer can join (stored in the grade_level column). */
    public const GROUPS = [
        'Elementary',
        'Highschool - 1st Year College',
        '2nd Year College - 3rd Year College',
        '4th Year College',
        'Youth',
        'Parents',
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
