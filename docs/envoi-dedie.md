# HammamLuxury — envoi dédié des e-mails automatiques (préparé le 16/12/2026, non activé)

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
| Premier palier payant | Starter : 9 $ par mois, « à partir de 5 000 e-mails par mois » (offre présentée avec le marketing ; le tarif du transactionnel seul n'a pas été vérifié) | Pro : 20 $ par mois, 50 000 e-mails, sans limite quotidienne ; au-delà 0,90 $ les 1 000 |
| Palier suivant | non relevé | Scale : 90 $ par mois, 100 000 e-mails |
| Coût sur trois ans au volume de lancement (six établissements) | 0 $ tant que le volume reste sous 300 par jour | 0 $ tant que le volume reste sous 100 par jour |
| Coût sur trois ans au-delà | de l'ordre de 9 $ par mois, à confirmer sur leur grille | 20 $ par mois, soit 720 $ |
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

Point de retour : `POST /webhooks/mail/resend` (signature vérifiée, tolérance de cinq minutes) ou `POST /webhooks/mail/brevo` (jeton). Sans secret configuré, il répond « introuvable ». Limite : le rapprochement se fait par adresse du destinataire (dernière notification envoyée), pas par identifiant de message ; les e-mails de facturation ne sont pas rapprochés (facturation désactivée).

Avec l'hébergement actuel, ce dernier cas n'est pas détectable : les rejets reviennent dans une boîte, sans lien avec la réservation. C'est l'argument principal en faveur d'un service dédié.

## 5. Réservation consultable sans l'e-mail

Vérifié dans le code et par test automatique :

- Après sa demande, le client arrive directement sur la page de suivi de sa réservation ; elle ne dépend pas de l'e-mail.
- Cette page reste accessible par son adresse (lien secret propre à la réservation), y compris quand l'e-mail est rejeté.
- Ajouté : la phrase « Conservez l'adresse de cette page : elle vous permet de suivre votre réservation, même sans l'e-mail », dans les quatre langues, sous la mention des courriers indésirables.
- Limite : un client qui ferme la page sans la conserver et ne trouve pas l'e-mail n'a pas d'autre moyen de la retrouver seul ; il doit écrire à `contact@` ou appeler l'établissement, qui voit la réservation dans son espace.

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
