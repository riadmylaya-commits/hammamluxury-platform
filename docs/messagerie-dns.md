# Messagerie hammamluxury.com — Namecheap Private Email

État au 15 décembre 2026. **Rien n'est appliqué** : les modifications DNS ci-dessous attendent l'accord écrit de Fatima.

## 1. Sauvegarde

Zone Cloudflare exportée en lecture seule (30 enregistrements), aux formats JSON et BIND, avec empreintes SHA-256 : `zone-20261215T211315Z.*`. Les Nameservers (`carol` et `dax.ns.cloudflare.com`) ne sont pas concernés.

## 2. Situation actuelle

| Élément | Valeur | Rôle |
|---|---|---|
| MX | `mx1/mx2/mx3-hosting.jellyfish.systems` (5, 10, 20) | réception par l'hébergement cPanel |
| SPF | `v=spf1 +a +mx +ip4:162.0.217.21 include:spf.web-hosting.com ~all` | envois depuis l'hébergement |
| DKIM | `default._domainkey` | signature des envois de l'hébergement |
| DMARC | `v=DMARC1; p=none; rua=mailto:no-reply@hammamluxury.com; fo=1` | rapports vers `no-reply@` |
| `contact@` | redirection cPanel vers une adresse Gmail | pas de boîte |
| `admin@`, `no-reply@` | boîtes cPanel (4,8 Mo et 2,7 Mo) | `no-reply@` est l'expéditeur SMTP prévu pour la plateforme |

## 3. Conflits relevés

1. **MX** : les trois MX actuels doivent être retirés, sinon une partie du courrier continuerait d'arriver sur l'hébergement.
2. **SPF** : un seul enregistrement SPF est permis. La valeur de Namecheap seule retirerait l'hébergement, qui envoie encore (formulaire de la vitrine, `no-reply@` de la plateforme). La fusion simple des deux valeurs demande 13 résolutions DNS, au-delà de la limite de 10 (RFC 7208) : le SPF serait invalide.
3. **DKIM** : aucun conflit, le sélecteur `privateemail` est nouveau ; `default._domainkey` est conservé.
4. **DMARC** : les rapports partent vers `no-reply@`, qui n'aura plus de boîte de réception.
5. **Redirection `contact@` et boîtes cPanel** : elles cessent de recevoir dès le changement de MX. Les anciens messages restent consultables dans cPanel ; ils ne sont pas transférés.
6. **`mail.`, `autodiscover.`, `autoconfig.`, SRV `_autodiscover`** : pointent vers l'hébergement et servent à l'envoi SMTP ; ils ne sont pas modifiés. Conséquence : la configuration automatique d'un téléphone peut proposer l'hébergement ; utiliser la configuration manuelle (§ 7).

## 4. Modifications proposées (zone hammamluxury.com)

| N° | Action | Type | Nom | Valeur |
|---|---|---|---|---|
| 1 | supprimer | MX | `@` | `mx1-hosting.jellyfish.systems` (5), `mx2-…` (10), `mx3-…` (20) |
| 2 | ajouter | MX | `@` | `mx1.privateemail.com`, priorité 10 |
| 3 | ajouter | MX | `@` | `mx2.privateemail.com`, priorité 10 |
| 4 | remplacer | TXT | `@` | `v=spf1 include:spf.web-hosting.com include:ips1.privateemail.com include:fbrelay.privateemail.com ~all` |
| 5 | ajouter | TXT | `privateemail._domainkey` | clé DKIM fournie par Namecheap (RSA 2048 bits, vérifiée) |
| 6 | remplacer | TXT | `_dmarc` | `v=DMARC1; p=none; rua=mailto:admin@hammamluxury.com; fo=1` |

Tous en « DNS seul » (sans proxy), durée automatique. Aucun autre enregistrement n'est touché : A, CNAME, SRV, `staging.`, `prod.`, `default._domainkey`.

**SPF (ligne 4)** : 9 résolutions. `spf.privateemail.com` se compose de `ips1.privateemail.com`, `fbrelay.privateemail.com` et `spf.jellyfish.systems` ; ce dernier est déjà inclus par `spf.web-hosting.com`. Les adresses autorisées sont donc les mêmes que dans la fusion complète. `+a`, `+mx` et `ip4:162.0.217.21` sont retirés car déjà couverts par `spf1.web-hosting.com`. Limite : si Namecheap modifie la composition de `spf.privateemail.com`, cette ligne devra être revue.

**DMARC (ligne 6)** : `p=none` pendant les essais (observation, aucun message rejeté). Après deux à quatre semaines de rapports sans anomalie, passage proposé à `p=quarantine`, puis `p=reject`, chacun sur accord.

## 5. Ordre

Namecheap active l'abonnement en détectant ses MX sur le domaine. Sa documentation prévoit une autre vérification, par enregistrement TXT, pour ne pas interrompre la messagerie en place avant la création des boîtes ; la valeur s'obtient auprès de son assistance ([article Namecheap, note 1](https://www.namecheap.com/support/knowledgebase/article.aspx/1340/2176/namecheap-private-email-records-for-domains-with-thirdparty-dns/)).

| N° | Qui | Action | Effet sur la messagerie actuelle |
|---|---|---|---|
| 0 | Devin | Sauvegardes : zone DNS, anciens messages (1 162), réglages cPanel | fait le 15/12/2026 |
| 1 | Fatima | Demander à l'assistance Namecheap le « TXT de vérification » de Private Email pour hammamluxury.com (DNS chez Cloudflare) ; transmettre la valeur | aucun |
| 2 | Devin, sur accord | Ajouter ce TXT et le DKIM (ligne 5 du § 4) | aucun |
| 3 | Namecheap | Activation (contrôle toutes les 15 minutes, jusqu'à 4 heures) | aucun |
| 4 | Fatima | Créer `contact@` et `admin@`, puis l'alias `no-reply@` sur `admin@` ; ouvrir chaque boîte sur privateemail.com | aucun |
| 5 | Devin, sur accord final | Lignes 1 à 4 et 6 du § 4, puis cPanel « Remote Mail Exchanger » ; contrôle de la propagation | bascule |
| 6 | Fatima | Essais d'envoi et de réception ; lecture des en-têtes d'un message reçu à l'extérieur (`spf=pass`, `dkim=pass`, `dmarc=pass`) | — |

Si Namecheap refuse le TXT : l'étape 5 passe avant l'étape 4, à une heure creuse. Entre la bascule et la création des boîtes (15 minutes à 4 heures), un message écrit à `contact@` ou `admin@` peut être refusé à son expéditeur.

**cPanel « Remote Mail Exchanger »** : nécessaire. Le routage actuel est local : un message émis par l'hébergement vers `@hammamluxury.com` (alertes de la plateforme vers `admin@`, formulaire vers `contact@`) est déposé sur l'hébergement sans consulter les MX. Autorisé par Fatima au moment de la bascule ; contrôle par l'outil de traçage de cPanel, sans envoi.

**Continuité** : la plateforme et le formulaire continuent d'envoyer par l'hébergement avec `no-reply@` ; le SPF de la ligne 4 et le DKIM `default._domainkey` les couvrent. La redirection cPanel de `contact@` vers Gmail cesse à l'étape 5. Les anciens messages restent dans cPanel et dans la sauvegarde ; ils ne sont pas transférés.

**Surveillance du SPF** : après la bascule, recompter les résolutions (limite : 10) et comparer `spf.privateemail.com` à sa composition du 15/12/2026 (`ips1.privateemail.com`, `fbrelay.privateemail.com`, `spf.jellyfish.systems`) ; à refaire à chaque lecture des rapports DMARC et avant tout durcissement.

**Retour arrière** : rétablir les trois MX, le SPF et le DMARC de la sauvegarde ; remettre le routage cPanel sur « automatique » ; laisser le TXT de vérification et `privateemail._domainkey`, sans effet sur la distribution. Les messages reçus entre-temps restent dans les boîtes Namecheap.

## 6. Intégration des adresses

| Usage | Adresse | État |
|---|---|---|
| Vitrine : adresse affichée, destinataire du formulaire | `contact@` | fait sur la copie de test |
| Plateforme : demandes d'assistance (`HL_CONTACT_EMAIL`) | `contact@` | valeur par défaut préparée |
| Plateforme : alertes techniques, facturation, sauvegardes (`HL_ALERT_EMAIL`) | `admin@` | valeur par défaut préparée, indépendante de la précédente |
| Compte administrateur de la plateforme et de WordPress | `admin@` | à régler au déploiement, sur accord |
| Vitrine : expéditeur des messages du formulaire | `no-reply@` | fait sur la copie de test (auparavant `admin@`) |
| Expéditeur automatique de la plateforme | `no-reply@` (hébergement) | inchangé |
| Réception de `no-reply@` (réponses, retours d'erreur) | alias de `admin@` | à créer par Fatima à l'étape 4 ; non vérifié |

`admin@` n'apparaît sur aucune page publique.

## 7. Configuration sur téléphone

Paramètres identiques pour les deux adresses ; l'identifiant est l'adresse complète.

| | Serveur | Port | Sécurité |
|---|---|---|---|
| Réception (IMAP) | `mail.privateemail.com` | 993 | SSL/TLS |
| Envoi (SMTP) | `mail.privateemail.com` | 465 | SSL/TLS (ou 587, STARTTLS) |

- **iPhone** : Réglages → Apps → Mail → Comptes de messagerie → Ajouter un compte → Autre → Ajouter un compte Mail. Saisir nom, adresse, mot de passe ; choisir IMAP ; renseigner les deux serveurs avec l'adresse complète et le mot de passe (y compris pour le serveur d'envoi, bien qu'indiqué « facultatif »).
- **Android (Gmail)** : Gmail → photo de profil → Ajouter un autre compte → Autre → adresse → Personnel (IMAP) → mot de passe → serveurs ci-dessus.
- **Navigateur** : `https://privateemail.com`.
