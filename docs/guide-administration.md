# Guide de l'administration et de la modération

Le menu **Administration** apparaît pour les modérateurs et les administrateurs. Chaque décision demande un motif écrit et est inscrite au journal.

## Qui peut faire quoi

| Action | Modérateur | Administrateur |
|---|:-:|:-:|
| Publier une campagne, demander des modifications, la suspendre ou la rétablir | ✅ | ✅ |
| Trancher un litige | ✅ (s'il n'en est pas partie) | ✅ |
| Traiter les signalements | ✅ | ✅ |
| Consulter les membres (sans leur e-mail) | ✅ | ✅ |
| Suspendre, bannir, rétablir un membre ; voir son e-mail | ❌ | ✅ |
| Nommer ou retirer un modérateur | ❌ | ✅ |
| Régler les offres (quota de campagnes actives) | ❌ | ✅ |
| Gérer les catégories d'applications | ❌ | ✅ |
| Régler les paramètres (inscriptions, contact, textes légaux) | ❌ | ✅ |
| Lire le journal d'audit | ❌ | ✅ |

Le rôle d'administrateur se donne uniquement depuis le serveur : `php artisan admin:grant adresse@exemple.com` (voir [`exploitation.md`](exploitation.md)).

## Tableau de bord

Il affiche ce qui attend une action (campagnes à modérer, signalements ouverts, litiges ouverts), puis :

- **membres** : total, nouveaux (7 jours), actifs (venus sur le site depuis 30 jours), développeurs et testeurs actifs (sur une campagne en recrutement ou en test), suspendus, bannis ;
- **campagnes** : publiques, en cours de test, terminées, suspendues, et nombre d'applications ;
- **recrutement et tests** : candidatures, candidats sélectionnés, tests commencés (déclarés), tests validés.

Les abonnements et revenus n'apparaissent que si le paiement est activé.

## Modérer les campagnes

**Administration → Campagnes et litiges.** Toute campagne passe par la modération avant d'être publique, y compris après une modification.

Vérifiez : application réelle et adresse cohérente, description claire, pas de contenu interdit, récompense honnête, instructions sans demande de données personnelles. Ensuite :

- **Publier** : la campagne entre dans le catalogue ;
- **Demander des modifications** : elle revient en brouillon, avec votre motif ;
- **Suspendre** une campagne publiée (abus, signalement fondé) ; **Rétablir** si le problème est réglé.

## Trancher un litige

Un litige s'ouvre quand un développeur conteste une participation ou qu'un testeur conteste la réception d'une récompense. Lisez la contestation, la réponse de l'autre partie, les rapports et les pièces jointes (justificatifs, preuves de paiement), puis tranchez en faveur de l'un ou de l'autre, avec une décision écrite envoyée aux deux. L'e-mail de test n'est affiché qu'à la demande, et cet affichage est journalisé.

## Traiter les signalements

**Administration → Signalements.** Clôturez chaque signalement comme **fondé** ou **sans suite**, avec une décision écrite. Les autres signalements ouverts sur le même contenu sont clos en même temps, et chaque auteur est notifié (sans détail sur la mesure prise). Pour agir : suspendre la campagne, ou demander à un administrateur de sanctionner le membre.

## Sanctionner un membre (administrateur)

Depuis la fiche du membre :

- **Suspendre**, avec une date de fin facultative : levée automatique à la date prévue ;
- **Bannir** : définitif ; ses campagnes visibles sont suspendues ;
- **Rétablir** : ses campagnes suspendues attendent la décision d'un modérateur.

Le membre est prévenu par e-mail avec le motif, et déconnecté de tous ses appareils. Un administrateur ne peut pas être sanctionné, et personne ne peut se sanctionner soi-même.

## Journal d'audit (administrateur)

**Administration → Journal** liste chaque décision : qui, quoi, sur quoi, quand et depuis quelle adresse IP. Il ne peut pas être modifié.

## Offres

Le paiement est désactivé pour le moment : tout est gratuit. La rubrique **Offres** sert uniquement à régler le nombre de campagnes actives autorisées pour tous (celui de l'offre la plus haute, 10 par défaut).

## Catégories (administrateur)

**Administration → Catégories** : ajoutez, renommez (français et anglais) ou réordonnez les catégories proposées aux développeurs. L'identifiant (minuscules, chiffres et tirets) apparaît dans l'adresse des filtres du catalogue. Une catégorie utilisée par au moins une application ne peut pas être supprimée.

## Paramètres (administrateur)

**Administration → Paramètres** :

- **Inscriptions ouvertes** : décochez pour fermer temporairement les inscriptions (en cas d'abus, par exemple) ; les membres existants se connectent normalement.
- **Adresse de contact** : affichée sur les pages légales, pour les demandes sur les données personnelles.
- **Textes légaux** : conditions d'utilisation et politique de confidentialité, en français et en anglais. Tant qu'un champ est vide, le site affiche un **texte provisoire** signalé comme tel. Collez ici le texte validé par un juriste.

Chaque changement est inscrit au journal.
