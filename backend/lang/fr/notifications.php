<?php

return [
    'campaign' => [
        'approved' => ['subject' => 'Votre campagne « :title » est publiée', 'body' => 'La modération a validé votre campagne « :title ». Elle est maintenant visible dans le catalogue.'],
        'changes_requested' => ['subject' => 'Modifications demandées pour « :title »', 'body' => 'La modération demande des modifications avant de publier votre campagne « :title ». Elle est revenue en brouillon.'],
        'suspended' => ['subject' => 'Votre campagne « :title » est suspendue', 'body' => 'La modération a suspendu votre campagne « :title ». Elle n\'est plus visible et n\'accepte plus de candidatures.'],
        'reinstated' => ['subject' => 'Votre campagne « :title » est rétablie', 'body' => 'La modération a rétabli votre campagne « :title ».'],
        'status_changed' => ['subject' => 'Statut de « :title » modifié', 'body' => 'Le statut de votre campagne « :title » a changé.'],
        'reason' => 'Motif : :reason',
        'action' => 'Voir ma campagne',
    ],
    'candidacy' => [
        'selected' => ['subject' => 'Vous êtes sélectionné pour « :title »', 'body' => 'Le développeur vous a sélectionné pour tester « :title ». Il va vous ajouter dans sa console de test, puis vous transmettre le lien dans votre espace.'],
        'rejected' => ['subject' => 'Votre candidature à « :title »', 'body' => 'Le développeur n\'a pas retenu votre candidature à « :title ».'],
        'deselected' => ['subject' => 'Sélection annulée pour « :title »', 'body' => 'Le développeur a annulé votre sélection pour « :title ».'],
        'restored' => ['subject' => 'Candidature remise en liste d\'attente pour « :title »', 'body' => 'Le développeur est revenu sur son refus : votre candidature à « :title » est de nouveau en liste d\'attente, à sa place d\'origine.'],
        'waitlisted' => ['subject' => 'Liste d\'attente pour « :title »', 'body' => 'Toutes les places de « :title » sont prises : votre candidature est en liste d\'attente.'],
        'action' => 'Voir mes candidatures',
    ],
    'recruitment' => [
        'spot_freed' => ['subject' => 'Une place s\'est libérée dans « :title »', 'body' => 'Un testeur sélectionné a retiré sa candidature à « :title ». Vous pouvez choisir un autre candidat dans la liste d\'attente.'],
    ],
    'testing' => [
        'console_added' => ['subject' => 'Ajouté dans la console pour « :title »', 'body' => 'Le développeur déclare vous avoir ajouté dans sa console de test pour « :title ». Le lien suivra dans votre espace.'],
        'link_sent' => ['subject' => 'Votre lien de test pour « :title » est disponible', 'body' => 'Le développeur vous a transmis le lien de test et ses instructions pour « :title ». Pour votre sécurité, le lien n\'est visible que dans votre espace TestLinker.'],
        'link_resent' => ['subject' => 'Nouveau lien de test pour « :title »', 'body' => 'Le développeur a remplacé votre lien de test pour « :title ». Le nouveau lien est visible dans votre espace TestLinker.'],
        'validated' => ['subject' => 'Participation validée pour « :title »', 'body' => 'Le développeur a validé votre participation au test de « :title ». Merci !'],
        'contested' => ['subject' => 'Participation contestée pour « :title »', 'body' => 'Le développeur conteste votre participation au test de « :title ».'],
        'clarification_requested' => ['subject' => 'Le développeur demande des précisions sur « :title »', 'body' => 'Le développeur de « :title » aimerait des précisions sur votre test. Répondez en envoyant un nouveau rapport depuis votre espace.'],
        'report_replied' => ['subject' => 'Réponse à votre rapport pour « :title »', 'body' => 'Le développeur a traité votre rapport sur « :title ».'],
        'dev_started' => ['subject' => 'Un testeur a commencé « :title »', 'body' => ':username déclare avoir commencé le test de « :title ».'],
        'dev_report_submitted' => ['subject' => 'Nouveau rapport pour « :title »', 'body' => ':username a envoyé un rapport sur « :title ».'],
        'dev_inactive' => ['subject' => 'Un testeur n\'a pas commencé « :title »', 'body' => ':username n\'a pas déclaré le début du test de « :title » depuis l\'envoi du lien. Contactez-le, ou libérez sa place si besoin : la plateforme ne le fait jamais à votre place.'],
        'dev_completed' => ['subject' => 'Un testeur a terminé « :title »', 'body' => ':username déclare avoir terminé le test de « :title ». Validez ou contestez sa participation.'],
        'action' => 'Voir mon test',
    ],
    'reward' => [
        'paid_declared' => ['subject' => 'Paiement déclaré pour « :title »', 'body' => 'Le développeur déclare vous avoir payé la récompense de « :title ». Confirmez la réception, ou contestez-la si vous n\'avez rien reçu.'],
        'received' => ['subject' => 'Récompense reçue pour « :title »', 'body' => 'Le testeur confirme avoir reçu sa récompense pour « :title ».'],
        'contested' => ['subject' => 'Récompense contestée pour « :title »', 'body' => 'Le testeur déclare ne pas avoir reçu la récompense de « :title ». Un litige est ouvert : donnez votre version.'],
    ],
    'dispute' => [
        'opened' => ['subject' => 'Litige ouvert pour « :title »', 'body' => 'Un litige est ouvert pour « :title ». Donnez votre version.'],
        'responded' => ['subject' => 'Réponse au litige pour « :title »', 'body' => 'L\'autre partie a répondu au litige pour « :title ».'],
        'withdrawn' => ['subject' => 'Litige retiré pour « :title »', 'body' => 'Le litige pour « :title » a été retiré par son auteur.'],
        'resolved' => ['subject' => 'Litige tranché pour « :title »', 'body' => 'Un modérateur a tranché le litige pour « :title ».'],
    ],
    'subscription' => [
        'activated' => ['subject' => 'Votre abonnement :plan est actif', 'body' => 'Le prestataire a confirmé votre paiement : votre abonnement :plan est actif jusqu\'au :date.'],
        'expiring' => ['subject' => 'Votre abonnement :plan se termine bientôt', 'body' => 'Votre abonnement :plan se termine le :date. Il ne se renouvelle pas automatiquement : payez une nouvelle période pour le prolonger.'],
        'expired' => ['subject' => 'Votre abonnement :plan est terminé', 'body' => 'Votre abonnement :plan est terminé. Vos campagnes en cours continuent ; l\'offre gratuite s\'applique aux nouvelles.'],
    ],
    'payment' => [
        'failed' => ['subject' => 'Paiement non abouti', 'body' => 'Le prestataire n\'a pas confirmé votre paiement pour l\'offre :plan. Aucun abonnement n\'a été activé. Vous pouvez réessayer.'],
    ],
    'billing' => [
        'action' => 'Voir mon abonnement',
    ],
    'account' => [
        'suspended' => ['subject' => 'Votre compte est suspendu', 'body' => 'Un administrateur a suspendu votre compte TestLinker. Vous ne pouvez plus vous connecter pendant la suspension.'],
        'banned' => ['subject' => 'Votre compte est banni', 'body' => 'Un administrateur a banni votre compte TestLinker. Vos campagnes publiques sont suspendues.'],
        'reinstated' => ['subject' => 'Votre compte est rétabli', 'body' => 'Votre compte TestLinker est de nouveau actif. Vous pouvez vous reconnecter.'],
        'until' => 'Fin de la suspension : :date.',
        'reason' => 'Motif : :reason',
        'contact' => 'Si vous pensez qu\'il s\'agit d\'une erreur, contactez l\'équipe TestLinker.',
        'action' => 'Se connecter',
    ],
];
