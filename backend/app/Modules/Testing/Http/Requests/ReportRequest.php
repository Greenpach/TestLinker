<?php

namespace App\Modules\Testing\Http\Requests;

use App\Modules\Testing\Models\TestReport;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/** Rapport de test (§6.5). Les champs « étapes », « attendu » et « obtenu » servent surtout aux bugs. */
class ReportRequest extends FormRequest
{
    /** Vérifié avant la validation : la candidature d'un autre membre renvoie 404, jamais 422. */
    public function authorize(): bool
    {
        Gate::authorize('own', $this->route('candidacy'));

        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(TestReport::TYPES)],
            'features_tested' => ['nullable', 'string', 'max:500'],
            'description' => ['required', 'string', 'max:5000'],
            'steps' => ['nullable', 'string', 'max:5000'],
            'expected' => ['nullable', 'string', 'max:2000'],
            'actual' => ['nullable', 'string', 'max:2000'],
            'suggestions' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
