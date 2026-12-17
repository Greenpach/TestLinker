<?php

namespace App\Modules\Rewards\Enums;

/**
 * Statuts d'une récompense (§2) : annoncée → due → paiement déclaré → réception confirmée ou contestée.
 * Le paiement se fait hors de la plateforme : « payé » n'est jamais automatique, c'est une déclaration du développeur,
 * et seule la confirmation du testeur (ou la décision d'un modérateur sur un litige) clôt la récompense.
 */
enum RewardStatus: string
{
    case Announced = 'announced';
    case Due = 'due';
    case PaidDeclared = 'paid_declared';
    case Received = 'received';
    case Contested = 'contested';
    case Cancelled = 'cancelled';

    public static function transitions(): array
    {
        return [
            // Annoncée dès l'envoi du lien ; due quand la participation est validée.
            'announced' => ['due', 'cancelled'],
            'due' => ['paid_declared'],
            'paid_declared' => ['received', 'contested'],
            // Litige : un modérateur tranche (payée → received, non payée → due), ou le testeur retire sa contestation.
            'contested' => ['received', 'due'],
            'received' => [],
            // Testeur de nouveau sélectionné après un abandon : la récompense est de nouveau annoncée.
            'cancelled' => ['announced'],
        ];
    }

    /** @return list<string> */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
