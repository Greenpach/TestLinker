# Tests de charge

Script : [`loadtest/catalogue.js`](../loadtest/catalogue.js), pour [k6](https://k6.io) (gratuit, Windows/Mac/Linux).

## Ce qui est simulé

- **Visiteurs** : catalogue (pages 1 à 3, recherches variées), fiche d'une campagne, catégories, avec des pauses de lecture.
- **Membres connectés** (facultatif) : 5 membres qui consultent leur espace, leurs candidatures, leurs notifications et leurs messages non lus, comme la PWA le fait régulièrement.

## Objectifs (le test échoue s'ils ne sont pas tenus)

| Mesure | Objectif |
|---|---|
| Requêtes en erreur | moins de 1 % |
| Catalogue, 95 % des réponses | moins de 800 ms |
| Fiche de campagne, 95 % des réponses | moins de 600 ms |
| Espace membre, 95 % des réponses | moins de 1 s |

Profils : `fumee` (5 visiteurs, 30 s, après chaque mise à jour), `normal` (50 visiteurs simultanés, 5 min), `pic` (jusqu'à 200 visiteurs).

## Lancer

1. Installez k6 : `winget install k6` (Windows) ou voir https://grafana.com/docs/k6/latest/set-up/install-k6/.
2. **Toutes les requêtes viennent de votre seule adresse IP**, alors que l'API limite chaque visiteur à 120 requêtes par minute. Le temps du test, sur le serveur :

   ```bash
   # dans backend/.env
   API_RATE_LIMIT=100000
   php artisan config:cache
   ```

   et, dans Cloudflare, une règle WAF « Ignorer » pour votre IP (sinon Cloudflare peut bloquer le test). **Remettez `API_RATE_LIMIT=120` et retirez la règle juste après.**
3. Lancez depuis votre PC (jamais depuis le serveur testé) :

   ```bash
   k6 run -e BASE_URL=https://api.exemple.com -e PROFILE=fumee loadtest/catalogue.js
   k6 run -e BASE_URL=https://api.exemple.com loadtest/catalogue.js
   k6 run -e BASE_URL=https://api.exemple.com -e PROFILE=pic \
          -e MEMBER_EMAIL=compte-de-test@exemple.com -e MEMBER_PASSWORD=... loadtest/catalogue.js
   ```

   Utilisez un compte créé pour le test, jamais un vrai compte.

## Lire le résultat

k6 affiche à la fin chaque objectif avec ✓ ou ✗. En cas d'échec :

- **Lenteur du catalogue** : vérifier que les index MySQL sont en place (`php artisan migrate:status`) et que les caches Laravel sont actifs (`php artisan optimize`).
- **Erreurs 429** : la limite `API_RATE_LIMIT` n'a pas été relevée (étape 2).
- **Erreurs 502/504** : augmenter `pm.max_children` dans `/etc/php/8.3/fpm/pool.d/www.conf` (par exemple 20 pour 4 Go de mémoire), puis `sudo systemctl restart php8.3-fpm`.

Notez les résultats (date, profil, temps p95, taux d'erreur) dans le tableau ci-dessous à chaque test important.

| Date | Serveur | Profil | Catalogue p95 | Fiche p95 | Erreurs |
|---|---|---|---|---|---|
| à remplir après la mise en ligne | | | | | |
