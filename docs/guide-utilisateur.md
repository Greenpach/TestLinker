# Guide d'utilisation

TestLinker met en relation des **développeurs** qui cherchent des testeurs et des **membres** prêts à tester leurs applications. Tout est gratuit. Un même compte peut tester et proposer des campagnes.

## Installer l'application

TestLinker est une application web installable (PWA) :

- **Android (Chrome)** : menu ⋮ → **Installer l'application**.
- **iPhone (Safari)** : bouton Partager → **Sur l'écran d'accueil**.
- **Ordinateur (Chrome, Edge)** : icône d'installation dans la barre d'adresse.

La langue (français ou anglais) se change en haut de l'écran.

## Créer son compte

1. **Inscription** : pseudo unique, pays, e-mail, mot de passe, acceptation des conditions.
2. Ouvrez le lien reçu par e-mail pour confirmer l'adresse.
3. Dans **Mon compte**, complétez votre profil (photo, présentation) et ajoutez vos **appareils** : les développeurs choisissent souvent leurs testeurs selon l'appareil.

Votre adresse e-mail n'est jamais affichée sur votre profil public. Vous pouvez supprimer votre compte à tout moment depuis **Mon compte**.

Dans **Mon compte → Sécurité**, la liste des **sessions ouvertes** montre où vous êtes connecté. Fermez celles que vous ne reconnaissez pas, puis changez votre mot de passe.

Les **conditions d'utilisation** et la **politique de confidentialité** sont accessibles en bas de chaque page.

---

## Je teste des applications

### 1. Candidater

Dans le catalogue (page d'accueil), cherchez par mot-clé, plateforme, catégorie ou pays. Sur la page d'une campagne, cliquez sur **Candidater pour tester** :

- indiquez l'**adresse e-mail de test** (celle de votre compte Google Play ou Apple, par exemple) ; elle peut être différente de celle de votre compte ;
- cochez le consentement : cette adresse ne sera visible que par ce développeur, et seulement s'il vous sélectionne.

Pour une campagne uniquement Web, le développeur peut rendre l'e-mail de test **facultatif** : le test se fait alors directement dans le navigateur.

### 2. Suivre ses candidatures

**Mes candidatures** affiche le statut de chacune :

| Statut | Signification |
|---|---|
| En attente | Le développeur n'a pas encore décidé |
| Liste d'attente | Les places sont prises ; vous gardez votre ordre d'arrivée |
| Sélectionné | Le développeur vous a choisi |
| Ajouté à la console | Il vous a ajouté dans Google Play Console, TestFlight… |
| Lien envoyé | Votre lien de test vous attend |
| Refusé | Avec le motif du développeur |

Vous pouvez retirer votre candidature à tout moment, mais vous ne pourrez plus candidater à cette campagne. Après l'envoi du lien, le retrait compte comme un abandon.

### 3. Tester

Ouvrez **Mes candidatures → Ouvrir mon espace de test** :

1. Affichez votre **lien de test** privé et suivez les instructions.
2. Cliquez sur **J'ai commencé le test**.
3. Envoyez des **rapports** (bug, avis, suggestion) au fil du test. Signaler un bug ne fait jamais baisser votre note. Vous pouvez joindre jusqu'à **3 fichiers** par rapport (capture d'écran, PDF ou texte, 5 Mo au plus) ; seuls vous et le développeur y avez accès.
4. Cliquez sur **J'ai terminé le test**. Pour Android, un compteur indicatif de 14 jours vous aide à tenir la durée demandée par Google.

Le développeur peut vous **demander des précisions** : vous êtes prévenu par e-mail, et vous répondez en envoyant un nouveau rapport. Il valide ensuite votre participation, ou la conteste avec un motif.

### 4. Récompense

Si la campagne annonce une récompense, elle devient **due** à la validation. Le développeur la paie **en dehors de TestLinker**, puis le déclare. Il peut joindre une preuve de paiement. Confirmez la réception, ou contestez-la : un litige s'ouvre et un modérateur tranche. Chaque partie peut joindre des justificatifs au litige tant qu'il est ouvert.

### 5. Réputation

Votre note (0 à 100) est calculée automatiquement selon une formule publique, affichée en détail sur votre profil : tests validés, rapports envoyés, ancienneté, abandons et litiges perdus.

---

## Je cherche des testeurs

### 1. Créer l'application et la campagne

Dans **Espace développeur** :

1. **Nouvelle application** : nom, icône, description, catégorie, plateformes, adresse publique.
2. **Nouvelle campagne** : titre, description, nombre de places, durée, pays et appareils ciblés, instructions, récompense éventuelle, identifiants de démonstration (chiffrés, jamais publics).
3. Cochez l'engagement de conformité et cliquez sur **Envoyer en modération**. Un modérateur la publie ou demande des modifications ; vous êtes notifié.

Modifier une campagne publiée la renvoie en modération ; les tests en cours continuent.

Pour une campagne **uniquement Web**, vous pouvez rendre l'e-mail de test facultatif, si votre test ne demande pas d'inviter les testeurs.

### 2. Choisir ses testeurs

Ouvrez la campagne, section **Candidats** : sélectionnez ou refusez chaque candidat. Personne n'est sélectionné automatiquement. Quand toutes les places sont prises, la campagne passe en « Recrutement complet » et les candidatures en attente passent en liste d'attente. Annuler une sélection ou revenir sur un refus demande un motif.

### 3. Donner accès au test

Pour chaque testeur sélectionné :

1. **Afficher l'e-mail de test** (chaque affichage est enregistré) et ajoutez-le dans votre console (Google Play Console, TestFlight…).
2. Cliquez sur **J'ai ajouté ce testeur dans la console**.
3. **Envoyez le lien de test** (adresse `https://` uniquement) et vos instructions. Vous pouvez le renvoyer ; l'historique est gardé.

### 4. Suivre et valider

Les **sept indicateurs** de la campagne restent séparés : candidatures, sélectionnés, ajoutés à la console, liens envoyés, tests commencés, tests terminés, liste d'attente. En dessous, d'autres compteurs : candidatures refusées et retirées, liens consultés, tests en cours et abandonnés, rapports reçus et, s'il y a une récompense, récompenses dues, payées, reçues et contestées.

Lisez et répondez aux rapports, **demandez des précisions** si besoin, puis **validez** chaque participation ou **contestez-la** avec un motif. Si une récompense est due, déclarez-la payée une fois le paiement fait, et joignez si vous le souhaitez une preuve (masquez d'abord les numéros de compte).

Si un testeur n'a pas déclaré le début du test quelques jours après l'envoi du lien (7 par défaut, réglable dans la campagne), vous recevez **un rappel par e-mail**. La plateforme ne libère jamais sa place toute seule : à vous de le relancer ou d'annuler sa sélection.

### 5. Messagerie

Vous pouvez écrire à chacun de vos candidats (**Messages**). Un membre peut en **bloquer** un autre : plus aucun message dans les deux sens.

---

## Signaler un problème

Le bouton **Signaler** existe sur les campagnes, les profils et les messages reçus. Un modérateur examine chaque signalement ; vous êtes notifié de sa clôture.
