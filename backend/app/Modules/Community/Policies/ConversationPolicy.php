<?php

namespace App\Modules\Community\Policies;

use App\Models\User;
use App\Modules\Community\Models\Conversation;
use Illuminate\Auth\Access\Response;

/** Seuls les deux participants voient une conversation ; pour les autres, elle n'existe pas (404). */
class ConversationPolicy
{
    public function participate(User $user, Conversation $conversation): Response
    {
        return $conversation->hasParticipant($user) ? Response::allow() : Response::denyAsNotFound();
    }
}
