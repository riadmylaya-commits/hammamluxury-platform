# HammamLuxury — rapport consolidé et démarches (mis à jour le 17/12/2026)

Document unique. Il remplace toutes les versions précédentes et `7-vos-demarches.md`. Le site public, l'hébergement, la staging et la production n'ont pas été modifiés depuis la bascule de la messagerie ; rien n'a été déployé ; Devin n'a envoyé aucun e-mail ; aucune dépense depuis l'achat de Namecheap Private Email. Les six établissements restent en brouillon ; réservations commerciales, commissions, paiements et facturation désactivés.

Sommaire : 1. Terminé — 2. En cours et restant à développer — 3. Vos démarches (liste unique) — 4. Opérations soumises à votre autorisation écrite — 5. Preuves des vérifications — 6. Limites connues.

## 1. Travaux terminés

| Sujet | Résultat |
|---|---|
| Messagerie : achat, activation, boîtes | Namecheap Private Email (Launch), 23,76 $, valable jusqu'au 15/12/2027. `contact@` et `admin@` (5 Go), alias `no-reply@` vers `admin@`, créés par Fatima |
| Messagerie : bascule du 16/12/2026 vers 13 h 15 UTC | MX Namecheap, SPF sur une ligne, DKIM Namecheap ajouté, DKIM de l'hébergement conservé, DMARC en observation ; cPanel « Remote Mail Exchanger » réglé. Nameservers inchangés |
| Messagerie : essais réels de Fatima (16/12) | Réception sur `contact@`, `admin@` et via `no-reply@` : réussie. Envoi `admin@` vers Gmail : boîte de réception. Envoi `contact@` vers Gmail : reçu, classé en spam (voir § 2) |
| Anciens messages | 1 162 messages intacts dans cPanel et dans la sauvegarde ; zone DNS d'avant bascule et réglages cPanel sauvegardés ; retour arrière prêt |
| E-mails automatiques : adresse de réponse | `contact@` en adresse de réponse sur les neuf e-mails qui n'en avaient pas ; `no-reply@` reste l'expéditeur (PR #86) |
| E-mails automatiques : page de confirmation | Mention des courriers indésirables présente dans les quatre langues ; ajout de « Conservez l'adresse de cette page… » (PR #87) |
| E-mails automatiques : suivi des rejets | Relances et alerte unique déjà en place ; réception des rejets signalés par un service d'envoi ajoutée, inactive (PR #87) |
| Envoi dédié | Comparaison Brevo / Resend, sous-domaine d'envoi, plan d'essais isolés : `docs/envoi-dedie.md`. Rien de souscrit ni d'activé |
| Fiches fictives de la plateforme | Photographies locales sous licence Pexels ; bandeau « Fiche de démonstration — établissement fictif… » et légende « Photographie d'illustration », quatre langues (PR #85, #86) |
| Fiche de démonstration de la vitrine (copie de test) | « Maison Exemple », quatre langues, hors menu, hors plan du site, non indexée. Protection par mot de passe préparée et essayée (PR #87) : un seul champ, consigne dans la langue de la page, accès conservé dix jours sur l'appareil. Non activée : le mot de passe reste à choisir (démarche 7) |
| Vitrine (copie de test) | Photographies marocaines sous licence, accueil sur téléphone, changement de langue, page propriétaires, message « réservations non ouvertes », adresses `contact@` / `no-reply@`, en-têtes de sécurité |
| Fiche de démonstration : accès (copie de test, 17/12) | Titre « Votre établissement sur HammamLuxury » et présentation dans les quatre langues ; case « Afficher le mot de passe » ; cinq erreurs puis quinze minutes d'attente ; un changement de mot de passe annule les accès enregistrés (essayé) ; étude de l'accès individuel révocable : `docs/ancien-site/10-fiche-demonstration-acces.md` |
| E-mails automatiques : identifiant unique (17/12, inactif) | Chaque notification porte un identifiant propre, envoyé dans ses en-têtes ; un rejet est rapproché par cet identifiant, et par l'adresse seulement à défaut (signalé) : `docs/envoi-dedie.md`, § 4 |
| Administration : e-mails non distribués (17/12) | Nouvelle page avec compteur rouge tant qu'un rejet ou un échec définitif n'est pas marqué « traité », indépendante de l'e-mail à `admin@` |
| Page « Retrouver ma réservation » (17/12, inactive tant que l'envoi réel n'est pas autorisé) | Le client saisit son adresse ; réponse identique que l'adresse soit connue ou non ; rien n'est affiché ; le lien part uniquement à l'adresse de la réservation ; 2 demandes par adresse et par jour, 5 par connexion et par heure, 30 par heure au total ; liens expirés ou révoqués ignorés ; page non indexée. Adresse mal saisie : assistance, avec appel au numéro de la réservation |
| Rejets d'e-mails : attribution (17/12) | Sans identifiant fiable, un rejet n'est rattaché à aucune réservation : il va dans la page « Rejets à vérifier » de l'administration. Un envoi interrompu par une panne n'est jamais renvoyé automatiquement |
| Plafonds d'envoi (17/12) | Compteurs du jour et du mois dans l'administration, alerte à 80 % |
| Fiche de démonstration : liens personnels (copie de test, 17/12) | Un lien par établissement, date d'expiration facultative, révocation immédiate, gestion dans l'administration WordPress (Outils → Invitations) ; mot de passe commun conservé ; sans mot de passe ni invitation valide, la fiche reste fermée ; fiche jamais mise en cache, absente de la recherche et de l'interface de données |
| Espaces partenaire et administrateur : espagnol et arabe (17/12, inactifs) | Tous les textes rédigés : menus, boutons, formulaires, notifications, messages d'erreur, e-mails aux partenaires, assistance, facturation, sécurité du compte (environ 2 300 textes par langue). Affichage de droite à gauche préparé pour l'arabe. Les deux espaces restent en français et anglais tant que la relecture n'est pas faite (démarche 11) |
| Tarifs Brevo (17/12) | Pas d'offre transactionnelle séparée ; gratuit jusqu'à 300 e-mails par jour, puis 75 MAD par mois pour 5 000 ; estimation pour 6, 20, 50 et 100 établissements : `docs/envoi-dedie.md`, § 2 bis |
| Copie de référence du site d'origine (17/12) | Fichiers en lecture seule, base en lecture seule, marqueur d'environnement ; les scripts refusent de s'exécuter sur la référence, sur une base qui n'est pas celle de la copie de test, sans marqueur, ou sur un site public sans confirmation explicite |
| Plateforme : parcours client | Espagnol et arabe préparés, inactifs ; harmonisation avec la vitrine |
| Marque | Dossier OMPIC, guide de dépôt, message à Cognition, attestation : prêts (dépôt à votre charge) |

**Pull requests** du dépôt `hammamluxury-platform` : 86 fusionnées, les dernières étant les n° 87 et 88 (fusionnées les 16 et 17/12 sur votre autorisation, contrôles réussis) ; la n° 21 fermée sans fusion. Les travaux postérieurs à la n° 88 sont dans une nouvelle pull request, non fusionnée (voir § 4). Aucune fusion n'a entraîné de déploiement.

**Tests automatiques de la plateforme** : 541 réussis sur la machine de travail, branche de travail du 17/12 (533 sur la branche principale après la PR #88).

## 2. Travaux en cours et restant à développer

| Sujet | État | Suite |
|---|---|---|
| Surveillance de 72 heures | Rappel automatique approuvé et actif. Contrôles consignés le 16/12 à 13 h 40, 16 h 05 et 22 h 04 UTC : aucun nouveau message dans l'ancienne messagerie ; MX, SPF, DKIM, DMARC conformes ; routage cPanel vers Namecheap | Contrôles les 17 et 18/12 à 7 h 30 et 19 h 30 UTC, le 19/12 à 7 h 30, contrôle final le 19/12 à 13 h 30 UTC (après les 72 heures complètes). Message immédiat en cas d'écart ; rapport final envoyé au contrôle final |
| Message de `contact@` classé en spam par Gmail | **Cause non établie.** Constaté : SPF, DKIM, DMARC réussis, TLS, adresse `198.54.127.74` absente de 18 listes noires. Non vérifiable d'ici : Spamhaus, Sender Score, réputation interne de Gmail. Hypothèses, sans preuve : contenu du message d'essai, domaine sans historique d'envoi | Démarches 1 et 3 ; comparaison avec les en-têtes de `admin@` ; message à Namecheap si le classement persiste (`docs/delivrabilite.md`) |
| Copie chiffrée de la sauvegarde | Chaîne essayée avec une phrase jetable : chiffrement AES-256, 1 162 messages restaurés et lisibles, original identique, mauvaise phrase refusée. Archive définitive non créée | Démarche 2 |
| Voie d'envoi des e-mails automatiques | Hébergement actuel conservé. Décision après les essais vers Gmail, Outlook, Yahoo et iCloud | § 4 |
| Mot de passe de la fiche de démonstration | Champ sécurisé ouvert ; valeur non reçue | Démarche 7 |
| Espagnol et arabe des deux espaces | Rédigés et contrôlés automatiquement (textes complets, variables, pluriels, sens de lecture). Non relus par une personne dont c'est la langue ; affichage arabe non contrôlé à l'œil sur chaque écran | Démarche 11, puis contrôle visuel écran par écran avant activation |
| Photographies de la fiche de démonstration | Le texte de la fiche est protégé ; les fichiers image restent lisibles par qui connaît leur adresse exacte (photographies d'illustration déjà publiques, sans conséquence aujourd'hui) | Stockage protégé à développer avant d'y placer de vraies photographies d'établissement |
| Contrôle visuel de l'arabe, écran par écran | À faire | Après la relecture ; sur l'environnement isolé |
| Stockage protégé des photographies des établissements | À développer | Avant toute vraie photographie sur la fiche de démonstration |
| Rapports DMARC | Aucun encore lu | Me transmettre les premiers rapports reçus dans `admin@` |

## 3. Vos démarches — liste unique, dans l'ordre

Priorité : 1 bloquant, 2 nécessaire, 3 utile. « Non connu » : je n'ai pas de source pour le coût.

### Maintenant : messagerie et sauvegarde

| N° | Quoi | Pourquoi | Comment | Où | Coût | Priorité |
|---|---|---|---|---|---|---|
| 1 | Gestes Gmail sur le message de `contact@` | Indiquer à Gmail que l'expéditeur est légitime | « Signaler comme non-spam », ajouter `contact@` aux contacts, y répondre ; renvoyer un vrai message (objet clair, quelques phrases, signature professionnelle sans numéro personnel, sans lien ni le mot « test ») ; m'écrire où il arrive | [Gmail](https://mail.google.com) | aucun | 1 |
| 2 | Phrase secrète de la sauvegarde | Recevoir une copie des 1 162 messages qui ne dépende pas de la machine de Devin | La saisir dans le champ sécurisé de la conversation (16 caractères au moins, jamais dans un message) ; télécharger l'archive ; la ranger sur deux supports ; noter la phrase à part | conversation ; notice `docs/messagerie-sauvegarde-lisez-moi.txt` ; [Gpg4win](https://www.gpg4win.org), [GPG Suite](https://gpgtools.org), [Thunderbird](https://www.thunderbird.net) | aucun | 2 |
| 3 | En-têtes du message de `admin@` | Comparer les deux boîtes | Gmail : ⋮ → « Afficher l'original » → « Copier dans le presse-papiers » ; coller ici | [Gmail](https://mail.google.com) | aucun | 2 |
| 4 | Configurer téléphone et ordinateur | Lire `contact@` et `admin@` partout | Configuration manuelle, IMAP 993 et SMTP 465, `mail.privateemail.com` | [Webmail](https://privateemail.com) ; `docs/messagerie-dns.md`, § 7 | aucun | 2 |
| 5 | Essais vers Outlook, Yahoo, iCloud depuis `contact@` et `admin@` | Savoir si le classement en spam est propre à Gmail | Envoyer un vrai message à une adresse de chaque service ; noter boîte de réception ou spam | [Webmail](https://privateemail.com) | aucun | 2 |
| 6 | Si le spam persiste : message à Namecheap | Faire vérifier l'adresse d'envoi | Copier le message préparé, joindre les en-têtes | [Assistance Namecheap](https://www.namecheap.com/help-center/) ; `docs/delivrabilite.md`, § 3 | aucun | 2 |

### Obligatoire avant la publication de la vitrine

| N° | Quoi | Pourquoi | Comment | Où | Coût | Priorité |
|---|---|---|---|---|---|---|
| 7 | Parcourir l'aperçu et choisir le mot de passe de la fiche de démonstration | Vous seule validez textes et images ; le mot de passe sera donné aux établissements invités | Noter les corrections ; saisir le mot de passe dans le champ sécurisé déjà ouvert dans la conversation (différent de la phrase secrète de la démarche 2) (simple à dicter, par exemple deux mots et un nombre) | aperçu de la session | aucun | 1 |
| 8 | Capital social, numéro de taxe professionnelle, durée de conservation des messages (douze mois proposés) | Champs vides des mentions légales et de la politique de confidentialité | Me les écrire | cette session ; statuts ou modèle J, avis de taxe professionnelle | aucun | 1 |
| 9 | Vérifier qu'aucune réservation n'est en cours dans SimplyBook | L'extension sera désactivée | Consulter les réservations à venir | [SimplyBook.me](https://simplybook.me) | aucun | 2 |
| 10 | Formalité CNDP | Loi n° 09-08 : le formulaire recueille nom et e-mail sur un hébergement situé à l'étranger ; y ajouter la question d'un futur service d'envoi d'e-mails hors du Maroc | Déclarer le traitement ; demander si le transfert exige une formalité | [CNDP](https://www.cndp.ma) ; RC, ICE, politique de confidentialité | non connu | 1 |
| 11 | Relecture de l'espagnol et de l'arabe (vitrine, parcours client, puis espaces partenaire et administrateur) | Rédigés par Devin seulement ; condition de leur activation | Confier la relecture à une personne dont c'est la langue, familière du vocabulaire du hammam et du spa ; me transmettre ses corrections, je les reporte | aperçu pour la vitrine ; fichiers du dossier `lang/es` et `lang/ar` pour la plateforme (je peux fournir un tableau par langue sur demande) | selon la personne | 2 |
| 12 | Relecture des textes juridiques | Devin n'est pas juriste | Transmettre mentions légales et politique de confidentialité à un conseil | aperçu | honoraires non connus | 2 |
| 13 | Accord écrit de mise en ligne de la vitrine | Aucune modification du site public sans lui | L'écrire ici | cette session | aucun | 1 |

### Nécessaire avant le lancement commercial

| N° | Quoi | Pourquoi | Comment | Où | Coût | Priorité |
|---|---|---|---|---|---|---|
| 14 | Autorisation écrite des six établissements | Aucune fiche publiée sans elle | Présenter la page propriétaires et la fiche de démonstration, faire signer | auprès de chaque établissement ; modèle d'accord | aucun | 1 |
| 15 | Soins, durées, capacités, tarifs, horaires, photographies avec droits | Contenu des fiches | Les recueillir par écrit | auprès de chaque établissement | aucun | 1 |
| 16 | Conditions commerciales après le premier mois | À communiquer par écrit aux établissements | Les fixer par écrit | — | aucun | 2 |
| 17 | Sous-compte de sauvegarde du serveur | Sauvegarde externe et test de restauration | Le créer, me transmettre l'identifiant seul | console Hetzner | non connu ; à lire à l'écran avant validation | 2 |
| 18 | Choix de la voie d'envoi des e-mails automatiques | Éviter des confirmations en spam | Lire la comparaison ; décider après les essais | `docs/envoi-dedie.md` | gratuit au volume de lancement, chez Brevo comme chez Resend | 2 |
| 19 | Essais des e-mails automatiques vers vos adresses Gmail, Outlook, Yahoo, iCloud, et parcours sur votre iPhone | Les essais de Devin sont émulés et sans envoi | Suivre le protocole, après accord de déploiement sur la staging | staging ; `docs/delivrabilite.md`, § 6 | aucun | 1 |
| 20 | Accords écrits : déploiement, essais réels, publication de chaque fiche ; accord distinct pour commissions et facturation | Chaque étape est verrouillée | Un accord par étape | cette session | aucun | 1 |

### Marque (calendrier propre, indépendant de la vitrine)

| N° | Quoi | Pourquoi | Comment | Où | Coût | Priorité |
|---|---|---|---|---|---|---|
| 21 | Compte Devin : relever titulaire, formule, factures ; régler « Allow training » | Preuve de l'origine du logo | Suivre la fiche | [Paramètres Devin](https://app.devin.ai/settings/general) ; `marque/7-verification-compte-Devin.md` | aucun | 2 |
| 22 | Message à Cognition | Confirmation écrite des droits sur le logo | Copier le message, conserver la réponse | `support@cognition.ai` ; `marque/10-message-a-Cognition.md` | aucun | 2 |
| 23 | Recherches d'antériorité : nom, puis logo et marques internationales | Éviter un refus ou une opposition | Suivre la procédure | [OMPIC](http://search.ompic.ma/web/pages/rechercheMarque.do) · [OMPI](https://branddb.wipo.int/en/similarlogo) · [Madrid Monitor](https://www3.wipo.int/madrid/monitor/fr/) ; `marque/3-procedure-recherches-OMPIC-OMPI.md` | gratuit | 1 |
| 24 | Question à l'OMPIC sur la classe 44 | Décide du nombre de classes, donc du montant | Envoyer la demande écrite | `crc@ompic.ma` ; `marque/4-demande-ecrite-OMPIC.md` | aucun | 1 |
| 25 | Vérifier dénomination, siège, représentant, critères TPE/PME | Exactitude du dépôt, tarif applicable | Comparer au modèle J | modèle J récent | coût du modèle J non connu | 1 |
| 26 | Signer l'attestation de création et de cession du logo | Titularité du logo | Compléter, dater, signer | attestation PDF | aucun | 2 |
| 27 | Créer le compte OMPIC, puis saisir, valider et payer les deux demandes | Dépôt officiel, par vous seule | Suivre le guide pas à pas | [DirectInfo](https://www.directinfo.ma) · [Portail de dépôt](https://edemarche.directompic.ma/ms/) | 3 500 ou 5 218 MAD TTC ; 3 000 ou 4 474 MAD sans la classe 44 ([tarifs](https://www.ompic.ma/fr/marques/tarifs)) | 1 |
| 28 | Récépissés et suivi jusqu'aux certificats | Preuve et délais d'opposition | Télécharger, tenir le tableau de suivi | portail de dépôt | aucun | 2 |

### Améliorations facultatives

| N° | Quoi | Pourquoi | Comment | Où | Coût | Priorité |
|---|---|---|---|---|---|---|
| 29 | Google Postmaster Tools | Suivre la réputation chez Gmail (graphiques probablement vides à faible volume) | Relever le TXT de vérification, m'autoriser à l'ajouter | [Postmaster Tools](https://postmaster.google.com) ; `docs/delivrabilite.md`, § 4 | gratuit | 3 |
| 30 | Search Console | Suivre l'indexation après la mise en ligne | Ajouter la propriété, me transmettre le code | [Search Console](https://search.google.com/search-console) | gratuit | 3 |
| 31 | Vos propres photographies de soins | Remplacer les décors par de vrais soins | Me les envoyer avec l'accord écrit des personnes visibles | cette session | selon le photographe | 3 |

## 4. Opérations soumises à votre autorisation écrite

| Opération | Ce que cela change | État |
|---|---|---|
| Fusion de la pull request ouverte après la n° 88 | Code et documentation seulement, sans déploiement | en attente |
| Activation de l'espagnol et de l'arabe (parcours client, espaces partenaire et administrateur) | Rend ces langues sélectionnables | après la démarche 11 et le contrôle visuel de l'arabe |
| Activation du mot de passe de la fiche de démonstration | Copie de test d'abord ; site public à la mise en ligne | après la démarche 7 |
| Enregistrement TXT de Google Postmaster Tools | Un ajout DNS | après la démarche 29 |
| Sous-domaine d'envoi `envoi.hammamluxury.com` et compte Brevo ou Resend | Deux à quatre ajouts DNS sous `envoi.` ; compte gratuit créé par vous | après la démarche 18 |
| Durcissement de DMARC (`quarantine`, puis `reject`) | Une modification DNS, après deux à quatre semaines de rapports sans anomalie | plus tard |
| Mise en ligne de la vitrine | Site public et hébergement | après les démarches 7 à 13 |
| Déploiement de la plateforme sur la staging, essais réels | Staging ; e-mails vers vos seules adresses | après la démarche 20 |
| Publication des fiches, puis commissions et facturation | Production | accords distincts |
| Retour arrière de la messagerie | Rétablit les anciens MX, SPF, DMARC et le routage cPanel | seulement sur votre demande, en cas d'anomalie importante |
| Suppression des anciens messages dans cPanel | Irréversible | non proposée |

## 5. Preuves des vérifications (16 et 17/12/2026)

| Vérification | Preuve |
|---|---|
| Ancienne messagerie, 22 h 04 UTC | `admin@` : taille 5 050 848, dernière modification 1797206768, identique à la référence ; `no-reply@` : 2 784 609, 1797331552, identique ; routage cPanel `remote` (`~/livrables/dns/surveillance.sh`, lecture seule) |
| DNS, 22 h 04 UTC, résolveurs Cloudflare et Google | MX `mx1` et `mx2.privateemail.com` ; SPF `v=spf1 include:spf.web-hosting.com include:ips1.privateemail.com include:fbrelay.privateemail.com ~all` ; DMARC `p=none`, rapports vers `admin@` ; deux clés DKIM identiques chez les deux résolveurs ; Nameservers `carol` et `dax.ns.cloudflare.com` |
| Sauvegarde des messages | Empreinte SHA-256 de l'archive recalculée, identique à `SHA256-messagerie.txt` (`737a8838…e45c6e`) ; 1 162 fichiers de messages dans l'archive |
| Restauration sans Devin | Format ouvert : archive OpenPGP (GnuPG, gratuit, Windows, Mac, Linux), messages au format `.eml` lisibles par tout logiciel de messagerie ; notice jointe à l'archive ; essai complet réussi avec une phrase jetable |
| Adresse `198.54.127.74` | Nom `out-zbxj-a74.jellyfish.systems` dans les deux sens ; couverte par le SPF ; absente de 18 listes noires ; 460 adresses du même parc : 1 listée sur 1 liste |
| Suivi des rejets | Trois tests automatiques : point de retour fermé sans secret ; signature fausse ou trop ancienne refusée ; rejet → notification « rejetée », une seule alerte, pas de renvoi ; jeton exigé pour Brevo |
| Réservation consultable sans e-mail | Test automatique : après un rejet, la page de suivi répond et affiche la référence |
| Mot de passe de la fiche de démonstration (copie de test, mot de passe jetable, retiré ensuite) | Quatre langues : contenu masqué, formulaire affiché ; mauvais mot de passe refusé ; bon mot de passe : fiche visible dans les quatre langues ; contenu absent de l'interface de données, du plan du site et de la recherche interne (qui révélait jusqu'ici l'adresse de la fiche : corrigé) ; en-tête de non-indexation présent ; iPhone 13 et ordinateur émulés : aucun débordement |
| Tests automatiques | 541 réussis |
| Retrouver ma réservation (17/12) | Quatre tests automatiques : réponse identique adresse connue ou inconnue, sans référence, nom, téléphone ni établissement ; envoi à la seule adresse enregistrée ; lien révoqué ignoré ; limites par adresse, par connexion et globale ; champ piège ; en-tête de non-indexation |
| Rejets sans identifiant fiable (17/12) | Tests automatiques : rejet sans identifiant ou ambigu → « à vérifier », aucune réservation marquée ; envoi interrompu → pas de second envoi |
| Liens personnels de la fiche (copie de test, 17/12) | Lien valide : fiche visible, adresse nettoyée ; lien révoqué, expiré ou inventé : fiche fermée ; ni mot de passe ni invitation : fermée ; interface de données et recherche : contenu absent ; en-têtes « private, no-store » |
| Espagnol et arabe des espaces (17/12) | 14 catalogues comparés au français : mêmes textes, mêmes variables, six formes de pluriel en arabe, aucune phrase restée en anglais (11 529 contrôles) ; toutes les pages des deux espaces rendues en espagnol et en arabe, sens de lecture correct, aucun texte brut ni français résiduel (58 766 contrôles) |
| Identifiant unique et administration (17/12) | Trois tests automatiques ajoutés : le rejet du premier de deux e-mails vers la même adresse ne marque pas le second ; l'e-mail envoyé porte l'identifiant dans ses en-têtes ; le compteur de l'administration apparaît au rejet et disparaît une fois « traité » |
| Fiche de démonstration, accès (17/12) | Essais détaillés : `docs/ancien-site/10-fiche-demonstration-acces.md`, § 2 |
| Garde-fous d'environnement (17/12) | Script lancé sur la référence, avec une autre base ou sans marqueur : refusé avant même le chargement de WordPress (code de sortie 2) ; sur la copie de test : exécuté. Écriture d'un fichier et modification de la base de la référence : refusées par le système |
| Numéro de téléphone personnel | Aucun numéro dans le code, les pages, les e-mails ni la documentation ; la consigne de signature mentionnait « téléphone » : corrigée |

Sauvegardes conservées sur la machine de travail : zone DNS avant bascule, réglages cPanel, archive des 1 162 messages, sauvegardes du site WordPress d'origine, avec leurs empreintes.

## 6. Limites connues

- Cause du classement en spam : non établie (§ 2).
- Contrôles d'affichage sur appareils émulés, pas réels.
- Photographies : décors seulement ; images verticales légèrement agrandies sur les écrans de téléphone à très haute densité ; les cartes de la liste de recherche des fiches fictives ne portent pas la mention d'illustration (environnements de test uniquement).
- Espagnol et arabe : rédigés par Devin, non relus par une personne dont c'est la langue ; inactifs partout. L'affichage de droite à gauche est contrôlé automatiquement, pas à l'œil. La mise en page de droite à gauche des documents PDF de facturation n'a pas été contrôlée.
- Fiche de démonstration : les fichiers image ne sont pas protégés individuellement.
- Retrouver ma réservation : non essayé avec un envoi réel.
- Suivi des rejets : non essayé avec un vrai service ; le renvoi de l'identifiant par Resend en SMTP n'est pas vérifié ; e-mails de facturation non rapprochés.
- Mot de passe commun de la fiche de démonstration : le changer retire l'accès à tous ceux qui l'utilisent (les liens personnels ne sont pas touchés). La limitation des essais compte par adresse de connexion.
- Estimation des coûts d'envoi : fondée sur deux hypothèses de fréquentation, pas sur des chiffres réels.
- Corrections d'hébergement de la vitrine (HSTS, cache, fichiers inutiles) : à la mise en ligne, sur accord.
- Incident du 16/12 sans effet hors de la machine de travail : en préparant le mot de passe, le script de refonte a été lancé par erreur sur la copie locale du site d'origine (celle qui sert de référence « avant »). Elle a été rétablie à partir de la sauvegarde d'origine, dont l'empreinte est conforme ; l'état intermédiaire est conservé.
