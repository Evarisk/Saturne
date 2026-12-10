<?php

/* Copyright (C) 2022-2023 EVARISK <technique@evarisk.com>
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 *  \file       view/saturne_document.php
 *  \ingroup    saturne
 *  \brief      Tab of documents linked to generic element
 */

// Load Saturne environment
if (file_exists('../saturne.main.inc.php')) {
    require_once __DIR__ . '/../saturne.main.inc.php';
} elseif (file_exists('../../saturne.main.inc.php')) {
    require_once __DIR__ . '/../../saturne.main.inc.php';
} else {
    die('Include of saturne main fails');
}

// Get module parameters
$moduleName = GETPOST('module_name', 'aZ09');
$objectType = GETPOST('object_type', 'aZ09');
saturne_check_shared_page_parameters($moduleName, $objectType);
$moduleNameLowerCase = strtolower($moduleName);

// Libraries
require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.formfile.class.php';

require_once dol_buildpath('/' . $moduleNameLowerCase . '/class/' . $objectType . '.class.php');
require_once dol_buildpath('/' . $moduleNameLowerCase . '/lib/' . $moduleNameLowerCase . '_' . $objectType . '.lib.php');

// Global variables definitions
global $conf, $db, $hookmanager, $langs, $user;

// Load translation files required by the page
saturne_load_langs(['other']);

// Get parameters
$id          = GETPOST('id', 'int');
$ref         = GETPOST('ref', 'alpha');
$action      = GETPOST('action', 'aZ09');
$cancel      = GETPOST('cancel', 'aZ09');
$confirm     = GETPOST('confirm', 'aZ09');
$backtopage  = GETPOST('backtopage', 'alpha');
$showNav     = GETPOST('show_nav', 'int');
$handlePhoto = GETPOST('handle_photo', 'alpha');
$subaction   = GETPOST('subaction', 'alpha');

// Get pagination parameters
$limit     = GETPOST('limit', 'int') ? GETPOST('limit', 'int') : $conf->liste_limit;
$sortfield = GETPOST('sortfield', 'aZ09comma');
$sortorder = GETPOST('sortorder', 'aZ09comma');
$page      = GETPOSTISSET('pageplusone') ? (GETPOST('pageplusone') - 1) : GETPOST('page', 'int');

// If $page is not defined, or '' or -1
if (empty($page) || $page == -1) {
    $page = 0;
}

$offset   = $limit * $page;
$pageprev = $page - 1;
$pagenext = $page + 1;

if (!$sortfield) {
    $sortfield = 'name';
}
if (!$sortorder) {
    $sortorder = 'ASC';
}

// Initialize technical objects
$className   = ucfirst($objectType);
$object      = new $className($db);
$extrafields = new ExtraFields($db);

$hookmanager->initHooks([$objectType . 'document', $object->element . 'document', 'saturneglobal', 'globalcard']);

// Fetch optionals attributes and labels
$extrafields->fetch_name_optionals_label($object->table_element);

// Load object
// Must be included, not include_once. Include fetch and fetch_thirdparty but not fetch_optionals
include DOL_DOCUMENT_ROOT . '/core/actions_fetchobject.inc.php';

if ($id > 0 || !empty($ref)) {
    $upload_dir = $conf->$moduleNameLowerCase->multidir_output[$object->entity ?: $conf->entity] . '/' . $object->element . '/' . get_exdir(0, 0, 0, 1, $object);
}

// Security check - Protection if external user
$permissiontoread = $user->hasRight($moduleNameLowerCase, $objectType, 'read');
$permissiontoadd  = $user->hasRight($moduleNameLowerCase, $objectType, 'write');

saturne_check_access($permissiontoread, $object);

/*
*  Actions
*/

$parameters = ['id' => $id];
$resHook    = $hookmanager->executeHooks('doActions', $parameters, $object, $action);
if ($resHook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($resHook)) {
    // Must be included, not include_once
    include DOL_DOCUMENT_ROOT . '/core/actions_linkedfiles.inc.php';

    // Actions set_thirdparty, set_project
    require_once __DIR__ . '/../core/tpl/actions/banner_actions.tpl.php';
}

/*
* View
*/

$title   = $langs->trans('Files') . ' - ' . $langs->trans(ucfirst($object->element));
$helpUrl = 'FR:Module_' . $moduleName;
$reshook  = $hookmanager->executeHooks('saturneCustomHeaderFunction', $parameters, $object, $action);

if ($reshook > 0) {
    $customHeaderFunction = $hookmanager->resPrint;
    $customHeaderFunction($title, $helpUrl);
} else {
    saturne_header($hookmanager->resArray['loadMediaGallery'] ?? 0, '', $title, $helpUrl, '', 0, 0, [], [], '', 'mod-' . $object->module . '-' . $object->element . ' page-list bodyforlist ' . ($hookmanager->resArray['moreCSSOnBody'] ?? ''));
}

if ($id > 0 || !empty($ref)) {
    saturne_get_fiche_head($object, 'document', $title);
    // handle_photo is the module's choice, made like its card: an object may have no photo field (Digirisk standard: company logo given by a hook)
    saturne_banner_tab($object, 'ref', '', dol_strlen($showNav) > 0 ? $showNav : 1, 'ref', 'ref', method_exists($object, 'getMoreHtmlRef') ? $object->getMoreHtmlRef($object->id) : '', dol_strlen($handlePhoto) > 0);

    // Build file list
    $filearray = dol_dir_list($upload_dir, 'files', 0, '', '(\.meta|_preview.*\.png)$', $sortfield, (strtolower($sortorder) == 'desc' ? SORT_DESC : SORT_ASC), 1);
    $totalsize = 0;
    foreach ($filearray as $file) {
        $totalsize += $file['size'];
    }

    print '<div class="fichecenter">';
    print '<table class="border centpercent tableforfield">';
    // Number of files
    print '<tr><td class="titlefield">' . $langs->trans('NbOfAttachedFiles') . '</td><td colspan="3">' . count($filearray) . '</td></tr>';
    // Total size
    print '<tr><td>' . $langs->trans('TotalSizeOfAttachedFiles') . '</td><td colspan="3">' . dol_print_size($totalsize, 1, 1) . '</td></tr>';
    print '</table>';
    print '</div>';

    print dol_get_fiche_end();

    $modulepart    = $moduleNameLowerCase;
    $param         = '&module_name=' . urlencode($moduleName) . '&object_type=' . urlencode($object->element);
    $urlbacktopage = $_SERVER['PHP_SELF'] . '?id=' . $object->id . $param;
    $param        .= '&backtopage=' . urlencode($urlbacktopage);
    $moreparam     = $param;

    $relativepathwithnofile = $object->element . '/' . dol_sanitizeFileName($object->ref) . '/';

    // Drag & drop hint label, injected into the upload zone by saturne.document.js
    print '<span id="saturne-drop-files-label" class="hidden">' . dol_escape_htmltag($langs->trans('DropFilesHere')) . '</span>';

    require_once DOL_DOCUMENT_ROOT . '/core/tpl/document_actions_post_headers.tpl.php';
}

// End of page
llxFooter();
$db->close();
