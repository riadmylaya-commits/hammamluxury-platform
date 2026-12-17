# HammamLuxury — contrôles avant publication et avant lancement (17/12/2026)

Deux listes à cocher, puis la préparation à la croissance. « Vous » : Fatima. « Devin » : contrôle technique, sur votre autorisation écrite quand il touche le site public, l'hébergement, la staging ou le DNS.

## 1. Avant la publication de la vitrine

| N° | Contrôle | Qui | État au 17/12 |
|---|---|---|---|
| V1 | Textes et images de l'aperçu validés par vous, page par page, dans les langues publiées | Vous | à faire |
| V2 | Mentions légales complètes : capital social, taxe professionnelle, durée de conservation | Vous | à compléter |
| V3 | Textes juridiques relus par un conseil | Vous | à faire |
| V4 | Formalité CNDP déposée | Vous | à faire |
| V5 | Aucune réservation en cours dans SimplyBook avant sa désactivation | Vous | à faire |
| V6 | Message « réservations non ouvertes » visible ; aucun bouton de réservation actif | Devin | fait sur la copie de test |
| V7 | Fiche de démonstration fermée sans mot de passe ni invitation ; non indexée ; jamais en cache | Devin | fait sur la copie de test |
| V8 | Photographies privées hors du dossier du site ; refus par adresse directe ; révocation immédiate | Devin | fait sur la copie de test |
| V9 | Aucune photographie réelle d'établissement sans autorisation écrite | Vous | à tenir |
| V10 | Formulaire de contact : réception dans `contact@`, anti-spam, expéditeur `no-reply@` | Devin, puis vous | à refaire sur le site public |
| V11 | Messagerie : fin de la surveillance du 19/12 sans anomalie ; message de `contact@` hors spam | Devin, vous | en cours |
| V12 | Espagnol et arabe : publiés seulement après relecture par une personne dont c'est la langue | Vous | à faire |
| V13 | Téléphone, tablette, ordinateur : accueil, menu, langues, formulaire | Devin, puis vous sur votre iPhone | fait en émulation |
| V14 | En-têtes de sécurité, HTTPS, pages d'erreur, plan du site, indexation voulue | Devin | fait sur la copie de test |
| V15 | Sauvegarde complète du site public juste avant, et retour arrière essayé | Devin | sauvegarde du 15/12 conservée ; à refaire le jour même |
| V16 | Archive chiffrée des 1 162 messages téléchargée et rangée sur deux supports | Vous | attend la phrase secrète |
| V17 | Accord écrit de mise en ligne | Vous | à donner |

## 2. Avant le lancement commercial

| N° | Contrôle | Qui | État au 17/12 |
|---|---|---|---|
| L1 | Autorisation écrite de chaque établissement, avec droits sur les photographies | Vous | à obtenir |
| L2 | Soins, durées, capacités, tarifs, horaires vérifiés par chaque établissement | Vous | à recueillir |
| L3 | Disponibilités contrôlées à la main ; confirmation manuelle par l'établissement | Vous, établissements | prévu |
| L4 | Conditions commerciales après le premier mois communiquées par écrit | Vous | à fixer |
| L5 | Déploiement sur la staging, puis parcours complet : demande, acceptation, refus, expiration, annulation | Devin, sur accord | à faire |
| L6 | E-mails réels reçus en boîte de réception chez Gmail, Outlook, Yahoo, iCloud | Vous | à faire |
| L7 | Voie d'envoi décidée ; si service dédié : sous-domaine `envoi.`, retours de rejets essayés | Vous, puis Devin | décision après L6 |
| L8 | Page « E-mails non distribués » : rejet, remise incertaine et renvoi manuel essayés en réel | Devin | fait en test automatique seulement |
| L9 | Alertes de plafond à 80, 90 et 100 % reçues dans `admin@` | Devin | fait en test automatique seulement |
| L10 | « Retrouver ma réservation » essayé avec un envoi réel | Devin, vous | à faire |
| L11 | Parcours complet sur votre iPhone et un téléphone Android | Vous | à faire |
| L12 | Espace partenaire essayé par un propriétaire peu à l'aise avec l'informatique | Vous | à faire |
| L13 | Double authentification de l'administrateur active ; mots de passe de démonstration retirés | Devin | à contrôler en production |
| L14 | Sauvegarde externe du serveur et restauration isolée réussie | Devin, après le sous-compte | à faire |
| L15 | Surveillance du serveur, rotation des journaux, heure du Maroc | Devin, sur accord | à faire |
| L16 | Aucune donnée fictive en production ; les six fiches en brouillon jusqu'à l'accord de chacune | Devin | à contrôler |
| L16 bis | Pour chaque fiche : date et référence de l'accord écrit, date de vérification des droits des photographies, saisies dans l'administration ; sans elles la publication est refusée et la fiche reste un brouillon privé non indexé | Vous (accords), Devin (saisie) | à faire |
| L17 | Commissions, paiements et facturation désactivés tant que vous ne les autorisez pas séparément | Devin | désactivés |
| L18 | Factures PDF : modèle validé par vous et par votre comptable | Vous | à faire |
| L19 | Marque : dépôt OMPIC effectué ou risque accepté par écrit | Vous | à décider |
| L20 | Accord écrit distinct pour chaque étape : déploiement, essais réels, publication de chaque fiche | Vous | à donner |
| L21 | Essai de charge sur la staging (`docs/charge/LISEZ-MOI.md`) : aucune erreur, aucune surréservation, temps de réponse relevés | Devin, sur accord écrit | fait sur copie locale seulement |

## 3. Préparation à 6, 20, 50, 100 établissements et plus

Un premier essai de charge a été fait le 17/12 sur une copie locale isolée, jusqu'à 300 établissements fictifs : aucune erreur, aucune surréservation (`docs/charge/LISEZ-MOI.md`). Il ne mesure pas le serveur réel : l'essai sur la staging reste à faire avant le lancement commercial, sur accord écrit. Les colonnes ci-dessous indiquent ce qui se règle sans refaire les fonctions.

| Sujet | Déjà en place | 6 | 20 | 50 | 100 et plus |
|---|---|---|---|---|---|
| E-mails | Plafonds et alertes réglables ; réserve pour les e-mails de réservation | Offre gratuite | Offre gratuite, ou premier palier si forte fréquentation | Premier palier payant | Palier supérieur ; adresse d'envoi dédiée à étudier |
| « Retrouver ma réservation » | Limites réglables par variable | 30 par heure | 30 à 60 | 100 | 200 ; à ajuster d'après les compteurs |
| Photographies | Une adresse protégée par photo, cache d'une heure pour les photos publiées | Disque du serveur | Disque du serveur | Stockage externe à prévoir | Stockage externe et diffusion par Cloudflare |
| Administration | Listes paginées, recherche, filtres, compteurs d'alerte | Une administratrice | Une administratrice | Un second compte administrateur | Rôles d'assistance à créer (développement) |
| Espace partenaire | Un compte par établissement, données cloisonnées par établissement | — | — | — | Groupes de plusieurs établissements : à étudier |
| Sauvegardes | Procédure écrite, restauration à essayer (L14) | Quotidienne | Quotidienne | Quotidienne, essai de restauration mensuel | Idem, avec base répliquée à étudier |
| Serveur | Un serveur, file d'attente des envois, tâches planifiées | Actuel | Actuel | Mesurer, puis augmenter la taille si besoin | Séparer base et application si les mesures le demandent |
| Facturation | Numérotation, relevés, avoirs, reçus | Désactivée | Sur votre accord | Idem | Idem ; export comptable à étudier |
| Langues | Français, anglais ; espagnol et arabe préparés | — | — | — | — |

Coûts d'envoi estimés par palier : `docs/envoi-dedie.md`, § 2 bis. Toute dépense reste soumise à votre accord.

## 4. Limites connues à lever avant d'activer l'arabe

- Relevé provisoire et spécimen de facture en PDF : en arabe, ils sont composés de droite à gauche par mPDF (police XB Riyaz incorporée), montants et dates de gauche à droite ; à imprimer et à ouvrir sur un téléphone avant d'activer l'arabe. Les factures, avoirs et reçus officiels restent émis en français, avec une traduction anglaise.
- Dans une phrase arabe, un montant s'affiche « MAD 280 » (le nombre se lit en premier, de droite à gauche). À faire confirmer par la personne qui relira l'arabe.
- Les noms d'établissement, de soins et les descriptions saisis par les partenaires restent dans leur langue de saisie.
