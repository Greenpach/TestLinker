<?php

namespace App\Modules\Catalog\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignPlatform extends Model
{
    public $timestamps = false;

    protected $fillable = ['platform', 'options', 'demo_credentials'];

    protected $hidden = ['demo_credentials'];

    protected function casts(): array
    {
        return [
            'options' => 'array',
            'demo_credentials' => 'encrypted', // jamais en clair en base ni dans les pages publiques (§17.3)
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }
}
