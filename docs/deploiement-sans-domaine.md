# Mise en ligne sans nom de domaine (adresse gratuite Cloudflare)

Variante de [`deploiement.md`](deploiement.md) pour publier TestLinker **avant d'acheter un nom de domaine**. Le site est servi à une adresse gratuite de Cloudflare Pages, par exemple `https://testlinker.pages.dev`. Le jour où vous achetez un domaine, vous passez au guide principal sans rien perdre (voir la dernière section).

## Ce qui est gratuit, et ce qui ne l'est pas

| Élément | Où | Coût |
|---|---|---|
| PWA (les pages du site) | Cloudflare Pages, `https://<projet>.pages.dev` | Gratuit |
| Relais vers l'API (`/api`, `/sanctum`, `/storage`) | Cloudflare Pages Functions, même adresse | Gratuit jusqu'à 100 000 appels par jour |
| API Laravel, worker, tâches planifiées, MySQL | Serveur Linux (Hetzner, décision Q14) | **Payant** (quelques euros par mois) |
| Adresse HTTPS du serveur | `sslip.io` + certificat Let's Encrypt | Gratuit |

Cloudflare ne sait pas exécuter PHP ni MySQL : l'API a toujours besoin d'un serveur. Seuls le nom de domaine et l'hébergement des pages deviennent gratuits.

## Comment ça marche

```
Navigateur ──► https://testlinker.pages.dev            (Cloudflare Pages)
                 ├─ pages de la PWA                     fichiers statiques
                 └─ /api/*, /sanctum/*, /storage/*      relais (frontend/functions)
                                    │  + en-tête secret X-Origin-Secret
                                    ▼
               https://203-0-113-10.sslip.io            (votre serveur, Nginx + Laravel)
```

- Le navigateur ne voit **qu'une seule adresse** : les cookies de connexion restent ceux du site lui-même. Avec deux adresses gratuites différentes (`pages.dev` et autre chose), Safari et Chrome bloqueraient ces cookies et la connexion échouerait.
- `sslip.io` est un service DNS gratuit : `203-0-113-10.sslip.io` désigne l'adresse IP `203.0.113.10`. Il permet d'obtenir un vrai certificat HTTPS pour le serveur sans posséder de domaine.
- Nginx refuse (403) toute requête qui n'apporte pas le secret partagé avec le relais : personne ne peut appeler l'API en direct.
- Le relais transmet l'IP réelle du visiteur (`X-Client-IP`) : la limitation des tentatives de connexion reste par visiteur.

Dans tout ce guide, remplacez `203-0-113-10` par l'IP de votre serveur **avec des tirets**, et `testlinker.pages.dev` par l'adresse que Cloudflare vous attribue à l'étape 5.

## 1. Choisir le secret partagé

Sur votre ordinateur ou le serveur :

```bash
openssl rand -hex 32
```

Gardez la valeur dans un gestionnaire de mots de passe : elle va dans Nginx (étape 3) et dans Cloudflare Pages (étape 5).

## 2. Serveur, base de données, API

Suivez les étapes **1, 2 et 3** de [`deploiement.md`](deploiement.md), puis, dans `backend/.env`, remplacez ces lignes :

```dotenv
APP_URL=https://testlinker.pages.dev
FRONTEND_URL=https://testlinker.pages.dev

SESSION_DOMAIN=null
SANCTUM_STATEFUL_DOMAINS=testlinker.pages.dev
CORS_ALLOWED_ORIGINS=https://testlinker.pages.dev

# L'IP du visiteur est déjà posée par Nginx (X-Client-IP) : aucun proxy à croire en plus.
TRUSTED_PROXIES=127.0.0.1
```

`APP_URL` pointe vers l'adresse publique : les liens des icônes et avatars (`/storage/...`) passent par le relais.

Puis `php artisan optimize` pour prendre en compte les changements.

## 3. Certificat HTTPS et Nginx

```bash
sudo apt install -y certbot
sudo mkdir -p /var/www/letsencrypt
sudo ufw allow 80/tcp && sudo ufw allow 443/tcp
# Nginx est arrêté le temps d'obtenir (puis de renouveler) le certificat.
sudo certbot certonly --standalone -d 203-0-113-10.sslip.io \
  --pre-hook "systemctl stop nginx" --post-hook "systemctl start nginx" \
  --agree-tos -m votre@adresse.com -n
```

Le renouvellement est automatique (minuteur `certbot.timer`), avec une coupure de quelques secondes.

Installez ensuite la configuration fournie :

```bash
sudo cp /var/www/testlinker/deploy/nginx/testlinker-api-sans-domaine.conf /etc/nginx/sites-available/testlinker-api.conf
sudo sed -i 's/203-0-113-10/VOTRE-IP-AVEC-TIRETS/g; s/SECRET_A_REMPLACER/VOTRE_SECRET/' /etc/nginx/sites-available/testlinker-api.conf
sudo ln -s /etc/nginx/sites-available/testlinker-api.conf /etc/nginx/sites-enabled/
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

Vérification : `curl -sI https://VOTRE-IP-AVEC-TIRETS.sslip.io/up` doit répondre **403** (pas de secret), et avec `-H "X-Origin-Secret: VOTRE_SECRET"` **200**.

> Si Let's Encrypt refuse `sslip.io` (limite de certificats atteinte par d'autres utilisateurs du service), essayez `nip.io` (`203-0-113-10.nip.io`), qui fonctionne de la même façon.

## 4. Worker, tâches planifiées, pare-feu, sauvegardes

- Étape **5** de [`deploiement.md`](deploiement.md) (worker et cron), puis **supprimez** la dernière ligne de `/etc/cron.d/testlinker` (`cloudflare-ips.sh`) : elle ne sert qu'avec un domaine chez Cloudflare.
- **Ne lancez pas** `cloudflare-ips.sh` (étape 6). Pare-feu à la place :

  ```bash
  sudo ufw default deny incoming && sudo ufw default allow outgoing
  sudo ufw allow from VOTRE.IP.PUBLIQUE to any port 22 proto tcp
  sudo ufw allow 80/tcp && sudo ufw allow 443/tcp
  sudo ufw enable
  ```

  Les ports 80 et 443 restent ouverts à tous : c'est le secret de Nginx qui protège l'API.
- Étape **9** (sauvegardes) inchangée.

## 5. Publier la PWA sur Cloudflare Pages

1. Créez un compte gratuit sur [dash.cloudflare.com](https://dash.cloudflare.com) (aucun domaine à ajouter).
2. **Workers & Pages → Créer → Pages → Connecter à Git** : dépôt `Greenpach/testlinker`, branche `main`. Nommez le projet `testlinker` : l'adresse sera `testlinker.pages.dev` (si le nom est pris, Cloudflare ajoute un suffixe ; reportez alors l'adresse exacte dans le `.env` de l'étape 2).
3. Réglages de construction :
   - Répertoire racine : `frontend`
   - Commande : `npm ci && npm run build`
   - Répertoire de sortie : `dist`
4. **Variables et secrets** (production) :

   | Nom | Type | Valeur |
   |---|---|---|
   | `NODE_VERSION` | Texte | `22` |
   | `VITE_BILLING_ENABLED` | Texte | `false` |
   | `API_ORIGIN` | Texte | `https://VOTRE-IP-AVEC-TIRETS.sslip.io` |
   | `ORIGIN_SECRET` | **Secret** | la valeur de l'étape 1 |

   Ne définissez **pas** `VITE_API_URL` : la PWA appelle l'API à sa propre adresse.
5. Lancez le déploiement. Le dossier `frontend/functions` est publié avec la PWA, et `frontend/public/_routes.json` limite le relais aux chemins `/api`, `/sanctum` et `/storage` (le reste ne consomme pas le quota gratuit).

Vérification : `https://testlinker.pages.dev/api/v1/campaigns` doit renvoyer du JSON. Une erreur 503 « API non configurée » signifie qu'une des deux variables manque (redéployez après l'avoir ajoutée).

## 6. Premier administrateur

Étape **10** de [`deploiement.md`](deploiement.md), avec `https://testlinker.pages.dev` à la place de `https://app.exemple.com`.

## Limites de cette formule

- **E-mails** : sans domaine, impossible d'authentifier l'expéditeur (SPF, DKIM). Utilisez l'adresse d'expédition fournie par votre prestataire SMTP (Brevo, Mailjet...) : les e-mails de validation risquent davantage d'arriver en indésirables.
- **Quota du relais** : 100 000 appels à l'API par jour sur l'offre gratuite de Cloudflare. Au-delà, l'offre Workers payante (5 $ par mois) lève la limite.
- **Image de marque** : l'adresse `pages.dev` fait moins sérieux qu'un domaine à vous.

## Passer plus tard à un vrai domaine

1. Achetez le domaine et ajoutez-le à Cloudflare.
2. Suivez les étapes 4, 6 et 7 de [`deploiement.md`](deploiement.md) (certificat d'origine, pare-feu Cloudflare, DNS), et remettez le `.env` de production d'origine (`api.` / `app.`).
3. Dans Cloudflare Pages : ajoutez le domaine personnalisé `app.votredomaine`, définissez `VITE_API_URL`, supprimez `API_ORIGIN` et `ORIGIN_SECRET` (le relais répond alors 503, sans effet puisque la PWA appelle `api.votredomaine`).

Les comptes, campagnes et fichiers restent sur le serveur : rien n'est à migrer. Les membres devront seulement se reconnecter une fois.
