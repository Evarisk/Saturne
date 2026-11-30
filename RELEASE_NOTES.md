# [Saturne] [23.11.0] - Statut et événement rapide sur la fiche ticket - Médiathèque fiabilisée

Description : sur la fiche ticket, le statut se change d'un clic sur son badge et un événement s'ajoute sans quitter la page. La médiathèque applique les bons droits et garde la transparence des images, et la suppression d'un modèle de document demande une confirmation.

**À savoir avant de mettre à jour : installez d'abord Digirisk 23.11.0, GMAO 1.2.1, DoliMeet 23.2.4 et DoliSIRH 23.2.3, ou mettez-les à jour en même temps que Saturne.** Avec une version antérieure de ces modules, Saturne 23.11.0 refuserait la conversion en PDF sur la fiche ticket (Digirisk, GMAO), la fiche contrat (DoliMeet) et la fiche projet (DoliSIRH).

## Nouvelles fonctionnalités et innovations

### Tickets

* Sur la fiche ticket de Dolibarr, un clic sur le badge de statut propose les statuts disponibles et applique le choix sans recharger la page. « Fermé » et « Annulé » passent par la clôture de Dolibarr : date de clôture et mails de clôture, comme avec le bouton natif.
* Un bouton **Ajouter un événement** ouvre une petite fenêtre : type (e-mail, appel, rendez-vous, autre), date, libellé et description. L'événement est lié au ticket, à son tiers et à son projet, et apparaît aussitôt dans la liste des événements de la fiche.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.11.0/ticket-status.png" alt="Fiche ticket de Dolibarr : le badge de statut ouvert sur la liste des statuts disponibles (Non lu, Lu, En cours, En attente de retour, Fermé, Annulé)">

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.11.0/ticket-quick-event.png" width="60%" alt="Fenêtre Ajouter un événement de la fiche ticket : type (Email, Appel, Rendez-vous, Autre), date, libellé et description">

## Améliorations & corrections

### Médiathèque

* La médiathèque et la galerie appliquent les droits du module : il faut le droit de lecture pour consulter, et le droit d'écriture pour ajouter, affecter, retoucher ou supprimer un média. Les boutons d'écriture ne s'affichent qu'à qui peut s'en servir.
* Pour affecter un média, la liste des enregistrements se cherche, au-delà des derniers créés.
* La retouche d'une photo s'applique aussi à ses copies restées intactes, et une photo se supprime depuis l'éditeur de la galerie.
* Les messages de synchronisation et d'affectation sont plus clairs, et la confirmation est la même partout.
* Une image PNG envoyée par le bloc média garde son fond transparent.

### Documents

* Dans Configuration → Documents de chaque module, supprimer un modèle ODT personnalisé demande une confirmation, et le message de succès est traduit.
* La conversion en PDF d'un document depuis une fiche demande le droit de générer ce document, comme le bouton « Générer ».

### Fiches et pages

* Une fiche affichée sans les menus (par exemple l'onglet Médias d'un contrôle DigiQuali ouvert dans une fenêtre intégrée) ne s'arrête plus sur une erreur fatale.
* Si Saturne est absent, les modules qui en dépendent affichent un message clair au lieu d'une erreur.
* Glisser par mégarde le picto d'un module (dans les libellés d'onglets et de champs) n'ouvre plus la zone de dépôt de fichiers de la fiche, sous Chrome.

## Autres modules

* Une liste de module peut masquer son bouton « Nouveau » (première utilisation : la liste des diffusions de DoliLetter).

## Testez les nouveautés maintenant

**Allez tester le statut et l'événement rapide sur une fiche ticket de la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.10.1](https://github.com/Evarisk/Saturne/compare/23.10.1...23.11.0) et 23.11.0

* [#2004] [Picto] fix: les pictos des modules ne se glissent plus [`0ae84ffd`](https://github.com/Evarisk/Saturne/commit/0ae84ffd)
* [#2002] [Documents] fix: translated message once a template file is deleted [`8449736a`](https://github.com/Evarisk/Saturne/commit/8449736a)
* [#2002] [Documents] fix: confirmation before deleting an ODT template file [`73d4e75b`](https://github.com/Evarisk/Saturne/commit/73d4e75b)
* [#1689] [Medias] fix: un PNG envoyé par le bloc média garde son fond transparent [`1c479300`](https://github.com/Evarisk/Saturne/commit/1c479300)
* [#1999] [Banner] fix: saturne_banner_tab cree le $form global s'il manque [`2825cff4`](https://github.com/Evarisk/Saturne/commit/2825cff4)
* [#1997] [List] feat: une liste peut masquer le bouton « Nouveau » avec $createUrl = false [`fc8a3911`](https://github.com/Evarisk/Saturne/commit/fc8a3911)
* [#1776] [Ticket] feat: statut et evenement rapide appliques sans recharger la fiche [`aec710af`](https://github.com/Evarisk/Saturne/commit/aec710af)
* [#1776] [Ticket] feat: statut au clic sur le badge et evenement rapide sur la fiche ticket [`365c5861`](https://github.com/Evarisk/Saturne/commit/365c5861)
* [Documents] fix: génération PDF manuelle soumise au droit de générer le document [`0e1d158f`](https://github.com/Evarisk/Saturne/commit/0e1d158f)
* [#1992] [Saturne] fix: message explicite quand l'amorçage ne trouve pas Saturne [`00e5a7a4`](https://github.com/Evarisk/Saturne/commit/00e5a7a4)
* [Medias] fix: messages de la synchronisation et de l'affectation, liste des enregistrements en select2 [`d911ea11`](https://github.com/Evarisk/Saturne/commit/d911ea11)
* [Medias] style: indentation PSR-12 du pied de la galerie [`99262c8a`](https://github.com/Evarisk/Saturne/commit/99262c8a)
* [Medias] fix: confirmation commune, retouches propagées aux copies intactes, description par l'IA [`ab18f479`](https://github.com/Evarisk/Saturne/commit/ab18f479)
* [Medias] fix: suppression depuis l'éditeur photo de la galerie, boutons d'écriture réservés aux rédacteurs [`bb885039`](https://github.com/Evarisk/Saturne/commit/bb885039)
* [Medias] fix: bibliothèque de médias, accès, droits, dossiers des enregistrements et interface [`4f07e9c7`](https://github.com/Evarisk/Saturne/commit/4f07e9c7)
