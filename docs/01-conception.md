# TestLinker — Dossier de conception (à valider avant de coder)

> **Nom provisoire :** « TestLinker » (nom du dépôt). Il sera remplacé par le nom définitif.
> **Référence :** cahier des charges v1.0 du 16/12/2026.
> **Statut :** décisions validées le 16/12/2026 (section 9). Prêt pour le lot 1.

---

## 1. Ce que j'ai compris du produit

TestLinker est une **plateforme communautaire internationale** qui met en relation des **développeurs** qui ont besoin de testeurs et des **membres** prêts à tester leurs applications (Android, iOS, Web ou plusieurs plateformes).

Le parcours central :

1. Un développeur crée une **fiche application**, puis une **campagne de test**. Une même application peut avoir plusieurs campagnes au fil du temps.
2. Tout le monde peut consulter les campagnes publiées, même sans compte.
3. Un membre connecté **candidate**. Il donne une **adresse e-mail de test**, qui peut être différente de celle de son compte, et accepte explicitement qu'elle soit partagée avec ce développeur.
4. Le développeur **choisit lui-même** ses testeurs, dans la limite des places de la campagne. Les candidats en trop sont placés en **liste d'attente**, dans l'ordre d'arrivée. Aucune sélection ni promotion n'est automatique.
5. Le développeur **ajoute lui-même** le testeur dans Google Play Console, TestFlight ou son propre système, puis **le déclare** sur la plateforme.
6. Il **envoie le lien de test**. Ce lien reste privé et visible uniquement dans l'espace du testeur concerné.
7. Le testeur **déclare** avoir commencé, envoie des **rapports**, puis déclare avoir terminé. Le développeur valide la participation ou la conteste.
8. Une **récompense** est possible. Elle est payée **en dehors** de la plateforme, qui enregistre seulement les déclarations des deux parties.
9. Le modèle économique est **freemium** : la version gratuite permet 2 campagnes actives, le Premium en permet davantage. Il y a aussi un espace **administration et modération**.

Ce que la plateforme **ne fait pas** dans la V1 : elle ne se connecte à aucune console Google ou Apple, ne vérifie officiellement aucune participation, ne fait transiter aucun argent entre développeur et testeur et ne garantit pas l'accès à la production sur Google Play.

---

## 2. Exigences fonctionnelles (synthèse)

| Domaine | Exigences clés | Lot |
|---|---|---|
| Comptes | Inscription avec pseudo unique, pays et CGU ; vérification de l'e-mail ; connexion et déconnexion ; mot de passe oublié ; suppression du compte ; limitation des tentatives | 1 |
| Profils | Profil public (pseudo, avatar, bio, pays, statistiques) sans e-mail ; profil privé ; appareils | 1 |
| Applications | Fiche : nom, icône, description, catégorie, URL, plateformes | 2 |
| Campagnes | Statuts : brouillon, publiée, complète, etc. ; places ; récompense ; pays et appareils ciblés ; instructions | 2 |
| Catalogue | Pagination serveur (12 par page), recherche, filtres, tri, filtres gardés dans l'URL | 2 |
| Recrutement | Candidature avec e-mail de test protégé et consentement ; sélection et refus manuels ; places limitées ; liste d'attente chronologique ; concurrence gérée | 3 |
| Lien de test | Confirmation d'ajout dans la console ; envoi du lien et des instructions ; historique ; consultation enregistrée | 4 |
| Participation | Début déclaré, rapports, fin, validation ou contestation, compteur indicatif de 14 jours pour Android | 4 |
| Récompenses | Annoncée → due → paiement déclaré → réception confirmée ou contestée ; litiges | 5 |
| Communauté | Messagerie, signalement, blocage, réputation transparente, notifications | 5 |
| Freemium | Offres, quotas, abonnements, Premium activé seulement après confirmation du prestataire de paiement | 6 |
| Administration | Tableau de bord, membres, campagnes, signalements, journal d'audit, rôles de modérateur | 7 |
| Transversal | Français et anglais, PWA installable, sécurité (IDOR, XSS, CSRF), tests, documentation | Tous |

**Sept indicateurs que l'on ne fusionne jamais :** candidatures reçues, candidats sélectionnés, ajoutés à la console (déclaratif), liens transmis, tests commencés (déclaratif), tests terminés, et liste d'attente. Chacun est calculé à partir de statuts et de dates distincts.

---

## 3. Architecture proposée

### 3.1 Vue d'ensemble : un monolithe modulaire

```
                ┌───────────────────────────────┐
 Navigateur ──► │  PWA React + TypeScript (Vite)│  app.<domaine>
  (mobile/PC)   │  Service Worker, manifeste    │
                └──────────────┬────────────────┘
                               │ HTTPS, JSON, cookie de session (Sanctum)
                ┌──────────────▼────────────────┐
                │  API Laravel 13  /api/v1      │  api.<domaine>
                │  Modules métier + Policies    │
                └──┬───────┬────────┬───────┬───┘
                   │       │        │       │
               MySQL   File d'att.  E-mails  Stockage S3
               (InnoDB) (worker)   (SMTP)   (icônes, pièces jointes)
```

### 3.2 Organisation du dépôt (un seul dépôt)

```
testlinker/
├── backend/            API Laravel
├── frontend/           PWA React
├── docs/               conception, API (OpenAPI), guides, déploiement
├── .github/workflows/  tests automatiques à chaque envoi (CI)
└── README.md
```

### 3.3 Backend Laravel, organisé par modules métier

```
backend/app/
├── Modules/
│   ├── Identity/       comptes, profils, appareils, authentification
│   ├── Catalog/        applications, catégories, campagnes, recherche
│   ├── Recruitment/    candidatures, sélection, liste d'attente
│   ├── Testing/        invitations (liens), participations, rapports
│   ├── Rewards/        récompenses, déclarations, litiges
│   ├── Messaging/      conversations, messages, blocages
│   ├── Notifications/
│   ├── Billing/        offres, abonnements, paiements (prestataire abstrait)
│   └── Moderation/     signalements, sanctions, journal admin
└── Support/            historique des statuts, validation d'URL, i18n
```

Chaque module contient ses modèles, ses **Actions** (une classe par opération métier, par exemple `SelectCandidate` ou `SendTestLink`), ses **Policies** (qui a le droit de faire quoi), ses contrôleurs, ses validations (FormRequest), ses ressources JSON et ses tests.

Les règles métier sont écrites dans les Actions, jamais dans les contrôleurs ni dans le frontend.

**Changements de statut :** chaque entité a une énumération PHP (`enum`) qui définit les transitions autorisées. Un service unique, `StatusTransitioner`, vérifie la transition, l'applique et écrit une ligne dans `status_histories` (auteur, date, motif). Personne ne modifie un statut directement.

### 3.4 Frontend

React 19, TypeScript, Vite, Tailwind CSS 4, React Router, TanStack Query, React Hook Form + Zod, **react-i18next** (tous les textes dans `fr.json` et `en.json`) et **vite-plugin-pwa** (manifeste et Service Worker Workbox).

Le frontend est organisé par fonctionnalité : `features/catalog`, `features/recruitment`, et ainsi de suite.

Le frontend n'est **jamais** la référence pour les droits d'accès : il masque des boutons, mais c'est le serveur qui décide.

### 3.5 Choix techniques à valider (versions vérifiées le 16/12/2026)

| Élément | Proposition | Pourquoi |
|---|---|---|
| Laravel | 13.x (exige **PHP ≥ 8.3**) | Dernière version stable |
| Authentification | **Sanctum en mode SPA** (cookie de session HttpOnly + protection CSRF) | Pas de jeton stocké dans le navigateur, donc moins de risque XSS. Le frontend et l'API doivent partager le même domaine principal (`app.x.com` / `api.x.com`) |
| Chiffrement | E-mail de test, URL de test et identifiants de démo chiffrés en base (`encrypted` de Laravel) | Le cahier des charges demande de protéger ces données |
| Files d'attente | Driver `database` en développement, Redis en production (option) | Simple au départ |
| Tests | Pest (backend), Vitest (frontend), Playwright (parcours complets) | Conforme au cahier des charges |
| Documentation API | OpenAPI générée depuis le code (Scramble) | Reste à jour automatiquement |
| Développement local | Votre WAMP (MySQL) + `php artisan serve` + `npm run dev` | Vous l'avez déjà |

---

## 4. Schéma de base de données

Toutes les tables utilisent InnoDB, des clés étrangères, des dates en UTC et le type `DECIMAL(12,2)` pour les montants, avec la devise stockée à part (code ISO, par exemple `XOF`).

### 4.1 Identité

| Table | Colonnes principales |
|---|---|
| `users` | id, email (unique), password, email_verified_at, locale, country_code, is_admin, status (`active`/`suspended`/`banned`), deleted_at, timestamps |
| `profiles` | user_id (unique), username (unique), avatar_path, bio, show_country, timestamps |
| `devices` | id, user_id, kind (`android`/`ios`/`desktop`/`tablet`), model, os_name, os_version, browser, timestamps |
| `roles`, `permissions`, `role_user` | rôles d'administration et de modération (le rôle développeur ou testeur n'est **pas** un rôle : il se déduit des données) |

### 4.2 Catalogue

| Table | Colonnes principales |
|---|---|
| `categories` | id, slug, name_fr, name_en, sort |
| `applications` | id, owner_id → users, category_id, name, icon_path, description, public_url, timestamps |
| `application_platforms` | application_id, platform (`android`/`ios`/`web`) |
| `campaigns` | id, application_id, title, short_description, instructions, version_to_test, capacity, duration_days, apply_deadline, inactivity_reminder_days (défaut 7), target_countries (JSON), target_devices (JSON), **waitlist_enabled**, status, published_at, closed_at, + **compteurs dénormalisés** (selected_count, console_added_count, link_sent_count, started_count, completed_count, waitlisted_count, applications_count), timestamps. Index : (status, published_at), FULLTEXT (title, short_description) |
| `campaign_platforms` | campaign_id, platform, options propres à la plateforme (JSON : build TestFlight, date d'expiration, navigateurs ciblés…), demo_credentials (**chiffré**, Web) |
| `rewards` | campaign_id (unique), amount DECIMAL, currency CHAR(3), per_tester (bool), conditions, payment_method, payment_delay_days |

### 4.3 Recrutement et tests

| Table | Colonnes principales |
|---|---|
| `campaign_candidates` | id, campaign_id, user_id, **testing_email (chiffré)**, device_id (nullable), consent_at, status, **queue_position**, applied_at, selected_at, console_added_at, rejected_at, withdrawn_at, timestamps. **UNIQUE (campaign_id, user_id)**. Index (campaign_id, status, queue_position) |
| `test_invitations` | id, campaign_candidate_id, **test_url (chiffré)**, instructions, sent_by, sent_at, viewed_at, superseded_at (l'ancien lien est conservé quand on le renvoie), timestamps |
| `test_participations` | id, campaign_candidate_id (unique), status, started_at, completed_at, validated_at, timestamps |
| `test_reports` | id, participation_id, type (`bug`/`suggestion`/`experience`…), features_tested, description, steps, expected, actual, suggestions, handled_at, developer_reply, timestamps |
| `attachments` | id, attachable (polymorphe), path, mime, size, uploaded_by |
| `reward_records` | id, participation_id, amount, currency, status, paid_declared_at, received_at, timestamps |
| `disputes` | id, disputable (polymorphe : participation ou récompense), opened_by, reason, status, resolution, escalated_at, timestamps |

### 4.4 Communauté, abonnements, administration

| Table | Colonnes principales |
|---|---|
| `conversations`, `conversation_user`, `messages` | conversation liée à une campagne (facultatif), last_read_at par participant, body, timestamps |
| `blocks` | blocker_id, blocked_id |
| `notifications` | table standard de Laravel (type, data JSON, read_at) |
| `plans` | code, name, max_active_campaigns, features (JSON), prices |
| `subscriptions` | user_id, plan_id, status, period, starts_at, ends_at, renews, cancelled_at, provider_ref |
| `payments` | subscription_id, amount, currency, status, provider, provider_ref, raw_event (JSON), timestamps |
| `reports` (signalements) | reporter_id, reportable (polymorphe), reason, details, status (`open`/`resolved`/`dismissed`), resolution, handled_by, handled_at |
| `sanctions` | user_id, type (`suspension`/`ban`), reason, starts_at, ends_at (facultatif), issued_by, lifted_at, lifted_by, lift_reason |
| `admin_logs` | actor_id, action, target (polymorphe), payload (JSON, jamais de donnée privée), ip, created_at. Lignes immuables |
| `status_histories` | entity_type, entity_id, from_status, to_status, actor_id, reason, created_at |

---

## 5. Rôles et permissions

Version à jour et complète : [`roles-et-permissions.md`](roles-et-permissions.md).

| Action | Visiteur | Membre | Propriétaire de la campagne | Candidat concerné | Modérateur | Admin |
|---|:-:|:-:|:-:|:-:|:-:|:-:|
| Voir le catalogue et les profils publics | ✅ | ✅ | ✅ | ✅ | ✅ | ✅ |
| Candidater | ❌ (redirection vers la connexion) | ✅ (sauf à sa propre campagne) | ❌ | — | — | — |
| Voir l'e-mail de test d'un candidat | ❌ | ❌ | ✅ (avec consentement) | ✅ (le sien) | sur un litige uniquement, et l'accès est journalisé | idem |
| Sélectionner, refuser, confirmer l'ajout, envoyer le lien | ❌ | ❌ | ✅ | ❌ | ❌ | ❌ |
| Voir le lien de test | ❌ | ❌ | ✅ | ✅ (le sien) | ❌ | ❌ |
| Déclarer le début, envoyer un rapport, déclarer la fin | ❌ | ❌ | ❌ | ✅ | — | — |
| Valider ou contester une participation | ❌ | ❌ | ✅ | ❌ | — | — |
| Suspendre une campagne ou un membre | ❌ | ❌ | ❌ | ❌ | ✅ (selon permission) | ✅ |

**Protection contre l'IDOR :** chaque route qui touche une ressource passe par une Policy Laravel. Si un utilisateur demande une ressource qui ne lui appartient pas, il reçoit une erreur **404** (et non 403), pour ne pas révéler que la ressource existe. Des tests automatiques vérifient chaque cas de la section 23.3 du cahier des charges.

---

## 6. Fonctionnement détaillé du recrutement

### 6.1 Statuts de candidature

```
                ┌──────────► rejected
                │
   (candidature)│
 ──► pending ───┼──────────► selected ──► console_added ──► link_sent
       │        │               │              │               │
       ▼        │               └──────┬───────┴───────┬───────┘
   waitlisted ──┘                      ▼               ▼
       │                          withdrawn      rejected (annulation de sélection, motif obligatoire)
       └──► withdrawn / rejected
```

- **« Sélectionné actif »** regroupe les statuts `selected`, `console_added` et `link_sent`. C'est ce nombre qui ne doit jamais dépasser la capacité.
- Une place se libère quand un sélectionné actif **retire sa candidature** ou que le développeur **annule la sélection**. Le développeur reçoit alors une notification « place libérée ». **Aucune promotion automatique.**
- Une candidature `rejected` ne peut pas revenir en arrière, sauf par une action explicite du développeur, avec un motif : elle revient alors en `waitlisted` (Q3).

### 6.2 Candidater (sans risque de doublon ni de conflit)

```
BEGIN TRANSACTION
  SELECT … FROM campaigns WHERE id = ? FOR UPDATE      -- verrouille la campagne
  vérifier : campagne ouverte, date limite, pas sa propre campagne
  position = MAX(queue_position) + 1 pour cette campagne
  statut   = pending si (sélectionnés actifs < capacité), sinon waitlisted
  INSERT campaign_candidates (… e-mail chiffré, consent_at = maintenant)
  mettre à jour les compteurs ; écrire l'historique
COMMIT  → notification au développeur (envoyée en file d'attente)
```

Une double candidature est bloquée par la contrainte `UNIQUE(campaign_id, user_id)`, qui renvoie une erreur claire.

### 6.3 Sélectionner (sans jamais dépasser la capacité)

Même verrou sur la campagne, puis on recompte les sélectionnés actifs **dans la transaction**. Si le nombre atteint la capacité, on refuse avec l'erreur `capacity_reached`. Sinon on passe la candidature à `selected` et on met à jour les compteurs et l'historique.

Si la capacité vient d'être atteinte, la campagne passe à `recruitment_full`. La liste d'attente reste ouverte si `waitlist_enabled` est activé.

Le test n° 11 du cahier des charges (« deux sélections simultanées ») est vérifié par un test automatique qui lance des requêtes en parallèle.

### 6.4 Ajout dans la console, puis envoi du lien

1. Le développeur voit l'e-mail de test du candidat (accès journalisé), avec un **guide adapté à la plateforme** : Google Play, TestFlight ou Web.
2. Il clique sur « J'ai ajouté ce testeur dans la console ». Le statut passe à `console_added`, et l'interface affiche **« déclaré par le développeur »**.
3. Il saisit l'URL et les instructions. L'URL est vérifiée : **https uniquement**, sans `javascript:` ni `data:`, avec une longueur maximale. Le statut passe à `link_sent` et une `test_participation` est créée avec le statut `not_started`.
4. Le testeur reçoit une notification, ainsi qu'un e-mail qui **ne contient pas le lien** mais renvoie vers son espace sécurisé.
5. Quand le testeur ouvre la page du lien, `viewed_at` est enregistré. Cela prouve seulement qu'il a vu la page sur la plateforme, pas qu'il a installé l'application.
6. Si le lien est renvoyé, l'ancien est marqué `superseded_at` et un nouveau est créé : l'historique est conservé.

L'URL n'apparaît jamais dans les journaux applicatifs, les pages publiques ou les notifications envoyées à d'autres personnes.

### 6.5 Participation

`not_started → started → in_progress → feedback_submitted → completed`, avec à tout moment possibilité de passer à `abandoned` ou `disputed`.

Depuis le lot 5, une participation `disputed` sort du litige en `validated` (raison au testeur, ou contestation retirée) ou en `rejected` (non validée, raison au développeur).

Pour les campagnes Android, un **compteur indicatif de 14 jours** part de la date de début déclarée. Il porte la mention : « indicatif et déclaratif — Google peut exiger davantage ».

### 6.6 Récompenses, litiges et communauté (lot 5)

- **Récompense** (`reward_records`) : annoncée à l'envoi du lien si la campagne en propose une, due à la validation, puis **paiement déclaré** par le développeur et **réception confirmée ou contestée** par le testeur. La plateforme ne fait transiter aucun argent et ne marque jamais une récompense comme payée d'elle-même. Un abandon ou une participation non validée annule la récompense annoncée.
- **Litiges** (`disputes`) : ouverts par une contestation (participation par le développeur, réception par le testeur). L'autre partie répond ; l'auteur peut retirer son litige ; un modérateur (`disputes.handle`), qui ne peut pas être partie, tranche avec un motif envoyé aux deux. Sur un litige uniquement, le modérateur peut afficher l'e-mail de test, et l'accès est journalisé.
- **Messagerie** (Q9) : une conversation par candidature, entre le développeur et ce candidat. Messages en texte brut (2000 caractères au plus), lus par interrogation régulière (pas de temps réel en V1).
- **Blocage** : empêche tout message dans les deux sens ; le membre bloqué n'est pas prévenu. Il n'empêche pas (encore) de candidater.
- **Signalements** (`reports`) : un membre, une campagne ou un message reçu. Enregistrés pour les modérateurs, qui les traitent depuis le lot 7 (§6.8).
- **Réputation** (Q16), formule publique affichée avec son détail sur le profil :

  `note = 50 + min(30, 6 × tests validés) + min(10, 2 × tests avec au moins un rapport) + min(10, mois d'ancienneté) − 10 × abandons décidés par le testeur − 15 × litiges perdus sur une participation`, bornée entre 0 et 100.

  Une annulation de sélection par le développeur ne compte pas comme abandon ; envoyer un rapport ne fait jamais baisser la note. **Formule proposée, à valider** (voir Q16).

### 6.7 Offres, abonnements et paiement (lot 6)

> **Désactivé pour le moment (décision d'Issiaka du 17/12/2026 : « pas de paiement pour le moment, tout doit être gratuit »).** Le code reste en place, mais les routes d'offres et de paiement répondent 404, la PWA n'affiche ni « Offres » ni « Mon abonnement », et chacun a gratuitement le quota de l'offre la plus haute (10 campagnes actives). Pour réactiver : `BILLING_ENABLED=true` dans `backend/.env` et `VITE_BILLING_ENABLED=true` dans `frontend/.env`.

- **Offres** (`plans`) : « Gratuit » (2 campagnes actives) et « Premium » (10 campagnes actives, **3 000 XOF par mois ou 30 000 XOF par an : prix et quota provisoires, à valider**). Elles sont en base et modifiables sans toucher au code (écran d'administration depuis le lot 7).
- **Prestataire** (Q10) : **CinetPay**, qui accepte en Côte d'Ivoire le mobile money (Orange, MTN, Moov, Wave) et la carte bancaire, en XOF. Il est branché derrière l'interface `PaymentGateway` : en changer revient à écrire une autre classe. En local et dans les tests, un prestataire **simulé** (`fake`) le remplace ; il est refusé en production.
- **Abonnement prépayé**, sans renouvellement automatique (le mobile money ne permet pas de prélever) : on paie 1 mois ou 1 an. Repayer pendant une période en cours la prolonge à partir de sa date de fin. Un rappel est envoyé 7 jours avant la fin.
- **Activation** : seulement quand le prestataire confirme le paiement. La notification (webhook) est signée et vérifiée, puis le statut est **redemandé à l'API du prestataire** ; le montant et la devise doivent correspondre. Le retour du navigateur ne compte jamais. Le traitement est idempotent : une notification répétée n'active pas deux fois la même période.
- **Fin de période** : l'offre gratuite s'applique de nouveau. Les campagnes déjà actives continuent ; seules les nouvelles soumissions respectent la limite.
- **Tâche planifiée** `billing:maintain` (toutes les heures) : revérifie les paiements en attente, abandonne ceux restés sans réponse 48 h, envoie les rappels et clôt les périodes terminées.
- **Mise en ligne** : ouvrir un compte marchand CinetPay, puis renseigner `BILLING_GATEWAY=cinetpay`, `CINETPAY_API_KEY`, `CINETPAY_SITE_ID` et `CINETPAY_SECRET_KEY` dans le `.env` du serveur (jamais sur GitHub), et ajouter la tâche cron `* * * * * php artisan schedule:run`. L'adresse de notification est `https://api.<domaine>/api/v1/billing/webhooks/cinetpay` (CinetPay refuse les adresses `localhost`).

### 6.8 Administration (lot 7)

Espace `/admin` de la PWA et routes `/api/v1/admin/*`. Chaque route vérifie, côté serveur, un rôle d'administration puis une permission, **avant** de chercher la ressource. Toutes les décisions sont inscrites au journal d'audit `admin_logs` (immuable), en plus de l'historique des statuts.

| Permission | Modérateur | Admin | Ce qu'elle permet |
|---|:-:|:-:|---|
| `campaigns.moderate` | ✅ | ✅ | File de modération des campagnes (lot 2) |
| `disputes.handle` | ✅ | ✅ | Trancher les litiges (lot 5) |
| `reports.handle` | ✅ | ✅ | Traiter les signalements |
| `users.view` | ✅ | ✅ | Rechercher et consulter les membres (sans leur e-mail) |
| `users.suspend` | ❌ | ✅ | Suspendre, bannir, rétablir ; voir l'e-mail d'un membre |
| `roles.manage` | ❌ | ✅ | Donner ou retirer le rôle de modérateur |
| `plans.manage` | ❌ | ✅ | Modifier les offres ; voir les abonnés et les revenus |
| `audit.view` | ❌ | ✅ | Lire le journal d'audit |

- **Tableau de bord** : files à traiter (campagnes à modérer, signalements et litiges ouverts), membres, campagnes ; abonnés et paiements confirmés sur 30 jours pour l'administrateur.
- **Sanctions** : suspension, avec une date de fin facultative, ou bannissement définitif ; motif obligatoire, envoyé au membre par e-mail. Le membre est déconnecté de tous ses appareils. Une nouvelle sanction remplace celle en cours. Un bannissement suspend aussi les campagnes visibles du membre ; au rétablissement, elles restent suspendues jusqu'à la décision d'un modérateur. Personne ne se sanctionne soi-même, et un administrateur ne peut pas être sanctionné. La tâche `moderation:lift-expired` (toutes les 15 minutes) lève les suspensions arrivées à échéance ; la connexion du membre le fait aussi.
- **Signalements** : le modérateur les clôt comme fondés ou sans suite, avec une décision écrite. Les autres signalements ouverts sur le même contenu sont clos en même temps ; chaque auteur reçoit une notification, sans détail sur la mesure prise. Le texte d'un message signalé ne s'affiche que dans le détail, et cet affichage est journalisé. Pour agir, le modérateur suspend la campagne (file de modération) ou un administrateur sanctionne le membre.
- **Équipe** : seul le rôle de modérateur se donne depuis l'écran (compte actif, e-mail vérifié). Le rôle d'administrateur se donne depuis le serveur : `php artisan admin:grant adresse@exemple.com` (`--revoke` pour le retirer, jamais le dernier administrateur).
- **Offres** : nom, quota de campagnes actives, prix (entiers, multiples de 5) et disponibilité. L'offre gratuite reste gratuite et disponible. Les nouveaux prix valent pour les prochains paiements.

---

## 7. Risques et contraintes externes

| Risque | Mesure prévue |
|---|---|
| Fuite des e-mails de test ou des liens privés | Chiffrement en base, Policies, 404 pour les ressources d'autrui, aucun lien dans les e-mails ni dans les journaux, accès journalisés |
| Deux sélections en même temps dépassent la capacité | Transaction + `SELECT … FOR UPDATE` + test de concurrence |
| Liens malveillants envoyés par un faux développeur | https uniquement ; avertissement « lien externe » avant d'ouvrir ; signalement ; liste de domaines interdits (évolution possible) |
| Faux comptes, candidatures automatisées, spam | Limitation du nombre de requêtes, e-mail vérifié obligatoire pour candidater, quotas, CAPTCHA à envisager, signalements |
| Campagnes visant à acheter des avis | Case à cocher obligatoire sur les règles de conformité à la création, modération, interdiction de lier la récompense à une bonne note |
| Règles Google Play ou Apple qui changent | Textes d'aide modifiables par l'administrateur, mention « à revérifier », aucune promesse d'accès à la production |
| Notifications push sur iOS | Disponibles seulement si la PWA est installée (iOS 16.4 ou plus) et autorisée : jamais présentées comme garanties |
| Paiement des abonnements en Côte d'Ivoire | Stripe n'y est probablement pas disponible : il faut un prestataire adapté (voir Q10) et une interface `PaymentGateway` abstraite |
| Données personnelles (UE / Côte d'Ivoire) | Consentement au partage de l'e-mail, suppression du compte, durée de conservation à définir (Q11). Un avis juridique est conseillé |
| Dépôt GitHub **public** | Aucun secret dans le code (`.env` exclu, `.env.example` fourni) ; vous pouvez aussi passer le dépôt en privé |

---

## 8. Plan de réalisation

Chaque lot se termine par des tests automatiques qui passent, une démo que vous pouvez lancer et votre validation.

| Lot | Contenu | Critères d'acceptation principaux |
|---|---|---|
| **1. Fondations** | Structure du dépôt, Laravel + React, CI GitHub, i18n FR/EN, authentification complète (inscription, vérification de l'e-mail, mot de passe oublié, suppression du compte), profils, appareils, rôles admin, PWA de base, historique des statuts | Tests 23.1 OK ; PWA installable ; aucun texte d'interface en dur |
| **2. Applications et campagnes** | Fiches applications, CRUD des campagnes, statuts, catalogue paginé, recherche, filtres, limite de 2 campagnes actives en gratuit | Tests 23.2 OK |
| **3. Recrutement** | Candidature + consentement, e-mail chiffré, sélection et refus, capacité, liste d'attente, désélection et retrait, notifications | Les **13 scénarios 23.3** OK, dont la concurrence |
| **4. Liens et participations** | Confirmation d'ajout dans la console, envoi et renvoi du lien, espace testeur, début, rapports, fin, validation, compteur de 14 jours | Tests 23.4 et 23.5 OK ; 7 indicateurs distincts affichés |
| **5. Récompenses et communauté** | Récompenses déclaratives, litiges, messagerie, blocage, réputation | Le statut « payé » n'est jamais automatique ; tests de litige |
| **6. Freemium** | Offres, quotas, abonnements, prestataire de paiement, webhooks | Premium activé seulement après confirmation du prestataire |
| **7. Administration** | Tableau de bord, membres, modération, signalements, audit | Toutes les routes `/admin` protégées et testées |
| **8. Stabilisation** | Tests de sécurité, tests de charge, documentation complète, déploiement | Tests 23.6 OK ; les 14 livrables de la section 26 fournis |

---

## 9. Décisions validées le 16/12/2026

| N° | Sujet | Décision |
|---|---|---|
| Q1 | Capacité atteinte | Toutes les candidatures non traitées (`pending`) passent en `waitlisted`, en gardant leur ordre d'arrivée. Les nouvelles s'ajoutent à la fin. Si une place se libère, les candidatures `waitlisted` restent en attente : le développeur choisit manuellement |
| Q2 | Annulation d'une sélection | La candidature passe en `rejected`, avec un **motif obligatoire**. Le candidat est notifié et la place est libérée (le développeur est notifié aussi) |
| Q3 | Revenir sur un refus | Possible pour le développeur uniquement, avec un motif. La candidature revient en `waitlisted` à sa position d'origine |
| Q4 | Retrait par le testeur | À tout moment. Après `link_sent`, la participation passe en `abandoned`. La place est libérée et le développeur est notifié |
| Q5 | Testeur inactif | **Délai de rappel configurable par campagne** (champ `inactivity_reminder_days`, 7 jours par défaut). Le développeur reçoit un rappel, puis décide manuellement |
| Q6 | Date limite de candidature | Facultative |
| Q7 | Modération préalable | **Toujours active** : une campagne passe obligatoirement par `pending_moderation` avant `published`. Il faut donc un modérateur dès le lot 2 (un écran minimal de validation est avancé du lot 7 au lot 2) |
| Q8 | Quota gratuit (2 campagnes actives) | Comptent : `pending_moderation`, `published`, `recruitment_full`, `in_progress` |
| Q9 | Messagerie V1 | Uniquement entre un développeur et les candidats de ses campagnes |
| Q10 | Prestataire de paiement | Interface `PaymentGateway` générique. Lot 6 : **CinetPay** proposé (mobile money et carte, XOF), voir §6.7 (à confirmer à l'ouverture du compte marchand) |
| Q11 | Conservation des données | 24 mois après la fin de la campagne, puis anonymisation (tâche planifiée). **Codé au lot 8** : commande `privacy:anonymize`, chaque nuit, voir `docs/exploitation.md` |
| Q12 | Fichiers | Images ≤ 2 Mo (png, jpg, webp) ; pièces jointes ≤ 10 Mo, 5 au maximum par rapport |
| Q13 | PHP local | WAMP avec PHP ≥ 8.3 : compatible avec Laravel 13 |
| Q14 | Hébergement | **Serveur Hetzner + Cloudflare.** Voir 9.1 ci-dessous |
| Q15 | Nom et apparence | « TestLinker » provisoire, design sobre, facile à changer |
| Q16 | Réputation | **Note calculée automatiquement** selon une formule publique (tests terminés, abandons, rapports envoyés, litiges confirmés contre le testeur, ancienneté), jamais à partir d'un avis personnel. Signaler un bug ou donner un avis négatif ne fait jamais baisser la note. La formule proposée au lot 5 est décrite au §6.6 (à valider). Conformément au §14, la note est affichée publiquement une fois les règles de contestation en place (litiges, lot 5) |
| Q17 | Dépôt GitHub | Public, pour permettre à Claude d'envoyer le code. Aucun secret dans le dépôt |

### 9.1 Hébergement : serveur Hetzner + Cloudflare

Vous avez un serveur chez **Hetzner**. Cloudflare ne peut pas exécuter PHP ni Laravel : on l'utilise donc devant le serveur, pour le DNS, le HTTPS et la protection.

| Élément | Où |
|---|---|
| API Laravel (Nginx + PHP-FPM ≥ 8.3), worker de file d'attente, tâches planifiées | **Serveur Hetzner** → `api.<domaine>` |
| Base MySQL | Sur le serveur Hetzner, sauvegardée chaque jour à l'extérieur |
| PWA React (fichiers statiques) | **Cloudflare Pages** → `app.<domaine>` (ou Nginx sur le même serveur Hetzner) |
| Fichiers (icônes, pièces jointes) | Stockage compatible S3 : **Hetzner Object Storage** ou **Cloudflare R2** (au choix, lot 2) |
| DNS, HTTPS, pare-feu, cache | **Cloudflare** (proxy activé sur `app` et `api`) |

Points à prévoir au déploiement (lot 8, guide détaillé : [`deploiement.md`](deploiement.md)) :
- **IP réelle des visiteurs :** Laravel doit faire confiance aux adresses de Cloudflare (`TRUSTED_PROXIES`), sinon la limitation des tentatives de connexion ne fonctionne pas correctement.
- **Pare-feu Hetzner :** n'ouvrir les ports 80 et 443 qu'aux adresses de Cloudflare, et le SSH qu'à vos adresses.
- **Cookies de session :** `SESSION_DOMAIN=.<domaine>`, `SESSION_SECURE_COOKIE=true`, `SANCTUM_STATEFUL_DOMAINS=app.<domaine>`.
- **Mode SSL Cloudflare :** « Full (strict) », avec un certificat d'origine Cloudflare installé sur le serveur.
