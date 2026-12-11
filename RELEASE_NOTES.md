# [Saturne] [23.15.0] - Une loupe pour chercher dans les listes - Fichiers joints classés par onglets

Description : un champ de recherche avec une loupe apparaît à côté du titre des listes, pour retrouver un élément sans passer par les filtres de colonnes. Les fichiers joints d'une même page se rangent en onglets, un par type de document.

## Nouvelles fonctionnalités et innovations

### Une loupe pour chercher dans les listes

* Un champ « Rechercher… » et sa loupe se trouvent à côté du titre de la liste. Tapez un mot, appuyez sur Entrée ou cliquez sur la loupe : seules les lignes correspondantes restent affichées. L'entonnoir efface la recherche.
* L'infobulle du champ dit dans quelles colonnes il cherche, et le rappel au-dessus de la liste ne cite plus que celles-ci.
* La recherche est conservée quand on trie une colonne ou qu'on change de page.
* Les flèches des titres de colonnes restent en place pour filtrer colonne par colonne. Le champ s'affiche aussi sur téléphone.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.15.0/liste-recherche.png" alt="Liste des cartes grises de DoliCar : le champ Rechercher… et sa loupe, encadrés en orange, entre le titre Cartes grises (4) et l'entonnoir, au-dessus de quatre véhicules avec leur plaque, leur produit, leur numéro de châssis et leur tiers">

### Fichiers joints classés par onglets

* Sur une page qui génère plusieurs documents, la boîte « Fichiers joints » range les fichiers dans un onglet par type de document, avec leur nombre.
* Choisir un modèle ouvre son onglet, et ouvrir un onglet sélectionne un de ses modèles. Après une génération, l'onglet du nouveau fichier reste ouvert.
* Les boutons « Tout », « ODT », « PDF », « ZIP » ne comptent que les fichiers de l'onglet ouvert.
* La page du Document Unique de Digirisk 23.13.0 en profite dès l'installation : « Document unique », « Présentation » et « Mode d'emploi ».

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.15.0/fichiers-joints-onglets.png" alt="Boîte Fichiers joints (54) du Document Unique de Digirisk : onglets Document unique (50), Présentation (2) ouvert et Mode d'emploi (2), le sélecteur de modèle placé sur DU-PRESENTATION-16-9, les filtres Tout 2, PDF 1 et ZIP 1, et les deux fichiers de la présentation CSE">

### Un thème que chaque module peut adapter

* Un module peut définir ses propres couleurs et sa police : sur ses pages, les boutons, onglets, badges, champs et cadres suivent. Rien ne change sur les modules qui gardent les couleurs de Saturne.

## Améliorations & corrections

### Listes

* Les actions « Archiver » et « Désarchiver » ne sont plus proposées aux utilisateurs qui n'ont pas le droit d'écriture : elles étaient confirmées puis ignorées sans message.

### Présentation

* Les petits boutons (« Confirmer », « Enregistrer »…) s'affichaient en violet et en majuscules : ils reprennent le style des autres boutons.
* L'icône de lecture des aides animées était gris foncé sur fond sombre, donc invisible : elle est blanche.

### Documents générés

* L'événement d'agenda d'un document généré pouvait citer la référence provisoire « (PROV…) » : il cite la référence définitive.

## Testez les nouveautés maintenant

**Allez tester la recherche dans les listes sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.14.0](https://github.com/Evarisk/Saturne/compare/23.14.0...23.15.0) et 23.15.0

* [#2106] [List] feat: champ de recherche et loupe dans la barre de titre des listes [`f8f2f4fe`](https://github.com/Evarisk/Saturne/commit/f8f2f4fe)
* [#2105] [Theme] fix: petits boutons, icône de l'aide animée et référence définitive dans l'événement d'un document [`d33137e9`](https://github.com/Evarisk/Saturne/commit/d33137e9)
* [#2099] [Assets] chore: rebuild saturne.min.css [`51f5c9ec`](https://github.com/Evarisk/Saturne/commit/51f5c9ec)
* [#2099] [Thème] feat: couleurs et police du thème redéfinissables par chaque module [`4c06e3e1`](https://github.com/Evarisk/Saturne/commit/4c06e3e1)
* [#2097] [List] fix: mass archive and unarchive offered without the write right [`4aff2fe3`](https://github.com/Evarisk/Saturne/commit/4aff2fe3)
* [#2095] [Documents] fix: type de retour de saturne_get_document_tabs() [`19af7c9a`](https://github.com/Evarisk/Saturne/commit/19af7c9a)
* [#2095] [Documents] feat: onglets par document dans la boîte Fichiers joints, liés au sélecteur de modèle [`0aef5e72`](https://github.com/Evarisk/Saturne/commit/0aef5e72)
