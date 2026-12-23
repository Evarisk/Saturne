<?php

/* Copyright (C) 2022-2026 EVARISK <technique@evarisk.com>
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
 * \file    admin/information.php
 * \ingroup saturne
 * \brief   Ecosystem of Saturne: the modules of Evarisk, the ones of Eoxia, and how to contribute. The tab opened gives the page.
 */

// Load Saturne environment
if (file_exists('../saturne.main.inc.php')) {
    require_once __DIR__ . '/../saturne.main.inc.php';
} elseif (file_exists('../../saturne.main.inc.php')) {
    require_once __DIR__ . '/../../saturne.main.inc.php';
} else {
    die('Include of saturne main fails');
}

// Load Saturne libraries
require_once __DIR__ . '/../lib/saturne.lib.php';
require_once __DIR__ . '/../lib/ecosystem.lib.php';

// Global variables definitions
global $db, $langs, $user;

// Load translation files required by the page
saturne_load_langs(['admin']);

// Get parameters
$tabName = GETPOST('tab_name', 'aZ09');

// Editor shown by each tab, none for the contribution page
$tabEditors = ['evariskModule' => 'evarisk', 'eoxiaModule' => 'eoxia', 'information' => ''];
if (!isset($tabEditors[$tabName])) {
    $tabName = 'information';
}

// Security check
$permissiontoread = $user->hasRight('saturne', 'adminpage', 'read');

saturne_check_access($permissiontoread);

/*
 * View
 */

$title    = $langs->trans('ModuleSetup', 'Saturne');
$help_url = 'FR:Module_Saturne';

if ($tabEditors[$tabName] !== '') {
    $editor         = saturne_ecosystem_editors()[$tabEditors[$tabName]];
    $editorLogoUrl  = dol_buildpath('/saturne/img/' . $editor['logo'], 1);
    $enabledCards   = [];
    $disabledCards  = [];
    $availableCards = [];

    foreach ($editor['modules'] as $module) {
        $state         = saturne_ecosystem_module_state($db, $module);
        $repositoryUrl = 'https://github.com/' . $module['repository'];
        $card          = [
            'name'        => $module['name'],
            'description' => $langs->trans('SaturneEcosystem' . substr(reset($module['descriptors']), strlen('mod'))),
            'logo'        => isset($module['logo']) ? dol_buildpath('/saturne/img/' . $module['logo'], 1) : '',
            'icon'        => $module['icon'] ?? '',
            'version'     => $state['version'],
            'installed'   => $state['installed'],
            'enabled'     => $state['enabled'],
            'wikiUrl'     => isset($module['wiki']) ? 'https://wiki.dolibarr.org/index.php/' . $module['wiki'] : '',
            'newsUrl'     => $state['installed'] ? $repositoryUrl . '/releases' : '',
            'action'      => [],
        ];

        if ($state['enabled']) {
            if ($state['setupUrl'] !== '') {
                $card['action'] = ['url' => $state['setupUrl'], 'label' => $langs->trans('SaturneEcosystemSetup'), 'icon' => 'fas fa-cog', 'external' => false];
            }
            $enabledCards[] = $card;
        } elseif ($state['installed']) {
            // The list of modules of Dolibarr is for administrators only
            if ($user->admin) {
                $card['action'] = ['url' => DOL_URL_ROOT . '/admin/modules.php?search_keyword=' . urlencode(substr($state['className'], strlen('mod'))), 'label' => $langs->trans('SaturneEcosystemEnable'), 'icon' => 'fas fa-power-off', 'external' => false];
            }
            $disabledCards[] = $card;
        } else {
            $card['action']   = ['url' => $repositoryUrl . '/releases/latest', 'label' => $langs->trans('SaturneEcosystemDownload'), 'icon' => 'fas fa-download', 'external' => true];
            $availableCards[] = $card;
        }
    }

    $enabledCount = count($enabledCards);
    $cardGroups   = array_filter([
        'SaturneEcosystemInstalledGroup' => array_merge($enabledCards, $disabledCards),
        'SaturneEcosystemAvailableGroup' => $availableCards,
    ]);
} else {
    $guide         = saturne_contributing_guide();
    $repositoryUrl = 'https://github.com/Evarisk/Saturne';
}

saturne_header(0, '', $title, $help_url);

// Subheader
$linkback = '<a href="' . DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1">' . $langs->trans('BackToModuleList') . '</a>';
print load_fiche_titre($title, $linkback, 'title_setup');

// Configuration header
$head = saturne_admin_prepare_head();
print saturne_get_tabs_head($head, $tabName, $title, 'saturne_color@saturne');

if ($tabEditors[$tabName] !== '') {
    require_once __DIR__ . '/../core/tpl/information/ecosystem_view.tpl.php';
} else {
    require_once __DIR__ . '/../core/tpl/information/contributing_view.tpl.php';
}

// Page end
print dol_get_fiche_end();
llxFooter();
$db->close();
