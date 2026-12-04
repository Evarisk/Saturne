/* Copyright (C) 2022-2025 EVARISK <technique@evarisk.com>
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
 *
 * Library javascript to enable Browser notifications
 */

/**
 * \file    js/modules/menu.js
 * \ingroup saturne
 * \brief   JavaScript menu file
 */


/**
 * Init menu JS
 *
 * @since   1.0.0
 * @version 22.0.0
 */
window.saturne.menu = {};

/**
 * Length of the reduce/enlarge transition, in ms: the width, the pictos, the labels and the search box move together
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @type {number}
 */
window.saturne.menu.duration = 250;

/**
 * Easing of the reduce/enlarge transition: control points of a cubic Bézier curve, played by CSS (cubic-bezier()) and
 * by ease() for the width of the column
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @type {number[]}
 */
window.saturne.menu.curve = [0.4, 0, 0.2, 1];

/**
 * Easing of the reduce/enlarge transition, as CSS
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {string}
 */
window.saturne.menu.easing = function easing() {
  return 'cubic-bezier(' + window.saturne.menu.curve.join(', ') + ')';
};

/**
 * Progress of the transition once eased, the same as the CSS transitions
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {number} progress Elapsed share of the transition, from 0 to 1
 * @return {number}          Eased progress
 */
window.saturne.menu.ease = function ease(progress) {
  const [x1, y1, x2, y2] = window.saturne.menu.curve;
  const bezier           = (t, p1, p2) => 3 * p1 * t * (1 - t) ** 2 + 3 * p2 * t ** 2 * (1 - t) + t ** 3;
  let low                = 0;
  let high               = 1;
  let t                  = progress;

  // x(t) only grows: bisection for the t whose x is the elapsed share
  for (let i = 0; i < 20; i++) {
    t = (low + high) / 2;
    if (bezier(t, x1, x2) < progress) {
      low = t;
    } else {
      high = t;
    }
  }

  return bezier(t, y1, y2);
};

/**
 * Menu init
 *
 * @since   1.0.0
 * @version 22.0.0
 *
 * @return {void}
 */
window.saturne.menu.init = function init() {
  window.saturne.menu.event();
  window.saturne.menu.setMenu();
};

/**
 * Menu event initialization. Binds all necessary event listeners
 *
 * @since   1.0.0
 * @version 22.0.0
 *
 * @return {void}
 */
window.saturne.menu.event = function initializeEvents() {};

/**
 * Whether the user left the menu reduced (stored for every module menu)
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {boolean}
 */
window.saturne.menu.isStoredReduced = function isStoredReduced() {
  try {
    return window.localStorage.getItem('maximized') === 'false';
  } catch (error) {
    // Storage refused by the browser: the menu stays large
    return false;
  }
};

/**
 * Rules of the reduced menu and of its transition
 *
 * They travel with this file and not in saturne.min.css: menu.js is loaded on every page (module_parts), including
 * the core pages a module menu leads to (tags…), where saturne.min.css is not.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {string} CSS
 */
window.saturne.menu.css = function css() {
  // Only on the pages whose left menu carries the button (class set by ActionsSaturne::addHtmlHeader, checked again by
  // setMenu); the doubled id outranks the module themes (body#mainbody.saturne-theme …) whatever their load order
  const page     = 'html.saturne-menu-collapsible';
  // Reduced: until setMenu runs, the state stored by the last page (class of <html>, set in the <head>); then the
  // class of #id-left, the only one toggled: a class change on <html> restyles the whole page (~50 ms on a list of
  // 45 000 elements), one on #id-left its menu alone
  const reduced  = rest => `${page}.saturne-menu-reduced #id-left#id-left:not(.saturne-menu-ready) div.vmenu${rest}, ${page} #id-left#id-left.saturne-menu-reduced div.vmenu${rest}`;
  const measured = page + ' #id-left#id-left.saturne-menu-reduced.saturne-menu-measured div.vmenu';
  const moving   = page + ' #id-left#id-left.saturne-menu-moving div.vmenu';
  const leaving  = page + ' #id-left#id-left.saturne-menu-reduced.saturne-menu-moving div.vmenu';
  const entries  = ':is(a.vmenu, span.vmenu, span.vmenudisabled, a.vsmenu, span.vsmenu, span.vsmenudisabled, a.help)';
  const motion   = window.saturne.menu.duration + 'ms ' + window.saturne.menu.easing();

  return `
    /* Reduced: a 30px column that clips the entries; their labels stay on one line and are pushed out of it by the
       picto margin, so nothing wraps nor jumps */
    ${reduced('')} { width: 30px; margin-left: 10px; margin-right: 0; overflow: hidden; }
    ${reduced(' .blockvmenu')} { margin-left: 0; margin-right: 0; padding-left: 0; padding-right: 0; }
    ${reduced(' ' + entries)} { width: 26px; margin-left: 0 !important; margin-right: 0; padding-left: 4px; padding-right: 0; }
    ${reduced(' ' + entries + ' .pictofixedwidth')} { margin-right: 16px; padding-right: 0 !important; text-align: center; }
    ${reduced(' .saturne-menu-label')} { opacity: 0; }
    /* Chevron pointing right (fa-chevron-circle-right), from the first paint */
    ${reduced(' .saturne-toggle-menu::before')} { content: "\\f138"; }
    ${reduced(' .blockvmenusearch')} {
      height: 0; margin-top: 0; margin-bottom: 0; padding-top: 0; padding-bottom: 0;
      opacity: 0; overflow: hidden; visibility: hidden;
    }

    /* Same place, but reached by a shift that can be animated, the menu large keeping its pictos on the left of their
       box (measureGlyphs) */
    ${measured} ${entries} .pictofixedwidth:not(img) { text-align: start; transform: translateX(var(--saturne-menu-glyph-shift, 0px)); }

    /* Transitions only while the button moves the menu (setReduced), never when a page draws it. The column itself
       (width, margins) is moved by resizeColumn() */
    ${moving} { overflow: hidden; }
    @media (prefers-reduced-motion: no-preference) {
      ${moving} .blockvmenu { transition: margin ${motion}, padding ${motion}; }
      /* Without the colour fade of the theme hover: the column slides under the mouse, the hover jumps from entry to
         entry and each fade doubled the time of a frame on a list of 45 000 elements */
      ${moving} ${entries} { transition: width ${motion}, margin ${motion}, padding ${motion}; }
      ${moving} .pictofixedwidth { transition: margin ${motion}, padding ${motion}, transform ${motion}; }
      /* Labels: fade in once the column has started to open, fade out straight away */
      ${moving} .saturne-menu-label { transition: opacity 150ms ease 100ms; }
      ${leaving} .saturne-menu-label { transition: opacity 120ms ease; }
    }
  `;
};

/**
 * Apply the stored state before the page is drawn
 *
 * Run as soon as this file loads, in the <head>: with the class that ActionsSaturne::addHtmlHeader sets on the pages
 * whose menu has the button, a reduced menu is drawn reduced at once instead of being drawn large then shrunk.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.menu.applyStoredState = function applyStoredState() {
  document.documentElement.classList.toggle('saturne-menu-reduced', window.saturne.menu.isStoredReduced());

  // saturne.min.js bundles this file again
  if (document.getElementById('saturne-menu-style')) {
    return;
  }

  const style       = document.createElement('style');
  style.id          = 'saturne-menu-style';
  style.textContent = window.saturne.menu.css();
  (document.head || document.documentElement).appendChild(style);
};

/**
 * Shift that centres each picto in its box in the reduced menu
 *
 * The menu large keeps the glyphs on the left of their 22px box, the reduced menu centres them: text-align cannot be
 * animated, so the glyphs move by a translation instead, measured here once the icon font is there.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} menuLeft Left menu
 * @return {void}
 */
window.saturne.menu.measureGlyphs = function measureGlyphs(menuLeft) {
  // A menu still hidden has no size: the pictos stay centred by text-align, the transition just less smooth for them
  if (!menuLeft.is(':visible')) {
    return;
  }

  const pictos = menuLeft.find('.pictofixedwidth').not('img').get();
  const boxes  = pictos.map(picto => parseFloat(window.getComputedStyle(picto).width));
  const styles = pictos.map(picto => picto.getAttribute('style'));

  // Glyph alone: box shrunk to its content, without the paddings some modules print inline
  pictos.forEach(picto => {
    picto.style.setProperty('width', 'auto', 'important');
    picto.style.setProperty('padding', '0', 'important');
  });
  const glyphs = pictos.map(picto => picto.getBoundingClientRect().width);

  pictos.forEach((picto, index) => {
    if (styles[index] === null) {
      picto.removeAttribute('style');
    } else {
      picto.setAttribute('style', styles[index]);
    }
    picto.style.setProperty('--saturne-menu-glyph-shift', ((boxes[index] - glyphs[index]) / 2) + 'px');
  });

  // Same place as text-align: center, so nothing moves when the class lands
  menuLeft.closest('#id-left').addClass('saturne-menu-measured');
};

/**
 * Current geometry of the search box, as keyframe
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {HTMLElement} searchBox Search box of the menu
 * @return {Object}                Keyframe
 */
window.saturne.menu.searchBoxFrame = function searchBoxFrame(searchBox) {
  const style = window.getComputedStyle(searchBox);

  return {
    height: style.height,
    marginTop: style.marginTop,
    marginBottom: style.marginBottom,
    paddingTop: style.paddingTop,
    paddingBottom: style.paddingBottom,
    opacity: style.opacity,
    visibility: style.visibility
  };
};

/**
 * Whether the transition is played
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {HTMLElement} element Element to animate
 * @return {boolean}
 */
window.saturne.menu.isAnimated = function isAnimated(element) {
  const reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  return typeof element.animate === 'function' && !reducedMotion;
};

/**
 * Current width and margins of the column, in px
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {HTMLElement} column Column of the menu (div.vmenu)
 * @return {Object}             Width, left and right margins
 */
window.saturne.menu.columnFrame = function columnFrame(column) {
  const style = window.getComputedStyle(column);

  return { width: parseFloat(style.width), marginLeft: parseFloat(style.marginLeft), marginRight: parseFloat(style.marginRight) };
};

/**
 * Stop moving the column, and give it back to the stylesheet
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {HTMLElement} column Column of the menu (div.vmenu)
 * @return {void}
 */
window.saturne.menu.releaseColumn = function releaseColumn(column) {
  cancelAnimationFrame(window.saturne.menu.columnFrameId);
  ['width', 'marginLeft', 'marginRight'].forEach(property => {
    column.style[property] = '';
  });
};

/**
 * Move the column from one geometry to the other, frame by frame
 *
 * Written from requestAnimationFrame, as the former jQuery animation was, and not by a CSS transition: Chrome moves
 * CSS transitions on before it looks for what is under the mouse, so with the mouse left on the button every frame laid
 * out the whole page twice (frames twice as long on a list of 45 000 elements).
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {HTMLElement} column Column of the menu (div.vmenu)
 * @param  {Object}      from   Geometry to start from (columnFrame)
 * @param  {Object}      to     Geometry to reach (columnFrame)
 * @return {void}
 */
window.saturne.menu.resizeColumn = function resizeColumn(column, from, to) {
  const apply = progress => Object.keys(to).forEach(property => {
    column.style[property] = (from[property] + (to[property] - from[property]) * window.saturne.menu.ease(progress)) + 'px';
  });
  let start = null;

  const step = now => {
    // Started on the first frame, as the CSS transitions of the entries
    start = start ?? now;
    const progress = Math.min((now - start) / window.saturne.menu.duration, 1);
    if (progress < 1) {
      apply(progress);
      window.saturne.menu.columnFrameId = requestAnimationFrame(step);
    } else {
      window.saturne.menu.releaseColumn(column);
    }
  };

  apply(0);
  window.saturne.menu.columnFrameId = requestAnimationFrame(step);
};

/**
 * Reduce or enlarge the menu
 *
 * The column moves frame by frame (resizeColumn), the pictos and the labels by CSS transitions, the search box, whose
 * height is auto, through the Web Animations API: same length and easing for all.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {boolean} reduced True to reduce the menu
 * @return {void}
 */
window.saturne.menu.setReduced = function setReduced(reduced) {
  const leftMenu   = document.getElementById('id-left');
  const column     = leftMenu.querySelector('div.vmenu');
  const searchBox  = column.querySelector('.blockvmenusearch');
  const fromColumn = window.saturne.menu.columnFrame(column);
  const fromSearch = searchBox ? window.saturne.menu.searchBoxFrame(searchBox) : null;

  // A click during the transition starts again from where the menu is
  window.saturne.menu.releaseColumn(column);

  // Clip the menu while it moves: the labels fading in would spill over the page while the column opens
  leftMenu.classList.add('saturne-menu-moving');
  leftMenu.classList.toggle('saturne-menu-reduced', reduced);
  clearTimeout(window.saturne.menu.movingTimer);
  window.saturne.menu.movingTimer = setTimeout(() => leftMenu.classList.remove('saturne-menu-moving'), window.saturne.menu.duration + 50);

  if (window.saturne.menu.isAnimated(column)) {
    window.saturne.menu.resizeColumn(column, fromColumn, window.saturne.menu.columnFrame(column));
    if (searchBox) {
      searchBox.getAnimations().forEach(animation => animation.cancel());
      searchBox.animate([fromSearch, window.saturne.menu.searchBoxFrame(searchBox)], { duration: window.saturne.menu.duration, easing: window.saturne.menu.easing() });
    }
  }

  window.saturne.menu.setToggleTitle(reduced);

  try {
    window.localStorage.setItem('maximized', reduced ? 'false' : 'true');
  } catch (error) {
    // Storage refused by the browser: the state lasts until the next page
  }
};

/**
 * Title of the button, after the state of the menu
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {boolean} reduced True if the menu is reduced
 * @return {void}
 */
window.saturne.menu.setToggleTitle = function setToggleTitle(reduced) {
  $('#id-left .saturne-toggle-menu').attr('title', reduced ? 'Agrandir le menu' : 'Réduire le menu');
};

/**
 * Action set menu
 *
 * @since   8.5.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.menu.setMenu = function setMenu() {
  const menuLeft        = $('#id-left div.vmenu');
  const minimizeElement = menuLeft.find('.saturne-toggle-menu');

  // Set from the server before the page was drawn (ActionsSaturne::addHtmlHeader): follow the menu actually printed
  document.documentElement.classList.toggle('saturne-menu-collapsible', minimizeElement.length > 0);

  // If there is no minimize element, exit
  if (minimizeElement.length === 0) {
    return;
  }

  // Labels in their own span, so that they fade out instead of vanishing (the pictos stay)
  menuLeft.find('a.vmenu, span.vmenu, span.vmenudisabled, a.vsmenu, span.vsmenu, span.vsmenudisabled, a.help').contents().filter(function () {
    return this.nodeType === 3 && this.nodeValue.trim() !== '';
  }).wrap('<span class="saturne-menu-label"></span>');

  minimizeElement.closest('.blockvmenulast').css('cursor', 'pointer');

  // From now on the state lives on #id-left (see css()): same rules as the class of <html> set in the <head>, so
  // nothing moves
  const reduced = window.saturne.menu.isStoredReduced();
  menuLeft.closest('#id-left').toggleClass('saturne-menu-reduced', reduced).addClass('saturne-menu-ready');
  window.saturne.menu.setToggleTitle(reduced);

  // Digirisk (GP/UT tree) and DigiQuali (sheet tree) hide the whole menu while their page loads, so that the
  // full menu never shows before it is reduced: show it again, or it stays hidden (#2069). DigiQuali hides it from a
  // ready handler of its own, queued after this one (jQuery 3 runs each of them in its own task): show it after.
  // The glyphs are measured once shown, with the icon font and not its fallback
  setTimeout(() => {
    $('#id-left').css('display', '');
    (document.fonts ? document.fonts.ready : Promise.resolve()).then(() => window.saturne.menu.measureGlyphs(menuLeft));
  });

  // Toggle au clic
  $('#id-left').off('click', '.blockvmenulast').on('click', '.blockvmenulast', function () {
    window.saturne.menu.setReduced(!document.getElementById('id-left').classList.contains('saturne-menu-reduced'));
  });
};

window.saturne.menu.applyStoredState();
