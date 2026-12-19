# Limitations connues

Livrable n° 13 du cahier des charges (§26). État au 18/12/2026, après le lot 9.

## Par nature (première version)

- **Aucune vérification dans les consoles externes.** L'ajout d'un testeur dans Google Play Console ou App Store Connect, et le début d'un test, sont **déclarés** par les membres. La plateforme ne se connecte à aucune console (§1.1, §9.1).
- **Le compteur de 14 jours** (Android) est indicatif : il part de la date de début déclarée par le testeur. Google peut demander d'autres tests ; la plateforme ne garantit pas l'accès à la production (§17.1).
- **Les récompenses sont payées hors de la plateforme.** Elle enregistre les déclarations et les preuves jointes, sans pouvoir vérifier un paiement (§7.4, §12).
- **Lien consulté ≠ test rejoint.** La date de consultation prouve seulement que le testeur a ouvert la page du lien (§9.3).

## Choix provisoires, à confirmer (§27)

- **Pièces jointes (validé le 19/12/2026) :** 5 Mo par fichier, 3 fichiers par rapport, preuve ou litige ; images (PNG, JPEG, WebP, réencodées en WebP), PDF et texte. Les PDF ne sont pas analysés par un antivirus : ils sont toujours servis en téléchargement, jamais affichés dans la page.
- **Images de profil et icônes :** 2 Mo.
- **Libération d'une place :** jamais automatique. Le développeur reçoit un rappel après N jours sans début de test (réglable par campagne, 7 par défaut) et décide lui-même.
- **Modération préalable :** toujours active, y compris après modification d'une campagne publiée.
- **Conservation des données :** anonymisation 24 mois après la fin d'une campagne.
- **Pages légales :** texte provisoire tant que l'administration n'a pas saisi le texte validé (**Administration → Paramètres**).
- **Paiement des abonnements :** désactivé, tout est gratuit (10 campagnes actives par membre).

## Fonctions absentes

- Pas de **notifications push** : notifications dans le site et e-mails seulement (politique à définir, §27).
- Pas de **tri par pertinence** dans le catalogue (tri par date seulement).
- Pas de **note publique globale** autre que la réputation calculée (§14).
- Pas de **connexion avec Google** ou un autre compte (§5.1, « ultérieurement »).
- Pas de **cache** des annonces publiques ni de **tests navigateur (Playwright)** : prévus après la mise en ligne, une fois les temps de réponse mesurés.
- Pas de **CAPTCHA** à l'inscription : limitation du nombre de requêtes et e-mail vérifié obligatoire pour agir.

## Techniques

- **Membres actifs** (tableau de bord) : membre venu sur le site depuis 30 jours ; la date de dernière activité est mise à jour au plus une fois par heure.
- **Fermer une session à distance** oblige aussi les autres appareils qui avaient coché « Se souvenir de moi » à se reconnecter à l'expiration de leur session.
- **Hors connexion :** la PWA s'ouvre (pages et ressources en cache) et affiche un bandeau « hors connexion », mais les données (catalogue, candidatures, messages) demandent Internet : les réponses de l'API ne sont jamais mises en cache (§18.3).
