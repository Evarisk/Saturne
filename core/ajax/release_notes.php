<?php

/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program.  If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    core/ajax/release_notes.php
 * \ingroup saturne
 * \brief   Release notes of a module for the modal of its index (js/modules/releaseNotes.js): list of the releases,
 *          filtered by the words searched (action=list), notes of one release (action=get)
 */

if (!defined('NOTOKENRENEWAL')) {
    define('NOTOKENRENEWAL', '1');
}
if (!defined('NOREQUIREMENU')) {
    define('NOREQUIREMENU', '1');
}
if (!defined('NOREQUIREHTML')) {
    define('NOREQUIREHTML', '1');
}
if (!defined('NOREQUIREAJAX')) {
    define('NOREQUIREAJAX', '1');
}

// Load Saturne environment
if (file_exists('../../saturne.main.inc.php')) {
    require_once __DIR__ . '/../../saturne.main.inc.php';
} elseif (file_exists('../../../saturne.main.inc.php')) {
    require_once __DIR__ . '/../../../saturne.main.inc.php';
} else {
    die('Include of saturne main fails');
}

require_once __DIR__ . '/../../class/saturnereleasenotes.class.php';

global $db, $langs, $user;

$langs->loadLangs(['errors', 'saturne@saturne']);

// A notice printed on the way would break the JSON: the answer drops whatever came before it
ob_start();

/**
 * Answer the page and stop
 *
 * @param  array<string, mixed> $data     Answer
 * @param  int                  $httpCode HTTP code
 * @return void
 */
function saturne_release_notes_answer(array $data, int $httpCode = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    top_httphead('application/json');
    http_response_code($httpCode);
    echo json_encode($data);
    exit;
}

$action     = GETPOST('action', 'aZ09');
$moduleName = GETPOST('module', 'aZ09');
$tag        = GETPOST('tag', 'alphanohtml');
$search     = GETPOST('search', 'alphanohtml');

// The module comes from the page, the owner of its repository from its descriptor, the repository from the index of
// the module (core/tpl/index/index_view.tpl.php): a request names no repository, it cannot make the server ask
// GitHub for any other, nor fill the cache with them
$moduleNameLowerCase = strtolower($moduleName);
if (!preg_match('/^[A-Za-z0-9]+$/', $moduleName) || !isModEnabled($moduleNameLowerCase) || !$user->hasRight($moduleNameLowerCase, 'read')) {
    saturne_release_notes_answer(['error' => $langs->transnoentities('NotEnoughPermissions')], 403);
}
if (!getDolGlobalInt('SATURNE_SHOW_PATCH_NOTE_FROM_GITHUB')) {
    saturne_release_notes_answer(['error' => $langs->transnoentities('ReleaseNotesDisabled')], 403);
}

$descriptor = dol_buildpath('/' . $moduleNameLowerCase . '/core/modules/mod' . $moduleName . '.class.php');
if (!file_exists($descriptor)) {
    saturne_release_notes_answer(['error' => $langs->transnoentities('ReleaseNotesModuleNotFound')], 404);
}
require_once $descriptor;
$className = 'mod' . $moduleName;
if (!class_exists($className) || !is_subclass_of($className, 'DolibarrModules')) {
    saturne_release_notes_answer(['error' => $langs->transnoentities('ReleaseNotesModuleNotFound')], 404);
}
$modModule = new $className($db);

$owner      = (string) $modModule->editor_name;
$repository = (string) ($_SESSION['saturne_release_notes_repository'][$moduleName] ?? $moduleNameLowerCase);
if (!SaturneReleaseNotes::isValidName($owner) || !SaturneReleaseNotes::isValidName($repository)) {
    saturne_release_notes_answer(['error' => $langs->transnoentities('ErrorBadParameters')], 400);
}

// Shared by every entity: the releases are public, and each entity asking for its own would spend the calls
$releaseNotes = new SaturneReleaseNotes($owner, $repository, DOL_DATA_ROOT . '/saturne/temp/releasenotes');
$installed    = (string) $modModule->version;
$answer       = $releaseNotes->fetchReleases($installed);
if ($answer === null) {
    saturne_release_notes_answer(['error' => $langs->transnoentities('ReleaseNotesUnreachable'), 'releasesUrl' => $releaseNotes->getReleasesUrl()], 502);
}

if ($action == 'list') {
    $releases = [];
    foreach (SaturneReleaseNotes::filter($answer['releases'], $search) as $release) {
        $releases[] = [
            'tag'        => $release['tag'],
            'title'      => $release['title'],
            'date'       => $release['date'],
            'prerelease' => $release['prerelease'],
            'installed'  => $release['tag'] === $installed,
            'newer'      => version_compare($release['tag'], $installed, '>'),
        ];
    }

    saturne_release_notes_answer([
        'releases'    => $releases,
        'total'       => count($answer['releases']),
        'installed'   => $installed,
        'stale'       => $answer['stale'],
        'fetchedAt'   => dol_print_date($answer['fetchedAt'], 'dayhour', 'tzuser'),
        'releasesUrl' => $releaseNotes->getReleasesUrl(),
    ]);
} elseif ($action == 'get') {
    foreach ($answer['releases'] as $release) {
        if ($release['tag'] === $tag) {
            saturne_release_notes_answer([
                'tag'        => $release['tag'],
                'title'      => $release['title'],
                'date'       => $release['date'],
                'prerelease' => $release['prerelease'],
                'installed'  => $release['tag'] === $installed,
                'newer'      => version_compare($release['tag'], $installed, '>'),
                'url'        => $release['url'],
                'html'       => SaturneReleaseNotes::render($release['body']),
            ]);
        }
    }

    saturne_release_notes_answer(['error' => $langs->transnoentities('ReleaseNotesNotFound', $tag)], 404);
}

saturne_release_notes_answer(['error' => $langs->transnoentities('ErrorBadParameters')], 400);
