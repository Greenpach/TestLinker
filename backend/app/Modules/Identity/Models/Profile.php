<?php

namespace App\Modules\Identity\Models;

use App\Models\User;
use Database\Factories\ProfileFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

#[UseFactory(ProfileFactory::class)]
class Profile extends Model
{
    use HasFactory;

    protected $fillable = ['username', 'bio', 'show_country', 'avatar_path'];

    protected function casts(): array
    {
        return ['show_country' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (Profile $profile) {
            $profile->username_normalized = self::normalize($profile->username);
        });
    }

    public static function normalize(string $username): string
    {
        return Str::lower($username);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
