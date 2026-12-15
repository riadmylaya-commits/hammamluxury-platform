# Ancien site — design final, quatre langues, vérifications (copie de test)

> Complété par `8-finitions-et-audit.md` (photographies remplacées, formulaire traduit, anti-spam, audit final).

Tout ce qui suit a été fait sur une copie de test hors ligne (`hlwp_t4`, machine de travail). Le site public, l'hébergement et la staging de la nouvelle plateforme n'ont pas été modifiés. Aucun e-mail réel, aucune réservation.

## 1. Ce qui a changé

| Sujet | Résultat sur la copie |
|---|---|
| Couleurs | Fonds ivoire `#fbf8f2` et sable `#efe6d6`, texte et sections fortes vert profond `#1f4d3f` / `#163a2f`, accents cuivre `#c4753b` / `#e9b07e`. Le site n'est plus entièrement vert. |
| Logo | Logo complet de la plateforme (arche et mot-symbole), mêmes fichiers SVG, 54 px de haut sur ordinateur, 44 px sur téléphone (avant : pictogramme de 40 px et nom en texte). |
| Typographie | Titres en Marcellus, texte en Inter, polices servies par le site. Arabe : police du système. |
| Boutons, formulaire, pied de page | Boutons arrondis d'un seul style ; champs de formulaire de 48 px ; pied de page à quatre colonnes avec liens, adresse, mention sur les photographies et choix de la langue. |
| Bannière | Alcôve en tadelakt éclairée par des lanternes (Pexels n° 4946757), dégradé vert pour la lisibilité. |
| Photographies | Douche retirée ; massages, gommage, rituel de l'eau, hammam. Détail et limites : `refonte/photos/CREDITS.md`. |
| Propriétaires | Nouvelle page « Établissements partenaires » (`/partenaires/`) : six arguments, quatre étapes, ce qui est demandé, quatre questions, appel par e-mail. Bloc de renvoi sur l'accueil, lien dans le menu et le pied de page. |
| Affirmations retirées | « Depuis plus de dix ans… » et toute mention d'un nombre d'établissements. Les conditions commerciales ne sont pas chiffrées : « communiquées par écrit avant tout engagement ». |
| Langues | Français (adresses inchangées), anglais `/en/`, espagnol `/es/`, arabe `/ar/` de droite à gauche : huit pages par langue, menu, pied de page, formulaire, descriptions et balises `hreflang`. TranslatePress reste désactivé. |
| Juridique | Mentions légales refaites et politique de confidentialité séparée (`/politique-de-confidentialite/`), dans les quatre langues ; les champs manquants s'affichent en surbrillance. |
| Redirections | `/temoignages/`, `/hello-world/`, `/sample-page/` → accueil (301). |
| Sécurité | En-têtes de sécurité envoyés par le site ; XML-RPC fermé ; commentaires fermés ; numéro de version masqué. |

Fichiers : `refonte/refonte.php` (script), `refonte/style.css`, `refonte/contenus/{fr,en,es,ar}.php` (textes), `refonte/mu-plugins/hammamluxury-site.php` (langues, pied de page, redirections, en-têtes).

## 2. Preuves des tests

| Contrôle | Méthode | Résultat |
|---|---|---|
| Affichage | 32 pages × 3 largeurs (1 440, 820 et 390 px) = 96 captures | Débordement horizontal : 0. Un seul titre principal par page. Image sans texte alternatif : 0. Image cassée : 0. Erreur de console : 0. Réponse en erreur : 0. |
| Requêtes externes | Mêmes 96 chargements | 0 : tout est servi par le site. |
| Langues | Attributs de chaque page | `fr`, `en`, `es` de gauche à droite ; `ar` de droite à gauche ; 5 balises `hreflang` par page ; description rédigée sur les 32 pages. |
| Liens, menus, boutons | Parcours de tous les liens des 32 pages | 32 adresses internes distinctes, toutes en 200 ; aucun lien ne sort de la langue de la page hors sélecteur ; toutes les adresses e-mail sont `contact@hammamluxury.com`. |
| Formulaire | Envoi réel du formulaire dans les quatre langues, e-mails interceptés et écrits dans un fichier | Envoi vide refusé ; envoi complet confirmé dans la langue ; 4 messages interceptés, destinataire `admin@hammamluxury.com`, réponse vers l'adresse saisie. Aucun e-mail n'est parti. |
| Redirections | Requête sur les trois anciennes adresses | 301 vers l'accueil. |
| En-têtes | Requête sur l'accueil | `X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy` présents. `Strict-Transport-Security` n'est envoyé qu'en HTTPS : non observable sur la copie. |
| Retour arrière Bookly / SimplyBook | Sur un clone de la base : réactivation des deux extensions, restauration de la révision de la page Réservation, puis nouvelle désactivation | Avant, après et à la fin : 34 tables Bookly, 158 lignes, 0 rendez-vous, 0 client. Après réactivation : module SimplyBook de nouveau affiché sur `/reservation/`, trois tâches planifiées recréées. Après nouvelle désactivation : retour à l'état de départ. |
| Relance du script | Deux exécutions de suite | La seconde ne modifie rien. |
| Poids | Accueil, chargement complet | 22 requêtes, moins de 1 Mo. Mesure locale : elle ne dit rien du temps de réponse de l'hébergement. |

Mesures brutes : `mesures.json`, `liens.log`, `form.log` dans l'archive des aperçus.

## 3. Cohérence avec la nouvelle plateforme

| Élément | Ancien site (copie) | Nouvelle plateforme | Écart |
|---|---|---|---|
| Nom | HammamLuxury | HammamLuxury | aucun |
| Logo | mêmes fichiers SVG (empreintes identiques) | — | aucun |
| Vert, cuivre, crème | `#1f4d3f`, `#c4753b`, `#e9b07e`, `#f7f2ea` | mêmes valeurs | aucun |
| Titres | Marcellus | police sans empattement | à décider : aligner la plateforme ou non |
| Langues | FR, EN, ES, AR | FR, EN | la plateforme n'a ni l'espagnol ni l'arabe |
| Slogan | affiché dans les quatre langues | non trouvé dans les textes de la plateforme | à ajouter à la plateforme si vous le souhaitez |
| Paiement | « sur place, à l'établissement » | intermédiaire sans encaissement | aucun |

## 4. Adresse contact@hammamluxury.com

- Le domaine reçoit le courrier (trois serveurs de messagerie de l'hébergeur).
- Il n'existe pas de boîte `contact@` ; le relevé de l'hébergement montre une redirection associant `contact@hammamluxury.com` et une adresse Gmail. Toute adresse inconnue est refusée.
- La réception réelle n'est pas testée (aucun e-mail réel n'a été envoyé). Un seul essai de votre part suffit : écrire à `contact@hammamluxury.com` depuis une autre adresse et vérifier l'arrivée.
- Le formulaire écrivait à `admin@hammamluxury.com` ; depuis les finitions, il écrit à `contact@` sur la copie (voir `8-finitions-et-audit.md`, partie 4).

## 5. Mentions légales et confidentialité

| Information | État |
|---|---|
| Dénomination, forme, siège, RC 96347, ICE 002256350000079, IF 37507257 | disponible, affiché |
| Hébergeur (Namecheap, Inc., adresse) | disponible, affiché |
| Activité, propriété intellectuelle, photographies, responsabilité, droit applicable | rédigé |
| Capital social | à fournir |
| Numéro de taxe professionnelle | à fournir |
| Nom du gérant | non affiché (« le gérant de la société ») ; obligation d'affichage non vérifiée article par article, à faire confirmer par un conseil |
| Durée de conservation des messages | à décider (proposition : douze mois après le dernier échange) |
| Formalité CNDP (déclaration ou autorisation, numéro) | à effectuer par vous ; le site ne doit pas la mentionner avant |
| Transfert hors du Maroc (hébergement aux États-Unis) | à faire confirmer auprès de la CNDP |
| Date de publication | à la mise en ligne |

Ces textes ne sont pas un avis juridique. Les versions espagnole et arabe sont à faire relire par une personne dont c'est la langue ; la version française fait foi.

## 6. Aperçu interactif privé

| Solution | Coût | Hébergement touché | Accès | Limite |
|---|---|---|---|---|
| A. Aperçu de session Devin (en place) | 0 | non | réservé à votre compte Devin, connexion obligatoire ; en-tête `noindex` ; administration fermée | fonctionne tant que ma machine est éveillée ; un seul visiteur à la fois |
| B. Sous-domaine protégé sur votre hébergement (par exemple `apercu.hammamluxury.com`) | 0 (inclus dans l'offre actuelle, à confirmer dans cPanel) | oui : sous-domaine, base et dossier séparés | mot de passe, `noindex`, `robots.txt` fermé | demande votre accord écrit ; à supprimer après validation |

La solution A ne crée rien sur l'hébergement. La solution B n'est pas créée.

## 7. Reste à faire

- Relecture de l'espagnol et de l'arabe.
- Champs juridiques à compléter (partie 5).
- Messages de validation du formulaire (« ce champ est obligatoire ») : en français dans toutes les langues ; les traduire demande les fichiers de langue de WPForms.
- Cache de pages et en-têtes des fichiers statiques : à régler sur l'hébergement (`refonte/en-tetes-securite.htaccess`), non testable sur la copie.
- Sélecteur de langue : présent dans l'en-tête à partir de 782 px, dans le pied de page sur téléphone.
- Mise en production : procédure `3-retour-arriere.md`, sur accord écrit uniquement.
