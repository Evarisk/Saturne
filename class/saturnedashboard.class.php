<?php

/* Copyright (C) 2021-2026 EVARISK <technique@evarisk.com>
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
 * \file    class/saturnedashboard.class.php
 * \ingroup saturne
 * \brief   Class file for manage SaturneDashboard
 */

// Load Dolibarr libraries
require_once DOL_DOCUMENT_ROOT . '/core/class/dolgraph.class.php';
require_once DOL_DOCUMENT_ROOT . '/core/class/html.form.class.php';

/**
 * Class for SaturneDashboard
 */
class SaturneDashboard
{
    /**
     * @var DoliDB Database handler
     */
    public DoliDB $db;

    /**
     * @var string Module name
     */
    public string $module = 'saturne';

    /**
     * Constructor
     *
     * @param DoliDB $db                  Database handler
     * @param string $moduleNameLowerCase Module name
     */
    public function __construct(DoliDB $db, string $moduleNameLowerCase = 'saturne')
    {
        $this->db     = $db;
        $this->module = $moduleNameLowerCase;
    }

    /**
     * Load dashboard info
     *
     * @param array|null  $moreParams Parameters for load dashboard info
     *
     * @return array
     */
    public function load_dashboard(?array $moreParams = []): array
    {
        // Saturne has no dashboard of its own: its module class would be this one, called again without end (memory fatal)
        if ($this->module === 'saturne') {
            return [];
        }

        require_once dol_buildpath('/' . $this->module . '/class/' . $this->module . 'dashboard.class.php');

        $className      = ucfirst($this->module) . 'Dashboard';
        $dashboard      = new $className($this->db);
        $dashboardDatas = $dashboard->load_dashboard($moreParams);

        $dashboardInfos = [];
        if (is_array($dashboardDatas) && !empty($dashboardDatas)) {
            foreach ($dashboardDatas as $key => $dashboardData) {
                if (key_exists('widgets', $dashboardData)) {
                    $dashboardInfos['widgets'][$key] = $dashboardData['widgets'];
                }
                if (key_exists('lists', $dashboardData)) {
                    $dashboardInfos['lists'][$key] = $dashboardData['lists'];
                }
                if (key_exists('graphs', $dashboardData)) {
                    $dashboardInfos['graphs'][$key] = $dashboardData['graphs'];
                }
                if (key_exists('disabledGraphs', $dashboardData)) {
                    $dashboardInfos['disabledGraphs'] = array_merge($dashboardInfos['disabledGraphs'] ?? [], $dashboardData['disabledGraphs']);
                }
                if (key_exists('graphsFilters', $dashboardData)) {
                    $dashboardInfos['graphsFilters'] = array_merge($dashboardInfos['graphsFilters'] ?? [], $dashboardData['graphsFilters']);
                }
            }
        }

        return $dashboardInfos;
    }

    /**
     * Show dashboard
     *
     * @param array|null  $moreParams    Parameters for load dashboard info
     *
     * @return void
     */
    public function show_dashboard(?array $moreParams = []): void
    {
        global $conf, $dashboardXlsxExportAvailable, $dashboardXlsxExportBufferLevel, $form, $langs, $moduleNameLowerCase, $user;

        $width  = DolGraph::getDefaultGraphSizeForStats('width');
        $height = DolGraph::getDefaultGraphSizeForStats('height');
        $conf->global->MAIN_DISABLE_TRUNC = 1;

        $dashboards = $this->load_dashboard($moreParams);

        $confName          = dol_strtoupper($moduleNameLowerCase) . '_DASHBOARD_CONFIG';
        $disableWidgetList = property_exists($user->conf, $confName) ? json_decode($user->conf->$confName) : null;
        $disableWidgetList = $disableWidgetList->widgets ?? new stdClass();

        // Excel export of the whole dashboard, asked through dashboard_actions.tpl.php: the page drawn so far into
        // its buffer gives way to the workbook
        if (GETPOST('action', 'aZ09') == 'export_xlsx' && !empty($dashboardXlsxExportBufferLevel)) {
            $this->exportXlsx($dashboards, $disableWidgetList, $dashboardXlsxExportBufferLevel);
        }

        print '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '" class="dashboard" id="dashBoardForm">';
        print '<input type="hidden" name="token" value="' . newToken() . '">';
        print '<input type="hidden" name="action" value="view">';

        // An empty dashboard, such as the one of a module whose features are all turned off, has nothing to export
        $hasContent = false;
        foreach (['widgets', 'graphs', 'lists'] as $contentType) {
            $hasContent = $hasContent || !empty(array_filter($dashboards[$contentType] ?? []));
        }

        if ($hasContent && !empty($dashboardXlsxExportAvailable)) {
            // The export link keeps the parameters of the page, such as the object the dashboard is about
            $exportParams = array_merge(array_diff_key($_GET, ['action' => 1, 'token' => 1]), ['action' => 'export_xlsx', 'token' => newToken()]);
            print '<div class="flex flex-row justify-end dashboard-xlsx-export">';
            print '<a class="wpeo-button no-load button-grey" href="' . dol_escape_htmltag($_SERVER['PHP_SELF'] . '?' . http_build_query($exportParams)) . '" title="' . dol_escape_htmltag($langs->trans('XlsxDashboardExportHelp')) . '">';
            print img_picto('', 'fontawesome_file-excel_fas_#1D6F42_1em', 'class="paddingrightonly"') . $langs->trans('XlsxExport');
            print '</a>';
            print '</div>';
        }

        $dashboardWidgetsArray = [];
        if (!empty($dashboards['widgets']) && is_array($dashboards['widgets'])) {
            foreach ($dashboards['widgets'] as $dashboardWidgets) {
                foreach ($dashboardWidgets as $key => $dashboardWidget) {
                    if (isset($disableWidgetList->$key) && $disableWidgetList->$key == 0) {
                        $dashboardWidgetsArray[$key] = $dashboardWidget['widgetName'];
                    }
                }
            }
        }

        print '<div class="add-widget-box" id="add-widget-box" style="' . (!empty((array)$disableWidgetList) ? '' : 'display:none') . '">';
        print Form::selectarray('disabledWidget', $dashboardWidgetsArray, -1, $langs->trans('ChooseBoxToAddWidget'), 0, 0, 'data-item-type="widget" data-id-refresh="widget-dashboard" data-id-load="add-widget-box"', 1, 0, 0, 'DESC', 'maxwidth300 widthcentpercentminusx hideonprint add-dashboard-widget', 0, 'hidden selected');
        if (!empty($conf->use_javascript_ajax)) {
            include_once DOL_DOCUMENT_ROOT . '/core/lib/ajax.lib.php';
            print ajax_combobox('disabledWidget');
        }
        print '</div>';

        if (!empty($dashboards['widgets']) && is_array($dashboards['widgets'])) {
            $widget = '';
            foreach ($dashboards['widgets'] as $dashboardWidgets) {
                foreach ($dashboardWidgets as $key => $dashboardWidget) {
                    if (!isset($disableWidgetList->$key) && is_array($dashboardWidget) && !empty($dashboardWidget)) {
                        $widget .= '<div class="wpeo-infobox" id="widget-' . $key . '">';
                        $widget .= '<div class="wpeo-infobox__header">';
                        $widget .= '<div class="header__icon-container">';
                        $widget .= '<span class="header__icon-background" style="background: ' . ($dashboardWidget['pictoColor'] ?? '#0D8AFF') . ';"></span>';
                        $widget .= '<i class="header__icon ' . $dashboardWidget['picto'] . '" style="color: ' . ($dashboardWidget['pictoColor'] ?? '#0D8AFF') . ';"></i>';
                        $widget .= '</div>';
                        $widget .= '<div class="header__title">' . ($dashboardWidget['title'] ?? $langs->transnoentities('Title')) . '</div>';
                        $widget .= '<i class="close-dashboard-widget header__close fas fa-times" data-item-type="widget" data-item-name="' . $key . '" data-item-suppress="widget-' . $key . '" data-item-refresh="add-widget-box" id="dashboard-close-item"></i>';
                        $widget .= '</div>';
                        $widget .= '<div class="wpeo-infobox__body">';
                        $widget .= '<ul class="body__row-container">';

                        for ($i = 0; $i < count($dashboardWidget['label']); $i++) {
                            if (!empty($dashboardWidget['label'][$i])) {
                                $widget .= '<li class="body__row">';
                                $widget .= '<span class="row__libelle">';
                                $widget .= $dashboardWidget['label'][$i];
                                $widget .= (!empty($dashboardWidget['tooltip'][$i]) ? $form->textwithpicto('', $langs->transnoentities($dashboardWidget['tooltip'][$i])) : '');
                                $widget .= '</span>';
                                $widget .= '<span class="row__data-container">';
                                $widget .= '<span class="row__data">';

                                // @TODO Boucle ici pour avoir plusieurs badges
                                if (isset($dashboardWidget['content'][$i]) && $dashboardWidget['content'][$i] !== '') {
                                    $widget .= '<span class="row__data-libelle">' . $dashboardWidget['content'][$i] . '</span>';
                                    if (isset($dashboardWidget['moreContent'][$i]) && $dashboardWidget['moreContent'][$i] !== '') {
                                        $widget .= $dashboardWidget['moreContent'][$i];
                                    }
                                } elseif (isset($dashboardWidget['customContent'][$i]) && $dashboardWidget['customContent'][$i] !== '') {
                                    $widget .= $dashboardWidget['customContent'][$i];
                                }

                                $widget .= '</span>';
                                $widget .= '</span>';
                                $widget .= '</li>';
                            }
                        }
                        $widget .= '</ul>';

                        if (!empty($dashboardWidget['moreParams']) && is_array($dashboardWidget['moreParams'])) {
                            $widget .= '<div class="body__content">';
                            foreach ($dashboardWidget['moreParams'] as $dashboardWidgetMoreParamsKey => $dashboardWidgetMoreParams) {
                                switch ($dashboardWidgetMoreParamsKey) {
                                    case 'links':
                                        if (is_array($dashboardWidget['moreParams']['links']) && (!empty($dashboardWidget['moreParams']['links']))) {
                                            foreach ($dashboardWidget['moreParams']['links'] as $dashboardWidgetMoreParamsLink) {
                                                $widget .= '<a class="' . $dashboardWidgetMoreParamsLink['moreCSS'] . '" href="' . dol_buildpath($dashboardWidgetMoreParamsLink['url'], 1) . '" target="_blank">' . img_picto($langs->trans('Url'), 'globe', 'class="paddingrightonly"') . $langs->transnoentities($dashboardWidgetMoreParamsLink['linkName']) . '</a><br>';
                                            }
                                        }
                                        break;

                                    default:
                                        break;
                                }
                            }
                            $widget .= '</div>';
                        }

                        $widget .= '</div>';
                        $widget .= '</div>';
                    }
                }
            }

            print '<div class="opened-dash-board-wrap"><div class="wpeo-infobox-container box-flex-container" id="widget-dashboard">' . $widget . '</div></div>';
        }

        if (!empty($dashboards['graphsFilters']) && is_array($dashboards['graphsFilters'])) {
            print '<div class="graph-filter-container">';
            print '<button class="wpeo-button button-grey" type="button" id="dashboard-graph-filter" data-ref-id="graph-filters" >';
            print img_picto($langs->transnoentities('Filter'), 'fontawesome_filter_fas_grey_1em');
            print '<span class="marginleftonly">' . $langs->transnoentities('Filters') . '</span>';
            print '</button>';
            print '<div class="flex-row" id="graph-filters" style="display: none; margin-top: 1em;">';
            print '<div class="flex flex-col">';

            foreach ($dashboards['graphsFilters'] as $key => $dashboardGraphFilter) {
                switch ($dashboardGraphFilter['type']) {
                    case 'selectarray':
                            print '<span class="marginrightonly">' . $dashboardGraphFilter['title'] . '</span>';
                            print Form::selectarray($dashboardGraphFilter['filter'], $dashboardGraphFilter['values'], $dashboardGraphFilter['currentValue'], $dashboardGraphFilter['title'], 0, 0, '', 1, 0, 0, 'DESC', 'maxwidth300 widthcentpercentminusx hideonprint', 0, 'hidden selected');
                        break;

                    default:
                        break;
                }
            }
            print '</div>';

            print '<button class="marginleftonly button_search self-end" type="button" id="dashboard-graph-filter-submit" data-ref-id="graph-filters" data-item-refresh="graph-dashboard">';
            print img_picto($langs->transnoentities('Reload'), 'fontawesome_redo_fas_grey_1em');
            print '</button>';

            print '</div>';
            print '</div>';
        }

        print '<div class="add-graph-box" id="add-graph-box" style="margin-top: 10px; ' . (!empty($dashboards['disabledGraphs']) ? '' : 'display:none') . '">';
        // The key is only set when a data source declares a disabled graph; the div above already
        // guards on it, this one used to read it raw
        print Form::selectarray('disabledGraph', $dashboards['disabledGraphs'] ?? [], -1, $langs->trans('ChooseBoxToAddGraph'), 0, 0, 'data-item-type="graph" data-id-refresh="graph-dashboard" data-id-load="add-graph-box"', 1, 0, 0, 'DESC', 'maxwidth300 widthcentpercentminusx hideonprint', 0, 'hidden selected');
        if (!empty($conf->use_javascript_ajax)) {
            include_once DOL_DOCUMENT_ROOT . '/core/lib/ajax.lib.php';
            print ajax_combobox('disabledGraph');
        }
        print '</div>';

        print '<div class="graph-dashboard wpeo-grid grid-2" id="graph-dashboard">';

        if (!empty($dashboards['graphs']) && is_array($dashboards['graphs'])) {
            foreach ($dashboards['graphs'] as $dashboardGraphs) {
                if (is_array($dashboardGraphs) && !empty($dashboardGraphs)) {
                    foreach ($dashboardGraphs as $keyElement => $dashboardGraph) {
                        $nbDataset = 0;
                        $uniqueKey = strip_tags($dashboardGraph['title']) . $keyElement;
                        if (isset($dashboardGraph['data']) && is_array($dashboardGraph['data']) && !empty($dashboardGraph['data'])) {
                            if ($dashboardGraph['dataset'] >= 2) {
                                foreach ($dashboardGraph['data'] as $dashboardGraphDatasets) {
                                    unset($dashboardGraphDatasets[0]);
                                    foreach ($dashboardGraphDatasets as $dashboardGraphDataset) {
                                        if (!empty($dashboardGraphDataset)) {
                                            $nbDataset = 1;
                                        }
                                    }
                                }
                            } else {
                                foreach ($dashboardGraph['data'] as $dashboardGraphDatasets) {
                                    $nbDataset += $dashboardGraphDatasets;
                                }
                            }

                            if ($nbDataset > 0) {
                                if (is_array($dashboardGraph['labels']) && !empty($dashboardGraph['labels'])) {
                                    foreach ($dashboardGraph['labels'] as $key => $dashboardGraphLabel) {
                                        $labelValue = is_array($dashboardGraphLabel) ? ($dashboardGraphLabel['label'] ?? '') : $dashboardGraphLabel;
                                        $dashboardGraphLegend[$uniqueKey][] = $labelValue;
                                        if (is_array($dashboardGraphLabel) && isset($dashboardGraphLabel['color'])) {
                                            if (dol_strlen($dashboardGraphLabel['color']) > 0) {
                                                $dashboardGraphColor[$uniqueKey][] = $dashboardGraphLabel['color'];
                                            } else {
                                    // If only one color is defined in category, the others will be black
                                    // If no color is defined, all the colors will be defined by global $theme_datacolor
                                    // To avoid black color we better define a color instead of empty
                                                $dashboardGraphColor[$uniqueKey][] = $this->getColorRange($key);
                                            }
                                        }
                                    }
                                }

                                $arrayKeys = array_keys($dashboardGraph['data']);
                                foreach ($arrayKeys as $key) {
                                    if ($dashboardGraph['dataset'] >= 2) {
                                            $graphData[$uniqueKey][] = $dashboardGraph['data'][$key];
                                    } else {
                                        $label = isset($dashboardGraph['labels'][$key]['label']) ? $dashboardGraph['labels'][$key]['label'] : (string)$key;
                                        $graphData[$uniqueKey][] = [
                                            0 => $label,
                                            1 => $dashboardGraph['data'][$key]
                                        ];
                                    }
                                }

                                $fileName[$uniqueKey] = $uniqueKey . '.png';
                                $fileUrl[$uniqueKey]  = DOL_URL_ROOT . '/viewimage.php?modulepart=' . $moduleNameLowerCase . '&file=' . $uniqueKey . '.png';

                                $graph = new DolGraph();

                                $graph->SetData($graphData[$uniqueKey]);
                                if ($dashboardGraph['dataset'] >= 2) {
                                    $graph->SetLegend($dashboardGraphLegend[$uniqueKey]);
                                }
                                if (isset($dashboardGraphColor[$uniqueKey])) {
                                    // DolGraph reads one color per series but colors come one per label: a pie with
                                    // 2 datasets reduced to a single slice gets 1 color for 2 series (warnings in dolgraph)
                                    $nbSeries = 0;
                                    foreach ($graphData[$uniqueKey] as $graphDataRow) {
                                        $nbSeries = max($nbSeries, count((array) $graphDataRow) - 1);
                                    }
                                    for ($colorKey = count($dashboardGraphColor[$uniqueKey]); $colorKey < $nbSeries; $colorKey++) {
                                        $dashboardGraphColor[$uniqueKey][] = $this->getColorRange($colorKey);
                                    }
                                    $graph->SetDataColor($dashboardGraphColor[$uniqueKey]);
                                }
                                $graph->SetType([$dashboardGraph['type'] ?? 'pie']);
                                $graph->SetWidth($dashboardGraph['width'] ?? $width);
                                $graph->SetHeight($dashboardGraph['height'] ?? $height);
                                $graph->setShowLegend($dashboardGraph['showlegend'] ?? 2);
                                $graph->draw($fileName[$uniqueKey], $fileUrl[$uniqueKey]);

                                print '<div class="' . ($dashboardGraph['moreCSS'] ?? '') . '" id="graph-' . ($dashboardGraph['name'] ?? '') . '">';
                                $downloadCSV  = '<div class="flex flex-row justify-end">';
                                $downloadCSV .= '<input type="hidden" name="graph" value="' . dol_escape_htmltag(json_encode($dashboardGraph, JSON_UNESCAPED_UNICODE)) . '">';
                                $downloadCSV .= '<button class="wpeo-button no-load button-grey" id="export-csv" data-graph-name="' . dol_sanitizeFileName(dol_strtolower($dashboardGraph['title'])) . '">';
                                $downloadCSV .= img_picto($langs->transnoentities('ExportGraphCSV'), 'fontawesome_file-csv_fas_#31AD29_1em');
                                $downloadCSV .= '</button>';
                                if (!empty($dashboardGraph['name'])) {
                                    $downloadCSV .= '<button class="wpeo-button button-transparent" type="button" data-item-type="graph" data-item-name="' . $dashboardGraph['name'] . '" data-item-suppress="graph-' . $dashboardGraph['name'] . '" data-item-refresh="add-graph-box" id="dashboard-close-item">';
                                    $downloadCSV .= img_picto('Close', 'fontawesome_times_fas_light-grey_1em', '', '', '', '', '', 'close-dashboard-widget');
                                    $downloadCSV .= '</button>';
                                }
                                $downloadCSV .= '</div>';

                                $dashboardGraph['morehtmlright'] = ($dashboardGraph['morehtmlright'] ?? '') . $downloadCSV;

                                print load_fiche_titre($dashboardGraph['title'], $dashboardGraph['morehtmlright'], $dashboardGraph['picto'] ?? '');

                                print $graph->show();

                                print '</div>';
                            }
                        }
                    }
                }
            }
        }

        if (!empty($dashboards['lists']) && is_array($dashboards['lists'])) {
            foreach ($dashboards['lists'] as $dashboardLists) {
                foreach ($dashboardLists as $dashboardList) {
                    if (isset($dashboardList['data']) && is_array($dashboardList['data']) && !empty($dashboardList['data'])) {
                        print '<div id="graph-' . $dashboardList['name'] . '"' . (empty($dashboardList['noFullSize']) ? 'style="width: 100%"' : '') . '>';

                        if (!empty($dashboardList['name'])) {
                            $dashboardList['morehtmlright'] = '<button class="wpeo-button button-transparent" type="button" data-item-type="graph" data-item-name="' . $dashboardList['name'] . '" data-item-suppress="graph-' . $dashboardList['name'] . '" data-item-refresh="add-graph-box" id="dashboard-close-item">';
                            $dashboardList['morehtmlright'] .= img_picto('Close', 'fontawesome_times_fas_light-grey_1em', '', '', '', '', '', 'close-dashboard-widget');
                            $dashboardList['morehtmlright'] .= '</button>';
                        }

                        print load_fiche_titre($dashboardList['title'], $dashboardList['morehtmlright'], $dashboardList['picto']);

                        // La colonne Ref porte le libellé de la ligne : elle n'est pas tronquée, les colonnes de valeurs le sont
                        $refCellCss  = $conf->browser->layout == 'classic' ? 'nowraponall ' : '';
                        $dataCellCss = $conf->browser->layout == 'classic' ? 'nowraponall tdoverflowmax200 ' : '';

                        // Conteneur scrollable : sur mobile le tableau est plus large que l'écran et débordait de la page entière
                        print '<div class="div-table-responsive-no-min">';
                        print '<table class="noborder centpercent">';

                        // A column is centered unless the module aligns it: its title then follows, as read on its first row
                        $firstRow   = reset($dashboardList['data']);
                        $alignments = [];
                        foreach (array_keys($dashboardList['labels']) as $key) {
                            $alignments[$key] = preg_match('/(?:^|\s)(left|right)(?:\s|$)/', (string) ($firstRow[$key]['morecss'] ?? ''), $matches) ? $matches[1] : 'center';
                        }

                        print '<tr class="liste_titre">';
                        foreach ($dashboardList['labels'] as $key => $dashboardListLabel) {
                            print '<td class="' . (($key != 'Ref') ? $dataCellCss . $alignments[$key] : $refCellCss) . '">' . $langs->transnoentities($dashboardListLabel) . '</td>';
                        }
                        print '</tr>';

                        foreach ($dashboardList['data'] as $dashboardListDatasets) {
                            print '<tr class="oddeven">';
                            foreach ($dashboardListDatasets as $key => $dashboardGraphDataset) {
                                $cellCss = (string) ($dashboardGraphDataset['morecss'] ?? '');
                                $center  = preg_match('/(?:^|\s)(left|right)(?:\s|$)/', $cellCss) ? '' : 'center ';
                                print '<td class="' . (($key != 'Ref') ? $dataCellCss . $center : $refCellCss) . $cellCss . '"' . ($dashboardGraphDataset['moreAttr'] ?? '') . '>' . $dashboardGraphDataset['value'] . '</td>';
                            }
                            print '</tr>';
                        }

                        print '</table></div></div>';
                    }
                }
            }
        }

        print '</div>';
        print '</form>';
    }

    /**
     * Send the Excel workbook of the dashboard in place of the page, then end the request
     *
     * @param  array  $dashboards    Dashboard, from load_dashboard()
     * @param  object $hiddenWidgets Widgets the user closed, by key
     * @param  int    $bufferLevel   Level of the output buffer the page is drawn into
     * @return void
     */
    protected function exportXlsx(array $dashboards, object $hiddenWidgets, int $bufferLevel): void
    {
        global $langs;

        require_once __DIR__ . '/saturnedashboardxlsxexport.class.php';

        while (ob_get_level() >= $bufferLevel && ob_get_level() > 0) {
            ob_end_clean();
        }

        // The title the page gave to its header names the dashboard
        $export = new SaturneDashboardXlsxExport($this->db);
        $title  = $export->getPlainText(is_string($GLOBALS['title'] ?? null) ? $GLOBALS['title'] : '');
        if ($title === '') {
            $title = $langs->transnoentities('Dashboard');
        }

        $export->export($dashboards, $hiddenWidgets, $title, ucfirst($this->module));
        $this->db->close();
        exit;
    }

    /**
     * Get the hidden input holding the options the dashboard JS needs to enhance a graph
     *
     * Dashboard graphs are drawn on a canvas by DolGraph, which handles neither a link per bar nor a second Y
     * axis, so both are declared here and applied by the dashboard JS.
     *
     * @param  array  $options Graph options: 'links' holds the URL each bar opens, in the order of the data rows,
     *                         'datasetLinks' the same thing per dataset when the series do not share a filter,
     *                         and 'secondAxisDataset' the index of the dataset to move to its own Y axis
     * @return string          Hidden input to append to the graph title, empty when no bar links anywhere
     */
    public static function getGraphOptionsInput(array $options): string
    {
        if (empty($options['links']) && empty($options['datasetLinks'])) {
            return '';
        }

        return '<input type="hidden" class="dashboard-graph-options" value="' . dol_escape_htmltag(json_encode($options, JSON_UNESCAPED_UNICODE)) . '">';
    }

    /**
     * get color range for key
     *
     * @param  int    $key Key to find in color array
     * @return string
     */
    public static function getColorRange(int $key): string
    {
        $colorArray = ['#f44336', '#e81e63', '#9c27b0', '#673ab7', '#3f51b5', '#2196f3', '#03a9f4', '#00bcd4', '#009688', '#4caf50', '#8bc34a', '#cddc39', '#ffeb3b', '#ffc107', '#ff9800', '#ff5722', '#795548', '#9e9e9e', '#607d8b'];
        return $colorArray[$key % count($colorArray)];
    }
}
