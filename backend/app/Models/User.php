<?php

namespace App\Models;

use App\Modules\Identity\Models\Device;
use App\Modules\Identity\Models\Permission;
use App\Modules\Identity\Models\Profile;
use App\Modules\Identity\Models\Role;
use App\Modules\Identity\Notifications\ResetPasswordNotification;
use App\Modules\Identity\Notifications\VerifyEmailNotification;
use App\Modules\Moderation\Models\Sanction;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Compte membre. Un membre peut être à la fois développeur et testeur :
 * ces « rôles » se déduisent de ses données, pas d'un type de compte.
 */
class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_SUSPENDED = 'suspended';

    public const STATUS_BANNED = 'banned';

    protected $fillable = [
        'email',
        'password',
        'country_code',
        'locale',
        'terms_accepted_at',
        'privacy_accepted_at',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'privacy_accepted_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(Profile::class);
    }

    public function devices(): HasMany
    {
        return $this->hasMany(Device::class);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withPivot('created_at');
    }

    public function hasRole(string $name): bool
    {
        return $this->roles->contains('name', $name);
    }

    /** Modérateur ou administrateur : accès à l'espace d'administration (lot 7). */
    public function isStaff(): bool
    {
        return $this->roles->isNotEmpty();
    }

    /** @return list<string> permissions effectives (toutes pour un administrateur). */
    public function permissionNames(): array
    {
        if ($this->hasRole(Role::ADMIN)) {
            return Permission::ALL;
        }

        return Permission::query()
            ->whereHas('roles', fn ($q) => $q->whereIn('roles.id', $this->roles->modelKeys()))
            ->orderBy('name')->pluck('name')->all();
    }

    public function sanctions(): HasMany
    {
        return $this->hasMany(Sanction::class);
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->hasRole(Role::ADMIN)) {
            return true;
        }

        return $this->roles()
            ->whereHas('permissions', fn ($q) => $q->where('name', $permission))
            ->exists();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function preferredLocale(): string
    {
        return $this->locale ?? config('app.locale');
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyEmailNotification);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }
}
