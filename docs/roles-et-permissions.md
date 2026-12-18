# Rôles et permissions

Livrable n° 8 du cahier des charges (§26). Les droits sont **toujours vérifiés par le serveur** ; la PWA ne fait que masquer ce qui n'est pas permis.

## Les rôles

| Rôle | Comment on l'obtient | Remarque |
|---|---|---|
| Visiteur | Sans compte | Consulte le catalogue, les fiches et les profils publics, les pages légales |
| Membre | Inscription (e-mail vérifié pour candidater ou publier) | Tout membre peut être à la fois **développeur** (il possède des applications et des campagnes) et **testeur** (il candidate). Ce ne sont pas des types de compte |
| Modérateur | Nommé par un administrateur (**Administration → Équipe**) | Reçoit seulement les permissions de sa mission (§4.5) |
| Administrateur | Uniquement depuis le serveur : `php artisan admin:grant adresse@exemple.com` | A toutes les permissions ; ne peut pas être sanctionné |

## Permissions d'administration

| Permission | Ce qu'elle permet | Modérateur | Administrateur |
|---|---|:-:|:-:|
| `campaigns.moderate` | Publier une campagne, demander des modifications, la suspendre ou la rétablir | ✅ | ✅ |
| `reports.handle` | Traiter les signalements | ✅ | ✅ |
| `users.view` | Consulter les membres (sans leur e-mail) | ✅ | ✅ |
| `disputes.handle` | Trancher un litige, voir ses pièces jointes et, à la demande, l'e-mail de test (accès journalisé) | ✅ | ✅ |
| `users.suspend` | Suspendre, bannir, rétablir un membre ; voir son e-mail | ❌ | ✅ |
| `roles.manage` | Nommer ou retirer un modérateur | ❌ | ✅ |
| `plans.manage` | Régler les offres (quota de campagnes actives) | ❌ | ✅ |
| `categories.manage` | Gérer les catégories d'applications | ❌ | ✅ |
| `settings.manage` | Paramètres : inscriptions, adresse de contact, textes légaux | ❌ | ✅ |
| `audit.view` | Lire le journal d'audit | ❌ | ✅ |

Décision du 18/12/2026 : les modérateurs voient les membres et les signalements, seul l'administrateur sanctionne.

## Droits sur les ressources d'un membre

| Action | Visiteur | Membre | Propriétaire de la campagne | Candidat concerné | Modérateur des litiges |
|---|:-:|:-:|:-:|:-:|:-:|
| Voir le catalogue et les profils publics | ✅ | ✅ | ✅ | ✅ | ✅ |
| Candidater | ❌ (redirection vers la connexion) | ✅ (sauf à sa propre campagne) | ❌ | — | — |
| Voir l'e-mail de test | ❌ | ❌ | ✅ (candidat retenu, accès journalisé) | ✅ (le sien) | sur un litige, accès journalisé |
| Sélectionner, refuser, confirmer l'ajout, envoyer le lien | ❌ | ❌ | ✅ | ❌ | ❌ |
| Voir le lien de test | ❌ | ❌ | ✅ | ✅ (le sien) | ❌ |
| Déclarer le début, envoyer un rapport, déclarer la fin | ❌ | ❌ | ❌ | ✅ | ❌ |
| Demander des précisions, valider ou contester une participation | ❌ | ❌ | ✅ | ❌ | ❌ |
| Joindre un fichier à un rapport | ❌ | ❌ | ❌ | ✅ | ❌ |
| Joindre une preuve de paiement | ❌ | ❌ | ✅ | ❌ | ❌ |
| Joindre un justificatif à un litige ouvert | ❌ | ❌ | ✅ (s'il est partie) | ✅ (s'il est partie) | ❌ |
| Télécharger une pièce jointe | ❌ | ❌ | ✅ | ✅ | ✅ |
| Voir ses sessions ouvertes et les fermer | ❌ | ✅ (les siennes) | — | — | — |

## Protection contre l'IDOR

Chaque route qui touche une ressource passe par une règle d'accès (Policy Laravel). Une ressource qui appartient à un autre membre répond **404**, pas 403, pour ne pas révéler qu'elle existe. Le test `tests/Feature/Security/SecurityTest.php` appelle chaque route de l'API en visiteur et avec un membre étranger pour le vérifier.
