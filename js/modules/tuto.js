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
 *
 * Library javascript to play the tutorial animations of the modules
 */

/**
 * \file    js/modules/tuto.js
 * \ingroup saturne
 * \brief   JavaScript tuto file for module Saturne
 */

/**
 * Init tuto JS
 *
 * The thumbnails (saturne_tuto_media()) and the help buttons (saturne_tuto_button()) carry the paths of
 * their picture and of their animation. A click opens a viewer above the page: the animation plays muted,
 * in a loop, or the picture shows full size when there is no animation.
 *
 * @since   23.14.0
 * @version 23.14.0
 */
window.saturne.tuto = {};

/**
 * Tuto init
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.tuto.init = function() {
  window.saturne.tuto.event();
};

/**
 * Tuto event
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.tuto.event = function() {
  $(document).on('click', '.saturne-tuto, .saturne-tuto-button', window.saturne.tuto.open);
  $(document).on('keydown', '.saturne-tuto, .saturne-tuto-button', function(event) {
    if (event.key === 'Enter' || event.key === ' ') {
      event.preventDefault();
      window.saturne.tuto.open.call(this, event);
    }
  });
  $(document).on('click', '.saturne-tuto-viewer', function(event) {
    // A click on the animation itself keeps the viewer open: the video controls stay usable
    if ($(event.target).closest('.saturne-tuto-viewer__media').length === 0) {
      window.saturne.tuto.close();
    }
  });
  $(document).on('keydown', function(event) {
    if (event.key === 'Escape') {
      window.saturne.tuto.close();
    }
  });
};

/**
 * Open the viewer on the animation, or on the picture, of the clicked element
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Event} event Click or key event
 * @return {void}
 */
window.saturne.tuto.open = function(event) {
  const trigger = $(this);
  const video   = trigger.attr('data-video');
  const image   = trigger.attr('data-image');
  if (!video && !image) {
    return;
  }
  event.preventDefault();
  event.stopPropagation();

  let viewer = $('.saturne-tuto-viewer');
  if (viewer.length === 0) {
    viewer = $('<div class="saturne-tuto-viewer" role="dialog" aria-modal="true"><span class="saturne-tuto-viewer__close"><i class="fas fa-times"></i></span><div class="saturne-tuto-viewer__media"></div></div>');
    $('body').append(viewer);
  }

  const media = viewer.find('.saturne-tuto-viewer__media').empty();
  if (video) {
    // Muted is mandatory for autoplay; playsinline keeps the animation in the page on phones
    const element = $('<video autoplay muted loop playsinline controls></video>');
    element.attr('src', video);
    if (image) {
      element.attr('poster', image);
    }
    media.append(element);
  } else {
    const element = $('<img alt="">');
    element.attr('src', image);
    element.attr('alt', trigger.find('img').attr('alt') || '');
    media.append(element);
  }

  viewer.addClass('is-open');
};

/**
 * Close the viewer and stop the animation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.tuto.close = function() {
  const viewer = $('.saturne-tuto-viewer.is-open');
  if (viewer.length === 0) {
    return;
  }
  // Emptying the viewer stops the download of the video, pause() alone would keep it buffering
  viewer.find('video').each(function() {
    this.pause();
  });
  viewer.removeClass('is-open').find('.saturne-tuto-viewer__media').empty();
};
