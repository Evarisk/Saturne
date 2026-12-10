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
 * \file    core/tpl/documents/documents_action.tpl.php
 * \ingroup saturne
 * \brief   Template page for documents action.
 */

/**
 * The following vars must be defined:
 * Global     : $conf, $db, $hookmanager, $langs, $user,
 * Parameters : $action,
 * Objects    : $object, $document
 * Variable   : $permissiontoadd, $permissiontodelete, $shouldRedirect (optional)
 */

// Build doc action.
if (($action == 'builddoc' || GETPOST('forcebuilddoc')) && $permissiontoadd) {
    global $hookmanager;

    $outputLangs = $langs;
    $newLang = '';

    if (getDolGlobalInt('MAIN_MULTILANGS') && empty($newLang) && GETPOST('lang_id', 'aZ09')) {
        $newLang = GETPOST('lang_id', 'aZ09');
    }
    if (!empty($newLang)) {
        $outputLangs = new Translate('', $conf);
        $outputLangs->setDefaultLang($newLang);
    }

    // To be sure vars is defined.
    if (empty($hideDetails)) {
        $hideDetails = 0;
    }
    if (empty($hideDesc)) {
        $hideDesc = 0;
    }
    if (empty($hideRef)) {
        $hideRef = 0;
    }
    if (empty($moreParams)) {
        $moreParams = [];
    }

    if (GETPOST('forcebuilddoc')) {
        $model = saturne_get_default_model($db, $object->module, $document->element);
    } else {
        $model = GETPOST('model', 'alpha');
    }
    $model = str_replace($object->element . 'document_custom_odt', $object->element . 'document_odt', $model);

    $moreParams['object']   = $object;
    $moreParams['user']     = $user;
    $moreParams['zone']     = 'private';
    $constName              = get_class($object) . '::STATUS_LOCKED';
    $moreParams['specimen'] = 0;

    if (!empty($model)) {
        $parameters = ['model' => $model, 'outputlangs' => $outputLangs, 'hidedetails' => $hideDetails, 'hidedesc' => $hideDesc, 'hideref' => $hideRef, 'moreparams' => $moreParams];
        $hookmanager->executeHooks('saturneBuildDoc', $parameters, $object, $action);

        // Generation sent to the background by the documents box: the page answered the browser already, the job
        // tells the user how it goes
        require_once __DIR__ . '/../../../class/saturnedocumentgeneration.class.php';
        $generation = SaturneDocumentGeneration::current();
        if ($generation !== null) {
            $generation->startStep('document');
        }

        $result = $document->generateDocument($model, $outputLangs, $hideDetails, $hideDesc, $hideRef, $moreParams);
        if ($result <= 0) {
            if ($generation !== null) {
                $generation->abort(dol_string_nohtmltag(implode(' ', array_unique(array_filter(array_merge([$document->error], (array) $document->errors))))));
            }
            setEventMessages($document->error, $document->errors, 'errors');
            $action = '';
        } else {
            $documentType = explode('_odt', $model);
            if ($document->element != $documentType[0]) {
                $document->element = $documentType[0];
            }
            $fileName     = basename($document->last_main_doc);
            $relativePath = (empty($moreParams['modulePart']) ? $document->element . '/' : '') . (dol_strlen($object->ref) > 0 ? $object->ref . '/' : '') . $fileName;

            // A model does not always write in a folder of its name: the file tells where it is, when the model gives it
            $modulePart = !empty($moreParams['modulePart']) ? $moreParams['modulePart'] : (string) $object->module;
            $outputDir  = $conf->{$modulePart}->multidir_output[$conf->entity] ?? '';
            $filePath   = $document->result['fullpath'] ?? '';
            if (dol_strlen($outputDir) > 0 && basename($filePath) == $fileName && strpos($filePath, $outputDir . '/') === 0) {
                $relativePath = substr($filePath, strlen($outputDir) + 1);
            }

            $fileUrl = DOL_URL_ROOT . '/document.php?modulepart=' . $modulePart . '&file=' . urlencode($relativePath) . '&entity=' . $conf->entity;
            if ($generation !== null) {
                // Not every document class gives the full path of its file: the folder of the page tells it then
                if ((!dol_strlen($filePath) || !is_file($filePath)) && !empty($upload_dir)) {
                    $filePath = $upload_dir . '/' . $relativePath;
                }
                $generation->finish([['name' => $fileName, 'url' => $fileUrl, 'size' => is_file($filePath) ? (int) dol_filesize($filePath) : 0]]);
            }
            setEventMessages($langs->trans('FileGenerated') . ' - ' . '<a href="' . $fileUrl . '">' . $fileName . '</a>', []);
            $urlToRedirect = $_SERVER['REQUEST_URI'];
            $urlToRedirect = preg_replace('/#builddoc$/', '', $urlToRedirect);
            // To avoid infinite loop.
            $urlToRedirect = preg_replace('/action=builddoc&?/', '', $urlToRedirect);
            // To avoid infinite loop.
            $urlToRedirect = preg_replace('/forcebuilddoc=1&?/', '', $urlToRedirect);
            if (!isset($shouldRedirect) || $shouldRedirect) {
                header('Location: ' . $urlToRedirect);
                exit;
            }
        }
    }
}

// Remove file action.
if ($action == 'remove_file' && $permissiontodelete) {
    if (!empty($upload_dir)) {
        require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';

        $fileToDelete = GETPOST('file', 'alpha');
        $file         = $upload_dir . '/' . $fileToDelete;
        $result       = dol_delete_file($file, 0, 0, 0, $object);
        if ($result > 0) {
            setEventMessages($langs->trans('FileWasRemoved', $fileToDelete), []);
        } else {
            setEventMessages($langs->trans('ErrorFailToDeleteFile', $fileToDelete), [], 'errors');
        }

        // Make a redirect to avoid to keep the remove_file into the url that create side effects.
        $urlToRedirect = $_SERVER['REQUEST_URI'];
        $urlToRedirect = preg_replace('/#builddoc$/', '', $urlToRedirect);
        $urlToRedirect = preg_replace('/action=remove_file&?/', '', $urlToRedirect);

        header('Location: ' . $urlToRedirect);
        exit;
    } else {
        setEventMessages('BugFoundVarUploaddirnotDefined', [], 'errors');
    }
}
