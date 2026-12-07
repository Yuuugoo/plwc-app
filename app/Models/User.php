<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Support\Images;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\UploadedFile;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles;

    public const STATUS_PENDING = 'pending';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    /**
     * The attributes that are mass assignable.
     *
     * Status and approval fields are deliberately NOT fillable, so a sign-up
     * form can never approve itself.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'request_note',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    /** Folder on the public disk for profile pictures. */
    public const AVATAR_DIRECTORY = 'avatars';

    protected static function booted(): void
    {
        static::deleted(fn (User $user) => Images::delete(array_filter([$user->avatar])));
    }

    /** Public URL of the profile picture, or null to show initials. */
    public function avatarUrl(): ?string
    {
        return Images::url($this->avatar);
    }

    /**
     * Store a new profile picture (scaled down, location data removed) and delete
     * the old file. Pass null to remove the picture.
     */
    public function replaceAvatar(?UploadedFile $file): void
    {
        $old = $this->avatar;
        $this->avatar = $file ? Images::store($file, self::AVATAR_DIRECTORY, 512, thumbnail: false) : null;
        $this->save();

        if ($old && $old !== $this->avatar) {
            Images::delete([$old]);
        }
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->status === self::STATUS_APPROVED;
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', self::STATUS_PENDING);
    }
}
