<?php

namespace App\Modules\Community\Notifications;

use App\Modules\Community\Models\Conversation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

/**
 * Nouveau message. Envoyée seulement quand le destinataire n'avait rien de non lu dans la conversation,
 * pour ne pas créer une notification par message. Le texte du message n'y figure pas.
 */
class MessageReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Conversation $conversation,
        public readonly ?string $senderUsername,
        public readonly string $campaignTitle,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'message.received',
            'conversation_id' => $this->conversation->id,
            'username' => $this->senderUsername,
            'campaign_title' => $this->campaignTitle,
        ];
    }
}
