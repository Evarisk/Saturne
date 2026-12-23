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
 * \file    lib/ticket.lib.php
 * \ingroup saturne
 * \brief   Library of the shortcuts added to the core ticket card (ticket/card.php)
 *
 * The status badge of the banner opens the list of statuses. The quick event of the card, shared with the other core
 * cards, lives in lib/quickevent.lib.php.
 */

/**
 * Action posted by the status list of the badge, handled by the doActions hook before the core actions of the card
 */
const SATURNE_TICKET_STATUS_ACTION = 'set_ticket_status';

/**
 * Tell whether the user may change the status of a ticket from the card.
 *
 * Dolibarr 24 checks 'manage_advance' instead of 'write' when advanced permissions are on, Dolibarr 23 checks
 * 'write' only: both are required, so that the badge never does more than the status buttons of the core allow.
 * External users never get the status buttons of the core either.
 *
 * @param  User $user Current user
 * @return bool       True if the badge can be clicked
 */
function saturne_ticket_can_manage_status(User $user): bool
{
    if (!empty($user->socid) || !$user->hasRight('ticket', 'write')) {
        return false;
    }

    return !getDolGlobalString('MAIN_USE_ADVANCED_PERMS') || $user->hasRight('ticket', 'manage_advance');
}

/**
 * Return the statuses a ticket can switch to.
 *
 * The core already hides the suspended status in labelStatusShort when it is disabled. A closed ticket can only be
 * reopened: Ticket::close() refuses to close it twice.
 *
 * @param  Ticket    $ticket Ticket shown on the card
 * @param  Translate $langs  Translation object
 * @return array<int, array{label: string, picto: string}> Choices keyed by status
 */
function saturne_ticket_get_status_choices(Ticket $ticket, Translate $langs): array
{
    $isClosed = in_array((int) $ticket->status, [Ticket::STATUS_CLOSED, Ticket::STATUS_CANCELED], true);

    $choices = [];
    foreach ($ticket->labelStatusShort as $status => $labelKey) {
        $status = (int) $status;
        if ($status === (int) $ticket->status || ($isClosed && in_array($status, [Ticket::STATUS_CLOSED, Ticket::STATUS_CANCELED], true))) {
            continue;
        }

        $choices[$status] = [
            'label' => $langs->trans($labelKey),
            'picto' => $ticket->LibStatut($status, 3, 1),
        ];
    }

    return $choices;
}

/**
 * Switch a ticket to a status, the way the status actions of ticket/card.php do.
 *
 * Closed and abandoned go through Ticket::close(), like confirm_close and confirm_abandon: it fills the closing date
 * and runs TICKET_CLOSE, which sends the closing emails, where setStatut() would not. The other statuses go through
 * setStatut() with TICKET_MODIFY, like confirm_set_status. As it does on Dolibarr 24, the read date is set when the
 * ticket leaves unread and cleared when it goes back to it; written directly, as Ticket::setReadDate() is missing
 * from Dolibarr 23.
 *
 * @param  Ticket    $ticket Ticket shown on the card
 * @param  User      $user   Current user
 * @param  Translate $langs  Translation object
 * @param  int       $status New status, one of saturne_ticket_get_status_choices()
 * @param  string[]  $errors Errors, filled when the status is not changed
 * @return int               1 on success, -1 on error
 */
function saturne_ticket_set_status(Ticket $ticket, User $user, Translate $langs, int $status, array &$errors): int
{
    $errors = [];
    if (!array_key_exists($status, saturne_ticket_get_status_choices($ticket, $langs))) {
        $errors[] = $langs->trans('ErrorBadValueForParameter', (string) $status, 'new_status');
        return -1;
    }

    if ($status === Ticket::STATUS_CLOSED || $status === Ticket::STATUS_CANCELED) {
        if ($status === Ticket::STATUS_CLOSED) {
            // Same recipients as the default answer of the closing confirmation of the core
            $ticket->context['contact_id'] = getDolGlobalString('TICKET_NOTIFY_AT_CLOSING') ? -2 : -3;
        }
        $result = $ticket->close($user, $status === Ticket::STATUS_CANCELED ? 1 : 0);
    } else {
        $result = $ticket->setStatut($status, null, '', 'TICKET_MODIFY');
        if ($result > 0) {
            if ($status === Ticket::STATUS_NOT_READ) {
                $result = $ticket->setValueFrom('date_read', '', '', null, 'date', '', $user);
            } elseif (empty($ticket->date_read)) {
                $result = $ticket->setValueFrom('date_read', dol_now(), '', null, 'date', '', $user);
            }
        }
    }

    if ($result <= 0) {
        // Ticket reports some errors as translation keys
        $errors = array_map([$langs, 'trans'], array_merge(array_filter([$ticket->error]), $ticket->errors));
        if (empty($errors)) {
            $errors[] = $langs->trans('Error');
        }
        return -1;
    }

    return 1;
}

/**
 * Tell whether the user may trace an event on a ticket from the card.
 *
 * Kept for the modules that show the quick event on a ticket page of their own (Digirisk).
 *
 * @deprecated Use saturne_quick_event_can_add() (lib/quickevent.lib.php)
 *
 * @param  User   $user   Current user
 * @param  Ticket $ticket Ticket shown on the card
 * @return bool           True if the quick event button and modal are shown
 */
function saturne_ticket_can_add_quick_event(User $user, Ticket $ticket): bool
{
    require_once __DIR__ . '/quickevent.lib.php';

    return saturne_quick_event_can_add($user, $ticket);
}

/**
 * Return the event types offered by the quick event modal of a ticket.
 *
 * Kept for the modules that show the quick event on a ticket page of their own (Digirisk).
 *
 * @deprecated Use saturne_quick_event_get_types() (lib/quickevent.lib.php)
 *
 * @param  Translate $langs Translation object
 * @return array<string, array{label: string, icon: string}> Types keyed by c_actioncomm code
 */
function saturne_ticket_get_quick_event_types(Translate $langs): array
{
    require_once __DIR__ . '/quickevent.lib.php';

    return saturne_quick_event_get_types($langs);
}
