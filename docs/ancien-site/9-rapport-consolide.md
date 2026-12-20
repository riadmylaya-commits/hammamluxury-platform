# HammamLuxury — rapport consolidé et démarches (mis à jour le 20/12/2026)

Document unique. Il remplace toutes les versions précédentes et `7-vos-demarches.md`. Le site public, l'hébergement, la staging et la production n'ont pas été modifiés depuis la bascule de la messagerie ; rien n'a été déployé ; Devin n'a envoyé aucun e-mail ; aucune dépense depuis l'achat de Namecheap Private Email. **Langues proposées depuis votre décision du 17/12 au soir : français, anglais, espagnol.** L'arabe est suspendu : ses traductions et ses développements restent dans le code, mais il n'est plus proposé ni accessible. Aucune fiche réelle n'est publiée en production ; réservations commerciales, commissions, paiements et facturation désactivés.

Sommaire : 1. Terminé — 2. En cours et restant à développer — 3. Vos démarches (liste unique) — 4. Opérations soumises à votre autorisation écrite — 5. Preuves des vérifications — 6. Limites connues.

## 1. Travaux terminés

Les lignes antérieures au 17/12 au soir qui parlent de quatre langues ou de l'arabe décrivent des travaux passés, conservés dans le code ; l'état actuel est celui du tableau « Décisions du 17/12 au soir ».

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
| E-mails automatiques : identifiant unique (17/12, inactif) | Chaque notification porte un identifiant propre, envoyé dans ses en-têtes ; un rejet est rapproché par cet identifiant ou par l'identifiant de message, jamais par la seule adresse (voir la ligne « Rejets d'e-mails : attribution ») : `docs/envoi-dedie.md`, § 4 |
| Administration : e-mails non distribués (17/12) | Nouvelle page avec compteur rouge tant qu'un rejet ou un échec définitif n'est pas marqué « traité », indépendante de l'e-mail à `admin@` |
| Page « Retrouver ma réservation » (17/12, inactive tant que l'envoi réel n'est pas autorisé) | Le client saisit son adresse ; réponse identique que l'adresse soit connue ou non ; rien n'est affiché ; le lien part uniquement à l'adresse de la réservation ; 2 demandes par adresse et par jour, 5 par connexion et par heure, 30 par heure au total ; liens expirés ou révoqués ignorés ; page non indexée. Adresse mal saisie : assistance, avec appel au numéro de la réservation |
| Rejets d'e-mails : attribution (17/12) | Sans identifiant fiable, un rejet n'est rattaché à aucune réservation : il va dans la page « Rejets à vérifier » de l'administration. Un envoi interrompu par une panne n'est jamais renvoyé automatiquement |
| Plafonds d'envoi (17/12) | Compteurs du jour et du mois dans l'administration ; alertes distinctes à 80, 90 et 100 % ; à partir de 90 %, les e-mails non prioritaires sont différés et la marge est gardée pour les e-mails de réservation ; seuils réglables : `docs/envoi-dedie.md`, § 7 |
| E-mails à remise incertaine (17/12) | État distinct après une panne pendant l'envoi ; jamais de renvoi automatique ; bouton « Autoriser un renvoi » pour l'administrateur, un seul renvoi, protégé contre le double clic et les deux administrateurs simultanés, nouvel identifiant, auteur et date dans l'historique |
| Limites de « Retrouver ma réservation » (17/12) | Réglables par variable, sans modifier le code (par connexion, par adresse, au total par heure, nombre de liens) |
| Photographies et documents privés (copie de test, 17/12) | Dossier hors du site ; `fiche/` visible des invités de la fiche de démonstration, `confidentiel/` réservé aux administrateurs ; refus si le dossier est mal placé ; jamais en cache ; les photographies publiables restent dans la médiathèque |
| Invitations personnelles : sécurité (17/12) | Code de 40 caractères aléatoires ; seule son empreinte SHA-256 est en base ; code placé après le « # » du lien, donc absent des journaux du serveur ; accès revérifié à chaque affichage : une révocation ferme aussi les appareils déjà enregistrés |
| Fichiers de relecture (17/12) | Trois classeurs Excel (français, anglais, espagnol), 3 373 textes chacun, sept colonnes, utilisables sans Devin ; le classeur arabe n'est plus produit par défaut |
| Aperçus privés et contrôle de l'arabe (17/12) | 348 captures locales : quatre langues, ordinateur, tablette, téléphone, parcours client, espace partenaire, administration. Corrections : montants et téléphones dans le bon ordre en arabe, dates rédigées en espagnol et en arabe. Aucune langue activée |
| Listes de contrôles et croissance (17/12) | Liste avant publication de la vitrine, liste avant lancement commercial, préparation à 6, 20, 50, 100 établissements et plus : `docs/lancement-controles.md` |
| Fiche de démonstration : liens personnels (copie de test, 17/12) | Un lien par établissement, date d'expiration facultative, révocation immédiate, gestion dans l'administration WordPress (Outils → Invitations) ; mot de passe commun conservé ; sans mot de passe ni invitation valide, la fiche reste fermée ; fiche jamais mise en cache, absente de la recherche et de l'interface de données |
| Espaces partenaire et administrateur : espagnol et arabe (17/12, inactifs) | Tous les textes rédigés : menus, boutons, formulaires, notifications, messages d'erreur, e-mails aux partenaires, assistance, facturation, sécurité du compte (environ 2 300 textes par langue). Affichage de droite à gauche préparé pour l'arabe. Les deux espaces restent en français et anglais tant que la relecture n'est pas faite (démarche 11) |
| Tarifs Brevo (17/12) | Pas d'offre transactionnelle séparée ; gratuit jusqu'à 300 e-mails par jour, puis 75 MAD par mois pour 5 000 ; estimation pour 6, 20, 50 et 100 établissements : `docs/envoi-dedie.md`, § 2 bis |
| Copie de référence du site d'origine (17/12) | Fichiers en lecture seule, base en lecture seule, marqueur d'environnement ; les scripts refusent de s'exécuter sur la référence, sur une base qui n'est pas celle de la copie de test, sans marqueur, ou sur un site public sans confirmation explicite |
| Plateforme : parcours client | Espagnol et arabe préparés, inactifs ; harmonisation avec la vitrine |
| Marque | Dossier OMPIC, guide de dépôt, message à Cognition, attestation : prêts (dépôt à votre charge) |

**Pull requests** du dépôt `hammamluxury-platform` : les n° 87, 88 et 89 sont fusionnées (16 et 17/12, sur votre autorisation, contrôles réussis) ; la n° 21 fermée sans fusion. Les travaux postérieurs à la n° 89 sont dans une nouvelle pull request, non fusionnée (voir § 4). Aucune fusion n'a entraîné de déploiement.

**Tests automatiques de la plateforme** : 548 réussis sur la machine de travail, branche de travail du 17/12.

### Révision du 17/12 après l'analyse des classeurs

| Sujet | Résultat |
|---|---|
| Arabe | Vouvoiement au pluriel partout (« احجزوا », « راسلونا »), « المرجو » comme formule unique de demande, un seul mot par notion : soin « علاج », prestation « خدمة », avis « رأي », suivi « متابعة », spa « منتجع صحي », connexion « الولوج », client « زبون / زبناء » ; pourcentages collés au nombre. 338 textes modifiés, listés avant / après dans `changements-du-17-12-a-relire.xlsx` |
| Lignes signalées | AR 25 : carte du hammam reformulée. ES 346 : « en un plazo de 2 h… recibirá un aviso ». EN 1478 : phrase réécrite. EN 2596 : l'e-mail de confirmation d'adresse disait moins que le français (activation du compte partenaire absente) ; le classeur affichait en outre l'identifiant à la place du texte. EN 2627 : dimensions minimales 800×600 ajoutées, comme dans les trois autres langues |
| Cohérence vitrine / plateforme | Identité de l'éditeur, paiement à l'établissement, droit applicable, loi 09-08 : concordants. Hébergement : Namecheap (États-Unis) pour la vitrine, Hetzner (Allemagne) pour la plateforme, chacun exact pour son site. **Écart relevé alors, corrigé depuis (voir « Dernières corrections »)** : la vitrine affirme qu'aucun établissement n'est publié sans accord écrit ; la plateforme décrit des établissements « référencés » présentés à partir de leurs informations publiques, sans accord signé (FAQ, CGU art. 1 et propriété intellectuelle, mentions légales § 4, bandeau de la fiche, administration). Durées de conservation et formalité CNDP encore « à compléter » sur la vitrine |
| Captures | 42 captures refaites : FAQ, CGU, mentions légales et confidentialité de la plateforme, mentions légales, confidentialité et questions des établissements de la vitrine (copie de test), en espagnol et en arabe, ordinateur, tablette, téléphone ; aucune erreur ni débordement |
| Classeurs | Quatre classeurs régénérés : 3 365 textes, sept colonnes, aucune traduction vide |


### Dernières corrections du 17/12 (après la vérification des classeurs, des PDF et des captures)

| Sujet | Résultat |
|---|---|
| Vocabulaire arabe | Mots du bien-être à la place des mots médicaux : soin et prestation « خدمة » (au lieu de « علاج », traitement médical), spa « سبا / مركز سبا » (au lieu de « منتجع صحي »), avis « تقييم », connexion « تسجيل الدخول / الدخول إلى الحساب », praticiens « الأخصائيون » (au lieu de « المعالجون »), heures de réponse « أوقات الرد على الطلبات ». Gardés volontairement : « معالجة » pour le traitement des données et des demandes, « حق الولوج » pour le droit d'accès de la loi 09-08. Accords de genre repris après le changement de mot. À confirmer par un relecteur dont c'est la langue : liste avant / après dans `changements-arabe-a-relire.xlsx` |
| Référence 09-08, dates, numéros | Défaut reproduit : après un mot arabe, « 09-08 » ou « 2026-11 » s'affichait « 08-09 » ou « 11-2026 ». Corrigé : la référence de la loi est isolée dans les pages juridiques de la plateforme et de la vitrine ; dans les 298 emplacements de textes arabes qui reçoivent une référence, un numéro, une date, une période, un montant ou un taux, la valeur est isolée et se lit de gauche à droite. Pourcentages collés au nombre et isolés avec lui (« 15% », et non « %15 » comme sur le spécimen précédent) |
| Spécimen de facture | Logo officiel à l'arche en tête, comme sur le relevé |
| Texte copié depuis les PDF arabes | Les lettres arabes copiées ou extraites sont maintenant les lettres normales, dans le bon ordre, y compris « لا » (essayé avec MuPDF et avec PDFium, le moteur de Chrome). Avec un troisième outil, pypdf, « لا » sort encore en « ال » : les lecteurs ne traitent pas cette ligature de la même façon et j'ai privilégié Chrome. Les signes de vocalisation sont retirés des PDF. Limite : dans Chrome, les mots latins et les montants d'une ligne arabe peuvent sortir dans l'ordre inverse à la copie (« MAD 760,00 2 ») ; l'affichage et l'impression sont exacts |
| TVA sur la commission | Calcul vérifié à 20 % par les tests dans les deux régimes prévus : commission hors taxes + TVA (300,00 → TVA 60,00, total 360,00 MAD) ou TVA incluse (300,00 → hors taxes 250,00, TVA 50,00). **Rien n'est activé** : le régime est toujours « en attente de validation comptable », le taux n'est pas saisi, la facturation est désactivée et verrouillée. Le régime exact (hors taxes + TVA, ou TVA incluse) reste à m'indiquer par écrit avec la date de la validation du comptable |
| Fiches sans accord écrit | Une fiche ne peut plus être publiée, ni depuis l'administration ni par l'import, sans deux éléments enregistrés par l'administrateur : la date et la référence de l'accord écrit de l'établissement, et la date de vérification des droits des photographies. Sans eux, la fiche reste un brouillon privé : page introuvable pour le public, visible de l'administrateur connecté seulement, avec interdiction d'indexation. Textes des deux sites alignés dans les quatre langues (FAQ, CGU, mentions légales, bandeau de la fiche, administration ; page d'accueil de la vitrine de test) : les établissements « référencés » sont désormais décrits comme publiés avec leur accord écrit, sans contrat commercial |
| mPDF | Licence GPL version 2 : libre et gratuite ; le code de la plateforme n'étant pas distribué à des tiers, elle n'impose pas d'en publier le code. Compatible avec PHP jusqu'à la version 8.5 (le projet utilise PHP 8.3) et avec le projet (les deux moteurs PDF cohabitent ; 4 dépendances ajoutées). Aucune faille connue dans mPDF ni dans ses dépendances à ce jour. Version fixée à 8.3.1 (mars 2026) : une version plus récente, 8.3.2, existe et n'est pas installée ; aucune mise à jour ne se fera sans décision. Deux réserves : la police arabe XB Riyaz est fournie avec mPDF sans fichier de licence propre ; je n'ai pas vérifié sa licence à la source — à faire confirmer, ou à remplacer par une police sous licence OFL ; l'outil signale par ailleurs 110 avis de sécurité sur 24 composants déjà présents avant mPDF (Laravel, Filament, Livewire, Symfony…), dont 13 de gravité haute : mise à jour à planifier séparément |
| Versions finales régénérées | Quatre classeurs (3 373 textes chacun, aucune traduction vide), liste de 240 textes arabes modifiés à relire, relevé et spécimen PDF en arabe avec images A4 et largeur de téléphone, 48 captures en espagnol et en arabe (FAQ, CGU, mentions légales, confidentialité de la plateforme ; mentions légales, confidentialité, page des établissements et accueil de la vitrine de test) sans erreur ni débordement |

### Points du 17/12 au soir (avant la validation de la PR #90)

| Sujet | Résultat |
|---|---|
| Photographies absentes des captures d'accueil (arabe, espagnol, ordinateur) | **Défaut de capture, pas d'affichage** : à l'écran, les quatre photographies des soins et celle du bassin s'affichent dans les quatre langues (contrôlé section par section, aucune erreur de chargement). Cause : WordPress ajoutait `sizes="auto"` aux images à chargement différé ; l'outil de capture « page entière » ne les peignait pas. **Défaut réel trouvé en même temps** : avec ce réglage, le navigateur choisissait une taille d'image trop petite pour les cartes recadrées en hauteur (photographie des huiles servie en 300 × 200, donc floue). Corrigé sur la copie de test (réglage retiré dans l'extension du site) ; les captures défilent maintenant toute la page avant la prise de vue. Douze captures d'accueil refaites (quatre langues, trois formats), toutes complètes |
| Aperçus des espaces | 672 captures sur la copie locale (quatre langues × ordinateur, tablette, téléphone × 56 écrans), sans erreur ni débordement : parcours client (accueil, recherche, fiche, demande, suivi d'une réservation en attente, confirmée, terminée, refusée, annulée, « retrouver ma réservation », contact), 16 écrans partenaire (réservations, calendrier, indisponibilités, soins, relevé de commission, contestations, factures…), 18 écrans administrateur (réservations, établissements, réglages de facturation, relevés, factures, trop-perçus, e-mails non distribués…), 10 notifications (e-mails client et partenaire : demande, confirmation, refus, annulation, expiration), rendues sans aucun envoi. Données fictives locales. La facturation étant désactivée, les listes de factures sont vides : c'est l'état réel |
| Défauts trouvés sur ces aperçus et corrigés | **E-mails en arabe** : ils étaient composés de gauche à droite ; ils sont maintenant de droite à gauche (titres, paragraphes, listes), les autres langues sont inchangées (test ajouté). **Montants et taux des écrans financiers en arabe** : « MAD 45,00 » et « % 15 » s'affichaient à l'envers sur le relevé de commission, les factures, les trop-perçus et les crédits ; corrigé (« 45,00 MAD », « 15 % ») |
| Arabe | « خدمة العناية / خدمات العناية » quand il s'agit d'un soin de bien-être, « خدمة » pour une prestation en général. Mention du spécimen : « نموذج توضيحي — لا يُعدّ فاتورة ». 21 textes arabes modifiés, listés avant / après dans `changements-arabe-du-17-12-soir-a-relire.xlsx`. Contrôle des quatre langues : mêmes identifiants, variables, pluriels et balises ; quatre classeurs régénérés (3 373 textes chacun) |
| Police des PDF arabes | Licence de XB Riyaz **non confirmée** : la police déclare elle-même « GNU General Public License » (Irmug.org) mais aucun texte de licence ne l'accompagne et je n'ai pas trouvé de source officielle. Noto Sans Arabic essayée : refusée par mPDF (« GPOS Lookup Type 5, Format 3 not supported »). **Retenue : Almarai**, licence SIL Open Font License 1.1, texte de la licence joint au code (`resources/fonts/Almarai-OFL.txt`). Lettres liées, chiffres, dates, « 09-08 », « 15% » et références contrôlés ; aucune lettre de substitution à l'extraction (MuPDF). Limite inchangée : avec pypdf, « لا » peut sortir en « ال » |
| Logo des documents | Même logo à l'arche et même hauteur (62 px) sur facture, avoir, reçu, relevé et spécimen |
| Commission et TVA à 20 % | Quatre cas vérifiés par les tests, sur une réservation fictive de 2 000 MAD, sans rien activer. **Taux standard 15 %** : hors taxes + TVA → 300,00 HT, 60,00 TVA, 360,00 TTC ; TVA incluse → 250,00 HT, 50,00 TVA, 300,00 TTC. **Taux promotionnel 10 %** : hors taxes + TVA → 200,00 HT, 40,00 TVA, 240,00 TTC ; TVA incluse → 166,67 HT, 33,33 TVA, 200,00 TTC. Réglages inchangés : facturation désactivée, régime « en attente de validation », taux de TVA non saisi. Vos libellés « 10 % HT » et « 15 % HT » correspondent au modèle « hors taxes + TVA » ; j'attends votre confirmation écrite et la date de validation du comptable |
| Informations juridiques : source unique | Un seul fichier (`config/editeur.php`) porte les informations communes confirmées : dénomination, forme, RC Marrakech 96347, ICE, identifiant fiscal, siège. La plateforme les lit par défaut (elles n'y manquent donc plus) et la vitrine de test les lit au même endroit ; un test refuse qu'elles soient réécrites ailleurs. Capital et taxe professionnelle y restent vides tant que vous ne les avez pas confirmés. Restent propres à chaque site : hébergeur (Namecheap, États-Unis, pour la vitrine ; Hetzner, Allemagne, pour la plateforme), responsable de la publication, adresse de contact, CNDP |
| Six établissements sur la staging (lecture seule, rien modifié) | **Écart** : la staging fonctionne encore avec une version antérieure à la règle de publication ; les six fiches (Mythic Oriental Spa, Les Bains de l'Alhambra, Isis Spa, Les Bains du Lotus, Kosy Spa, Marajah Spa) y sont au statut « publié », « référencé », avec 30, 14, 13, 39, 18 et 30 photographies, sans accord écrit ni vérification des droits enregistrés (les champs n'y existent pas encore). Elles ne sont pas accessibles au public : la staging entière est derrière un mot de passe et interdit l'indexation. Elles ne sont donc pas encore des « brouillons privés » au sens demandé. Pour les y mettre : déployer la PR #90 sur la staging puis repasser les six fiches en brouillon — deux opérations soumises à votre autorisation écrite |
| Sécurité des composants | Audit des 110 avis (24 composants) : 13 de gravité haute, 62 moyenne, 21 faible, 14 non notés. Détail par avis (gravité, composant, version installée, version corrigée, usage réel, risque) dans `docs/securite/audit-avis-2026-12-17.md` de la PR #91, séparée. Mises à jour correctives préparées sur copie isolée, sans changement de version majeure : après mise à jour, plus aucun avis ; 543 tests réussis sur la copie isolée. Rien n'est installé sur un serveur |

### Décisions du 17/12 au soir : trois langues, informations juridiques de référence, sécurité

| Sujet | Résultat |
|---|---|
| Arabe suspendu | Retiré des sélecteurs de langue de la vitrine (copie de test), de la plateforme et des espaces partenaire et administrateur. Les adresses directes en `/ar` renvoient vers le français ; un navigateur réglé en arabe reçoit le français ; un réglage du serveur ne peut plus l'activer. Une préférence arabe déjà enregistrée (compte, réservation) donne un écran, un e-mail ou un PDF en français. Les pages arabes de la vitrine de test sont passées en brouillon, sans suppression |
| Arabe conservé | Traductions (`lang/ar`, `contenus/ar.php`), affichage de droite à gauche, PDF arabes, police Almarai et leurs tests restent dans le code. Réactivation : ajouter `ar` à la liste des langues proposées (`config/hl.php`, `refonte.php`), puis relecture par une personne dont c'est la langue |
| Français, anglais, espagnol | Aucune régression constatée : suite de tests complète, aperçus et contrôles du § 5 |
| Informations juridiques de référence | JAUNE ET VERT, SARL à associé unique ; siège « 117, Derb Jdid, Bab Doukkala, Marrakech-Médina, Maroc » (confirmé par vous, avec la fiche de la société) ; RC Marrakech 96347 ; ICE 002256350000079 ; identifiant fiscal 37507257 ; nom commercial HammamLuxury ; `contact@hammamluxury.com` (public) ; `admin@hammamluxury.com` (administratif et technique, non affichée au public). Le code postal n'apparaît plus nulle part tant qu'il n'est pas confirmé. Source unique : `config/editeur.php`, lue par la vitrine, les mentions légales, les CGU, la confidentialité et les contrats |
| Identité de la société plutôt que nom personnel | Aucun nom de personne sur les deux sites ni sur les documents de facturation. Responsable de la publication : « le gérant de la société » par défaut. À faire confirmer par votre conseil (démarche 12) |
| Sécurité | PR #91 fusionnée le 17/12 sur votre autorisation, sans déploiement. PR #90 réalignée dessus : aucun avis de sécurité signalé par l'outil d'audit après le rapprochement |
| Six fiches de la staging | Rien modifié. Leur passage en brouillon est possible **sans déployer la PR #90** : procédure, sauvegarde et retour arrière au § 4 |
| Commissions et TVA | Inchangé et désactivé : 15 % HT standard, 10 % HT promotionnel, TVA de 20 % sur la seule commission ; régime en attente de la confirmation écrite du comptable |

### Informations juridiques manquantes

| Site | Information manquante | Qui | Où elle apparaîtra |
|---|---|---|---|
| Vitrine | Durée de conservation des messages du formulaire (douze mois proposés) et des journaux de l'hébergeur | Fatima ; Devin lit la durée de l'hébergeur | Confidentialité |
| Vitrine | Formalité CNDP : déclaration ou autorisation, numéro | Fatima (CNDP) | Confidentialité |
| Vitrine | Transfert hors du Maroc (hébergement aux États-Unis) : formalité à confirmer | Fatima (CNDP) | Confidentialité |
| Vitrine | Date de mise à jour | Devin, à la mise en ligne | Mentions légales, confidentialité |
| Plateforme | Responsable de la publication : « le gérant de la société » par défaut ; un nom seulement si votre conseil le juge obligatoire. Les informations communes (dénomination, forme, RC, ICE, identifiant fiscal, siège) viennent désormais du fichier de référence unique | Fatima | Mentions légales, CGU, confidentialité |
| Les deux | Capital social et numéro de taxe professionnelle : à inscrire une seule fois dans le fichier de référence | Fatima (statuts ou modèle J, avis de taxe) | Mentions légales des deux sites |
| Les deux | Code postal du siège (le siège lui-même est confirmé : 117, Derb Jdid, Bab Doukkala, Marrakech-Médina, Maroc) | Fatima (modèle J, attestation d'inscription à la taxe professionnelle) | Mentions légales des deux sites, données structurées de la vitrine |
| Plateforme | Téléphone (facultatif) | Fatima | Mentions légales |
| Plateforme | Numéro de la formalité CNDP pour les données de réservation (nom, e-mail, téléphone) et transfert vers l'Allemagne (Hetzner) | Fatima (CNDP) | Confidentialité |
| Plateforme | Régime de TVA et date de validation du comptable | Fatima (comptable) | Paramètres de facturation, factures |
| Plateforme | Accord écrit et droits des photographies de chaque établissement | Fatima (établissements) | Dossier de chaque fiche |
| Plateforme | Service d'envoi des e-mails automatiques, à nommer comme sous-traitant une fois choisi | Fatima (décision) | Confidentialité |
| Les deux | Relecture par un conseil juridique | Fatima | — |

Vos démarches correspondantes : 8, 10 et 12 (vitrine) ; 10, 14, 15, 16 b, 18 et 20 (plateforme) ; elles sont détaillées au § 3.


## 2. Travaux en cours et restant à développer

| Sujet | État | Suite |
|---|---|---|
| Surveillance de 72 heures | **Terminée le 20/12.** Contrôles consignés du 16/12 au 18/12 à 19 h 34 UTC, puis contrôle final le 20/12 à 9 h 27 UTC : aucun nouveau message dans l'ancienne messagerie ; MX, SPF, DKIM, DMARC conformes ; routage cPanel vers Namecheap | Les deux contrôles du 19/12 n'ont pas eu lieu (session interrompue) ; aucun écart constaté avant ni après. Rappel automatique à supprimer |
| Message de `contact@` classé en spam par Gmail | **Cause non établie.** Constaté : SPF, DKIM, DMARC réussis, TLS, adresse `198.54.127.74` absente de 18 listes noires. Non vérifiable d'ici : Spamhaus, Sender Score, réputation interne de Gmail. Hypothèses, sans preuve : contenu du message d'essai, domaine sans historique d'envoi | Démarches 1 et 3 ; comparaison avec les en-têtes de `admin@` ; message à Namecheap si le classement persiste (`docs/delivrabilite.md`) |
| Copie chiffrée de la sauvegarde | Chaîne essayée avec une phrase jetable : chiffrement AES-256, 1 162 messages restaurés et lisibles, original identique, mauvaise phrase refusée. Archive définitive non créée | Démarche 2 |
| Voie d'envoi des e-mails automatiques | Hébergement actuel conservé. Décision après les essais vers Gmail, Outlook, Yahoo et iCloud | § 4 |
| Mot de passe de la fiche de démonstration | Champ sécurisé ouvert ; valeur non reçue | Démarche 7 |
| Espagnol | Rédigé et contrôlé automatiquement par Devin ; aucun texte « Non traduit » ; cohérence avec le français et l'anglais contrôlée (§ 5). Inactif tant qu'il n'est pas relu | Démarche 11 avec le classeur espagnol ; je reporte les corrections |
| Essais de charge | Préparés et lancés une première fois sur une copie locale isolée (§ 5). Mesures de la machine de travail, non du serveur : elles ne donnent pas la capacité réelle | À refaire sur la staging avant le lancement commercial, sur votre accord écrit : `docs/charge/LISEZ-MOI.md` |
| Arabe | **Suspendu** sur votre décision du 17/12 : plus aucun travail en cours. Traductions, affichage de droite à gauche et PDF conservés dans le code | Aucune ; réactivation seulement sur votre demande écrite |
| Photographies privées sur la plateforme de réservation | Les photographies non publiées y sont déjà réservées à l'administrateur et au propriétaire ; les photographies publiées sont publiques par nature | Rien à développer ; à recontrôler sur la staging (liste L5) |
| Rapports DMARC | Deux rapports de Google pour la journée du 16/12, arrivés en boîte de réception de `admin@` selon vous (§ 5). Lu par Devin : n° 5739485701156636762, 2 e-mails, SPF, DKIM (`privateemail`) et DMARC réussis. N° 6947040125508661406, lu par Devin : 1 e-mail parti du serveur de l'hébergement, SPF, DKIM (`default`) et DMARC réussis. Les deux voies d'envoi (messagerie Namecheap et hébergement) sont donc authentifiées chez Google. Il ne dit ni si les e-mails sont arrivés en boîte de réception ou en spam, ni quelle adresse (`contact@`, `admin@`) les a envoyés | Me transmettre les rapports suivants ; essais individuels de `contact@` et `admin@` toujours à faire (démarches 1 et 3). Aucune modification DNS |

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
| 8 | Capital social, numéro de taxe professionnelle, code postal du siège, durée de conservation des messages (douze mois proposés) | Champs vides des mentions légales et de la politique de confidentialité | Me les écrire, d'après vos documents officiels | cette session ; statuts ou modèle J (capital, siège), attestation ou avis de taxe professionnelle | aucun | 1 |
| 9 | Vérifier qu'aucune réservation n'est en cours dans SimplyBook | L'extension sera désactivée | Consulter les réservations à venir | [SimplyBook.me](https://simplybook.me) | aucun | 2 |
| 10 | Formalité CNDP | Loi n° 09-08 : le formulaire recueille nom et e-mail sur un hébergement situé à l'étranger ; y ajouter la question d'un futur service d'envoi d'e-mails hors du Maroc | Déclarer le traitement ; demander si le transfert exige une formalité | [CNDP](https://www.cndp.ma) ; RC, ICE, politique de confidentialité | non connu | 1 |
| 11 | Relecture de l'espagnol | Rédigé par Devin seulement ; condition de son activation | Confier à une personne dont c'est la langue, familière du hammam et du spa, le classeur Excel espagnol (version du 17/12 au soir : 3 373 textes, aucun vide) et les captures d'écran : elle remplit « Correction proposée » et « Statut de validation » ; me renvoyer le fichier, je reporte les corrections. Faire relire aussi le français et l'anglais si vous le souhaitez | trois classeurs joints à la conversation | honoraires de relecture non connus | 1 |
| 12 | Relecture des textes juridiques | Devin n'est pas juriste | Transmettre mentions légales et politique de confidentialité à un conseil | aperçu | honoraires non connus | 2 |
| 13 | Accord écrit de mise en ligne de la vitrine | Aucune modification du site public sans lui | L'écrire ici | cette session | aucun | 1 |

### Nécessaire avant le lancement commercial

| N° | Quoi | Pourquoi | Comment | Où | Coût | Priorité |
|---|---|---|---|---|---|---|
| 14 | Autorisation écrite des six établissements, et confirmation écrite des droits sur leurs photographies | La plateforme refuse maintenant de publier une fiche sans ces deux éléments ; d'ici là, la fiche reste un brouillon privé | Présenter la page propriétaires et la fiche de démonstration, faire signer | auprès de chaque établissement ; modèle d'accord | aucun | 1 |
| 15 | Soins, durées, capacités, tarifs, horaires, photographies avec droits | Contenu des fiches | Les recueillir par écrit | auprès de chaque établissement | aucun | 1 |
| 16 | Conditions commerciales après le premier mois | À communiquer par écrit aux établissements | Les fixer par écrit | — | aucun | 2 |
| 16 b | Confirmation écrite du comptable : régime de la commission (hors taxes + TVA, ou TVA incluse), date de validation, mentions obligatoires des factures | Condition de l'activation de la facturation ; le taux de 20 % seul ne suffit pas | Voir la fiche « Comptable » ci-dessous | votre comptable | honoraires non connus | 1 |
| 17 | Sous-compte de sauvegarde du serveur | Sauvegarde externe et test de restauration | Le créer, me transmettre l'identifiant seul | console Hetzner | non connu ; à lire à l'écran avant validation | 2 |
| 18 | Choix de la voie d'envoi des e-mails automatiques | Éviter des confirmations en spam | Lire la comparaison ; décider après les essais | `docs/envoi-dedie.md` | gratuit au volume de lancement, chez Brevo comme chez Resend | 2 |
| 19 | Essais des e-mails automatiques vers vos adresses Gmail, Outlook, Yahoo, iCloud, et parcours sur votre iPhone | Les essais de Devin sont émulés et sans envoi | Suivre le protocole, après accord de déploiement sur la staging | staging ; `docs/delivrabilite.md`, § 6 | aucun | 1 |
| 20 | Accords écrits : déploiement, essais réels, publication de chaque fiche ; accord distinct pour commissions et facturation | Chaque étape est verrouillée | Un accord par étape | cette session | aucun | 1 |

### Fiches détaillées : CNDP, comptable, accords des établissements, OMPIC

Je n'ai pas vérifié en ligne, pour cette mise à jour, les tarifs ni les formulaires de la CNDP ; ce qui est marqué « non connu » est à lire sur le site officiel ou à demander à l'organisme.

**CNDP — démarche 10 (avant la publication de la vitrine, puis avant le lancement commercial pour la plateforme)**

- **Ce que vous faites** : déclarer les traitements de données de la société et demander si l'hébergement à l'étranger exige une formalité de transfert. Deux traitements : formulaire de contact de la vitrine (nom, e-mail, message ; hébergement Namecheap, États-Unis) ; réservations de la plateforme (nom, e-mail, téléphone ; hébergement Hetzner, Allemagne).
- **Documents et informations** : dénomination, RC 96347, ICE, identifiant fiscal, siège ; identité et qualité du représentant légal ; finalité de chaque traitement, données recueillies, destinataires, durée de conservation, pays d'hébergement ; texte des politiques de confidentialité.
- **Où les trouver** : modèle J et statuts ; politiques de confidentialité de l'aperçu ; tableau « Informations juridiques manquantes » ci-dessus.
- **Lien officiel** : [CNDP](https://www.cndp.ma).
- **Coût** : non connu ; à lire sur le site de la CNDP avant validation.
- **Étapes** : 1. fixer les durées de conservation (démarche 8) ; 2. remplir la déclaration de la vitrine ; 3. demander par écrit si le transfert hors du Maroc exige une autorisation ; 4. conserver le récépissé et me transmettre le numéro, que j'inscris dans la politique de confidentialité ; 5. même démarche pour la plateforme avant le lancement commercial.
- **Priorité** : 1 avant la publication de la vitrine (formulaire de contact) ; 1 avant le lancement commercial (réservations).

**Comptable — démarche 16 b (avant le lancement commercial ; sans effet sur la publication de la vitrine)**

- **Ce que vous faites** : obtenir une confirmation écrite, datée et signée.
- **Questions à poser** : 1. la commission de 15 % (10 % en promotion) s'entend-elle hors taxes, la TVA de 20 % s'y ajoutant ; 2. la TVA porte-t-elle bien sur la seule commission, et non sur le prix payé par le client à l'établissement ; 3. mentions obligatoires et numérotation des factures, avoirs et reçus ; 4. date d'effet ; 5. traitement du premier mois sans commission.
- **Documents à lui remettre** : spécimen de facture et tableau des quatre cas de calcul (§ 1) ; RC, ICE, identifiant fiscal, attestation de taxe professionnelle.
- **Où les trouver** : fichiers joints à la conversation ; vos documents de société.
- **Lien officiel** : [Direction générale des impôts](https://www.tax.gov.ma).
- **Coût** : honoraires non connus.
- **Étapes** : 1. lui envoyer les documents ; 2. recevoir sa réponse écrite ; 3. me l'écrire ici avec la date ; 4. je règle le régime sur la copie de test et vous présente une facture d'essai ; 5. activation seulement sur votre accord écrit distinct.
- **Priorité** : 1 avant le lancement commercial.

**Accords des établissements — démarches 14 et 15 (avant le lancement commercial)**

- **Ce que vous faites** : faire signer à chacun des six établissements l'autorisation de publication et la confirmation des droits sur les photographies.
- **Documents et informations** : modèle d'accord ; nom et qualité du signataire, dénomination et identifiants de l'établissement ; liste des soins, durées, capacités, tarifs, horaires ; pour chaque photographie, qui en détient les droits et l'autorisation d'usage.
- **Où les trouver** : auprès du gérant de chaque établissement ; modèle d'accord et page propriétaires de l'aperçu.
- **Lien officiel** : aucun (contrat privé).
- **Coût** : aucun.
- **Étapes** : 1. présenter la fiche de démonstration ; 2. recueillir les informations par écrit ; 3. faire signer et dater ; 4. me transmettre la date et la référence de chaque accord, et la confirmation des droits ; 5. je les inscris sur la fiche, qui reste en brouillon privé ; 6. publication fiche par fiche sur votre accord écrit.
- **Priorité** : sans effet sur la publication de la vitrine ; 1 avant le lancement commercial.

**OMPIC — démarches 23 à 28 (calendrier propre)**

- **Ce que vous faites** : recherches d'antériorité, question sur la classe 44, création du compte, saisie, validation et paiement des deux demandes (marque verbale et logo). Vous seule déposez et payez.
- **Documents et informations** : modèle J récent (dénomination, siège, représentant) ; les deux dossiers préparés ; logo aux formats demandés ; attestation de création et de cession du logo signée ; libellés des classes.
- **Où les trouver** : dossier `docs/marque/` (guide pas à pas, dossiers 1 et 2, attestation) ; modèle J auprès du registre du commerce ou de [DirectInfo](https://www.directinfo.ma).
- **Liens officiels** : [recherche de marques OMPIC](http://search.ompic.ma/web/pages/rechercheMarque.do) · [base de l'OMPI](https://branddb.wipo.int/en/similarlogo) · [portail de dépôt](https://edemarche.directompic.ma/ms/) · [tarifs](https://www.ompic.ma/fr/marques/tarifs).
- **Coût** : 3 500 ou 5 218 MAD TTC pour les deux demandes ; 3 000 ou 4 474 MAD sans la classe 44 ; coût du modèle J non connu.
- **Étapes** : démarches 23 à 28, dans l'ordre.
- **Priorité** : indépendante de la vitrine ; à engager avant le lancement commercial pour protéger le nom.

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
| Fusion de la PR #90 | Code et documentation seulement, sans déploiement | en attente de votre validation finale ; PR #91 (sécurité) fusionnée le 17/12 sur votre autorisation, sans déploiement |
| Activation de l'espagnol (parcours client, espaces partenaire et administrateur) | Rend cette langue sélectionnable | après la démarche 11 |
| Réactivation de l'arabe | Remet l'arabe dans les sélecteurs et rouvre ses adresses | non prévue ; seulement sur votre demande écrite, après relecture |
| Passage des six fiches de la staging en brouillon, sans déploiement | Staging seulement. **Procédure** : dans l'administration, ouvrir chaque fiche, « Modifier », statut « Brouillon », enregistrer (ce réglage existe dans la version installée ; il n'envoie aucun e-mail et ne supprime ni fiche ni photographie). **Sauvegarde** : avant, export de la base de la staging et relevé du statut et de la date de publication des six fiches. **Retour arrière** : remettre le statut « Publié » sur les six fiches, ou restaurer l'export. Vous pouvez aussi le faire vous-même depuis l'administration | en attente de votre accord écrit ; procédure non essayée sur la staging |
| Activation du mot de passe de la fiche de démonstration | Copie de test d'abord ; site public à la mise en ligne | après la démarche 7 |
| Enregistrement TXT de Google Postmaster Tools | Un ajout DNS | après la démarche 29 |
| Sous-domaine d'envoi `envoi.hammamluxury.com` et compte Brevo ou Resend | Deux à quatre ajouts DNS sous `envoi.` ; compte gratuit créé par vous | après la démarche 18 |
| Durcissement de DMARC (`quarantine`, puis `reject`) | Une modification DNS, après deux à quatre semaines de rapports sans anomalie | plus tard |
| Essai de charge sur la staging | Staging seulement ; données fictives créées puis supprimées ; aucun e-mail | à demander avant le lancement commercial (liste L21) |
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
| Contrôle du 17/12 à 7 h 34 UTC | `admin@` 5 050 848 / 1797206768 et `no-reply@` 2 784 609 / 1797331552, identiques à la référence ; routage `remote` ; MX, SPF, DMARC et les deux clés DKIM inchangés chez Cloudflare (1.1.1.1) et Google (8.8.8.8) |
| Contrôle du 17/12 à 19 h 34 UTC | `admin@` 5 050 848 / 1797206768 et `no-reply@` 2 784 609 / 1797331552, identiques à la référence ; routage `remote` ; MX, SPF, DMARC et les deux clés DKIM inchangés chez Cloudflare (1.1.1.1) et Google (8.8.8.8) |
| Contrôle du 18/12 à 7 h 34 UTC | `admin@` 5 050 848 / 1797206768 et `no-reply@` 2 784 609 / 1797331552, identiques à la référence ; routage `remote` ; MX, SPF, DMARC et les deux clés DKIM inchangés chez Cloudflare (1.1.1.1) et Google (8.8.8.8) |
| Contrôle du 18/12 à 19 h 34 UTC | `admin@` 5 050 848 / 1797206768 et `no-reply@` 2 784 609 / 1797331552, identiques à la référence ; routage `remote` ; MX, SPF, DMARC et les deux clés DKIM inchangés chez Cloudflare (1.1.1.1) et Google (8.8.8.8) |
| Contrôle final du 20/12 à 9 h 27 UTC | Les contrôles du 19/12 (7 h 30 et 13 h 30 UTC) n'ont pas eu lieu : session interrompue du 18/12 au soir au 20/12 au matin (quota d'utilisation). Contrôle final fait à la reprise : `admin@` 5 050 848 / 1797206768 et `no-reply@` 2 784 609 / 1797331552, identiques à la référence, donc aucun message arrivé dans l'ancienne messagerie depuis le relevé ; routage `remote` ; MX, SPF, DMARC et les deux clés DKIM inchangés chez Cloudflare (1.1.1.1) et Google (8.8.8.8). Le script `surveillance.sh` est désormais arrêté par la page de vérification anti-robot de la connexion cPanel ; le relevé a été fait par le navigateur, en lecture seule. Empreinte SHA-256 de la sauvegarde des messages recalculée, identique |
| Sauvegarde des messages | Empreinte SHA-256 de l'archive recalculée, identique à `SHA256-messagerie.txt` (`737a8838…e45c6e`) ; 1 162 fichiers de messages dans l'archive |
| Restauration sans Devin | Format ouvert : archive OpenPGP (GnuPG, gratuit, Windows, Mac, Linux), messages au format `.eml` lisibles par tout logiciel de messagerie ; notice jointe à l'archive ; essai complet réussi avec une phrase jetable |
| Adresse `198.54.127.74` | Nom `out-zbxj-a74.jellyfish.systems` dans les deux sens ; couverte par le SPF ; absente de 18 listes noires ; 460 adresses du même parc : 1 listée sur 1 liste |
| Suivi des rejets | Trois tests automatiques : point de retour fermé sans secret ; signature fausse ou trop ancienne refusée ; rejet → notification « rejetée », une seule alerte, pas de renvoi ; jeton exigé pour Brevo |
| Réservation consultable sans e-mail | Test automatique : après un rejet, la page de suivi répond et affiche la référence |
| Mot de passe de la fiche de démonstration (copie de test, mot de passe jetable, retiré ensuite) | Quatre langues : contenu masqué, formulaire affiché ; mauvais mot de passe refusé ; bon mot de passe : fiche visible dans les quatre langues ; contenu absent de l'interface de données, du plan du site et de la recherche interne (qui révélait jusqu'ici l'adresse de la fiche : corrigé) ; en-tête de non-indexation présent ; iPhone 13 et ordinateur émulés : aucun débordement |
| Tests automatiques | 546 réussis |
| Remise incertaine, renvoi, plafonds (17/12) | Tests automatiques : panne pendant l'envoi → « remise incertaine », aucun renvoi ; renvoi après décision de l'administrateur, nouvel identifiant ; seconde autorisation refusée ; e-mail rejeté non renvoyable ; une alerte par seuil à 80, 90 et 100 % ; invitation à l'avis différée à 90 %, confirmation de réservation envoyée |
| Photographies privées et invitations (copie de test, 17/12) | Sans accès : photographie, document confidentiel, chemin direct, tentative de remontée de dossier, cookie inventé → refus (404), sans cache. Invité valide : photographie de la fiche servie (200), document confidentiel refusé. Après révocation, même appareil : refus. Code absent de la base (empreinte seule) et du journal du serveur de test |
| Aperçus (17/12) | 348 captures, toutes en réponse 200, sans débordement horizontal ni erreur de script ; arabe de droite à gauche sur toutes les pages. Machine de travail uniquement |
| Retrouver ma réservation (17/12) | Quatre tests automatiques : réponse identique adresse connue ou inconnue, sans référence, nom, téléphone ni établissement ; envoi à la seule adresse enregistrée ; lien révoqué ignoré ; limites par adresse, par connexion et globale ; champ piège ; en-tête de non-indexation |
| Rejets sans identifiant fiable (17/12) | Tests automatiques : rejet sans identifiant ou ambigu → « à vérifier », aucune réservation marquée ; envoi interrompu → pas de second envoi |
| Liens personnels de la fiche (copie de test, 17/12) | Lien valide : fiche visible, adresse nettoyée ; lien révoqué, expiré ou inventé : fiche fermée ; ni mot de passe ni invitation : fermée ; interface de données et recherche : contenu absent ; en-têtes « private, no-store » |
| Espagnol et arabe des espaces (17/12) | 14 catalogues comparés au français : mêmes textes, mêmes variables, six formes de pluriel en arabe, aucune phrase restée en anglais (11 529 contrôles) ; toutes les pages des deux espaces rendues en espagnol et en arabe, sens de lecture correct, aucun texte brut ni français résiduel (58 766 contrôles) |
| Identifiant unique et administration (17/12) | Trois tests automatiques ajoutés : le rejet du premier de deux e-mails vers la même adresse ne marque pas le second ; l'e-mail envoyé porte l'identifiant dans ses en-têtes ; le compteur de l'administration apparaît au rejet et disparaît une fois « traité » |
| Fiche de démonstration, accès (17/12) | Essais détaillés : `docs/ancien-site/10-fiche-demonstration-acces.md`, § 2 |
| Garde-fous d'environnement (17/12) | Script lancé sur la référence, avec une autre base ou sans marqueur : refusé avant même le chargement de WordPress (code de sortie 2) ; sur la copie de test : exécuté. Écriture d'un fichier et modification de la base de la référence : refusées par le système |
| Numéro de téléphone personnel | Aucun numéro dans le code, les pages, les e-mails ni la documentation ; la consigne de signature mentionnait « téléphone » : corrigée |
| Traductions complétées (17/12) | Classeurs régénérés : 3 365 textes par langue, sept colonnes, aucune traduction vide ni « Non traduit ». Pages FAQ, CGU, mentions légales et confidentialité affichées en espagnol et en arabe sur la copie locale (code 200), mentions « à compléter » et durée de conservation dans la langue de la page |
| Cohérence des quatre langues (17/12) | Contrôle sur tous les textes : mêmes identifiants, mêmes variables, mêmes formes de pluriel, mêmes balises dans les quatre langues ; aucun texte espagnol ou arabe resté en français. Corrigé : une phrase française dans un e-mail anglais, « Establishment » aligné sur « Venue » en anglais, trois variantes arabes de « suivi » unifiées, durée de conservation et mentions manquantes qui s'affichaient en français en espagnol et en arabe. Test automatique ajouté ; 548 tests réussis |
| Essais de charge (17/12, copie locale isolée) | Base séparée `hl_charge`, serveur local, aucun e-mail. 6, 20, 50, 100 puis 300 établissements fictifs (9 021 réservations) ; 5 puis 20 visiteurs simultanés pendant 30 secondes : aucune erreur à aucun palier ; page d'accueil, fiche et page de réservation stables de 6 à 300 établissements ; recherche plus lente à partir de 50 (médiane 0,13 → 0,26 s à 5 visiteurs), stable ensuite. Douze demandes simultanées sur un créneau de trois places : trois acceptées, neuf refusées, à chaque palier. La commande refuse toute base dont le nom ne finit pas par `_charge` (test automatique) |
| Rapport DMARC de Google (reçu le 17/12) | Période : 16/12 de 0 h à 23 h 59 UTC ; rapport n° 5739485701156636762. Politique lue par Google : `p=none`. 2 e-mails : un depuis `198.54.127.74`, un depuis `198.54.127.82` (`out-zbxj-a74` et `out-zbxj-a82.jellyfish.systems`, serveurs de Namecheap). Pour les deux : SPF réussi, DKIM réussi avec la signature `privateemail`, DMARC réussi, aucune mesure appliquée. Les deux fichiers transmis sont le même rapport (même numéro, même empreinte SHA-256 `17b7f577…33fce9`) : ce fichier porte sur 2 e-mails. Copie conservée avec son empreinte sur la machine de travail |
| Second rapport DMARC de Google (fichier reçu et lu le 17/12) | Période : 16/12 de 0 h à 23 h 59 UTC ; rapport n° 6947040125508661406 ; empreinte SHA-256 de l'archive `3e9a5e16…2c7c10`. 1 e-mail envoyé depuis `162.0.217.22` (`server308-1.web-hosting.com`, le serveur de l'hébergement du site, et non la messagerie Namecheap) : SPF réussi, DKIM réussi avec la signature `default`, DMARC réussi, aucune mesure appliquée. Total des deux rapports : 3 e-mails, tous conformes. Les deux rapports sont arrivés en boîte de réception, non en spam (constat de votre part). Copies conservées avec leurs empreintes |

Sauvegardes conservées sur la machine de travail : zone DNS avant bascule, réglages cPanel, archive des 1 162 messages, sauvegardes du site WordPress d'origine, avec leurs empreintes.

| **Vérifications finales en trois langues (17/12 au soir)** | Machine de travail uniquement ; aucun site réel touché |
| Suite de tests complète | 556 tests réussis, aucun échec : réservation, calendriers et capacités, réservations simultanées sans surréservation, états d'une réservation, notifications (sans envoi), commissions, factures, avoirs, reçus, remboursements, droits d'accès des trois espaces, garde contre les données de démonstration en production |
| Avis de sécurité | Outil d'audit des composants après le rapprochement des PR #91 et #90 : aucun avis |
| Arabe suspendu | `/ar` et ses sous-adresses → français ; navigateur réglé en arabe → français ; serveur de test réglé pour proposer l'arabe (`fr,en,es,ar`) : l'arabe reste refusé ; aucune lettre arabe ni lien de langue arabe sur les 210 adresses de la plateforme et les 24 pages de la vitrine parcourues ; e-mail et PDF demandés en arabe rendus en français (test) |
| Plateforme : parcours des pages publiques | 210 adresses suivies de lien en lien en français, anglais et espagnol : toutes en réponse 200, aucun lien cassé, aucune image manquante, aucune erreur de script, aucun débordement, un titre principal par page, description présente (sauf trois pages de connexion partenaire), liens de langue fr / en / es. Temps de chargement local : 0,19 s en moyenne, 0,44 s au plus. 60 pages reprises en émulation Android (Chrome) et iPhone (moteur de Safari) : aucun défaut |
| Plateforme : aperçus | 504 captures (3 langues × ordinateur, tablette, téléphone × 56 écrans : parcours client de la recherche au suivi, espaces partenaire et administrateur, calendriers, e-mails, écrans financiers) : aucune erreur ni débordement |
| Vitrine (copie de test) | 24 pages (8 par langue) × ordinateur, tablette, Android, iPhone = 96 contrôles : réponse 200, aucune image manquante, aucune erreur de script, aucun débordement, un titre principal et une description par page, tous les champs de formulaire étiquetés, menu de téléphone ouvert sur les deux appareils, 48 liens internes valides. Chargement local : 0,43 s en moyenne. 72 captures |
| Défauts trouvés pendant ces contrôles et corrigés | Plateforme : les champs « Où ? » et « Quoi ? » de la recherche n'étaient pas reliés à leur libellé pour les lecteurs d'écran. Copie de test de la vitrine : après la dernière régénération, le menu pointait vers l'autre copie locale (défaut de ma copie de test, sans effet sur un site réel) ; script corrigé |
| Données fictives | Le chargement des données de démonstration est refusé en production par le code ; une commande quotidienne y signale tout compte ou établissement de démonstration (testé). Non contrôlé sur la production elle-même pendant cette phase (aucune intervention autorisée) |
| Classeurs | Trois classeurs (français, anglais, espagnol), 3 373 textes chacun, aucune traduction vide, aucune lettre arabe |
| Staging (lecture seule) | Six fiches toujours « publiées » ; le réglage « Brouillon » existe dans la fiche de l'administration de la version installée ; rien modifié |

## 6. Limites connues

- Cause du classement en spam : non établie (§ 2).
- Contrôles d'affichage sur appareils émulés, pas réels (Android et iPhone compris) ; temps de chargement mesurés sur la machine de travail, pas sur un serveur réel.
- Référencement : la plateforme n'a pas de plan du site (sitemap) ; non ajouté, puisque vous ne souhaitez plus de nouvelle fonctionnalité.
- Délivrabilité : aucun e-mail réel envoyé pendant cette phase ; seuls les enregistrements DNS et le rendu des e-mails sont contrôlés.
- Photographies : décors seulement ; images verticales légèrement agrandies sur les écrans de téléphone à très haute densité ; les cartes de la liste de recherche des fiches fictives ne portent pas la mention d'illustration (environnements de test uniquement).
- Espagnol : complet, rédigé par Devin, non relu par une personne dont c'est la langue ; inactif jusqu'à la démarche 11. Arabe : suspendu, conservé dans le code, non relu.
- Photographies privées : protection essayée sur la copie de test seulement ; sur l'hébergement public, le dossier privé devra être créé hors du site à la mise en ligne. Les photographies d'illustration actuelles de la fiche restent dans la médiathèque publique.
- Plafonds d'envoi : à 100 %, la plateforme alerte mais ne bloque pas elle-même les e-mails de réservation ; le comportement du service d'envoi au plafond n'est pas essayé. Essais de charge : faits sur la machine de travail seulement (deux processeurs, serveur de développement) ; ils montrent l'absence d'erreur et de surréservation, pas la capacité du serveur réel.
- Retrouver ma réservation : non essayé avec un envoi réel.
- Suivi des rejets : non essayé avec un vrai service ; le renvoi de l'identifiant par Resend en SMTP n'est pas vérifié ; e-mails de facturation non rapprochés.
- Mot de passe commun de la fiche de démonstration : le changer retire l'accès à tous ceux qui l'utilisent (les liens personnels ne sont pas touchés). La limitation des essais compte par adresse de connexion.
- Estimation des coûts d'envoi : fondée sur deux hypothèses de fréquentation, pas sur des chiffres réels.
- Corrections d'hébergement de la vitrine (HSTS, cache, fichiers inutiles) : à la mise en ligne, sur accord.
- Incident du 16/12 sans effet hors de la machine de travail : en préparant le mot de passe, le script de refonte a été lancé par erreur sur la copie locale du site d'origine (celle qui sert de référence « avant »). Elle a été rétablie à partir de la sauvegarde d'origine, dont l'empreinte est conforme ; l'état intermédiaire est conservé.

## 7. Contrôles du 20/12/2026 et préparation de la suite

### Contrôles et opérations du 20/12

| Sujet | Résultat |
|---|---|
| Messagerie, contrôle final (9 h 27 UTC) | Anciennes boîtes `admin@` et `no-reply@` identiques à la référence ; routage `remote` ; MX, SPF, DKIM (`privateemail`, `default`), DMARC identiques chez 1.1.1.1 et 8.8.8.8 ; sauvegarde présente, empreinte identique. Contrôles du 19/12 manqués (session interrompue). Rappel de surveillance supprimé |
| Staging : sauvegarde (12 h 48 UTC, sur votre autorisation) | Export de la base dans `/root/backups/v96-brouillon-pre-20261220-124825` : `db.sql.gz` rechargé dans une base jetable puis celle-ci supprimée, `SHA256.txt`, statuts avant et après |
| Staging : six fiches | `published` → `draft` à 12 h 48 min 38 s UTC, dans une transaction, par l'application. 10 fiches et 154 photographies avant comme après ; aucun e-mail déclenché ; aucun déploiement (version `2c9ec4cb` inchangée) |
| Staging : accès public | Pour chacune des six fiches : page en français et en anglais, page de réservation, interface de données : 404 ; photographies n° 225 et 226 : 404 ; aucune occurrence sur l'accueil, la recherche (FR, EN) et la liste de l'interface de données. Sans mot de passe : 401 ; en-tête `noindex, nofollow, noarchive` |
| PR #90 | Contrôles réussis (tests, revue automatique), fusionnée dans `main` (`851cf95`) sur votre autorisation. Tests relancés sur `main` : réussis. Aucun déploiement : le seul traitement automatique du dépôt lance les tests ; aucune entrée de déploiement GitHub ; staging et production inchangées |
| Langues | `HL_LOCALES` absent de la staging et de la production : français et anglais actifs, espagnol inactif jusqu'à votre validation, arabe suspendu |
| Compte Namecheap (lecture seule) | Hébergement Stellar (abonnement « riadmylaya.com », serveur `server308`) : actif, expiration le 15/03/2027. Private Email `hammamluxury.com` (offre Launch) : actif, expiration le 15/12/2027. Private Email `riadmylaya.com` : 25/04/2027. Domaine `hammamluxury.com` : 25/09/2027. Renouvellement automatique coché pour l'hébergement et les deux messageries. Double authentification désactivée ; le navigateur signale que le mot de passe figure dans une fuite de données connue |
| Production : envoi des e-mails (lecture seule, 14 h 12 UTC) | Script de diagnostic déjà installé, sans affichage de secret : `MAIL_MAILER=smtp`, `MAIL_HOST=server308-4.web-hosting.com`, expéditeur `no-reply@hammamluxury.com`, `HL_NOINDEX=true`, environnement `production`, adresse `prod.hammamluxury.com`. **La production envoie donc par l'ancien hébergement**, comme la staging. Port, chiffrement et identifiant non affichés par le script. Rien n'a été modifié |
| Champ sécurisé de la phrase secrète | Rouvert ; archive chiffrée non créée tant que la phrase n'est pas saisie |

### Ce qui dépend encore de l'ancien hébergement (relevé DNS du 20/12)

| Élément | Dépendance |
|---|---|
| Site public `hammamluxury.com` et `www` | Pointent vers `162.0.217.25` (ancien site WordPress) |
| E-mails automatiques de la plateforme | Production et staging envoient par `server308-4.web-hosting.com` avec la boîte `no-reply@` de cPanel |
| Authentification des e-mails | SPF : `include:spf.web-hosting.com` ; DKIM `default` (clé de cPanel) ; SPF propre à `staging.hammamluxury.com` |
| Anciennes boîtes cPanel | `admin@` et `no-reply@` : 1 162 messages, routage `remote` |
| Adresses techniques | `mail`, `webmail`, `cpanel`, `whm`, `webdisk`, `cpcontacts`, `cpcalendars`, `autoconfig`, `autodiscover`, `ftp`, enregistrements SRV d'agenda et de contacts |
| Déjà indépendant | Réception de `contact@` et `admin@` (Private Email), DNS (Cloudflare), plateforme (`prod.` et `staging.` chez Hetzner) |

L'hébergement Stellar porte aussi riadmylaya.com et riadbilkis.com sous le même compte cPanel.

### Stratégie d'indépendance (rien n'est exécuté ; chaque étape sur votre autorisation écrite)

Règle de protection de Riad Mylaya et de Riad Bilkis : aucune action au niveau du compte cPanel (ni résiliation, ni changement de version de PHP, ni réglage global de messagerie, ni certificat) ; uniquement des actions limitées au domaine `hammamluxury.com` ; l'abonnement Stellar est conservé ; contrôle des deux sites et de leur messagerie avant et après chaque étape.

| Étape | Action | Modifie | Retour arrière |
|---|---|---|---|
| 1 | Archive chiffrée des 1 162 messages, restauration vérifiée, copie chez vous | Rien | — |
| 2 | Choix de la voie d'envoi des e-mails automatiques : boîte `no-reply@` chez Private Email (`mail.privateemail.com`), ou service d'envoi dédié (`docs/envoi-dedie.md`). Selon l'offre, la première peut demander une boîte supplémentaire : coût à vérifier avant toute décision | Rien | — |
| 3 | Essai de la nouvelle voie sur la staging : réglages d'envoi, enregistrements DKIM et SPF ajoutés sans retirer les anciens, envois d'essai vers vos adresses | Staging, DNS (ajouts) | Remettre les anciens réglages ; retirer les ajouts |
| 4 | Même réglage sur la production | Production | Remettre les anciens réglages (conservés) |
| 5 | Vitrine : installation de la nouvelle vitrine sur son hébergement définitif (à décider), puis bascule de `hammamluxury.com` et `www` | Nouvel hébergement, DNS | Remettre les deux enregistrements vers `162.0.217.25` ; l'ancien site reste en place |
| 6 | Après 30 jours sans envoi par l'ancien hébergement dans les rapports DMARC : retrait de `include:spf.web-hosting.com`, de la clé DKIM `default`, du SPF de `staging.` et des adresses techniques | DNS | Sauvegarde de la zone du 20/12 à réimporter |
| 7 | En dernier : retrait du domaine `hammamluxury.com` du compte cPanel (anciennes boîtes et ancien site), après une nouvelle sauvegarde complète | cPanel, domaine `hammamluxury.com` seul | Restauration de la sauvegarde ; domaine rajouté au compte |

### Sécuriser le compte Namecheap

1. Ouvrir [namecheap.com](https://www.namecheap.com), se connecter, puis **Profile → Security**.
2. **Password → Change** : choisir un mot de passe long, utilisé nulle part ailleurs. Ne pas le transmettre à Devin.
3. **Two-Factor Authentication → Manage** : choisir l'application d'authentification (TOTP), scanner le code avec votre téléphone, saisir le code à six chiffres.
4. Enregistrer les codes de secours proposés, sur papier, hors du téléphone.
5. Vérifier dans **Profile → Info** que l'adresse e-mail et le téléphone de récupération sont les vôtres.
6. Se déconnecter, se reconnecter et confirmer que le code est demandé.
7. Dans les réglages de Devin, supprimer le secret `NAMECHEAP_PASSWORD` ; l'ancien mot de passe devient de toute façon inutilisable.

Accès délégué et limité pour Devin :
- Le compte Namecheap n'est plus nécessaire à Devin : il n'a servi le 20/12 qu'à lire les dates d'expiration, que vous pouvez relever vous-même (**Dashboard**).
- DNS : jeton Cloudflare limité à la zone `hammamluxury.com` (déjà en place).
- Ancien hébergement : accès cPanel distinct du compte Namecheap (déjà en place). Après la sécurisation, changer aussi le mot de passe cPanel et transmettre le nouveau par le champ sécurisé seulement si une intervention est autorisée ; un jeton d'interface cPanel (**Security → Manage API Tokens**) peut le remplacer et se révoque à tout moment.
- Namecheap propose un partage d'accès par domaine (**Domain List → Manage → Sharing & Transfer**) ; il concerne les noms de domaine, je n'ai pas vérifié qu'il couvre l'hébergement et Private Email.

### Spam Gmail : plan et essais à faire vous-même

Constat du 16/12 : un message de `contact@` vers Gmail est arrivé en spam, un message de `admin@` en boîte de réception ; SPF, DKIM et DMARC réussis dans les deux rapports de Google. Cause non établie. Aucun envoi n'est fait par Devin.

| N° | Qui | Action | Ce que cela apprend |
|---|---|---|---|
| 1 | Vous | Dans Gmail, ouvrir le message classé en spam, menu ⋮ → « Afficher l'original », m'en transmettre le texte complet | Le résultat SPF, DKIM, DMARC vu par Gmail et le serveur d'envoi réel |
| 2 | Vous | Sur ce message : « Non-spam », ajouter `contact@` aux contacts, y répondre | Signal de confiance pour Gmail |
| 3 | Vous | Envoyer depuis `contact@` puis depuis `admin@` le même message court (objet clair, trois phrases, signature de la société, sans lien, sans image, sans le mot « test ») vers deux adresses Gmail différentes | Si le classement tient à l'adresse `contact@` ou au contenu |
| 4 | Vous | Même message vers Outlook, Yahoo et iCloud ; noter pour chacun boîte de réception ou spam | Si le problème est propre à Gmail |
| 5 | Devin | Comparer les en-têtes de 1 et 3, lire les rapports DMARC suivants | Cause probable |
| 6 | Vous, sur autorisation DNS | Inscrire le domaine dans [Google Postmaster Tools](https://postmaster.google.com) (un enregistrement TXT de vérification) | La réputation du domaine vue par Gmail |
| 7 | Vous | Si le spam persiste après 1 à 4 : envoyer à Namecheap le message préparé (`docs/delivrabilite.md`, § 3) avec les en-têtes | Vérification de l'adresse d'envoi par l'hébergeur |
| 8 | Devin, sur autorisation | Après l'étape 6 de la stratégie d'indépendance : SPF réduit à Private Email ; après quatre semaines de rapports DMARC sans échec : passage progressif de `p=none` à `p=quarantine` | Authentification plus stricte, meilleure réputation |
| 9 | Vous (décision) | Si les e-mails automatiques arrivent eux aussi en spam : service d'envoi dédié (`docs/envoi-dedie.md`) | Voie d'envoi à réputation établie |

Tableau à me renvoyer pour les essais 3 et 4 : expéditeur, destinataire (service), heure, boîte de réception ou spam.

### Tâches restantes avant le lancement officiel

Priorité : 1 bloquant, 2 nécessaire, 3 utile.

| N° | Tâche | Priorité | Votre intervention |
|---|---|---|---|
| 1 | Sécuriser le compte Namecheap (mot de passe, double authentification) | 1 | Oui : procédure ci-dessus |
| 2 | Phrase secrète, archive chiffrée, restauration vérifiée, copie sur deux supports | 1 | Oui : saisir la phrase, télécharger, ranger |
| 3 | Spam Gmail : essais 1 à 4, puis décision | 1 | Oui |
| 4 | Accords écrits des six établissements et droits des photographies ; enregistrement dans chaque fiche | 1 | Oui : obtenir les accords |
| 5 | Confirmation écrite du comptable : régime de la commission, facturation, date | 1 | Oui |
| 6 | Informations juridiques : code postal, capital social, taxe professionnelle, durées de conservation | 1 | Oui |
| 7 | CNDP : formalités de protection des données | 1 | Oui (fiche du § 3) |
| 8 | Voie d'envoi des e-mails automatiques et indépendance de l'ancien hébergement (étapes 2 à 4) | 1 | Décision et autorisations écrites |
| 9 | Déploiement de `main` sur la staging puis recette complète (réservation, e-mails reçus, expirations) | 1 | Autorisation écrite ; essais avec vos adresses |
| 10 | Essais sur un vrai téléphone Android et un vrai iPhone | 2 | Oui |
| 11 | Relecture de l'espagnol puis activation | 2 | Oui : relecture et validation écrite |
| 12 | Sauvegarde externe de la production et test de restauration isolé | 1 | Autorisation ; identifiant du sous-compte de stockage |
| 13 | Production : redémarrage en attente (mises à jour du système), rotation du journal de surveillance | 2 | Autorisation écrite |
| 14 | Accès de Devin à la production : la clé temporaire expire le 21/12 | 2 | Décision : renouveler ou non |
| 15 | Vitrine : publication sur son hébergement définitif, bascule du domaine (étape 5) | 1 | Décision et autorisation DNS |
| 16 | Déploiement de `main` en production, six fiches publiées une à une après accord | 1 | Autorisation écrite distincte |
| 17 | Activation des réservations réelles, puis des commissions et de la facturation | 1 | Autorisations écrites distinctes |
| 18 | Dépôt de marque OMPIC | 2 | Oui (calendrier propre) |
| 19 | Essais de charge sur la staging | 3 | Autorisation |
| 20 | Nettoyage DNS et retrait du domaine de l'ancien hébergement (étapes 6 et 7) | 3 | Autorisation, après le lancement |
