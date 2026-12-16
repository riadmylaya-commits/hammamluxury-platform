# HammamLuxury — rapport consolidé et démarches (mis à jour le 16/12/2026)

Document unique : il remplace `7-vos-demarches.md` et complète `8-finitions-et-audit.md`. Tout a été fait sur la copie de test de l'ancien site et dans le code de la plateforme. Rien n'a été modifié sur le site public, l'hébergement, la staging ni dans les DNS ; rien n'a été déployé, envoyé, payé ni déposé. Les six établissements restent en brouillon ; réservations commerciales, commissions, paiements et facturation désactivés.

## 1. État des travaux

| Sujet | État | Limite |
|---|---|---|
| PR #82 et #83 | Fusionnées après contrôles réussis et remarques résolues. Aucun déploiement. | — |
| Photographies | Quatorze images de décors marocains (tadelakt, zellige, laiton, patio de Marrakech), sans personne visible, licence commerciale vérifiée (`refonte/photos/CREDITS.md`). | Aucune image libre de droits d'un gommage ou d'un massage marocain sans personne identifiable : ces cartes restent illustrées par un décor. |
| Accueil sur téléphone, changement de langue | Soins sur deux colonnes, boutons pleine largeur, bouton de langue dans l'en-tête, quatre langues en toutes lettres. | — |
| Harmonisation vitrine / plateforme | Logo, couleurs, typographie (Inter, Marcellus), slogan, boutons et champs alignés. | En-tête vert sur la plateforme, ivoire sur la vitrine. |
| Espagnol et arabe sur la plateforme | Parcours client complet : site, pages, réservation, messages d'erreur, validation, connexion, mot de passe, e-mails au client, accusé de réception de l'assistance. Arabe de droite à gauche. Inactifs par défaut (`HL_LOCALES`). | Espaces partenaire et administration en français et anglais seulement (double authentification, facturation, assistance partenaire) ; les textes réservés à ces espaces retombent sur l'anglais. Relecture par une personne native avant activation. |
| Sécurité et référencement | CSP, adresse réelle du visiteur derrière Cloudflare, données structurées, titre principal ajouté à la page de réservation de la plateforme. | HSTS, cache, blocage de `readme.html`, suppression des extensions désactivées : sur l'hébergement, donc à la mise en ligne et sur accord. |
| Fiches fictives de la plateforme (PR #85, fusionnée, non déployée) | Photographies locales sous licence Pexels à la place des images externes. Bandeau « Fiche de démonstration — établissement fictif. Les photographies sont des illustrations et ne représentent aucun établissement partenaire » dans les quatre langues ; légende « Photographie d'illustration » dans la visionneuse. Contrôle du 16/12/2026 sur ordinateur, tablette (iPad), Android (Pixel 7) et iPhone 13 émulés : 4 fiches, 0 image cassée, 0 débordement, aucune requête d'image externe. | Fichiers de 1 067 à 2 000 px de large : sur les écrans de téléphone à très haute densité, les images verticales sont légèrement agrandies (non corrigé, sans défaut visible sur les captures). Les cartes de la liste de recherche ne portent pas la mention ; ces fiches n'existent que sur les environnements de test. Appareils émulés, pas réels. |
| Fiche de démonstration | « Maison Exemple », fictive, quatre langues, hors menu, hors plan du site, non indexée. | Sans mot de passe : visible par qui connaît l'adresse. |
| Propriétaires | Section « Ce que cela change au quotidien », neuf questions. Aucun chiffre ni promesse. | — |
| Réservations non ouvertes | Message présent sur l'accueil dans les quatre langues. | — |
| Adresses | Vitrine : `contact@` affichée et destinataire du formulaire, `no-reply@` expéditeur (auparavant `admin@`). Plateforme : `contact@` pour l'assistance, `admin@` pour les alertes. `admin@` absente de toutes les pages. | Appliqué sur la copie de test et dans le code seulement. |

Fiche de démonstration sur l'aperçu : `/exemple-de-fiche/`, `/en/sample-listing/`, `/es/ficha-de-ejemplo/`, `/ar/sample-listing/`.

## 2. Messagerie professionnelle

Détail : `docs/messagerie-dns.md`. Aucun enregistrement DNS n'est modifié.

| Point | État |
|---|---|
| Achat Namecheap Private Email (Launch, deux boîtes de 5 Go) | terminé, 23,76 $, valable jusqu'au 15 décembre 2027 |
| Sauvegarde de la zone DNS (30 enregistrements) | faite |
| Sauvegarde des anciens messages (1 162) et des réglages cPanel | faite ; les originaux restent dans cPanel ; copie chiffrée à remettre à Fatima (A2 bis). Chaîne préparée et essayée le 16/12/2026 avec une phrase jetable : chiffrement AES-256 (OpenPGP), déchiffrement, 1 162 messages restaurés et lisibles, original identique à l'empreinte, mauvaise phrase refusée. La phrase n'est écrite dans aucun fichier, argument de commande, journal ni dépôt. Notice : `docs/messagerie-sauvegarde-lisez-moi.txt` |
| Activation et boîtes | terminé le 16/12/2026 : abonnement activé par l'assistance Namecheap sans TXT ; `contact@` et `admin@` créées (5 Go, ON) |
| SPF proposé | une seule ligne, 9 résolutions sur 10, couvre l'hébergement et Namecheap ; à recompter après la bascule |
| DKIM | clé Namecheap contrôlée (RSA 2048 bits) ; clé de l'hébergement conservée |
| DMARC | `p=none`, rapports vers `admin@` ; durcissement plus tard, sur accord |
| Envois automatiques | inchangés : hébergement, `no-reply@` |
| Redirection de `contact@` vers Gmail | active ; cessera à la bascule |
| Alias `no-reply@` vers `admin@` | créé par Fatima le 16/12/2026 ; réception à vérifier après la bascule |
| cPanel « Remote Mail Exchanger » | nécessaire ; autorisé, à faire à la bascule |
| Retour arrière | préparé |
| Propagation et authentification | après la bascule |

## 3. Contrôles

| Contrôle | Résultat |
|---|---|
| Vitrine : 36 pages × ordinateur, tablette (iPad), iPhone 13, Pixel 7 | 144 chargements : 0 débordement, 0 image cassée ou sans texte alternatif, 0 erreur, 0 requête externe, un titre principal par page, arabe de droite à gauche, `admin@` absente |
| Plateforme : 5 pages × 4 langues × 4 appareils (langues activées en local) | 80 chargements : 0 débordement, 0 erreur de page. Fiches de démonstration recontrôlées le 16/12/2026 après correction : photographies locales sous licence Pexels, aucune requête vers `picsum.photos`, aucune image cassée (l'image vide signalée était celle de la visionneuse, remplie à l'ouverture) |
| Tests automatiques de la plateforme | 525 réussis |
| Traductions | espagnol et arabe : mêmes clés et mêmes paramètres que le français, vérifiés par test |
| Formulaire de la vitrine | destinataire `contact@`, expéditeur `no-reply@` ; aucun envoi |

Les appareils sont émulés ; ce ne sont pas des appareils réels. La plateforme locale charge des images de remplissage distantes sur ses fiches d'essai ; sans rapport avec les fiches réelles.

**Problèmes restants** : photographies de soins réels ; relecture native de l'espagnol et de l'arabe ; écart d'en-tête entre vitrine et plateforme ; corrections d'hébergement en attente d'accord ; essais sur appareils réels.

## 4. Vos démarches

Les coûts indiqués sont ceux que je connais ; « non connu » signifie que je n'ai pas de source. Priorité : 1 bloquant, 2 nécessaire, 3 utile. Statut : terminé, en cours, à votre charge, à ma charge.

### 4.1 Obligatoires avant la publication du site vitrine

| N° | Quoi | Pourquoi | Comment | Où | Document | Coût | Priorité | Responsable | Statut |
|---|---|---|---|---|---|---|---|---|---|
| A1 | Parcourir l'aperçu, y compris la fiche de démonstration, sur ordinateur et téléphone | Vous seule validez textes et images | Ouvrir l'aperçu, noter les corrections | bouton d'aperçu de la session | — | aucun | 1 | Fatima | à votre charge |
| A2 | Mettre en service `contact@` et `admin@` | **Achat, activation, création des deux boîtes et de l'alias `no-reply@` : terminés** (Namecheap Private Email, Launch, valable jusqu'au 15 décembre 2027). Bascule faite le 16/12/2026. Restent vos essais | 1. Tester envoi et réception sur `contact@` et `admin@`. 2. Écrire à `no-reply@` : le message doit arriver dans `admin@`. 3. Configurer le téléphone et l'ordinateur | [privateemail.com](https://privateemail.com) | `docs/messagerie-dns.md` | 23,76 $ par an, déjà payé ; renouvellement avant le 15 décembre 2027 | 1 | Fatima, puis Devin | achat, activation, boîtes, alias et bascule terminés ; essais à votre charge |
| A2 bis | Récupérer la copie chiffrée de la sauvegarde des 1 162 anciens messages | Elle ne doit pas exister sur la seule machine de Devin ; vous devez pouvoir la consulter et la restaurer sans Devin | 1. Choisir une phrase secrète d'au moins 16 caractères, utilisée nulle part ailleurs. 2. La saisir dans le champ sécurisé de la conversation (jamais dans un message). 3. Télécharger l'archive `.gpg` que Devin joint ensuite. 4. La ranger sur deux supports. 5. Noter la phrase à part. Ouverture, consultation et restauration : notice incluse dans l'archive | conversation Devin ; [Gpg4win](https://www.gpg4win.org) (Windows), [GPG Suite](https://gpgtools.org) (Mac), [Thunderbird](https://www.thunderbird.net) | `docs/messagerie-sauvegarde-lisez-moi.txt` | aucun (logiciels gratuits) | 2 | Fatima, puis Devin | à votre charge : phrase secrète attendue |
| A2 ter | Approuver le rappel de surveillance de 72 heures | Contrôle automatique toutes les 12 heures de l'ancienne messagerie et du SPF, DKIM, DMARC | Cliquer sur « Approuver » dans la demande affichée dans la conversation | conversation Devin | — | aucun | 2 | Fatima | à votre charge |
| A3 | Vérifier qu'aucune réservation n'est en cours dans SimplyBook | L'extension sera désactivée | Se connecter, consulter les réservations à venir | [SimplyBook.me](https://simplybook.me) | vos identifiants | aucun | 2 | Fatima | à votre charge |
| A4 | Donner le capital social et le numéro de taxe professionnelle | Champs encore vides des mentions légales | Me les écrire | cette session | statuts ou modèle J ; avis de taxe professionnelle | aucun | 1 | Fatima | à votre charge |
| A5 | Fixer la durée de conservation des messages | Mention obligatoire de la politique de confidentialité | Confirmer ou modifier « douze mois » | cette session | — | aucun | 2 | Fatima | à votre charge |
| A6 | Formalité CNDP du formulaire de contact | Loi n° 09-08 ; le site recueille nom et e-mail, sur un hébergement situé aux États-Unis | Déclarer le traitement ; demander si le transfert exige une formalité | [CNDP](https://www.cndp.ma) | RC, ICE, description du traitement (politique de confidentialité) | non connu ; à vérifier sur le site de la CNDP | 1 | Fatima | à votre charge |
| A7 | Faire relire l'espagnol et l'arabe | Rédigés par moi seulement | Relecture sur l'aperçu par une personne dont c'est la langue | aperçu | — | selon la personne choisie | 2 | Fatima | à votre charge |
| A8 | Faire relire les textes juridiques | Je ne suis pas juriste ; question du nom du gérant ouverte | Transmettre les deux pages à un conseil | aperçu | mentions légales, politique de confidentialité | honoraires du conseil, non connus | 2 | Fatima | à votre charge |
| A9 | Accord écrit de mise en ligne | Aucune modification du site public sans lui | L'écrire dans cette session | cette session | — | aucun | 1 | Fatima | à votre charge |

### 4.2 Obligatoires avant le lancement commercial

| N° | Quoi | Pourquoi | Comment | Où | Document | Coût | Priorité | Responsable | Statut |
|---|---|---|---|---|---|---|---|---|---|
| B1 | Autorisation écrite de chacun des six établissements | Aucune fiche publiée sans elle | Présenter la page propriétaires et la fiche de démonstration, faire signer | auprès de chaque établissement | modèle d'accord | aucun | 1 | Fatima | à votre charge |
| B2 | Soins, durées, capacités, tarifs, horaires et photographies avec droits | Contenu des fiches | Les recueillir par écrit | auprès de chaque établissement | — | aucun | 1 | Fatima | à votre charge |
| B3 | Test de réception de `admin@hammamluxury.com` | Alertes techniques et compte administrateur | Compris dans A2 : aucune démarche distincte | votre messagerie | — | aucun | 1 | Fatima | à votre charge |
| B4 | Sous-compte de sauvegarde | Sauvegarde externe et test de restauration | Le créer, me transmettre l'identifiant seul | console Hetzner | — | non connu ; à vérifier à l'écran avant validation | 2 | Fatima | à votre charge |
| B5 | Parcours de réservation sur votre iPhone | Mes essais sont émulés | Suivre la liste de tests | staging | liste de tests | aucun | 2 | Fatima | à votre charge |
| B6 | Conditions commerciales après le premier mois | À communiquer par écrit aux établissements | Les fixer par écrit | — | — | aucun | 2 | Fatima | à votre charge |
| B7 | Accords écrits : déploiement, essais réels, publication de chaque fiche | Chaque étape est verrouillée | Un accord par étape | cette session | — | aucun | 1 | Fatima | à votre charge |
| B8 | Accord distinct pour commissions et facturation | Désactivées tant que vous ne l'écrivez pas | L'écrire séparément | cette session | — | aucun | 1 | Fatima | à votre charge |
| B9 | Relecture de l'espagnol et de l'arabe de la plateforme | Condition de leur activation | Comme A7, après fin des traductions | aperçu local | — | selon la personne choisie | 3 | Fatima | à votre charge |

### 4.3 Protection de la marque

| N° | Quoi | Pourquoi | Comment | Où | Document | Coût | Priorité | Responsable | Statut |
|---|---|---|---|---|---|---|---|---|---|
| C1 | Relever les informations du compte Devin ; régler « Allow training » | Preuve de l'origine du logo | Relever titulaire, formule, factures | [Paramètres Devin](https://app.devin.ai/settings/general) | `marque/7-verification-compte-Devin.md` | aucun | 2 | Fatima | à votre charge |
| C2 | Envoyer le message à Cognition | Confirmation écrite des droits sur le logo | Copier le message, conserver la réponse | `support@cognition.ai` | `marque/10-message-a-Cognition.md` | aucun | 2 | Fatima | à votre charge |
| C3 | Recherches d'antériorité du nom | Éviter un refus ou une opposition | Suivre la procédure | [Recherche OMPIC](http://search.ompic.ma/web/pages/rechercheMarque.do) | `marque/3-procedure-recherches-OMPIC-OMPI.md` | recherche en ligne gratuite | 1 | Fatima | à votre charge |
| C4 | Recherche par image du logo, puis marques internationales | Même raison, pour le logo | Déposer l'image du logo dans l'outil | [OMPI](https://branddb.wipo.int/en/similarlogo) · [Madrid Monitor](https://www3.wipo.int/madrid/monitor/fr/) | images du dossier de recherche visuelle | gratuit | 2 | Fatima | à votre charge |
| C5 | Question à l'OMPIC sur la classe 44 | Décide du nombre de classes, donc du montant | Envoyer la demande écrite | `crc@ompic.ma` | `marque/4-demande-ecrite-OMPIC.md` | aucun | 1 | Fatima | à votre charge |
| C6 | Vérifier dénomination, siège, représentant ; critères TPE/PME | Exactitude du dépôt ; tarif applicable | Comparer au modèle J | — | modèle J récent | coût du modèle J s'il faut en demander un, non connu | 1 | Fatima | à votre charge |
| C7 | Signer l'attestation de création et de cession du logo | Titularité du logo | Compléter, dater, signer | — | attestation PDF | aucun | 2 | Fatima | à votre charge |
| C8 | Créer le compte OMPIC | Nécessaire au dépôt en ligne | Inscription | [DirectInfo](https://www.directinfo.ma) | adresse professionnelle, CIN, RC, ICE, IF | aucun pour l'inscription | 1 | Fatima | à votre charge |
| C9 | Saisir, contrôler, valider et payer les deux demandes | Dépôt officiel, par vous seule | Suivre le guide pas à pas | [Portail de dépôt](https://edemarche.directompic.ma/ms/) | les deux dossiers, fichier du logo | 3 500 ou 5 218 MAD TTC ; 3 000 ou 4 474 MAD sans la classe 44 ([tarifs OMPIC](https://www.ompic.ma/fr/marques/tarifs)) | 1 | Fatima | à votre charge |
| C10 | Récépissés et suivi jusqu'aux certificats | Preuve et délais d'opposition | Télécharger, tenir le tableau de suivi | portail de dépôt | tableau de suivi | aucun | 2 | Fatima | à votre charge |

### 4.4 Facultatives, plus tard

| N° | Quoi | Pourquoi | Comment | Où | Document | Coût | Priorité | Responsable | Statut |
|---|---|---|---|---|---|---|---|---|---|
| D1 | Vérifier le site dans Search Console | Suivre l'indexation, soumettre le plan du site | Ajouter la propriété, me transmettre le code de vérification | [Search Console](https://search.google.com/search-console) | compte Google | gratuit | 3 | Fatima, puis Devin | à votre charge |
| D2 | Fournir vos propres photographies de soins | Remplacer les décors par de vrais gommages, massages, rituels | Me les envoyer avec l'accord écrit des personnes visibles | cette session | autorisations d'image | selon le photographe | 3 | Fatima | à votre charge |
| D3 | Durcir DMARC (`quarantine`, puis `reject`) | Empêcher l'usurpation du domaine | M'autoriser après deux à quatre semaines de rapports sans anomalie | Cloudflare | `docs/messagerie-dns.md` | aucun | 3 | Devin, sur accord | à ma charge |
| D4 | Aperçu permanent sur un sous-domaine protégé | Consulter l'aperçu sans que ma machine soit éveillée | M'y autoriser par écrit | hébergement | — | non connu ; à vérifier dans l'offre d'hébergement | 3 | Devin, sur accord | à ma charge |
| D5 | Protéger la fiche de démonstration par mot de passe | La réserver aux prospects | Me le demander | — | — | aucun | 3 | Devin, sur demande | à ma charge |

## 5. Prochaines étapes, dans l'ordre

| N° | Qui | Quoi | Réf. | Statut |
|---|---|---|---|---|
| 1 | Fatima puis Devin | Migration de la messagerie : accord, MX, SPF, DKIM, DMARC, réglage cPanel, contrôles | A2 | terminé le 16/12/2026 |
| 2 | Fatima | Approuver le rappel de surveillance affiché dans la conversation | A2 ter | à votre charge |
| 3 | Fatima | Saisir la phrase secrète dans le champ sécurisé, puis télécharger et ranger l'archive | A2 bis | à votre charge |
| 4 | Fatima | Essais réels d'envoi et de réception | A2 | fait le 16/12/2026 : réceptions `contact@`, `admin@` et alias `no-reply@` réussies ; envoi `admin@` vers Gmail reçu ; envoi `contact@` vers Gmail classé en spam (voir § 6) |
| 4 bis | Fatima | Gmail : « Signaler comme non-spam » sur le message de `contact@`, ajouter l'adresse aux contacts, y répondre ; renvoyer un vrai message (objet, quelques phrases, signature) vers Gmail, Outlook, Yahoo, iCloud ; me donner le résultat | `docs/delivrabilite.md`, § 2 | à votre charge — gratuit — priorité 1 |
| 4 ter | Fatima | Me coller les en-têtes du message de `admin@` reçu dans Gmail (⋮ → « Afficher l'original » → « Copier dans le presse-papiers ») | § 6 | à votre charge — gratuit — priorité 2 |
| 4 quater | Fatima | Si le spam persiste : envoyer à l'[assistance Namecheap](https://www.namecheap.com/help-center/) le message préparé, avec les en-têtes en pièce jointe | `docs/delivrabilite.md`, § 3 | à votre charge — gratuit — priorité 2 |
| 4 quinquies | Fatima puis Devin | [Google Postmaster Tools](https://postmaster.google.com) : relever le TXT de vérification, puis autoriser son ajout dans Cloudflare | `docs/delivrabilite.md`, § 4 | facultatif — gratuit — priorité 3 — accord écrit requis |
| 5 | Fatima | Configurer téléphone et ordinateur (`docs/messagerie-dns.md`, § 7) | A2 | à votre charge |
| 6 | Devin | Surveillance de l'ancienne messagerie et du SPF, DKIM, DMARC jusqu'au 19/12/2026 à 13 h 13 UTC, puis contrôle final et bilan (`~/livrables/dns/surveillance.sh`, lecture seule) | — | en cours ; contrôles du 16/12 à 13 h 40 et 16 h 05 UTC : aucun nouveau message, enregistrements conformes |
| 7 | Devin | Lecture des premiers rapports DMARC reçus dans `admin@` (transmis par Fatima) ; recompte du SPF | D3 | après l'étape 4 |
| 8 | Fatima | Retours sur l'aperçu (A1), capital et taxe professionnelle (A4), durée de conservation (A5), SimplyBook (A3) | A1, A3, A4, A5 | à votre charge |
| 9 | Fatima | CNDP (A6), relectures native (A7) et juridique (A8) | A6 à A8 | à votre charge |
| 10 | Fatima puis Devin | Accord écrit de mise en ligne de la vitrine, puis mise en ligne | A9 | sur votre autorisation |
| 11 | Fatima | Autorisations et contenus des six établissements | B1, B2 | à votre charge |
| 12 | Fatima | Marque : compte Devin, Cognition, recherches, OMPIC, dépôt | C1 à C10 | à votre charge |
| 13 | Fatima puis Devin | Accords distincts : déploiement de la plateforme, essais réels, publication des fiches ; puis commissions et facturation | B7, B8 | sur votre autorisation |

Reste à vérifier : résultats SPF, DKIM et DMARC dans les en-têtes des messages reçus (étape 4 bis). Depuis la machine de Devin, le port 25 des MX n'est pas joignable et aucun e-mail n'a été envoyé.

## 6. Délivrabilité : message de `contact@` classé en spam par Gmail (16/12/2026)

### Constats (lecture seule, aucun envoi, aucune modification)

| Point | Résultat |
|---|---|
| SPF | Une seule ligne, publiée à l'identique chez Cloudflare et Google. Elle couvre les plages d'envoi de Private Email (`ips1`, `fbrelay`, et `spf.jellyfish.systems` par l'intermédiaire de `spf.web-hosting.com`) |
| DKIM | Clé `privateemail._domainkey` publiée, 2 048 bits ; clé `default._domainkey` de l'hébergement conservée |
| DMARC | `p=none`, rapports vers `admin@` : aucun message n'est rejeté ni mis en quarantaine à cause du DMARC |
| Différence entre les deux boîtes | Aucune dans la configuration visible : même domaine, même SPF, même clé DKIM (propre au domaine, pas à la boîte), mêmes serveurs d'envoi. Les réglages internes de chaque boîte chez Namecheap ne sont pas consultables par Devin |
| Réputation des serveurs Namecheap | 180 adresses d'envoi déclarées, contrôlées sur 9 listes noires publiques : 1 seule adresse listée, sur 1 liste (`198.54.118.223`, Barracuda). Spamhaus n'a pas pu être interrogé depuis cette machine. Serveurs mutualisés : leur réputation dépend aussi des autres clients |
| Réputation du domaine | Non listé sur SURBL ni URIBL. Mais il n'avait jamais envoyé depuis Namecheap avant le 16/12/2026 : Gmail n'a aucun historique pour ce couple domaine / serveurs |

### En-têtes transmis par Fatima (message de `contact@`)

SPF PASS, DKIM PASS, DMARC PASS, TLS, adresse d'envoi `198.54.127.74` (`out-zbxj-a74.jellyfish.systems`), 17 secondes. Motif Gmail : « semblable à des messages identifiés comme spam par le passé ».

| Vérification | Résultat |
|---|---|
| Adresse déjà contrôlée ? | Non : elle appartient au parc `spf.jellyfish.systems`, couvert par le SPF mais absent du premier contrôle (180 adresses `ips1` et `fbrelay`) |
| Réputation de cette adresse | Absente de 18 listes noires interrogeables ; nom de serveur cohérent ; présente sur la liste blanche DNSWL (niveau de confiance le plus bas). Spamhaus, Sender Score et la réputation interne de Gmail ne sont pas vérifiables depuis la machine de Devin |
| Reste du parc | 460 adresses sur 10 listes : 1 adresse listée sur 1 liste |
| Conclusion | Ni la configuration ni une liste noire ne sont en cause. Le classement vient du filtre de Gmail (contenu, domaine sans historique). Non démontrable de l'extérieur ; la comparaison avec les en-têtes de `admin@` reste à faire |

Détail, message à Namecheap, procédure Postmaster Tools, comparaison des voies d'envoi et protocole d'essais : `docs/delivrabilite.md`.

### Corrections

| N° | Correction | Qui | Coût | Autorisation | Statut |
|---|---|---|---|---|---|
| 1 | Gestes Gmail et nouvel essai avec un vrai message | Fatima | aucun | — | à votre charge |
| 2 | En-têtes de `admin@` pour comparaison | Fatima, puis Devin | aucun | — | à votre charge |
| 3 | Message à l'assistance Namecheap, si le spam persiste | Fatima | aucun | — | préparé |
| 4 | Google Postmaster Tools (un TXT) | Fatima, puis Devin | gratuit | accord écrit (ajout DNS) | préparé |
| 5 | Adresse de réponse `contact@` sur les neuf e-mails automatiques qui n'en avaient pas ; expéditeur `no-reply@` conservé | Devin | aucun | fusion de la PR | fait dans le code, non déployé |
| 6 | Mention « vérifiez vos courriers indésirables » sur la page de confirmation | — | — | — | déjà présente dans les quatre langues |
| 7 | Durcir DMARC après deux à quatre semaines de rapports sans échec (D3) | Devin | aucun | accord écrit (modification DNS) | plus tard |
| 8 | Essais des e-mails automatiques vers Gmail, Outlook, Yahoo, iCloud | Fatima | aucun | accord de déploiement sur la staging (B7) | protocole préparé |
| 9 | Service d'envoi transactionnel gratuit, seulement si l'essai 8 échoue | Fatima, puis Devin | gratuit dans les offres relevées | accord écrit (compte, DNS, réglage) | comparaison préparée |

Aucune modification DNS n'est proposée à ce stade.

### Risques pour les futurs e-mails automatiques de réservation et de confirmation

| Risque | Détail | Proposition |
|---|---|---|
| Envoi par l'hébergement mutualisé | Les envois automatiques partent aujourd'hui de l'hébergement (expéditeur `no-reply@`), couverts par le SPF et la clé DKIM `default`. Adresses partagées avec d'autres sites : réputation non maîtrisée, même cause possible de classement en spam | Avant le lancement commercial, comparer trois voies : hébergement actuel, envoi authentifié par Private Email, service d'envoi transactionnel dédié. Les deux dernières sont à chiffrer et à vérifier (plafonds d'envoi, envoi depuis un alias) ; aucune dépense sans accord |
| Domaine sans historique | Les premiers e-mails de confirmation subiront le même manque d'historique | Volume faible et progressif (six établissements) ; essais réels vers Gmail, Outlook, Yahoo et iCloud lors de l'étape B7 |
| `p=none` | Ne protège pas contre l'usurpation du domaine et n'améliore pas la réputation | Durcissement progressif (correction 7) |
| Confirmation non vue par le client | Un e-mail en spam = une réservation crue non confirmée | Le lien de suivi de réservation existe déjà ; la page de confirmation invite déjà à vérifier les courriers indésirables, dans les quatre langues |
| Adresse `no-reply@` | Certains filtres pénalisent les expéditeurs sans réponse possible | Corrigé dans le code : réponse vers `contact@` sur tous les e-mails automatiques |
