# HammamLuxury — envoi dédié des e-mails automatiques (préparé le 16/12/2026, complété le 17/12/2026, non activé)

Rien n'est souscrit, aucun enregistrement DNS n'est créé, aucun e-mail n'est envoyé. Ce document prépare une décision ; l'activation demande un accord écrit de Fatima à chaque étape (§ 6). Tarifs et conditions relevés sur les sites des éditeurs le 16/12/2026, à revérifier avant tout choix.

## 1. Pourquoi séparer la correspondance et les e-mails automatiques

| | Correspondance | E-mails automatiques |
|---|---|---|
| Adresses | `contact@`, `admin@` | `no-reply@` (expéditeur), réponses vers `contact@` |
| Service | Namecheap Private Email | aujourd'hui : hébergement mutualisé ; proposé : service transactionnel |
| Volume | quelques messages par jour, écrits à la main | plusieurs e-mails par réservation, envoyés par la plateforme |
| Risque | un message classé en spam gêne une conversation | une confirmation en spam ou rejetée, et le client ne sait pas que sa réservation est acceptée |

Avec un sous-domaine d'envoi, la réputation des e-mails automatiques est distincte de celle de `hammamluxury.com` : un incident sur l'un ne dégrade pas l'autre. Les enregistrements du sous-domaine s'ajoutent sans toucher aux MX, au SPF (9 résolutions sur 10, donc sans marge) ni au DKIM du domaine principal. Namecheap Private Email reste réservé à la correspondance ; le mot de passe d'une vraie boîte n'est pas stocké sur le serveur.

## 2. Brevo et Resend

| Critère | [Brevo](https://www.brevo.com/pricing/) | [Resend](https://resend.com/pricing) |
|---|---|---|
| Offre gratuite | 300 e-mails par jour, sans carte bancaire ; compte validé par Brevo avant le premier envoi | 3 000 par mois et 100 par jour ; chaque destinataire compte ; au-delà, l'envoi est refusé, non mis en attente |
| Réservations couvertes par jour (environ cinq e-mails par réservation : client et établissement à la demande et à la décision, invitation à l'avis) | environ 60 | environ 20, et 600 par mois |
| Premier palier payant | Starter : 75 MAD par mois (9 $, 7 €) pour 5 000 e-mails par mois, sans limite quotidienne. Vérifié le 17/12/2026 : Brevo ne vend pas d'offre transactionnelle séparée ; les e-mails transactionnels utilisent le quota d'e-mails de l'offre choisie (détail au § 2 bis) | Pro : 20 $ par mois, 50 000 e-mails, sans limite quotidienne ; au-delà 0,90 $ les 1 000 |
| Palier suivant | Starter 10 000 e-mails : 152 MAD par mois ; 20 000 : 303 MAD (§ 2 bis) | Scale : 90 $ par mois, 100 000 e-mails |
| Coût sur trois ans au volume de lancement (six établissements) | 0 $ tant que le volume reste sous 300 par jour | 0 $ tant que le volume reste sous 100 par jour |
| Coût sur trois ans au-delà | 75 MAD par mois, soit 2 700 MAD (2 430 MAD en paiement annuel) | 20 $ par mois, soit 720 $ |
| Adresses d'envoi | partagées | partagées ; adresse dédiée à 30 $ par mois, réservée à l'offre Scale au-delà de 3 000 e-mails par jour |
| Délivrabilité | non mesurable sans essai ; aucune mesure indépendante vérifiée | idem ; l'éditeur impose un taux de rejet inférieur à 4 %, sous peine de suspension |
| Authentification | DKIM et DMARC sur votre domaine | DKIM, SPF et DMARC sur votre domaine |
| Sécurité | clé SMTP ou clé d'API révocable ; certification ISO 27001:2022 annoncée | clé d'API révocable, limitable à l'envoi ; retours signés |
| Suivi des rejets | retours HTTP protégés par un jeton | retours HTTP signés ; un seul point de retour en offre gratuite (suffisant) ; historique de 30 jours |
| Compatibilité Laravel | par SMTP (`smtp-relay.brevo.com`) : aucun composant à installer | par SMTP (`smtp.resend.com`) : aucun composant ; ou par leur composant officiel Laravel |
| Données | éditeur français, hébergement annoncé dans l'Union européenne, RGPD | éditeur américain ; envoi possible depuis l'Irlande, mais données du compte et journaux stockés aux États-Unis ; clauses contractuelles types |
| Interface | en français | en anglais |
| Évolution | même compte pour d'éventuelles lettres d'information ou SMS plus tard | centré sur le transactionnel ; plus simple, moins large |

**Fiabilité** : aucun des deux n'a pu être évalué autrement que par ses propres déclarations. Leur disponibilité se consulte sur leurs pages d'état ; elle sera à observer pendant les essais.

**Protection des données** : dans les deux cas, l'adresse e-mail et le contenu des confirmations sont confiés à un sous-traitant hors du Maroc. C'est à ajouter à la question posée à la CNDP (démarche 10 du rapport) et à la politique de confidentialité. Je n'ai pas vérifié la position de la CNDP sur un transfert vers la France ou vers les États-Unis.

**Recommandation provisoire** : Brevo en premier examen (plafond gratuit trois fois plus élevé par jour, hébergement européen, interface en français, palier payant moins cher) ; Resend en repli. La décision ne se prend qu'après les essais du § 5 : si les confirmations envoyées par l'hébergement actuel arrivent en boîte de réception chez Gmail, Outlook, Yahoo et iCloud, aucun changement n'est nécessaire au lancement.

## 2 bis. Tarifs de Brevo et estimation selon le nombre d'établissements (relevé du 17/12/2026)

Source : [grille publique de Brevo](https://www.brevo.com/pricing/) et son catalogue lisible par machine (`https://www.brevo.com/pricing.md`, en dirhams). Constat : **il n'existe pas d'offre « transactionnelle » distincte** dans cette grille. Toutes les offres, y compris la gratuite, donnent accès à l'envoi transactionnel (SMTP, API, retours de rejets) ; le prix dépend du nombre d'e-mails par mois. Montants hors taxes éventuelles, non vérifiées.

| Offre | E-mails | Prix par mois | Prix par an (paiement annuel) |
|---|---|---|---|
| Gratuite | 300 par jour | 0 | 0 |
| Starter | 5 000 par mois | 75 MAD | 810 MAD |
| Starter | 10 000 par mois | 152 MAD | 1 642 MAD |
| Starter | 15 000 par mois | 227 MAD | 2 451 MAD |
| Starter | 20 000 par mois | 303 MAD | 3 277 MAD |
| Starter | 40 000 par mois | 445 MAD | 4 799 MAD |
| Starter | 80 000 par mois | 673 MAD | 7 267 MAD |

Le logo Brevo en pied d'e-mail concerne les campagnes créées dans leur éditeur ; son effet sur des e-mails envoyés par SMTP n'a pas été vérifié (à observer aux essais).

**Estimation.** Hypothèse : cinq e-mails par réservation (client et établissement à la demande et à la décision, invitation à l'avis). Le nombre de réservations par établissement n'est pas connu ; deux hypothèses sont chiffrées, à remplacer par les chiffres réels après le premier mois.

| Établissements | Hypothèse basse : 30 réservations par mois chacun | Coût Brevo | Hypothèse haute : 150 réservations par mois chacun | Coût Brevo |
|---|---|---|---|---|
| 6 | 900 e-mails par mois, 30 par jour | 0 | 4 500 par mois, 150 par jour | 0 (un jour de pointe au-delà de 300 retarderait des envois : Starter 75 MAD par sécurité) |
| 20 | 3 000 par mois, 100 par jour | 0 | 15 000 par mois, 500 par jour | 227 MAD |
| 50 | 7 500 par mois, 250 par jour | 152 MAD (la limite gratuite de 300 par jour serait dépassée les jours de pointe) | 37 500 par mois | 445 MAD |
| 100 | 15 000 par mois | 227 MAD | 75 000 par mois | 673 MAD |

Pour comparaison, Resend : gratuit jusqu'à 100 e-mails par jour (6 établissements en hypothèse basse seulement), puis 20 $ par mois jusqu'à 50 000 e-mails, 90 $ jusqu'à 100 000.

## 3. Sous-domaine d'envoi (préparé, non créé)

- Sous-domaine : `envoi.hammamluxury.com`.
- Expéditeur : `no-reply@envoi.hammamluxury.com`, nom affiché « HammamLuxury ».
- Réponses : `contact@hammamluxury.com` (déjà en place dans le code).
- DMARC : celui de `hammamluxury.com` s'applique au sous-domaine ; rien à ajouter.
- Enregistrements : deux à quatre, tous sous `envoi.` (clé DKIM, SPF ou adresse de retour, code de vérification). Leurs valeurs exactes sont propres au compte : le service les affiche à la création du domaine. Je ne les invente pas ici.
- MX, SPF, DKIM et DMARC de `hammamluxury.com` : inchangés.

Réglage de la plateforme le moment venu (fichier `.env` du serveur, aucun changement de code) :

```
MAIL_MAILER=smtp
MAIL_HOST=smtp-relay.brevo.com      # ou smtp.resend.com
MAIL_PORT=587                       # Resend : 465
MAIL_USERNAME=(identifiant SMTP fourni par le service ; Resend : resend)
MAIL_PASSWORD=(clé fournie par le service, saisie par un champ sécurisé)
MAIL_FROM_ADDRESS=no-reply@envoi.hammamluxury.com
MAIL_FROM_NAME=HammamLuxury
HL_MAIL_WEBHOOK_SECRET=(secret des retours, § 4)
```

Retour arrière : remettre les valeurs précédentes de `MAIL_*` ; les enregistrements du sous-domaine peuvent rester sans effet.

## 4. Suivi des messages non distribués

| Situation | Traitement | État |
|---|---|---|
| Le serveur d'envoi refuse le message | Trois essais à une minute d'intervalle, puis relance toutes les 30 minutes, cinq tentatives au plus par destinataire, sans doublon | en place |
| Échec définitif après cinq tentatives | Une alerte à `admin@`, une seule fois par incident ; ligne visible dans l'historique de la réservation | en place |
| File d'envoi arrêtée, e-mails en attente | Indicateur de surveillance du serveur | en place |
| Message accepté par le service puis rejeté par la boîte du destinataire, ou signalé comme spam | Le service prévient la plateforme ; la notification passe à « rejetée », l'historique de la réservation le mentionne, `admin@` reçoit une alerte invitant à joindre la personne par téléphone ; pas de renvoi automatique (un rejet définitif se répéterait) | **ajouté, inactif** : fermé tant que `HL_MAIL_WEBHOOK_SECRET` est vide |
| Quota du service dépassé | Traité comme un refus : relances, puis alerte | en place |

Point de retour : `POST /webhooks/mail/resend` (signature vérifiée, tolérance de cinq minutes) ou `POST /webhooks/mail/brevo` (jeton). Sans secret configuré, il répond « introuvable ».

**Identifiant unique par e-mail (ajouté le 17/12/2026).** Chaque notification de réservation reçoit un identifiant aléatoire propre (`uid`), créé avec elle. Il part dans les en-têtes de l'e-mail (`X-HL-Notification`, et `X-Mailin-custom` que Brevo renvoie tel quel dans ses retours, d'après sa documentation). L'identifiant de message attribué à l'envoi est aussi conservé. Un rejet est rapproché par l'identifiant de la notification, sinon par l'identifiant de message. **Sans l'un de ces deux identifiants, il n'est rattaché à aucune réservation** (règle en vigueur depuis la PR #89 ; le rapprochement par adresse décrit dans une version antérieure de ce document a été retiré) : il est inscrit dans la page « Rejets à vérifier » de l'administration, pour une vérification manuelle.

**Plusieurs e-mails vers la même adresse.** Une réservation envoie au plus un e-mail par événement et par destinataire (contrainte de la base), mais une même adresse en reçoit plusieurs : demande, décision, invitation à l'avis ; un client peut aussi avoir plusieurs réservations ; l'adresse de décision d'un établissement reçoit toutes ses demandes. Risques et réponses :

| Risque | Réponse |
|---|---|
| Rejet attribué au mauvais e-mail | Écarté quand le service renvoie l'identifiant (test automatique : le rejet du premier e-mail ne marque pas le second, plus récent) |
| Même rejet signalé deux fois | Ignoré la seconde fois ; un e-mail déjà « rejeté » n'en fait marquer aucun autre |
| Deux retours simultanés | Enregistrement sous verrou |
| Doublon d'envoi | Impossible par construction : une ligne par réservation, événement et destinataire ; un e-mail « envoyé » n'est jamais renvoyé |
| Adresse d'un établissement en rejet permanent | Chaque demande produit un rejet et une ligne dans l'administration ; les services d'envoi bloquent ensuite eux-mêmes l'adresse (liste de suppression) : à corriger dans la fiche de l'établissement |
| Volume vers une seule adresse (établissement très demandé) | Compte dans le quota quotidien du service ; pas de limite par destinataire relevée chez Brevo |

Non vérifié sans compte : que Resend renvoie bien l'identifiant de message tel qu'envoyé par SMTP ; les e-mails de facturation ne sont pas rapprochés (facturation désactivée).

**Alerte dans l'administration (ajoutée le 17/12/2026).** Nouvelle page « E-mails non distribués » dans le menu de l'administration, avec un compteur rouge tant qu'un rejet ou un échec définitif n'est pas marqué « traité ». Elle ne dépend pas de l'e-mail envoyé à `admin@` : si cette alerte n'arrive pas, le compteur reste visible. « Marquer comme traité » s'utilise une fois la personne jointe par téléphone et s'inscrit dans l'historique de la réservation.

Avec l'hébergement actuel, ce dernier cas n'est pas détectable : les rejets reviennent dans une boîte, sans lien avec la réservation. C'est l'argument principal en faveur d'un service dédié.

## 5. Réservation consultable sans l'e-mail

Vérifié dans le code et par test automatique :

- Après sa demande, le client arrive directement sur la page de suivi de sa réservation ; elle ne dépend pas de l'e-mail.
- Cette page reste accessible par son adresse (lien secret propre à la réservation), y compris quand l'e-mail est rejeté.
- Ajouté : la phrase « Conservez l'adresse de cette page : elle vous permet de suivre votre réservation, même sans l'e-mail », dans les quatre langues, sous la mention des courriers indésirables.
- Si le client ferme la page sans la conserver et ne trouve pas l'e-mail : voir l'étude ci-dessous.
### Retrouver une réservation quand le lien est perdu et l'e-mail non reçu (étude, rien d'activé)

Principe retenu : **aucune information de réservation n'est affichée à partir de données qu'un tiers peut connaître ou deviner** (nom, e-mail, téléphone, date). Le lien de suivi est le seul secret ; toute récupération consiste à remettre un lien à la bonne personne, par un canal qui lui appartient.

| Solution | Fonctionnement | Un tiers peut-il voir la réservation ? | Avis |
|---|---|---|---|
| A. Renvoi du lien par e-mail | Le client saisit son adresse ; réponse identique que l'adresse soit connue ou non ; le lien part uniquement vers l'adresse de la réservation | Non : rien ne s'affiche, et il faut lire la boîte du client. Ne révèle pas si une adresse a réservé | Utile si l'e-mail était en spam ou supprimé ; sans effet si l'adresse a été mal saisie |
| B. Affichage après saisie de la référence, de l'e-mail et du téléphone | La page s'affiche directement | Oui, pour qui connaît ces trois données (proche, personnel d'un établissement, fuite) ; et le client qui a tout perdu n'a pas la référence | **Écartée** |
| C. Assistance | Le client écrit à `contact@` ou appelle l'établissement. L'administration rappelle le numéro enregistré dans la réservation, puis crée un nouveau lien ; l'ancien cesse aussitôt de fonctionner et l'opération est tracée | Non, si le rappel se fait vers le numéro de la réservation et jamais vers un numéro donné par l'appelant | Existe déjà dans l'administration (« nouveau lien de suivi ») ; couvre l'adresse mal saisie |
| D. Code par SMS ou WhatsApp vers le numéro de la réservation | Code à usage unique | Non | Service payant : hors périmètre tant qu'aucune dépense n'est autorisée |

Vérifié dans le code existant : un lien inconnu répond « introuvable » sans distinguer une réservation inexistante ; le lien fait 48 caractères aléatoires ; il expire 30 jours après la prestation ; il peut être révoqué ou remplacé depuis l'administration ; l'espace de l'établissement n'affiche que ses propres réservations.

Recommandation : C dès maintenant (procédure, aucun développement), A à développer avant le lancement commercial, avec limitation à trois demandes par heure et par adresse, réponse toujours identique et aucun envoi tant que l'envoi réel n'est pas autorisé. Votre choix est attendu avant tout développement de A.

## 6. Essais, uniquement sur un environnement isolé

| Étape | Où | Envoi réel | Accord |
|---|---|---|---|
| 1. Tests automatiques (retours simulés, signature, alerte) | machine de travail | non | aucun — fait |
| 2. Parcours complet avec e-mails écrits dans un journal, jamais envoyés | copie locale, base séparée | non | aucun |
| 3. Création du compte chez le service choisi | site du service | non | Fatima, gratuit, sans carte |
| 4. Enregistrements du sous-domaine | Cloudflare | non | accord écrit (DNS) |
| 5. Envois vers quatre adresses de Fatima (Gmail, Outlook, Yahoo, iCloud) | staging, fiches fictives | oui | accord écrit (déploiement et essais) |
| 6. Passage en production | production | oui | accord écrit distinct |

Aucune étape ne touche une réservation réelle : les essais portent sur les fiches fictives de la staging, signalées « Fiche de démonstration », et les réservations d'essai sont supprimées ensuite. Protocole détaillé : `docs/delivrabilite.md`, § 6.


## 7. Remise incertaine, renvoi manuel, plafonds (ajouté le 17/12/2026)

**Remise incertaine.** Si le serveur s'arrête entre le début d'un envoi et sa confirmation, l'e-mail prend l'état « remise incertaine » : il a pu partir ou non. Il n'est jamais renvoyé automatiquement. Il apparaît dans la page « E-mails non distribués » de l'administration, avec le compteur rouge.

**Renvoi manuel.** L'administrateur vérifie d'abord auprès du destinataire, puis peut cliquer « Autoriser un renvoi » (confirmation demandée, avec l'avertissement d'une possible double réception). Règles :

- un seul renvoi manuel par e-mail ; le bouton disparaît ensuite ;
- deux administrateurs qui cliquent en même temps : un seul renvoi part (test automatique) ;
- le renvoi reçoit un nouvel identifiant, pour que ses rejets éventuels ne soient pas confondus avec ceux du premier envoi ;
- la date, l'auteur et l'événement sont inscrits dans l'historique de la réservation ;
- un e-mail définitivement rejeté par le destinataire (adresse inexistante) ne peut pas être renvoyé : il faut corriger l'adresse ; si le service d'envoi signale ce rejet pour un e-mail à remise incertaine, celui-ci devient « rejeté » ;
- un e-mail dépassé n'est pas renvoyable : si un e-mail plus récent existe pour le même destinataire et la même réservation (par exemple une annulation après la confirmation), l'ancien ne peut plus repartir.

**Plafonds d'envoi.** Réglages : `HL_MAIL_QUOTA_WARN_PERCENTS` (80,90,100 par défaut) et `HL_MAIL_QUOTA_RESERVE_PERCENT` (90).

| Seuil | Effet |
|---|---|
| 80 % | Alerte (une seule par seuil et par période), bandeau dans l'administration |
| 90 % | Alerte ; **réserve** : l'invitation à donner un avis est différée et reprise automatiquement ; le renvoi du lien « Retrouver ma réservation » n'est plus envoyé (le client garde la réponse habituelle et l'assistance) ; la marge restante est gardée pour les e-mails de réservation (demande, confirmation, refus, annulation, expiration) |
| 100 % | Alerte « plafond atteint ». La plateforme ne bloque pas elle-même les e-mails de réservation : c'est le service d'envoi qui les refusera au-delà de son plafond ; ils passent alors en échec, visibles dans l'administration. Aucune offre n'est souscrite automatiquement |

Limite : le comportement réel au plafond dépend du service d'envoi retenu et n'a pas été essayé (aucun compte, aucun envoi).

**Limites de « Retrouver ma réservation »**, réglables sans modifier le code : `HL_RECOVERY_PER_IP_HOUR` (5), `HL_RECOVERY_PER_EMAIL_DAY` (2), `HL_RECOVERY_GLOBAL_HOUR` (30), `HL_RECOVERY_MAX_LINKS` (5). Seule la limite globale par heure est à relever avec la croissance (voir `docs/lancement-controles.md`, § 3).
