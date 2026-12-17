<?php

namespace App\Modules\Billing\Enums;

/**
 * Statut d'un paiement d'abonnement. Seule la réponse du prestataire (vérifiée auprès de son API)
 * fait passer un paiement en « succeeded » ; le retour du navigateur ne compte jamais.
 */
enum PaymentStatus: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case Failed = 'failed';
    // Abandonné : resté sans réponse du prestataire trop longtemps.
    case Cancelled = 'cancelled';

    public function isFinal(): bool
    {
        return $this !== self::Pending;
    }
}
