<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Permission extends Model
{
    /**
     * Permissions connues. Les modérateurs ne reçoivent que celles nécessaires à leur mission (§4.5).
     */
    public const ALL = [
        'campaigns.moderate',
        'reports.handle',
        'users.view',
        'users.suspend',
        'disputes.handle',
        // Lot 7 : réservées aux administrateurs par défaut.
        'roles.manage',
        'plans.manage',
        'audit.view',
        // Lot 9 : réservées aux administrateurs par défaut.
        'categories.manage',
        'settings.manage',
    ];

    protected $fillable = ['name'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }
}
