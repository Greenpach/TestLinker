# TestLinker

> Nom provisoire. Plateforme communautaire qui met en relation des développeurs et des testeurs d'applications (Android, iOS, Web).

- Cahier des charges : référence fonctionnelle du projet.
- Conception et décisions validées : [`docs/01-conception.md`](docs/01-conception.md)
- Routes de l'API : [`docs/api-v1.md`](docs/api-v1.md)
- Mise en ligne (Hetzner + Cloudflare) : [`docs/deploiement.md`](docs/deploiement.md), sans nom de domaine : [`docs/deploiement-sans-domaine.md`](docs/deploiement-sans-domaine.md), exploitation : [`docs/exploitation.md`](docs/exploitation.md)
- Sécurité : [`docs/securite.md`](docs/securite.md), tests de charge : [`docs/tests-de-charge.md`](docs/tests-de-charge.md)
- Guides : [utilisation](docs/guide-utilisateur.md), [administration et modération](docs/guide-administration.md)
- Liste des livrables : [`docs/livrables.md`](docs/livrables.md)

## Organisation du dépôt

| Dossier | Contenu |
|---|---|
| `backend/` | API Laravel 13 (PHP ≥ 8.3), MySQL |
| `frontend/` | Application PWA : React + TypeScript + Vite + Tailwind |
| `docs/` | Conception, API, guides |
| `.github/workflows/` | Tests automatiques lancés à chaque envoi sur GitHub |
| `deploy/` | Fichiers du serveur de production (Nginx, worker, cron, sauvegarde, pare-feu) |
| `loadtest/` | Script de tests de charge (k6) |

## État d'avancement

| Lot | Contenu | État |
|---|---|---|
| 1 | Fondations : comptes, vérification de l'e-mail, mot de passe oublié, profils, appareils, rôles d'administration, historique des statuts, français et anglais, PWA de base | ✅ |
| 2 | Applications et campagnes, catalogue avec recherche et filtres, modération préalable, notifications, photo de profil et icônes | ✅ |
| 3 | Candidatures, sélection manuelle, liste d'attente | ✅ |
| 4 | Liens de test et participations, rapports, validation ; modifier une campagne publiée la renvoie en modération | ✅ |
| 5 | Récompenses déclaratives et litiges, messagerie, blocage, signalements, réputation | ✅ |
| 6 | Offres, abonnement Premium, paiement (CinetPay ou prestataire simulé), quotas. **Paiement désactivé pour le moment : tout est gratuit** | ✅ |
| 7 | Administration : tableau de bord, membres et sanctions, signalements, équipe de modération, offres, journal d'audit | ✅ |
| 8 | Stabilisation : tests de sécurité, anonymisation après 24 mois, tests de charge, guides de mise en ligne, d'exploitation et d'utilisation | ✅ |

---

## Installer le projet sur votre PC Windows (WAMP)

### Ce qu'il faut avoir installé

1. **WAMP** avec **PHP 8.3 ou plus** (déjà installé chez vous).
2. **Composer** : https://getcomposer.org/download/ (prenez « Composer-Setup.exe » et choisissez le PHP 8.3 de WAMP pendant l'installation).
3. **Node.js 22** : https://nodejs.org (version « LTS »).
4. **Git** : https://git-scm.com/download/win

Vérifiez dans PowerShell :

```powershell
php -v
composer -V
node -v
git --version
```

### 1. Récupérer le code

```powershell
cd C:\wamp64\www
git clone https://github.com/Greenpach/TestLinker.git
cd TestLinker
```

### 2. Créer la base de données

Ouvrez **phpMyAdmin** (icône WAMP → phpMyAdmin) et créez une base nommée `testlinker`, avec l'interclassement `utf8mb4_unicode_ci`.

### 3. Lancer l'API (backend)

```powershell
cd C:\wamp64\www\TestLinker\backend
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Laissez cette fenêtre ouverte. L'API tourne sur http://localhost:8000.

Ouvrez une **autre** fenêtre PowerShell pour le traitement en arrière-plan (notifications et e-mails) :

```powershell
cd C:\wamp64\www\TestLinker\backend
php artisan queue:work
```

Sans cette fenêtre, les notifications de modération n'arrivent pas.

> Si votre MySQL WAMP a un mot de passe, renseignez-le dans `backend\.env` à la ligne `DB_PASSWORD=`.

### 4. Lancer l'application (frontend)

Ouvrez une **deuxième** fenêtre PowerShell :

```powershell
cd C:\wamp64\www\TestLinker\frontend
npm install
npm run dev
```

Ouvrez **http://localhost:5173** dans votre navigateur.

### Comptes de démonstration

Créés par `php artisan migrate --seed` :

| E-mail | Mot de passe | Rôle |
|---|---|---|
| `admin@testlinker.local` | `password-de-test` | administrateur |
| `moderateur@testlinker.local` | `password-de-test` | modérateur |
| `membre@testlinker.local` | `password-de-test` | membre |
| `dev@testlinker.local` | `password-de-test` | membre, auteur des campagnes de démonstration |

Les comptes administrateur et modérateur voient le menu **Administration** (la modération des campagnes et des litiges s'y trouve, rubrique **Campagnes et litiges**).

### Essayer le lot 2

1. Connectez-vous avec `membre@testlinker.local`, ouvrez **Espace développeur** et créez une application, puis une campagne.
2. Cochez l'engagement de conformité et cliquez sur **Envoyer en modération**.
3. Déconnectez-vous, connectez-vous avec `admin@testlinker.local`, ouvrez **Administration**, puis **Campagnes et litiges** : publiez la campagne ou demandez des modifications.
4. La campagne apparaît dans le catalogue de la page d'accueil. Le membre reçoit une notification.

### Essayer le lot 3

1. Connectez-vous avec `membre@testlinker.local`, ouvrez une campagne du catalogue et cliquez sur **Candidater pour tester**. Gardez ou changez l'adresse e-mail de test, cochez le consentement et envoyez.
2. Le menu **Mes candidatures** affiche le statut, l'ordre d'arrivée et permet de retirer sa candidature.
3. Connectez-vous avec `dev@testlinker.local`, ouvrez **Espace développeur**, puis la campagne : la section **Candidats** permet de sélectionner, refuser, annuler une sélection (motif obligatoire) ou revenir sur un refus (motif obligatoire).
4. Quand toutes les places sont prises, la campagne passe en « Recrutement complet » et les candidatures en attente passent en liste d'attente. Personne n'est promu automatiquement.

### Essayer le lot 4

1. Avec `dev@testlinker.local`, dans la section **Candidats** d'une campagne, sélectionnez un candidat. Cliquez sur **Afficher l'e-mail de test** (chaque affichage est enregistré), suivez le guide de la plateforme, puis cliquez sur **J'ai ajouté ce testeur dans la console**.
2. Envoyez le lien de test (une adresse `https://…`) et, si besoin, des instructions.
3. Avec le compte du candidat, ouvrez **Mes candidatures** puis **Ouvrir mon espace de test** : affichez le lien, déclarez le début, envoyez un rapport, puis déclarez la fin. Pour Android, un compteur indicatif de 14 jours s'affiche.
4. Revenez sur le compte développeur : consultez les rapports, répondez, puis validez ou contestez la participation (motif obligatoire). Les sept indicateurs de la campagne restent séparés.
5. Modifiez une campagne publiée : elle repasse en modération et disparaît du catalogue jusqu'à la validation, sans interrompre les tests en cours.

Le test des sélections simultanées a besoin de MySQL. Sous WAMP, créez une base `testlinker_test`, puis lancez dans `backend` :

```
set DB_CONNECTION=mysql
set DB_DATABASE=testlinker_test
php artisan test --group=concurrency
```

### Essayer le lot 6

> **Le paiement est désactivé pour le moment : tout est gratuit** (10 campagnes actives pour chacun). Pour essayer quand même le parcours de paiement, mettez `BILLING_ENABLED=true` dans `backend\.env` et `VITE_BILLING_ENABLED=true` dans `frontend\.env`, puis relancez les deux.

En local, le paiement passe par un **prestataire simulé** (`BILLING_GATEWAY=fake` dans `backend\.env`) : aucun argent n'est débité.

1. Ouvrez **Offres** dans le menu : l'offre gratuite (2 campagnes actives) et l'offre Premium.
2. Connecté avec `dev@testlinker.local`, cliquez sur **Payer 1 mois**. Une page « Paiement simulé » s'ouvre : cliquez sur **Payer** (ou **Refuser**).
3. Vous revenez sur la PWA : la page vérifie le paiement auprès du prestataire, puis **Mon abonnement** (lien dans l'espace développeur) affiche l'offre Premium, sa date de fin et le nouveau quota.
4. Les rappels de fin de période, la fin des abonnements et la revérification des paiements en attente passent par une tâche planifiée. En local, laissez tourner dans une autre fenêtre :

```powershell
cd C:\wamp64\www\TestLinker\backend
php artisan schedule:work
```

Pour la mise en ligne avec CinetPay, voir `docs/01-conception.md` §6.7.

### Essayer le lot 7

1. Avec `membre@testlinker.local`, signalez une campagne du catalogue (bouton **Signaler** sur sa page).
2. Connectez-vous avec `moderateur@testlinker.local` et ouvrez **Administration** : le tableau de bord compte le signalement ouvert. Dans **Signalements**, examinez-le et clôturez-le (fondé ou sans suite, décision obligatoire). Le membre reçoit une notification.
3. Le modérateur consulte les **Membres** mais ne peut pas sanctionner. Connectez-vous avec `admin@testlinker.local` : dans la fiche d'un membre, suspendez-le (avec ou sans date de fin), bannissez-le ou rétablissez-le, motif obligatoire. Le membre est déconnecté immédiatement.
4. L'administrateur gère aussi l'**Équipe** (donner ou retirer le rôle de modérateur depuis la fiche d'un membre), les **Offres** (nom, quota, prix) et lit le **Journal** de toutes les décisions.
5. Les suspensions datées se lèvent seules : laissez tourner `php artisan schedule:work` (voir le lot 6), ou reconnectez-vous après la date de fin.

**En production**, créez le premier administrateur depuis le serveur, après son inscription sur la PWA :

```bash
php artisan admin:grant adresse@exemple.com
```

### Essayer le lot 8

1. Lancez les tests de sécurité : `cd backend` puis `php artisan test --filter=SecurityTest`.
2. Anonymisation des anciennes campagnes (décision Q11) : `php artisan privacy:anonymize`. Elle tourne seule chaque nuit avec `php artisan schedule:work` (local) ou le cron (serveur), et ne touche que les campagnes terminées depuis plus de 24 mois.
3. Pour la mise en ligne, suivez [`docs/deploiement.md`](docs/deploiement.md) pas à pas.

### Où voir les e-mails en développement ?

Aucun e-mail n'est vraiment envoyé : ils sont écrits à la fin du fichier `backend\storage\logs\laravel.log`. Vous y trouverez les liens de vérification et de réinitialisation du mot de passe.

---

## Lancer les tests

```powershell
cd backend
php artisan test
```

```powershell
cd frontend
npm test
```

## Règles du projet

- Aucun secret dans le dépôt : le fichier `.env` n'est jamais envoyé sur GitHub.
- Les droits d'accès sont toujours vérifiés par l'API, jamais seulement dans l'application.
- Tous les textes de l'interface sont dans `frontend/src/i18n/locales/fr.json` et `en.json`.
- Chaque fonctionnalité est livrée avec ses tests automatiques.
