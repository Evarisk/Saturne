<?php

/* Copyright (C) 2022-2023 EVARISK <technique@evarisk.com>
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
 * \file    lib/saturne_functions.lib.php
 * \ingroup saturne
 * \brief   Library files with common functions for Saturne
 */

require_once DOL_DOCUMENT_ROOT . '/core/class/html.formprojet.class.php';

require_once __DIR__ . '/asset.lib.php';
require_once __DIR__ . '/medias.lib.php';
require_once __DIR__ . '/pagination.lib.php';
require_once __DIR__ . '/documents.lib.php';
require_once __DIR__ . '/object.lib.php';
require_once __DIR__ . '/linked_object.lib.php';
require_once __DIR__ . '/debug.lib.php';
require_once __DIR__ . '/component.lib.php';
require_once __DIR__ . '/dolibarr.lib.php';

/**
 * Print llxHeader with Saturne custom enhancements
 *
 * @param int $load_media_gallery Load media gallery on page
 * @param string $head Show header
 * @param string $title Page title
 * @param string $help_url Help url shown in "?" tooltip
 * @param string $target Target to use on links
 * @param int $disablejs More content into html header
 * @param int $disablehead More content into html header
 * @param array $arrayofjs Array of complementary js files
 * @param array $arrayofcss Array of complementary css files
 * @param string $morequerystring Query string to add to the link "print" to get same parameters (use only if autodetect fails)
 * @param string $morecssonbody More CSS on body tag. For example 'classforhorizontalscrolloftabs'.
 * @param string $replacemainareaby Replace call to main_area() by a print of this string
 * @param int $disablenofollow Disable the "nofollow" on meta robot header
 * @param int $disablenoindex Disable the "noindex" on meta robot header
 * @throws Exception
 */
function saturne_header(int $load_media_gallery = 0, string $head = '', string $title = '', string $help_url = '', string $target = '', int $disablejs = 0, int $disablehead = 0, array $arrayofjs = [], array $arrayofcss = [], string $morequerystring = '', string $morecssonbody = '', string $replacemainareaby = '', int $disablenofollow = 0, int $disablenoindex = 0)
{
    global $langs, $mediaGalleryAjax, $moduleNameLowerCase, $subaction, $user;

    // The media library belongs to the logged in users of the module: a public page keeps what the
    // flag also loads (the signature pad), never the library nor its actions
    $loadLibrary = $load_media_gallery && !defined('NOLOGIN') && is_object($user) && !empty($user->id);

    // A call of the library list wants one piece of the page: it is answered before the page is drawn
    if ($loadLibrary && in_array($subaction, ['pendingMedias', 'listMediaTargets', 'assignMedias', 'setMediaDescription', 'describeMediaAI', 'unlinkMediaFromRecord', 'syncMediaLibrary'], true)) {
        $mediaGalleryAjax = true;
        include __DIR__ . '/../core/tpl/medias/medias_gallery_modal.tpl.php';
        exit;
    }

    // Modern back office theme (css/scss/theme): logged-in pages only, the public pages and the PWAs
    // keep their own design
    $isBackOffice = !defined('NOLOGIN') && !preg_match('/(^|\s)(template-pwa|page-public[\w-]*)(\s|$)/', $morecssonbody);
    if ($isBackOffice) {
        $morecssonbody = trim('saturne-theme ' . $morecssonbody);
    }

    //CSS
    $cssList[]       = '/saturne/css/saturne.min.css';
    $relativeCssPath = $moduleNameLowerCase . '/css/' . $moduleNameLowerCase . '.min.css';
    $absoluteCssPath = dol_buildpath('/' . $relativeCssPath);
    if (file_exists($absoluteCssPath)) {
        $cssList[] = '/' . $relativeCssPath;
    }
    $cssList[] = '/saturne/js/includes/flatpickr/flatpickr.min.css';

    // Assets are versioned here and not only by the llxHeader hook, as public pages may reach llxHeader() without any hook context
    $arrayofcss = array_map('saturne_htmlhead_asset_url', array_unique(array_merge($arrayofcss ?? [], $cssList)));

    //JS
    $jsList[] = '/saturne/js/saturne.min.js';

    if (!empty($load_media_gallery)) {
        $jsList[] = '/saturne/js/includes/signature-pad.min.js';
    }

    $relativeJsPath = $moduleNameLowerCase . '/js/' . $moduleNameLowerCase . '.min.js';
    $absoluteJsPath = dol_buildpath('/' . $relativeJsPath);
    if (file_exists($absoluteJsPath)) {
        $jsList[] = '/' . $relativeJsPath;
    }
    $jsList[] = '/saturne/js/includes/flatpickr/flatpickr.min.js';

    // English is built into flatpickr, any other language is a file of its l10n folder
    $flatpickrLocalePath = '/saturne/js/includes/flatpickr/l10n/' . substr($langs->defaultlang, 0, 2) . '.js';
    if (file_exists(dol_buildpath($flatpickrLocalePath))) {
        $jsList[] = $flatpickrLocalePath;
    }

    $arrayofjs = array_map('saturne_htmlhead_asset_url', array_unique(array_merge($arrayofjs ?? [], $jsList)));

    llxHeader($head, $title, $help_url, $target, $disablejs, $disablehead, $arrayofjs, $arrayofcss, $morequerystring, $morecssonbody, $replacemainareaby, $disablenofollow, $disablenoindex);

    ?>
        <script>
            window.saturne.config = window.saturne.config || {};
            window.saturne.config.urlRoot = '<?php echo DOL_URL_ROOT; ?>';
            window.saturne.config.saturneUrlRoot = '<?php echo dol_escape_js(dol_buildpath('/saturne', 1)); ?>';
        </script>
    <?php

    if ($loadLibrary) {
        //Media gallery
        include __DIR__ . '/../core/tpl/medias/medias_gallery_modal.tpl.php';
    }

    // Documents generated in the background: followed from every page of the back office
    if ($isBackOffice && is_object($user) && !empty($user->id)) {
        include __DIR__ . '/../core/tpl/documents/saturne_document_generation.tpl.php';
    }
}

/**
 * Displays an extended left-hand menu, typically used for secondary navigation within a module.
 *
 * This function generates a navigation menu based on a recursive tree structure
 * and displays it using a dedicated template. It requires global $langs and $user
 * objects for rendering the template.
 *
 * @param array $moreParams An associative array containing parameters to customize the menu display.
 * Expected keys include:
 * - 'objectModule' (string): The primary module name (e.g., 'digiquali').
 * - 'objectElement' (string): The specific element within the module (e.g., 'digiqualielement').
 * - 'sideBarSecondaryNavigationTitle' (string): The main title for the secondary navigation section,
 * typically translated (e.g., '$langs->trans("DigiQualiElementNavigationTitle")').
 * - 'sideBarSecondaryTitle' (string): A secondary title or subtitle for the sidebar,
 * typically translated (e.g., '$langs->trans("Mapping")').
 *
 * @return void
 *
 * @throws Exception If there are issues including the template file or if
 * `saturne_recurse_tree()` encounters an unhandled error.
 */
function saturne_more_left_menu(array $moreParams): void
{
    global $langs, $user; // $langs and $user are used in tpl

    // Generates the hierarchical data structure for the menu.
    $objectElementTree = saturne_recurse_tree($moreParams, 0);

    require_once __DIR__ . '/../core/tpl/menu/more_left_menu_view.tpl.php';
}

/**
 * Display recursive tree process
 *
 * @param  array $moreParams
 * @param  array $objectElementTree Global Object Element list after recursive process
 * @return void
 */
function saturne_display_recurse_tree(array $moreParams, array $objectElementTree): void
{
    global $conf, $langs, $user;

    $riskType = GETPOSTISSET('risk_type') && !empty(GETPOST('risk_type')) ? GETPOST('risk_type') : 'risk';

    if (!$user->hasRight($moreParams['moduleNameLowerCase'], $moreParams['objectElement'], 'read')) {
        print $langs->transnoentities('YouDontHaveTheRightOnObject', $langs->trans(dol_ucfirst($moreParams['objectElement'])));
        return;
    }

    foreach ($objectElementTree as $objectElement) { ?>
        <li class="unit type-<?php echo $objectElement['object']->element_type; ?>" id="unit<?php  echo $objectElement['object']->id; ?>" data-object-id="<?php  echo $objectElement['object']->id; ?>" data-element="<?php echo $objectElement['object']->element; ?>" data-module="<?php echo $objectElement['object']->module; ?>" data-class="<?php echo get_class($objectElement['object']); ?>">
            <div class="unit-container">
                <?php if ($user->hasRight($objectElement['object']->module, $objectElement['object']->element, 'write')) : ?>
                    <div class="unit-drag-handle" title="<?php echo dol_escape_htmltag($langs->trans('Reorder')); ?>"><i class="fas fa-grip-vertical"></i></div>
                <?php endif; ?>
                <?php if ($objectElement['object']->element_type == $objectElement['object']::ELEMENT_TYPE_0 && count($objectElement['children'])) { ?>
                    <div class="toggle-unit">
                        <i class="toggle-icon fas fa-chevron-right" id="menu<?php echo $objectElement['object']->id; ?>"></i>
                    </div>
                <?php } else { ?>
                    <div class="spacer"></div>
                <?php }
                print '<span class="open-media-gallery add-media modal-open photo digirisk-element-photo-' . $objectElement['object']->id . '" value="0">';
                print '<input type="hidden" class="modal-options" data-modal-to-open="media_gallery" data-from-id="' . $objectElement['object']->id . '" data-from-type="' . $objectElement['object']->element_type . '" data-from-subtype="photo" data-from-subdir="" data-photo-class="digirisk-element-photo-' . $objectElement['object']->id . '"/>';
                print saturne_show_medias_linked('digiriskdolibarr', $conf->digiriskdolibarr->multidir_output[$conf->entity] . '/' . $objectElement['object']->element_type . '/' . $objectElement['object']->ref, 'small', 1, 0, 0, 0, 50, 50, 1, 0, 0, $objectElement['object']->element_type . '/' . $objectElement['object']->ref, $objectElement['object'], 'photo', 0, 0, 0, 1, 'cursorpointer');
                print '</span>';
                ?>
                <div class="title-container">
                    <?php
                        echo saturne_get_button_component_html([
                            'id'        => 'slider',
                            'className' => 'linkElement',
                            'href'      => dol_buildpath('/' . $objectElement['object']->module . '/view/' . $objectElement['object']->element . '/' . $objectElement['object']->element . '_view.php', 1) . '?id=' . $objectElement['object']->id . '&risk_type=' . $riskType, //@todo gérer le lien
                            'spans' => [
                                [
                                    'className' => 'ref type-' . $objectElement['object']->element_type,
                                    'label'     => $objectElement['object']->ref, // Assuming $objectElement is defined elsewhere
                                ],
                                [
                                    'className' => 'name',
                                    'label'     => dol_trunc($objectElement['object']->label, 20), // Assuming dol_trunc is defined elsewhere
                                ]
                            ],
                        ]);
                    ?>
                </div>
                <?php if ($user->hasRight($objectElement['object']->module, $objectElement['object']->element, 'write') && $objectElement['object']->element_type == $objectElement['object']::ELEMENT_TYPE_0) : ?>
                    <div class="add-container">
                        <?php
                            echo saturne_get_button_component_html([
                                'className' => 'wpeo-button button-square-40 button-secondary wpeo-tooltip-event',
                                'href'      => dol_buildpath('/' . $objectElement['object']->module . '/view/' . $objectElement['object']->element . '/' . $objectElement['object']->element . '_card.php', 1) . '?action=create&element_type=0&fk_element=' . $objectElement['object']->id,
                                'moreAttr'  => [
                                    'data-direction' => 'bottom',
                                    'data-color'     => 'light',
                                    'aria-label'     => $langs->trans($objectElement['object']->fields['element_type']['arrayofkeyval'][0])
                                ],
                                'iconClass' => 'button-add fas fa-plus-circle',
                                'spans'     => [
                                    [
                                        'className' => 'button-label',
                                        'label'     => 'P'
                                    ]
                                ]
                            ]);

                            echo saturne_get_button_component_html([
                                'className' => 'wpeo-button button-square-40 wpeo-tooltip-event',
                                'href'      => dol_buildpath('/' . $objectElement['object']->module . '/view/' . $objectElement['object']->element . '/' . $objectElement['object']->element . '_card.php', 1) . '?action=create&element_type=1&fk_element=' . $objectElement['object']->id,
                                'moreAttr'  => [
                                    'data-direction' => 'bottom',
                                    'data-color'     => 'light',
                                    'aria-label'     => $langs->trans($objectElement['object']->fields['element_type']['arrayofkeyval'][1])
                                ],
                                'iconClass' => 'button-add fas fa-plus-circle',
                                'spans'     => [
                                    [
                                        'className' => 'button-label',
                                        'label'     => 'SP'
                                    ]
                                ]
                            ]);
                        ?>
                    </div>
                <?php endif; ?>
            </div>
            <?php if (!empty($objectElement['children'])) : ?>
                <ul class="sub-list"><?php saturne_display_recurse_tree($moreParams, $objectElement['children']) ?></ul>
            <?php endif; ?>
        </li>
        <?php
    }
}

/**
 * Recursive tree process
 *
 * @param  int|null  $parentID                  Element parent id of Digirisk Element object
 * @param  int       $depth                     Depth of tree
 * @param  bool      $addCurrentDigiriskElement Add current digirisk element info
 * @return array     $tree                      Global Digirisk Element list after recursive process
 * @throws Exception
 */
function saturne_recurse_tree($moreParams, ?int $parentID = null, int $depth = 0, bool $addCurrentDigiriskElement = false): array
{
    global $conf;

    require_once dol_buildpath('/' . $moreParams['moduleNameLowerCase'] . '/class/' . $moreParams['objectElement'] . '.class.php');

    $filter         = 't.entity IN (' . $conf->entity . ') AND t.fk_standard = ' . getDolGlobalInt(dol_strtoupper($moreParams['moduleNameLowerCase']) . '_ACTIVE_STANDARD');
    $filter        .= ' AND t.status = ' . SaturneElement::STATUS_VALIDATED;
    $objectElements = saturne_fetch_all_object_type($moreParams['objectClassName'], '', 'position', 0, 0, ['customsql' => $filter]);
    if (!is_array($objectElements) || empty($objectElements)) {
        $objectElements = [];
    }

    $tree = [];
    foreach ($objectElements as $objectElement) {
        if ($objectElement->fk_element == $parentID || ($objectElement->id == $parentID && $addCurrentDigiriskElement)) {
            $tree[$objectElement->id] = [
                'id'       => $objectElement->id,
                'depth'    => $depth,
                'object'   => $objectElement,
                'children' => saturne_recurse_tree($moreParams, $objectElement->id, $depth + 1)
            ];
        }
    }

    return $tree;
}

/**
 * Check user access on current page
 *
 * @param object|bool|int $permission        Permission to access to current page
 * @param object|null     $object            Object in current page
 * @param bool            $allowExternalUser Allow external user to have access at current page
 * @param string          $notFoundUrl       Where to redirect when the requested record does not
 *                                           exist, the object list then the module home by default
 */
function saturne_check_access(
    $permission,
    ?object $object = null,
    bool $allowExternalUser = false,
    string $notFoundUrl = ''
) {
    global $conf, $langs, $user, $moduleNameLowerCase;

    $moduleNameLowerCase = saturne_get_module_name();

    if (!$permission) {
        accessforbidden();
    }

    if (!$allowExternalUser) {
        if ($user->socid > 0) {
            accessforbidden();
        }
    }

    // Un enregistrement demande puis introuvable laisse l'objet vide : la page continuerait
    // jusqu'a passer une propriete nulle a une methode typee, et s'arreterait sur une erreur
    // fatale. Le test porte sur la tentative memorisee par SaturneObject::fetch() : un objet
    // volontairement vide, jamais charge, ne la porte pas et n'est donc pas concerne
    $recordWasFetched   = $object !== null && isset($object->fetchedResult);
    $recordWasRequested = $recordWasFetched && ($object->fetchedId > 0 || dol_strlen($object->fetchedRef));

    if ($recordWasRequested && $object->fetchedResult <= 0) {
        $langs->load('errors');
        setEventMessages($langs->trans('ErrorRecordNotFound'), null, 'errors');

        // La liste du type demande est le contexte le plus proche de ce que l'utilisateur
        // cherchait. Les modules la nomment view/<element>/<element>_list.php ; a defaut,
        // l'accueil du module prend le relais. Un objet consulte ailleurs que dans une liste,
        // comme les elements DigiRisk dans leur arborescence, passe sa propre destination
        $moduleHome = sprintf('/%1$s/%1$sindex.php', $moduleNameLowerCase);
        $objectList = sprintf('/%s/view/%2$s/%2$s_list.php', $moduleNameLowerCase, $object->element);
        $listExists = dol_strlen($object->element) && file_exists(dol_buildpath($objectList, 0));
        $urlToGo    = $listExists ? dol_buildpath($objectList, 1) : dol_buildpath($moduleHome, 1) . '?mainmenu=' . $moduleNameLowerCase;

        header('Location: ' . (dol_strlen($notFoundUrl) ? $notFoundUrl : $urlToGo));
        exit;
    }

    if (isModEnabled('multicompany')) {
        if ($object !== null && $object->id > 0) {
            if ($object->entity != $conf->entity) {
                setEventMessage($langs->trans('ChangeEntityRedirection'), 'warnings');
                $urltogo = dol_buildpath('/' . $moduleNameLowerCase . '/' . $moduleNameLowerCase . 'index.php', 1) . '?mainmenu=' . $moduleNameLowerCase;
                header('Location: ' . $urltogo);
                exit;
            }
        }
    }
}

/**
 * Check if saturne and current module are enabled
 *
 */
function saturne_check_modules_enabled()
{
    global $langs, $moduleNameLowerCase;

    $moduleNameLowerCase = saturne_get_module_name();

    if (!isModEnabled($moduleNameLowerCase) || !isModEnabled('saturne')) {
        if (!isModEnabled($moduleNameLowerCase)) {
            setEventMessage($langs->transnoentitiesnoconv('Enable' . ucfirst($moduleNameLowerCase)), 'warnings');
        }
        if (!isModEnabled('saturne')) {
            setEventMessage($langs->trans('EnableSaturne'), 'warnings');
        }
        $urltogo = dol_buildpath('/admin/modules.php?search_nature=external_Evarisk', 1);
        header('Location: ' . $urltogo);
        exit;
    }
}

/**
 * Print dol_get_fiche_head with Saturne custom enhancements
 *
 * The tabs come from <element>_prepare_head(), else <element>PrepareHead(). An object without any of them
 * (no card of its own, or library not loaded) gets a header without tabs instead of a fatal error
 *
 * @param  CommonObject $object    Current object
 * @param  string       $tabactive Tab active in navbar
 * @param  string       $title     Title navbar
 * @return void
 */
function saturne_get_fiche_head(CommonObject $object, string $tabactive = '', string $title = ''): void
{
    global $conf;

    $head  = [];
    $picto = '';

    // Configuration header
    if (property_exists($object, 'element')) {
        $element = $object->element;

        if ($object->element == 'contrat') {
            $element = 'contract';
        } elseif ($object->element == 'project_task') {
            $element = 'task';
        }

        $prepareHeads = [$element . '_prepare_head', $element . 'PrepareHead'];
        $prepareHead  = '';
        foreach ($prepareHeads as $candidate) {
            if (function_exists($candidate)) {
                $prepareHead = $candidate;
                break;
            }
        }

        // task_prepare_head() reads the ref of the project of the task, that the task pages of Dolibarr
        // load beforehand: a Saturne tab on a task left it unloaded
        if ($element == 'task' && !is_object($object->project)) {
            $object->fetchProject();
        }

        if ($prepareHead !== '') {
            $head = $prepareHead($object);
        } else {
            dol_syslog(__FUNCTION__ . ' no ' . implode('() nor ', $prepareHeads) . '() for ' . get_class($object) . ', header shown without tabs', LOG_WARNING);
        }
    }
    if (property_exists($object, 'picto')) {
        $picto = $object->picto;
    }
    if ($conf->browser->layout == 'phone') {
        $conf->dol_optimize_smallscreen = 0;
    }

    print saturne_get_tabs_head($head, $tabactive, $title, $picto, $conf->browser->layout != 'phone' ? 0 : 5, 'saturne');
}

/**
 * Bar of tabs of a card or of a setup page, with the groups of saturne_head_set_groups(): one tab per group in the
 * bar, the tabs of the group of the open page under it. A bar without any group is the one of Dolibarr
 *
 * @param  array  $head           Tabs
 * @param  string $tabActive      Key of the tab of the open page
 * @param  string $title          Title of the bar
 * @param  string $picto          Picto of the bar
 * @param  int    $limitToShow    Tabs shown before the others go in a menu, 0 for the setting of Dolibarr
 * @param  string $moreTabsSuffix Suffix of the id of that menu
 * @return string                 HTML
 */
function saturne_get_tabs_head(array $head, string $tabActive, string $title = '', string $picto = '', int $limitToShow = 0, string $moreTabsSuffix = ''): string
{
    $groupedHead = saturne_head_group_tabs($head, $tabActive);
    if (empty($groupedHead['subTabs'])) {
        return dol_get_fiche_head($groupedHead['head'], $groupedHead['tabActive'], $title, -1, $picto, 0, '', '', $limitToShow, $moreTabsSuffix);
    }

    // The tabs of the group go between the bar and the content, which dol_get_fiche_end() closes: they span the
    // width of the page above what the content puts on its side, as the sections of a setup page
    $out  = dol_get_fiche_head($groupedHead['head'], $groupedHead['tabActive'], $title, 1, $picto, 0, '', '', $limitToShow, $moreTabsSuffix);
    $out .= saturne_get_head_sub_tabs($groupedHead['subTabs'], $tabActive);
    $out .= "\n" . '<div id="dragDropAreaTabBar" class="tabBar">' . "\n";

    return $out;
}

/**
 * Put the tabs of the setup pages of a module in groups, as saturne_head_set_groups(), with a group for the tabs
 * every module has: its settings, public interface, documents, PWA and about page. A bar of six tabs or less holds
 * on one line and stays flat
 *
 * @param  array $head   Tabs of the setup pages, from <module>_admin_prepare_head()
 * @param  array $groups Groups of the module, as for saturne_head_set_groups(). A group 'settings' changes the
 *                       common one: only the values it gives, its tabs for instance
 * @return array         Tabs, the ones of a group marked with it
 */
function saturne_admin_head_set_groups(array $head, array $groups = []): array
{
    global $langs;

    if (count($head) <= 6) {
        return $head;
    }

    $allGroups = [
        'settings' => [
            'label' => $langs->trans('TabGroupSettings'),
            'picto' => 'fas fa-cog',
            'tabs'  => ['settings', 'publicinterface', 'documents', 'pwa', 'about'],
        ],
    ];
    foreach ($groups as $groupKey => $group) {
        $allGroups[$groupKey] = array_merge($allGroups[$groupKey] ?? [], $group);
    }

    $head = saturne_head_set_groups($head, $allGroups);

    // The common group closes the bar wherever the module puts its settings tab: the same bar in every module
    ksort($head);
    $settingsTabs = array_filter($head, function ($tab) {
        return ($tab['group']['key'] ?? '') === 'settings';
    });

    return array_merge(array_diff_key($head, $settingsTabs), $settingsTabs);
}

/**
 * Put tabs of a card in groups: saturne_get_fiche_head() then shows one tab per group, and the tabs of the group
 * of the open page under the bar
 *
 * The tabs are found by their key, the third value of a tab, whatever the module that added them: a module can
 * put in its groups the tabs another module adds to its card. A key that no tab has is skipped, so a tab hidden
 * by a right or by the type of the element leaves the others of its group in place
 *
 * @param  array $head   Tabs of the card
 * @param  array $groups Groups by key: ['label' => translated label, 'picto' => classes of a Font Awesome icon,
 *                       'tabs' => keys of its tabs in the order of the group]. The group shows where the first
 *                       of its tabs was in the bar, and leads to the first of 'tabs' that the user has
 * @return array         Tabs, the ones of a group marked with it
 */
function saturne_head_set_groups(array $head, array $groups): array
{
    foreach ($groups as $groupKey => $group) {
        $positions = array_flip(array_values($group['tabs']));
        foreach ($head as $index => $tab) {
            if (isset($tab[2]) && isset($positions[$tab[2]])) {
                $head[$index]['group'] = [
                    'key'      => (string) $groupKey,
                    'label'    => $group['label'],
                    'picto'    => $group['picto'],
                    'position' => $positions[$tab[2]],
                ];
            }
        }
    }

    return $head;
}

/**
 * Tabs of the bar of a card with its groups: one tab per group, where the first of its tabs was, which leads to
 * the first tab of the group. A group left with a single tab shows that tab as it is
 *
 * @param  array  $head      Tabs of the card, marked by saturne_head_set_groups()
 * @param  string $tabActive Key of the tab of the open page
 * @return array             ['head' => tabs of the bar, 'tabActive' => key of the tab lit in the bar,
 *                           'subTabs' => tabs of the group of the open page, empty out of a group]
 */
function saturne_head_group_tabs(array $head, string $tabActive): array
{
    global $conf;

    $result = ['head' => $head, 'tabActive' => $tabActive, 'subTabs' => []];

    // Without any group the tabs are left as they are, numbering included
    $grouped = array_filter($head, function ($tab) {
        return is_array($tab) && is_array($tab['group'] ?? null);
    });
    if (empty($grouped)) {
        return $result;
    }

    ksort($head);

    $bar     = [];
    $members = [];
    foreach ($head as $tab) {
        if (!is_array($tab['group'] ?? null)) {
            $bar[] = $tab;
            continue;
        }

        $groupKey = $tab['group']['key'];
        if (!isset($members[$groupKey])) {
            $bar[] = $groupKey;
        }
        $members[$groupKey][] = $tab;
    }

    foreach ($bar as $index => $tab) {
        if (!is_string($tab)) {
            continue;
        }

        $tabs = $members[$tab];
        if (count($tabs) == 1) {
            $bar[$index] = $tabs[0];
            continue;
        }

        usort($tabs, function ($a, $b) {
            return $a['group']['position'] <=> $b['group']['position'];
        });

        $group  = $tabs[0]['group'];
        $tabKey = 'group' . ucfirst($tab);
        $picto  = '<i class="' . dol_escape_htmltag($group['picto']) . ($conf->browser->layout != 'phone' ? ' pictofixedwidth' : '') . '"></i>';

        $bar[$index] = [
            0 => $tabs[0][0],
            1 => $picto . ($conf->browser->layout != 'phone' ? dol_escape_htmltag($group['label']) : ''),
            2 => $tabKey,
        ];

        if (in_array($tabActive, array_column($tabs, 2), true)) {
            $result['tabActive'] = $tabKey;
            $result['subTabs']   = $tabs;
        }
    }

    $result['head'] = $bar;

    return $result;
}

/**
 * Tabs of the group of the open page, shown under the bar of the card
 *
 * @param  array  $subTabs   Tabs of the group, from saturne_head_group_tabs()
 * @param  string $tabActive Key of the tab of the open page
 * @return string            HTML, empty out of a group
 */
function saturne_get_head_sub_tabs(array $subTabs, string $tabActive): string
{
    if (empty($subTabs)) {
        return '';
    }

    $out = '<nav class="saturne-subtabs">';
    foreach ($subTabs as $tab) {
        $isActive = ($tab[2] === $tabActive);

        // The key stays the id of the link, as on the tab it was
        $out .= '<a class="saturne-subtabs__tab' . ($isActive ? ' is-active' : '') . '" id="' . dol_escape_htmltag($tab[2]) . '" href="' . dol_escape_htmltag($tab[0]) . '"' . ($isActive ? ' aria-current="page"' : '') . '>';
        $out .= $tab[1];
        $out .= '</a>';
    }

    return $out . '</nav>';
}

/**
 * Print dol_banner_tab with Saturne custom enhancements
 *
 * @param  Object $object      Object to show
 * @param  string $paramId     Name of parameter to use to name the id into the URL next/previous link
 * @param  string $moreHtml    More html content to output just before the nav bar
 * @param  int    $showNav     Show Condition (navigation is shown if value is 1)
 * @param  string $fieldId     Field name for select next et previous (we make the select max and min on this field). Use 'none' for no prev/next search.
 * @param  string $fieldRef    Field name objet ref (object->ref) for select next and previous
 * @param  string $moreHtmlRef More html to show after the ref (see $morehtmlleft for before)
 * @param  bool   $handlePhoto Manage photo
 * @param  array  $moreParams  More params
 * @return void
 */
function saturne_banner_tab(object $object, string $paramId = 'ref', string $moreHtml = '', int $showNav = 1, string $fieldId = 'ref', string $fieldRef = 'ref', string $moreHtmlRef = '', bool $handlePhoto = false, array $moreParams = []): void
{
    global $db, $form, $langs, $hookmanager, $moduleName, $moduleNameLowerCase, $user;

    // dol_banner_tab() and showrefnav() use the global $form: a page that did not create it (e.g. the medias tab) would end on a fatal error
    if (!is_object($form)) {
        require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';
        $form = new Form($db);
    }

    if (isModEnabled('project')) {
        require_once DOL_DOCUMENT_ROOT . '/projet/class/project.class.php';
    }

    if (empty($moreHtml)) {
        $moreHtml = '<a href="' . dol_buildpath('/' . $moduleNameLowerCase . '/view/' . $object->element . '/' . $object->element . '_list.php', 1) . '?restore_lastsearch_values=1&object_type=' . $object->element . '">' . $langs->trans('BackToList') . '</a>';
    }

    $saturneMoreHtmlRef = '';
    if (array_key_exists('label', $object->fields) && dol_strlen($object->label)) {
        // Render the label inline-editable (contenteditable) when the user can write and the object can still be
        // modified, using the same mechanism as the list inline edits (saved via saturne_update_field.php).
        $labelElement = $object->element . (!empty($object->module) ? '@' . $object->module : '');
        $isModifiable = !method_exists($object, 'isModifiable') || $object->isModifiable();
        if ($isModifiable && saturne_user_can_write_element($user, $object, $labelElement)) {
            $saturneMoreHtmlRef .= '<span class="banner-ref-sep"> - </span><span class="contenteditable" contenteditable="true" role="textbox" aria-label="' . dol_escape_htmltag($langs->trans('Label')) . '" data-field="label" data-id="' . ((int) $object->id) . '" data-element="' . dol_escape_htmltag($labelElement) . '" data-table="' . dol_escape_htmltag($object->table_element) . '" data-type="text">' . dol_escape_htmltag($object->label) . '</span><br>';
        } else {
            $saturneMoreHtmlRef .= '<span class="banner-ref-sep"> - </span>' . dol_escape_htmltag($object->label) . '<br>';
        }
    }

    $saturneMoreHtmlRef .= '<div class="refidno">';

    $saturneMoreHtmlRef .= $moreHtmlRef;

    $parameters = [];
    $resHook    = $hookmanager->executeHooks('saturneBannerTab', $parameters, $object); // Note that $action and $object may have been modified by some hooks
    if ($resHook < 0) {
        setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
    } else {
        $customMoreHtmlRef = '';
        if (!empty($hookmanager->resArray)) {
            list($customMoreHtmlRef, $moreParams) = $hookmanager->resArray;
        } elseif (!empty($hookmanager->resPrint)) {
            $customMoreHtmlRef = $hookmanager->resPrint;
        }

        $saturneMoreHtmlRef .= $customMoreHtmlRef;
    }

    // Banner
    $bannerElements = ['societe', 'project'];
    if (!empty($moreParams['bannerElement'])) {
        $bannerElements[] = $moreParams['bannerElement'];
    }
    foreach ($bannerElements as $bannerElement) {
        $objectKey    = '';
        $possibleKeys = [];
        if (isModEnabled($bannerElement)) {
            if ($bannerElement == 'societe') {
                $possibleKeys = ['socid', 'fk_soc'];
            } elseif ($bannerElement == 'project') {
                $possibleKeys = ['projectid', 'fk_project'];
            } elseif ($bannerElement == $moreParams['bannerElement']) {
                $possibleKeys = $moreParams['possibleKeys'];
            }

            foreach ($possibleKeys as $key) {
                if (isset($object->$key) || isset($object->fields[$key])) {
                    $objectKey = $key;
                    break;
                }
            }

            if (dol_strlen($objectKey)) {
                $className           = ucfirst($bannerElement);
                $BannerElementObject = new $className($db);
                $constName           = get_class($object) . '::STATUS_LOCKED';
                if (defined($constName) && $object->status < $object::STATUS_LOCKED) {
                    if (GETPOST('action') == 'edit_' . $bannerElement) {
                        $saturneMoreHtmlRef .= '<form method="post" action="' . $_SERVER['PHP_SELF'] . '?id=' . $object->id . '&module_name=' . $moduleName . '&object_type=' . GETPOST('object_type') . '">';
                        $saturneMoreHtmlRef .= '<input type="hidden" name="action" value="set_' . $bannerElement . '">';
                        $saturneMoreHtmlRef .= '<input type="hidden" name="' . $bannerElement . '_key" value="' . $objectKey . '">';
                        $saturneMoreHtmlRef .= '<input type="hidden" name="token" value="' . newToken() . '">';
                        if ($bannerElement == 'societe') {
                            $form = new Form($db);
                            $saturneMoreHtmlRef .= img_picto($langs->trans('ThirdParty'), 'company', 'class="pictofixedwidth"') . $form->select_company($object->$objectKey, $objectKey, '', 1, 0, 0, [], 0, 'maxwidth500 widthcentpercentminusx');
                        } elseif ($bannerElement == 'project') {
                            $formProject = new FormProjets($db);
                            $saturneMoreHtmlRef .= img_picto($langs->trans('Project'), 'project', 'class="pictofixedwidth"') . $formProject->select_projects(-1, $object->$objectKey, $objectKey, 0, 0, 1, 0, 1, 0, 0, '', 1, 0, 'maxwidth500 widthcentpercentminusx');
                        } elseif ($bannerElement == $moreParams['bannerElement']) {
                            $form = new Form($db);
                            $objectLists = saturne_fetch_all_object_type($moreParams['className']);
                            if (is_array($objectLists) && !empty($objectLists)) {
                                $objectListArray = [];
                                foreach ($objectLists as $objectKeyList => $objectList) {
                                    $objectListArray[$objectKeyList] = $objectList->ref;
                                }
                                $saturneMoreHtmlRef .= img_picto($langs->trans($moreParams['title']), $moreParams['picto'], 'class="pictofixedwidth"') . $form::selectarray($objectKey, $objectListArray, $object->$objectKey, 1, 0, '', '', 0, 0, '', 'maxwidth500 widthcentpercentminusx');
                            }
                        }
                        $saturneMoreHtmlRef .= '<input type="submit" class="button valignmiddle" value="' . $langs->trans('Modify') . '">';
                        $saturneMoreHtmlRef .= '</form>';
                    } else {
                        $BannerElementObject->fetch((int) $object->$objectKey);
                        if ($bannerElement == 'societe') {
                            $saturneMoreHtmlRef .= $object->$objectKey > 0 ? $BannerElementObject->getNomUrl(1) : img_picto($langs->trans('ThirdParty'), 'company');
                        } elseif ($bannerElement == 'project') {
                            $saturneMoreHtmlRef .= $object->$objectKey > 0 ? $BannerElementObject->getNomUrl(1, '', 1) : img_picto($langs->trans('Project'), 'project');
                        } elseif ($bannerElement == $moreParams['bannerElement']) {
                            $saturneMoreHtmlRef .= $object->$objectKey > 0 ? $BannerElementObject->getNomUrl(1) : img_picto($langs->trans($moreParams['title']), $moreParams['picto']);
                        }
                        if (empty($moreParams[$bannerElement]['disable_edit'])) {
                            $saturneMoreHtmlRef .= ' <a class="editfielda" href="' . $_SERVER['PHP_SELF'] . '?action=edit_' . $bannerElement . '&id=' . $object->id . '&module_name=' . $moduleName . '&object_type=' . GETPOST('object_type') . '&token=' . newToken() . '">' . img_edit($langs->transnoentitiesnoconv($bannerElement == 'societe' ? 'SetThirdParty' : 'Set' . ucfirst($bannerElement))) . '</a>';
                        }
                    }
                } else {
                    $BannerElementObject->fetch((int) $object->$objectKey);
                    if ($bannerElement == 'societe' || $bannerElement == ($moreParams['bannerElement'] ?? null)) {
                        $saturneMoreHtmlRef .= $object->$objectKey > 0 ? $BannerElementObject->getNomUrl(1) : '';
                    } elseif ($bannerElement == 'project') {
                        $saturneMoreHtmlRef .= $object->$objectKey > 0 ? $BannerElementObject->getNomUrl(1, '', 1) : '';
                    }
                }
                $saturneMoreHtmlRef .= '<br>';
            }
        }
    }
    $saturneMoreHtmlRef .= '</div>';

    $moreParamsBannerTab = (!empty($moreParams['bannerTab']) ? $moreParams['bannerTab'] : '');
    $moreParamsMoreHtml  = ((!empty($moreParams['moreHtml']) && $moreHtml != 'none' && $moreParams['moreHtml'] != 'none') ? $moreHtml : '');

    if (!$handlePhoto) {
        $moreParamsBannerTab = (empty($moreParamsBannerTab) ? '&module_name=' . $moduleName . '&object_type=' . $object->element : $moreParamsBannerTab);
        dol_banner_tab($object, $paramId, $moreParamsMoreHtml, $showNav, $fieldId, $fieldRef, $saturneMoreHtmlRef, $moreParamsBannerTab);
    } else {
        global $conf;

        // Expose the object subtype (if any) so modules can style the ref/label (e.g. as a badge).
        $bannerTypeClass = (property_exists($object, 'element_type') && dol_strlen($object->element_type)) ? ' banner-element-' . dol_string_nospecial($object->element_type) : '';
        print '<div class="arearef heightref valignmiddle centpercent' . $bannerTypeClass . '">';

        $modulePart   = '';
        $bannerEntity = !empty($object->entity) ? (int) $object->entity : (int) $conf->entity;
        $baseDir      = $conf->$moduleNameLowerCase->multidir_output[$bannerEntity] ?? ($conf->$moduleNameLowerCase->dir_output ?? '');
        $subDir       = $object->element . '/' . $object->ref . '/photos/';

        $resHook = $hookmanager->executeHooks('saturneBannerTabCustomSubdir', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
        if ($resHook > 0) {
            if (!empty($hookmanager->resArray)) {
                if (!empty($hookmanager->resArray['modulepart'])) {
                    $modulePart = $hookmanager->resArray['modulepart'];
                }
                if (!empty($hookmanager->resArray['dir'])) {
                    $baseDir = $hookmanager->resArray['dir'];
                }
                if (!empty($hookmanager->resArray['subdir'])) {
                    $subDir = $hookmanager->resArray['subdir'];
                }
                if (!empty($hookmanager->resArray['photoLimit'])) {
                    $photoLimit = $hookmanager->resArray['photoLimit'];
                }
            }
        }

        $bannerPhoto = saturne_show_medias_linked((dol_strlen($modulePart) > 0 ? $modulePart : $moduleNameLowerCase), $baseDir . '/' . $subDir, 'small', $photoLimit ?? 0, 0, 0, 0, 88, 88, 0, 0, 0, $subDir, $object, 'photo', 0, 0, 0, 1);
        if (strpos($bannerPhoto, 'nophoto.png') !== false) {
            // Use the same "no photo" placeholder as the element tree/menu for a consistent look.
            $bannerPhoto = saturne_get_nophoto_placeholder(88);
        }
        $moreHtmlLeft = '<div class="floatleft inline-block valignmiddle divphotoref">' . $bannerPhoto . '</div>';
        print $form->showrefnav($object, $paramId, $moreParamsMoreHtml, $showNav, $fieldId, $fieldRef, $saturneMoreHtmlRef, $moreParamsBannerTab, 0, $moreHtmlLeft, $object->getLibStatut(6));
        print '</div>';
    }

    print '<div class="underbanner clearboth"></div>';
}

/**
 *  Return the lowercase module name of the current context.
 *
 *  The $moduleNameLowerCase global is only set by the pages of the Saturne based modules. Everywhere else
 *  (trigger, cron, API, core Dolibarr page) it is null, which breaks every string typed signature it reaches.
 *  Resolve it from the object being handled when there is one, and default to saturne.
 *
 * @param  object|null $object Object carrying the module it belongs to
 * @return string              Lowercase module name, never empty
 */
function saturne_get_module_name(?object $object = null): string
{
    global $moduleNameLowerCase;

    if (!empty($moduleNameLowerCase)) {
        return $moduleNameLowerCase;
    }

    // Signature lines carry their owning module in module_name, the other Saturne objects expose it as a property
    if (!empty($object->module_name)) {
        return $object->module_name;
    }
    if (!empty($object->module)) {
        return $object->module;
    }

    return 'saturne';
}

/**
 *  Load saturne and module translation files.
 *
 * @param array $domains Array of lang files to load
 */
function saturne_load_langs(array $domains = [])
{
    global $langs;

    $moduleNameLowerCase = saturne_get_module_name();

    // 'errors' last: the first loaded definition wins, so module domains keep priority. Without it,
    // trans('SomeErrorKey', $param) returns the bare key, and get_htmloutput_mesg() translates that key
    // at display time without the parameters — the user reads a message with empty placeholders.
    $langs->loadLangs(['saturne@saturne', 'object@saturne', 'signature@saturne', 'medias@saturne', 'component@saturne', $moduleNameLowerCase . '@' . $moduleNameLowerCase, 'errors']);

    if (!empty($domains)) {
        foreach ($domains as $domain) {
            $langs->load($domain);
        }
    }
}

/**
 *  Return HTML select list of a dictionary.
 *
 * @param  string $htmlName        Name of select zone.
 * @param  string $dictionaryTable Dictionary table.
 * @param  string $keyField        Field for key.
 * @param  string $labelField      Label field.
 * @param  string $selected        Selected value.
 * @param  int    $useEmpty        1 = Add an empty value in list, 2 = Add an empty value in list only if there is more than 2 entries.
 * @param  string $moreAttrib      More attributes on HTML select tag.
 * @param  string $placeHolder     Placeholder.
 * @param  string $moreCSS         More css.
 * @return string
 */
function saturne_select_dictionary(string $htmlName, string $dictionaryTable, string $keyField = 'code', string $labelField = 'label', string $selected = '', int $useEmpty = 0, string $moreAttrib = '', string $placeHolder = '', string $moreCSS = 'minwidth150'): string
{
    global $langs, $db;

    $langs->load('admin');

    $out = '';
    $sql = 'SELECT rowid, ' . $keyField . ', ' . $labelField;
    $sql .= ' FROM ' . MAIN_DB_PREFIX . $dictionaryTable;
    $sql .= $db->order('position', 'ASC');

    $result = $db->query($sql);
    if ($result) {
        $num = $db->num_rows($result);
        $i   = 0;
        if ($num) {
            $out = '<select id="select' . $htmlName . '" class="flat selectdictionary' . ($moreCSS ? ' ' . $moreCSS : '') . '" name="' . $htmlName . '"' . ($moreAttrib ? ' ' . $moreAttrib : '') . '>';
            if ($useEmpty == 1 || ($useEmpty == 2 && $num > 1)) {
                $out .= '<option value="-1">' . (dol_strlen($placeHolder) > 0 ? $langs->transnoentities($placeHolder) : '') . '</option>';
            }

            while ($i < $num) {
                $obj = $db->fetch_object($result);
                if ($selected == $obj->rowid || $selected == $obj->$keyField) {
                    $out .= '<option value="' . $obj->$keyField . '" selected>';
                } else {
                    $out .= '<option value="' . $obj->$keyField . '">';
                }
                $out .= $langs->transnoentities($obj->$labelField);
                $out .= '</option>';
                $i++;
            }
            $out .= '</select>';
            $out .= ajax_combobox('select' . $htmlName);
        } else {
            $out = $langs->trans('DictionaryEmpty');
        }
    } else {
        dol_print_error($db);
    }
    return $out;
}

/**
 * Load dictionary from database.
 *
 * @param  string    $tableName SQL table name.
 * @param  string    $sortOrder Sort Order.
 * @param  string    $sortField Sort field.
 * @return array|int            0< if KO, >0 if OK.
 */
function saturne_fetch_dictionary(string $tableName, string $sortOrder = 'ASC', string $sortField = 't.position')
{
    global $db;

    $sql  = 'SELECT t.rowid, t.entity, t.ref, t.label, t.description, t.active, t.position';
    $sql .= ' FROM ' . MAIN_DB_PREFIX . $tableName . ' as t';
    $sql .= ' WHERE 1 = 1';
    $sql .= ' AND entity IN (0, ' . getEntity($tableName) . ')';

    if (!empty($sortField)) {
        $sql .= $db->order($sortField, $sortOrder);
    }

    $resql = $db->query($sql);
    if ($resql) {
        $num     = $db->num_rows($resql);
        $i       = 0;
        $records = [];
        while ($i < $num) {
            $obj = $db->fetch_object($resql);

            $record = new stdClass();

            $record->id          = $obj->rowid;
            $record->entity      = $obj->entity;
            $record->ref         = $obj->ref;
            $record->label       = $obj->label;
            $record->description = $obj->description;
            $record->active      = $obj->active;
            $record->position    = $obj->position;

            $records[$record->id] = $record;

            $i++;
        }

        $db->free($resql);

        return $records;
    } else {
        return -1;
    }
}

/**
 * Show category image
 *
 * @param  Categorie   $category Category object
 * @param  int         $noPrint  0 = Print option, 1 = output in string
 * @param  string      $moreCSS  More css
 * @return string|void
 */
function saturne_show_category_image(Categorie $category, int $noPrint = 0, string $moreCSS = '')
{
    global $conf, $langs;

    $out       = '';
    $maxWidth  = 50;
    $maxHeight = 50;

    $categoryPhotoDir = get_exdir($category->id, 2, 0, 0, $category, 'category') . $category->id . '/photos/';
    $dir              = $conf->categorie->multidir_output[$category->entity ?? 1] . '/' . $categoryPhotoDir;

    $photos = $category->liste_photos($dir);
    if (is_array($photos) && count($photos)) {
        foreach ($photos as $photo) {
            if ($photo['photo_vignette']) {
                $filename = $photo['photo_vignette'];
            } else {
                $filename = $photo['photo'];
            }

            // Image size
            $category->get_image_size($dir . $filename);
            $imgWidth  = ($category->imgWidth < $maxWidth) ? $category->imgWidth : $maxWidth;
            $imgHeight = ($category->imgHeight < $maxHeight) ? $category->imgHeight : $maxHeight;

            if ($noPrint) {
                $out = '<div><img width="' . $imgWidth . '" height="' . $imgHeight . '" class="photo ' . $moreCSS . '" src="' . dol_buildpath('/saturne/utils/viewimage.php', 1) . '?modulepart=category&entity=' . $category->entity . '&file=' . urlencode($categoryPhotoDir . $filename) . '" value="' . $category->id . '" title="' . $filename . '" alt=""></div>';
            } else {
                print '<div><img width="' . $imgWidth . '" height="' . $imgHeight . '" class="photo ' . $moreCSS . '" src="' . dol_buildpath('/saturne/utils/viewimage.php', 1) . '?modulepart=category&entity=' . $category->entity . '&file=' . urlencode($categoryPhotoDir . $filename) . '" value="' . $category->id . '" title="' . $filename . '" alt=""></div>';
            }
        }
    } else {
        print '<div><img width="' . $maxWidth . '" height="' . $maxHeight . '" class="photo ' . $moreCSS . '" src="' . DOL_URL_ROOT . '/public/theme/common/nophoto.png" title="' . $langs->trans('NoPhotoYet') . '" value="' . $category->id . '" alt=""></div>';
    }

    if ($noPrint) {
        return $out;
    }
}

/**
 * Create category
 *
 * @param  string $label       Label
 * @param  string $type        Type
 * @param  int    $fkParent    FkParent
 * @param  string $photoName   Photo name
 * @param  string $color       Color
 * @param  string $description Description
 * @param  int    $visible     Visible
 * @return int                 0 < if KO, category ID if OK
 */
function saturne_create_category(string $label = '', string $type = '', int $fkParent = 0, string $photoName = '', string $color = '', string $description = '', int $visible = 1): int
{
    global $conf, $db, $moduleNameLowerCase, $user;
    global $maxwidthmini, $maxheightmini, $maxwidthsmall, $maxheightsmall;

    require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';

    $category = new Categorie($db);

    if (!empty($type) && !isset($category->MAP_ID[$type])) {
        // DoliMeet is now Doliopi, its table was renamed with it: an install not upgraded yet still has the former one
        $sessionTable = isModEnabled('doliopi') ? 'doliopi_session' : 'dolimeet_session';

        $customTags = [
            'question'        => ['id' => 436301001, 'obj_class' => 'Question', 'obj_table' => 'digiquali_question'],
            'sheet'           => ['id' => 436301002, 'obj_class' => 'Sheet', 'obj_table' => 'digiquali_sheet'],
            'control'         => ['id' => 436301003, 'obj_class' => 'Control', 'obj_table' => 'digiquali_control'],
            'survey'          => ['id' => 436301004, 'obj_class' => 'Survey', 'obj_table' => 'digiquali_survey'],
            'questiongroup'   => ['id' => 436301005, 'obj_class' => 'QuestionGroup', 'obj_table' => 'digiquali_questiongroup'],
            'accident'        => ['id' => 436302001, 'obj_class' => 'Accident', 'obj_table' => 'digiriskdolibarr_accident'],
            'preventionplan'  => ['id' => 436302002, 'obj_class' => 'PreventionPlan', 'obj_table' => 'digiriskdolibarr_preventionplan'],
            'firepermit'      => ['id' => 436302003, 'obj_class' => 'FirePermit', 'obj_table' => 'digiriskdolibarr_firepermit'],
            'risk'            => ['id' => 436302004, 'obj_class' => 'Risk', 'obj_table' => 'digiriskdolibarr_risk'],
            'meeting'         => ['id' => 436304001, 'obj_class' => 'Meeting', 'obj_table' => $sessionTable],
            'trainingsession' => ['id' => 436304002, 'obj_class' => 'Trainingsession', 'obj_table' => $sessionTable],
            'audit'           => ['id' => 436304003, 'obj_class' => 'Audit', 'obj_table' => $sessionTable],
            'session'         => ['id' => 436304004, 'obj_class' => 'Session', 'obj_table' => $sessionTable]
        ];
        if (isset($customTags[$type])) {
            $category->MAP_ID[$type]        = $customTags[$type]['id'];
            $category->MAP_OBJ_CLASS[$type] = $customTags[$type]['obj_class'];
            $category->MAP_OBJ_TABLE[$type] = $customTags[$type]['obj_table'];
        }
    }

    $category->label       = $label;
    $category->type        = $type;
    $category->fk_parent   = $fkParent;
    $category->color       = $color;
    $category->description = $description;
    $category->visible     = $visible;

    $result = $category->create($user);

    if ($result < 0) {
        return -1;
    }

    if (dol_strlen($photoName) > 0) {
        $uploadDir = $conf->categorie->multidir_output[$conf->entity ?: 1];
        $dir       = $uploadDir . '/' . get_exdir($result, 2, 0, 0, $category, 'category') . $result . '/photos/';
        if (!is_dir($dir)) {
            dol_mkdir($dir);
        }

        $originFile = dol_buildpath('/' . $moduleNameLowerCase . '/img/pictos_' . $type . '/' . $photoName);
        dol_copy($originFile, $dir . $photoName);
        vignette($dir . $photoName, $maxwidthsmall, $maxheightsmall);
        vignette($dir . $photoName, $maxwidthmini, $maxheightmini, '_mini');
    }

    return $result;
}

/**
 * Get the type under which the categories of an object are registered by the constructCategory hooks
 *
 * It is the element of the object, unless its module registered it under a code of its own to keep clear of the other
 * modules (DigiRisk: digiriskaccident for its accidents). The type is then the one of the class and of the table of the object.
 *
 * @param  Categorie    $category Category
 * @param  CommonObject $object   Object
 * @return string                 Type of category, empty if the object has none
 */
function saturne_get_category_type(Categorie $category, CommonObject $object): string
{
    if (isset($category->MAP_OBJ_CLASS[$object->element])) {
        return $object->element;
    }

    foreach ($category->MAP_OBJ_TABLE as $type => $table) {
        if ($table === $object->table_element && ($category->MAP_OBJ_CLASS[$type] ?? '') === get_class($object)) {
            return $type;
        }
    }

    return '';
}

/**
 * Show notice
 *
 * @param  string   $title        Title
 * @param  string   $message      Message
 * @param  string   $type         Type of the notice
 * @param  string   $id           HTML Id for the notice
 * @param  bool     $visible      Visibility of the notice
 * @param  bool     $closeButton  Button to close
 * @param  string   $moreCss      More css
 * @param  string[] $translations Array of translations to manipulate notice with JS
 * @param  string[] $moreAttr     More html attributes
 *
 * @return string
 */
function saturne_show_notice(string $title = '', string $message = '', string $type = 'error', string $id = 'notice-infos', bool $visible = false, bool $closeButton = true, string $moreCss = '', array $translations = [], array $moreAttr = []): string
{
    $out = '<div class="wpeo-notice notice-' . $type;
    if (!$visible) {
        $out .= ' hidden';
    }
    $out .= ' ' . $moreCss . '"';
    $out .= ' id="' . $id . '"';
    foreach ($moreAttr as $attr => $value) {
        $out .= ' ' . $attr . '="' . $value . '"';
    }
    $out .= '>';

    foreach ($translations as $name => $translation) {
        $out .= '<input type="hidden" name="' . $name . '" value="' . $translation . '">';
    }

    $out .= '<div class="notice-content">';
    $out .= '<div class="notice-title">' . $title . '</div>';
    $out .= '<div class="notice-message">' . $message . '</div>';
    $out .= '</div>';

    if ($closeButton) {
        $out .= '<div class="notice-close"><i class="fas fa-times"></i></div>';
    }
    $out .= '</div>';

    return $out;
}

/**
 * Manage extra fields for add and update
 *
 * @param  array     $extraFieldsArrays      Array of extra fields
 * @param  array     $commonExtraFieldsValue Array of common extra fields value
 * @throws Exception
 */
function saturne_manage_extrafields(array $extraFieldsArrays, array $commonExtraFieldsValue = []): void
{
    global $db, $langs;

    require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';

    $extraFields = new ExtraFields($db);

    foreach ($extraFieldsArrays as $key => $extraField) {
        if (!isset($extraField['elementtype']) || !is_array($extraField['elementtype'])) {
            throw new Exception($langs->transnoentities('ExtrafieldsFieldMissing', 'elementtype', $key));
        }

        foreach ($extraField['elementtype'] as $extraFieldElementType) {
            // Add ExtraField
            $result = $extraFields->addExtraField(
                $key,
                $extraField['Label'],
                $extraField['type'],
                $extraField['position'],
                $extraField['length']   ?? '',
                $extraFieldElementType,
                $extraField['unique']   ?? $commonExtraFieldsValue['unique']   ?? 0,
                $extraField['required'] ?? $commonExtraFieldsValue['required'] ?? 0,
                $extraField['default']  ?? $commonExtraFieldsValue['default']  ?? '',
                (isset($extraField['params']) ? ['options' => $extraField['params']] : ''),
                $extraField['alwayseditable'] ?? $commonExtraFieldsValue['alwayseditable'] ?? 0,
                $extraField['perms']          ?? $commonExtraFieldsValue['perms']          ?? '',
                $extraField['list']           ?? $commonExtraFieldsValue['list']           ?? '',
                $extraField['help'][$extraFieldElementType] ?? $extraField['help'] ?? $commonExtraFieldsValue['help'] ?? '',
                $extraField['computed']    ?? $commonExtraFieldsValue['computed']    ?? '',
                $extraField['entity']      ?? $commonExtraFieldsValue['entity']      ?? '',
                $extraField['langfile']    ?? $commonExtraFieldsValue['langfile']    ?? '',
                $extraField['enabled']     ?? $commonExtraFieldsValue['enabled']     ?? '1',
                $extraField['totalizable'] ?? $commonExtraFieldsValue['totalizable'] ?? 0,
                $extraField['printable']   ?? $commonExtraFieldsValue['printable']   ?? 0,
                $extraField['moreparams']  ?? $commonExtraFieldsValue['moreparams']  ?? []
            );

            if ($result < 0) {
                throw new Exception($langs->transnoentities('ExtrafieldsFieldAddFailed', $key));
            }

            // Update ExtraField
            $result = $extraFields->update(
                $key,
                $extraField['Label'],
                $extraField['type'],
                $extraField['length'] ?? '',
                $extraFieldElementType,
                $extraField['unique']   ?? $commonExtraFieldsValue['unique']   ?? 0,
                $extraField['required'] ?? $commonExtraFieldsValue['required'] ?? 0,
                $extraField['position'],
                (isset($extraField['params']) ? ['options' => $extraField['params']] : ''),
                $extraField['alwayseditable'] ?? $commonExtraFieldsValue['alwayseditable'] ?? 0,
                $extraField['perms']          ?? $commonExtraFieldsValue['perms']          ?? '',
                $extraField['list']           ?? $commonExtraFieldsValue['list']           ?? '',
                $extraField['help'][$extraFieldElementType] ?? $extraField['help'] ?? $commonExtraFieldsValue['help'] ?? '',
                $extraField['default']     ?? $commonExtraFieldsValue['default']     ?? '',
                $extraField['computed']    ?? $commonExtraFieldsValue['computed']    ?? '',
                $extraField['entity']      ?? $commonExtraFieldsValue['entity']      ?? '',
                $extraField['langfile']    ?? $commonExtraFieldsValue['langfile']    ?? '',
                $extraField['enabled']     ?? $commonExtraFieldsValue['enabled']     ?? '1',
                $extraField['totalizable'] ?? $commonExtraFieldsValue['totalizable'] ?? 0,
                $extraField['printable']   ?? $commonExtraFieldsValue['printable']   ?? 0,
                $extraField['moreparams']  ?? $commonExtraFieldsValue['moreparams']  ?? []
            );

            if ($result < 0) {
                throw new Exception($langs->transnoentities('ExtrafieldsFieldUpdateFailed', $key));
            }
        }
    }
}

/**
 * Load list parameters
 *
 * @param string $contexName     Context name
 * @return array $listParameters Array of list parameters
 */
function saturne_load_list_parameters(string $contexName): array
{
    $listParameters = [];

    $listParameters['confirm']     = GETPOST('confirm', 'alpha');      // Result of a confirmation
    $listParameters['toselect']    = GETPOST('toselect', 'array:int'); // Array of ids of elements selected into a list
    $listParameters['contextpage'] = (GETPOSTISSET('contextpage') && GETPOST('contextpage', 'aZ09')) ? GETPOST('contextpage', 'aZ09') : $contexName . 'list'; // To manage different context of search, 'aZ09' keeps the underscores a context may hold
    $listParameters['optioncss']   = GETPOST('optioncss', 'aZ'); // Option for the css output (always '' except when 'print')
    $listParameters['mode']        = GETPOST('mode', 'aZ');      // The display mode ('list', 'kanban', 'pwa', 'calendar', 'gantt', ...)
    //$listParameters['groupby']     = GETPOST('groupby', 'aZ09'); // Example: $groupby = 'p.fk_opp_status' or $groupby = 'p.fk_statut'

    return $listParameters;
}

/**
 * Get the status search filter from POST, or a default set of statuses.
 *
 * Honors the (multiselect) status filter posted as an array of int. When the user
 * has not selected anything, falls back to $defaultStatuses. Used by list views to
 * make the "Archived" status option actually reachable while keeping a sane default.
 *
 * @param  int[] $defaultStatuses Default statuses applied when no filter is posted
 * @return int[]                  Statuses to filter on
 */
function saturne_get_status_search_filter(array $defaultStatuses): array
{
    $posted = GETPOST('search_status', 'array:int');
    if (is_array($posted) && !empty($posted)) {
        return $posted;
    }

    return $defaultStatuses;
}


/**
 * Load pagination parameters for list
 *
 * @return array $paginationParameters Array of pagination parameters
 */
function saturne_load_pagination_parameters(): array
{
    global $conf;

    $paginationParameters = [];

    $paginationParameters['limit']     = GETPOSTINT('limit') ? GETPOSTINT('limit') : $conf->liste_limit;
    $paginationParameters['sortfield'] = GETPOST('sortfield', 'aZ09comma');
    $paginationParameters['sortorder'] = GETPOST('sortorder', 'aZ09comma');
    $paginationParameters['page']      = GETPOSTISSET('pageplusone') ? (GETPOSTINT('pageplusone') - 1) : GETPOSTINT('page');
    if (empty($paginationParameters['page']) || $paginationParameters['page'] < 0 || GETPOST('button_search', 'alpha') || GETPOST('button_removefilter', 'alpha')) {
        // If $paginationParameters['page'] is not defined, or '' or -1 or if we click on clear filters
        $paginationParameters['page'] = 0;
    }
    $paginationParameters['offset'] = $paginationParameters['limit'] * $paginationParameters['page'];

    return $paginationParameters;
}

/**
 * CSS for field in list
 *
 * @param  array   $val         Array of field
 * @param  string  $key         Key of field
 * @return string  $cssForField CSS for field
 */
function saturne_css_for_field(array $val, string $key): string
{
    $cssForField = '';
    if ($key == 'status') {
        $cssForField = 'center';
    } elseif (isset($val['type']) && in_array($val['type'], ['date', 'datetime', 'timestamp'])) {
        $cssForField = 'center';
    } elseif (isset($val['type']) && in_array($val['type'], ['double(24,8)', 'double(6,3)', 'integer', 'real', 'price']) && !in_array($key, ['id', 'rowid', 'ref', 'status']) && $val['label'] != 'TechnicalID' && empty($val['arrayofkeyval'])) {
        $cssForField = 'right';
    } elseif (isset($val['type']) && $val['type'] == 'timestamp') {
        $cssForField = 'nowraponall';
    } elseif ($key == 'ref') {
        $cssForField = 'nowraponall';
    }
    $cssForField .= (empty($val['csslist']) ? (empty($val['css']) ? '' : ' ' . $val['css']) : ' ' . $val['csslist']);

    return $cssForField;
}

/**
 * Compute aggregate values over a filtered list query.
 *
 * Wraps a SELECT query (typically the $sqlForList snapshot built by the generic list) as a subquery
 * and runs aggregate expressions over it, so totals reflect the whole filtered set, not the current page.
 * Aggregate expressions reference the columns produced by the wrapped query (e.g. 'SUM(opp_amount)').
 *
 * @param  DoliDB        $db         Database handler
 * @param  string        $baseSql    Already filtered SELECT query (trailing ORDER BY / LIMIT are stripped)
 * @param  array<string,string> $aggregates Map of result alias => SQL aggregate expression (e.g. ['nb' => 'COUNT(*)'])
 * @return stdClass|null             Row holding one property per alias, or null on empty input or SQL error
 */
function saturne_get_list_aggregates(DoliDB $db, string $baseSql, array $aggregates): ?stdClass
{
    if (empty($baseSql) || empty($aggregates)) {
        return null;
    }

    // Strip trailing ORDER BY / LIMIT so the snapshot is safe to wrap as a subquery
    $baseSql = preg_replace('/\s+ORDER BY\s+.*$/is', '', $baseSql);
    $baseSql = preg_replace('/\s+LIMIT\s+\d+\s*(OFFSET\s+\d+\s*)?$/is', '', $baseSql);

    $selectParts = [];
    foreach ($aggregates as $alias => $expression) {
        $selectParts[] = $expression . ' AS ' . $alias;
    }

    $sql   = 'SELECT ' . implode(', ', $selectParts) . ' FROM (' . $baseSql . ') AS sub';
    $resql = $db->query($sql);
    if (!$resql) {
        dol_syslog('saturne_get_list_aggregates SQL error: ' . $db->lasterror(), LOG_ERR);
        return null;
    }

    $row = $db->fetch_object($resql);
    $db->free($resql);

    return $row ?: null;
}

/**
 * Render a horizontal bar of KPI cards (summary metrics) to display above a list.
 *
 * The 'value' of each card is printed as-is (caller is responsible for escaping or formatting it,
 * e.g. through price()); 'label' is escaped. 'icon' is a Font Awesome class, 'color' a modifier
 * (blue, green, yellow, grey) mapped to a SCSS class.
 *
 * @param  array<int,array{label:string,value:string,icon?:string,color?:string,id?:string,hidden?:bool}> $cards KPI cards to render (id => data-kpi-id for customization, hidden => add the --hidden class)
 * @return string                                                                        HTML for the cards bar, empty if no card
 */
function saturne_render_kpi_cards(array $cards): string
{
    if (empty($cards)) {
        return '';
    }

    $out = '<div class="saturne-kpi-cards">';
    foreach ($cards as $card) {
        if (!isset($card['label'], $card['value'])) {
            continue;
        }
        $colorClass  = !empty($card['color']) ? ' saturne-kpi-card-' . dol_escape_htmltag($card['color']) : '';
        $hiddenClass = !empty($card['hidden']) ? ' saturne-kpi-card--hidden' : '';
        $idAttr      = !empty($card['id']) ? ' data-kpi-id="' . dol_escape_htmltag($card['id']) . '"' : '';
        $out .= '<div class="saturne-kpi-card' . $colorClass . $hiddenClass . '"' . $idAttr . '>';
        if (!empty($card['icon'])) {
            $out .= '<span class="saturne-kpi-card-icon"><i class="' . dol_escape_htmltag($card['icon']) . '"></i></span>';
        }
        $out .= '<div class="saturne-kpi-card-body">';
        $out .= '<div class="saturne-kpi-card-value">' . $card['value'] . '</div>';
        $out .= '<div class="saturne-kpi-card-label">' . dol_escape_htmltag($card['label']) . '</div>';
        $out .= '</div>';
        $out .= '</div>';
    }
    $out .= '</div>';

    return $out;
}

/**
 * Tell whether a user is allowed to write (edit) a given object/element.
 *
 * Used to guard generic inline-edit endpoints. Tries the common Dolibarr write permission verbs
 * across both core elements (e.g. projet => 'creer') and Saturne modules (=> 'write'), against the
 * object module, the requested element and the table element. Admins always pass.
 *
 * @param  User         $user    Current user
 * @param  CommonObject $object  Loaded object to be edited
 * @param  string       $element Requested element (as sent by the client)
 * @return bool                  True if the user may write the element
 */
function saturne_user_can_write_element(User $user, CommonObject $object, string $element): bool
{
    if (!empty($user->admin)) {
        return true;
    }

    $modules = array_unique(array_filter([
        $object->module ?? null,
        $element,
        $object->table_element ?? null,
    ]));

    foreach ($modules as $module) {
        foreach (['write', 'creer', 'modifier', 'edit', 'create'] as $verb) {
            if ($user->hasRight($module, $verb) || $user->hasRight($module, $element, $verb)) {
                return true;
            }
        }
    }

    return false;
}

/**
 * Render a horizontal bar of preset (saved-view) chips above a list.
 *
 * Each preset is a link applying a predefined filtered view in one click. The caller builds
 * the target URL and the active state; the mechanism is generic and reusable by any module.
 *
 * @param  array<int,array{label:string,url:string,icon?:string,active?:bool}> $presets Preset chips
 * @return string                                                                       HTML for the presets bar, empty if none
 */
function saturne_render_list_presets(array $presets): string
{
    if (empty($presets)) {
        return '';
    }

    $out = '<div class="saturne-list-presets">';
    foreach ($presets as $preset) {
        // Caller-built trusted chip (e.g. an action button)
        if (!empty($preset['raw'])) {
            $out .= $preset['raw'];
            continue;
        }
        if (!isset($preset['label'], $preset['url'])) {
            continue;
        }
        $activeClass = !empty($preset['active']) ? ' saturne-list-preset-active' : '';
        $icon        = !empty($preset['icon']) ? '<i class="' . dol_escape_htmltag($preset['icon']) . '"></i> ' : '';

        // Removable chip: link + a remove control carrying a key for the caller's JS to act on
        if (!empty($preset['removeKey'])) {
            $out .= '<span class="saturne-list-preset saturne-list-preset-removable' . $activeClass . '">';
            $out .= '<a href="' . dol_escape_htmltag($preset['url']) . '" class="saturne-list-preset-link">' . $icon . dol_escape_htmltag($preset['label']) . '</a>';
            $out .= '<span class="saturne-list-preset-remove" data-remove-key="' . dol_escape_htmltag($preset['removeKey']) . '" title="' . dol_escape_htmltag($preset['removeTitle'] ?? '') . '">&times;</span>';
            $out .= '</span>';
            continue;
        }

        $out .= '<a href="' . dol_escape_htmltag($preset['url']) . '" class="saturne-list-preset' . $activeClass . '">' . $icon . dol_escape_htmltag($preset['label']) . '</a>';
    }
    $out .= '</div>';

    return $out;
}

/**
 * Build the user_param key holding a list's per-user column layout.
 *
 * @param  string $listId List identifier (e.g. the object element)
 * @return string         Sanitized user_param key
 */
function saturne_list_layout_param(string $listId): string
{
    return 'SATURNE_LIST_LAYOUT_' . strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $listId));
}

/**
 * Read the per-user column layout (order + widths) saved for a list.
 *
 * @param  string $listId List identifier (e.g. the object element)
 * @return array{order:string[],widths:array<string,int>} Saved layout (empty arrays when none)
 */
function saturne_get_list_layout(string $listId): array
{
    global $user;

    $empty = ['order' => [], 'widths' => []];
    if (empty($listId)) {
        return $empty;
    }

    $param = saturne_list_layout_param($listId);
    $raw   = isset($user->conf->$param) ? $user->conf->$param : '';
    if (empty($raw)) {
        return $empty;
    }

    $decoded = json_decode($raw, true);
    if (!is_array($decoded)) {
        return $empty;
    }

    $order  = (!empty($decoded['order']) && is_array($decoded['order'])) ? array_values($decoded['order']) : [];
    $widths = [];
    if (!empty($decoded['widths']) && is_array($decoded['widths'])) {
        foreach ($decoded['widths'] as $colKey => $width) {
            $colKey = preg_replace('/[^A-Za-z0-9_]/', '', (string) $colKey);
            $width  = (int) $width;
            if ($colKey !== '' && $width > 0) {
                $widths[$colKey] = $width;
            }
        }
    }

    return ['order' => $order, 'widths' => $widths];
}

/**
 * Apply the per-user column layout (saved order) to a list's fields and return its saved widths.
 *
 * Rewrites the 'position' of each field in $object->fields and $arrayfields to match the saved
 * order, then re-sorts both arrays. Columns absent from the saved order are kept after the ordered
 * ones. Called by every list using the shared list TPLs (saturne_list.php and the per-module list
 * controllers reusing core/tpl/list/*) so the saved layout is effective everywhere, not only in
 * saturne_list.php.
 *
 * @param  CommonObject $object      List object (its ->fields are reordered in place)
 * @param  array        $arrayfields Column definitions keyed by 't.<field>' (reordered in place)
 * @param  string       $listLayoutId List identifier (e.g. the object element)
 * @return array<string,int>          Saved column widths (colkey => px), empty when none
 */
function saturne_apply_list_layout(CommonObject $object, array &$arrayfields, string $listLayoutId): array
{
    $listLayout = saturne_get_list_layout($listLayoutId);

    if (!empty($listLayout['order'])) {
        $listColumnPos = 0;
        foreach ($listLayout['order'] as $colKey) {
            if (isset($object->fields[$colKey])) {
                $object->fields[$colKey]['position'] = $listColumnPos;
            }
            if (isset($arrayfields['t.' . $colKey])) {
                $arrayfields['t.' . $colKey]['position'] = $listColumnPos;
            }
            $listColumnPos += 10;
        }
        // Keep columns not present in the saved order after the ordered ones
        foreach ($object->fields as $colKey => $fieldVal) {
            if (!in_array($colKey, $listLayout['order'], true)) {
                $object->fields[$colKey]['position'] = $listColumnPos;
                if (isset($arrayfields['t.' . $colKey])) {
                    $arrayfields['t.' . $colKey]['position'] = $listColumnPos;
                }
                $listColumnPos += 10;
            }
        }
        $object->fields = dol_sort_array($object->fields, 'position');
        $arrayfields    = dol_sort_array($arrayfields, 'position');
    }

    return $listLayout['widths'];
}

/**
 * Build the user_param key holding a list's per-user filter display mode.
 *
 * @param  string $listId List identifier (e.g. the object element)
 * @return string         Sanitized user_param key
 */
function saturne_list_filter_mode_param(string $listId): string
{
    return 'SATURNE_LIST_FILTER_MODE_' . strtoupper(preg_replace('/[^A-Za-z0-9_]/', '', $listId));
}

/**
 * Read the per-user filter display mode saved for a list.
 *
 * @param  string $listId List identifier (e.g. the object element)
 * @return string         'panel' when the user opted into the side panel, 'classic' otherwise (default)
 */
function saturne_get_list_filter_mode(string $listId): string
{
    global $user;

    if (empty($listId)) {
        return 'classic';
    }

    $param = saturne_list_filter_mode_param($listId);
    $raw   = isset($user->conf->$param) ? $user->conf->$param : '';

    return ($raw === 'panel') ? 'panel' : 'classic';
}

/**
 * Determine the inline-edit editor type for a list field.
 *
 * @param  array  $val Field definition (type, arrayofkeyval, noedit, ...)
 * @param  string $key Field key
 * @return string      '' (not inline-editable) | 'text' | 'number' | 'datepicker' | 'select'
 */
function saturne_get_inline_edit_type(array $val, string $key): string
{
    // Special / identity columns handled elsewhere or not editable
    if (in_array($key, ['rowid', 'ref', 'status', 'fk_statut'], true)) {
        return '';
    }
    if (!empty($val['noedit']) || !empty($val['disableedit'])) {
        return '';
    }

    // Enumerations -> inline select
    if (!empty($val['arrayofkeyval']) && is_array($val['arrayofkeyval'])) {
        return 'select';
    }

    $type = (string) ($val['type'] ?? '');
    if (in_array($type, ['date', 'datetime', 'timestamp'], true)) {
        return 'datepicker';
    }
    if ($type === 'integer' || $type === 'real' || $type === 'price' || strpos($type, 'double') === 0) {
        return 'number';
    }
    if ($type === 'string' || strpos($type, 'varchar') === 0) {
        return 'text';
    }

    // Foreign keys (integer:/sellist:), rich text/html, links, etc. are not inline-editable here
    return '';
}

/**
 * Get the GETPOST() check of a text edited in place.
 *
 * Only a rich text goes through restricthtml: it returns HTML, and would record the "&" of a plain text as "&amp;".
 * A plain text goes through nohtml rather than alphanohtml, which would drop its double quotes without a word.
 *
 * @param  string $fieldType Type of the field or of the extrafield ('varchar(255)', 'text', 'html', ...)
 * @return string            'restricthtml' | 'nohtml'
 */
function saturne_get_inline_text_check(string $fieldType): string
{
    return preg_match('/^(text|html)/', $fieldType) ? 'restricthtml' : 'nohtml';
}

/**
 * Get the options of the inline <select> of a list field holding predefined values.
 *
 * A value that is empty, or out of the choices, selects an empty entry: without it the browser shows the first choice,
 * as if it were recorded. An optional field always offers that entry, a mandatory one shows it without letting it be chosen.
 *
 * @param  array $val   Field definition (arrayofkeyval, notnull, ...)
 * @param  mixed $value Recorded value of the field
 * @return array        Options, in display order: [['value' => string, 'label' => string, 'selected' => bool, 'disabled' => bool], ...]
 */
function saturne_get_inline_select_options(array $val, $value): array
{
    $choices     = $val['arrayofkeyval'];
    $isMandatory = ($val['notnull'] ?? 0) == 1;

    // Compared as strings: 0 is a choice, neither an empty value nor equal to ''
    $keys     = array_map('strval', array_keys($choices));
    $selected = in_array((string) $value, $keys, true) ? (string) $value : '';

    $options = [];
    if (!in_array('', $keys, true) && (!$isMandatory || $selected === '')) {
        $options[] = ['value' => '', 'label' => '', 'selected' => $selected === '', 'disabled' => $isMandatory];
    }
    foreach ($choices as $key => $label) {
        $options[] = ['value' => (string) $key, 'label' => (string) $label, 'selected' => (string) $key === $selected, 'disabled' => false];
    }

    return $options;
}

/**
 * Render a user selection <select> re-using a per-request cached user list.
 *
 * Form::select_dolusers() runs its "list of users" query on every call. Pages that print
 * many user dropdowns (e.g. one executive picker per task modal) therefore run the same
 * query dozens of times. This helper fetches the user list once per request (via
 * select_dolusers() in output-array mode) and renders each dropdown from that cache with
 * selectarray(), keeping the same name and CSS class so existing JS selectors still match.
 *
 * Only the first dropdown of the request lists the users: printing them again in every
 * dropdown costs 110 Ko of <option> for 63 users on a risk list, ten times that for a large
 * organisation. The others keep their preselected entry, so reading their value stays right,
 * and saturne.lazyUserSelect completes them from the first one when they are opened.
 *
 * @param  string     $htmlName  Name attribute of the select field
 * @param  int|string $selected  Preselected user id (0 for none)
 * @param  int|string $showEmpty 1 (or a label) to prepend an empty entry
 * @param  string     $morecss   Extra CSS classes added on the select
 * @return string                HTML <select> element
 */
function saturne_select_users(string $htmlName, $selected = 0, $showEmpty = 1, string $morecss = ''): string
{
    global $db, $form;

    if (!is_object($form)) {
        require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';
        $form = new Form($db);
    }

    // outputmode = 1 returns an array [userId => label]; run the query only once per request.
    static $userOptions = null;
    if ($userOptions === null) {
        $userOptions = $form->select_dolusers('', '', 0, null, 0, '', '', '', 0, 0, '', 0, '', '', 0, 1);
        if (!is_array($userOptions)) {
            $userOptions = [];
        }
    }

    static $userListPrinted = false;
    if (!$userListPrinted) {
        $userListPrinted = true;

        return $form->selectarray($htmlName, $userOptions, $selected, $showEmpty, 0, 0, '', 0, 0, 0, '', $morecss . ' saturne-user-select-source');
    }

    $options = (!empty($selected) && isset($userOptions[$selected])) ? [$selected => $userOptions[$selected]] : [];

    return $form->selectarray($htmlName, $options, $selected, $showEmpty, 0, 0, '', 0, 0, 0, '', $morecss . ' saturne-user-select-lazy');
}

/**
 * Return the inline "no photo" SVG placeholder (rounded grey box with a camera glyph),
 * so banners, element trees and menus share the same look when an object has no photo.
 *
 * @param  int    $size Rendered width/height in pixels (the drawing scales via the viewBox)
 * @return string       Inline SVG markup
 */
function saturne_get_nophoto_placeholder(int $size = 40): string
{
    return '<svg class="nophoto-placeholder" width="' . $size . '" height="' . $size . '" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg"><rect width="40" height="40" rx="6" fill="#f0f0f0"/><path d="M20 16a3 3 0 100 6 3 3 0 000-6z" fill="#bbb"/><path d="M14 13h3l1.5-2h3l1.5 2h3a2 2 0 012 2v10a2 2 0 01-2 2H14a2 2 0 01-2-2V15a2 2 0 012-2z" stroke="#bbb" stroke-width="1.5" fill="none"/></svg>';
}

/**
 * Return whether the current user may change a module setting.
 *
 * An administrator always may. Another user needs the adminpage->write permission of the
 * module: a module that does not declare it keeps its settings to the administrators, while
 * the adminpage->read permission only opens the pages.
 *
 * @param  string $moduleNameLowerCase Module whose settings are written, the module of the current page by default
 * @return int                         1 if the user may write the module settings, 0 otherwise
 */
function saturne_check_admin_write_access(string $moduleNameLowerCase = ''): int
{
    global $user;

    if (!empty($user->admin)) {
        return 1;
    }

    if (empty($moduleNameLowerCase)) {
        $moduleNameLowerCase = (string) ($GLOBALS['moduleNameLowerCase'] ?? '');
    }

    return (int) (!empty($moduleNameLowerCase) && $user->hasRight($moduleNameLowerCase, 'adminpage', 'write'));
}

/**
 * Show the on/off switch of a module constant, writing a zero instead of deleting the constant.
 *
 * ajax_constantonoff() deletes the constant when the switch goes off, and
 * DolibarrModules::insert_const() only recreates a line that is absent: a setting turned
 * off comes back to its default value at the next activation or upgrade of the module.
 * Writing a zero keeps the choice, and tells "never configured" from "deliberately disabled".
 *
 * Without the write permission the switch is rendered disabled: the user reads the state
 * of the setting but cannot act on it.
 *
 * The core ajax component (core/ajax/constantonoff.php) only answers to administrators: a user
 * holding the adminpage->write permission of the module gets a link to the page instead,
 * handled by core/tpl/actions/admin_conf_actions.tpl.php that the page must include.
 *
 * @param  string   $constName         Name of the constant to switch
 * @param  int      $permissionToWrite 1 to render an active switch, 0 for a read-only one
 * @param  int|null $entity            Entity to write the constant for, current entity by default
 * @return string                      HTML of the switch
 */
function saturne_constant_onoff(string $constName, int $permissionToWrite = 1, ?int $entity = null): string
{
    global $conf, $langs, $user;

    require_once DOL_DOCUMENT_ROOT . '/core/lib/ajax.lib.php';

    if (empty($user->admin) && !empty($permissionToWrite)) {
        // Generic setting pages of Saturne serve every module, the link keeps the module and the object it shows
        $urlParameters = [
            'action' => (getDolGlobalString($constName) ? 'del_' : 'set_') . $constName,
            'token'  => newToken(),
            'entity' => $entity ?? $conf->entity
        ];
        foreach (['module_name', 'object_type'] as $contextParameter) {
            if (GETPOST($contextParameter, 'alpha') !== '') {
                $urlParameters[$contextParameter] = GETPOST($contextParameter, 'alpha');
            }
        }

        $statusPicto = getDolGlobalString($constName) ? img_picto($langs->trans('Enabled'), 'switch_on') : img_picto($langs->trans('Disabled'), 'switch_off');

        return '<a class="reposition inline-block" href="' . $_SERVER['PHP_SELF'] . '?' . http_build_query($urlParameters) . '">' . $statusPicto . '</a>';
    }

    return ajax_constantonoff($constName, [], $entity, 0, 0, 0, 2, 0, 1, '', '', 'inline-block', 0, '', empty($permissionToWrite) ? 1 : 0);
}

/**
 * Return the web paths of a tutorial picture and of its animation, shipped by a module.
 *
 * Both live in the module under img/config_tuto/<page>/: <slug>.png is the picture (the first frame
 * of the animation when there is one), <slug>.mp4 a short muted animation played in a loop.
 * Either file may be missing.
 *
 * @param  string $moduleName Module directory name, as under htdocs/custom (e.g. digiriskdolibarr)
 * @param  string $page       Sub directory of img/config_tuto, usually the page showing the tutorial
 * @param  string $slug       File name, without its extension
 * @return array{image: string, video: string} Web paths, empty string for a missing file
 */
function saturne_tuto_files(string $moduleName, string $page, string $slug): array
{
    $base  = '/' . $moduleName . '/img/config_tuto/' . $page . '/' . $slug;
    $files = [];
    foreach (['image' => '.png', 'video' => '.mp4'] as $kind => $extension) {
        $files[$kind] = dol_is_file(dol_buildpath($base . $extension, 0)) ? dol_buildpath($base . $extension, 1) : '';
    }

    return $files;
}

/**
 * Return the tutorial thumbnail of a setting, playing its animation when the module ships one.
 *
 * Meant for the 'tutoImage' key of the settings shown by core/tpl/admin/object/object_const_view.tpl.php.
 * A click opens the animation in a viewer (js/modules/tuto.js), or the picture full size when there is no
 * animation. Without the picture the result is empty, so that the cell stays empty instead of broken.
 *
 * @param  string $moduleName Module directory name, as under htdocs/custom (e.g. digiriskdolibarr)
 * @param  string $page       Sub directory of img/config_tuto, usually the page showing the tutorial
 * @param  string $slug       File name, without its extension
 * @param  string $alt        Alternative text, usually the label of the setting
 * @return string             HTML of the thumbnail, empty string without picture
 */
function saturne_tuto_media(string $moduleName, string $page, string $slug, string $alt = ''): string
{
    global $langs;

    $files = saturne_tuto_files($moduleName, $page, $slug);
    if (empty($files['image'])) {
        return '';
    }

    $langs->load('saturne@saturne');
    $title = !empty($files['video']) ? $langs->transnoentities('TutoWatchAnimation') : $langs->transnoentities('TutoEnlargeImage');

    $out  = '<span class="saturne-tuto' . (!empty($files['video']) ? ' saturne-tuto--animated' : '') . '" role="button" tabindex="0"';
    $out .= ' data-image="' . dol_escape_htmltag($files['image']) . '" data-video="' . dol_escape_htmltag($files['video']) . '"';
    $out .= ' title="' . dol_escape_htmltag($title) . '">';
    $out .= '<img loading="lazy" src="' . dol_escape_htmltag($files['image']) . '" alt="' . dol_escape_htmltag($alt) . '">';
    if (!empty($files['video'])) {
        $out .= '<span class="saturne-tuto__play"><i class="fas fa-play"></i></span>';
    }
    $out .= '</span>';

    return $out;
}

/**
 * Return a help button playing a tutorial animation, for a page that is not a table of settings.
 *
 * Placed next to a title or an action, it opens the same viewer as saturne_tuto_media(). Without the
 * animation the result is empty: the button only shows once the module ships the file.
 *
 * @param  string $moduleName Module directory name, as under htdocs/custom (e.g. digiriskdolibarr)
 * @param  string $page       Sub directory of img/config_tuto, usually the page showing the tutorial
 * @param  string $slug       File name, without its extension
 * @param  string $label      Text of the button, "Watch the animation" when empty
 * @return string             HTML of the button, empty string without animation
 */
function saturne_tuto_button(string $moduleName, string $page, string $slug, string $label = ''): string
{
    global $langs;

    $files = saturne_tuto_files($moduleName, $page, $slug);
    if (empty($files['video'])) {
        return '';
    }

    $langs->load('saturne@saturne');
    $label = $label !== '' ? $label : $langs->transnoentities('TutoWatchAnimation');

    $out  = '<span class="saturne-tuto-button" role="button" tabindex="0"';
    $out .= ' data-image="' . dol_escape_htmltag($files['image']) . '" data-video="' . dol_escape_htmltag($files['video']) . '">';
    $out .= '<i class="fas fa-play-circle"></i><span class="saturne-tuto-button__label">' . dol_escape_htmltag($label) . '</span>';
    $out .= '</span>';

    return $out;
}

/**
 * Explain in plain words why an email could not be sent, for the person who asked to send it.
 *
 * CMailFile leaves a technical error, in English, followed for the PHP mail() method by a generic
 * advice about spam and firewalls that misleads more than it helps; with SMTP the reason is only in
 * its errors list. The cause comes first, in the words of the user, with what to do next; the raw
 * error is kept apart as a technical detail, stripped of that advice and of its HTML, and always
 * written to the log: the caller decides who may read it on screen.
 *
 * @param  CMailFile $mailfile  Email that sendfile() failed to send
 * @param  string    $recipient Address the email was meant for
 * @return array{cause: string, reason: string, detail: string} Cause: recipient, login or server.
 *                                                                Plain text, nothing escaped
 */
function saturne_get_mail_failure(CMailFile $mailfile, string $recipient): array
{
    global $langs;

    $phpMailAdvice = $langs->transnoentitiesnoconv('ErrorPhpMailDelivery');

    $details = [];
    foreach (array_merge([(string) $mailfile->error], (array) $mailfile->errors) as $error) {
        // Only the HTML markup goes: an address between angle brackets stays, it tells which one was refused
        $error = preg_replace('/<\/?(?:a|b|br|div|i|p|span|strong|u)\b[^>]*>/i', ' ', (string) $error);
        $error = html_entity_decode($error, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $error = trim(preg_replace('/\s+/u', ' ', str_replace($phpMailAdvice, '', $error)));
        if ($error !== '' && !in_array($error, $details)) {
            $details[] = $error;
        }
    }
    $detail = implode(' ', $details);
    dol_syslog(__FUNCTION__ . ' email to ' . $recipient . ' not sent: ' . $detail, LOG_ERR);

    // Only the address can be fixed by the person sending. A refused login is a matter of mail setup like
    // any other failure, but naming it spares the administrator the search
    if (preg_match('/recipient|failed for the following addresses|does not comply with RFC/i', $detail)) {
        $cause  = 'recipient';
        $reason = $langs->transnoentities('MailFailureRecipientRefused', $recipient);
    } elseif (preg_match('/authenticat|username and password|password not accepted|\b535\b/i', $detail)) {
        $cause  = 'login';
        $reason = $langs->transnoentities('MailFailureLogin');
    } else {
        $cause  = 'server';
        $reason = $langs->transnoentities('MailFailureServer');
    }

    return [
        'cause'  => $cause,
        'reason' => $reason,
        'detail' => $detail
    ];
}

/**
 * Send its signature email to one attendant: the link to its own signature page, from the signature email template.
 *
 * The attendants page sends it to one attendant, a module may send it to many (DoliMeet, mass action of the session
 * list). An attendant without an email takes the one of its user or contact, saved on it. Once sent, the attendant
 * keeps the date and the content of the email, and is set back to pending.
 *
 * @param  SaturneSignature $signatory    Attendant
 * @param  CommonObject     $object       Object the attendant signs
 * @param  string           $moduleName   Name of the module of the object (DoliMeet...)
 * @param  string           $documentType Type of the document signed, carried by the link
 * @return array{status: string, email: string, message: string} Status: sent, noemail (no address), nosetup (email
 *                                                                setup missing) or error. Message: HTML, escaped
 * @throws Exception
 */
function saturne_send_signature_email(SaturneSignature $signatory, CommonObject $object, string $moduleName, string $documentType = ''): array
{
    global $conf, $db, $langs, $user;

    require_once DOL_DOCUMENT_ROOT . '/core/class/CMailFile.class.php';
    require_once __DIR__ . '/../class/saturnemail.class.php';

    $langs->load('mails');

    $attendantName = $langs->transnoentities($signatory->role) . ' ' . strtoupper($signatory->lastname) . ' ' . $signatory->firstname;

    // No address on the attendant: the one of its user or contact, kept on the attendant for the next times
    if (!dol_strlen($signatory->email)) {
        $linkedEmail = '';
        if ($signatory->element_type == 'user') {
            // In its own object: $user is the logged-in user and must not be overwritten
            $attendantUser = new User($db);
            if ($attendantUser->fetch((int) $signatory->element_id) > 0) {
                $linkedEmail = (string) $attendantUser->email;
            }
        } elseif ($signatory->element_type == 'socpeople') {
            require_once DOL_DOCUMENT_ROOT . '/contact/class/contact.class.php';
            $attendantContact = new Contact($db);
            if ($attendantContact->fetch((int) $signatory->element_id) > 0) {
                $linkedEmail = (string) $attendantContact->email;
            }
        }
        if (dol_strlen($linkedEmail)) {
            $signatory->email = $linkedEmail;
            $signatory->update($user, 1);
        }
    }

    $sendto = (string) $signatory->email;
    if (!dol_strlen($sendto)) {
        dol_syslog(__FUNCTION__ . ' no email for attendant ' . $signatory->id, LOG_WARNING);
        return ['status' => 'noemail', 'email' => '', 'message' => dol_escape_htmltag($langs->transnoentities('NoEmailSet', $attendantName))];
    }

    $from = getDolGlobalString('MAIN_MAIL_EMAIL_FROM');
    if (!dol_strlen($from) || (!getDolGlobalString('MAIN_MAIL_SMTPS_ID') && getDolGlobalInt('SATURNE_USE_ALL_EMAIL_MODE') <= 0)) {
        $setupLink = '<a href="' . dol_buildpath('/admin/mails.php', 1) . '" target="_blank">' . $langs->trans('ConfigEmail') . '</a>';
        return ['status' => 'nosetup', 'email' => $sendto, 'message' => $langs->trans('ErrorSetupEmail') . '<br>' . $setupLink];
    }

    // Substitutions of the template, then the link to the signature page of this attendant: the substitution function of
    // Saturne only knows the attendant of the URL (signatoryID), absent when several attendants are emailed in a row
    $substitutionarray                       = getCommonSubstitutionArray($langs, 0, null, $object);
    $substitutionarray['__OBJECT_ELEMENT__'] = dol_strtolower($langs->transnoentities(ucfirst($object->element)));
    complete_substitutions_array($substitutionarray, $langs, $object);
    $signatureUrl = dol_buildpath('/saturne/public/signature/add_signature.php?track_id=' . $signatory->signature_url . '&entity=' . $conf->entity . '&module_name=' . strtolower($moduleName) . '&object_type=' . $object->element . '&document_type=' . $documentType, 3);
    $substitutionarray['__SATURNE_SIGNATORY_URL__'] = '<a href=' . $signatureUrl . ' target="_blank">' . $langs->transnoentities('SignatureEmailURL') . '</a>';

    $saturneMail = new SaturneMail($db, strtolower($moduleName), $object->element);
    $result      = $saturneMail->fetch(getDolGlobalInt('SATURNE_EMAIL_TEMPLATE_SIGNATURE'));
    $subject     = make_substitutions($result > 0 ? $saturneMail->topic : $langs->transnoentities('EmailSignatureTopic'), $substitutionarray);
    $message     = make_substitutions($result > 0 ? $saturneMail->content : $langs->transnoentities('EmailSignatureContent'), $substitutionarray);

    $mailfile = new CMailFile($subject, $sendto, $from, $message, [], [], [], '', '', 0, -1, '', '', '', '', 'mail');
    if ($mailfile->error) {
        return ['status' => 'error', 'email' => $sendto, 'message' => dol_escape_htmltag(implode(' ', array_filter(array_merge([$mailfile->error], (array) $mailfile->errors))))];
    }

    if (!$mailfile->sendfile()) {
        // What happened and what to do first, the raw error of the mail server last
        $failure      = saturne_get_mail_failure($mailfile, $sendto);
        $errorMessage = dol_escape_htmltag($langs->transnoentities('SignatureEmailNotSentTo', $sendto)) . '<br>' . dol_escape_htmltag($failure['reason']);
        // The setup and the raw error of the server are for the administrator, who can act on them
        if ($failure['cause'] != 'recipient' && !empty($user->admin)) {
            $errorMessage .= '<br><a href="' . DOL_URL_ROOT . '/admin/mails.php" target="_blank">' . $langs->trans('ConfigEmail') . '</a>';
        }
        if (dol_strlen($failure['detail']) && !empty($user->admin)) {
            $errorMessage .= '<br><span class="opacitymedium">' . dol_escape_htmltag($langs->transnoentities('MailFailureTechnicalDetail', $failure['detail'])) . '</span>';
        }
        return ['status' => 'error', 'email' => $sendto, 'message' => $errorMessage];
    }

    $signatory->last_email_sent_date     = dol_now();
    $signatory->context['email_msgid']   = $mailfile->msgid;
    $signatory->context['email_from']    = $from;
    $signatory->context['email_to']      = $sendto;
    $signatory->context['email_subject'] = $subject;
    $signatory->context['email_body']    = $message;
    $signatory->update($user, 1);
    $signatory->setPending($user, false);

    return ['status' => 'sent', 'email' => $sendto, 'message' => dol_escape_htmltag($langs->transnoentities('SendEmailAt', $sendto))];
}

/**
 * Return the id of the attendants table of a role on the attendants page (view/saturne_attendants.php).
 *
 * The page comes back to that table after adding, deleting or emailing an attendant, instead of its top where the
 * change is out of sight (Saturne#991).
 *
 * @param  string $role      Role of the attendant
 * @param  string $tableMode Mode of the page: one table per role when 'advanced', a single one otherwise
 * @return string            Id of the title of the table, without the leading #
 */
function saturne_get_attendants_table_anchor(string $role, string $tableMode): string
{
    return 'attendants-' . preg_replace('/[^A-Za-z0-9_-]/', '', $tableMode == 'advanced' ? $role : 'Attendant');
}

/**
 * Check the module_name and object_type parameters of a page shared by the modules (agenda, documents, notes,
 * attendants, mass signature) before the page loads the class and the library of the object.
 *
 * A missing or unknown value stops the page on an access denied message instead of a fatal require of
 * '/class/.class.php' (Saturne#2045). Read both parameters with the aZ09 filter: they build a file path.
 *
 * @param  string $moduleName Module name of the page (module_name)
 * @param  string $objectType Object type of the page (object_type)
 * @param  bool   $needLib    True when the page also loads the library <module>_<object>.lib.php of the object
 * @return void
 */
function saturne_check_shared_page_parameters(string $moduleName, string $objectType, bool $needLib = true): void
{
    $moduleNameLowerCase = dol_strtolower($moduleName);
    if (empty($moduleNameLowerCase) || empty($objectType)) {
        accessforbidden('ErrorBadParameters');
    }

    $files = [dol_buildpath('/' . $moduleNameLowerCase . '/class/' . $objectType . '.class.php')];
    if ($needLib) {
        $files[] = dol_buildpath('/' . $moduleNameLowerCase . '/lib/' . $moduleNameLowerCase . '_' . $objectType . '.lib.php');
    }
    foreach ($files as $file) {
        if (!is_readable($file)) {
            accessforbidden('ErrorBadParameters');
        }
    }
}

/**
 * Return an action button of a card whose click opens a confirm box (validate, reopen, lock, clone...)
 *
 * The confirm box printed by Form::formconfirm() is a JS dialog bound to the id of the button. DoliDroid
 * (dol_use_jmobile) and browsers without JS get no dialog: Dolibarr expects the button to be a link to the card
 * with the action, the card then printing the confirm form in HTML (see product/card.php). A span left without
 * link there does nothing on click (Saturne#2116).
 *
 * @param  string $id      Id of the button, the one given to Form::formconfirm() as $useajax
 * @param  string $content HTML content of the button (picto, label)
 * @param  string $action  Action the card answers with its confirm form when the dialog is not available
 * @param  string $url     URL of the card, with the id of the object (e.g. $_SERVER['PHP_SELF'] . '?id=' . $object->id)
 * @param  string $class   CSS class of the button
 * @return string          HTML of the button
 */
function saturne_get_action_button(string $id, string $content, string $action, string $url, string $class = 'butAction'): string
{
    global $conf;

    if (!empty($conf->use_javascript_ajax) && empty($conf->dol_use_jmobile)) {
        return '<span class="' . dol_escape_htmltag($class) . '" id="' . dol_escape_htmltag($id) . '">' . $content . '</span>';
    }

    $href = $url . (strpos($url, '?') === false ? '?' : '&') . 'action=' . urlencode($action) . '&token=' . newToken();

    return '<a class="' . dol_escape_htmltag($class) . '" id="' . dol_escape_htmltag($id) . '" href="' . dol_escape_htmltag($href) . '">' . $content . '</a>';
}
