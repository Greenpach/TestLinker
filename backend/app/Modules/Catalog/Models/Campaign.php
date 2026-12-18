<?php

namespace App\Modules\Catalog\Models;

use App\Models\User;
use App\Modules\Catalog\Enums\CampaignStatus;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Database\Factories\CampaignFactory;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[UseFactory(CampaignFactory::class)]
class Campaign extends Model
{
    use HasFactory;

    /** @var list<string>|null */
    protected ?array $countryCache = null;

    public const CURRENCIES = ['EUR', 'USD', 'GBP', 'XOF'];

    protected $fillable = [
        'title', 'short_description', 'instructions', 'version_to_test', 'capacity', 'duration_days',
        'apply_deadline', 'target_devices', 'waitlist_enabled', 'inactivity_reminder_days',
        'reward_enabled', 'reward_amount', 'reward_currency', 'reward_conditions',
        'reward_payment_method', 'reward_payment_delay_days',
    ];

    protected $attributes = [
        'status' => 'draft',
        'waitlist_enabled' => true,
        'inactivity_reminder_days' => 7,
        'reward_enabled' => false,
    ];

    protected function casts(): array
    {
        return [
            'apply_deadline' => 'date',
            'target_devices' => 'array',
            'waitlist_enabled' => 'boolean',
            'reward_enabled' => 'boolean',
            'reward_amount' => 'decimal:2',
            'compliance_accepted_at' => 'datetime',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
            'closed_at' => 'datetime',
            'completed_at' => 'datetime',
            'anonymized_at' => 'datetime',
        ];
    }

    public function statusEnum(): CampaignStatus
    {
        return CampaignStatus::from($this->status);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }

    public function platforms(): HasMany
    {
        return $this->hasMany(CampaignPlatform::class)->orderBy('platform');
    }

    public function candidates(): HasMany
    {
        return $this->hasMany(CampaignCandidate::class);
    }

    public function owner(): ?User
    {
        return $this->loadMissing('application.owner')->application?->owner;
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->loadMissing('application')->application->owner_id === $user->id;
    }

    /** @return list<string> */
    public function countries(): array
    {
        return $this->countryCache ??= DB::table('campaign_countries')
            ->where('campaign_id', $this->id)->orderBy('country_code')->pluck('country_code')->all();
    }

    /**
     * Charge les pays de plusieurs campagnes en une seule requête (catalogue).
     *
     * @param  iterable<Campaign>  $campaigns
     */
    public static function preloadCountries(iterable $campaigns): void
    {
        $byId = collect($campaigns)->keyBy('id');
        if ($byId->isEmpty()) {
            return;
        }
        $rows = DB::table('campaign_countries')->whereIn('campaign_id', $byId->keys())->orderBy('country_code')->get();
        foreach ($byId as $id => $campaign) {
            $campaign->countryCache = $rows->where('campaign_id', $id)->pluck('country_code')->values()->all();
        }
    }

    /** @param list<string> $codes */
    public function syncCountries(array $codes): void
    {
        DB::table('campaign_countries')->where('campaign_id', $this->id)->delete();
        DB::table('campaign_countries')->insert(
            array_map(fn ($c) => ['campaign_id' => $this->id, 'country_code' => $c], array_values(array_unique($codes)))
        );
        $this->countryCache = null;
    }

    /**
     * L'e-mail de test est obligatoire, sauf pour une campagne uniquement Web dont le développeur
     * l'a rendu facultatif (§8.1).
     */
    public function testingEmailRequired(): bool
    {
        $platforms = $this->platforms;

        return ! ($platforms->count() === 1
            && $platforms->first()->platform === 'web'
            && ! empty($platforms->first()->options['testing_email_optional']));
    }

    public function acceptsApplications(): bool
    {
        if ($this->apply_deadline !== null && $this->apply_deadline->copy()->endOfDay()->isPast()) {
            return false;
        }

        return $this->statusEnum()->acceptsApplications($this->waitlist_enabled);
    }

    /**
     * Les tests en cours peuvent avancer (console, liens, participations, rapports) : campagne publique
     * ouverte ou en cours, ou campagne déjà publiée et repassée en modération après une modification.
     */
    public function testingOpen(): bool
    {
        $status = $this->statusEnum();

        return in_array($status, [CampaignStatus::Published, CampaignStatus::RecruitmentFull, CampaignStatus::InProgress], true)
            || ($this->published_at !== null && in_array($status, [CampaignStatus::PendingModeration, CampaignStatus::Draft], true));
    }

    public function scopePubliclyVisible(Builder $query): void
    {
        $query->whereIn('campaigns.status', CampaignStatus::publicValues());
    }

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('campaigns.status', CampaignStatus::activeValues());
    }
}
