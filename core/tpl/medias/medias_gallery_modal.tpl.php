<?php

/* Copyright (C) 2023 EVARISK <technique@evarisk.com>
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
 * \file    core/tpl/medias/object/medias_gallery_modal.tpl.php
 * \ingroup saturne
 * \brief   Saturne medias gallery modal
 */

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT . '/ecm/class/ecmdirectory.class.php';
require_once DOL_DOCUMENT_ROOT . '/ecm/class/ecmfiles.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/functions2.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';

// Global variables definitions
global $action, $conf, $db, $hookmanager, $langs, $mediaGalleryAjax, $mediaListInPage, $moduleName, $moduleNameLowerCase, $moduleNameUpperCase, $subaction, $user;

// The library of a module is for its logged in users only: a public page gets neither the gallery nor
// its actions, which would let anyone read, change or remove the medias of the module
if (defined('NOLOGIN') || !is_object($user) || empty($user->id)) {
    return;
}

$libraryCanRead  = saturne_media_library_can($moduleNameLowerCase, 'read');
$libraryCanWrite = saturne_media_library_can($moduleNameLowerCase, 'write');

if (!$libraryCanRead) {
    return;
}

// Actions changing the library or the medias of the records ask for a right to write on the module
if (!$libraryCanWrite && in_array($subaction, ['uploadPhoto', 'add_img', 'addFiles', 'editObjectMedia', 'assignMedias', 'setMediaDescription', 'describeMediaAI', 'unlinkMediaFromRecord', 'delete_files', 'unlinkFile', 'addToFavorite', 'regenerate_thumbs', 'syncMediaLibrary'], true)) {
    $subaction = '';
}

// Initialize technical objects
$ecmdir  = new EcmDirectory($db);
$ecmfile = new EcmFiles($db);

// Initialize view objects
$form = new Form($db);

// Array for the sizes of thumbs
$mediaSizes = ['mini', 'small', 'medium', 'large'];

// Folders a media of a record may be found in, the browser only ever names one of them
$mediaRecordRoots = array_values(array_filter([
    $conf->$moduleNameLowerCase->multidir_output[$conf->entity] ?? '',
    $conf->ecm->multidir_output[$conf->entity] . '/' . $moduleNameLowerCase,
]));

/**
 * Tell whether a folder given by the browser lies inside the folders of the module
 *
 * @param  string $folder   Absolute folder
 * @param  array  $roots    Folders the module owns
 * @return bool             True when inside one of them
 */
$mediaFolderIsInside = function (string $folder, array $roots): bool {
    $realFolder = realpath($folder);
    if ($realFolder === false) {
        return false;
    }

    foreach ($roots as $root) {
        $realRoot = realpath($root);
        if ($realRoot !== false && strpos(str_replace('\\', '/', $realFolder) . '/', str_replace('\\', '/', $realRoot) . '/') === 0) {
            return true;
        }
    }

    return false;
};

/**
 * Load a record from the class name the browser sends: only a class of the module, or of a type the
 * library gives its medias to, and a Dolibarr object at that
 *
 * @param  string $className Class name
 * @param  int    $objectId  Id of the record, 0 for a record not created yet
 * @return CommonObject|null Record, null when the class is unknown or the record missing
 */
$mediaLoadRecord = function (string $className, int $objectId) use ($db, $moduleNameLowerCase) {
    $foundClass = '';
    $classFiles = dol_dir_list(dol_buildpath('/' . $moduleNameLowerCase . '/class', 0), 'files', 1, '^' . preg_quote(dol_strtolower(basename($className)), '/') . '\.class\.php$');
    if (!empty($classFiles)) {
        require_once $classFiles[0]['fullname'];
        $foundClass = $className;
    } else {
        foreach (saturne_get_media_library_targets($moduleNameLowerCase) as $objectMetadata) {
            if (!empty($objectMetadata['class_name']) && dol_strtolower($objectMetadata['class_name']) === dol_strtolower($className)) {
                if (!class_exists($objectMetadata['class_name']) && !empty($objectMetadata['class_path'])) {
                    dol_include_once('/' . $objectMetadata['class_path']);
                }
                $foundClass = $objectMetadata['class_name'];
                break;
            }
        }
    }

    if ($foundClass === '' || !class_exists($foundClass) || !is_subclass_of($foundClass, 'CommonObject')) {
        return null;
    }

    $record = new $foundClass($db);

    return ($objectId <= 0 || $record->fetch($objectId) > 0) ? $record : null;
};

if (!(isset($error) && $error) && $subaction == 'uploadPhoto' && getDolGlobalString('MAIN_UPLOAD_DOC')) {
    // Define relativepath and upload_dir
    $relativepath                                             = $moduleNameLowerCase . '/medias';
    $uploadDir                                                = $conf->ecm->dir_output . '/' . $relativepath;

    if (is_array($_FILES['userfile']['tmp_name'])) {
        $userfiles = $_FILES['userfile']['tmp_name'];
    } else {
        $userfiles                                           = array($_FILES['userfile']['tmp_name']);
    }

    $addedMedias = [];

    foreach ($userfiles as $key => $userfile) {
        $error = 0;

        // The library only holds images, told by their content: the drop zone and the picker already
        // leave the other files out, a file chosen as "all files" must not slip in
        if (!empty($_FILES['userfile']['tmp_name'][$key]) && strpos((string) (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['userfile']['tmp_name'][$key]), 'image/') !== 0) {
            $error++;
            $errorMessage = $langs->transnoentitiesnoconv('ErrorFileNotAnImage') . ' : ' . dol_escape_htmltag((string) ($_FILES['userfile']['name'][$key] ?? ''));
            setEventMessages($errorMessage, null, 'errors');
            $submitFileErrorText = ['message' => $errorMessage, 'code' => '1337'];
            continue;
        }

        if (empty($_FILES['userfile']['tmp_name'][$key])) {
            $error++;
            $maxUploadSizeMo = round(getDolGlobalInt('MAIN_UPLOAD_DOC') / 1024, 1);
            $linkToSettings = '<a href="' . DOL_URL_ROOT . '/admin/security_file.php?mainmenu=home&leftmenu=setup_security" target="_blank" style="text-decoration: underline;">' . $langs->trans("Setup") . '</a>';
            $errorMessage = $langs->transnoentitiesnoconv('ErrorThisFileSizeTooLarge', (string) ($_FILES['userfile']['name'][$key] ?? '')) . ' (' . $maxUploadSizeMo . ' Mo) - ' . $linkToSettings;

            if ($_FILES['userfile']['error'][$key] == 1 || $_FILES['userfile']['error'][$key] == 2) {
                setEventMessages($errorMessage, null, 'errors');
                $submitFileErrorText = array('message' => $errorMessage, 'code' => '1337');
            } else {
                setEventMessages($errorMessage, null, 'errors');
                $submitFileErrorText = array('message' => $errorMessage, 'code' => '1337');
            }
        }

        if (! $error) {
            $tmpName  = $_FILES['userfile']['tmp_name'][$key];
            $origName = (string) ($_FILES['userfile']['name'][$key] ?? '');
            if (!empty($tmpName)) {
                require_once DOL_DOCUMENT_ROOT . '/core/lib/images.lib.php';
                $finfo    = new finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->file($tmpName);
                if (strpos($mimeType, 'image/') !== 0 || $mimeType === 'image/svg+xml' || image_format_supported($origName) < 0) {
                    $error++;
                    setEventMessages($langs->trans('ErrorFileNotAnImage'), null, 'errors');
                    $submitFileErrorText = array('message' => $langs->trans('ErrorFileNotAnImage'), 'code' => '1337');
                }
            }
        }

        if (! $error) {
            $generatethumbs = 1;
            // An edited media is sent back under its own name: it must replace the original
            // instead of landing beside it as a numbered copy
            $allowOverwrite = GETPOSTINT('overwritemedia');
            // The file is stored under its sanitized name, the one the thumbs and the agenda must use
            $uploadedName = saturne_media_stored_name((string) $_FILES['userfile']['name'][$key]);
            // Weight of the media before its retouch: a record copy of that weight is the same media
            $previousSize = ($allowOverwrite && dol_is_file($uploadDir . '/' . $uploadedName)) ? dol_filesize($uploadDir . '/' . $uploadedName) : 0;

            $res = dol_add_file_process($uploadDir, $allowOverwrite, 1, 'userfile', '', null, '', $generatethumbs);
            if ($res > 0) {
                // Create thumbs, with the same sizes as the media blocks and the records use
                foreach (['medium', 'large'] as $size) {
                    saturne_vignette($uploadDir . '/' . $uploadedName, getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($size)), getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($size)), '_' . $size);
                }
                $result = $ecmdir->changeNbOfFiles('+');

                // A media retouched in the library is retouched on the records still holding it untouched;
                // a record that annotated its own copy keeps it, as a retouch made on a record stays there
                if ($previousSize > 0) {
                    $retouchSettings = saturne_get_media_library_settings($moduleNameLowerCase);
                    foreach (saturne_get_record_medias($moduleNameLowerCase, $retouchSettings['folders']) as $recordMedia) {
                        if ($recordMedia['name'] !== $uploadedName || dol_filesize($recordMedia['fullname']) != $previousSize) {
                            continue;
                        }

                        if (dol_copy($uploadDir . '/' . $uploadedName, $recordMedia['fullname'], '0', 1) > 0) {
                            foreach ($mediaSizes as $size) {
                                saturne_vignette($recordMedia['fullname'], getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($size)), getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($size)), '_' . $size);
                            }
                        }
                    }
                }

                // An edited media comes back under its own name: replacing a file is not adding one
                if (empty($allowOverwrite)) {
                    $addedMedias[] = $uploadedName;
                }
            } else {
                setEventMessages($langs->transnoentitiesnoconv("ErrorThisFileExists", (string) ($_FILES['userfile']['name'][$key] ?? ''), $langs->transnoentitiesnoconv("File")), null, 'errors');
                $submitFileErrorText = array('message' => $langs->transnoentities('ErrorThisFileExists', (string) ($_FILES['userfile']['name'][$key] ?? '')), 'code' => '1337');
            }
        }
    }

    saturne_media_library_event($addedMedias);
}

if ($subaction == 'add_img') {
    global $object;

    $data = json_decode(file_get_contents('php://input'), true);

    $encodedImage = explode(',', $data['img'])[1];
    $decodedImage = base64_decode($encodedImage);
    $pathToECMImg = $conf->ecm->dir_output . '/' . $moduleNameLowerCase . '/medias';
    $fileName     = dol_print_date(dol_now(), 'dayhourlog') . '_img.png';

    if (!dol_is_dir($pathToECMImg)) {
        dol_mkdir($pathToECMImg);
    }

    file_put_contents($pathToECMImg . '/' . $fileName, $decodedImage);
    addFileIntoDatabaseIndex($pathToECMImg, $fileName, $pathToECMImg . '/' . $fileName);

    if (dol_strlen($object->ref) > 0) {
        $pathToObjectImg = $conf->$moduleNameLowerCase->multidir_output[$conf->entity] . '/' . $object->element . '/' . $object->ref . '/' . $data['objectSubdir'];
        if (saturne_favorite_media_needs_update($object, $data['objectSubType'], $pathToObjectImg)) {
            $object->setValueFrom($data['objectSubType'], $fileName, '', '', 'text', '', $user);
        }
    } else {
        $modObjectName       = dol_strtoupper($moduleNameLowerCase) . '_' . dol_strtoupper($object->element) . '_ADDON';
        $numberingModuleName = [$object->element => getDolGlobalString($modObjectName)];
        if ($numberingModuleName[$data['objectType']] != '') {
            list($modObject) = saturne_require_objects_mod($numberingModuleName, $moduleNameLowerCase);
            $pathToObjectImg = $conf->$moduleNameLowerCase->multidir_output[$conf->entity] . '/' . $object->element . '/tmp/' . $modObject->prefix . '0/' . $data['objectSubdir'];
        } else {
            $pathToObjectImg = $conf->$moduleNameLowerCase->multidir_output[$conf->entity] . '/' . $data['objectType'] . '/tmp/' . $data['objectSubdir'] . '/';
        }
    }

    if (!dol_is_dir($pathToObjectImg)) {
        dol_mkdir($pathToObjectImg);
    }

    dol_copy($pathToECMImg . '/' . $fileName, $pathToObjectImg . '/' . $fileName);

    // Create thumbs
    foreach ($mediaSizes as $size) {
        $confWidth  = 'SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($size);
        $confHeight = 'SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($size);
        saturne_vignette($pathToECMImg . '/' . $fileName, $conf->global->$confWidth, $conf->global->$confHeight, '_' . $size);
        saturne_vignette($pathToObjectImg . '/' . $fileName, $conf->global->$confWidth, $conf->global->$confHeight, '_' . $size);
    }
}

if ($subaction == 'addFiles') {
    $data = json_decode(file_get_contents('php://input'), true);

    $objectType = dol_sanitizeFileName((string) ($data['objectType'] ?? ''));
    $objectId   = (int) ($data['objectId'] ?? 0);

    // The class comes from the browser: only a class of the objects metadata is instantiated, and the
    // sub folder may not climb out of the folder of the record
    $object = $mediaLoadRecord($objectType, $objectId);
    $data['objectSubdir']  = str_replace('..', '', (string) ($data['objectSubdir'] ?? ''));
    $data['objectSubtype'] = (string) ($data['objectSubtype'] ?? '');
    $data['filenames']     = (string) ($data['filenames'] ?? '');
}

if ($subaction == 'addFiles' && $object !== null) {
    $pathToECMImg = $conf->ecm->multidir_output[$conf->entity] . '/' . $moduleNameLowerCase . '/medias';
    if (!dol_is_dir($pathToECMImg)) {
        dol_mkdir($pathToECMImg);
    }

    if (dol_strlen($object->ref) > 0) {
        $pathToObjectImg = $conf->$moduleNameLowerCase->multidir_output[$conf->entity] . '/' . $objectType . '/' . $object->ref . '/' . $data['objectSubdir'];
    } else {
        $modObjectName       = dol_strtoupper($moduleNameLowerCase) . '_' . dol_strtoupper($objectType) . '_ADDON';
        $numberingModuleName = [$objectType => getDolGlobalString($modObjectName)];
        if ($numberingModuleName[$objectType] != '') {
            list($modObject) = saturne_require_objects_mod($numberingModuleName, $moduleNameLowerCase);
            $pathToObjectImg = $conf->$moduleNameLowerCase->multidir_output[$conf->entity] . '/' . $objectType . '/tmp/' . $modObject->prefix . '0/' . $data['objectSubdir'];
        } else {
            $pathToObjectImg = $conf->$moduleNameLowerCase->multidir_output[$conf->entity] . '/' . $objectType . '/tmp/' . $data['objectSubdir'] . '/';
        }
    }

    if (!dol_is_dir($pathToObjectImg)) {
        dol_mkdir($pathToObjectImg);
    }

    if (strpos($data['filenames'], 'vVv') !== false) {
        $fileNames = explode('vVv', $data['filenames']);
        array_pop($fileNames);
    } else {
        $fileNames = [$data['filenames']];
    }

    if (!empty($fileNames)) {
        // The subtype names the field holding the favorite media, a field the record really has: the
        // answers of a DigiQuali control name their photo folder with it instead
        $favoriteField       = (!empty($object->fields[$data['objectSubtype']]) || property_exists($object, $data['objectSubtype'])) ? $data['objectSubtype'] : '';
        $favoriteNeedsUpdate = $favoriteField !== '' && saturne_favorite_media_needs_update($object, $favoriteField, $pathToObjectImg);
        foreach ($fileNames as $fileName) {
            $fileName = dol_sanitizeFileName($fileName);
            if ($favoriteNeedsUpdate) {
                $object->$favoriteField = $fileName;
                $favoriteNeedsUpdate    = false;
            }

            dol_copy($pathToECMImg . '/' . $fileName, $pathToObjectImg . '/' . $fileName);

            // Create thumbs
            foreach ($mediaSizes as $size) {
                saturne_vignette($pathToObjectImg . '/' . $fileName, getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($size)), getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($size)), '_' . $size);
            }
        }
        if ($objectId > 0) {
            if ($favoriteField !== '') {
                $object->setValueFrom($favoriteField, $object->$favoriteField, '', '', 'text', '', $user);
            }

            // The medias now belong to the object: record it in its agenda
            $object->context['medias'] = $fileNames;
            $object->call_trigger('SATURNE_MEDIA_LINK', $user);
        }
    }
}

// An edited media is written back over the file it came from, in the folder of the object that
// owns it: the shared gallery library keeps the untouched original
if ($subaction == 'editObjectMedia' && getDolGlobalString('MAIN_UPLOAD_DOC')) {
    $objectType = GETPOST('object_type', 'aZ09');
    $objectId   = GETPOSTINT('object_id');
    $objectSubDir = str_replace('..', '', GETPOST('object_subdir', 'alphanohtml'));
    $fileName   = dol_sanitizeFileName(GETPOST('file_name', 'alphanohtml'));

    $object = $objectId > 0 ? $mediaLoadRecord($objectType, $objectId) : null;
    if ($object !== null && dol_strlen($fileName) > 0 && !empty($_FILES['userfile']['tmp_name'][0])) {
        $filePath = saturne_object_media_dir($object, $objectType, $objectSubDir) . '/' . $fileName;

        // Only a media already sitting there may be replaced, never a path the caller made up
        if (dol_is_file($filePath) && dol_move_uploaded_file($_FILES['userfile']['tmp_name'][0], $filePath, 1) > 0) {
            foreach ($mediaSizes as $size) {
                $confWidth  = 'SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($size);
                $confHeight = 'SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($size);
                saturne_vignette($filePath, $conf->global->$confWidth, $conf->global->$confHeight, '_' . $size);
            }
        }
    }
}

// Records a pending media can be assigned to, answered as JSON to the list view
if ($subaction == 'listMediaTargets') {
    require_once __DIR__ . '/../../../lib/object.lib.php';

    // Named apart from object_type, which the host pages read for their own object. Only the types a
    // media of this library may go to are listed
    $targetTypes    = saturne_get_media_library_targets($moduleNameLowerCase);
    $targetMetadata = $targetTypes[GETPOST('media_target_type', 'aZ09')] ?? [];
    $targetSearch   = trim(GETPOST('media_target_search', 'alphanohtml'));
    $targets        = [];

    // A module may declare a column its table lacks (a Digirisk risk has no label): the query
    // would fail and leave the list empty, so only the columns the table really has are read
    $targetTable     = MAIN_DB_PREFIX . ($targetMetadata['table_element'] ?? '');
    $targetHasColumn = function (string $column) use ($db, $targetTable): bool {
        $resColumn = $db->DDLDescTable($targetTable, $column);

        return $resColumn && $db->num_rows($resColumn) > 0;
    };

    // The name field may list several columns ('ref, label'), the first one names the record
    $nameField  = trim(explode(',', $targetMetadata['name_field'] ?? '')[0]);
    $labelField = trim($targetMetadata['label_field'] ?? '');

    if (!empty($targetMetadata['table_element']) && dol_strlen($nameField) > 0 && $targetHasColumn($nameField)) {
        $sql  = 'SELECT t.rowid, t.' . $nameField . ' as target_name';
        $sql .= (dol_strlen($labelField) > 0 && $labelField != $nameField && $targetHasColumn($labelField)) ? ', t.' . $labelField . ' as target_label' : '';
        $sql .= ' FROM ' . $targetTable . ' as t';

        $sql .= ' WHERE 1 = 1';

        // Not every table of the list is entity aware, so the scope is only added when it is
        if ($targetHasColumn('entity')) {
            $sql .= ' AND t.entity IN (' . getEntity($targetMetadata['table_element']) . ')';
        }

        // The list shows the latest records, a search reaches the older ones
        if (dol_strlen($targetSearch) > 0) {
            $sql .= natural_search(array_filter(['t.' . $nameField, (dol_strlen($labelField) > 0 && $labelField != $nameField && $targetHasColumn($labelField)) ? 't.' . $labelField : '']), $targetSearch);
        }

        $sql .= ' ORDER BY t.rowid DESC LIMIT 100';

        $resql = $db->query($sql);
        if ($resql) {
            while ($obj = $db->fetch_object($resql)) {
                // Several objects name and label the same column, showing it twice reads as a bug
                $label = $obj->target_name;
                $label .= (!empty($obj->target_label) && $obj->target_label != $obj->target_name) ? ' - ' . $obj->target_label : '';
                // A long label would stretch the select past the footer, the full one stays in the title
                $label  = dol_trunc($label, 60);
                $targets[] = ['id' => $obj->rowid, 'label' => $label];
            }
        }
    }
}

// Catch up of the library on the medias the records hold. A slice at a time: a large module would
// outlast the time a request may run, the browser calls again until it is done
if ($subaction == 'syncMediaLibrary' && $user->admin) {
    $librarySettings = saturne_get_media_library_settings($moduleNameLowerCase);
    $librarySync     = saturne_sync_media_library($moduleNameLowerCase, $librarySettings['excluded'], $librarySettings['folders'], microtime(true) + 20);

    // Wrapped like the other short answers: the browser looks for the span inside the answer
    echo '<div class="saturne-media-ajax-answer"><span id="saturne-sync-media-library-response" class="hidden">' . json_encode($librarySync) . '</span></div>';
    exit;
}

// Assign pending medias to a record, the way the gallery does for a single one
if ($subaction == 'assignMedias') {
    $data = json_decode(file_get_contents('php://input'), true);

    require_once __DIR__ . '/../../../lib/object.lib.php';

    $targetType     = (string) ($data['objectType'] ?? '');
    $targetId       = (int) ($data['objectId'] ?? 0);
    $targetFiles    = (array) ($data['filenames'] ?? []);
    // Only a type the library may give its medias to: a record of another module would never show them
    $targetMetadata = saturne_get_media_library_targets($moduleNameLowerCase)[$targetType] ?? [];

    if ($targetId > 0 && !empty($targetFiles) && !empty($targetMetadata['class_name'])) {
        dol_include_once('/' . $targetMetadata['class_path']);

        $targetClass  = $targetMetadata['class_name'];
        $targetObject = new $targetClass($db);

        if ($targetObject->fetch($targetId) > 0) {
            // The record picked in the list names the success message, even when its medias are
            // kept on another one
            $pickedObject = $targetObject;

            // The folder the record shows its medias from: a Digirisk risk displays the photos of its
            // last assessment, an accident the ones of its photos/ folder
            $libraryTarget = saturne_media_library_target($moduleNameLowerCase, $targetObject, $targetType);
            $targetObject  = $libraryTarget['object'];
            $targetDir     = $libraryTarget['dir'];
            $favoriteField = $libraryTarget['favorite_field'];

            $libraryDir = $conf->ecm->multidir_output[$conf->entity] . '/' . $moduleNameLowerCase . '/medias';

            if (!dol_is_dir($targetDir)) {
                dol_mkdir($targetDir);
            }

            $assigned = [];
            foreach ($targetFiles as $targetFile) {
                $targetFile = dol_sanitizeFileName($targetFile);

                if (empty($targetFile) || !dol_is_file($libraryDir . '/' . $targetFile)) {
                    continue;
                }

                if (dol_copy($libraryDir . '/' . $targetFile, $targetDir . '/' . $targetFile) <= 0) {
                    continue;
                }

                foreach ($mediaSizes as $size) {
                    $confWidth  = 'SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($size);
                    $confHeight = 'SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($size);
                    saturne_vignette($targetDir . '/' . $targetFile, getDolGlobalInt($confWidth), getDolGlobalInt($confHeight), '_' . $size);
                }

                $assigned[] = $targetFile;
            }

            $langs->load('medias@saturne');

            if (!empty($assigned)) {
                // Lists only show the favorite media: a record left without one would keep
                // showing no photo at all. Only a record storing a favorite has one to set.
                if (!empty($targetObject->fields[$favoriteField]) && saturne_favorite_media_needs_update($targetObject, $favoriteField, $targetDir)) {
                    $targetObject->setValueFrom($favoriteField, $assigned[0], '', '', 'text', '', $user);
                }

                $targetObject->context['medias'] = $assigned;
                $targetObject->call_trigger('SATURNE_MEDIA_LINK', $user);
                $msg = $langs->trans(count($assigned) > 1 ? 'MediasAssignedToRecord' : 'MediaAssignedToRecord', implode(', ', $assigned), $pickedObject->ref);
                print '<div class="saturne-media-ajax-answer"><span id="saturne-assign-medias-response" class="hidden">' . dol_escape_htmltag(json_encode(['success' => true, 'message' => $msg])) . '</span></div>';
                exit;
            }
            // A media removed from the library meanwhile is not there to copy any more
            print '<div class="saturne-media-ajax-answer"><span id="saturne-assign-medias-response" class="hidden">' . dol_escape_htmltag(json_encode(['success' => false, 'message' => $langs->trans('MediasNoLongerInLibrary')])) . '</span></div>';
            exit;
        }
    }
    // Wrapped like the other short answers: the browser looks for the span inside the answer
    print '<div class="saturne-media-ajax-answer"><span id="saturne-assign-medias-response" class="hidden">' . dol_escape_htmltag(json_encode(['success' => false])) . '</span></div>';
    exit;
}

// Description of a library media, kept in the ECM index next to the file
if ($subaction == 'setMediaDescription') {
    $data = json_decode(file_get_contents('php://input'), true);

    $mediaName = dol_sanitizeFileName($data['filename'] ?? '');

    if (dol_strlen($mediaName) > 0) {
        $mediaRelative = $moduleNameLowerCase . '/medias';
        // The index keeps the path from the documents root: the entity folder comes first outside the main entity
        $mediaIndexed  = saturne_media_library_index_path($moduleNameLowerCase);
        $mediaPath     = $conf->ecm->multidir_output[$conf->entity] . '/' . $mediaRelative . '/' . $mediaName;

        if (dol_is_file($mediaPath)) {
            // A media added outside the gallery may not be indexed yet, index it before describing it
            if ($ecmfile->fetch(0, '', $mediaIndexed . '/' . $mediaName) <= 0) {
                addFileIntoDatabaseIndex($conf->ecm->multidir_output[$conf->entity] . '/' . $mediaRelative, $mediaName, $mediaPath);
                $ecmfile->fetch(0, '', $mediaIndexed . '/' . $mediaName);
            }

            if ($ecmfile->id > 0) {
                // A plain text, shown back as is in the list
                $ecmfile->description = dol_string_nohtmltag((string) ($data['description'] ?? ''), 0);
                $ecmfile->update($user);
            }
        }
    }
}

// Description of a library media written by the AI module, kept in the ECM index as a typed one
if ($subaction == 'describeMediaAI') {
    $data = json_decode(file_get_contents('php://input'), true);

    $mediaName = dol_sanitizeFileName($data['filename'] ?? '');
    $mediaPath = $conf->ecm->multidir_output[$conf->entity] . '/' . $moduleNameLowerCase . '/medias/' . $mediaName;
    $aiAnswer  = dol_strlen($mediaName) > 0 ? saturne_media_ai_describe($mediaPath) : ['success' => false, 'error' => $langs->transnoentities('ErrorFileNotAnImage')];

    if ($aiAnswer['success']) {
        $mediaIndexed = saturne_media_library_index_path($moduleNameLowerCase);
        if ($ecmfile->fetch(0, '', $mediaIndexed . '/' . $mediaName) <= 0) {
            addFileIntoDatabaseIndex(dirname($mediaPath), $mediaName, $mediaPath);
            $ecmfile->fetch(0, '', $mediaIndexed . '/' . $mediaName);
        }
        if ($ecmfile->id > 0) {
            $ecmfile->description = $aiAnswer['description'];
            $ecmfile->update($user);
        }
    }

    print '<div class="saturne-media-ajax-answer"><span id="saturne-describe-media-response" class="hidden">' . dol_escape_htmltag(json_encode($aiAnswer)) . '</span></div>';
    exit;
}

// Take a media off a record without touching the library copy: the media simply goes back to
// being pending. The files are found the way the list found them, wherever the record keeps them
// (a sub folder, a folder the module declares), so no path travels in from the browser.
if ($subaction == 'unlinkMediaFromRecord') {
    $data = json_decode(file_get_contents('php://input'), true);

    $unlinkElement  = dol_sanitizeFileName($data['element'] ?? '');
    $unlinkRef      = dol_sanitizeFileName($data['ref'] ?? '');
    $unlinkFileName = dol_sanitizeFileName($data['filename'] ?? '');

    if (dol_strlen($unlinkElement) > 0 && dol_strlen($unlinkRef) > 0 && dol_strlen($unlinkFileName) > 0) {
        $unlinkSettings = saturne_get_media_library_settings($moduleNameLowerCase);
        $unlinkDirs     = [];

        foreach (saturne_get_record_medias($moduleNameLowerCase, $unlinkSettings['folders']) as $recordMedia) {
            if ($recordMedia['name'] !== $unlinkFileName || strpos($recordMedia['relativename'], $unlinkElement . '/' . $unlinkRef . '/') !== 0) {
                continue;
            }

            $unlinkDir = dirname($recordMedia['fullname']);
            dol_delete_file($recordMedia['fullname']);

            foreach ($mediaSizes as $size) {
                $unlinkThumb = $unlinkDir . '/thumbs/' . saturne_get_thumb_name($unlinkFileName, $size);

                if (dol_is_file($unlinkThumb)) {
                    dol_delete_file($unlinkThumb);
                }
            }

            $unlinkDirs[] = $unlinkDir;
        }

        // The record displayed that media: hand the role over to one it still holds
        $unlinkRecord  = saturne_media_record_object($moduleNameLowerCase, $unlinkElement, $unlinkRef);
        $favoriteField = $unlinkSettings['favorite_fields'][$unlinkElement] ?? 'photo';

        if (!empty($unlinkDirs) && $unlinkRecord !== null && property_exists($unlinkRecord, $favoriteField) && $unlinkRecord->$favoriteField == $unlinkFileName) {
            $remainingFiles = [];
            foreach (dol_dir_list($unlinkDirs[0], 'files', 0, '', '(\.meta|_preview.*\.png)$', 'date', SORT_DESC) as $remainingFile) {
                if (image_format_supported($remainingFile['name']) >= 0) {
                    $remainingFiles[] = $remainingFile['name'];
                }
            }
            $unlinkRecord->$favoriteField = $remainingFiles[0] ?? '';

            $unlinkRecord->setValueFrom($favoriteField, $unlinkRecord->$favoriteField, '', '', 'text', '', $user);
        }
    }
}

if ($subaction == 'delete_files') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (strpos($data['filenames'], 'vVv') !== false) {
        $fileNames = explode('vVv', $data['filenames']);
        array_pop($fileNames);
    } else {
        $fileNames = [$data['filenames']];
    }

    if (!empty($fileNames)) {
        $deleteIndexPath = saturne_media_library_index_path($moduleNameLowerCase);

        foreach ($fileNames as $fileName) {
            $fileName       = dol_sanitizeFileName($fileName);
            $pathToECMPhoto = $conf->ecm->multidir_output[$conf->entity] . '/' . $moduleNameLowerCase . '/medias/' . $fileName;
            if (dol_strlen($fileName) > 0 && is_file($pathToECMPhoto)) {
                foreach ($mediaSizes as $size) {
                    $thumbName = $conf->ecm->multidir_output[$conf->entity] . '/' . $moduleNameLowerCase . '/medias/thumbs/' . saturne_get_thumb_name($fileName, $size);
                    if (is_file($thumbName)) {
                        unlink($thumbName);
                    }
                }
                unlink($pathToECMPhoto);

                // Its line in the ECM index goes too: a later media of the same name would inherit its
                // description and its origin
                if ($ecmfile->fetch(0, '', $deleteIndexPath . '/' . $fileName) > 0) {
                    $ecmfile->delete($user);
                }
            }
        }
    }
}

if ($subaction == 'unlinkFile') {
    $data = json_decode(file_get_contents('php://input'), true);

    // The folder comes from the browser: only a folder of the module, or one it declares for its
    // records, may lose a file, and only the file itself, never a path
    $unlinkFileSettings = saturne_get_media_library_settings($moduleNameLowerCase);
    $unlinkFolder       = (string) ($data['filepath'] ?? '');
    $unlinkFileName     = basename((string) ($data['filename'] ?? ''));
    $unlinkAllowed      = dol_strlen($unlinkFileName) > 0 && $mediaFolderIsInside($unlinkFolder, array_merge($mediaRecordRoots, array_values($unlinkFileSettings['folders'])));

    if ($unlinkAllowed && is_file($unlinkFolder . '/' . $unlinkFileName)) {
        unlink($unlinkFolder . '/' . $unlinkFileName);

        foreach ($mediaSizes as $size) {
            $thumbName = $unlinkFolder . '/thumbs/' . saturne_get_thumb_name($unlinkFileName, $size);
            if (is_file($thumbName)) {
                unlink($thumbName);
            }
        }
    }

    $object = ($unlinkAllowed && (int) ($data['objectId'] ?? 0) > 0) ? $mediaLoadRecord((string) ($data['objectType'] ?? ''), (int) $data['objectId']) : null;
    $objectSubtype = (string) ($data['objectSubtype'] ?? '');

    if ($object !== null && dol_strlen($objectSubtype) > 0 && property_exists($object, $objectSubtype) && $object->$objectSubtype == $unlinkFileName) {
        $fileArray = dol_dir_list($unlinkFolder, 'files');
        $object->$objectSubtype = count($fileArray) > 0 ? $fileArray[0]['name'] : '';
        $object->setValueFrom($objectSubtype, $object->$objectSubtype, '', '', 'text', '', $user);
    }
}

if ($subaction == 'addToFavorite') {
    $data = json_decode(file_get_contents('php://input'), true);

    $object        = (int) ($data['objectId'] ?? 0) > 0 ? $mediaLoadRecord((string) ($data['objectType'] ?? ''), (int) $data['objectId']) : null;
    $objectSubtype = (string) ($data['objectSubtype'] ?? '');

    if ($object !== null && dol_strlen($objectSubtype) > 0 && property_exists($object, $objectSubtype)) {
        $object->$objectSubtype = dol_sanitizeFileName((string) ($data['filename'] ?? ''));
        $object->setValueFrom($objectSubtype, $object->$objectSubtype, '', '', 'text', '', $user);
    }
}

if (!(isset($error) && $error) && $subaction == 'pagination') {
    $data = json_decode(file_get_contents('php://input'), true);

    $offset       = $data['offset'];
    $pagesCounter = $data['pagesCounter'];

    $loadedPageArray = saturne_load_pagination($pagesCounter, [], $offset);
}

if (!(isset($error) && $error) && $subaction == 'toggleTodayMedias') {
    $toggleValue = GETPOSTINT('toggle_today_medias');

    $tabparam['SATURNE_MEDIA_GALLERY_SHOW_TODAY_MEDIAS'] = $toggleValue;

    dol_set_user_param($db, $conf, $user, $tabparam);
    $user->conf->SATURNE_MEDIA_GALLERY_SHOW_TODAY_MEDIAS = $toggleValue;
}

if (!(isset($error) && $error) && $subaction == 'toggleUnlinkedMedias') {
    $toggleValue = GETPOSTINT('toggle_unlinked_medias');

    $tabparam['SATURNE_MEDIA_GALLERY_SHOW_UNLINKED_MEDIAS'] = $toggleValue;

    dol_set_user_param($db, $conf, $user, $tabparam);
    $user->conf->SATURNE_MEDIA_GALLERY_SHOW_UNLINKED_MEDIAS = $toggleValue;
}

if (!(isset($error) && $error) && $subaction == 'regenerate_thumbs') {
    $data = json_decode(file_get_contents('php://input'), true);

    // Only a media of the module gets its thumbs built again
    $thumbsSource = (string) ($data['fullname'] ?? '');
    if (is_file($thumbsSource) && image_format_supported($thumbsSource) >= 0 && $mediaFolderIsInside(dirname($thumbsSource), $mediaRecordRoots)) {
        foreach ($mediaSizes as $size) {
            saturne_vignette($thumbsSource, getDolGlobalInt('SATURNE_MEDIA_MAX_WIDTH_' . dol_strtoupper($size)), getDolGlobalInt('SATURNE_MEDIA_MAX_HEIGHT_' . dol_strtoupper($size)), '_' . $size);
        }
    }
}

if (!empty($submitFileErrorText) && is_array($submitFileErrorText)) {
    print '<input class="error-medias" value="' . htmlspecialchars(json_encode($submitFileErrorText)) . '">';
}

// A call of the library list asks for one piece of the page only: saturne_header() answers it before
// drawing the page, with that piece alone
if (!empty($mediaGalleryAjax)) {
    print '<div class="saturne-media-ajax-answer">';
    if ($subaction == 'pendingMedias') {
        // The media page lists the whole library or its pending medias, the gallery only the pending ones
        $pendingOnly = empty($mediaListInPage) || !GETPOSTISSET('pending') || GETPOSTINT('pending');
        print '<div class="saturne-media-tab-pane" data-tab="pending" data-loaded="1">';
        require __DIR__ . '/medias_pending_list.tpl.php';
        print '</div>';
    }
    if ($subaction == 'listMediaTargets') {
        print '<select class="saturne-pending-target-options hidden">';
        print '<option value=""></option>';
        foreach ($targets as $target) {
            print '<option value="' . (int) $target['id'] . '">' . dol_escape_htmltag($target['label']) . '</option>';
        }
        print '</select>';
    }
    print '</div>';
    exit;
}

$mediaResolutionParts = explode('-', getDolGlobalString('SATURNE_MEDIA_RESOLUTION_USED'));
$mediaResolution      = explode('x', $mediaResolutionParts[1] ?? '1920x1080');

require_once __DIR__ . '/media_editor_modal.tpl.php';

// Clicking a media hands it over to the photo editor, whose markup must be on the page
include __DIR__ . '/photo_editor_modal.tpl.php'; ?>

<!-- START MEDIA GALLERY MODAL -->
<div class="wpeo-modal modal-photo<?php echo !empty($mediaListInPage) ? ' media-gallery-library-page' : ''; ?>" id="media_gallery" data-id="<?php echo (isset($object) && $object) ? $object->id : 0 ?>"
     data-label-added-one="<?php echo dol_escape_htmltag($langs->trans('MediaAddedWithSuccess')); ?>"
     data-label-added-many="<?php echo dol_escape_htmltag($langs->trans('MediasAddedWithSuccess', '%s')); ?>"
     data-label-send-error="<?php echo dol_escape_htmltag($langs->trans('ErrorWhileSendingAFile')); ?>"
     data-label-confirm-title="<?php echo dol_escape_htmltag($langs->trans('MediaConfirmationTitle')); ?>" data-label-yes="<?php echo dol_escape_htmltag($langs->trans('Yes')); ?>" data-label-no="<?php echo dol_escape_htmltag($langs->trans('No')); ?>"
     data-label-delete-confirm="<?php echo dol_escape_htmltag($langs->trans('DeleteSelectedMediasConfirm', '%s')); ?>">
    <div class="modal-container wpeo-modal-event">
        <!-- Covers the gallery while files are dragged over it: dropping them adds them to the library -->
        <div class="media-gallery-dropzone" data-label-ignored="<?php echo dol_escape_htmltag($langs->trans('DroppedFilesNotImages', '%s')); ?>">
            <i class="fas fa-cloud-upload-alt"></i>
            <span><?php echo $langs->trans('DropMediasHere'); ?></span>
        </div>
        <!-- Modal-Header -->
        <div class="modal-header media-gallery-header">
                        <div class="media-gallery-title-wrapper" style="display: flex; flex-direction: column; align-items: center; margin-right: 10px;">
                <h2 class="modal-title" style="text-transform: none; margin-bottom: 0; line-height: 1;"><?php echo $langs->trans('MediaGallery')?></h2>
                <?php
                $maxUploadSizeMo = round(getDolGlobalInt('MAIN_UPLOAD_DOC') / 1024, 1);
                $linkToSettings = DOL_URL_ROOT . '/admin/security_file.php?mainmenu=home&leftmenu=setup_security';
                ?>
                <a href="<?php echo $linkToSettings; ?>" target="_blank" class="media-gallery-max-size" style="font-size: 0.65rem; color: #888; text-decoration: none; margin-top: 2px;">(<?php echo $maxUploadSizeMo; ?> Mo)</a>
            </div>
            
            <div class="media-gallery-search-container">
                <div class="wpeo-autocomplete">
                    <label class="autocomplete-label" for="search_in_gallery">
                        <i class="autocomplete-icon-before fas fa-search"></i>
                        <input id="search_in_gallery" placeholder="<?php echo $langs->trans('Search') . '...' ?>" class="autocomplete-search-input" type="text" />
                    </label>
                </div>
            </div>

            <div class="media-gallery-actions">
                <!-- Toggle Unlinked -->
                <?php if (getDolGlobalInt('SATURNE_MEDIA_GALLERY_SHOW_ALL_MEDIA_INFOS')) : ?>
                    <span class="media-header-action" title="<?php echo dol_escape_htmltag($langs->trans('ShowOnlyUnlinkedMedias')); ?>">
                        <?php if (isset($user->conf->SATURNE_MEDIA_GALLERY_SHOW_UNLINKED_MEDIAS) && $user->conf->SATURNE_MEDIA_GALLERY_SHOW_UNLINKED_MEDIAS) : ?>
                            <span id="del_unlinked_medias" value="0" class="linkobject toggle-unlinked-medias"><i class="fas fa-link" style="color:var(--color-primary);"></i></span>
                        <?php else : ?>
                            <span id="set_unlinked_medias" value="1" class="linkobject toggle-unlinked-medias"><i class="fas fa-link" style="color:#aaa;"></i></span>
                        <?php endif; ?>
                    </span>
                <?php endif; ?>
                
                <!-- Toggle Today -->
                <span class="media-header-action" title="<?php echo dol_escape_htmltag($langs->trans('ShowOnlyMediasAddedToday')); ?>">
                    <?php if (isset($user->conf->SATURNE_MEDIA_GALLERY_SHOW_TODAY_MEDIAS) && $user->conf->SATURNE_MEDIA_GALLERY_SHOW_TODAY_MEDIAS) : ?>
                        <span id="del_today_medias" value="0" class="linkobject toggle-today-medias"><i class="fas fa-calendar-day" style="color:var(--color-primary);"></i></span>
                    <?php else : ?>
                        <span id="set_today_medias" value="1" class="linkobject toggle-today-medias"><i class="fas fa-calendar-day" style="color:#aaa;"></i></span>
                    <?php endif; ?>
                </span>

                <?php if ($user->admin) : ?>
                    <!-- Catch up on the medias the records hold -->
                    <div class="wpeo-button button-bordered button-main button-size-small button-radius-2 sync-media-library" title="<?php echo dol_escape_htmltag($langs->trans('SyncMediaLibrary')); ?>" data-label-done="<?php echo dol_escape_htmltag($langs->trans('SyncMediaLibraryDone', '%s', '%s', '%s', '%s')); ?>" data-label-error="<?php echo dol_escape_htmltag($langs->trans('SyncMediaLibraryError')); ?>">
                        <i class="fas fa-sync-alt"></i> <?php echo $langs->trans('SyncMediaLibraryButton'); ?>
                    </div>
                <?php endif; ?>

                <?php // A reader browses the library: adding to it asks for a right to write
                if ($libraryCanWrite) : ?>
                <label for="add_media_to_gallery" class="media-add-btn" title="<?php echo dol_escape_htmltag($langs->trans('AddFile')); ?>">
                    <i class="fas fa-plus"></i>
                </label>
                <input type="file" id="add_media_to_gallery" class="hidden" name="userfile[]" multiple accept="image/*" style="display:none;">
                <?php endif; ?>
                <input type="hidden" name="token" value="<?php echo newToken(); ?>">
                
                <div class="modal-close"><i class="fas fa-times"></i></div>
            </div>
        </div>
        <!-- Modal-Content -->
        <div class="modal-content" id="modalMediaGalleryContent">
            <div class="messageSuccessSendPhoto notice hidden">
                <div class="wpeo-notice notice-success send-photo-success-notice">
                    <div class="notice-content">
                        <div class="notice-title"><?php echo $langs->trans('PhotoWellSent') ?></div>
                    </div>
                    <div class="notice-close"><i class="fas fa-times"></i></div>
                </div>
            </div>
            <div class="messageErrorSendPhoto notice hidden">
                <div class="wpeo-notice notice-error send-photo-error-notice">
                    <div class="notice-content">
                        <div class="notice-title"><?php echo $langs->trans('PhotoNotSent') ?></div>
                        <div class="notice-subtitle"></div>
                    </div>
                    <div class="notice-close"><i class="fas fa-times"></i></div>
                </div>
            </div>
            
            <div id="progressBarContainer" style="display: none;">
                <div id="progressBarText">
                    <span class="upload-filename"></span>
                    <span class="upload-count"></span>
                </div>
                <div id="progressBarTrack">
                    <div id="progressBar"></div>
                </div>
            </div>
            <?php // The media page lists the pending medias itself: a single gallery tab would lead nowhere
            if (empty($mediaListInPage)) : ?>
            <div class="saturne-media-tabs">
                <span class="saturne-media-tab active" data-tab="gallery"><i class="fas fa-th"></i> <?php echo $langs->trans('Gallery'); ?></span>
                <span class="saturne-media-tab" data-tab="pending"><i class="fas fa-hourglass-half"></i> <?php echo $langs->trans('PendingMedias'); ?></span>
            </div>
            <?php endif; ?>
            <div class="saturne-media-tab-pane" data-tab="gallery">
                <div class="ecm-photo-list-content">
                    <?php
                    $relativepath = $moduleNameLowerCase . '/medias/thumbs';
                    print saturne_show_medias($moduleNameLowerCase, 'ecm', $conf->ecm->multidir_output[$conf->entity] . '/' . $moduleNameLowerCase . '/medias', 'small', 80, 80, (!empty($offset) ? $offset : 1));
                    ?>
                </div>
            </div>
            <?php if (empty($mediaListInPage)) : ?>
            <div class="saturne-media-tab-pane hidden" data-tab="pending" data-loaded="0">
                <?php
                // Telling pending medias apart walks the whole module folder: only build the list
                // when its tab asks for it, never on a plain page load
                if ($subaction == 'pendingMedias') {
                    require __DIR__ . '/medias_pending_list.tpl.php';
                }
                ?>
            </div>
            <?php endif; ?>

        </div>
        <!-- Modal-Footer -->
        <div class="modal-footer">
            <?php // On the media page no record opened the gallery: there is nothing to add the medias to.
            // Adding and removing ask for a right to write, a reader only browses
            if (empty($mediaListInPage) && $libraryCanWrite) : ?>
            <div class="save-photo wpeo-button button-blue button-disable" value="">
                <span><?php echo $langs->trans('Add'); ?></span>
            </div>
            <?php endif; ?>
            <?php if ($libraryCanWrite) : ?>
                <div class="wpeo-button button-red button-disable delete-photo">
                    <i class="fas fa-trash-alt"></i>
                </div>
                <?php
                $confirmationParams = [
                    'picto'             => 'fontawesome_fa-trash-alt_fas_#e05353',
                    'color'             => '#e05353',
                    'confirmationTitle' => 'DeleteFiles',
                    'buttonParams'      => ['No' => 'button-blue marginrightonly confirmation-close', 'Yes' => 'button-red confirmation-delete']
                ];
                require __DIR__ . '/../utils/confirmation_view.tpl.php';
            endif; ?>
        </div>
    </div>
</div>
<!-- END MEDIA GALLERY MODAL -->
