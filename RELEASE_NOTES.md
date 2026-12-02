# [Saturne] [23.12.0] - Onglets des fiches regroupés - Corbeille et participants fiabilisés

Description : les modules peuvent regrouper les onglets de leurs fiches, avec un onglet par groupe et les onglets du groupe ouvert juste en dessous. Un élément mis à la corbeille affiche un statut traduit et sa suppression peut être tracée, et la page des participants revient sur le bon tableau après chaque action.

## Nouvelles fonctionnalités et innovations

### Fiches

* Un module peut regrouper les onglets de ses fiches. La barre n'affiche plus qu'un onglet par groupe, et les onglets du groupe ouvert s'affichent en pastilles juste en dessous, celui de la page en surbrillance. Les pages et leurs adresses ne changent pas.
* Première utilisation : Digirisk 23.12.0. Sa page société passe de 15 onglets à 5, et la fiche d'un groupement ou d'une unité de travail de 18 à 6.
* Un module peut aussi nommer l'onglet des événements « Événements » au lieu de « Événements/Agenda », quand la place manque.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.12.0/onglets-groupes.png" alt="Page société de Digirisk : cinq onglets (Information, Évaluation, Documents, Événements, Diffusion), le groupe Documents ouvert et ses sept sous-onglets en pastilles sous la barre, Document unique en surbrillance">

## Améliorations & corrections

### Corbeille

* Un élément mis à la corbeille affiche son statut traduit, « Dans la corbeille », au lieu de « Trashed ».
* La mise à la corbeille d'un élément est transmise aux autres modules comme une suppression : ils peuvent l'enregistrer dans les événements de l'élément.

### Participants

* Après l'ajout, la suppression ou l'envoi d'un e-mail à un participant, la page revient sur son tableau au lieu de remonter en haut, et le titre du tableau n'est plus caché par la barre du haut.
* Sur téléphone, le tableau des participants défile dans son propre cadre au lieu d'élargir toute la page.

### Médias

* Dans la fenêtre de la médiathèque, l'en-tête tient sur la ligne du titre, la croix de fermeture reste en haut à droite et l'icône de recherche est dans son champ. Les photos s'affichent entières au lieu d'être rognées, et la case de sélection se voit sur une photo claire comme sur une photo sombre.
* Un clic sur l'étoile de la photo favorite ne vide plus toutes les étoiles du bloc.
* Une image illisible (fichier tronqué, ou qui n'est pas une image malgré son extension) n'affiche plus d'avertissement PHP au calcul de sa vignette.

### Tableaux de bord

* L'export CSV d'un graphique ne s'arrête plus sur une erreur fatale quand le dossier temporaire du module a été purgé.

### Multi-société

* En mode transverse, les listes de choix d'utilisateurs (création d'un contrôle ou d'un questionnaire DigiQuali, applications mobiles) ne proposent plus que les membres de l'entité, comme les listes de Dolibarr.

### Compatibilité

* Plus d'avertissement de dépréciation sous PHP 8.4 sur les paramètres facultatifs.
* Les modules peuvent nommer leurs tâches planifiées par une clé de traduction : réactiver un module dans une autre langue ne duplique plus ses tâches planifiées.

## Testez les nouveautés maintenant

**Allez tester les onglets regroupés sur la page société de Digirisk, sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.11.0](https://github.com/Evarisk/Saturne/compare/23.11.0...23.12.0) et 23.12.0

* [#2037] [Medias] fix: gallery header, whole photos, readable selection box and search icon [`4eb95ff9`](https://github.com/Evarisk/Saturne/commit/4eb95ff9)
* [#2031] [Tabs] feat: libellé de l'onglet agenda au choix du module (agendaTabName) [`a8e66ab0`](https://github.com/Evarisk/Saturne/commit/a8e66ab0)
* [#2031] [Tabs] feat: onglets d'une fiche regroupés, un onglet par groupe et les sous-onglets du groupe ouvert sous la barre [`02faffe9`](https://github.com/Evarisk/Saturne/commit/02faffe9)
* [#2033] [Element] fix: statut « Dans la corbeille » traduit [`cb777ca2`](https://github.com/Evarisk/Saturne/commit/cb777ca2)
* [#2029] [Element] fix: la mise à la corbeille d'un élément envoie son déclencheur _DELETE [`facd930b`](https://github.com/Evarisk/Saturne/commit/facd930b)
* [#2024] [Object] fix: sélecteurs d'utilisateurs limités aux membres de l'entité en mode transverse de Multi-société [`65bc7474`](https://github.com/Evarisk/Saturne/commit/65bc7474)
* [#2023] [Dashboard] fix: CSV export of a graph creates the temp directory of the module instead of ending on a fatal error [`09c976a6`](https://github.com/Evarisk/Saturne/commit/09c976a6)
* Fix PHP 8.4 implicit nullable parameter deprecations. [`984c3b83`](https://github.com/Evarisk/Saturne/commit/984c3b83)
* [#637] [Attendants] fix: attendants table scrolling within its own frame on a phone [`4f39ad07`](https://github.com/Evarisk/Saturne/commit/4f39ad07)
* [#2018] [Media] fix: saturne_vignette() sans warning sur une image illisible [`a48a659a`](https://github.com/Evarisk/Saturne/commit/a48a659a)
* [#991] [Attendants] fix: title of the attendants table clear of the sticky top bar when the page scrolls to it [`a58580c3`](https://github.com/Evarisk/Saturne/commit/a58580c3)
* [#991] [Attendants] fix: back on the table of the attendant after adding, deleting or emailing one [`abc49e6e`](https://github.com/Evarisk/Saturne/commit/abc49e6e)
* [#2015] [Doc] docs: étape « Mise en ligne » de la vidéo dans le mémo de release (youtube-page, chaîne, fiche) [`dd64c4a2`](https://github.com/Evarisk/Saturne/commit/dd64c4a2)
* [#2014] [Medias] fix: a click on the star of the favorite photo no longer empties every star [`473e4217`](https://github.com/Evarisk/Saturne/commit/473e4217)
* [#2012] [JS] style: the last six excluded files pass JSHint, .jshintignore emptied [`ad13be6a`](https://github.com/Evarisk/Saturne/commit/ad13be6a)
* [#1311] [JS] style: mediaGallery.js passes JSHint, ignore markers removed [`917a3896`](https://github.com/Evarisk/Saturne/commit/917a3896)
* [#2006] [Cron] fix: helper giving the scheduled jobs of a module their translation key as label [`0b108ed3`](https://github.com/Evarisk/Saturne/commit/0b108ed3)
