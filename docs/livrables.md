# Livrables

Liste officielle des 14 livrables du cahier des charges (§26), état au 18/12/2026 après le lot 9.

| N° | Livrable (§26) | Où le trouver |
|---|---|---|
| 1 | Code source frontend (PWA React, installable, français et anglais) | [`frontend/`](../frontend/) |
| 2 | Code source backend (API Laravel 13) | [`backend/`](../backend/) |
| 3 | Migrations et schéma de base de données | [`backend/database/migrations/`](../backend/database/migrations/) et [`01-conception.md`](01-conception.md) §4 |
| 4 | Documentation d'installation | [`README.md`](../README.md) (poste local) |
| 5 | Documentation API | [`api-v1.md`](api-v1.md) et [`openapi.json`](openapi.json) (format OpenAPI, généré depuis le code) |
| 6 | Fichier d'environnement exemple sans secret | [`backend/.env.example`](../backend/.env.example), [`frontend/.env.example`](../frontend/.env.example) |
| 7 | Tests automatisés (lancés à chaque envoi sur GitHub) | [`backend/tests/`](../backend/tests/), `frontend/src/**/*.test.ts(x)`, [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) ; sécurité : [`securite.md`](securite.md) ; concurrence (MySQL réel) : `RecruitmentConcurrencyTest` ; charge : [`tests-de-charge.md`](tests-de-charge.md) |
| 8 | Documentation des rôles et permissions | [`roles-et-permissions.md`](roles-et-permissions.md) |
| 9 | Documentation de déploiement (dont la préproduction) | [`deploiement.md`](deploiement.md), [`deploy/`](../deploy/) |
| 10 | Procédure de sauvegarde et restauration | [`deploiement.md`](deploiement.md) §9 et [`exploitation.md`](exploitation.md#restaurer-une-sauvegarde) |
| 11 | Guide administrateur | [`guide-administration.md`](guide-administration.md) |
| 12 | Guide utilisateur | [`guide-utilisateur.md`](guide-utilisateur.md) |
| 13 | Liste des limitations connues | [`limitations.md`](limitations.md) |
| 14 | Liste des intégrations externes et de leurs prérequis | [`integrations.md`](integrations.md) |

Le dossier de conception et les décisions validées restent dans [`01-conception.md`](01-conception.md).

## Reste à faire hors du code

- Choisir le nom définitif (« TestLinker » est provisoire) et le nom de domaine.
- Faire rédiger ou valider les conditions d'utilisation et la politique de confidentialité, puis les coller dans **Administration → Paramètres** (un texte provisoire est affiché d'ici là).
- Confirmer les choix provisoires listés dans [`limitations.md`](limitations.md) (taille des pièces jointes, notifications push…).
- Lancer les tests de charge sur le serveur réel et noter les résultats dans [`tests-de-charge.md`](tests-de-charge.md).
- Après la mise en ligne : cache des annonces publiques et tests navigateur (Playwright), une fois les temps de réponse mesurés.
