<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Catalog\Models\Campaign;
use App\Modules\Community\Models\Message;
use App\Modules\Community\Models\Report;
use App\Modules\Identity\Models\Profile;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Signaler un membre, une campagne ou un message reçu. Le signalement est enregistré pour les modérateurs
 * (écran de traitement au lot 7). Un même membre ne signale qu'une fois le même contenu tant que le signalement est ouvert.
 */
class ReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $me = $request->user();
        $data = $request->validate([
            'type' => ['required', Rule::in(['user', 'campaign', 'message'])],
            'id' => ['required', 'string', 'max:30'],
            'reason' => ['required', Rule::in(Report::REASONS)],
            'details' => ['nullable', 'string', 'max:2000'],
        ]);

        $target = $this->target($me, $data['type'], $data['id']);
        if ($target instanceof User && $target->id === $me->id) {
            throw ValidationException::withMessages(['id' => __('validation.report_self')]);
        }

        $report = Report::query()->where([
            'reporter_id' => $me->id,
            'reportable_type' => $target->getMorphClass(),
            'reportable_id' => $target->getKey(),
            'status' => 'open',
        ])->first();
        $created = $report === null;
        if ($created) {
            $report = new Report;
            $report->forceFill([
                'reporter_id' => $me->id,
                'reportable_type' => $target->getMorphClass(),
                'reportable_id' => $target->getKey(),
                'reason' => $data['reason'],
                'details' => $data['details'] ?? null,
            ])->save();
        }

        return response()->json(['data' => ['id' => $report->id, 'status' => $report->status]], $created ? 201 : 200);
    }

    /** Ce que l'on signale doit être visible par l'auteur du signalement ; sinon 404. */
    private function target(User $me, string $type, string $id): Model
    {
        if ($type === 'user') {
            $profile = Profile::query()->with('user')->where('username_normalized', Profile::normalize($id))->first();
            abort_if($profile?->user === null, 404);

            return $profile->user;
        }
        abort_unless(ctype_digit($id), 404);

        if ($type === 'campaign') {
            $campaign = Campaign::query()->findOrFail((int) $id);
            Gate::forUser($me)->authorize('view', $campaign);

            return $campaign;
        }

        $message = Message::query()->with('conversation')->findOrFail((int) $id);
        abort_unless($message->conversation->hasParticipant($me) && $message->sender_id !== $me->id, 404);

        return $message;
    }
}
