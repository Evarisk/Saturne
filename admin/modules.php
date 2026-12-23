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
 * \file    admin/modules.php
 * \ingroup saturne
 * \brief   Modules page of a module: the features each entity turns on or off (lib/feature.lib.php)
 */

// Load Saturne environment
if (file_exists('../saturne.main.inc.php')) {
    require_once __DIR__ . '/../saturne.main.inc.php';
} elseif (file_exists('../../saturne.main.inc.php')) {
    require_once __DIR__ . '/../../saturne.main.inc.php';
} else {
    die('Include of saturne main fails');
}

// Global variables definitions
global $db, $langs, $user;

// Get module parameters
$moduleNameLowerCase = strtolower(GETPOST('module_name', 'aZ09'));
$features            = saturne_features($moduleNameLowerCase);
$moduleLibPath       = dol_buildpath('/' . $moduleNameLowerCase . '/lib/' . $moduleNameLowerCase . '.lib.php');

// Accept only a module declaring its features
if (empty($features) || !is_readable($moduleLibPath)) {
    $langs->load('errors');
    accessforbidden($langs->trans('ErrorBadParameters'));
}

// Load Module Libraries
require_once $moduleLibPath;

// Load translation files required by the page
saturne_load_langs(['admin']);

// Get parameters
$action     = GETPOST('action', 'aZ09');
$backToPage = GETPOST('backtopage', 'alpha');

// Initialize view objects
$moduleName = saturne_feature_module_name($moduleNameLowerCase);
$pageUrl    = saturne_feature_page_url($moduleName);

// Security check - Protection if external user
$permissionToRead  = $user->hasRight($moduleNameLowerCase, 'adminpage', 'read');
$permissiontowrite = saturne_check_admin_write_access($moduleNameLowerCase);
saturne_check_access($permissionToRead);

/*
 * Actions
 */

if (in_array($action, ['setfeature', 'setfeatures'], true)) {
    if (!$permissiontowrite) {
        setEventMessages($langs->trans('ReadOnlyAdminAccessMessage'), [], 'errors');
        header('Location: ' . $pageUrl);
        exit;
    }

    $states = [];
    $choice = GETPOST('choice', 'aZ09');
    if ($action == 'setfeature') {
        $states[GETPOST('feature', 'aZ09')] = GETPOSTINT('state') > 0;
    } elseif ($choice == 'all') {
        $states = array_fill_keys(array_keys($features), true);
    } elseif ($choice == 'essential') {
        $states = array_map(function ($feature) {
            return $feature['essential'];
        }, $features);
    } elseif ($choice == 'used') {
        $states = array_fill_keys(saturne_feature_unused($moduleNameLowerCase, saturne_feature_usage($moduleNameLowerCase)), false);
    }

    $error = 0;
    $db->begin();
    foreach ($states as $featureKey => $state) {
        if (saturne_feature_set($moduleNameLowerCase, (string) $featureKey, $state) < 0) {
            $error++;
        }
    }
    if ($error) {
        $db->rollback();
        setEventMessages($langs->trans('Error'), [], 'errors');
    } else {
        $db->commit();
    }

    // The page that answered that its feature was off, only on this site
    $isLocalPage = preg_match('#^/(?![/\\\\])#', $backToPage);
    header('Location: ' . ($isLocalPage ? $backToPage : $pageUrl));
    exit;
}

$usage      = saturne_feature_usage($moduleNameLowerCase);
$unusedKeys = saturne_feature_unused($moduleNameLowerCase, $usage);

$enabledKeys     = [];
$essentialLabels = [];
$featureGroups   = [];
$getGroups       = $moduleNameLowerCase . '_feature_groups';
foreach (function_exists($getGroups) ? $getGroups() : ['' => ''] as $groupKey => $groupLabelKey) {
    $featureGroups[$groupKey] = ['label' => $groupLabelKey !== '' ? $langs->trans($groupLabelKey) : '', 'cards' => []];
}
foreach ($features as $featureKey => $feature) {
    $missingFeatures = [];
    foreach ($feature['requires'] as $requiredKey) {
        if (!saturne_feature_enabled($moduleNameLowerCase, $requiredKey)) {
            $missingFeatures[] = $langs->transnoentities(saturne_feature_label_key($moduleNameLowerCase, $requiredKey));
        }
    }

    $labelKey = saturne_feature_label_key($moduleNameLowerCase, $featureKey);
    $enabled  = saturne_feature_enabled($moduleNameLowerCase, $featureKey);
    if ($enabled) {
        $enabledKeys[] = $featureKey;
    }
    if ($feature['essential']) {
        $essentialLabels[$featureKey] = $langs->transnoentities($labelKey);
    }

    $featureGroups[$feature['group']]['cards'][$featureKey] = [
        'icon'            => $feature['icon'],
        'label'           => $langs->transnoentities($labelKey),
        'description'     => $langs->transnoentities($labelKey . 'Description'),
        'enabled'         => $enabled,
        'usage'           => $usage[$featureKey] === null ? '' : $langs->transnoentities($labelKey . 'Usage', (string) $usage[$featureKey]),
        'isUnused'        => in_array($featureKey, $unusedKeys, true),
        'hasMissingKey'   => $enabled && $feature['setupKey'] !== '' && getDolGlobalString($feature['setupKey']) === '',
        'missingFeatures' => implode(', ', $missingFeatures),
        'missingDolibarr' => saturne_feature_missing_dolibarr($feature),
        'setupUrl'        => $enabled && $feature['setup'] !== '' ? dol_buildpath('/' . $moduleNameLowerCase . '/' . $feature['setup'], 1) : '',
    ];
}

// Ready-made choices, the ones that would change nothing left out
$enabledCount  = count($enabledKeys);
$essentialList = implode(', ', $essentialLabels);
$choices       = [];
if (!empty($essentialLabels) && $enabledKeys !== array_keys($essentialLabels)) {
    $choices['essential'] = ['icon' => 'fas fa-star', 'label' => $langs->trans('SaturneFeatureChoiceEssential'), 'help' => $langs->transnoentities('SaturneFeatureChoiceEssentialHelp', $essentialList), 'confirm' => $langs->transnoentities('SaturneFeatureChoiceEssentialConfirm', $essentialList)];
}
if (!empty($unusedKeys)) {
    $choices['used'] = ['icon' => 'fas fa-broom', 'label' => $langs->trans('SaturneFeatureChoiceUsed', count($unusedKeys)), 'help' => $langs->transnoentities('SaturneFeatureChoiceUsedHelp'), 'confirm' => ''];
}
if ($enabledCount < count($features)) {
    $choices['all'] = ['icon' => 'fas fa-check-double', 'label' => $langs->trans('SaturneFeatureChoiceAll'), 'help' => '', 'confirm' => ''];
}

/*
 * View
 */

$title   = $langs->trans('ModuleSetup', $moduleName);
$helpUrl = 'FR:Module_' . $moduleName;

saturne_header(0, '', $title, $helpUrl);

// Subheader
$linkBack = '<a href="' . DOL_URL_ROOT . '/admin/modules.php?restore_lastsearch_values=1">' . $langs->trans('BackToModuleList') . '</a>';
print load_fiche_titre($title, $linkBack, 'title_setup');

// Configuration header
$preHead = $moduleNameLowerCase . '_admin_prepare_head';
$head    = $preHead();
print saturne_get_tabs_head($head, 'modules', $title, $moduleNameLowerCase . '_color@' . $moduleNameLowerCase);

require_once __DIR__ . '/../core/tpl/admin/admin_write_access_notice.tpl.php';

require_once __DIR__ . '/../core/tpl/feature/feature_list_view.tpl.php';

// Page end
print dol_get_fiche_end();
llxFooter();
$db->close();
