<?php

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Models\Device;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Uniquement les informations utiles au recrutement (§5.4) : aucun identifiant matériel. */
class DeviceRequest extends FormRequest
{
    /** Modification : l'appareil d'un autre membre répond 404 avant toute validation (IDOR, lot 8). */
    public function authorize(): bool
    {
        $device = $this->route('device');
        abort_if($device !== null && ! $this->user()->devices()->whereKey($device)->exists(), 404);

        return true;
    }

    public function rules(): array
    {
        return [
            'kind' => ['required', Rule::in(Device::KINDS)],
            'model' => ['nullable', 'string', 'max:100'],
            'os_name' => ['nullable', 'string', 'max:50'],
            'os_version' => ['nullable', 'string', 'max:30'],
            'browser' => ['nullable', 'string', 'max:50'],
        ];
    }

    protected function prepareForValidation(): void
    {
        // Champs vides du formulaire => null
        $this->merge(collect($this->only(['model', 'os_name', 'os_version', 'browser']))
            ->map(fn ($v) => is_string($v) && trim($v) === '' ? null : (is_string($v) ? trim($v) : $v))
            ->all());
    }
}
