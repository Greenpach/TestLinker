<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\Platform;
use App\Modules\Catalog\Models\Application;
use App\Modules\Catalog\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Contenu d'une campagne (§7.3). Le lien privé de test n'est PAS saisi ici : il est transmis
 * individuellement après sélection (lot 4), jamais dans la description publique.
 */
class CampaignRequest extends FormRequest
{
    /** Pour une modification : la campagne d'un autre membre répond 404, avant toute validation. */
    public function authorize(): bool
    {
        if ($campaign = $this->route('campaign')) {
            Gate::authorize('manage', $campaign);
        }

        return true;
    }

    public function rules(): array
    {
        $creating = $this->isMethod('post');
        $reward = $this->boolean('reward_enabled');

        return [
            'application_id' => [$creating ? 'required' : 'prohibited', 'integer'],
            'title' => ['required', 'string', 'max:120'],
            'short_description' => ['required', 'string', 'max:280'],
            'instructions' => ['nullable', 'string', 'max:10000'],
            'version_to_test' => ['nullable', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:1', 'max:500'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:365'],
            'apply_deadline' => ['nullable', 'date', 'after_or_equal:today'],
            'target_countries' => ['nullable', 'array', 'max:250'],
            'target_countries.*' => ['string', Rule::in(config('countries.codes')), 'distinct'],
            'target_devices' => ['nullable', 'array', 'max:20'],
            'target_devices.*' => ['string', 'max:100'],
            'waitlist_enabled' => ['boolean'],
            'inactivity_reminder_days' => ['integer', 'min:1', 'max:60'],

            'platforms' => ['required', 'array', 'min:1', 'max:3'],
            'platforms.*.platform' => ['required', Rule::in(Platform::values()), 'distinct'],
            'platforms.*.options' => ['nullable', 'array'],
            'platforms.*.options.track' => ['nullable', Rule::in(['internal', 'closed', 'open'])],
            'platforms.*.options.invite_mode' => ['nullable', Rule::in(['email', 'public_link'])],
            'platforms.*.options.build_number' => ['nullable', 'string', 'max:50'],
            'platforms.*.options.expires_on' => ['nullable', 'date'],
            'platforms.*.options.browsers' => ['nullable', 'array', 'max:6'],
            'platforms.*.options.browsers.*' => [Rule::in(['chrome', 'firefox', 'safari', 'edge', 'samsung', 'other'])],
            'platforms.*.options.operating_systems' => ['nullable', 'array', 'max:6'],
            'platforms.*.options.operating_systems.*' => [Rule::in(['windows', 'macos', 'linux', 'android', 'ios', 'other'])],
            'platforms.*.options.testing_email_optional' => ['nullable', 'boolean'],
            'platforms.*.demo_credentials' => ['nullable', 'string', 'max:1000'],

            'reward_enabled' => ['boolean'],
            'reward_amount' => [$reward ? 'required' : 'nullable', 'numeric', 'gt:0', 'max:9999999999'],
            'reward_currency' => [$reward ? 'required' : 'nullable', Rule::in(Campaign::CURRENCIES)],
            'reward_conditions' => [$reward ? 'required' : 'nullable', 'string', 'max:2000'],
            'reward_payment_method' => [$reward ? 'required' : 'nullable', 'string', 'max:120'],
            'reward_payment_delay_days' => [$reward ? 'required' : 'nullable', 'integer', 'min:0', 'max:180'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $application = $this->application();
            if (! $application) {
                return;
            }
            $allowed = $application->platforms();
            foreach ((array) $this->input('platforms', []) as $i => $item) {
                $platform = $item['platform'] ?? null;
                if ($platform && ! in_array($platform, $allowed, true)) {
                    $validator->errors()->add("platforms.$i.platform", __('validation.platform_not_supported'));
                }
                if ($platform === 'ios' && empty($item['options']['invite_mode'])) {
                    $validator->errors()->add("platforms.$i.options.invite_mode", __('validation.required', ['attribute' => __('validation.attributes.invite_mode')]));
                }
                // E-mail de test facultatif : seulement pour une campagne uniquement Web (§8.1).
                if (! empty($item['options']['testing_email_optional']) && ($platform !== 'web' || count((array) $this->input('platforms', [])) > 1)) {
                    $validator->errors()->add("platforms.$i.options.testing_email_optional", __('validation.testing_email_optional_web_only'));
                }
                if ($platform !== 'web' && ! empty($item['demo_credentials'])) {
                    $validator->errors()->add("platforms.$i.demo_credentials", __('validation.demo_credentials_web_only'));
                }
            }
        }];
    }

    /** Application concernée : à la création, elle doit appartenir au membre connecté. */
    public function application(): ?Application
    {
        if ($campaign = $this->route('campaign')) {
            return $campaign->loadMissing('application')->application;
        }

        return Application::query()
            ->where('owner_id', $this->user()->id)
            ->find((int) $this->input('application_id'));
    }

    /** Données de la campagne elle-même (hors plateformes et pays). */
    public function campaignData(): array
    {
        $data = collect($this->validated())->except(['application_id', 'platforms', 'target_countries'])->all();

        if (! $this->boolean('reward_enabled')) {
            foreach (['reward_amount', 'reward_currency', 'reward_conditions', 'reward_payment_method', 'reward_payment_delay_days'] as $field) {
                $data[$field] = null;
            }
        }

        return $data;
    }

    protected function prepareForValidation(): void
    {
        foreach (['apply_deadline', 'version_to_test', 'instructions'] as $field) {
            if ($this->input($field) === '') {
                $this->merge([$field => null]);
            }
        }
    }
}
