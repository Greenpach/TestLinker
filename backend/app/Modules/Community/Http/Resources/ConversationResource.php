<?php

namespace App\Modules\Community\Http\Resources;

use App\Support\Media\ImageStore;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** Une conversation, vue par l'un de ses deux participants. */
class ConversationResource extends JsonResource
{
    /** @var list<int> Membres bloqués par l'utilisateur ou qui l'ont bloqué. */
    public array $blockedIds = [];

    public function toArray(Request $request): array
    {
        $me = $request->user();
        $candidate = $this->candidate;
        $campaign = $candidate->campaign;
        $iAmTester = $candidate->user_id === $me->id;
        $other = $iAmTester ? $campaign->application->owner : $candidate->user;
        $last = $this->latestMessage;

        return [
            'id' => $this->id,
            'my_role' => $iAmTester ? 'tester' : 'developer',
            'candidate_id' => $candidate->id,
            'candidate_status' => $candidate->status,
            'campaign' => ['id' => $campaign->id, 'title' => $campaign->title],
            'other' => [
                'username' => $other?->profile?->username,
                'avatar_url' => ImageStore::url($other?->profile?->avatar_path),
            ],
            'blocked' => $other !== null && in_array($other->id, $this->blockedIds, true),
            'last_message' => $last ? [
                'excerpt' => Str::limit($last->body, 120),
                'mine' => $last->sender_id === $me->id,
                'sent_at' => $last->created_at->toIso8601ZuluString(),
            ] : null,
            'unread_count' => (int) ($this->unread_count ?? 0),
            'last_message_at' => $this->last_message_at?->toIso8601ZuluString(),
        ];
    }
}
