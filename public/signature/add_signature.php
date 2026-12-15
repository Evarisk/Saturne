<?php

/* Copyright (C) 2021-2024 EVARISK <technique@evarisk.com>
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
 * \file    public/signature/add_signature.php
 * \ingroup saturne
 * \brief   Public page to add signature
 */

if (!defined('NOTOKENRENEWAL')) {
    define('NOTOKENRENEWAL', 1);
}
if (!defined('NOREQUIREMENU')) {
    define('NOREQUIREMENU', 1);
}
if (!defined('NOREQUIREHTML')) {
    define('NOREQUIREHTML', 1);
}
if (!defined('NOLOGIN')) { // This means this output page does not require to be logged
    define('NOLOGIN', 1);
}
if (!defined('NOCSRFCHECK')) { // We accept to go on this page from external website
    define('NOCSRFCHECK', 1);
}
if (!defined('NOIPCHECK')) { // Do not check IP defined into conf $dolibarr_main_restrict_ip
    define('NOIPCHECK', 1);
}
if (!defined('NOBROWSERNOTIF')) {
    define('NOBROWSERNOTIF', 1);
}

// Load Saturne environment
if (file_exists('../../saturne.main.inc.php')) {
    require_once __DIR__ . '/../../saturne.main.inc.php';
} elseif (file_exists('../../../saturne.main.inc.php')) {
    require_once __DIR__ . '/../../../saturne.main.inc.php';
} else {
    die('Include of saturne main fails');
}

// Get module parameters
$moduleName   = GETPOST('module_name', 'alpha');
$objectType   = GETPOST('object_type', 'alpha');
$documentType = GETPOST('document_type', 'alpha');

$moduleNameLowerCase = strtolower($moduleName);

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';

// Load Saturne libraries
require_once __DIR__ . '/../../class/saturnesignature.class.php';

// Global variables definitions
global $conf, $db, $hookmanager, $langs;

// Load translation files required by the page
saturne_load_langs();

// Get parameters
$trackID = GETPOST('track_id', 'aZ09');
$entity  = GETPOSTINT('entity');
$action  = GETPOST('action', 'aZ09');
$source  = GETPOST('source', 'aZ09');

// Initialize technical objects
$signatory = new SaturneSignature($db, $moduleNameLowerCase, $objectType);
$user      = new User($db);

$hookmanager->initHooks([$objectType . 'publicsignature', 'saturnepublicsignature', 'saturnepublicinterface', 'saturneglobal', 'globalcard']); // Note that conf->hooks_modules contains array

// The entity of the link is a number: the setup of the page is read for it
if (!isModEnabled('multicompany') || $entity <= 0) {
    $entity = $conf->entity;
}

$conf->setEntityValues($db, $entity);

// The track id is the only secret of this public page: without the signatory it designates, nothing is shown
// nor done. An empty one would load the signatories that have no link, and the link of a signatory removed from
// the object opens nothing anymore. The type of the URL names the class loaded below: it has to be the type of
// the object of the signatory, and nothing of a module is loaded before the signatory is known
if (
    empty($trackID) || $signatory->fetch(0, '', " AND signature_url = '" . $db->escape($trackID) . "'") <= 0
    || $signatory->status == SaturneSignature::STATUS_DELETED || $objectType !== $signatory->object_type
    || !preg_match('/^[a-z0-9_]+$/', $moduleNameLowerCase) || !preg_match('/^[a-z0-9_]+$/', $objectType)
) {
    accessforbidden('', 0, 0, 1);
}

// DoliMeet is now Doliopi: the links sent before the change name the former module, the signatory carries the current one
if ($moduleNameLowerCase === 'dolimeet' && $signatory->module_name === 'doliopi') {
    $moduleName          = $signatory->module_name;
    $moduleNameLowerCase = $signatory->module_name;
    $signatory->module   = $signatory->module_name;
    saturne_load_langs();
}

// The module may sit in any root of Dolibarr, next to Saturne or not: dol_buildpath() searches them all
$objectClassPath = dol_buildpath('/' . $moduleNameLowerCase . '/class/' . $objectType . '.class.php');
if (file_exists($objectClassPath)) {
    require_once $objectClassPath;
} else {
    die('Include of ' . $moduleNameLowerCase . ' class fails');
}

// Only the object of the signatory is opened: a class of the same name elsewhere would read another table
$classname = ucfirst($objectType);
if (!class_exists($classname) || !is_subclass_of($classname, 'CommonObject')) {
    accessforbidden('', 0, 0, 1);
}
$object = new $classname($db);
if ($object->fetch($signatory->fk_object) <= 0 || $object->element !== $signatory->object_type) {
    accessforbidden('', 0, 0, 1);
}

// Only a document generated for this object is offered, in one of its types and from the documents of its module
$document   = null;
$fileExists = false;
if (GETPOSTISSET('document_type') && in_array(dol_strtolower($documentType), saturne_get_object_document_types($db, $objectType), true)) {
    $documentClassPath = dol_buildpath('/' . $moduleNameLowerCase . '/class/' . $moduleNameLowerCase . 'documents/' . dol_strtolower($documentType) . '.class.php');
    if (file_exists($documentClassPath)) {
        require_once $documentClassPath;
        if (class_exists($documentType) && is_subclass_of($documentType, 'SaturneDocuments')) {
            $document   = new $documentType($db);
            $fileExists = true;
        }
    }
}

$upload_dir = $conf->$moduleNameLowerCase->multidir_output[$object->entity ?? 1];

// The page only signs what its view offers to sign: an object validated, waiting for its signatures
$validatedStatus          = defined(get_class($object) . '::STATUS_VALIDATED') ? constant(get_class($object) . '::STATUS_VALIDATED') : 1;
$objectAwaitingSignatures = $object->status == $validatedStatus || $object->status == 1;

/*
 * Actions
 */

$parameters = [];
$resHook    = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if ($resHook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

// Nothing is done while the public interface is off, its view then shows nothing either
if (empty($resHook) && getDolGlobalInt('SATURNE_ENABLE_PUBLIC_INTERFACE')) {
    if ($action == 'add_signature' && !$objectAwaitingSignatures) {
        setEventMessages($langs->trans('ErrorSignatureNotExpected'), [], 'errors');
        $action = '';
    }

    // Actions add_signature, builddoc, remove_file
    require_once __DIR__ . '/../../core/tpl/actions/signature_actions.tpl.php';
}

/*
 * View
 */

$title  = $langs->trans('Signature');
$moreJS = ['/saturne/js/includes/signature-pad.min.js'];

$conf->dol_hide_topmenu  = 1;
$conf->dol_hide_leftmenu = 1;

saturne_header(0, '', $title, '', '', 0, 0, $moreJS, [], '', 'page-public-card page-signature');

$moreParams['useConfirmation'] = 1;
require_once __DIR__ . '/../../core/tpl/signature/public_signature_view.tpl.php';

llxFooter('', 'public');
$db->close();
