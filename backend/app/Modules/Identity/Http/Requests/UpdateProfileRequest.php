<?php

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Rules\Username;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'username' => ['sometimes', 'required', 'string', new Username($this->user()->id)],
            'bio' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'country_code' => ['sometimes', 'required', 'string', Rule::in(config('countries.codes'))],
            'show_country' => ['sometimes', 'boolean'],
            'locale' => ['sometimes', 'required', Rule::in(config('app.supported_locales'))],
        ];
    }
}
