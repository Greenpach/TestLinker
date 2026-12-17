<?php

namespace App\Modules\Recruitment\Support;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Sélection refusée : la capacité de la campagne est atteinte (§6.3). Réponse 409, code capacity_reached. */
class CapacityReached extends RuntimeException
{
    public function render(): JsonResponse
    {
        return response()->json([
            'message' => __('validation.capacity_reached'),
            'code' => 'capacity_reached',
        ], 409);
    }
}
