<?php

namespace App\Modules\Rewards\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Rewards\Actions\SettleDispute;
use App\Modules\Rewards\Http\Resources\DisputeSummaryResource;
use App\Modules\Rewards\Models\Dispute;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/** Les deux parties d'un litige : l'autre partie répond, l'auteur peut le retirer. */
class DisputeController extends Controller
{
    public function respond(Request $request, Dispute $dispute, SettleDispute $settle): DisputeSummaryResource
    {
        Gate::authorize('participate', $dispute);
        $text = $request->validate(['response' => ['required', 'string', 'max:2000']])['response'];

        return new DisputeSummaryResource($settle->respond($dispute, $request->user(), $text));
    }

    public function withdraw(Request $request, Dispute $dispute, SettleDispute $settle): DisputeSummaryResource
    {
        Gate::authorize('participate', $dispute);

        return new DisputeSummaryResource($settle->withdraw($dispute, $request->user()));
    }
}
