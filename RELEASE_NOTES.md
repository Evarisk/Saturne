# [Saturne] [23.17.0] - Session expirée : un message au lieu d'une page vide - Pages d'une liste aussi en bas

Description : quand la session ou le jeton de sécurité a expiré, vos pages restent lisibles et vous disent quoi faire. Les listes se parcourent aussi depuis le bas du tableau, et Saturne parle allemand.

## Nouvelles fonctionnalités et innovations

### Changer de page depuis le bas d'une liste

* La navigation entre les pages est répétée sous le tableau : plus besoin de remonter tout en haut pour passer à la page suivante. Elle n'apparaît que si la liste tient sur plusieurs pages.
* La barre de titre donne de nouveau le bon nombre de pages. Elle affichait « 1 / 1 » sur certaines listes qui en avaient plusieurs.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.17.0/pagination-bas.png" alt="Sous une liste : pages 1, 2, 3 et 4, puis la flèche de la page suivante">

### Saturne en allemand

* Tous les textes de Saturne sont traduits en allemand. Merci à jokr0815 pour cette traduction.

## Améliorations & corrections

### Session expirée

* Une action faite après l'expiration de la session, par exemple ajouter une évaluation depuis la liste des risques de Digirisk, vidait la page sans rien dire. Un message explique maintenant que rien n'a été enregistré et invite à recharger la page.
* Une recherche lancée sur une liste dont le jeton de sécurité a expiré affichait une page blanche. La liste s'affiche, avec l'avertissement de Dolibarr.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.17.0/session-expiree.png" alt="Liste des risques : message Votre session a expiré, rien n'a été enregistré, rechargez la page pour vous reconnecter puis recommencez">

### Notes de version

* Sous Dolibarr 24, la fenêtre des notes de version restait vide : elle affiche de nouveau les notes.
* Un seul bouton ouvre les notes de version sur l'accueil d'un module : celui du bandeau, puis celui du titre une fois le bandeau fermé. Le filtre par mois est retiré, la recherche et l'année restent.

<img src="https://raw.githubusercontent.com/nicolas-eoxia/Saturne/refs/heads/assets/release-23.17.0/notes-de-version.png" alt="Accueil de Digirisk après une mise à jour : le bandeau Note de mise à jour porte le seul bouton des notes de version">

### Tableaux de bord

* Fermer un bloc d'information pouvait provoquer une erreur la première fois : c'est corrigé.
* Masquer un graphique ou choisir un filtre pour la première fois n'écrit plus d'avertissement dans le journal.

### Signature

* Sur la page publique de signature, quand le document ne peut pas être généré, un message le dit et le bouton de téléchargement redevient cliquable. Il tournait sans fin.

### Textes en anglais

* Plusieurs textes restés en français sont traduits, et l'objet des emails contient de nouveau le nom de la société.

## Testez les nouveautés maintenant

**Allez parcourir une liste depuis le bas sur la démo : [https://demodoli.digirisk.com/](https://demodoli.digirisk.com/)**

## Comparaison des versions [23.16.0](https://github.com/Evarisk/Saturne/compare/23.16.0...23.17.0) et 23.17.0

* [#2147] [CI] fix: PHPStan, $_POST peut ne plus exister [`dba3e82d`](https://github.com/Evarisk/Saturne/commit/dba3e82d)
* [#2148] [Dashboard] fix: préférence de tableau de bord absente, avertissement ou erreur fatale [`d5ac952f`](https://github.com/Evarisk/Saturne/commit/d5ac952f)
* [#2147] [Export] fix: page blanche sur une liste quand le jeton de sécurité a expiré [`17d4135b`](https://github.com/Evarisk/Saturne/commit/17d4135b)
* [#2143] [CI] fix: signalement de Phan sur l'ordre des arguments [`897b605e`](https://github.com/Evarisk/Saturne/commit/897b605e)
* [#2143] [CI] add: refuser un formulaire, un lien d'action ou un appel AJAX sans jeton CSRF [`4cf03177`](https://github.com/Evarisk/Saturne/commit/4cf03177)
* [#2144] [ReleaseNotes] rework: un seul bouton à la fois, filtre par mois retiré [`6554147a`](https://github.com/Evarisk/Saturne/commit/6554147a)
* [#2141] [Signature] fix: page publique, message et bouton rendu quand la génération du document échoue [`8c6d4284`](https://github.com/Evarisk/Saturne/commit/8c6d4284)
* [#2139] [JS] fix: session expirée, une action AJAX affiche un message au lieu de vider la page [`2895ba38`](https://github.com/Evarisk/Saturne/commit/2895ba38)
* [#2136] [Langs] fix: en_US, « Configurable data: %s », company name in the email subject and strings left in French [`42b9e6a3`](https://github.com/Evarisk/Saturne/commit/42b9e6a3)
* [#2114] [Lang] add: German strings for the attendant edit window, and title and email subject fixes [`7d8a35f9`](https://github.com/Evarisk/Saturne/commit/7d8a35f9)
* [#2132] [ReleaseNotes] fix: jeton CSRF envoyé par la fenêtre des notes de version (403 en Dolibarr 24) [`892836b0`](https://github.com/Evarisk/Saturne/commit/892836b0)
* [#2130] [List] feat: pagination aussi en bas des listes, nombre de pages juste dans la barre de titre [`fc745a9a`](https://github.com/Evarisk/Saturne/commit/fc745a9a)
* [#2114] [Lang] add: German translation (de_DE) [`273dab01`](https://github.com/Evarisk/Saturne/commit/273dab01)
