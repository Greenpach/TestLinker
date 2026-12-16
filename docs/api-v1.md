# API v1 — routes disponibles (lot 1)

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

## Public

| Méthode | Route | Description |
|---|---|---|
| GET | `/profiles/{username}` | Profil public : `username`, `avatar_url`, `bio`, `country_code` (si le membre l'autorise), `member_since`, `stats`. **Jamais d'adresse e-mail.** 404 si le compte est banni |

> La documentation OpenAPI générée automatiquement sera ajoutée quand les routes métier arriveront (lot 2).
