<?php

namespace App\Modules\Community\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Community\Http\Resources\ConversationResource;
use App\Modules\Community\Http\Resources\MessageResource;
use App\Modules\Community\Models\Block;
use App\Modules\Community\Models\Conversation;
use App\Modules\Community\Models\Message;
use App\Modules\Community\Notifications\MessageReceived;
use App\Modules\Recruitment\Models\CampaignCandidate;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Messagerie V1 (Q9) : uniquement entre le développeur d'une campagne et ses candidats, une conversation par candidature.
 * Un blocage, dans un sens ou dans l'autre, empêche tout nouvel envoi.
 */
class ConversationController extends Controller
{
    private const WITH = [
        'candidate.campaign.application.owner.profile',
        'candidate.user.profile',
        'latestMessage',
    ];

    private const PAGE = 50;

    public function index(Request $request): AnonymousResourceCollection
    {
        $me = $request->user();
        $page = $this->mine($me)->with(self::WITH)
            ->orderByRaw('conversations.last_message_at IS NULL')
            ->orderByDesc('conversations.last_message_at')->orderByDesc('conversations.id')
            ->paginate(20);

        return $this->collection($me, $page);
    }

    /** Nombre de conversations avec au moins un message non lu (pastille du menu). */
    public function unreadCount(Request $request): JsonResponse
    {
        $count = $this->mine($request->user())->get()->filter(fn ($c) => $c->unread_count > 0)->count();

        return response()->json(['data' => ['count' => $count]]);
    }

    /** Ouvre (ou retrouve) la conversation d'une candidature. Réservé au candidat et au propriétaire de la campagne. */
    public function open(Request $request): ConversationResource
    {
        $me = $request->user();
        $id = $request->validate(['candidate_id' => ['required', 'integer']])['candidate_id'];
        $candidate = CampaignCandidate::query()->with('campaign.application')->find($id);
        $ownerId = $candidate?->campaign->application->owner_id;
        abort_if($candidate === null || ! in_array($me->id, [$candidate->user_id, $ownerId], true), 404);

        try {
            $conversation = Conversation::query()->firstOrCreate(['campaign_candidate_id' => $candidate->id]);
        } catch (UniqueConstraintViolationException) {
            $conversation = Conversation::query()->where('campaign_candidate_id', $candidate->id)->firstOrFail();
        }
        $conversation->participants()->syncWithoutDetaching(array_filter([$candidate->user_id, $ownerId]));

        return $this->one($me, $conversation->id);
    }

    /** La conversation et ses messages (les 50 derniers, ou ceux avant `before`). Ouvrir la conversation la marque comme lue. */
    public function show(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('participate', $conversation);
        $me = $request->user();
        $before = $request->validate(['before' => ['nullable', 'integer', 'min:1']])['before'] ?? null;

        $messages = $conversation->messages()
            ->when($before, fn ($q, $id) => $q->where('id', '<', $id))
            ->orderByDesc('id')->limit(self::PAGE + 1)->get();
        $hasMore = $messages->count() > self::PAGE;
        $messages = $messages->take(self::PAGE)->reverse()->values();

        if ($before === null) {
            $this->markRead($conversation, $me);
        }

        return $this->one($me, $conversation->id)->additional([
            'messages' => MessageResource::collection($messages),
            'meta' => ['has_more' => $hasMore],
        ])->response();
    }

    public function send(Request $request, Conversation $conversation): JsonResponse
    {
        Gate::authorize('participate', $conversation);
        $me = $request->user();
        $body = trim($request->validate(['body' => ['required', 'string', 'max:2000']])['body']);
        if ($body === '') {
            throw ValidationException::withMessages(['body' => __('validation.required', ['attribute' => 'body'])]);
        }

        $recipient = $conversation->participants()->whereKeyNot($me->id)->first();
        if ($recipient !== null && Block::between($me->id, $recipient->id)) {
            throw ValidationException::withMessages(['body' => __('validation.blocked')]);
        }

        [$message, $hadUnread] = DB::transaction(function () use ($conversation, $me, $recipient, $body) {
            $previousLast = $conversation->messages()->max('id');
            $hadUnread = $recipient !== null && $previousLast !== null
                && (int) $recipient->pivot->last_read_message_id < (int) $previousLast;

            $message = new Message(['body' => $body]);
            $message->forceFill(['conversation_id' => $conversation->id, 'sender_id' => $me->id])->save();
            $conversation->forceFill(['last_message_at' => $message->created_at])->save();
            $conversation->participants()->updateExistingPivot($me->id, ['last_read_message_id' => $message->id]);

            return [$message, $hadUnread];
        });

        if ($recipient !== null && ! $hadUnread) {
            $conversation->loadMissing('candidate.campaign');
            $recipient->notify(new MessageReceived($conversation, $me->loadMissing('profile')->profile?->username, $conversation->candidate->campaign->title));
        }

        return (new MessageResource($message))->response()->setStatusCode(201);
    }

    /** @return Builder<Conversation> Conversations de l'utilisateur, avec le nombre de messages non lus. */
    private function mine(User $me): Builder
    {
        return Conversation::query()
            ->join('conversation_user as me', fn ($join) => $join->on('me.conversation_id', '=', 'conversations.id')->where('me.user_id', $me->id))
            ->select('conversations.*')
            ->withCount(['messages as unread_count' => fn ($q) => $q
                ->where('sender_id', '!=', $me->id)
                ->whereRaw('messages.id > COALESCE(me.last_read_message_id, 0)')]);
    }

    private function markRead(Conversation $conversation, User $me): void
    {
        $last = $conversation->messages()->max('id');
        if ($last !== null) {
            $conversation->participants()->updateExistingPivot($me->id, ['last_read_message_id' => $last]);
        }
    }

    private function one(User $me, int $id): ConversationResource
    {
        $resource = new ConversationResource($this->mine($me)->with(self::WITH)->findOrFail($id));
        $resource->blockedIds = $this->blockedIds($me);

        return $resource;
    }

    private function collection(User $me, $page): AnonymousResourceCollection
    {
        $blocked = $this->blockedIds($me);
        $collection = ConversationResource::collection($page);
        $collection->collection->each(fn (ConversationResource $r) => $r->blockedIds = $blocked);

        return $collection;
    }

    /** @return list<int> */
    private function blockedIds(User $me): array
    {
        return Block::query()->where('blocker_id', $me->id)->pluck('blocked_id')
            ->merge(Block::query()->where('blocked_id', $me->id)->pluck('blocker_id'))
            ->unique()->values()->all();
    }
}
