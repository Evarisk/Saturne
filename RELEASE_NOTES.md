# [Saturne] [23.14.0] - Documents générés en arrière-plan - Toutes les notes de version dans une modale

Description : les documents se génèrent désormais en arrière-plan, suivis par une pastille qui reste visible d'une page à l'autre, et toutes les notes de version des modules se consultent, se cherchent et se filtrent depuis l'accueil de chaque module. Une liste d'utilisateurs permet aussi d'en créer un nouveau sans quitter la page.

**À installer avec DigiQuali 23.6.0 ou après elle.** Avec une version plus ancienne de DigiQuali, un contrôle sans photo afficherait l'image par défaut sur ses onglets Agenda et Documents.

## Nouvelles fonctionnalités et innovations

### Documents générés en arrière-plan

* Le bouton « Générer » de la boîte « Fichiers joints » rend la main tout de suite : le document se génère sur le serveur pendant que vous continuez à travailler, y compris sur d'autres pages.
* Une pastille en bas à droite de l'écran suit la génération (« Étape 12 / 54 »), puis propose le téléchargement quand le document est prêt. La liste des fichiers de la page se met à jour sans la recharger.
* « Voir plus » ouvre le détail : état, nombre d'étapes et durée, étape en cours, fichiers produits (type et taille) et liste des étapes. La génération peut être arrêtée en route.
* Un document long se découpe en étapes : si la génération s'interrompt, elle reprend à l'étape atteinte à la page suivante ouverte, sans refaire ce qui est fait. Le Document Unique de Digirisk sera le premier à en profiter.

### Notes de version de toutes les releases

* Un bouton « Notes de version » est toujours présent dans le titre de l'accueil des modules, et plus seulement après une mise à jour.
* La modale présente toutes les versions, groupées par année : la version installée, celles qui sont disponibles et les pré-versions signalées. On y cherche un mot (sans tenir compte des majuscules ni des accents, mots surlignés dans les notes), on filtre par année et par mois, et on passe d'une version à l'autre avec les boutons ou les flèches du clavier.
* L'accueil ne fait plus attendre : les notes ne sont demandées à GitHub qu'à l'ouverture de la modale, et gardées quelques heures. Si GitHub ne répond pas, la dernière liste connue reste affichée.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.14.0/modale-notes-de-version.png" alt="Modale Notes de version de Digirisk, version installée 23.12.0 à jour : recherche « signature », filtres Toutes les années et Tous les mois, 35 versions groupées par année (2026, 2025, 2024, 2023), la version 20.0.1 du 13 janvier 2025 sélectionnée avec le mot signature surligné dans ses notes, et les boutons Version précédente et Version suivante">

### Création rapide d'un utilisateur

* Les modules peuvent proposer, à côté d'une liste d'utilisateurs, un « + » qui ouvre un petit formulaire (nom, prénom, adresse e-mail facultative) : l'utilisateur est créé, ajouté à la liste et sélectionné sans quitter la page.
* Une recherche sans résultat dans la liste propose « Créer l'utilisateur « … » », avec le formulaire déjà rempli ; en tapant le nom, les homonymes déjà présents sont proposés.
* Seuls les utilisateurs qui ont le droit de créer des utilisateurs voient le « + ». Digirisk l'utilise dès sa prochaine version, sur la fiche accident.

### Aide animée dans les réglages

* Un module peut montrer un réglage par une courte animation : la vignette de la colonne Image porte alors une pastille « lecture », et un clic ouvre l'animation en grand, en boucle et sans le son. Une vignette sans animation s'agrandit au clic, comme avant.
* Sur une page qui n'est pas une configuration (formulaire, titre de liste), un bouton « Voir en animation » peut ouvrir la même visionneuse. Échap ou un clic à côté la ferme.

## Améliorations & corrections

### Menu de gauche

* Le passage du menu réduit au menu large se fait en un seul mouvement fluide : les libellés, les pictogrammes et la zone de recherche ne sautent plus, et un menu réduit s'affiche réduit dès le chargement de la page.
* Avec le thème moderne, les icônes du menu réduit sont centrées dans leur colonne et ne sont plus coupées.
* Sur les pages qui masquent le menu pendant leur chargement (arborescence des GP/UT de Digirisk, arborescence des modèles de DigiQuali), le menu réduit réapparaît, avec son bouton pour l'agrandir.

### Formulaires au thème moderne

* Les champs numériques des fiches (montants, prix, quantités) ne coupent plus leur valeur à partir de quatre chiffres : « 2 200,00 » s'affiche en entier, au lieu de « 2 200,0( ».

### Onglets et pages partagées

* Les onglets Agenda, Documents et Notes affichent de nouveau la photo du bandeau dès que le module la demande : logo de la société sur le standard Digirisk, image par défaut d'un groupement ou d'une unité sans photo.
* Les onglets de la barre ne se soulignent plus au survol : le fond suffit à le signaler.

### Galerie de médias

* Plus d'avertissement PHP sur les pages qui affichent la galerie de médias, dans une entité Multi-société où la taille maximale d'envoi n'est pas réglée.

## Testez les nouveautés maintenant

**Allez tester la génération des documents et les notes de version sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.13.0](https://github.com/Evarisk/Saturne/compare/23.13.0...23.14.0) et 23.14.0

* [#2087] [Médias] fix: MAIN_UPLOAD_DOC lu par getDolGlobal*() dans la modale de galerie [`4561c109`](https://github.com/Evarisk/Saturne/commit/4561c109)
* [#2084] [Admin] fix: vignette d'au moins 120 px dans la colonne Image, pastille « lecture » dans le coin [`cd485457`](https://github.com/Evarisk/Saturne/commit/cd485457)
* [#2084] [Admin] feat: animation de tuto en boucle (MP4) sur les vignettes des réglages, et bouton d'aide animée pour les modules [`f7a24d5e`](https://github.com/Evarisk/Saturne/commit/f7a24d5e)
* [#2089] [Theme] fix: champs numériques coupés à partir de quatre chiffres, maxwidth75 élargi des marges du thème [`4889721a`](https://github.com/Evarisk/Saturne/commit/4889721a)
* [#2082] [Index] feat: notes de version de toutes les releases, filtrées par mots et période, dans une modale refaite [`9b7774dc`](https://github.com/Evarisk/Saturne/commit/9b7774dc)
* [#2081] [User] feat: création rapide d'un utilisateur (nom, prénom) depuis une liste d'utilisateurs [`f3eb8959`](https://github.com/Evarisk/Saturne/commit/f3eb8959)
* [#2079] [Documentation] fix: dol_sanitizeFileName() dans CLAUDE.md et le bootstrap des tests [`8dc45a41`](https://github.com/Evarisk/Saturne/commit/8dc45a41)
* [#2077] [Documents] fix: retours de la CI, jshint (complexité de renderModal, use strict) et phpstan (json_encode) [`822c1756`](https://github.com/Evarisk/Saturne/commit/822c1756)
* [#2077] [Documents] feat: génération des documents en arrière-plan, suivie depuis une pastille et une modale [`f732d723`](https://github.com/Evarisk/Saturne/commit/f732d723)
* [#2075] [CI] fix: contrôle « API publiée », un appel saturne_*() défini nulle part compte comme non publié [`1fb0bfad`](https://github.com/Evarisk/Saturne/commit/1fb0bfad)
* [#2071] [Menu] fix: smooth transition between the reduced and the large left menu [`defac707`](https://github.com/Evarisk/Saturne/commit/defac707)
* [#2072] [Lib] fix: agenda, document and note tabs show the banner photo whenever the module asks for it [`31458329`](https://github.com/Evarisk/Saturne/commit/31458329)
* [#2069] [Menu] fix: reduced left menu shown again on the pages that hide it while they load [`f43ee43e`](https://github.com/Evarisk/Saturne/commit/f43ee43e)
* [#2067] [Menu] fix: centre the icons of the reduced left menu [`e2f7af76`](https://github.com/Evarisk/Saturne/commit/e2f7af76)
* [#2065] [Tabs] fix: onglets de la barre plus soulignés au survol, le fond signale déjà le survol [`baa8f4d3`](https://github.com/Evarisk/Saturne/commit/baa8f4d3)
