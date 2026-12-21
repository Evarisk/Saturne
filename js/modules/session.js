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
 * \file    js/modules/session.js
 * \ingroup saturne
 * \brief   JavaScript session file for module Saturne
 */

/**
 * Init session JS
 *
 * @since   23.17.0
 * @version 23.17.0
 */
window.saturne.session = {};

/**
 * Session init
 *
 * @since   23.17.0
 * @version 23.17.0
 *
 * @return {void}
 */
window.saturne.session.init = function() {
  window.saturne.session.event();
};

/**
 * Session event
 *
 * Once the session has expired, Dolibarr answers any AJAX request with its login page and a status 200: the scripts took
 * it for the page they expected, saved nothing and said nothing (#2139). The converters run before the callbacks, and an
 * exception there sends the request to its error callback instead of its success one.
 *
 * @since   23.17.0
 * @version 23.17.0
 *
 * @return {void}
 */
window.saturne.session.event = function() {
  $.ajaxSetup({
    converters: {
      'text html': window.saturne.session.refuseLoginPage,
      'text json': function(response) {
        return JSON.parse(window.saturne.session.refuseLoginPage(response));
      }
    }
  });
};

/**
 * Tell whether an AJAX answer is the login page of Dolibarr
 *
 * @since   23.17.0
 * @version 23.17.0
 *
 * @param  {string}  response Body of the answer
 * @return {boolean}          True for the login page
 */
window.saturne.session.isLoginPage = function(response) {
  return typeof response === 'string' && /<input[^>]+name="actionlogin"/.test(response);
};

/**
 * Return the answer as it is, unless it is the login page: the user is told that nothing was saved
 *
 * @since   23.17.0
 * @version 23.17.0
 *
 * @param  {string} response Body of the answer
 * @return {string}          The same body
 * @throws {Error}           When the session has expired
 */
window.saturne.session.refuseLoginPage = function(response) {
  if (window.saturne.session.isLoginPage(response)) {
    window.saturne.session.showExpired();
    throw new Error('Session expired');
  }

  return response;
};

/**
 * Release the loaders of the page and show the message of the expired session, only once at a time
 *
 * @since   23.17.0
 * @version 23.17.0
 *
 * @return {void}
 */
window.saturne.session.showExpired = function() {
  const message = window.saturne.config && window.saturne.config.sessionExpired;

  $('.wpeo-loader').each(function() {
    window.saturne.loader.remove($(this));
  });

  if (message && typeof $.jnotify === 'function' && !$('.saturne-session-expired').length) {
    $.jnotify('<span class="saturne-session-expired">' + message + '</span>', 'error', true);
  }
};
