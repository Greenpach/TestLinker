<?php

namespace App\Modules\Recruitment\Http\Requests;

use App\Modules\Catalog\Models\Campaign;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Candidature : adresse e-mail de test et consentement explicite à son partage (§6.2). */
class ApplyRequest extends FormRequest
{
    public function rules(): array
    {
        $campaign = $this->route('campaign');
        $required = ! $campaign instanceof Campaign || $campaign->loadMissing('platforms')->testingEmailRequired();
        $given = filled($this->input('testing_email'));

        return [
            // Facultatif seulement pour une campagne Web qui le permet (§8.1).
            'testing_email' => [$required ? 'required' : 'nullable', 'string', 'email:rfc', 'max:254'],
            // Le consentement porte sur le partage de l'adresse : inutile sans adresse.
            'consent' => [$given || $required ? 'accepted' : 'nullable'],
            // Appareil facultatif, uniquement parmi ceux du membre.
            'device_id' => ['nullable', 'integer', Rule::exists('devices', 'id')->where('user_id', $this->user()->id)],
        ];
    }
}
