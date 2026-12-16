# Fiche de démonstration « Votre établissement sur HammamLuxury » — accès (17/12/2026, copie de test uniquement)

## 1. Ce qui est en place sur la copie de test

| Élément | Détail |
|---|---|
| Titre | « Votre établissement sur HammamLuxury » · « Your establishment on HammamLuxury » · « Su establecimiento en HammamLuxury » · « مؤسستكم على HammamLuxury » |
| Présentation | Une phrase sur le formulaire d'accès et un court paragraphe en tête de fiche, dans les quatre langues ; aucune promesse de résultat |
| Mot de passe | Un seul champ ; case « Afficher le mot de passe » ; adresse `contact@` pour demander de l'aide |
| Limitation | Cinq erreurs depuis une même connexion, puis attente de quinze minutes, y compris pour un envoi qui ne passe pas par le formulaire ou pour des essais simultanés (douze envois en parallèle : quatre erreurs, huit attentes) ; pendant l'attente, même le bon mot de passe est refusé |
| Durée de l'accès | Dix jours sur l'appareil (réglage d'origine de WordPress) |
| Changement de mot de passe | Les accès déjà enregistrés cessent de fonctionner : l'appareil conserve une empreinte de l'ancien mot de passe, qui ne correspond plus |
| Référencement | Page hors menu, hors plan du site, hors recherche interne, non indexable |

## 2. Essais (mot de passe jetable, retiré ensuite ; aucun mot de passe réel utilisé)

| Essai | Résultat |
|---|---|
| Sans mot de passe | Formulaire affiché, contenu absent de la page |
| Bon mot de passe | Fiche affichée |
| Quatre erreurs | Message « Mot de passe incorrect » |
| Cinquième erreur, puis bon mot de passe | Message d'attente, aucun accès enregistré, fiche non affichée |
| Six envois directs, sans passer par le formulaire | Comptés et bloqués de la même façon |
| Changement de mot de passe, appareil déjà autorisé | Formulaire affiché de nouveau ; ancien mot de passe refusé ; nouveau accepté |
| Protection retirée (variable vide) | Fiche de nouveau libre, comme avant |
| Affichage | Téléphone iPhone 13, Pixel 7 et ordinateur émulés : aucun débordement ; arabe de droite à gauche |

Limite : la limitation compte par adresse de connexion. Plusieurs personnes derrière une même connexion partagent le compteur ; une personne changeant de connexion repart de zéro. Avec un mot de passe long, cela reste suffisant.

## 3. Accès individuel et révocable par établissement (étude, rien de développé)

| Solution | Fonctionnement | Révocation | Simplicité pour le propriétaire | Travail |
|---|---|---|---|---|
| A. Mot de passe commun (actuel) | Un mot de passe pour tous les invités | Tous à la fois, en le changeant | Très simple | fait |
| B. Lien personnel | Chaque établissement reçoit une adresse contenant un code unique ; un clic, rien à saisir | Un établissement à la fois, depuis une liste ; date d'expiration possible | La plus simple | petit développement dans l'extension de la vitrine : liste des invitations (nom, code, date, dernière visite), sans compte WordPress |
| C. Code personnel à saisir | Même formulaire, un code par établissement | Individuelle | Simple | proche de B |
| D. Compte WordPress par établissement | Identifiant et mot de passe | Individuelle | Lourde ; ouvre l'accès à la page de connexion de WordPress | déconseillé |

Recommandation : garder A pour les premières présentations aux six établissements, puis passer à B si la fiche est envoyée plus largement. B permet aussi de savoir quel établissement a consulté la fiche ; cette information est une donnée personnelle de plus à mentionner. Un lien transféré donne accès à qui le reçoit : comme un mot de passe, il se révoque.

## 4. Mot de passe réel

Il se saisit dans le champ sécurisé de la conversation. Il n'est écrit ni dans le dépôt, ni dans un fichier, ni dans un journal ; il doit être différent de la phrase secrète de l'archive des messages (contrôle fait sans afficher les valeurs). Son activation se fait d'abord sur la copie de test, puis sur le site public uniquement avec la mise en ligne, sur accord écrit.
