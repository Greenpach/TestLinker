# Mise en ligne : serveur Hetzner + Cloudflare

Guide pas à pas pour publier TestLinker (décision Q14 : serveur Hetzner, Cloudflare devant). Remplacez `exemple.com` par votre domaine. Les fichiers cités sont dans le dossier [`deploy/`](../deploy/).

**Résultat attendu :**

| Adresse | Contenu | Hébergé par |
|---|---|---|
| `https://app.exemple.com` | PWA (fichiers statiques) | Cloudflare Pages (ou Nginx sur le serveur) |
| `https://api.exemple.com` | API Laravel, worker, tâches planifiées, MySQL | Serveur Hetzner |

Comptez environ deux heures la première fois.

> **Pas encore de nom de domaine ?** Suivez plutôt [`deploiement-sans-domaine.md`](deploiement-sans-domaine.md) : PWA à une adresse gratuite `pages.dev`, API sur le même serveur.

---

## 1. Préparer le serveur (Ubuntu 24.04)

Connectez-vous en SSH, puis :

```bash
sudo apt update && sudo apt upgrade -y
sudo apt install -y nginx mysql-server supervisor git unzip ufw rclone \
  php8.3-fpm php8.3-cli php8.3-mysql php8.3-mbstring php8.3-xml php8.3-curl \
  php8.3-intl php8.3-zip php8.3-bcmath php8.3-gd
# Composer
curl -sS https://getcomposer.org/installer | php && sudo mv composer.phar /usr/local/bin/composer
# Node.js 22 (seulement si la PWA est construite sur le serveur)
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash - && sudo apt install -y nodejs
```

Sécurité de base :

- Connexion SSH par clé uniquement : dans `/etc/ssh/sshd_config`, `PasswordAuthentication no` et `PermitRootLogin no`, puis `sudo systemctl reload ssh`.
- Mises à jour de sécurité automatiques : `sudo apt install -y unattended-upgrades && sudo dpkg-reconfigure -plow unattended-upgrades`.
- Dans la console Hetzner, vous pouvez aussi créer un **pare-feu Hetzner** avec les mêmes règles qu'à l'étape 6 (double protection).

## 2. Base de données MySQL

```bash
sudo mysql
```

```sql
CREATE DATABASE testlinker CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'testlinker'@'localhost' IDENTIFIED BY 'MOT_DE_PASSE_LONG_ET_ALEATOIRE';
GRANT ALL PRIVILEGES ON testlinker.* TO 'testlinker'@'localhost';
-- Compte en lecture seule pour la sauvegarde
CREATE USER 'testlinker_backup'@'localhost' IDENTIFIED BY 'AUTRE_MOT_DE_PASSE';
GRANT SELECT, SHOW VIEW, TRIGGER, LOCK TABLES, PROCESS ON *.* TO 'testlinker_backup'@'localhost';
FLUSH PRIVILEGES;
```

MySQL n'écoute que sur `127.0.0.1` par défaut : laissez-le ainsi (aucun accès depuis Internet).

## 3. Installer l'API

```bash
sudo mkdir -p /var/www/testlinker && sudo chown $USER:www-data /var/www/testlinker
git clone https://github.com/Greenpach/testlinker.git /var/www/testlinker
cd /var/www/testlinker/backend
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
cp .env.production.example .env
nano .env        # domaine, mot de passe MySQL, SMTP
php artisan key:generate
php artisan migrate --seed --force
php artisan storage:link
php artisan optimize
sudo chown -R www-data:www-data storage bootstrap/cache
sudo chmod -R ug+rwX storage bootstrap/cache
```

> `--seed` crée les rôles, les permissions et les catégories. Les comptes de démonstration (`admin@testlinker.local`, etc.) ne sont créés qu'avec `APP_ENV=local` : vérifiez bien `APP_ENV=production` avant de lancer la commande.

**Gardez une copie de `APP_KEY`** dans un gestionnaire de mots de passe : sans elle, les e-mails de test, liens de test et identifiants de démonstration chiffrés en base sont illisibles, même avec une sauvegarde.

## 4. Nginx et certificat d'origine Cloudflare

1. Dans Cloudflare : **SSL/TLS → Serveur d'origine → Créer un certificat** (pour `exemple.com` et `*.exemple.com`, 15 ans). Copiez le certificat et la clé :

   ```bash
   sudo mkdir -p /etc/ssl/cloudflare
   sudo nano /etc/ssl/cloudflare/exemple.com.pem   # certificat
   sudo nano /etc/ssl/cloudflare/exemple.com.key   # clé privée
   sudo chmod 600 /etc/ssl/cloudflare/exemple.com.key
   ```

2. Copiez la configuration de l'API (et celle de la PWA si vous n'utilisez pas Cloudflare Pages) :

   ```bash
   sudo cp /var/www/testlinker/deploy/nginx/testlinker-api.conf /etc/nginx/sites-available/
   sudo sed -i 's/exemple\.com/VOTRE-DOMAINE/g' /etc/nginx/sites-available/testlinker-api.conf
   sudo ln -s /etc/nginx/sites-available/testlinker-api.conf /etc/nginx/sites-enabled/
   sudo rm -f /etc/nginx/sites-enabled/default
   sudo nginx -t && sudo systemctl reload nginx
   ```

3. Dans Cloudflare, **SSL/TLS → Vue d'ensemble** : mode **« Full (strict) »**. Activez aussi **Toujours utiliser HTTPS**.

## 5. Worker et tâches planifiées

```bash
sudo cp /var/www/testlinker/deploy/supervisor/testlinker-worker.conf /etc/supervisor/conf.d/
sudo supervisorctl reread && sudo supervisorctl update
sudo supervisorctl status          # testlinker-worker_00 et _01 : RUNNING

sudo cp /var/www/testlinker/deploy/cron/testlinker /etc/cron.d/testlinker
sudo chmod 644 /etc/cron.d/testlinker
```

Le cron lance chaque minute `php artisan schedule:run`, qui déclenche lui-même :

| Tâche | Fréquence | Rôle |
|---|---|---|
| `billing:maintain` | toutes les heures | Abonnements (sans effet tant que le paiement est désactivé) |
| `moderation:lift-expired` | toutes les 15 min | Fin des suspensions datées |
| `privacy:anonymize` | chaque nuit, 03:30 UTC | Anonymisation 24 mois après la fin d'une campagne (Q11) |

## 6. Pare-feu : seulement Cloudflare, et le SSH pour vous

```bash
sudo cp /var/www/testlinker/deploy/scripts/cloudflare-ips.sh /usr/local/bin/
sudo ADMIN_IPS="VOTRE.IP.PUBLIQUE" /usr/local/bin/cloudflare-ips.sh
sudo ufw status
```

Le script :

- n'ouvre les ports 80 et 443 qu'aux adresses de Cloudflare (personne ne peut contourner Cloudflare en appelant l'IP du serveur) ;
- n'ouvre le SSH qu'à vos adresses (`ADMIN_IPS`) ;
- écrit ces adresses dans `TRUSTED_PROXIES` du `.env`, pour que Laravel voie l'**IP réelle** des visiteurs. Sans cela, tous les visiteurs auraient l'IP de Cloudflare, et la limitation des tentatives de connexion bloquerait tout le monde à la fois.

Il est relancé chaque lundi par le cron. Pour que le cron garde vos adresses SSH, ajoutez `ADMIN_IPS="..."` en tête de la ligne correspondante dans `/etc/cron.d/testlinker`.

> Si votre adresse IP change (box Internet), gardez la console Hetzner ouverte : elle permet de se connecter même si le SSH est fermé.

## 7. DNS Cloudflare

| Type | Nom | Contenu | Proxy |
|---|---|---|---|
| A | `api` | IP du serveur Hetzner | Activé (nuage orange) |
| CNAME | `app` | `testlinker.pages.dev` (étape 8) ou A vers le serveur | Activé |

Réglages recommandés dans Cloudflare :

- **Sécurité → WAF** : règles gérées activées (offre gratuite).
- **Règles de cache** : ne jamais mettre en cache `api.exemple.com/*` (l'API répond déjà `Cache-Control: no-store`).
- **Sécurité → Bots** : « Bot Fight Mode » peut bloquer les tests de charge : prévoyez une exception pour votre IP le temps d'un test.

## 8. Publier la PWA

### Option A (recommandée) : Cloudflare Pages

1. **Workers & Pages → Créer → Pages → Connecter à Git** : dépôt `Greenpach/testlinker`, branche `main`.
2. Réglages de construction :
   - Répertoire racine : `frontend`
   - Commande : `npm ci && npm run build`
   - Répertoire de sortie : `dist`
   - Variables d'environnement : `VITE_API_URL=https://api.exemple.com`, `VITE_BILLING_ENABLED=false`, `NODE_VERSION=22`
3. **Domaines personnalisés** : ajoutez `app.exemple.com`.

Les fichiers `frontend/public/_headers` et `_redirects` ajoutent les en-têtes de sécurité et renvoient toutes les routes vers la PWA. Chaque fusion dans `main` republie la PWA automatiquement.

### Option B : Nginx sur le serveur

```bash
cd /var/www/testlinker/frontend
printf 'VITE_API_URL=https://api.exemple.com\nVITE_BILLING_ENABLED=false\n' > .env.production
npm ci && npm run build
sudo cp ../deploy/nginx/testlinker-app.conf /etc/nginx/sites-available/
sudo sed -i 's/exemple\.com/VOTRE-DOMAINE/g' /etc/nginx/sites-available/testlinker-app.conf
sudo ln -s /etc/nginx/sites-available/testlinker-app.conf /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
```

## 9. Sauvegardes

```bash
sudo cp /var/www/testlinker/deploy/scripts/backup-mysql.sh /usr/local/bin/
sudo tee /etc/testlinker-backup.env > /dev/null <<'EOF'
DB_NAME=testlinker
DB_USER=testlinker_backup
DB_PASSWORD=AUTRE_MOT_DE_PASSE
BACKUP_DIR=/var/backups/testlinker
KEEP_DAYS=14
RCLONE_REMOTE=hetzner-box:testlinker
EOF
sudo chmod 600 /etc/testlinker-backup.env
sudo rclone config          # créer « hetzner-box » (Storage Box Hetzner en SFTP, ou Cloudflare R2 en S3)
sudo /usr/local/bin/backup-mysql.sh   # premier essai
```

La sauvegarde part chaque nuit à 02:15 (cron), est vérifiée, copiée hors du serveur, et gardée 14 jours. Pour la restauration, voir [`exploitation.md`](exploitation.md#restaurer-une-sauvegarde).

## 10. Premier administrateur et vérifications

1. Inscrivez-vous sur `https://app.exemple.com` avec votre vraie adresse, et validez l'e-mail reçu.
2. Sur le serveur : `cd /var/www/testlinker/backend && php artisan admin:grant votre@adresse.com`.
3. Vérifiez :

   ```bash
   curl -sI https://api.exemple.com/up                       # HTTP/2 200
   curl -s https://api.exemple.com/api/v1/campaigns | head -c 200
   curl -sI https://api.exemple.com/.env                     # 403 ou 404, jamais 200
   php artisan about --only=environment                      # Environment: production, Debug Mode: OFF
   ```

4. Dans le navigateur : connexion, création d'une campagne, envoi en modération, validation depuis **Administration**, réception de la notification par e-mail.
5. Lancez le test de charge « fumee » (voir [`tests-de-charge.md`](tests-de-charge.md)).

## 11. Mettre à jour

Après chaque fusion dans `main` :

```bash
cd /var/www/testlinker && bash deploy/scripts/deploy.sh
```

Le script met le site en maintenance quelques secondes, installe les dépendances, applique les migrations, recharge les caches et redémarre le worker. La PWA sur Cloudflare Pages se republie seule.

## Fichiers (icônes, avatars, pièces jointes)

Au lancement, ils sont stockés sur le disque du serveur et inclus dans la sauvegarde nocturne : icônes et avatars publics dans `storage/app/public` (`MEDIA_DISK=public`), pièces jointes **privées** dans `storage/app/private/attachments` (`ATTACHMENTS_DISK=local`). Les pièces jointes ne sont jamais servies directement par Nginx : elles passent par l'API, qui vérifie les droits. Pour passer plus tard à Hetzner Object Storage ou Cloudflare R2 :

```bash
composer require league/flysystem-aws-s3-v3
```

puis, dans `.env` : `MEDIA_DISK=s3` (et `ATTACHMENTS_DISK` vers un disque S3 **privé**, sans adresse publique), `AWS_ACCESS_KEY_ID`, `AWS_SECRET_ACCESS_KEY`, `AWS_DEFAULT_REGION`, `AWS_BUCKET`, `AWS_ENDPOINT`, `AWS_URL`, `AWS_USE_PATH_STYLE_ENDPOINT=true`, et copiez les fichiers existants dans le compartiment.

## Paiement (désactivé)

Tout est gratuit pour le moment (`BILLING_ENABLED=false`). Pour l'activer plus tard, voir `01-conception.md` §6.7.

## Préproduction

Le cahier des charges (§24) prévoit trois environnements : développement (poste local, voir le [README](../README.md)), **préproduction** et production. La préproduction sert à essayer une mise à jour, avec ses migrations, avant la production.

Sur le même serveur, à moindre coût :

| | Production | Préproduction |
|---|---|---|
| Dossier | `/var/www/testlinker` | `/var/www/testlinker-preprod` |
| Adresses | `exemple.com`, `api.exemple.com` | `preprod.exemple.com`, `api-preprod.exemple.com` |
| Base MySQL | `testlinker` | `testlinker_preprod` (utilisateur MySQL distinct) |
| `.env` | `APP_ENV=production` | `APP_ENV=staging`, `APP_DEBUG=false`, **`APP_KEY` différente**, `MAIL_MAILER=log` (aucun e-mail réel), `BILLING_ENABLED=false` |
| Worker | `testlinker-worker` | `testlinker-preprod-worker` (copie du fichier Supervisor, chemins adaptés) |
| Tâches planifiées | cron de production | même ligne cron, avec le chemin de la préproduction |
| PWA | branche `main` sur Cloudflare Pages | **aperçu** Cloudflare Pages d'une branche, avec `VITE_API_URL=https://api-preprod.exemple.com` |

Étapes : refaire les sections 2 à 5 et 7 avec ces valeurs, puis protéger la préproduction par **Cloudflare Access** (accès réservé à votre e-mail) pour qu'elle ne soit ni publique ni indexée.

Pour essayer une mise à jour : `cd /var/www/testlinker-preprod && APP_DIR=/var/www/testlinker-preprod BRANCH=<branche> bash deploy/scripts/deploy.sh`, vérifier, puis fusionner et déployer en production. N'y copiez jamais la base de production telle quelle : elle contient des données personnelles.
