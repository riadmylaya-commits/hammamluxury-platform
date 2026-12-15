# Ancien site `hammamluxury.com` — préparation détaillée (15/12/2026)

**Aucune modification n'a été faite sur le site public.** Tout a été préparé sur des copies de test hors ligne, restaurées depuis la sauvegarde du 15/12/2026. Ce document complète `README.md`.

## 1. Nom, casse, logo, favicon, slogan

| Élément | Site actuel | Préparé sur la copie de test |
|---|---|---|
| Nom | Hammam Luxury | HammamLuxury |
| Casse dans l'en-tête | capitales forcées par le thème (« HAMMAM LUXURY ») | casse exacte « HammamLuxury » (en-tête et pied de page) |
| Logo | ancien pictogramme | symbole à l'arche |
| Favicon | aucun | icône HammamLuxury (32, 192 px, icône Apple) |
| Slogan | My WordPress Blog | Réservez les plus beaux hammams et spas du Maroc |

Traductions du slogan :

| Langue | Texte |
|---|---|
| Français | Réservez les plus beaux hammams et spas du Maroc |
| Anglais | Book the most beautiful hammams and spas in Morocco |
| Espagnol | Reserve los hammams y spas más bellos de Marruecos |
| Arabe | احجز أجمل الحمّامات والمنتجعات الصحية في المغرب |

- L'ancien site n'a qu'une langue active (français) : seule la version française y est appliquée. Les autres sont prêtes pour le jour où une langue sera ajoutée ; les versions espagnole et arabe sont à faire relire par un locuteur natif.
- Effet du slogan : le nom du site dans les données de partage devient « HammamLuxury - Réservez les plus beaux hammams et spas du Maroc ». Les balises de titre des pages restent « Accueil - HammamLuxury », etc.
- La nouvelle plateforme affiche aujourd'hui « Spas & hammams » sous le logo. Aligner ce texte sur le slogan serait un développement, non fait.

## 2. Deux propositions visuelles

| | Proposition 1 | Proposition 2 |
|---|---|---|
| Fond | prune `#371025` (actuel) | vert profond `#1f4d3f` |
| Fond secondaire | brun `#2a0400` (actuel) | vert sombre `#163a2f` |
| Accent (boutons, pictogrammes) | corail `#fe8578` (actuel) | cuivre clair `#e9b07e` |
| Texte | rosé `#f4e0d9` (actuel) | crème `#f7f2ea` |

- Proposition 2 : seule la palette du thème change (quatre couleurs) ; mise en page, textes, images, adresses identiques. Le cuivre clair est celui du logo sur fond foncé (contraste 5,0 sur le vert) ; le cuivre de référence `#c4753b` serait insuffisamment lisible sur le vert (2,7).
- Contrôlé sur les deux propositions, ordinateur (1280 px) et mobile (390 px), pages Accueil, Contact, Réservation, Services, Mentions légales : aucun débordement horizontal, nom affiché « HammamLuxury ».
- Aperçus : dossier `apercus/`.
- Non traité par les deux propositions : les images du thème (vague bleue, bandeau sombre) ne sont pas des photos de hammam, et le bouton du formulaire de contact reste bleu (`#066aab`, réglage de WPForms).

## 3. Contenus d'exemple

| Contenu | Adresse | Référencement | Liens internes |
|---|---|---|---|
| Article « Hello world! » | `/hello-world/` | indexable, présent dans `post-sitemap.xml` | aucun (ni menus, ni pages) |
| Page « Sample Page » | `/sample-page/` | indexable, présente dans `page-sitemap.xml` | aucun |
| Catégorie « Uncategorized » | `/category/uncategorized/` | indexable, dans `category-sitemap.xml` | aucun |
| Commentaires | sur « Hello world! » | 1 commentaire d'exemple publié, 5 indésirables en attente | — |

Préparé sur la copie de test : mise à la corbeille des deux contenus (restaurable pendant 30 jours). Résultat : les deux adresses répondent 404, le plan du site ne liste plus que les sept pages, aucune autre page n'est affectée.

À prévoir lors de l'application :
- Redirection 301 de `/hello-world/` et `/sample-page/` vers l'accueil (deux lignes dans `.htaccess`), pour ne pas laisser d'erreur 404 si Google les a indexées.
- Fermeture des commentaires sur le site (ils sont ouverts à tous et ne reçoivent que des indésirables).
- Non vérifiable par moi : l'indexation réelle dans Google et les liens venant d'autres sites (accès à Google Search Console nécessaire).

## 4. Mentions légales

La page publiée `/mentions-legales/` contient encore le **modèle vierge** (« ((NOM DE L'ENTREPRISE)) », etc.). Projet complet au nom de JAUNE ET VERT SARL AU : `mentions-legales-projet.md` (texte) et `mentions-legales.html` (blocs WordPress). Appliqué sur la copie de test, adresse inchangée.

- Données personnelles limitées : aucun nom de personne, aucune CIN, aucune adresse privée. Le représentant légal est désigné par sa fonction (« le gérant ») ; l'affichage de son nom est à décider avec un conseil.
- À compléter avant publication : capital social, numéro de taxe professionnelle, adresse électronique et téléphone de contact, durée de conservation, formalité CNDP, cookies.
- Références : loi n° 31-08 (protection du consommateur), loi n° 09-08 (données personnelles). Je n'ai pas vérifié article par article la liste des mentions obligatoires : relecture par un conseil nécessaire.

## 5. Cohérence du nom et du logo

| Support | Résultat sur la copie de test |
|---|---|
| Sept pages publiées | « HammamLuxury » partout, plus aucune occurrence en deux mots |
| En-tête, pied de page, menu mobile | nom exact et symbole à l'arche |
| Balises de titre, partage, données structurées | nom exact |
| Traductions | une seule langue (français) ; le sélecteur « French » flottant est donc inutile |
| E-mails du formulaire de contact | nom d'expéditeur dérivé du titre du site : « HammamLuxury » |
| E-mails de WordPress (mot de passe, notifications) | expéditeur « WordPress » par défaut, avant comme après ; non modifié |
| E-mails Bookly | nom d'expéditeur « HammamLuxury » ; 20 modèles, aucun ne cite le nom |
| Formulaire de contact | aucun nom de marque dans les libellés |
| Bookly (service, personnel) | « HammamLuxury » |
| SimplyBook (réglage de l'extension) | « HammamLuxury » |
| `llms.txt` | « HammamLuxury » |
| Révisions des pages, réglages internes d'Extendify | conservent l'ancien nom (non affichés) |

Écarts que je ne peux pas corriger ou vérifier :
- **Compte SimplyBook.me** (service externe) : le nom, le logo et les e-mails affichés par le module de réservation viennent de ce compte, pas de WordPress. À vérifier dans votre espace SimplyBook.me. Le pays y est réglé sur « FR ».
- **Adresse de contact** : le site affiche `contact@hammamluxury.ma`, alors que le domaine est `hammamluxury.com` et que l'expéditeur des e-mails est `admin@hammamluxury.com`.

## 6. Contenu fictif encore publié (hors nom et logo)

Relevé pendant le contrôle ; non modifié, à décider :

| Page | Constat |
|---|---|
| Contact | adresses « 88 Rue de la Paix » et « 12 Boulevard Abdelmoumen », téléphone « +212-524-123-456 » : données de modèle |
| Témoignages | trois avis nominatifs (« Karim B. », « Leïla M. », « Said A. ») issus du modèle, présentés comme « avis authentiques » |
| Réservation, Services, Accueil | « paiement sécurisé », « règlement en ligne », « confirmation instantanée » : contraire au fonctionnement prévu (pas d'encaissement en ligne, confirmation par l'établissement) |
| Réservation | « nos trois établissements » alors que six sont prévus |
| À propos, Services | paragraphes génériques (« Aperçu du service », « Avantage principal du service ») |

Des avis fictifs et l'annonce d'un paiement en ligne inexistant sont un risque juridique et commercial ; je recommande de les traiter avant toute communication.

## 7. Bookly et SimplyBook face à la future plateforme

| | Bookly | SimplyBook |
|---|---|---|
| État | actif, non affiché sur aucune page | actif, module affiché sur `/reservation/` |
| Données | 1 service à 0 MAD, 1 employé, 0 rendez-vous, 0 client | stockées chez SimplyBook.me, non visibles depuis WordPress |
| Risque | faible : aucun point d'entrée public | **réel** : un client peut réserver ici pendant que la nouvelle plateforme reçoit aussi des demandes |

- Risque de doublon : deux canaux de réservation sans lien entre eux (créneaux, confirmations, e-mails au même nom). La nouvelle plateforme ne lit ni Bookly ni SimplyBook.
- Aucun conflit technique : la plateforme est une application distincte, sur un autre serveur ; elle ne partage ni base ni extension avec WordPress.
- Recommandation, à appliquer lors du basculement et sur votre accord : désactiver Bookly (inutilisé), remplacer le module SimplyBook de `/reservation/` par un lien vers la nouvelle plateforme, puis fermer le compte SimplyBook.me après avoir vérifié qu'il ne contient aucune réservation à venir.
- À vérifier par vous : réservations éventuelles dans votre espace SimplyBook.me.

## 8. Erreur du script, corrigée

Le premier essai de `harmoniser.php` s'arrêtait sur une erreur : Elementor recopie le titre du site dans ses réglages et exige un administrateur connecté. Le script s'exécute désormais au nom de l'administrateur, comme une modification faite dans l'administration. Vérifié sur une base restaurée propre : exécution complète sans erreur, et seconde exécution sans effet.
