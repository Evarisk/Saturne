<?php

/* Copyright (C) 2024-2025 EVARISK <technique@evarisk.com>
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
 * \file    core/tpl/list/objectfields_list_loop_object.tpl.php
 * \ingroup saturne
 * \brief   Template page for object fields list loop on object
 */

/**
 * The following vars must be defined :
 * Globals    : $conf (extrafields_list_print_fields.tpl), $db, $hookmanager, $langs
 * Parameters : $action, $limit, $massaction, $massActionButton, $mode
 * Objects    : $extrafields (extrafields_list_print_fields.tpl), $object
 * Variables  : $arrayfields, $arrayofselected, $enableMassSignature (optional), $num, $resql,
 *              $signatureDocumentType (optional), $statusMode (optional), $totalarray
 */

// Loop on record
// --------------------------------------------------------------------
$i                     = 0;
$savNbField            = $totalarray['nbfield'];
$totalarray            = [];
$totalarray['nbfield'] = 0;
$iMaxInLoop            = ($limit ? min($num, $limit) : $num);
$listColumnWidths      = $listColumnWidths ?? [];
$permissiontoadd       = $permissiontoadd ?? 0;
while ($i < $iMaxInLoop) {
    $obj = $db->fetch_object($resql);
    if (empty($obj)) {
        // Should not happen
        break;
    }

    // Store properties in $object
    $object->setVarsFromFetchObj($obj);

    // Core classes (Propal, Commande, Project...) declare their status as fk_statut: setVarsFromFetchObj() fills
    // only that field, while getLibStatut() and the getNomUrl() tooltip read ->status. Copied on every row,
    // the object being reused from one row to the next
    if (array_key_exists('fk_statut', $object->fields) && !array_key_exists('status', $object->fields)) {
        $object->status = $object->fk_statut;
    }

    /*
    $object->thirdparty = null;
    if ($obj->fk_soc > 0) {
        if (!empty($conf->cache['thirdparty'][$obj->fk_soc])) {
            $companyobj = $conf->cache['thirdparty'][$obj->fk_soc];
        } else {
            $companyobj = new Societe($db);
            $companyobj->fetch($obj->fk_soc);
            $conf->cache['thirdparty'][$obj->fk_soc] = $companyobj;
        }

        $object->thirdparty = $companyobj;
    }*/

    $parameters = [];
    $hookmanager->executeHooks('saturneSetVarsFromFetchObj', $parameters, $object);

    if ($mode == 'kanban') {
        if ($i == 0) {
            print '<tr class="trkanban"><td colspan="' . $savNbField . '">';
            print '<div class="box-flex-container kanban">';
        }
        // Output Kanban
        $selected = -1;
        // If we are in select mode (massactionbutton defined) or if we have already selected and sent an action ($massaction) defined
        if ($massActionButton || $massaction) {
            $selected = 0;
            if (in_array($object->id, $arrayofselected)) {
                $selected = 1;
            }
        }
        print $object->getKanbanView('', ['selected' => $selected]);
        if ($i == ($iMaxInLoop - 1)) {
            print '</div>';
            print '</td></tr>';
        }
    } else {
        // Show line of result
        print '<tr data-rowid="' . $object->id . '" class="oddeven">';

        // Direct link to the signature page, offered by the lists that carry signatories
        $signatureLink = '';
        if (!empty($enableMassSignature) && $object->status == $object::STATUS_VALIDATED && empty($object->model)) {
            $signatureUrl   = dol_buildpath('/saturne/view/saturne_attendants.php', 1);
            $signatureUrl  .= '?id=' . $object->id . '&module_name=' . urlencode($object->module) . '&object_type=' . urlencode($object->element);
            $signatureUrl  .= '&document_type=' . urlencode($signatureDocumentType ?? '') . '&attendant_table_mode=simple';
            $signatureLink  = '<a class="paddingrightonly" href="' . $signatureUrl . '" title="' . dol_escape_htmltag($langs->trans('Sign')) . '"><i class="fas fa-file-signature"></i></a>';
        }

        // Action column
        if (getDolGlobalString('MAIN_CHECKBOX_LEFT_COLUMN')) {
            print '<td class="nowrap center">';
            print $signatureLink;
            // If we are in select mode (massactionbutton defined) or if we have already selected and sent an action ($massaction) defined
            if ($massActionButton || $massaction) {
                $selected = 0;
                if (in_array($object->id, $arrayofselected)) {
                    $selected = 1;
                }
                print '<input id="cb' . $object->id . '" class="flat checkforselect" type="checkbox" name="toselect[]" value="' . $object->id . '"' . ($selected ? ' checked="checked"' : '') . '>';
            }
            print '</td>';
            if (!$i) {
                $totalarray['nbfield']++;
            }
        }

        // Fields
        foreach ($object->fields as $key => $val) {
            $cssForField = saturne_css_for_field($val, $key);
            if (!empty($arrayfields['t.' . $key]['checked'])) {
                print '<td' . ($cssForField ? ' class="' . $cssForField . ((preg_match('/tdoverflow/', $cssForField) && !in_array($val['type'], ['ip', 'url']) && !is_numeric($object->$key)) ? ' classfortooltip' : '') . '"' : '');
                if (preg_match('/tdoverflow/', $cssForField) && !in_array($val['type'], ['ip', 'url']) && !is_numeric($object->$key) && $key != 'ref') {
                    print ' title="' . dol_escape_htmltag($object->$key) . '"';
                }
                // Per-user column key + saved width (for resize/reorder customization)
                print ' data-colkey="' . dol_escape_htmltag($key) . '"';
                $colWidth = !empty($listColumnWidths[$key]) ? (int) $listColumnWidths[$key] : 0;
                if ($colWidth > 0) {
                    print ' style="width:' . $colWidth . 'px;min-width:' . $colWidth . 'px;"';
                }
                print '>';

                $parameters = ['arrayfields' => $arrayfields, 'key' => $key, 'val' => $val, 'obj' => $obj];
                $hookmanager->executeHooks('saturnePrintFieldListLoopObject', $parameters, $object);
                if (!empty($hookmanager->resArray[$key])) {
                    print $hookmanager->resArray[$key];
                    continue;
                }

                if ($key == 'status') {
                    print $object->getLibStatut($statusMode ?? 5);
                } elseif ($key == 'rowid') {
                    print $object->showOutputField($val, $key, $object->id);
                } else {
                    // Inline edit: auto-detect an editor per field type, when the user can write
                    // and the object is still modifiable. A locked or archived object is read-only
                    // on its card, so its fields must not be editable from the list either
                    $isModifiable      = !method_exists($object, 'isModifiable') || $object->isModifiable();
                    $canInlineEdit     = !empty($permissiontoadd) && $isModifiable;
                    $isContentEditable = !empty($val['contenteditable']) && $val['contenteditable'] == 1;
                    $inlineType        = $canInlineEdit ? saturne_get_inline_edit_type($val, $key) : '';
                    if ($inlineType === '' && $isModifiable && $isContentEditable) {
                        $inlineType = (!empty($val['type']) && in_array($val['type'], ['date', 'datetime'])) ? 'datepicker' : 'text';
                    }

                    if ($inlineType === 'select' && !empty($val['arrayofkeyval']) && is_array($val['arrayofkeyval'])) {
                        print '<select class="saturne-inline-select" data-field="' . dol_escape_htmltag($key) . '" data-element="' . dol_escape_htmltag($object->element ?? '') . '" data-id="' . ((int) $object->id) . '">';
                        foreach (saturne_get_inline_select_options($val, $object->$key ?? '') as $option) {
                            $optionAttributes = ($option['selected'] ? ' selected' : '') . ($option['disabled'] ? ' disabled hidden' : '');
                            $optionLabel      = $option['label'] !== '' ? dol_escape_htmltag($langs->trans($option['label'])) : '&nbsp;';
                            print '<option value="' . dol_escape_htmltag($option['value']) . '"' . $optionAttributes . '>' . $optionLabel . '</option>';
                        }
                        print '</select>';
                    } elseif ($inlineType !== '' && $inlineType !== 'select') {
                        $ceElement = $object->element ?? 'unknown';
                        $ceTable   = $object->table_element ?? 'unknown';
                        $ceLabel   = dol_escape_htmltag(!empty($val['label']) ? $langs->transnoentities($val['label']) : $key);
                        print '<div class="contenteditable-wrap"><div class="contenteditable" contenteditable="true" role="textbox" aria-label="' . $ceLabel . '" data-field="' . $key . '" data-id="' . $object->id . '" data-element="' . $ceElement . '" data-table="' . $ceTable . '" data-type="' . $inlineType . '" data-success="' . dol_escape_htmltag($langs->transnoentities('InlineEditSaved')) . '" data-error="' . dol_escape_htmltag($langs->transnoentities('InlineEditInvalidFormat')) . '">';
                        print $object->showOutputField($val, $key, $object->$key);
                        $ceCalendar = dol_escape_htmltag($langs->transnoentities('InlineEditOpenCalendar'));
                        $calBtn = ($inlineType === 'datepicker') ? '<button class="contenteditable-cal-btn" type="button" title="' . $ceCalendar . '" aria-label="' . $ceCalendar . '"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg></button>' : '';
                        print '</div>' . $calBtn . '</div>';
                    } else {
                        print $object->showOutputField($val, $key, $object->$key);
                    }
                }
                print '</td>';

                if (!$i) {
                    $totalarray['nbfield']++;
                }
                if (!empty($val['isameasure']) && $val['isameasure'] == 1) {
                    if (!$i) {
                        $totalarray['pos'][$totalarray['nbfield']]  = 't.' . $key;
                        $totalarray['type'][$totalarray['nbfield']] = $val['type'];
                    }
                    if (!isset($totalarray['val'])) {
                        $totalarray['val'] = [];
                    }
                    if (!isset($totalarray['val']['t.' . $key])) {
                        $totalarray['val']['t.' . $key] = 0;
                    }
                    $totalarray['val']['t.' . $key] += $object->$key;
                }
            }
        }

        // Extra fields
        require DOL_DOCUMENT_ROOT . '/core/tpl/extrafields_list_print_fields.tpl.php';

        // Fields from hook
        $parameters = ['arrayfields' => $arrayfields, 'object' => $object, 'obj' => $obj, 'i' => $i, 'totalarray' => &$totalarray];
        $hookmanager->executeHooks('printFieldListValue', $parameters, $object, $action);
        print $hookmanager->resPrint;

        // Action column
        if (!getDolGlobalString('MAIN_CHECKBOX_LEFT_COLUMN')) {
            print '<td class="nowrap center">';
            print $signatureLink;
            // If we are in select mode (massactionbutton defined) or if we have already selected and sent an action ($massaction) defined
            if ($massActionButton || $massaction) {
                $selected = 0;
                if (in_array($object->id, $arrayofselected)) {
                    $selected = 1;
                }
                print '<input id="cb' . $object->id . '" class="flat checkforselect" type="checkbox" name="toselect[]" value="' . $object->id . '"' . ($selected ? ' checked="checked"' : '') . '>';
            }
            print '</td>';
            if (!$i) {
                $totalarray['nbfield']++;
            }
        }
        print '</tr>';
    }
    $i++;
}
