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
 * \file    core/tpl/ticket/ticket_quick_event_modal.tpl.php
 * \ingroup saturne
 * \brief   Quick event modal for a ticket page of another module (Digirisk), posted to the core ticket card. Kept at the
 *          path these modules know: the modal itself is core/tpl/agenda/quick_event_modal.tpl.php
 */

/**
 * The following vars must be defined :
 * Global   : $langs
 * Objects  : $form, $object (Ticket)
 * Variable : $quickEventTypes (saturne_ticket_get_quick_event_types(), the first one is picked by default)
 */

require_once __DIR__ . '/../../../lib/quickevent.lib.php';

$quickEventCard = saturne_quick_event_cards()['ticketcard'];
$quickEventUrl  = DOL_URL_ROOT . '/ticket/card.php?track_id=' . urlencode($object->track_id);

require __DIR__ . '/../agenda/quick_event_modal.tpl.php';
