# Fichiers de mise en ligne

Fichiers prêts à copier sur le serveur Hetzner. Le pas à pas complet est dans [`docs/deploiement.md`](../docs/deploiement.md).

| Fichier | Où le mettre sur le serveur | Rôle |
|---|---|---|
| `nginx/testlinker-api.conf` | `/etc/nginx/sites-available/` | API Laravel derrière Cloudflare (HTTPS, certificat d'origine) |
| `nginx/testlinker-api-sans-domaine.conf` | `/etc/nginx/sites-available/` | API sans nom de domaine (sslip.io, Let's Encrypt, secret du relais) : voir [`docs/deploiement-sans-domaine.md`](../docs/deploiement-sans-domaine.md) |
| `nginx/testlinker-app.conf` | `/etc/nginx/sites-available/` | PWA, seulement si vous ne prenez pas Cloudflare Pages |
| `supervisor/testlinker-worker.conf` | `/etc/supervisor/conf.d/` | Worker de la file d'attente (e-mails, notifications) |
| `cron/testlinker` | `/etc/cron.d/` | Tâches planifiées (abonnements, suspensions, anonymisation) |
| `scripts/deploy.sh` | dans le dépôt, lancé depuis `/var/www/testlinker` | Mise à jour du code en une commande |
| `scripts/backup-mysql.sh` | `/usr/local/bin/` | Sauvegarde quotidienne de la base et des fichiers |
| `scripts/cloudflare-ips.sh` | `/usr/local/bin/` | Pare-feu limité à Cloudflare + `TRUSTED_PROXIES` |
| `../backend/.env.production.example` | `/var/www/testlinker/backend/.env` | Réglages de production (à compléter, jamais sur GitHub) |
| `../frontend/public/_headers`, `_redirects` | publiés avec la PWA | En-têtes de sécurité et routes de la PWA sur Cloudflare Pages |
| `../frontend/functions/`, `../frontend/public/_routes.json` | publiés avec la PWA | Relais `/api`, `/sanctum`, `/storage` vers le serveur (mise en ligne sans domaine) |

Remplacez partout `exemple.com` par votre domaine.
