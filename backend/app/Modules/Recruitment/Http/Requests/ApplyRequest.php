<?php

namespace App\Modules\Recruitment\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Candidature : adresse e-mail de test et consentement explicite à son partage (§6.2). */
class ApplyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'testing_email' => ['required', 'string', 'email:rfc', 'max:254'],
            'consent' => ['accepted'],
            // Appareil facultatif, uniquement parmi ceux du membre.
            'device_id' => ['nullable', 'integer', Rule::exists('devices', 'id')->where('user_id', $this->user()->id)],
        ];
    }
}
