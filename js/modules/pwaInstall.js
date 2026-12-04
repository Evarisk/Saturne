/* Copyright (C) 2026 EVARISK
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
 * \file    js/modules/pwaInstall.js
 * \ingroup saturne
 * \brief   "Install the application" banner of the module PWAs (core/tpl/frontend/saturne_pwa_install.tpl.php).
 *          Chromium browsers (Android Chrome, Edge, Samsung Internet, desktop Chrome/Edge) hand over
 *          their install prompt through the beforeinstallprompt event: the button opens it directly.
 *          Elsewhere (iPhone, Firefox) no API exists, the button opens a step by step help instead.
 */

/**
 * Init pwaInstall JS
 *
 * @since   23.12.0
 * @version 23.12.0
 */
window.saturne.pwaInstall = {};

/**
 * Install prompt kept from the beforeinstallprompt event, null while the browser offers none
 *
 * @since   23.12.0
 * @version 23.12.0
 */
window.saturne.pwaInstall.deferredPrompt = null;

// Listened at script load, not in init(): the browser may fire it before the DOM is ready
$(window).on('beforeinstallprompt', function(event) {
  window.saturne.pwaInstall.deferredPrompt = event.originalEvent;
  // The banner replaces the browser's own install banner, only on the screens offering it
  if ($('.saturne-pwa-install').length) {
    event.preventDefault();
  }
});

$(window).on('appinstalled', function() {
  window.saturne.pwaInstall.deferredPrompt = null;
  $('.saturne-pwa-install').removeClass('is-visible');
});

/**
 * PwaInstall init
 *
 * @since   23.12.0
 * @version 23.12.0
 *
 * @return {void}
 */
window.saturne.pwaInstall.init = function() {
  window.saturne.pwaInstall.event();

  if ($('.saturne-pwa-install').length && !window.saturne.pwaInstall.isStandalone() && !window.saturne.pwaInstall.isDismissed()) {
    $('.saturne-pwa-install').addClass('is-visible');
  }
};

/**
 * PwaInstall event
 *
 * @since   23.12.0
 * @version 23.12.0
 *
 * @return {void}
 */
window.saturne.pwaInstall.event = function() {
  $(document).on('click', '[data-action="saturne-pwa-install"]', window.saturne.pwaInstall.install);
  $(document).on('click', '[data-action="saturne-pwa-install-dismiss"]', window.saturne.pwaInstall.dismiss);
  $(document).on('click', '[data-action="saturne-pwa-install-help-close"]', window.saturne.pwaInstall.closeHelp);
};

/**
 * Whether the page already runs as the installed application
 *
 * @since   23.12.0
 * @version 23.12.0
 *
 * @return {boolean}
 */
window.saturne.pwaInstall.isStandalone = function() {
  // display_override of the manifests asks for window-controls-overlay, granted by desktop browsers
  return ['standalone', 'window-controls-overlay', 'fullscreen', 'minimal-ui'].some(function(mode) {
    return window.matchMedia('(display-mode: ' + mode + ')').matches;
  }) || window.navigator.standalone === true;
};

/**
 * Whether the device runs iOS, where every browser relies on Safari's "Add to Home Screen"
 *
 * @since   23.12.0
 * @version 23.12.0
 *
 * @return {boolean}
 */
window.saturne.pwaInstall.isIos = function() {
  // iPadOS reports itself as a Mac: only its touch screen tells it apart
  return /iphone|ipad|ipod/i.test(window.navigator.userAgent) || (/macintosh/i.test(window.navigator.userAgent) && window.navigator.maxTouchPoints > 1);
};

/**
 * Session storage key remembering the banner of this module was closed
 *
 * @since   23.12.0
 * @version 23.12.0
 *
 * @return {string}
 */
window.saturne.pwaInstall.dismissKey = function() {
  return 'saturne-pwa-install-dismissed-' + $('.saturne-pwa-install').data('module');
};

/**
 * Whether the banner was closed during this browsing session
 *
 * @since   23.12.0
 * @version 23.12.0
 *
 * @return {boolean}
 */
window.saturne.pwaInstall.isDismissed = function() {
  try {
    return window.sessionStorage.getItem(window.saturne.pwaInstall.dismissKey()) === '1';
  } catch (error) {
    return false;
  }
};

/**
 * Open the browser install prompt, or the help when the browser offers none
 *
 * @since   23.12.0
 * @version 23.12.0
 *
 * @param  {Event} event Click event
 * @return {void}
 */
window.saturne.pwaInstall.install = function(event) {
  event.preventDefault();

  let deferredPrompt = window.saturne.pwaInstall.deferredPrompt;
  if (!deferredPrompt) {
    window.saturne.pwaInstall.openHelp();
    return;
  }

  // A prompt opens only once: after a refusal, the browser fires a new event when it allows another one
  window.saturne.pwaInstall.deferredPrompt = null;
  deferredPrompt.prompt();
  deferredPrompt.userChoice.then(function(choice) {
    if (choice.outcome === 'accepted') {
      $('.saturne-pwa-install').removeClass('is-visible');
    }
  });
};

/**
 * Hide the banner until the end of the browsing session
 *
 * @since   23.12.0
 * @version 23.12.0
 *
 * @param  {Event} event Click event
 * @return {void}
 */
window.saturne.pwaInstall.dismiss = function(event) {
  event.preventDefault();
  $('.saturne-pwa-install').removeClass('is-visible');
  try {
    window.sessionStorage.setItem(window.saturne.pwaInstall.dismissKey(), '1');
  } catch (error) {
    // Storage refused (private browsing): the banner simply comes back on the next page
  }
};

/**
 * Open the step by step help matching the device
 *
 * @since   23.12.0
 * @version 23.12.0
 *
 * @return {void}
 */
window.saturne.pwaInstall.openHelp = function() {
  $('.saturne-pwa-install-help').attr('data-platform', window.saturne.pwaInstall.isIos() ? 'ios' : 'other').addClass('is-open');
  $('.saturne-pwa-install-overlay').addClass('is-open');
};

/**
 * Close the help
 *
 * @since   23.12.0
 * @version 23.12.0
 *
 * @param  {Event} event Click event
 * @return {void}
 */
window.saturne.pwaInstall.closeHelp = function(event) {
  event.preventDefault();
  $('.saturne-pwa-install-help, .saturne-pwa-install-overlay').removeClass('is-open');
};
