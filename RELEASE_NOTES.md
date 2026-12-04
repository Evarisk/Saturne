# [Saturne] [23.13.0] - Onglets d'administration regroupés - Transfert d'entité complet

Description : les pages d'administration regroupent leurs onglets, comme les fiches depuis la 23.12.0, en commençant par celles de Saturne. Le transfert d'une entité vers une autre instance emmène désormais contacts, droits, modèles, temps passés et mouvements de stock sans manquer de mémoire, et plusieurs erreurs PHP disparaissent.

## Nouvelles fonctionnalités et innovations

### Administration

* Les pages d'administration regroupent leurs onglets, comme les fiches depuis la 23.12.0 : la barre n'affiche plus qu'un onglet par groupe, et les onglets du groupe ouvert s'affichent juste en dessous, sur toute la largeur de la page. Les pages et leurs adresses ne changent pas.
* L'administration de Saturne passe à trois groupes : **Outils** (Bibliothèque médias, Transfert d'entité, Maintenance, Redirections, Javascripts), **Écosystème** (modules Evarisk, modules Eoxia, Contribution) et **Paramètres** (Réglages, À propos).
* Dans les modules, le groupe **Paramètres** réunit Réglages, Interface publique, Documents, PWA et À propos, et ferme toujours la barre : on le retrouve au même endroit dans chaque module. Une barre de six onglets ou moins reste à plat.
* Les prochaines versions de DigiQuali, Digirisk, DoliMeet, DoliSIRH et ReedCRM regroupent ainsi leur administration.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.13.0/onglets-admin-groupes.png" alt="Administration de Saturne : trois onglets (Outils, Écosystème, Paramètres), le groupe Outils ouvert et ses cinq sous-onglets en pastilles sous la barre, Bibliothèque médias en surbrillance">

### Pour les modules

* Un module peut créer ses groupes d'utilisateurs par défaut, avec leurs droits, à son activation. Chaque groupe n'est créé qu'une fois : renommé, retouché ou supprimé à la main, il reste tel quel aux activations suivantes, et un groupe du même nom déjà présent est repris sans toucher à ses droits. Première utilisation : les groupes Commercial et Direction commerciale de ReedCRM.
* Les applications mobiles (PWA) des modules disposent d'un bandeau commun « Installer l'application », avec une aide pas à pas quand le navigateur n'offre pas de bouton d'installation (iPhone, iPad, Firefox). Le bandeau disparaît quand l'application est déjà installée, et pour la session après « Plus tard ».
* Le mail de signature d'un participant passe par une fonction commune : un module peut l'envoyer à plusieurs participants d'un coup (action de masse des sessions de DoliMeet). Depuis la page des participants, l'envoi ne change pas.

## Améliorations & corrections

### Transfert d'entité

* Le transfert emmène aussi les contacts des objets, les droits des utilisateurs et des groupes, les modèles de documents, les temps passés et les mouvements de stock, qu'il fallait jusqu'ici reprendre à la main après l'import.
* L'import ne retire plus de l'instance cible que les constantes présentes dans l'export : celles posées par l'installation et par l'activation des modules sur la cible sont gardées.
* L'export d'une grosse entité ne s'arrête plus sur une erreur de mémoire : les tables à gros contenus (signatures, textes longs) sont lues par petits lots, et chaque lot reprend après le dernier lu au lieu de tout relire.

### Médias

* Les enregistrements audio du bloc média sont gardés sur toutes les pages qui l'affichent, et plus seulement sur la page de démonstration de Saturne. Ils sont enregistrés sous leur vrai format (WebM ou MP4 selon le navigateur), et seul un son est accepté.
* Quand l'IA ne peut pas lire une photo, la baguette affiche un triangle jaune d'avertissement au lieu d'une croix : la lecture n'a pas abouti et peut être relancée.
* Les photos liées affichées hors d'un module prennent la taille réglée dans Saturne, sans avertissement PHP.

### Pages partagées

* Les pages Agenda, Documents, Notes, Participants et Signature appelées sans leurs paramètres affichent « Paramètres incorrects » au lieu d'une erreur fatale.

### Documents

* Une signature qui n'est pas une image lisible (fichier vide ou abîmé) est laissée de côté à la génération du document, sans avertissement PHP, et signalée dans le journal de Dolibarr.

### Compatibilité

* Plus d'avertissement d'obsolescence sous PHP 8.5 sur l'accueil de Saturne.

## Testez les nouveautés maintenant

**Allez voir les onglets regroupés de l'administration de Saturne sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.12.0](https://github.com/Evarisk/Saturne/compare/23.12.0...23.13.0) et 23.13.0

* [#2060] [Tabs] feat: onglets regroupés sur toutes les barres, pages d'administration comprises [`44499760`](https://github.com/Evarisk/Saturne/commit/44499760)
* [#2058] [Medias] fix: l'audio du bloc média est enregistré par le gabarit commun, sous son vrai format [`1b0b2541`](https://github.com/Evarisk/Saturne/commit/1b0b2541)
* [#2055] [Medias] fix: plus de warnings « Undefined property _MEDIA_MAX_WIDTH_LARGE » dans saturne_show_medias_linked() [`1eb9f168`](https://github.com/Evarisk/Saturne/commit/1eb9f168)
* [#2043] [Documents] fix: signature qui n'est pas une image lisible laissée de côté sans avertissement, curl_close() retiré [`c2881836`](https://github.com/Evarisk/Saturne/commit/c2881836)
* Evarisk/dolimeet#817 [Signature] rework: envoi du mail de signature d'un participant dans saturne_send_signature_email() [`d7a6a189`](https://github.com/Evarisk/Saturne/commit/d7a6a189)
* [#2051] [EntityTransfer] fix: export lu par pages adaptées aux colonnes et par clé, sans dépasser la mémoire [`54d74629`](https://github.com/Evarisk/Saturne/commit/54d74629)
* [#2049] [EntityTransfer] fix: contacts, droits, modèles, temps et stock suivent l'entité, la purge garde les constantes de la cible [`281143e0`](https://github.com/Evarisk/Saturne/commit/281143e0)
* [#2047] [PWA] add: bandeau « Installer l'application » commun aux PWA des modules [`8d0429b8`](https://github.com/Evarisk/Saturne/commit/8d0429b8)
* [#2045] [Documents] fix: pied de page sans objet chargé (page refusée) sans avertissement [`28ce00dc`](https://github.com/Evarisk/Saturne/commit/28ce00dc)
* [#2045] [Vues] fix: pages partagées sans module_name ou object_type refusées proprement, plus d'erreur fatale [`e6545dcc`](https://github.com/Evarisk/Saturne/commit/e6545dcc)
* Eoxia/reedcrm#422 [Medias] fix: lecture IA d'une photo en échec signalée par un triangle jaune, plus par une croix [`08507184`](https://github.com/Evarisk/Saturne/commit/08507184)
* [#2032] [Module] feat: créer les groupes d'utilisateurs par défaut d'un module à son activation [`237000bb`](https://github.com/Evarisk/Saturne/commit/237000bb)
