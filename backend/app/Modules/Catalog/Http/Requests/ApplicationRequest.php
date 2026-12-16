<?php

namespace App\Modules\Catalog\Http\Requests;

use App\Modules\Catalog\Enums\Platform;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($application = $this->route('application')) {
            Gate::authorize('update', $application);
        }

        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'public_url' => ['nullable', 'string', 'max:2048', 'url:https,http'],
            'platforms' => ['required', 'array', 'min:1'],
            'platforms.*' => ['required', Rule::in(Platform::values()), 'distinct'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('public_url') === '') {
            $this->merge(['public_url' => null]);
        }
    }
}
