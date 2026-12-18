# API v1 — routes disponibles (lots 1 à 9)

> Format OpenAPI, généré depuis le code : [`openapi.json`](openapi.json) (`php artisan scramble:export --path=../docs/openapi.json`).

Préfixe : `/api/v1`. Réponses en JSON. Langue des messages : en-tête `Accept-Language` (`fr` par défaut, ou `en`).

**Authentification :** session Sanctum en mode SPA.
1. `GET /sanctum/csrf-cookie` dépose le cookie `XSRF-TOKEN`.
2. Chaque requête `POST`, `PUT`, `PATCH` ou `DELETE` renvoie sa valeur dans l'en-tête `X-XSRF-TOKEN`.
3. Le cookie de session est HttpOnly : aucun jeton n'est stocké dans le navigateur.

**Codes d'erreur :**

| Code | Signification |
|---|---|
| `401` | Non connecté |
| `403` | Action interdite, ou compte suspendu |
| `404` | La ressource n'existe pas **ou** appartient à un autre membre (pour ne pas révéler son existence) |
| `419` | Jeton CSRF expiré |
| `422` | Erreurs de validation, dans `errors.<champ>[]` |
| `429` | Trop de tentatives (en-tête `Retry-After`). L'API accepte 120 requêtes par minute et par membre, ou par adresse IP pour un visiteur (`API_RATE_LIMIT`) |

## Authentification

| Méthode | Route | Accès | Limite | Description |
|---|---|---|---|---|
| POST | `/auth/register` | invité | 10/h par IP | `username`, `email`, `password`, `password_confirmation`, `country_code` (ISO 3166-1), `accept_terms`, `accept_privacy`, `locale?`. Connecte le membre et envoie l'e-mail de vérification. **201** |
| POST | `/auth/login` | invité | 5/min (e-mail + IP), 20/min par IP | `email`, `password`, `remember?` |
| POST | `/auth/logout` | membre | — | **204** |
| POST | `/auth/forgot-password` | tous | 3/min par e-mail | `email`. Réponse identique que le compte existe ou non |
| POST | `/auth/reset-password` | tous | idem | `token`, `email`, `password`, `password_confirmation`. Ferme toutes les sessions ouvertes |
| POST | `/auth/email/verify/{id}/{hash}?expires=…&signature=…` | membre concerné | 6/min | Lien signé envoyé par e-mail (transmis par la PWA) |
| POST | `/auth/email/verification-notification` | membre | 2/min | Renvoie l'e-mail de vérification. **204** |

## Espace personnel (membre connecté, compte actif)

| Méthode | Route | Description |
|---|---|---|
| GET | `/me` | Profil privé : `id`, `username`, `email`, `email_verified`, `country_code`, `locale`, `bio`, `avatar_url`, `show_country`, `roles[]`, `created_at` |
| PUT | `/me/profile` | `username?`, `bio?` (≤ 1000), `country_code?`, `show_country?`, `locale?` |
| PUT | `/me/password` | `current_password`, `password`, `password_confirmation`. Ferme les autres sessions. **204** (5/min) |
| DELETE | `/me` | `password`. Supprime le compte, le profil et les appareils. **204** (5/min) |
| GET | `/me/devices` | Liste des appareils |
| POST | `/me/devices` | `kind` (`android`, `ios`, `desktop` ou `tablet`), `model?`, `os_name?`, `os_version?`, `browser?`. 20 appareils maximum. **201** |
| PUT | `/me/devices/{id}` | Mêmes champs. **404** si l'appareil appartient à un autre membre |
| DELETE | `/me/devices/{id}` | **204**, ou **404** si l'appareil appartient à un autre membre |
| POST | `/me/avatar` | Fichier `avatar` (PNG, JPG ou WebP, 2 Mo max., 64 à 4096 px). Recadré en carré de 256 px, converti en WebP (10/min) |
| DELETE | `/me/avatar` | Retire la photo |
| GET | `/me/applications` | Mes applications |
| GET | `/me/campaigns` | Mes campagnes, tous statuts, avec le bloc privé `owner` |

## Applications (membre connecté)

| Méthode | Route | Description |
|---|---|---|
| POST | `/applications` | `name` (≤ 80), `description` (≤ 5000), `category_id`, `public_url?` (http ou https), `platforms[]` (`android`, `ios`, `web`). **201** (30/min) |
| PUT | `/applications/{id}` | Mêmes champs. **404** si l'application appartient à un autre membre |
| POST | `/applications/{id}/icon` | Fichier `icon`, mêmes règles que l'avatar, 512 px (10/min) |
| DELETE | `/applications/{id}` | **204**. Refusé (**422**) si une campagne n'est plus en brouillon |

## Campagnes (propriétaire)

Statuts : `draft` → `pending_moderation` → `published` ⇄ `recruitment_full` → `in_progress` → `completed` → `archived`, plus `suspended` (décision de modération).
Un brouillon est modifiable. Une campagne `published` ou `recruitment_full` l'est aussi, mais l'enregistrement la renvoie en `pending_moderation` (motif `edited` dans l'historique) : elle quitte le catalogue pendant la relecture, et les tests déjà lancés continuent. Une fois approuvée, elle redevient `recruitment_full` si toutes les places sont prises.

| Méthode | Route | Description |
|---|---|---|
| POST | `/campaigns` | Crée un brouillon. Champs : `application_id`, `title` (≤ 120), `short_description` (≤ 280), `instructions?`, `version_to_test?`, `capacity` (1 à 500), `duration_days` (1 à 365), `apply_deadline?`, `target_countries[]?` (vide = tous les pays), `target_devices[]?`, `waitlist_enabled`, `inactivity_reminder_days` (1 à 60, 7 par défaut), `platforms[]` (voir ci-dessous), `reward_enabled` et, si activée, `reward_amount`, `reward_currency` (EUR, USD, GBP, XOF), `reward_conditions`, `reward_payment_method`, `reward_payment_delay_days`. **201** (30/min) |
| PUT | `/campaigns/{id}` | Mêmes champs sauf `application_id`. Brouillon : reste un brouillon. Publiée ou complète : repasse en modération. **422** dans les autres statuts, ou si `capacity` est inférieure au nombre de sélectionnés actifs |
| POST | `/campaigns/{id}/publish` | `compliance_accepted: true`. Exige un e-mail vérifié. Offre gratuite : 2 campagnes actives au plus. Passe en `pending_moderation` |
| POST | `/campaigns/{id}/withdraw` | Retire de la modération (retour en brouillon) |
| POST | `/campaigns/{id}/close` | Ferme le recrutement (`in_progress`) |
| POST | `/campaigns/{id}/complete` | Termine la campagne |
| POST | `/campaigns/{id}/archive` | Archive (brouillon, terminée ou suspendue) |

Chaque élément de `platforms[]` : `platform` (doit être déclarée par l'application), `options` (`track` pour Android ; `invite_mode` obligatoire pour iOS, `build_number?`, `expires_on?` ; `browsers[]` et `operating_systems[]` pour le Web), `demo_credentials?` (Web seulement, chiffré, visible du seul propriétaire).

Le détail d'une campagne (`GET /campaigns/{id}`) contient `my_candidacy` : `{ id, status }` de la candidature du membre connecté, sinon `null`.

**Le lien privé de test n'est jamais saisi dans la campagne** : il est transmis à chaque testeur sélectionné (lot 4).

## Candidatures (lot 3)

Statuts : `pending` (en attente de décision), `waitlisted` (liste d'attente), `selected`, `console_added` et `link_sent` (lot 4), `rejected`, `withdrawn`.
Les trois statuts « sélectionné actif » (`selected`, `console_added`, `link_sent`) ne dépassent jamais la capacité.
Chaque opération verrouille la campagne en base (`SELECT … FOR UPDATE`) : deux sélections simultanées ne peuvent pas dépasser la capacité.

**Côté candidat (membre connecté)**

| Méthode | Route | Description |
|---|---|---|
| POST | `/campaigns/{id}/candidacies` | `testing_email` (chiffré en base), `consent: true`, `device_id?` (un de ses appareils). E-mail du compte vérifié obligatoire. Refusé (**422**, `errors.candidacy`) : sa propre campagne, recrutement fermé ou date limite passée, pays non ciblé, candidature déjà envoyée. **404** si la campagne n'est pas publique. Statut `pending`, ou `waitlisted` si toutes les places sont prises. **201** (30/min) |
| GET | `/me/candidacies` | Mes candidatures, 20 par page, avec mon e-mail de test, ma position, le dernier motif, `has_test_link`, `participation` et `campaign.platforms` (le lien lui-même n'y figure pas) |
| GET | `/me/candidacies/{id}` | Une de mes candidatures (même format) |
| POST | `/me/candidacies/{id}/withdraw` | Retire ma candidature (sauf si refusée, déjà retirée, ou campagne terminée). Si j'étais sélectionné, la place est libérée et le développeur est prévenu. Pas de nouvelle candidature possible ensuite |

**Côté propriétaire de la campagne** (sinon **404**)

| Méthode | Route | Description |
|---|---|---|
| GET | `/campaigns/{id}/candidates?status=` | Candidats par ordre d'arrivée, 50 par page. `status` : un statut, ou `active`. `meta.capacity` et `meta.active`. Chaque candidat contient `console_added_at`, `link` (`sent_at`, `viewed_at`) et `participation`. **Ni l'e-mail de test ni le lien ne sont renvoyés** |
| POST | `/campaigns/{id}/candidates/{candidate}/select` | Candidature `pending` ou `waitlisted`, campagne `published` ou `recruitment_full`. **409** `{ "code": "capacity_reached" }` si toutes les places sont prises |
| POST | `/campaigns/{id}/candidates/{candidate}/reject` | Candidature `pending` ou `waitlisted`. `reason?` |
| POST | `/campaigns/{id}/candidates/{candidate}/deselect` | Annule une sélection. `reason` obligatoire. La place est libérée, sans promotion automatique |
| POST | `/campaigns/{id}/candidates/{candidate}/restore` | Revient sur un refus. `reason` obligatoire. Retour en `waitlisted` à la position d'origine |

Quand la capacité est atteinte, la campagne passe en `recruitment_full` et toutes les candidatures `pending` passent en `waitlisted`, dans leur ordre d'arrivée. Dès qu'une place se libère, elle repasse en `published`.

Notifications : nouvelle candidature (développeur, interne), décision (candidat, interne et e-mail sans données privées), place libérée (développeur ; e-mail quand c'est le candidat qui s'est retiré).

## Liens de test et participations (lot 4)

Participation : `not_started` → `started` → `feedback_submitted` (premier rapport) → `completed` → `validated` ou `disputed`, et `abandoned` si le testeur se retire ou si sa sélection est annulée après l'envoi du lien (Q4). Le début et la fin sont **déclarés** par le testeur ; rien n'est vérifié auprès de Google ou d'Apple.
Les opérations sont possibles quand la campagne est `published`, `recruitment_full` ou `in_progress`, ou repassée en modération après avoir été publiée. Une campagne suspendue gèle les tests.

**Côté propriétaire de la campagne** (sinon **404**), préfixe `/campaigns/{id}/candidates/{candidate}`

| Méthode | Route | Description |
|---|---|---|
| GET | `/testing-email` | E-mail de test d'un candidat sélectionné (`selected`, `console_added`, `link_sent`), sinon **422**. **Chaque affichage est journalisé** (table `sensitive_accesses` : auteur, date, IP). `Cache-Control: no-store` (30/min) |
| POST | `/console-added` | Déclare l'ajout dans la console : `selected` → `console_added` |
| POST | `/test-link` | `test_url` (**https uniquement**, avec un nom d'hôte, sans identifiants ni espaces, 2048 caractères max.), `instructions?` (≤ 5000). Lien et instructions chiffrés en base. `console_added` → `link_sent` et création de la participation. Sur `link_sent`, **renvoi** : l'ancien lien est marqué `superseded_at` et reste dans l'historique. Le testeur est notifié ; **l'e-mail ne contient jamais le lien** (30/min) |
| GET | `/test-links` | Historique des liens envoyés, le plus récent d'abord, avec `viewed_at` |
| GET | `/reports` | Rapports du testeur |
| POST | `/reports/{report}/reply` | `reply?` (≤ 2000). Marque le rapport comme traité ; le testeur est notifié |
| POST | `/participation/validate` | Participation `completed` → `validated`. Possible aussi une fois la campagne terminée |
| POST | `/participation/contest` | `reason` obligatoire. `completed` → `disputed` et **ouverture d'un litige** (voir « Récompenses et litiges ») |
| POST | `/reward/paid` | `note?` (≤ 500, référence du paiement). Récompense `due` → `paid_declared`. Déclaration du développeur : le paiement se fait hors de la plateforme |

**Côté testeur** (sa propre candidature, sinon **404**), préfixe `/me/candidacies/{id}`

| Méthode | Route | Description |
|---|---|---|
| GET | `/test-link` | Lien en vigueur et instructions (candidature `link_sent`, campagne ni suspendue ni archivée), sinon **404**. La première ouverture enregistre `viewed_at` (cela ne prouve pas l'installation). `Cache-Control: no-store` (30/min) |
| POST | `/participation/start` | `not_started` → `started` (déclaré). Démarre le compteur indicatif de 14 jours (Android, affiché par la PWA) |
| POST | `/participation/complete` | `started` ou `feedback_submitted` → `completed` (déclaré). Ensuite, ni retrait ni annulation de sélection : le développeur valide ou conteste |
| GET | `/reports` | Mes rapports, avec la réponse du développeur |
| POST | `/reports` | `type` (`bug`, `suggestion`, `experience`), `description` (≤ 5000), `features_tested?`, `steps?`, `expected?`, `actual?`, `suggestions?`. Possible de `started` à `completed`. **201** (30/min) |
| POST | `/reward/received` | Récompense `paid_declared` → `received` (confirmation définitive du testeur) |
| POST | `/reward/contest` | `reason` obligatoire. `paid_declared` → `contested` et ouverture d'un litige |

Les sept indicateurs de la campagne (`owner.stats`) restent séparés : candidatures, liste d'attente, sélectionnés, ajoutés en console (déclaratif), liens transmis, tests commencés (déclaratif) et tests terminés. Une participation abandonnée ne compte plus.

Notifications : ajout en console, lien envoyé ou renvoyé, participation validée ou contestée, réponse à un rapport (testeur) ; début, nouveau rapport et fin déclarés (développeur, e-mail pour la fin seulement).

## Récompenses et litiges (lot 5)

La participation renvoyée au testeur et au développeur contient `reward` (ou `null`) et `dispute` (le litige le plus récent, ou `null`).

**Cycle d'une récompense :** `announced` (lien envoyé, si la campagne propose une récompense) → `due` (participation validée) → `paid_declared` (déclaré par le développeur) → `received` (confirmé par le testeur) ou `contested` (litige). Un abandon ou une participation non validée la rend `cancelled`. **« Payé » n'est jamais automatique.**

**Litiges :** ouverts automatiquement par une contestation de participation (développeur) ou de réception de récompense (testeur). Un seul litige ouvert à la fois par sujet.

| Méthode | Route | Description |
|---|---|---|
| POST | `/disputes/{id}/respond` | L'autre partie donne sa version : `response` (≤ 2000), modifiable tant que le litige est ouvert |
| POST | `/disputes/{id}/withdraw` | L'auteur retire le litige ; l'autre partie obtient gain de cause |

Effets d'une décision : participation contestée → raison au testeur = `validated` et récompense due ; raison au développeur = `rejected` (non validée) et récompense annulée. Récompense contestée → raison au testeur = de nouveau `due` (paiement à refaire) ; raison au développeur = `received`. Les deux parties sont notifiées.

## Messagerie, blocage, signalements (lot 5)

Messagerie (Q9) : uniquement entre le développeur d'une campagne et l'un de ses candidats, **une conversation par candidature**. Pour toute autre personne : **404**.

| Méthode | Route | Description |
|---|---|---|
| POST | `/conversations` | `candidate_id`. Ouvre ou retrouve la conversation (candidat ou propriétaire de la campagne) |
| GET | `/me/conversations` | Mes conversations, 20 par page, avec `unread_count`, `blocked` et le dernier message |
| GET | `/me/conversations/unread-count` | Nombre de conversations avec des messages non lus |
| GET | `/conversations/{id}` | La conversation et ses 50 derniers messages (`messages`, `meta.has_more`) ; `before={id}` pour les plus anciens. L'ouverture marque la conversation comme lue |
| POST | `/conversations/{id}/messages` | `body` (texte, ≤ 2000). **201**. Refusé (**422**) si l'un des deux a bloqué l'autre (20/min). Une notification seulement si le destinataire n'avait rien de non lu |
| GET | `/me/blocks` | Membres que j'ai bloqués |
| POST | `/me/blocks` | `username`. **201** (ou 200 si déjà bloqué). Le membre bloqué n'est pas prévenu |
| DELETE | `/me/blocks/{username}` | Débloque |
| POST | `/reports` | `type` (`user`, `campaign`, `message`), `id` (pseudo ou identifiant), `reason` (`spam`, `scam`, `abuse`, `inappropriate`, `other`), `details?`. **201** (200 si déjà signalé et encore ouvert). Un message ne peut être signalé que par son destinataire. Traité par les modérateurs dans `/admin/reports` |

## Modération (permission `campaigns.moderate`)

| Méthode | Route | Description |
|---|---|---|
| GET | `/moderation/campaigns?status=pending_moderation\|suspended` | File d'attente, les plus anciennes d'abord |
| POST | `/moderation/campaigns/{id}/approve` | Publie. `reason?` |
| POST | `/moderation/campaigns/{id}/request-changes` | Retour en brouillon. `reason` obligatoire, transmis au développeur |
| POST | `/moderation/campaigns/{id}/suspend` | Campagne publique uniquement. `reason` obligatoire |
| POST | `/moderation/campaigns/{id}/reinstate` | Rétablit une campagne suspendue |

Chaque décision est inscrite dans l'historique des statuts et notifiée au développeur (notification interne et e-mail).

**Litiges (permission `disputes.handle`)**

| Méthode | Route | Description |
|---|---|---|
| GET | `/moderation/disputes?status=open\|resolved\|withdrawn` | File des litiges (ouverts : les plus anciens d'abord) |
| GET | `/moderation/disputes/{id}` | Détail : les deux versions, la participation, la récompense et les rapports du testeur |
| POST | `/moderation/disputes/{id}/resolve` | `outcome` (`in_favor_of_opener` ou `in_favor_of_respondent`), `resolution` obligatoire, envoyé aux deux parties. Refusé si le modérateur est partie au litige |
| GET | `/moderation/disputes/{id}/testing-email` | E-mail de test du testeur, sur un litige uniquement ; chaque affichage est journalisé (`sensitive_accesses`) |

## Administration (lot 7)

Toutes les routes `/admin/*` exigent une session d'un compte actif ayant un rôle d'administration (sinon **401** pour un visiteur, **403** pour un membre), puis la permission indiquée. La permission est vérifiée **avant** de chercher la ressource : un membre reçoit 403 même pour un identifiant inexistant. L'administrateur a toutes les permissions. Chaque décision est inscrite au journal `admin_logs`. 60 requêtes par minute.

| Méthode | Route | Permission | Description |
|---|---|---|---|
| GET | `/admin/dashboard` | rôle d'administration | `users` (`total`, `new_7d`, `suspended`, `banned`), `campaigns` (`pending_moderation`, `public`, `suspended`), `reports_open`, `disputes_open` ; `billing` (`premium_active`, `revenue_30d` par devise) avec `plans.manage` |
| GET | `/admin/users?q=&status=&staff=1&page=` | `users.view` | 20 par page. `q` : partie du pseudonyme, ou e-mail exact (avec `users.suspend`). `email` n'est renvoyé qu'avec `users.suspend` |
| GET | `/admin/users/{id}` | `users.view` | Fiche : `details` (`stats`, `plan`, `plan_ends_at`, `sanctions`) |
| POST | `/admin/users/{id}/suspend` | `users.suspend` | `reason`, `until?` (date future, moins de 5 ans). Déconnecte le membre partout et le prévient par e-mail. Remplace une sanction en cours |
| POST | `/admin/users/{id}/ban` | `users.suspend` | `reason`. Suspend aussi ses campagnes `published`, `recruitment_full` et `in_progress` |
| POST | `/admin/users/{id}/reinstate` | `users.suspend` | `reason`. Les campagnes suspendues ne sont pas rétablies automatiquement |
| GET | `/admin/reports?status=open\|resolved\|dismissed&type=&page=` | `reports.handle` | File des signalements (ouverts : les plus anciens d'abord), avec `open_reports_on_target` |
| GET | `/admin/reports/{id}` | `reports.handle` | Détail. Pour un message, son texte (`target.body`) ; l'affichage est journalisé (`sensitive_accesses`) |
| POST | `/admin/reports/{id}/resolve` | `reports.handle` | Fondé. `resolution` obligatoire. Clôt aussi les autres signalements ouverts sur le même contenu (`meta.reports_closed`) et prévient leurs auteurs |
| POST | `/admin/reports/{id}/dismiss` | `reports.handle` | Sans suite. Mêmes règles |
| GET | `/admin/staff` | `roles.manage` | Membres de l'équipe et permissions de chaque rôle |
| POST | `/admin/users/{id}/roles` | `roles.manage` | `role` : `moderator` seulement. Compte actif et e-mail vérifié |
| DELETE | `/admin/users/{id}/roles/moderator` | `roles.manage` | Retire le rôle |
| GET | `/admin/plans` | `plans.manage` | Toutes les offres, y compris inactives |
| PUT | `/admin/plans/{id}` | `plans.manage` | `name_fr`, `name_en`, `max_active_campaigns`, `price_monthly`, `price_yearly` (entiers, multiples de 5, au moins 100 pour une offre payante), `is_active`. L'offre gratuite reste à 0 et active |
| GET | `/admin/audit-logs?action=&actor=&target_type=&target_id=&page=` | `audit.view` | Journal, 50 par page, du plus récent au plus ancien. `action` : exacte ou préfixe (`user`, `report`…) |

Actions journalisées : `campaign.published`, `campaign.draft`, `campaign.suspended` (décisions de modération), `dispute.resolved`, `report.resolved`, `report.dismissed`, `user.suspended`, `user.banned`, `user.reinstated`, `user.suspension_expired` (sans auteur), `role.granted`, `role.revoked`, `plan.updated`.

Le profil `/me` renvoie aussi `is_staff` et `permissions` (vide pour un membre).

## Offres et abonnement (lot 6)

> **Désactivé pour le moment : tout est gratuit.** Tant que `BILLING_ENABLED` n'est pas à `true`, `/plans`, `/me/subscription/checkout`, `/me/payments/{reference}` et `/billing/webhooks/{provider}` répondent **404**. `/me/subscription` renvoie `billing_enabled: false`, `plan: null` et le quota commun (celui de l'offre la plus haute).

| Méthode | Route | Description |
|---|---|---|
| GET | `/plans` | Public. Offres disponibles : `code`, `name`, `max_active_campaigns`, `features`, `price_monthly`, `price_yearly`, `currency` |
| GET | `/me/subscription` | Offre en vigueur (`plan`), période en cours (`subscription` : `period`, `starts_at`, `ends_at`, `renews`) ou `null`, quota (`usage.active_campaigns`, `usage.max_active_campaigns`) et 20 derniers paiements |
| POST | `/me/subscription/checkout` | `plan` (code d'une offre payante), `period` (`monthly` ou `yearly`). E-mail vérifié obligatoire. Crée un paiement `pending` et renvoie **201** avec `payment` et `checkout_url` (page du prestataire). **Rien n'est activé à ce stade**. 10 essais par heure |
| GET | `/me/payments/{reference}` | Statut d'un de ses paiements, **redemandé au prestataire** (page de retour de la PWA). 404 pour le paiement d'un autre membre |
| GET, POST | `/billing/webhooks/{provider}` | Notification du prestataire (sans session). Signature vérifiée (CinetPay : en-tête `x-token`), sinon **403** ; puis le statut est redemandé au prestataire. Idempotent |

Statuts d'un paiement : `pending` → `succeeded` (le prestataire confirme, montant et devise identiques) ou `failed` ; `cancelled` si aucune réponse après 48 h. Le Premium n'est **jamais** activé sur le seul retour du navigateur ni sur le seul contenu d'une notification.

## Notifications (membre connecté)

| Méthode | Route | Description |
|---|---|---|
| GET | `/notifications` | 20 par page, plus `unread_count` |
| PATCH | `/notifications/{id}/read` | **204** |
| PATCH | `/notifications/read-all` | **204** |

## Public

| Méthode | Route | Description |
|---|---|---|
| GET | `/profiles/{username}` | Profil public : `username`, `avatar_url`, `bio`, `country_code` (si le membre l'autorise), `member_since`, `stats` (`campaigns_published`, `tests_completed`, `rewards_confirmed`) et `reputation` (`score` sur 100, `counts`, `points` : le détail du calcul). **Jamais d'adresse e-mail.** 404 si le compte est banni |
| GET | `/categories` | Catégories, traduites selon `Accept-Language` |
| GET | `/campaigns` | Catalogue, 12 par page. Filtres : `q`, `platform`, `category` (slug), `country`, `reward` (`with` ou `without`), `open=1`, `sort` (`recent` ou `oldest`), `page` |
| GET | `/campaigns/{id}` | Détail d'une campagne publique (ou de la sienne, ou pour un modérateur). Sinon **404** |
| GET | `/applications/{id}` | Fiche d'une application et ses campagnes publiques |

Les indicateurs `selected`, `console_added` et `started` restent séparés. Les deux derniers sont **déclaratifs** : TestLinker ne les vérifie pas auprès de Google ou d'Apple.

## Ajouts du lot 9 (conformité au cahier des charges)

| Méthode | Route | Accès | Description |
|---|---|---|---|
| GET | `/legal/{terms\|privacy}` | tous | Texte de la page légale dans la langue demandée : `text`, `provisional` (vrai tant que l'administration n'a pas saisi le texte), `contact_email` |
| GET | `/me/sessions` | membre | Sessions ouvertes : `key` (empreinte, jamais l'identifiant réel), `current`, `device.browser`, `device.os`, `ip_address`, `last_active_at` |
| DELETE | `/me/sessions/{key}` | membre | Ferme une autre session. **204** ; **404** si elle n'est pas à lui ou si c'est la session en cours (5/min) |
| DELETE | `/me/sessions` | membre | Ferme toutes les autres sessions. **204** (5/min) |
| POST | `/campaigns/{id}/candidates/{candidate}/participation/request-details` | propriétaire | `message` (≤ 2000). Demande des précisions au testeur (e-mail), sans changer le statut. Un nouveau rapport du testeur efface la demande |
| POST | `/me/candidacies/{id}/reports/{report}/attachments` | candidat | Fichier `file` joint à l'un de ses rapports. **201** |
| POST | `/campaigns/{id}/candidates/{candidate}/reward/proof` | propriétaire | Fichier `file` : preuve de paiement, après la déclaration de paiement. **201** |
| POST | `/disputes/{id}/attachments` | parties | Fichier `file` : justificatif, tant que le litige est ouvert. **201** |
| GET | `/attachments/{id}` | parties, modérateurs des litiges | Télécharge le fichier (toujours en pièce jointe, `nosniff`). **404** pour tout autre membre |
| GET, POST | `/admin/categories` | `categories.manage` | Liste (avec le nombre d'applications), création : `slug` (minuscules, chiffres, tirets), `name_fr`, `name_en`, `sort?` |
| PUT, DELETE | `/admin/categories/{id}` | `categories.manage` | Modification ; suppression refusée (**422**) si une application l'utilise |
| GET, PUT | `/admin/settings` | `settings.manage` | `registrations_open`, `contact_email`, `terms_fr`, `terms_en`, `privacy_fr`, `privacy_en` (vide = texte provisoire) |

**Pièces jointes :** image (PNG, JPEG, WebP, réencodée en WebP sans métadonnées), PDF ou texte, vérifiés sur leur contenu réel ; 5 Mo au plus, 3 par rapport, preuve ou litige ; stockées sur un disque privé (10 envois par minute). Elles apparaissent dans les rapports (`attachments[]`), les récompenses (`proofs[]`) et les litiges (`attachments[]`, `can_attach`).

**Autres changements :**
- `GET /campaigns/{id}` renvoie `testing_email_required`. Pour une campagne uniquement Web, l'option de plateforme `testing_email_optional: true` rend l'e-mail de test facultatif ; `testing_email` et `consent` ne sont alors exigés que si une adresse est donnée.
- Le propriétaire reçoit dans `owner.details` les indicateurs complémentaires (§11.4) : `rejected`, `withdrawn`, `links_viewed`, `in_progress`, `abandoned`, `reports`, `rewards_due`, `rewards_paid_declared`, `rewards_received`, `rewards_contested`.
- `GET /admin/dashboard` ajoute `users.active_30d`, `users.developers_active`, `users.testers_active`, `applications`, `campaigns.in_progress`, `campaigns.completed` et le bloc `recruitment` (`candidacies`, `selected`, `tests_started`, `tests_completed`).
- `POST /auth/register` répond **422** quand l'administration a fermé les inscriptions.
- Les participations renvoient `clarification` (`requested_at`, `message`) ou `null`.

## Documentation OpenAPI

En local, la documentation générée automatiquement est consultable sur http://localhost:8000/docs/api (fichier brut : `/docs/api.json`).
