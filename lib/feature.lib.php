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
 * \file    lib/feature.lib.php
 * \ingroup saturne
 * \brief   Features of a module: the parts each entity turns on or off in its Modules page (admin/modules.php).
 *
 *          A module declares its features once, by the pages they own, in lib/<module>_features.lib.php. Everything that
 *          leads to these pages (menu entries, tabs, links) is hidden by comparing its URL to them, and the pages
 *          themselves answer that their feature is off. A module without that file has no feature: nothing changes for it.
 *
 *          The file holds up to three functions, only the first one being needed:
 *          - <module>_features():              features by key, see below
 *          - <module>_feature_groups():        translation key of the title of each group, in the order of the page
 *          - <module>_feature_usage_sources(): SQL counting the records of a feature, from its FROM. A feature with
 *                                              several queries adds them up, one without any is never called unused
 *
 *          A feature is an array:
 *          - group:     group of the page, see <module>_feature_groups()
 *          - icon:      classes of a Font Awesome icon
 *          - pages:     its pages, from the root of the module or, starting with /, from the one of Dolibarr: a folder (ends
 *                       with /), or a page with the parameters telling it apart. They answer 403 while it is off
 *          - shared:    pages used by several features, shown while one of them is on
 *          - links:     pages of others, or public ones: the links to them are hidden, the pages keep answering
 *          - requires:  features it can not work without
 *          - dolibarr:  Dolibarr module it relies on, or a list of them
 *          - objects:   its records and documents, in lower case, see saturne_feature_object_visible()
 *          - setup:     its settings page, from the root of the module
 *          - setupKey:  constant it does nothing without
 *          - essential: kept by the "Essentials" choice, the one an entity starts with, and never suggested as unused
 *          - optIn:     off until the entity asks for it, even for the one having everything
 *          - const:     constant keeping the choice, <MODULE>_FEATURE_<KEY>_HIDDEN by default. It holds the hidden state,
 *                       the active one (_ENABLED) with optIn. No _ENV in its name, dol_eval() refuses the menu
 *                       conditions holding it
 *
 *          The module has to translate, for each feature: <Module>Feature<Key>, <Module>Feature<Key>Description and, when
 *          it is counted, <Module>Feature<Key>Usage. For instance ReedcrmFeatureMap and ReedcrmFeatureMapDescription.
 */

/**
 * Features of a module, by key, with every value a module may leave out
 *
 * The pages are given split, ready to be compared to a URL.
 *
 * @param  string $moduleNameLowerCase        Module
 * @return array<string, array<string, mixed>> Empty for a module that declares none
 */
function saturne_features(string $moduleNameLowerCase): array
{
    static $registries = [];

    if (isset($registries[$moduleNameLowerCase])) {
        return $registries[$moduleNameLowerCase];
    }

    $registries[$moduleNameLowerCase] = [];
    if (!preg_match('/^[a-z0-9_]+$/', $moduleNameLowerCase)) {
        return [];
    }

    $registryFile = dol_buildpath('/' . $moduleNameLowerCase . '/lib/' . $moduleNameLowerCase . '_features.lib.php');
    if (!is_file($registryFile)) {
        return [];
    }

    require_once $registryFile;
    foreach (($moduleNameLowerCase . '_features')() as $key => $feature) {
        $isOptIn = !empty($feature['optIn']);
        $feature = array_merge([
            'group'     => '',
            'icon'      => 'fas fa-puzzle-piece',
            'const'     => strtoupper($moduleNameLowerCase . '_FEATURE_' . $key) . ($isOptIn ? '_ENABLED' : '_HIDDEN'),
            'requires'  => [],
            'objects'   => [],
            'setup'     => '',
            'setupKey'  => '',
            'essential' => false,
        ], $feature);

        $feature['optIn']    = $isOptIn;
        $feature['dolibarr'] = (array) ($feature['dolibarr'] ?? []);
        foreach (['pages', 'shared', 'links'] as $kind) {
            $feature[$kind] = array_map(function ($page) use ($moduleNameLowerCase) {
                return saturne_feature_split_url($page[0] === '/' ? $page : '/' . $moduleNameLowerCase . '/' . $page, $moduleNameLowerCase);
            }, $feature[$kind] ?? []);
        }

        $registries[$moduleNameLowerCase][$key] = $feature;
    }

    return $registries[$moduleNameLowerCase];
}

/**
 * Enabled modules that declare features
 *
 * @return string[]
 */
function saturne_feature_modules(): array
{
    global $conf;

    return array_values(array_filter((array) $conf->modules, function ($moduleNameLowerCase) {
        return !empty(saturne_features((string) $moduleNameLowerCase));
    }));
}

/**
 * Translation key of the name of a feature, its description has the same one followed by Description
 *
 * It starts with the module: the translations of several modules are loaded together, the first one read wins.
 *
 * @param  string $moduleNameLowerCase Module
 * @param  string $key                 Feature
 * @return string
 */
function saturne_feature_label_key(string $moduleNameLowerCase, string $key): string
{
    return ucfirst($moduleNameLowerCase) . 'Feature' . ucfirst($key);
}

/**
 * Constant telling that the entity has its features, see saturne_feature_choose()
 *
 * @param  string $moduleNameLowerCase Module
 * @return string
 */
function saturne_feature_chosen_const(string $moduleNameLowerCase): string
{
    return strtoupper($moduleNameLowerCase) . '_FEATURES_CHOSEN';
}

/**
 * Tell whether the entity has its features: given at the first activation of the module, or at the one following the
 * update bringing them. Everything is on until then
 *
 * @param  string $moduleNameLowerCase Module
 * @return bool
 */
function saturne_feature_chosen(string $moduleNameLowerCase): bool
{
    return getDolGlobalInt(saturne_feature_chosen_const($moduleNameLowerCase)) > 0;
}

/**
 * Tell whether a feature is on: its own switch, the features it requires and the Dolibarr modules it relies on
 *
 * @param  string $moduleNameLowerCase Module
 * @param  string $key                 Feature
 * @return bool                        True as well for a key that is no feature
 */
function saturne_feature_enabled(string $moduleNameLowerCase, string $key): bool
{
    $feature = saturne_features($moduleNameLowerCase)[$key] ?? null;
    if ($feature === null) {
        return true;
    }

    // A feature the entity asks for keeps its state until it has its features
    $isChosen = $feature['optIn'] || saturne_feature_chosen($moduleNameLowerCase);
    if ($isChosen && (getDolGlobalInt($feature['const']) > 0) !== $feature['optIn']) {
        return false;
    }
    foreach ($feature['dolibarr'] as $dolibarrModule) {
        if (!isModEnabled($dolibarrModule)) {
            return false;
        }
    }
    foreach ($feature['requires'] as $requiredKey) {
        if (!saturne_feature_enabled($moduleNameLowerCase, $requiredKey)) {
            return false;
        }
    }

    return true;
}

/**
 * Turn a feature on or off in the current entity
 *
 * Turned on, it takes along the features it requires. Turned off, the ones requiring it keep their own choice: they go
 * off with it and come back with it.
 *
 * @param  string $moduleNameLowerCase Module
 * @param  string $key                 Feature
 * @param  bool   $state               True to turn it on
 * @return int                         Negative on error, positive on success
 */
function saturne_feature_set(string $moduleNameLowerCase, string $key, bool $state): int
{
    global $conf, $db;

    $feature = saturne_features($moduleNameLowerCase)[$key] ?? null;
    if ($feature === null) {
        return -1;
    }

    require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';

    // Chosen before the activation following the update: the others are turned on first, as that activation does
    if (!saturne_feature_chosen($moduleNameLowerCase) && saturne_feature_choose($moduleNameLowerCase, false) < 0) {
        return -1;
    }

    if ($state) {
        foreach ($feature['requires'] as $requiredKey) {
            if (saturne_feature_set($moduleNameLowerCase, $requiredKey, true) < 0) {
                return -1;
            }
        }
    }

    return dolibarr_set_const($db, $feature['const'], $state === $feature['optIn'] ? '1' : '0', 'integer', 0, '', $conf->entity);
}

/**
 * Give the entity its features, once: "Essentials" for a new entity, everything for one already using the module. It
 * then turns off what it does not use. The features it has to ask for keep their state there
 *
 * Called by the init() of the module: activating it again keeps the choices.
 *
 * @param  string $moduleNameLowerCase Module
 * @param  bool   $isNewEntity         True when the entity never had the module
 * @return int                         Negative on error, positive on success, 0 when the entity already has them
 */
function saturne_feature_choose(string $moduleNameLowerCase, bool $isNewEntity): int
{
    global $conf, $db;

    if (saturne_feature_chosen($moduleNameLowerCase)) {
        return 0;
    }

    require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';

    foreach (saturne_features($moduleNameLowerCase) as $feature) {
        if (!$isNewEntity && $feature['optIn']) {
            continue;
        }

        $state = !$isNewEntity || $feature['essential'];
        if (dolibarr_set_const($db, $feature['const'], $state === $feature['optIn'] ? '1' : '0', 'integer', 0, '', $conf->entity) < 0) {
            return -1;
        }
    }

    return dolibarr_set_const($db, saturne_feature_chosen_const($moduleNameLowerCase), '1', 'integer', 0, '', $conf->entity);
}

/**
 * Split a URL into what the pages of the features are compared to
 *
 * @param  string $url                 URL, or path given to dol_buildpath()
 * @param  string $moduleNameLowerCase Module whose features are looked at
 * @return array{path: string, params: array<string, string>} Path starting with /, from the folder of the module or of
 *                                                            Saturne, wherever it is, else from the root of Dolibarr
 */
function saturne_feature_split_url(string $url, string $moduleNameLowerCase): array
{
    $parts  = parse_url(html_entity_decode($url));
    $path   = '/' . ltrim(is_array($parts) ? ($parts['path'] ?? '') : '', '/');
    $params = [];
    if (!empty($parts['query'])) {
        parse_str($parts['query'], $params);
    }

    // The modules are in htdocs, in custom or in another root given by the configuration
    if (preg_match('#^.*(/(?:saturne|' . $moduleNameLowerCase . ')/.*)$#', $path, $matches)) {
        $path = $matches[1];
    } elseif (strpos($path, DOL_URL_ROOT . '/') === 0) {
        $path = substr($path, strlen(DOL_URL_ROOT));
    }

    return ['path' => $path, 'params' => array_filter($params, 'is_scalar')];
}

/**
 * Tell whether a URL is a page of a feature
 *
 * @param  array{path: string, params: array<string, string>} $page Page of the feature, from saturne_features()
 * @param  array{path: string, params: array<string, string>} $url  URL, from saturne_feature_split_url()
 * @return bool
 */
function saturne_feature_page_matches(array $page, array $url): bool
{
    if (substr($page['path'], -1) === '/') {
        return strpos($url['path'], $page['path']) === 0;
    }
    if ($url['path'] !== $page['path']) {
        return false;
    }

    foreach ($page['params'] as $name => $value) {
        if ((string) ($url['params'][$name] ?? '') !== (string) $value) {
            return false;
        }
    }

    return true;
}

/**
 * Features a URL belongs to
 *
 * @param  string                                             $moduleNameLowerCase Module
 * @param  array{path: string, params: array<string, string>} $url                 URL, from saturne_feature_split_url()
 * @return array{pages: string[], links: string[], shared: string[]}               Keys of the features, by kind of page
 */
function saturne_feature_owners(string $moduleNameLowerCase, array $url): array
{
    $owners = ['pages' => [], 'links' => [], 'shared' => []];
    foreach (saturne_features($moduleNameLowerCase) as $key => $feature) {
        foreach (array_keys($owners) as $kind) {
            foreach ($feature[$kind] as $page) {
                if (saturne_feature_page_matches($page, $url)) {
                    $owners[$kind][] = (string) $key;
                    break;
                }
            }
        }
    }

    return $owners;
}

/**
 * Features that are off and hide a page: one of the features owning it, or all the ones sharing it
 *
 * @param  string   $moduleNameLowerCase Module
 * @param  string[] $ownerKeys           Features owning the page
 * @param  string[] $sharedKeys          Features sharing the page
 * @return string[]                      Keys of the features, empty when the page is shown
 */
function saturne_feature_hiding(string $moduleNameLowerCase, array $ownerKeys, array $sharedKeys): array
{
    $isOff = function ($key) use ($moduleNameLowerCase) {
        return !saturne_feature_enabled($moduleNameLowerCase, $key);
    };

    $sharedOff = array_filter($sharedKeys, $isOff);

    return array_values(array_merge(array_filter($ownerKeys, $isOff), count($sharedOff) === count($sharedKeys) ? $sharedOff : []));
}

/**
 * Tell whether a link is shown: the features its page belongs to are on. A link to anything else is always shown
 *
 * @param  string $url                 URL
 * @param  string $moduleNameLowerCase Module, all the ones declaring features by default
 * @return bool
 */
function saturne_feature_url_visible(string $url, string $moduleNameLowerCase = ''): bool
{
    foreach ($moduleNameLowerCase !== '' ? [$moduleNameLowerCase] : saturne_feature_modules() as $featureModule) {
        $owners = saturne_feature_owners($featureModule, saturne_feature_split_url($url, $featureModule));
        if (!empty(saturne_feature_hiding($featureModule, array_merge($owners['pages'], $owners['links']), $owners['shared']))) {
            return false;
        }
    }

    return true;
}

/**
 * Tell whether the settings of a record or of a document are shown: one of the features having it is on. What belongs to
 * no feature is always shown
 *
 * @param  string $moduleNameLowerCase Module
 * @param  string $object              Record or document, such as accidentinvestigation or legaldisplay
 * @return bool
 */
function saturne_feature_object_visible(string $moduleNameLowerCase, string $object): bool
{
    $owners = array_keys(array_filter(saturne_features($moduleNameLowerCase), function ($feature) use ($object) {
        return in_array(strtolower($object), $feature['objects'], true);
    }));

    return empty($owners) || empty(saturne_feature_hiding($moduleNameLowerCase, [], $owners));
}

/**
 * Remove from a bar of tabs the ones leading to a feature that is off
 *
 * @param  array $head Tabs
 * @return array       Tabs left, with their keys
 */
function saturne_feature_filter_head(array $head): array
{
    if (empty(saturne_feature_modules())) {
        return $head;
    }

    return array_filter($head, function ($tab) {
        return !is_array($tab) || saturne_feature_url_visible((string) ($tab[0] ?? ''));
    });
}

/**
 * Conditions to add to a menu entry of the module descriptor, for it to follow the features its page belongs to
 *
 * Written in the menu table when the module is activated, then read at each page: the switches act at once. Only core
 * functions are used, Saturne is not loaded where the menus are read.
 *
 * @param  string $moduleNameLowerCase Module
 * @param  string $url                 URL of the entry
 * @param  string $enabled             Condition the entry already has
 * @return string                      Conditions starting with &&, empty when the page belongs to no feature
 */
function saturne_feature_menu_condition(string $moduleNameLowerCase, string $url, string $enabled = ''): string
{
    $owners = saturne_feature_owners($moduleNameLowerCase, saturne_feature_split_url($url, $moduleNameLowerCase));

    return saturne_feature_condition($moduleNameLowerCase, array_merge($owners['pages'], $owners['links']), $enabled);
}

/**
 * Conditions to add to anything Dolibarr evaluates at each page (menu entry, extra field...), for it to follow features
 *
 * An extra field that is off keeps its values: it is only no longer shown nor asked for.
 *
 * @param  string   $moduleNameLowerCase Module
 * @param  string[] $keys                Features that must all be on
 * @param  string   $enabled             Condition there already
 * @return string                        Conditions starting with &&, empty without any feature
 */
function saturne_feature_condition(string $moduleNameLowerCase, array $keys, string $enabled = ''): string
{
    $features = saturne_features($moduleNameLowerCase);
    $keys     = array_values(array_intersect($keys, array_keys($features)));

    // The list grows with the features required, themselves looked at in turn
    for ($i = 0; $i < count($keys); $i++) {
        $keys = array_merge($keys, array_diff($features[$keys[$i]]['requires'], $keys));
    }

    $condition = '';
    foreach (array_unique($keys) as $key) {
        $const = $features[$key]['const'];
        if (strpos($enabled, $const) === false) {
            $condition .= ' && ' . ($features[$key]['optIn'] ? '' : '!') . 'getDolGlobalInt(\'' . $const . '\')';
        }
    }

    return $condition;
}

/**
 * Make the menu entries of a module descriptor follow the features their pages belong to
 *
 * An entry without URL is the title of the ones that follow it in the same menu, down to the next one without URL: it
 * shows while one of them does.
 *
 * @param  string                           $moduleNameLowerCase Module
 * @param  array<int, array<string, mixed>> $menus               Entries, the $this->menu of the descriptor
 * @return array<int, array<string, mixed>>                      Entries, their condition completed
 */
function saturne_feature_add_menu_conditions(string $moduleNameLowerCase, array $menus): array
{
    $titleKey = null;
    $sections = [];
    foreach ($menus as $menuKey => $menu) {
        $menus[$menuKey]['enabled'] .= saturne_feature_menu_condition($moduleNameLowerCase, $menu['url'], $menu['enabled']);

        if ($menu['url'] === '') {
            $titleKey = $menuKey;
        } elseif ($titleKey !== null && strtok($menu['fk_menu'], ',') === strtok($menus[$titleKey]['fk_menu'], ',')) {
            $hasFeature            = saturne_feature_menu_condition($moduleNameLowerCase, $menu['url']) !== '';
            $sections[$titleKey][] = $hasFeature ? $menus[$menuKey]['enabled'] : '';
        }
    }

    // A title with one entry that no feature hides keeps its own condition
    foreach ($sections as $sectionKey => $conditions) {
        if (!in_array('', $conditions, true)) {
            $menus[$sectionKey]['enabled'] .= ' && ((' . implode(') || (', array_unique($conditions)) . '))';
        }
    }

    return $menus;
}

/**
 * Number of records each feature holds in the current entity
 *
 * @param  string $moduleNameLowerCase Module
 * @return array<string, int|null>     Null for a feature that is not counted
 */
function saturne_feature_usage(string $moduleNameLowerCase): array
{
    global $db;

    $usage      = array_fill_keys(array_keys(saturne_features($moduleNameLowerCase)), null);
    $getSources = $moduleNameLowerCase . '_feature_usage_sources';
    foreach (function_exists($getSources) ? $getSources() : [] as $key => $queries) {
        foreach ($queries as $query) {
            $resql = $db->query('SELECT COUNT(*) AS nb ' . $query);
            if (!$resql) {
                // A count that fails is no reason to call the feature unused
                dol_syslog(__FUNCTION__ . ' ' . $moduleNameLowerCase . ' ' . $key . ': ' . $db->lasterror(), LOG_WARNING);
                $usage[$key] = null;
                break;
            }
            $usage[$key] = (int) $usage[$key] + (int) $db->fetch_object($resql)->nb;
            $db->free($resql);
        }
    }

    return $usage;
}

/**
 * Features on that nobody uses: no record, or the key they need never filled. The ones a used feature requires are kept
 *
 * @param  string                  $moduleNameLowerCase Module
 * @param  array<string, int|null> $usage               Records by feature, from saturne_feature_usage()
 * @return string[]                                     Keys of the features
 */
function saturne_feature_unused(string $moduleNameLowerCase, array $usage): array
{
    $features = array_filter(saturne_features($moduleNameLowerCase), function ($key) use ($moduleNameLowerCase) {
        return saturne_feature_enabled($moduleNameLowerCase, $key);
    }, ARRAY_FILTER_USE_KEY);

    $unused = [];
    foreach ($features as $key => $feature) {
        $hasMissingKey = $feature['setupKey'] !== '' && getDolGlobalString($feature['setupKey']) === '';
        if (!$feature['essential'] && ($usage[$key] === 0 || $hasMissingKey)) {
            $unused[$key] = $key;
        }
    }

    foreach (array_diff_key($features, $unused) as $feature) {
        $unused = array_diff_key($unused, array_flip($feature['requires']));
    }

    return array_values($unused);
}

/**
 * Name of a module as its descriptor gives it: ReedCRM for reedcrm
 *
 * @param  string $moduleNameLowerCase Module
 * @return string                      The name received when the module has no descriptor
 */
function saturne_feature_module_name(string $moduleNameLowerCase): string
{
    foreach (glob(dol_buildpath('/' . $moduleNameLowerCase . '/core/modules') . '/mod*.class.php') ?: [] as $descriptorFile) {
        $moduleName = substr(basename($descriptorFile, '.class.php'), strlen('mod'));
        if (strtolower($moduleName) === $moduleNameLowerCase) {
            return $moduleName;
        }
    }

    return $moduleNameLowerCase;
}

/**
 * URL of the Modules page of a module
 *
 * @param  string $moduleName Module, the case of its name does not matter
 * @return string
 */
function saturne_feature_page_url(string $moduleName): string
{
    return dol_buildpath('/saturne/admin/modules.php', 1) . '?module_name=' . urlencode($moduleName);
}

/**
 * Tab of the Modules page, the first one of the setup pages of a module: <module>_admin_prepare_head() starts from it
 *
 * @param  string $moduleName Module, the case of its name does not matter
 * @return array              Tabs, empty when the module declares no feature
 */
function saturne_feature_admin_head(string $moduleName): array
{
    global $conf, $langs;

    if (empty(saturne_features(strtolower($moduleName)))) {
        return [];
    }

    $langs->load('saturne@saturne');
    $isPhone = $conf->browser->layout == 'phone';

    return [[
        saturne_feature_page_url($moduleName),
        $isPhone ? '<i class="fas fa-puzzle-piece"></i>' : '<i class="fas fa-puzzle-piece pictofixedwidth"></i>' . $langs->trans('SaturneFeatureModules'),
        'modules'
    ]];
}

/**
 * Page being shown, with the parameters telling two pages of a feature apart: a form sends them as well as a link
 *
 * @param  string $moduleNameLowerCase                        Module whose features are looked at
 * @return array{path: string, params: array<string, string>}
 */
function saturne_feature_current_url(string $moduleNameLowerCase): array
{
    $url = saturne_feature_split_url($_SERVER['PHP_SELF'], $moduleNameLowerCase);
    foreach (saturne_features($moduleNameLowerCase) as $feature) {
        foreach (array_merge($feature['pages'], $feature['shared']) as $page) {
            foreach ($page['path'] === $url['path'] ? array_keys($page['params']) : [] as $name) {
                $url['params'][$name] = (string) GETPOST($name, 'aZ09');
            }
        }
    }

    return $url;
}

/**
 * Show that the feature of the page is off, in place of the page, and stop there
 *
 * Called by saturne.main.inc.php once Dolibarr is loaded, before the page runs any of its actions. The public pages
 * never get there: the links and QR codes already handed out keep working.
 *
 * @return void
 */
function saturne_feature_guard(): void
{
    global $user;

    if (defined('NOLOGIN') || empty($user->id)) {
        return;
    }

    foreach (saturne_feature_modules() as $featureModule) {
        $owners     = saturne_feature_owners($featureModule, saturne_feature_current_url($featureModule));
        $hidingKeys = saturne_feature_hiding($featureModule, $owners['pages'], $owners['shared']);
        if (!empty($hidingKeys)) {
            saturne_feature_show_disabled($featureModule, $hidingKeys[0]);
            exit;
        }
    }
}

/**
 * Page telling that a feature is off, with a button turning it on for the ones allowed to
 *
 * @param  string $featureModule Module
 * @param  string $featureKey    Feature
 * @return void
 */
function saturne_feature_show_disabled(string $featureModule, string $featureKey): void
{
    global $langs, $moduleNameLowerCase, $user;

    // A page of Saturne shows here as one of the module: its styles, its translations
    $moduleNameLowerCase = $featureModule;
    saturne_load_langs(['admin']);

    $feature          = saturne_features($featureModule)[$featureKey];
    $featureLabel     = $langs->transnoentities(saturne_feature_label_key($featureModule, $featureKey));
    $missingDolibarr  = saturne_feature_missing_dolibarr($feature);
    $permissionToRead = $user->hasRight($featureModule, 'adminpage', 'read');
    $canEnable        = saturne_check_admin_write_access($featureModule) && $missingDolibarr === '';
    $modulesUrl       = saturne_feature_page_url($featureModule);
    $backToPage       = $_SERVER['REQUEST_METHOD'] === 'GET' ? $_SERVER['REQUEST_URI'] : '';

    http_response_code(403);
    saturne_header(0, '', $featureLabel);
    require __DIR__ . '/../core/tpl/feature/feature_disabled_view.tpl.php';
    llxFooter();
}

/**
 * What a scheduled job of a feature answers instead of running while the feature is off
 *
 * To test in the job rather than in its condition: the ones already in the list of jobs keep the condition they were
 * added with.
 *
 * @param  string $moduleNameLowerCase Module
 * @param  string $key                 Feature
 * @return string                      Output of the job, empty when the feature is on
 */
function saturne_feature_job_skipped(string $moduleNameLowerCase, string $key): string
{
    global $langs;

    if (saturne_feature_enabled($moduleNameLowerCase, $key)) {
        return '';
    }

    $langs->loadLangs(['saturne@saturne', $moduleNameLowerCase . '@' . $moduleNameLowerCase]);

    return $langs->transnoentities('SaturneFeatureIsDisabled', $langs->transnoentities(saturne_feature_label_key($moduleNameLowerCase, $key)));
}

/**
 * Names of the Dolibarr modules a feature relies on that are not enabled
 *
 * @param  array<string, mixed> $feature Feature, from saturne_features()
 * @return string                        Translated names, empty when none is missing
 */
function saturne_feature_missing_dolibarr(array $feature): string
{
    global $langs;

    $missingModules = [];
    foreach ($feature['dolibarr'] as $dolibarrModule) {
        if (!isModEnabled($dolibarrModule)) {
            $missingModules[] = $langs->transnoentities('SaturneFeatureDolibarr' . ucfirst($dolibarrModule));
        }
    }

    return implode(', ', $missingModules);
}
