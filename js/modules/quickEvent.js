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
 * \file    js/modules/quickEvent.js
 * \ingroup saturne
 * \brief   Quick event of the core cards (lib/quickevent.lib.php): the event typed in the modal is saved without
 *          leaving the card, then the events of the card are read again from the server and swapped in place.
 */

/**
 * Init quickEvent JS
 *
 * @since   23.19.0
 * @version 23.19.0
 */
window.saturne.quickEvent = {};

/**
 * QuickEvent init
 *
 * @since   23.19.0
 * @version 23.19.0
 *
 * @return {void}
 */
window.saturne.quickEvent.init = function() {
    window.saturne.quickEvent.event();
};

/**
 * QuickEvent events
 *
 * @since   23.19.0
 * @version 23.19.0
 *
 * @return {void}
 */
window.saturne.quickEvent.event = function() {
    $(document).on('submit', '.saturne-quick-event-form', window.saturne.quickEvent.add);
};

/**
 * Save the event typed in the quick event modal, then read again the parts of the card listed in data-zones
 *
 * @since   23.19.0
 * @version 23.19.0
 *
 * @param  {Event} event Submit of the form of the modal
 * @return {void}
 */
window.saturne.quickEvent.add = function(event) {
    event.preventDefault();

    const form   = $(this);
    const button = form.find('button[type="submit"]');
    if (button.hasClass('button-disable')) {
        return;
    }

    window.saturne.loader.display(button);
    button.toggleClass('button-blue button-disable');
    const release = function() {
        window.saturne.loader.remove(button);
        button.toggleClass('button-blue button-disable');
    };

    window.saturne.cardAction.post(form, form.data('error'), function(response) {
        release();
        form.find('.wpeo-modal').removeClass('modal-active');
        window.saturne.quickEvent.reset(form);
        $.jnotify(response.message, 3000, false);
        // jQuery reads the JSON of the attribute as an array
        window.saturne.cardAction.refresh(form.attr('action'), form.data('zones') || []);
    }, release);
};

/**
 * Empty the quick event modal for the next event, dated now again
 *
 * @since   23.19.0
 * @version 23.19.0
 *
 * @param  {jQuery} form Form of the modal
 * @return {void}
 */
window.saturne.quickEvent.reset = function(form) {
    form[0].reset();
    // The "Now" button of the core date picker
    form.find('#quickeventdateButtonNow').trigger('click');
};
