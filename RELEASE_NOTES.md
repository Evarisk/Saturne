# [Saturne] [23.18.0] - Les événements disent ce qui a changé, avant et après

Description : quand une fiche est modifiée, les modules peuvent désormais écrire dans son événement ce qui a changé, avec l'ancienne et la nouvelle valeur. La date de modification d'une fiche est de nouveau juste, et plusieurs erreurs discrètes disparaissent.

## Nouvelles fonctionnalités et innovations

### Ce qui a changé, avant et après

* Quand une fiche d'un module Evarisk est modifiée, Saturne sait dire quels champs ont changé et ce qu'ils valaient avant et après, champs complémentaires compris. Les mots de passe et les champs techniques ne sont jamais repris.
* Les modules s'en servent pour leurs événements : le titre nomme les champs changés, la description donne le détail (« Libellé : ancienne valeur → nouvelle valeur »). Digirisk 23.14.0 est le premier à le faire, pour les groupements, unités de travail, risques, évaluations, plans de prévention et permis de feu.
* Fini les événements « fiche modifiée » sans plus de détail : l'historique d'une fiche se lit sans ouvrir chaque version.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.18.0/evenement-avant-apres.png" alt="Fiche d'un événement Digirisk : titre Unité de travail UT1 modifiée, libellé et personnes présentes ; description Libellé : Salles de réunion n°1 → Salle de réunion n°1 (4 écrans), Personnes présentes : (vide) → 25,00">

## Améliorations & corrections

### Date de modification

* La date de modification d'une fiche restait figée à celle lue à l'ouverture : elle suit maintenant chaque modification. L'onglet Événements la retrouve aussi pour une fiche sans champ complémentaire.

### Transfert d'entité

* Quand une archive à importer est trop lourde, le message nomme la limite qui bloque vraiment, celle de Dolibarr ou celle de PHP. Il désignait toujours un réglage de PHP.
* Au-delà de la taille maximale d'envoi, Dolibarr annonce un fichier trop grand au lieu de refuser la page.

### Documents générés en arrière-plan

* Chaque document généré en arrière-plan écrivait un avertissement « headers already sent » dans le journal de PHP, dans tous les modules : c'est corrigé.

### Horaires et expéditions

* Un horaire dont un jour est resté vide provoquait une erreur fatale à la lecture : un jour vide se lit maintenant comme un jour sans horaire.
* Les expéditions ne créent plus de propriétés à la volée, ce que PHP 8.2 signalait et que PHP 9 refusera.

## Testez les nouveautés maintenant

**Allez modifier une unité de travail puis ouvrir son onglet Événements sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.17.0](https://github.com/Evarisk/Saturne/compare/23.17.0...23.18.0) et 23.18.0

* [#2134] [SaturneObject] feat: dire ce qu'un enregistrement a changé, avant et après [`33bfd74b`](https://github.com/Evarisk/Saturne/commit/33bfd74b)
* [#2156] [EntityTransfer] fix: signature de la doublure de traduction dans le test [`10df5faf`](https://github.com/Evarisk/Saturne/commit/10df5faf)
* [#2156] [EntityTransfer] fix: nommer la limite qui bloque l'import d'une archive trop lourde [`b0ad1a81`](https://github.com/Evarisk/Saturne/commit/b0ad1a81)
* [#2135] [Classes] fix: champs de SaturneExpedition déclarés, horaires lisibles quand un jour est vide [`a606f88a`](https://github.com/Evarisk/Saturne/commit/a606f88a)
* [#1180] [SaturneObject] fix: la date de modification suit les enregistrements [`45a9e6d1`](https://github.com/Evarisk/Saturne/commit/45a9e6d1)
* [#2154] [Document] fix: no more "headers already sent" warning for each document made in the background [`b275a4cb`](https://github.com/Evarisk/Saturne/commit/b275a4cb)
