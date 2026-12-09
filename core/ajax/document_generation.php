<?php

/* Copyright (C) 2026 EVARISK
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
 * \file    core/ajax/document_generation.php
 * \ingroup saturne
 * \brief   Jobs of the documents generated in the background (class/saturnedocumentgeneration.class.php), for
 *          js/modules/documentGeneration.js: status, start, stop, dismiss. The generation itself runs in the page of
 *          the documents box
 */

// The pages call it every second with their token: it must stay the same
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
require_once __DIR__ . '/../../saturne.main.inc.php';

require_once __DIR__ . '/../../class/saturnedocumentgeneration.class.php';

global $langs, $user;

$langs->load('saturne@saturne');

// A notice printed on the way would break the JSON: the answer drops whatever came before it
ob_start();

/**
 * Answer the page and stop
 *
 * @param  array<string, mixed> $data     Answer
 * @param  int                  $httpCode HTTP code
 * @return void
 */
function saturne_document_generation_answer(array $data, int $httpCode = 200): void
{
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    top_httphead('application/json');
    http_response_code($httpCode);
    echo json_encode($data);
    exit;
}

if (empty($user->id)) {
    saturne_document_generation_answer(['error' => $langs->transnoentities('NotEnoughPermissions')], 403);
}

$generation = new SaturneDocumentGeneration();
$action     = GETPOST('action', 'aZ09');
$id         = GETPOST('id', 'aZ09');

if ($action == 'status') {
    $followed = array_filter(explode(',', GETPOST('followed', 'aZ09comma')));
    $jobs     = [];
    foreach ($generation->listForUser($user, $followed) as $job) {
        $jobs[] = $generation->toStatus($job, $user);
    }

    saturne_document_generation_answer(['jobs' => $jobs]);
}

if ($action == 'start') {
    // The page of the documents box, on this Dolibarr: the browser posts its form there again to go on with the job
    $url     = GETPOST('url', 'alphanohtml');
    $urlRoot = preg_quote(DOL_URL_ROOT . '/', '/');
    if (!preg_match('/^' . $urlRoot . '[\w\-.\/]+\.php(\?[^#\s\\\\]*)?$/', $url) || strpos($url, '..') !== false) {
        saturne_document_generation_answer(['error' => $langs->transnoentities('ErrorBadParameters')], 400);
    }

    // The fields of the form, as the page reads them: its own checks apply when it gets them
    $params = [];
    foreach ((array) json_decode(GETPOST('params', 'none'), true) as $param) {
        if (!is_array($param) || !is_string($param['name'] ?? null) || !is_scalar($param['value'] ?? null)) {
            continue;
        }
        if (in_array($param['name'], ['token', 'action', 'saturne_generation_job'], true)) {
            continue;
        }
        $params[] = ['name' => dol_trunc($param['name'], 128, 'right', 'UTF-8', 1), 'value' => dol_trunc((string) $param['value'], 4096, 'right', 'UTF-8', 1)];
    }

    $title    = dol_trunc(GETPOST('title', 'alphanohtml'), 128, 'right', 'UTF-8', 1);
    $subtitle = dol_trunc(GETPOST('subtitle', 'alphanohtml'), 128, 'right', 'UTF-8', 1);
    $started  = $generation->start($user, $url, array_slice($params, 0, 500), dol_strlen($title) ? $title : $langs->transnoentities('Document'), $subtitle);
    if ($started === null) {
        saturne_document_generation_answer(['error' => $langs->transnoentities('ErrorCanNotCreateDir', 'saturne/temp/documentgeneration')], 500);
    }

    saturne_document_generation_answer(['job' => $generation->toStatus($started['job'], $user), 'existing' => $started['existing']]);
}

if ($action == 'stop') {
    $job = $generation->requestStop($id, $user);
    if ($job === null) {
        saturne_document_generation_answer(['error' => $langs->transnoentities('ErrorRecordNotFound')], 404);
    }

    saturne_document_generation_answer(['job' => $generation->toStatus($job, $user)]);
}

if ($action == 'dismiss') {
    saturne_document_generation_answer(['dismissed' => $generation->dismiss($id, $user)]);
}

saturne_document_generation_answer(['error' => $langs->transnoentities('ErrorBadParameters')], 400);
