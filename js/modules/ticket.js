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
 * \file    js/modules/ticket.js
 * \ingroup saturne
 * \brief   Shortcut of the core ticket card (ticket/card.php): the status picked in the list of the badge is saved
 *          without leaving the page, then the parts of the card it changes are read again and swapped in place
 *          (cardAction.js). The quick event of the card is shared with the other cards: quickEvent.js.
 */

/**
 * Init ticket JS
 *
 * @since   23.11.0
 * @version 23.11.0
 */
window.saturne.ticket = {};

/**
 * Parts of the card that follow the status: the badge, the properties (read and closing dates, progress, status
 * buttons of the core), the action buttons (close, abandon, reopen) and the lists of events
 *
 * @type {string[]}
 */
window.saturne.ticket.statusZones = [
    '.arearef .statusref',
    '.tabBar > .fichecenter',
    '.fiche > .tabsAction',
    '.fiche > .fichecenter > .fichehalfright',
    '.fiche ul.timeline'
];

/**
 * Ticket init
 *
 * @since   23.11.0
 * @version 23.11.0
 *
 * @return {void}
 */
window.saturne.ticket.init = function() {
    window.saturne.ticket.event();
};

/**
 * Ticket events
 *
 * @since   23.11.0
 * @version 23.12.0
 *
 * @return {void}
 */
window.saturne.ticket.event = function() {
    $(document).on('submit', '.saturne-ticket-status form', window.saturne.ticket.setStatus);
};

/**
 * Save the status picked in the list of the badge
 *
 * @since   23.11.0
 * @version 23.12.0
 *
 * @param  {Event} event Submit of the form of a status
 * @return {void}
 */
window.saturne.ticket.setStatus = function(event) {
    event.preventDefault();

    const form     = $(this);
    const dropdown = form.closest('.saturne-ticket-status');

    dropdown.removeClass('dropdown-active');
    window.saturne.loader.display(dropdown);

    window.saturne.cardAction.post(form, dropdown.data('error'), function(response) {
        // The badge is swapped with the rest: its loader goes with it
        window.saturne.cardAction.refresh(form.attr('action'), window.saturne.ticket.statusZones, function() {
            $.jnotify(response.message, 3000, false);
        });
    }, function() {
        window.saturne.loader.remove(dropdown);
    });
};
