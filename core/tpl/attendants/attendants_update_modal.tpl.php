<?php

/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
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
 * \file    core/tpl/attendants/attendants_update_modal.tpl.php
 * \ingroup saturne
 * \brief   Template of the modal correcting an attendant who has not signed yet, opened by the pencil of their row
 */

/**
 * The following vars must be defined:
 * Global     : $langs
 * Parameters : $attendantTableMode, $documentType, $id, $backtopage, $moduleName
 * Objects    : $object
 */

$attendantUpdateUrl = $_SERVER['PHP_SELF'] . '?id=' . $id . '&module_name=' . $moduleName . '&object_type=' . $object->element . '&document_type=' . $documentType . '&attendant_table_mode=' . $attendantTableMode; ?>

<!-- One modal for every attendant of the page, outside the tables the attendance dropdown reloads: js/modules/signature.js fills it from the pencil of the attendant -->
<form method="POST" action="<?php echo dol_escape_htmltag($attendantUpdateUrl); ?>">
    <input type="hidden" name="token" value="<?php echo newToken(); ?>">
    <input type="hidden" name="action" value="update_attendant">
    <input type="hidden" name="signatoryID" value="">
    <input type="hidden" name="backtopage" value="<?php echo dol_escape_htmltag($backtopage); ?>">

    <div class="wpeo-modal modal-flex modal-close-only-with-button saturne-attendant-update" id="saturne-attendant-update">
        <div class="modal-container wpeo-modal-event">
            <div class="modal-header">
                <h2 class="modal-title"><?php echo $langs->trans('UpdateAttendant'); ?> - <span class="saturne-attendant-update__name"></span></h2>
                <div class="modal-close"><i class="fas fa-times"></i></div>
            </div>

            <div class="modal-content">
                <div class="saturne-attendant-update__field">
                    <label class="fieldrequired" for="attendant_lastname"><?php echo $langs->trans('Lastname'); ?></label>
                    <input type="text" id="attendant_lastname" name="attendant_lastname" maxlength="255" required>
                </div>

                <div class="saturne-attendant-update__field">
                    <label for="attendant_firstname"><?php echo $langs->trans('Firstname'); ?></label>
                    <input type="text" id="attendant_firstname" name="attendant_firstname" maxlength="255">
                </div>

                <div class="saturne-attendant-update__field">
                    <label for="attendant_email"><?php echo $langs->trans('Email'); ?></label>
                    <input type="email" id="attendant_email" name="attendant_email" maxlength="255">
                </div>

                <!-- The phone fields of a user and of a contact hold 30 characters -->
                <div class="saturne-attendant-update__field">
                    <label for="attendant_phone"><?php echo $langs->trans('Phone'); ?></label>
                    <input type="tel" id="attendant_phone" name="attendant_phone" maxlength="30">
                </div>

                <p class="saturne-attendant-update__origin hidden" data-origin-state="contact"><i class="fas fa-address-book pictofixedwidth"></i><?php echo $langs->trans('UpdateAttendantOriginContact'); ?></p>
                <p class="saturne-attendant-update__origin hidden" data-origin-state="user"><i class="fas fa-user pictofixedwidth"></i><?php echo $langs->trans('UpdateAttendantOriginUser'); ?></p>
                <p class="saturne-attendant-update__origin hidden" data-origin-state="readonly"><i class="fas fa-lock pictofixedwidth"></i><?php echo $langs->trans('UpdateAttendantOriginReadOnly'); ?></p>
                <p class="saturne-attendant-update__origin hidden" data-origin-state="none"><i class="fas fa-unlink pictofixedwidth"></i><?php echo $langs->trans('UpdateAttendantOriginMissing'); ?></p>
            </div>

            <div class="modal-footer">
                <div class="wpeo-button button-grey modal-close"><span><?php echo $langs->trans('Cancel'); ?></span></div>
                <!-- no-load: a field the browser refuses keeps the page, the loader would stay on the button -->
                <button type="submit" class="wpeo-button button-blue no-load"><i class="fas fa-save pictofixedwidth"></i><span><?php echo $langs->trans('Save'); ?></span></button>
            </div>
        </div>
    </div>
</form>
