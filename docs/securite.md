# Sécurité

Mesures en place et tests automatiques qui les vérifient à chaque envoi sur GitHub (CI). Le fichier de tests transverses du lot 8 est [`backend/tests/Feature/Security/SecurityTest.php`](../backend/tests/Feature/Security/SecurityTest.php).

## Mesures et preuves

| Risque | Mesure | Vérifié par |
|---|---|---|
| **IDOR** (agir sur la ressource d'un autre en changeant un identifiant) | Policies et requêtes limitées au propriétaire ; réponse 404 plutôt que 403 quand l'existence même est privée | `SecurityTest` : balayage automatique de **toutes** les routes à identifiant (application, campagne, candidat, candidature, appareil, conversation, litige) avec un autre membre ; tests par module |
| Accès sans compte | `auth:sanctum` sur toutes les routes privées | `SecurityTest` : balayage de toutes les routes privées en visiteur (401) |
| Administration | Rôle puis permission vérifiés avant de chercher la ressource | `AdministrationTest` : toutes les routes `/admin` refusent visiteurs et membres |
| **CSRF** | Sanctum en mode SPA : cookie `XSRF-TOKEN` exigé sur chaque écriture | `SecurityTest` : requête sans jeton refusée (419), acceptée avec |
| Vol de session | Cookie HttpOnly, chiffré, `Secure` et `SameSite=Lax` en production ; aucun jeton dans le navigateur | configuration (`.env.production.example`) |
| **XSS** | L'API ne renvoie que du JSON ; la PWA React affiche tout en texte (jamais `dangerouslySetInnerHTML`) ; `X-Content-Type-Options: nosniff` | `SecurityTest` : du HTML saisi revient tel quel, en JSON |
| Liens piégés | Liens de test et URL publiques : `https://` uniquement, sans identifiants ; `javascript:` et `data:` refusés | `SecurityTest`, `TestingFlowTest`, `CampaignManagementTest` |
| **Injection SQL** | Requêtes paramétrées (Eloquent), caractères `%` et `_` neutralisés dans la recherche | `SecurityTest` : recherches piégées sans effet |
| Force brute | 5 essais par minute par adresse + IP, 20 par IP ; inscription, mot de passe oublié, envoi de fichiers, messages limités | `SecurityTest`, `LoginTest` |
| Découverte des comptes | Même réponse pour un compte inconnu et un mauvais mot de passe | `SecurityTest`, `LoginTest` |
| Élévation de droits | Champs autorisés listés (FormRequest) : impossible d'envoyer `roles`, `status`, `email`… | `SecurityTest` |
| Données privées | E-mail de test, lien et instructions de test, identifiants de démonstration **chiffrés en base** ; mots de passe hachés (bcrypt) ; chaque affichage journalisé | `SecurityTest`, `TestingFlowTest`, `RecruitmentTest` |
| Cache | `Cache-Control: no-store, private` sur toute l'API | `SecurityTest` |
| Clickjacking, fuite d'adresse | `X-Frame-Options: DENY`, `Referrer-Policy`, `Permissions-Policy`, HSTS en production | `SecurityTest` ; `frontend/public/_headers` pour la PWA |
| Fuite d'informations techniques | `APP_DEBUG=false` en production : message d'erreur générique, sans trace | `SecurityTest` |
| Fichiers envoyés | Images seulement (png, jpg, webp), 2 Mo au plus, décodées puis réencodées en WebP (contenu caché et métadonnées GPS effacés) | `ProfileTest`, `CampaignManagementTest` |
| Concurrence | Verrous en base : jamais plus de sélectionnés que de places | `RecruitmentConcurrencyTest` (MySQL réel en CI) |
| Comptes de démonstration | Créés seulement en local, jamais en production | `SecurityTest` |
| Données anciennes | Anonymisation 24 mois après la fin d'une campagne (Q11) | `DataRetentionTest` |
| Accès réseau | Ports 80/443 ouverts aux seules adresses Cloudflare, SSH à vos adresses, MySQL en local | `deploy/scripts/cloudflare-ips.sh` |

## Avant chaque mise en ligne

- [ ] `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY` sauvegardée hors du serveur.
- [ ] `SESSION_SECURE_COOKIE=true`, `SESSION_DOMAIN=.exemple.com`.
- [ ] `TRUSTED_PROXIES` rempli par `cloudflare-ips.sh`, `API_RATE_LIMIT=120`.
- [ ] `curl -sI https://api.exemple.com/.env` répond 403 ou 404.
- [ ] Cloudflare en « Full (strict) », WAF activé.
- [ ] CI verte sur `main`.

## Signaler une faille

Écrire à l'administrateur de la plateforme (adresse à indiquer sur la page de contact), sans publier le détail avant correction.
