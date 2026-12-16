<?php

namespace App\Modules\Identity\Models;

use Illuminate\Database\Eloquent\Model;

class Permission extends Model
{
    /**
     * Permissions connues. Les modérateurs ne reçoivent que celles nécessaires à leur mission (§4.5).
     * D'autres seront ajoutées avec les lots suivants.
     */
    public const ALL = [
        'campaigns.moderate',
        'reports.handle',
        'users.view',
        'users.suspend',
        'disputes.handle',
    ];

    protected $fillable = ['name'];
}
