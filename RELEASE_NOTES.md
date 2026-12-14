# [Saturne] [23.16.0] - Corriger un participant avant sa signature - Modèles de document dans l'ordre de leurs libellés

Description : un participant mal noté se corrige en un clic tant qu'il n'a pas signé, et sa fiche de contact ou d'utilisateur avec lui. Les listes de modèles de document suivent l'ordre de leurs libellés, et les boutons à confirmation des fiches fonctionnent dans DoliDroid, à commencer par DigiQuali.

## Nouvelles fonctionnalités et innovations

### Corriger un participant avant sa signature

* Sur l'onglet « Participants », un crayon apparaît dans la colonne Actions pour chaque participant qui n'a pas encore signé, tant que la fiche est en brouillon ou validée.
* Il ouvre une fenêtre avec le nom, le prénom, l'email et le téléphone du participant : une faute de frappe ou une adresse incomplète se corrige avant d'envoyer la demande de signature.
* La fiche d'origine, contact du tiers ou utilisateur Dolibarr, est corrigée en même temps si vous avez le droit de la modifier. Sinon, seul le participant l'est, et la fenêtre le dit avant l'enregistrement. Seuls les champs modifiés sont reportés sur la fiche.
* Un participant qui a signé n'a pas de crayon : sa signature reste attachée à ce qu'il a signé.
* Chaque correction laisse un événement dans l'agenda de l'objet, avec l'ancienne et la nouvelle valeur de chaque champ.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.16.0/participants-crayon.png" alt="Onglet Participants d'une réunion : trois participants, le crayon de la colonne Actions sur les deux qui n'ont pas signé, aucun sur celui qui a signé">

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.16.0/participant-fenetre.png" alt="Fenêtre Modifier le participant : nom, prénom, email et téléphone corrigés, avec la mention « La fiche du contact sera modifiée aussi » au-dessus des boutons Annuler et Enregistrer">

### Modèles de document dans l'ordre de leurs libellés

* La liste des modèles de document d'une fiche est triée sur les libellés affichés, dans l'ordre alphabétique, sans tenir compte des majuscules ni des accents. Elle suivait jusqu'ici les noms des fichiers. Le modèle présélectionné ne change pas.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.16.0/modeles-tries.png" alt="Liste des modèles de document d'une fiche de Digirisk dans l'ordre de leurs libellés : Fiche du registre, avec événements, avec événements et signature, avec signature, puis FT-A4-PORTRAIT">

### Société d'un rôle proposée dans l'ajout des participants

* En vue avancée du tableau des participants, un module peut présélectionner la société d'un rôle dans sa ligne d'ajout, avec ses contacts. Digirisk s'en servira pour l'entreprise extérieure d'un plan de prévention ou d'un permis de feu. Votre choix reste prioritaire.

## Améliorations & corrections

### Fiches

* Dans l'application DoliDroid, les boutons à confirmation des fiches (Valider, Réouvrir, Verrouiller, Cloner…) ne faisaient rien : ils ouvrent maintenant la confirmation. DigiQuali en profite à partir de sa version 23.8.0 ; Digirisk et DoliMeet suivront.
* La confirmation de réouverture disait « la modification de le contrôle » : elle dit « permet de modifier le contrôle et d'ajouter de nouveaux participants ».

### Listes

* Le filtre par étiquettes s'affiche aussi sur les listes dont le type d'étiquette ne porte pas le nom de l'objet : accidents, plans de prévention et permis de feu de Digirisk.
* La liste des objets d'une étiquette n'affiche plus les objets supprimés.

### Documents générés

* Le bouton de téléchargement de la notification « Prêt » et le lien du message « Fichier généré » ouvraient une page d'erreur quand le modèle n'écrit pas son fichier dans le dossier qui porte son nom : ils ouvrent le fichier.

### Compatibilité avec les autres modules

* Une page pouvait tomber en erreur quand un autre module prépare ses points d'accroche sans base de données, par exemple à l'envoi d'une facture électronique avec le module einvoicing : Saturne ne bloque plus la page.

## Testez les nouveautés maintenant

**Allez corriger un participant sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.15.0](https://github.com/Evarisk/Saturne/compare/23.15.0...23.16.0) et 23.16.0

* [#2124] [Hook] fix: mock DoliDB in the test (abstract in Dolibarr core, PHPStan) [`900e230d`](https://github.com/Evarisk/Saturne/commit/900e230d)
* [#2124] [Hook] fix: no fatal TypeError when a module builds a hook manager without database handler [`8a0be04b`](https://github.com/Evarisk/Saturne/commit/8a0be04b)
* [#764] [Attendants] fix: docblock lisible par PHPStan [`43f21a00`](https://github.com/Evarisk/Saturne/commit/43f21a00)
* [#764] [Attendants] feat: corriger un participant pas encore signé, et sa fiche, depuis une fenêtre [`1dd46b7d`](https://github.com/Evarisk/Saturne/commit/1dd46b7d)
* [#2121] [Documents] feat: modèles de document triés par libellé [`ed5636ca`](https://github.com/Evarisk/Saturne/commit/ed5636ca)
* [#2120] [Attendants] feat: société d'un rôle proposée par le module dans les lignes d'ajout [`b4edea12`](https://github.com/Evarisk/Saturne/commit/b4edea12)
* [#2118] [Langs] fix: confirmation de réouverture, « permet de modifier le contrôle » [`5383cd00`](https://github.com/Evarisk/Saturne/commit/5383cd00)
* [#2116] [Card] fix: boutons d'action à confirmation, un lien dans DoliDroid et sans JS [`9ea3b240`](https://github.com/Evarisk/Saturne/commit/9ea3b240)
* [#2112] [List] fix: filtre par étiquettes quand leur type ne porte pas le nom de l'objet, liste des objets d'une étiquette [`c4a96a6c`](https://github.com/Evarisk/Saturne/commit/c4a96a6c)
* [#2102] [Documents] fix: no reset of the generation result, PHPStan reads it as always empty [`1eda472b`](https://github.com/Evarisk/Saturne/commit/1eda472b)
* [#2102] [Documents] fix: ready document link broken when the model is not named after its folder [`8f833c5b`](https://github.com/Evarisk/Saturne/commit/8f833c5b)
