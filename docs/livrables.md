# Livrables de la V1

État à la fin du lot 8 (stabilisation). La section 26 du cahier des charges, qui fixe la liste officielle des 14 livrables, n'est pas dans le dépôt : la liste ci-dessous est reconstituée à partir du dossier de conception (§8) et reste à comparer avec le cahier des charges.

| N° | Livrable | Où le trouver |
|---|---|---|
| 1 | Code source de l'API (Laravel 13) | [`backend/`](../backend/) |
| 2 | Code source de la PWA (React, installable, français et anglais) | [`frontend/`](../frontend/) |
| 3 | Dossier de conception et décisions validées | [`01-conception.md`](01-conception.md) |
| 4 | Schéma de la base de données | [`01-conception.md`](01-conception.md) §4 et [`backend/database/migrations/`](../backend/database/migrations/) |
| 5 | Documentation de l'API | [`api-v1.md`](api-v1.md) et [`openapi.json`](openapi.json) (format OpenAPI, généré depuis le code) |
| 6 | Tests automatiques (backend et PWA), lancés à chaque envoi | [`backend/tests/`](../backend/tests/), `frontend/src/**/*.test.tsx`, [`.github/workflows/ci.yml`](../.github/workflows/ci.yml) |
| 7 | Tests de sécurité | [`securite.md`](securite.md), [`backend/tests/Feature/Security/`](../backend/tests/Feature/Security/) |
| 8 | Tests de concurrence (MySQL réel) | `backend/tests/Feature/Recruitment/RecruitmentConcurrencyTest.php` |
| 9 | Script et méthode des tests de charge | [`tests-de-charge.md`](tests-de-charge.md), [`loadtest/catalogue.js`](../loadtest/catalogue.js) |
| 10 | Guide d'installation sur un poste local (WAMP) | [`README.md`](../README.md) |
| 11 | Guide de mise en ligne (Hetzner + Cloudflare) et fichiers serveur | [`deploiement.md`](deploiement.md), [`deploy/`](../deploy/) |
| 12 | Guide d'exploitation (surveillance, sauvegarde, restauration, incidents) | [`exploitation.md`](exploitation.md) |
| 13 | Guide d'utilisation (testeurs et développeurs) | [`guide-utilisateur.md`](guide-utilisateur.md) |
| 14 | Guide de l'administration et de la modération | [`guide-administration.md`](guide-administration.md) |

## Reste à faire hors du code

- Comparer cette liste et les tests de sécurité (§23.6) avec le cahier des charges.
- Choisir le nom définitif (le nom « TestLinker » est provisoire) et le domaine.
- Rédiger les conditions d'utilisation et la politique de confidentialité (texte juridique).
- Lancer les tests de charge sur le serveur réel et noter les résultats dans [`tests-de-charge.md`](tests-de-charge.md).
- Valider la formule de réputation (§6.6) et, plus tard, le prix et le prestataire de paiement (désactivé pour le moment).
