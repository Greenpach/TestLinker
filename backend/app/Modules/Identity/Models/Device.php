<?php

namespace App\Modules\Identity\Models;

use App\Models\User;
use Database\Factories\DeviceFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[UseFactory(DeviceFactory::class)]
class Device extends Model
{
    use HasFactory;

    public const KINDS = ['android', 'ios', 'desktop', 'tablet'];

    protected $fillable = ['kind', 'model', 'os_name', 'os_version', 'browser'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
