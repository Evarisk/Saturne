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
 * \file    js/modules/cardAction.js
 * \ingroup saturne
 * \brief   Actions Saturne adds to the core cards without leaving the page: a form is posted to a Saturne action of
 *          the card, which answers in JSON, then the parts of the card it changes are read again and swapped in place.
 *          Used by the status badge of the ticket card (ticket.js) and the quick event of the cards (quickEvent.js).
 */

/**
 * Init cardAction JS
 *
 * @since   23.19.0
 * @version 23.19.0
 */
window.saturne.cardAction = {};

/**
 * Post a form of the card to its Saturne action, which answers in JSON
 *
 * @since   23.19.0
 * @version 23.19.0
 *
 * @param  {jQuery}   form         Form to post
 * @param  {string}   errorMessage Message shown when the answer carries none
 * @param  {Function} onSuccess    Called with the answer when the action succeeded
 * @param  {Function} onError      Called once the error is shown
 * @return {void}
 */
window.saturne.cardAction.post = function(form, errorMessage, onSuccess, onError) {
    $.ajax({
        url: form.attr('action'),
        type: 'POST',
        data: form.serialize(),
        dataType: 'json',
        success: function(response) {
            if (response && response.error === false) {
                onSuccess(response);
                return;
            }
            window.saturne.cardAction.notifyErrors(response, errorMessage);
            onError();
        },
        error: function(xhr) {
            window.saturne.cardAction.notifyErrors(xhr.responseJSON, errorMessage);
            onError();
        }
    });
};

/**
 * Show the errors of an answer, or the fallback message when it has none (a page instead of JSON, a network error)
 *
 * @since   23.19.0
 * @version 23.19.0
 *
 * @param  {Object|undefined} response Answer of the action
 * @param  {string}           fallback Message shown when the answer carries none
 * @return {void}
 */
window.saturne.cardAction.notifyErrors = function(response, fallback) {
    const messages = response && Array.isArray(response.messages) && response.messages.length ? response.messages : [fallback];
    $.jnotify(messages.join('<br>'), 'error', true);
};

/**
 * Read the card again and swap the given parts in place
 *
 * @since   23.19.0
 * @version 23.19.0
 *
 * @param  {string}   url      URL of the card
 * @param  {string[]} zones    Selectors of the parts to swap; a part missing on either side is left as it is
 * @param  {Function} callback Called once the parts are swapped
 * @return {void}
 */
window.saturne.cardAction.refresh = function(url, zones, callback) {
    $.ajax({
        url: url,
        type: 'GET',
        dataType: 'html',
        success: function(html) {
            // Parsed without its scripts: the card already ran them on its first load
            const page     = $('<div>').append($.parseHTML(html));
            const replaced = [];

            zones.forEach(function(selector) {
                const current = $(selector);
                const fresh   = page.find(selector);
                if (current.length === 0 || current.length !== fresh.length) {
                    return;
                }
                current.each(function(index) {
                    const element = fresh.eq(index);
                    $(this).replaceWith(element);
                    replaced.push(element[0]);
                });
            });

            // Dolibarr may renew the token on every call: the forms left in place take the new one
            const token = page.find('input[name="token"]').first().val();
            if (token) {
                $('input[name="token"]').val(token);
            }

            window.saturne.cardAction.initNewContent($(replaced));
            // Lets a module apply again what it does to these parts on page load
            $(document).trigger('saturne:cardRefreshed', [$(replaced)]);
            // Name of the event before 23.19.0, when only the ticket card had these actions: Digirisk listens to it
            $(document).trigger('saturne:ticketCardRefreshed', [$(replaced)]);

            if (typeof callback === 'function') {
                callback();
            }
        },
        error: function() {
            // The change is saved: show it, even at the cost of a reload
            window.location.reload();
        }
    });
};

/**
 * Bind the tooltips of the swapped parts, as the core does on page load
 *
 * @since   23.19.0
 * @version 23.19.0
 *
 * @param  {jQuery} elements Swapped parts
 * @return {void}
 */
window.saturne.cardAction.initNewContent = function(elements) {
    if (elements.length === 0) {
        return;
    }

    if (window.Dolibarr && typeof window.Dolibarr.initNewContent === 'function') {
        // Dolibarr 24
        window.Dolibarr.initNewContent(elements, false);
    } else if ($.fn.tooltip) {
        elements.find('.classfortooltip').tooltip({
            tooltipClass: 'mytooltip',
            content: function() {
                return $(this).prop('title');
            }
        });
    }
};
