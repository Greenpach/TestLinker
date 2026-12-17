# API v1 — routes disponibles (lots 1 à 3)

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
| `429` | Trop de tentatives |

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
Seul un brouillon est modifiable.

| Méthode | Route | Description |
|---|---|---|
| POST | `/campaigns` | Crée un brouillon. Champs : `application_id`, `title` (≤ 120), `short_description` (≤ 280), `instructions?`, `version_to_test?`, `capacity` (1 à 500), `duration_days` (1 à 365), `apply_deadline?`, `target_countries[]?` (vide = tous les pays), `target_devices[]?`, `waitlist_enabled`, `inactivity_reminder_days` (1 à 60, 7 par défaut), `platforms[]` (voir ci-dessous), `reward_enabled` et, si activée, `reward_amount`, `reward_currency` (EUR, USD, GBP, XOF), `reward_conditions`, `reward_payment_method`, `reward_payment_delay_days`. **201** (30/min) |
| PUT | `/campaigns/{id}` | Mêmes champs sauf `application_id`. **422** si la campagne n'est plus un brouillon |
| POST | `/campaigns/{id}/publish` | `compliance_accepted: true`. Exige un e-mail vérifié. Offre gratuite : 2 campagnes actives au plus. Passe en `pending_moderation` |
| POST | `/campaigns/{id}/withdraw` | Retire de la modération (retour en brouillon) |
| POST | `/campaigns/{id}/close` | Ferme le recrutement (`in_progress`) |
| POST | `/campaigns/{id}/complete` | Termine la campagne |
| POST | `/campaigns/{id}/archive` | Archive (brouillon, terminée ou suspendue) |

Chaque élément de `platforms[]` : `platform` (doit être déclarée par l'application), `options` (`track` pour Android ; `invite_mode` obligatoire pour iOS, `build_number?`, `expires_on?` ; `browsers[]` et `operating_systems[]` pour le Web), `demo_credentials?` (Web seulement, chiffré, visible du seul propriétaire).

Le détail d'une campagne (`GET /campaigns/{id}`) contient `my_candidacy` : `{ id, status }` de la candidature du membre connecté, sinon `null`.

**Le lien privé de test n'est jamais saisi dans la campagne** : il sera transmis à chaque testeur sélectionné (lot 4).

## Candidatures (lot 3)

Statuts : `pending` (en attente de décision), `waitlisted` (liste d'attente), `selected`, `console_added` et `link_sent` (lot 4), `rejected`, `withdrawn`.
Les trois statuts « sélectionné actif » (`selected`, `console_added`, `link_sent`) ne dépassent jamais la capacité.
Chaque opération verrouille la campagne en base (`SELECT … FOR UPDATE`) : deux sélections simultanées ne peuvent pas dépasser la capacité.

**Côté candidat (membre connecté)**

| Méthode | Route | Description |
|---|---|---|
| POST | `/campaigns/{id}/candidacies` | `testing_email` (chiffré en base), `consent: true`, `device_id?` (un de ses appareils). E-mail du compte vérifié obligatoire. Refusé (**422**, `errors.candidacy`) : sa propre campagne, recrutement fermé ou date limite passée, pays non ciblé, candidature déjà envoyée. **404** si la campagne n'est pas publique. Statut `pending`, ou `waitlisted` si toutes les places sont prises. **201** (30/min) |
| GET | `/me/candidacies` | Mes candidatures, 20 par page, avec mon e-mail de test, ma position et le dernier motif |
| POST | `/me/candidacies/{id}/withdraw` | Retire ma candidature (sauf si refusée, déjà retirée, ou campagne terminée). Si j'étais sélectionné, la place est libérée et le développeur est prévenu. Pas de nouvelle candidature possible ensuite |

**Côté propriétaire de la campagne** (sinon **404**)

| Méthode | Route | Description |
|---|---|---|
| GET | `/campaigns/{id}/candidates?status=` | Candidats par ordre d'arrivée, 50 par page. `status` : un statut, ou `active`. `meta.capacity` et `meta.active`. **L'e-mail de test n'est pas renvoyé** (affichage journalisé au lot 4) |
| POST | `/campaigns/{id}/candidates/{candidate}/select` | Candidature `pending` ou `waitlisted`, campagne `published` ou `recruitment_full`. **409** `{ "code": "capacity_reached" }` si toutes les places sont prises |
| POST | `/campaigns/{id}/candidates/{candidate}/reject` | Candidature `pending` ou `waitlisted`. `reason?` |
| POST | `/campaigns/{id}/candidates/{candidate}/deselect` | Annule une sélection. `reason` obligatoire. La place est libérée, sans promotion automatique |
| POST | `/campaigns/{id}/candidates/{candidate}/restore` | Revient sur un refus. `reason` obligatoire. Retour en `waitlisted` à la position d'origine |

Quand la capacité est atteinte, la campagne passe en `recruitment_full` et toutes les candidatures `pending` passent en `waitlisted`, dans leur ordre d'arrivée. Dès qu'une place se libère, elle repasse en `published`.

Notifications : nouvelle candidature (développeur, interne), décision (candidat, interne et e-mail sans données privées), place libérée (développeur ; e-mail quand c'est le candidat qui s'est retiré).

## Modération (permission `campaigns.moderate`)

| Méthode | Route | Description |
|---|---|---|
| GET | `/moderation/campaigns?status=pending_moderation\|suspended` | File d'attente, les plus anciennes d'abord |
| POST | `/moderation/campaigns/{id}/approve` | Publie. `reason?` |
| POST | `/moderation/campaigns/{id}/request-changes` | Retour en brouillon. `reason` obligatoire, transmis au développeur |
| POST | `/moderation/campaigns/{id}/suspend` | Campagne publique uniquement. `reason` obligatoire |
| POST | `/moderation/campaigns/{id}/reinstate` | Rétablit une campagne suspendue |

Chaque décision est inscrite dans l'historique des statuts et notifiée au développeur (notification interne et e-mail).

## Notifications (membre connecté)

| Méthode | Route | Description |
|---|---|---|
| GET | `/notifications` | 20 par page, plus `unread_count` |
| PATCH | `/notifications/{id}/read` | **204** |
| PATCH | `/notifications/read-all` | **204** |

## Public

| Méthode | Route | Description |
|---|---|---|
| GET | `/profiles/{username}` | Profil public : `username`, `avatar_url`, `bio`, `country_code` (si le membre l'autorise), `member_since`, `stats`. **Jamais d'adresse e-mail.** 404 si le compte est banni |
| GET | `/categories` | Catégories, traduites selon `Accept-Language` |
| GET | `/campaigns` | Catalogue, 12 par page. Filtres : `q`, `platform`, `category` (slug), `country`, `reward` (`with` ou `without`), `open=1`, `sort` (`recent` ou `oldest`), `page` |
| GET | `/campaigns/{id}` | Détail d'une campagne publique (ou de la sienne, ou pour un modérateur). Sinon **404** |
| GET | `/applications/{id}` | Fiche d'une application et ses campagnes publiques |

Les indicateurs `selected`, `console_added` et `started` restent séparés. Les deux derniers sont **déclaratifs** : TestLinker ne les vérifie pas auprès de Google ou d'Apple.

## Documentation OpenAPI

En local, la documentation générée automatiquement est consultable sur http://localhost:8000/docs/api (fichier brut : `/docs/api.json`).
