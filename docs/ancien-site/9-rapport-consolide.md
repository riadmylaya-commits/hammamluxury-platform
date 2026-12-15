# HammamLuxury — rapport consolidé et démarches (15/12/2026)

Ce document remplace `7-vos-demarches.md` et complète `8-finitions-et-audit.md`. Tout a été fait sur la copie de test de l'ancien site et dans le code de la plateforme. Rien n'a été modifié sur le site public, l'hébergement ou la staging ; rien n'a été déployé, envoyé, payé ni déposé.

## 1. Travaux de cette étape

| Sujet | Ce qui a été fait | Limite |
|---|---|---|
| PR #82 | Fusionnée après contrôles réussis et remarque résolue. Aucun déploiement. | — |
| Photographies | Lanternes et bougie retirées (sans lien avec un hammam). Ajout d'une vasque en laiton dans une niche en tadelakt et d'un bassin de patio situé à Marrakech par son auteur. Quatorze images, aucune personne visible, licence Pexels vérifiée sur chaque page. | Aucune photographie libre de droits d'un gommage ou d'un massage marocain sans personne identifiable n'a été trouvée : ces cartes restent illustrées par un décor. Seules vos photographies ou celles des établissements lèveront cette limite. |
| Accueil sur téléphone | Soins sur deux colonnes, étapes en lignes compactes, boutons pleine largeur. Hauteur de page : 6 770 px avant, 5 680 px après (iPhone 13). | — |
| Changement de langue | Bouton « globe + langue » dans l'en-tête sur téléphone, liste des quatre langues en toutes lettres, zones de 44 px. | — |
| Harmonisation | Plateforme alignée sur la vitrine : couleur du texte, filets, dégradé vert de la bannière, logo agrandi (52 px, 46 et 40 px sur petits écrans). Polices, slogan, logo et boutons l'étaient déjà. | La plateforme garde un en-tête vert, la vitrine un en-tête ivoire. |
| Espagnol et arabe sur la plateforme | Textes du site, pages, téléphone et pagination traduits ; lecture de droite à gauche ; menu de langues. Inactifs par défaut (`HL_LOCALES=fr,en`). | Restent en français : messages d'erreur de réservation, validation, e-mails, assistance. Espaces Admin et partenaire : français et anglais seulement. Relecture par des personnes dont c'est la langue avant activation. |
| Sécurité (vitrine) | Politique de sécurité du contenu (CSP) ; adresse réelle du visiteur lue derrière Cloudflare, uniquement si la connexion vient d'une plage Cloudflare ; blocage de `readme.html` prêt dans le fichier `.htaccess`. | La CSP autorise les scripts en ligne, imposés par WordPress et WPForms. HSTS, cache et suppression des extensions désactivées : à faire sur l'hébergement, sur accord. |
| Référencement | Données structurées : langue réelle de chaque page, raison sociale, logo, adresse, e-mail. Plateforme : titre principal sur la page de recherche. | Search Console non vérifiée (démarche D1). |
| Fiche de démonstration | Page « Exemple de fiche » dans les quatre langues : établissement fictif « Maison Exemple », avertissement en tête, photographies, soins sans tarif (« Votre tarif »), horaires, bouton Réserver inactif, déroulé d'une demande. Hors menu, hors plan du site, non indexée. | Accessible à qui connaît l'adresse : elle n'est pas protégée par mot de passe. |
| Propriétaires | Nouvelle section « Ce que cela change au quotidien » (quatre arguments), deux questions ajoutées (neuf au total), accroche précisée. Aucun chiffre, aucune promesse de fréquentation ou de revenu. | Conditions commerciales toujours communiquées par écrit, hors site. |

Adresses de la fiche de démonstration sur l'aperçu : `/exemple-de-fiche/`, `/en/sample-listing/`, `/es/ficha-de-ejemplo/`, `/ar/sample-listing/`.

## 2. Preuves

| Contrôle | Résultat |
|---|---|
| Vitrine : 36 pages × iPhone 13 (moteur Safari), Pixel 7 (Chrome), ordinateur | 108 chargements : 0 débordement horizontal, 0 image cassée ou sans texte alternatif, 0 erreur, 0 requête externe, un titre principal par page, arabe de droite à gauche |
| Changement de langue sur téléphone | quatre langues atteintes depuis l'en-tête, sur la même page, iPhone et Android |
| Formulaire sous CSP | envoi confirmé en français et en arabe, iPhone et Android ; quatre messages interceptés dans un fichier, aucun envoyé |
| Adresse du visiteur | sept cas : en-tête ignoré hors plage Cloudflare ou si invalide, pris en compte en IPv4 et IPv6 dans les plages |
| Fiche de démonstration | absente du plan du site (32 adresses), balise et en-tête « noindex » vérifiés aperçu désactivé ; l'accueil reste indexable |
| Plateforme : 12 pages × 3 appareils, quatre langues actives en local | 36 chargements : 0 débordement, 0 erreur ; tests automatiques réussis |

Les appareils sont émulés (taille d'écran, moteur de rendu) ; ce ne sont pas des téléphones réels. Une image cassée apparaît sur la fiche d'essai locale de la plateforme : image de remplissage distante des données de démonstration, bloquée par la politique de sécurité ; sans rapport avec les fiches réelles.

## 3. Reste à développer

- Plateforme : traduction espagnole et arabe des erreurs de réservation, de la validation, des e-mails et de l'assistance.
- Vitrine, à la mise en ligne et sur accord : en-têtes HSTS et cache, blocage de `readme.html`, suppression des extensions désactivées.
- Photographies des soins eux-mêmes : dépendent de vos images ou de celles des établissements.

## 4. Vos démarches

Les coûts indiqués sont ceux que je connais ; « non connu » signifie que je n'ai pas de source.

### 4.1 Obligatoires avant la publication du site vitrine

| N° | Quoi | Pourquoi | Comment | Où | Document | Coût |
|---|---|---|---|---|---|---|
| A1 | Parcourir l'aperçu, y compris la fiche de démonstration, sur ordinateur et téléphone | Vous seule validez textes et images | Ouvrir l'aperçu, noter les corrections | bouton d'aperçu de la session | — | aucun |
| A2 | Créer les deux boîtes `contact@` et `admin@`, puis tester envoi et réception | **Achat terminé** : Namecheap Private Email, formule Launch, deux boîtes de 5 Go, payé par Fatima, valable jusqu'au 15 décembre 2027. Les boîtes doivent exister avant le changement des MX | Créer les boîtes et leurs mots de passe ; valider les modifications DNS de `docs/messagerie-dns.md` ; après application, écrire depuis une autre adresse et répondre | Namecheap → Private Email ; votre messagerie | `docs/messagerie-dns.md` | 23,76 $ par an, déjà payé ; renouvellement à prévoir avant le 15 décembre 2027 |
| A3 | Vérifier qu'aucune réservation n'est en cours dans SimplyBook | L'extension sera désactivée | Se connecter, consulter les réservations à venir | [SimplyBook.me](https://simplybook.me) | vos identifiants | aucun |
| A4 | Donner le capital social et le numéro de taxe professionnelle | Champs encore vides des mentions légales | Me les écrire | cette session | statuts ou modèle J ; avis de taxe professionnelle | aucun |
| A5 | Fixer la durée de conservation des messages | Mention obligatoire de la politique de confidentialité | Confirmer ou modifier « douze mois » | cette session | — | aucun |
| A6 | Formalité CNDP du formulaire de contact | Loi n° 09-08 ; le site recueille nom et e-mail, sur un hébergement situé aux États-Unis | Déclarer le traitement ; demander si le transfert exige une formalité | [CNDP](https://www.cndp.ma) | RC, ICE, description du traitement (politique de confidentialité) | non connu ; à vérifier sur le site de la CNDP |
| A7 | Faire relire l'espagnol et l'arabe | Rédigés par moi seulement | Relecture sur l'aperçu par une personne dont c'est la langue | aperçu | — | selon la personne choisie |
| A8 | Faire relire les textes juridiques | Je ne suis pas juriste ; question du nom du gérant ouverte | Transmettre les deux pages à un conseil | aperçu | mentions légales, politique de confidentialité | honoraires du conseil, non connus |
| A9 | Accord écrit de mise en ligne | Aucune modification du site public sans lui | L'écrire dans cette session | cette session | — | aucun |

### 4.2 Obligatoires avant le lancement commercial

| N° | Quoi | Pourquoi | Comment | Où | Document | Coût |
|---|---|---|---|---|---|---|
| B1 | Autorisation écrite de chacun des six établissements | Aucune fiche publiée sans elle | Présenter la page propriétaires et la fiche de démonstration, faire signer | auprès de chaque établissement | modèle d'accord | aucun |
| B2 | Soins, durées, capacités, tarifs, horaires et photographies avec droits | Contenu des fiches | Les recueillir par écrit | auprès de chaque établissement | — | aucun |
| B3 | Test de réception de `admin@hammamluxury.com` | Alertes techniques et compte administrateur | Fait avec A2, sur la boîte Namecheap | votre messagerie | — | aucun |
| B4 | Sous-compte de sauvegarde | Sauvegarde externe et test de restauration | Le créer, me transmettre l'identifiant seul | console Hetzner | — | non connu ; à vérifier à l'écran avant validation |
| B5 | Parcours de réservation sur votre iPhone | Mes essais sont émulés | Suivre la liste de tests | staging | liste de tests | aucun |
| B6 | Conditions commerciales après le premier mois | À communiquer par écrit aux établissements | Les fixer par écrit | — | — | aucun |
| B7 | Accords écrits : déploiement, essais réels, publication de chaque fiche | Chaque étape est verrouillée | Un accord par étape | cette session | — | aucun |
| B8 | Accord distinct pour commissions et facturation | Désactivées tant que vous ne l'écrivez pas | L'écrire séparément | cette session | — | aucun |
| B9 | Relecture de l'espagnol et de l'arabe de la plateforme | Condition de leur activation | Comme A7, après fin des traductions | aperçu local | — | selon la personne choisie |

### 4.3 Protection de la marque

| N° | Quoi | Pourquoi | Comment | Où | Document | Coût |
|---|---|---|---|---|---|---|
| C1 | Relever les informations du compte Devin ; régler « Allow training » | Preuve de l'origine du logo | Relever titulaire, formule, factures | [Paramètres Devin](https://app.devin.ai/settings/general) | `marque/7-verification-compte-Devin.md` | aucun |
| C2 | Envoyer le message à Cognition | Confirmation écrite des droits sur le logo | Copier le message, conserver la réponse | `support@cognition.ai` | `marque/10-message-a-Cognition.md` | aucun |
| C3 | Recherches d'antériorité du nom | Éviter un refus ou une opposition | Suivre la procédure | [Recherche OMPIC](http://search.ompic.ma/web/pages/rechercheMarque.do) | `marque/3-procedure-recherches-OMPIC-OMPI.md` | recherche en ligne gratuite |
| C4 | Recherche par image du logo, puis marques internationales | Même raison, pour le logo | Déposer l'image du logo dans l'outil | [OMPI](https://branddb.wipo.int/en/similarlogo) · [Madrid Monitor](https://www3.wipo.int/madrid/monitor/fr/) | images du dossier de recherche visuelle | gratuit |
| C5 | Question à l'OMPIC sur la classe 44 | Décide du nombre de classes, donc du montant | Envoyer la demande écrite | `crc@ompic.ma` | `marque/4-demande-ecrite-OMPIC.md` | aucun |
| C6 | Vérifier dénomination, siège, représentant ; critères TPE/PME | Exactitude du dépôt ; tarif applicable | Comparer au modèle J | — | modèle J récent | coût du modèle J s'il faut en demander un, non connu |
| C7 | Signer l'attestation de création et de cession du logo | Titularité du logo | Compléter, dater, signer | — | attestation PDF | aucun |
| C8 | Créer le compte OMPIC | Nécessaire au dépôt en ligne | Inscription | [DirectInfo](https://www.directinfo.ma) | adresse professionnelle, CIN, RC, ICE, IF | aucun pour l'inscription |
| C9 | Saisir, contrôler, valider et payer les deux demandes | Dépôt officiel, par vous seule | Suivre le guide pas à pas | [Portail de dépôt](https://edemarche.directompic.ma/ms/) | les deux dossiers, fichier du logo | 3 500 ou 5 218 MAD TTC ; 3 000 ou 4 474 MAD sans la classe 44 ([tarifs OMPIC](https://www.ompic.ma/fr/marques/tarifs)) |
| C10 | Récépissés et suivi jusqu'aux certificats | Preuve et délais d'opposition | Télécharger, tenir le tableau de suivi | portail de dépôt | tableau de suivi | aucun |

### 4.4 Facultatives, plus tard

| N° | Quoi | Pourquoi | Comment | Où | Document | Coût |
|---|---|---|---|---|---|---|
| D1 | Vérifier le site dans Search Console | Suivre l'indexation, soumettre le plan du site | Ajouter la propriété, me transmettre le code de vérification | [Search Console](https://search.google.com/search-console) | compte Google | gratuit |
| D2 | Fournir vos propres photographies de soins | Remplacer les décors par de vrais gommages, massages, rituels | Me les envoyer avec l'accord écrit des personnes visibles | cette session | autorisations d'image | selon le photographe |
| D3 | Durcir DMARC (`quarantine`, puis `reject`) | Empêcher l'usurpation du domaine | M'autoriser après deux à quatre semaines de rapports sans anomalie | Cloudflare | `docs/messagerie-dns.md` | aucun |
| D4 | Aperçu permanent sur un sous-domaine protégé | Consulter l'aperçu sans que ma machine soit éveillée | M'y autoriser par écrit | hébergement | — | non connu ; à vérifier dans l'offre d'hébergement |
| D5 | Protéger la fiche de démonstration par mot de passe | La réserver aux prospects | Me le demander | — | — | aucun |
