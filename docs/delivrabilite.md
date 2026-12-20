# HammamLuxury — délivrabilité des e-mails (16/12/2026)

Contrôles en lecture seule. Aucun e-mail envoyé par Devin, aucune modification DNS, aucun abonnement.

## 1. Message de `contact@` classé en spam par Gmail

En-têtes relevés par Fatima dans Gmail : SPF PASS, DKIM PASS, DMARC PASS, TLS, adresse d'envoi `198.54.127.74`, serveur `out-zbxj-a74.jellyfish.systems`, 17 secondes. Motif affiché par Gmail : « semblable à des messages identifiés comme spam par le passé ».

| Vérification | Résultat |
|---|---|
| Nom du serveur | `198.54.127.74` ↔ `out-zbxj-a74.jellyfish.systems` : résolution directe et inverse cohérentes |
| Couverture SPF | Oui : plage `198.54.127.64/27` de `spf.jellyfish.systems`, incluse par `spf.web-hosting.com` |
| Déjà contrôlée le 16/12 à 16 h ? | Non. Le premier contrôle portait sur les 180 adresses de `ips1.privateemail.com` et `fbrelay.privateemail.com` ; celle-ci appartient à un autre parc de Namecheap |
| Listes noires, cette adresse | Absente de 18 listes interrogeables (SpamCop, Barracuda, UCEPROTECT 1 à 3, PSBL, Mailspike, SpamRATS, DroneBL, 0spam, InterServer, s5h, NordSpam, JustSpam, blocklist.de, GBUdb, anonmails) |
| Liste blanche | Présente sur DNSWL, catégorie « fournisseur de messagerie », niveau de confiance le plus bas |
| Listes noires, tout le parc `jellyfish` | 460 adresses sur 10 listes : 1 adresse listée sur 1 liste (`198.54.127.146`, anonmails) |
| Non vérifiable depuis cette machine | Spamhaus et Sender Score (refusent les requêtes), réputation interne de Gmail |

**Lecture** : l'authentification est correcte et l'adresse d'envoi n'est pas en liste noire. Le classement vient du filtre de Gmail (contenu jugé semblable à du spam, domaine sans historique d'envoi), pas d'un défaut de configuration. Ce n'est pas démontrable de l'extérieur : seul Google Postmaster Tools, ou la comparaison avec les en-têtes de `admin@`, peut le préciser.

**À comparer dès réception des en-têtes de `admin@`** : adresse et nom du serveur d'envoi, lignes `spf=`, `dkim=` (domaine `d=` et sélecteur `s=`), `dmarc=`, `Return-Path`, objet et longueur du message.

## 2. Gestes immédiats (Fatima, gratuits)

1. Gmail : ouvrir le message → « Signaler comme non-spam » ; ajouter `contact@hammamluxury.com` aux contacts ; y répondre.
2. Renvoyer depuis `contact@` un vrai message : objet clair, trois ou quatre phrases, signature professionnelle (nom, HammamLuxury, `contact@hammamluxury.com`, site ; sans numéro de téléphone personnel), sans lien ni pièce jointe ni mot « test ».
3. Répéter vers une adresse Outlook, Yahoo et iCloud si disponibles ; noter boîte de réception ou spam.

## 3. Message à l'assistance Namecheap (à envoyer seulement si le problème persiste après le § 2)

Lien : [assistance Namecheap](https://www.namecheap.com/help-center/) → Live Chat ou ticket, catégorie « Private Email ». Joindre les en-têtes complets (Gmail → ⋮ → « Afficher l'original » → « Télécharger l'original »).

> Subject: Private Email — message from contact@hammamluxury.com delivered to Gmail spam despite SPF/DKIM/DMARC pass
>
> Hello,
>
> Domain: hammamluxury.com (Private Email, two mailboxes: contact@ and admin@; DNS hosted at Cloudflare).
>
> On 16 December 2026, a message sent from contact@hammamluxury.com through your webmail to a Gmail address was placed in the Spam folder. Gmail's notice: "This message is similar to messages that were identified as spam in the past." A message sent the same day from admin@hammamluxury.com to the same Gmail address reached the inbox.
>
> Evidence from the Gmail headers of the message in spam:
> - SPF: PASS — DKIM: PASS — DMARC: PASS — TLS: yes
> - Sending IP: 198.54.127.74
> - Sending host: out-zbxj-a74.jellyfish.systems
> - Delivery time: 17 seconds
>
> Published records: MX mx1/mx2.privateemail.com; SPF "v=spf1 include:spf.web-hosting.com include:ips1.privateemail.com include:fbrelay.privateemail.com ~all"; DKIM selector "privateemail"; DMARC "p=none".
>
> Could you please:
> 1. Check the current reputation of 198.54.127.74 with Gmail and whether it has recent spam complaints;
> 2. Confirm that both mailboxes use the same outbound pool and settings;
> 3. Tell me whether the mailbox can be moved to another outbound IP if this one is degraded;
> 4. Confirm the hourly and daily sending limits per mailbox, and whether authenticated SMTP may send with the alias no-reply@hammamluxury.com as the From address.
>
> Full headers are attached. Thank you.

## 4. Google Postmaster Tools (préparé, non exécuté)

Gratuit. Sert à lire la réputation du domaine et le taux de plaintes chez Gmail. Limite : les graphiques ne s'affichent qu'à partir d'un certain volume quotidien vers Gmail ; avec quelques messages par jour, ils resteront vides.

1. Fatima : ouvrir [postmaster.google.com](https://postmaster.google.com) avec le compte Google de la société.
2. « Commencer » → saisir `hammamluxury.com` → « Suivant ».
3. Google affiche un enregistrement TXT de la forme `google-site-verification=…`. Le copier et le transmettre à Devin. Ne pas cliquer encore sur « Valider ».
4. Sur accord écrit de Fatima : Devin ajoute ce TXT à la racine du domaine dans Cloudflare (ajout seul, DNS seul ; ne compte pas dans la limite du SPF) et contrôle sa publication.
5. Fatima : « Valider ».
6. Retour arrière : supprimer ce seul TXT.

## 5. E-mails automatiques de la plateforme

### Fait dans le code (copie de test, non déployé)

- Adresse de réponse `contact@hammamluxury.com` (`Reply-To`) sur les neuf e-mails automatiques qui n'en avaient pas : réservation, messages, annulation, remboursement, signalement, invitation partenaire, invitation à donner un avis, statut de fiche, facturation. L'expéditeur reste `no-reply@` : c'est approprié, puisque DKIM et DMARC s'alignent sur le domaine de l'expéditeur, pas sur l'adresse de réponse. Formulaire de contact et assistance gardent leur adresse de réponse propre.
- Mention « Pensez à vérifier vos courriers indésirables » sur la page de confirmation : déjà présente dans les quatre langues (`ui.done_sub`) ; rien à ajouter.

### Comparaison des voies d'envoi

Volume attendu au lancement : six établissements, soit quelques dizaines d'e-mails par jour (client et établissement à chaque étape). Tarifs relevés sur les sites des éditeurs le 16/12/2026, à revérifier avant tout choix.

| Voie | Coût | Limites | Délivrabilité | Sécurité | Remarques |
|---|---|---|---|---|---|
| Hébergement actuel (cPanel, `no-reply@`) | 0, déjà payé | Plafond horaire de l'hébergement mutualisé, non confirmé | Adresses partagées avec d'autres sites : réputation non maîtrisée ; aucun suivi des rejets | Mot de passe SMTP de l'hébergement | En place ; SPF et DKIM `default` déjà publiés |
| Namecheap Private Email (SMTP authentifié) | 0, déjà payé | Plafonds par boîte non confirmés (question posée au § 3) ; envoi depuis l'alias `no-reply@` à confirmer | Même parc que le message classé en spam ; service prévu pour la correspondance, pas pour l'envoi applicatif | Mot de passe d'une boîte réelle stocké sur le serveur | Aucun DNS à changer |
| [Resend](https://resend.com/pricing) | Gratuit : 3 000 / mois, 100 / jour ; puis 20 $ / mois | 1 domaine suffit | Service transactionnel, suivi des rejets et plaintes | Clé d'API révocable | DKIM et SPF sur un sous-domaine d'envoi |
| [Mailgun](https://www.mailgun.com/pricing/) | Gratuit : 3 000 / mois, 100 / jour | 1 domaine, journaux 1 jour | Idem | Clé d'API | Offre gratuite limitée en historique |
| [Brevo](https://www.brevo.com/pricing/) | Gratuit : 300 / jour | Validation du compte avant envoi | Idem ; adresses partagées | Clé SMTP | Société française, interface en français |
| [SMTP2GO](https://www.smtp2go.com/pricing/) | Gratuit : 1 000 / mois | — | Idem | Clé SMTP | — |
| [Postmark](https://postmarkapp.com/pricing) | Gratuit : 100 / mois (essai) ; puis 15 $ / mois | Trop bas pour l'exploitation | Réputé pour le transactionnel | Jeton serveur | Payant dès le lancement |
| [Amazon SES](https://aws.amazon.com/ses/pricing/) | 0,10 $ / 1 000 | Compte AWS, sortie du « bac à sable » sur demande | Bonne, à configurer soi-même | Clés IAM | Carte bancaire requise ; plus complexe |

### Private Email comme voie d'envoi (relevé du 20/12/2026, lecture seule)

Sources : base de connaissances Namecheap ([comparaison des offres](https://www.namecheap.com/support/knowledgebase/article.aspx/10789/2179/private-email-plans-comparison/), [boîtes supplémentaires](https://www.namecheap.com/support/knowledgebase/article.aspx/9185/2177/prices-for-additional-mailboxes-for-namecheap-private-email/), [plafonds d'envoi](https://www.namecheap.com/support/knowledgebase/article.aspx/10719/2179/email-sending-and-usage-limits-for-private-email/), [alias](https://www.namecheap.com/support/knowledgebase/article.aspx/10791/2215/how-to-create-an-alias-for-namecheap-private-email/)).

| Question | Réponse relevée |
|---|---|
| `no-reply@` sans abonnement supplémentaire | Oui, sous forme d'alias : l'offre Launch en permet 10 par boîte, sans supplément ; l'alias `no-reply@` rattaché à `admin@` existe depuis le 16/12. Namecheap indique qu'un alias sert à recevoir et à envoyer |
| `no-reply@` comme boîte séparée | 8,88 $ par an, facturés au prorata de la période en cours ; l'alias du même nom devrait d'abord être retiré. Non nécessaire pour envoyer |
| Plafond d'envoi | 500 e-mails par heure et par boîte (offres payantes) ; 50 destinataires par e-mail |
| Non vérifié | L'envoi par SMTP authentifié (`mail.privateemail.com`) avec l'alias en expéditeur : Namecheap le décrit pour le webmail, Apple Mail et Thunderbird ; à confirmer par un essai sur la staging, sur accord |

Limites de cette voie : la plateforme se connecterait avec le mot de passe de la boîte `admin@`, stocké sur le serveur (une boîte séparée à 8,88 $ par an l'éviterait) ; même parc d'adresses que le message classé en spam par Gmail ; aucun retour automatique des rejets vers la plateforme (page « E-mails non distribués » sans effet) ; les plafonds sont partagés avec la correspondance de la boîte.

Comparaison détaillée de Brevo et Resend, sous-domaine d'envoi et suivi des rejets : `docs/envoi-dedie.md`.

**Recommandation provisoire** : rester sur l'hébergement actuel jusqu'aux essais du § 6. Si un fournisseur classe les confirmations en spam, passer à un service transactionnel gratuit (Resend ou Brevo en premier examen), sur un sous-domaine d'envoi dédié (par exemple `envoi.hammamluxury.com`) pour séparer sa réputation de celle de la correspondance. Cela demande : création d'un compte par Fatima, deux à trois enregistrements DNS, un réglage de la plateforme. Rien n'est souscrit ni modifié sans accord écrit.

## 6. Protocole d'essais avant le lancement commercial

À faire par Fatima sur la staging, après accord de déploiement (B7). Devin n'envoie aucun e-mail.

**Préparation** : quatre adresses de réception appartenant à Fatima ou à des proches : Gmail, Outlook/Hotmail, Yahoo, iCloud. Aucune adresse de client réel.

**Scénarios**, à jouer une fois par adresse :

| N° | Action | E-mail attendu |
|---|---|---|
| 1 | Demande de réservation sur une fiche de démonstration | « Demande reçue » au client ; « Nouvelle demande » à l'établissement |
| 2 | Acceptation par l'établissement | « Réservation confirmée » |
| 3 | Refus | « Demande refusée » |
| 4 | Expiration sans réponse | « Demande expirée » |
| 5 | Annulation par le client | « Annulation » aux deux parties |
| 6 | Formulaire de contact | Message reçu dans `contact@` |
| 7 | Réinitialisation du mot de passe partenaire | Lien de réinitialisation |

**À noter pour chaque e-mail** : boîte de réception, spam ou absent ; délai ; « Afficher l'original » : SPF, DKIM, DMARC ; expéditeur `no-reply@hammamluxury.com` ; réponse adressée à `contact@hammamluxury.com` ; affichage correct sur téléphone ; lien de suivi fonctionnel ; langue conforme.

**Critère de réussite** : 100 % en boîte de réception chez les quatre fournisseurs, authentification PASS partout. Un seul classement en spam d'une confirmation déclenche le changement de voie d'envoi (§ 5) avant le lancement.

**Après les essais** : suppression des réservations d'essai par Devin, sur demande.
