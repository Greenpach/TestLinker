# Intégrations externes et prérequis

Livrable n° 14 du cahier des charges (§26).

| Service | Rôle | Obligatoire | Prérequis et réglages (`backend/.env`) |
|---|---|:-:|---|
| **Serveur Linux** (Hetzner, Ubuntu 24.04) | API Laravel, worker, tâches planifiées, MySQL | ✅ | Nginx, PHP 8.3 (FPM, extensions mbstring, intl, gd avec WebP, pdo_mysql, sodium, fileinfo), MySQL 8, Supervisor. Voir [`deploiement.md`](deploiement.md) |
| **Cloudflare** | DNS, HTTPS, protection, publication de la PWA (Pages) | ✅ | Domaine géré par Cloudflare ; certificat d'origine ; `TRUSTED_PROXIES` = adresses Cloudflare |
| **Service d'e-mails (SMTP)** | Vérification d'adresse, mot de passe oublié, notifications | ✅ | `MAIL_MAILER=smtp`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS` (adresse du domaine, avec SPF et DKIM) |
| **Stockage des fichiers** | Avatars et icônes (publics), pièces jointes (privées) | ✅ | Par défaut sur le disque du serveur : `MEDIA_DISK=public`, `ATTACHMENTS_DISK=local`. En S3 (Hetzner Object Storage, Cloudflare R2) : `composer require league/flysystem-aws-s3-v3`, variables `AWS_*`, et un compartiment **privé** pour `ATTACHMENTS_DISK` |
| **Sauvegarde externe** | Copie quotidienne de la base et des fichiers hors du serveur | ✅ | Voir [`deploiement.md`](deploiement.md) §9 et [`exploitation.md`](exploitation.md) |
| **Surveillance** | Disponibilité (`/up`) et erreurs | Recommandé | Service de vérification d'URL (UptimeRobot ou équivalent) ; journaux Laravel dans `storage/logs` |
| **CinetPay** | Paiement des abonnements Premium | ❌ (désactivé) | `BILLING_ENABLED=false`. Pour l'activer : compte marchand, `CINETPAY_API_KEY`, `CINETPAY_SITE_ID`, `CINETPAY_SECRET_KEY`, adresse de notification publique |
| **Google Play Console** | Le développeur y ajoute ses testeurs | Externe | **Aucune connexion** : la plateforme ne demande ni ne stocke d'identifiants (§1.2). Ajout manuel par le développeur |
| **App Store Connect / TestFlight** | Idem pour iOS | Externe | Idem : invitation par e-mail ou lien public, faite par le développeur |

Les règles Google Play (12 testeurs pendant 14 jours pour certains comptes personnels) et TestFlight doivent être revérifiées avant le lancement : elles évoluent (§28).
