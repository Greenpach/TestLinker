<?php

namespace App\Modules\Catalog\Models;

use App\Models\User;
use Database\Factories\ApplicationFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

/** Fiche descriptive d'une application (§7.2). */
#[UseFactory(ApplicationFactory::class)]
class Application extends Model
{
    use HasFactory;

    /** @var list<string>|null */
    protected ?array $platformCache = null;

    protected $fillable = ['category_id', 'name', 'description', 'public_url', 'icon_path'];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function campaigns(): HasMany
    {
        return $this->hasMany(Campaign::class);
    }

    /** @return list<string> */
    public function platforms(): array
    {
        return $this->platformCache ??= DB::table('application_platforms')
            ->where('application_id', $this->id)
            ->orderBy('platform')
            ->pluck('platform')
            ->all();
    }

    /** @param list<string> $platforms */
    public function syncPlatforms(array $platforms): void
    {
        DB::table('application_platforms')->where('application_id', $this->id)->delete();
        DB::table('application_platforms')->insert(
            array_map(fn ($p) => ['application_id' => $this->id, 'platform' => $p], array_values(array_unique($platforms)))
        );
        $this->platformCache = null;
    }
}
