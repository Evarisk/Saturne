<?php

/* Copyright (C) 2025 EVARISK <technique@evarisk.com>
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
 * \file    core/tpl/list/objectfields_list_footer.tpl.php
 * \ingroup saturne
 * \brief   Template page for object fields list footer
 */

/**
 * The following vars must be defined :
 * Globals    : $db, $hookmanager, $langs
 * Objects    : $object, $form (list_print_total.tpl)
 * Parameters : $action
 * Variables  : $arrayfields, limit (list_print_total.tpl), $num, $offset (list_print_total.tpl), $resql, $sql, $totalarray (list_print_total.tpl)
 * Optional   : $page, $param, $sortfield, $sortorder, $nbTotalOfRecords, for the navigation under the list
 */

// Show total line
require_once DOL_DOCUMENT_ROOT . '/core/tpl/list_print_total.tpl.php';

// If no record found
if ($num == 0) {
    $colspan = 1;
    foreach ($arrayfields as $key => $val) {
        if (!empty($val['checked'])) {
            $colspan++;
        }
    }
    print '<tr><td colspan="' . $colspan . '"><span class="opacitymedium">' . $langs->trans('NoRecordFound') . '</span></td></tr>';
}

$db->free($resql);

$parameters = ['arrayfields' => $arrayfields, 'sql' => $sql];
$hookmanager->executeHooks('printFieldListFooter', $parameters, $object, $action);
print $hookmanager->resPrint;

print '</table>';
print '</div>';

// Navigation under the list too (Digirisk#4181), on the total the header left negative once printed in the title
saturne_print_list_bottom_navigation((int) ($page ?? 0), (string) ($param ?? ''), (string) ($sortfield ?? ''), (string) ($sortorder ?? ''), (int) $num, $nbTotalOfRecords ?? '', (int) ($limit ?? 0));

print '</form>';
