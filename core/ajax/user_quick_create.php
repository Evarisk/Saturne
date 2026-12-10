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
 * \file    core/ajax/user_quick_create.php
 * \ingroup saturne
 * \brief   Saturne ajax action creating a user from its name, for the quick creation form of the user selects
 */

// The calling page keeps its token: with MAIN_SECURITY_CSRF_TOKEN_RENEWAL_ON_EACH_CALL, a renewal here would make its form expire
if (!defined('NOTOKENRENEWAL')) {
    define('NOTOKENRENEWAL', 1);
}
if (!defined('CSRFCHECK_WITH_TOKEN')) {
    define('CSRFCHECK_WITH_TOKEN', 1);
}
if (!defined('NOREQUIREMENU')) {
    define('NOREQUIREMENU', 1);
}
if (!defined('NOREQUIREHTML')) {
    define('NOREQUIREHTML', 1);
}

// Load Saturne environment
if (file_exists('../saturne.main.inc.php')) {
    require_once __DIR__ . '/../saturne.main.inc.php';
} elseif (file_exists('../../saturne.main.inc.php')) {
    require_once __DIR__ . '/../../saturne.main.inc.php';
} else {
    die('Include of saturne main fails');
}

dol_include_once('/saturne/lib/user.lib.php');

global $db, $langs, $user;

saturne_load_langs(['users']);

top_httphead('application/json');

$action = GETPOST('action', 'aZ09');

if ($action != 'create_user' || $_SERVER['REQUEST_METHOD'] != 'POST') {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'BadAction']);
    $db->close();
    exit;
}

if (!saturne_user_can_create_user($user)) {
    http_response_code(403);
    echo json_encode(['success' => false, 'error' => $langs->transnoentities('NotEnoughPermissions')]);
    $db->close();
    exit;
}

$errors    = [];
$newUserId = saturne_create_user_from_name($user, GETPOST('lastname', 'alphanohtml'), GETPOST('firstname', 'alphanohtml'), GETPOST('email', 'alphanohtml'), GETPOSTINT('groupid'), $errors);

if ($newUserId <= 0) {
    // The messages are translated for HTML, the script prints them as text
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => dol_html_entity_decode(implode(' ', array_unique(array_filter($errors))), ENT_QUOTES | ENT_HTML5)]);
    $db->close();
    exit;
}

$newUser = new User($db);
$newUser->fetch($newUserId);

echo json_encode(['success' => true, 'id' => $newUserId, 'label' => saturne_get_user_select_label($newUser), 'login' => $newUser->login]);

$db->close();
