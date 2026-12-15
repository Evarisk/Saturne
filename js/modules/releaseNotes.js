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
 * \file    js/modules/releaseNotes.js
 * \ingroup saturne
 * \brief   Release notes of a module, in the modal of its index (core/tpl/modal/modal_release_notes.tpl.php).
 *
 * Nothing is asked to GitHub before the modal opens: the list of the releases then comes from
 * core/ajax/release_notes.php (action=list, filtered there by the words searched), the notes of each release
 * when it is selected (action=get), kept for the rest of the visit. The year and the month filter the list in the
 * page. The list goes from the most recent release down: "Previous version" goes down it, "Next version" up.
 * Both calls carry the token of the modal: from Dolibarr 24, main.inc.php refuses any action without one, reads included.
 */

/**
 * Init releaseNotes JS
 *
 * @since   23.14.0
 * @version 23.14.0
 */
window.saturne.releaseNotes = {};

/**
 * State of the modal
 *
 * @type {Object}
 */
window.saturne.releaseNotes.state = {
  releases: [],
  answer: null,
  loaded: false,
  selected: '',
  notes: {},
  pending: {},
  search: '',
  listRequest: null,
  searchTimer: null
};

/**
 * Release notes init
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.releaseNotes.init = function() {
  window.saturne.releaseNotes.event();
};

/**
 * Release notes events
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.releaseNotes.event = function() {
  const releaseNotes = window.saturne.releaseNotes;

  $(document).on('click', '.saturne-release-notes-open', releaseNotes.open);
  $(document).on('input', '.saturne-release-notes__search-input', releaseNotes.searchChanged);
  $(document).on('change', '.saturne-release-notes__year, .saturne-release-notes__month', releaseNotes.renderList);
  $(document).on('click', '.saturne-release-notes__reset', releaseNotes.resetFilters);
  $(document).on('click', '.saturne-release-notes__item', releaseNotes.itemClicked);
  $(document).on('click', '.saturne-release-notes__previous', function() {
    releaseNotes.step(1);
  });
  $(document).on('click', '.saturne-release-notes__next', function() {
    releaseNotes.step(-1);
  });
  $(document).on('keydown', releaseNotes.keyPressed);
};

/**
 * The modal of the page
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {jQuery}
 */
window.saturne.releaseNotes.modal = function() {
  return $('.wpeo-modal.saturne-release-notes').first();
};

/**
 * A text of the modal, its %s replaced in order by the values
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {string}   key    Key of the data-trans-* attribute
 * @param  {Array<*>} values Values
 * @return {string}
 */
window.saturne.releaseNotes.trans = function(key, values) {
  let text = window.saturne.releaseNotes.modal().attr('data-trans-' + key) || '';
  (values || []).forEach(function(value) {
    text = text.replace('%s', value);
  });
  return text;
};

/**
 * Open the modal, on the installed version the first time
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Event} event Click
 * @return {void}
 */
window.saturne.releaseNotes.open = function(event) {
  const releaseNotes = window.saturne.releaseNotes;
  const $modal       = releaseNotes.modal();

  event.preventDefault();
  if (!$modal.length) {
    return;
  }

  $modal.addClass('modal-active');
  if (!releaseNotes.state.loaded) {
    releaseNotes.loadList();
  }
};

/**
 * Close the modal
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.releaseNotes.close = function() {
  window.saturne.releaseNotes.modal().removeClass('modal-active');
};

/**
 * Ask the server for the releases holding the words searched
 *
 * @since   23.14.0
 * @version 23.16.1
 *
 * @return {void}
 */
window.saturne.releaseNotes.loadList = function() {
  const releaseNotes = window.saturne.releaseNotes;
  const state        = releaseNotes.state;
  const $modal       = releaseNotes.modal();

  if (state.listRequest) {
    state.listRequest.abort();
  }

  $modal.addClass('saturne-release-notes--loading-list');
  state.listRequest = $.ajax({
    url: $modal.attr('data-url'),
    data: {action: 'list', token: $modal.attr('data-token'), module: $modal.attr('data-module'), search: state.search},
    dataType: 'json'
  }).done(function(answer) {
    const first = !state.loaded;

    state.releases = answer.releases || [];
    state.loaded   = true;
    if (first) {
      state.answer = answer;
      releaseNotes.fillYears();
      releaseNotes.renderSummary();
    }
    releaseNotes.renderList(first);
  }).fail(function(xhr, status) {
    if (status !== 'abort') {
      releaseNotes.showError(xhr);
    }
  }).always(function() {
    $modal.removeClass('saturne-release-notes--loading-list');
  });
};

/**
 * Years of the releases, the most recent first, in the year filter
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.releaseNotes.fillYears = function() {
  const $select = window.saturne.releaseNotes.modal().find('.saturne-release-notes__year');
  const years   = [];

  window.saturne.releaseNotes.state.releases.forEach(function(release) {
    const year = window.saturne.releaseNotes.dateOf(release).getFullYear();
    if (!isNaN(year) && years.indexOf(year) === -1) {
      years.push(year);
    }
  });

  $select.find('option:not([value=""])').remove();
  years.sort((a, b) => b - a).forEach(function(year) {
    $('<option>').val(year).text(year).appendTo($select);
  });
};

/**
 * Line under the title: how many versions came out after the installed one, and the age of the list when GitHub did
 * not answer
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.releaseNotes.renderSummary = function() {
  const releaseNotes = window.saturne.releaseNotes;
  const answer       = releaseNotes.state.answer;
  const newer        = releaseNotes.state.releases.filter(release => release.newer).length;
  const $summary     = releaseNotes.modal().find('.saturne-release-notes__summary').empty();

  if (newer > 0) {
    $('<span class="saturne-release-notes__pill saturne-release-notes__pill--newer">').text(releaseNotes.trans('newer-count', [newer])).appendTo($summary);
  } else if (releaseNotes.state.releases.some(release => release.installed)) {
    $('<span class="saturne-release-notes__pill saturne-release-notes__pill--installed">').text(releaseNotes.trans('up-to-date')).appendTo($summary);
  }
  if (answer.stale) {
    $('<span class="saturne-release-notes__pill saturne-release-notes__pill--stale">').text(releaseNotes.trans('stale', [answer.fetchedAt])).appendTo($summary);
  }
};

/**
 * Date of a release
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object} release Release
 * @return {Date}
 */
window.saturne.releaseNotes.dateOf = function(release) {
  return new Date(release.date);
};

/**
 * A date written in the language of the user
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Date}   date    Date
 * @param  {Object} options Options of toLocaleDateString
 * @return {string}
 */
window.saturne.releaseNotes.formatDate = function(date, options) {
  if (isNaN(date.getTime())) {
    return '';
  }
  try {
    return date.toLocaleDateString(window.saturne.releaseNotes.modal().attr('data-locale'), options);
  } catch (error) {
    return date.toLocaleDateString(undefined, options);
  }
};

/**
 * Releases of the year and of the month chosen
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {Object[]}
 */
window.saturne.releaseNotes.visible = function() {
  const $modal = window.saturne.releaseNotes.modal();
  const year   = parseInt($modal.find('.saturne-release-notes__year').val(), 10);
  const month  = parseInt($modal.find('.saturne-release-notes__month').val(), 10);

  return window.saturne.releaseNotes.state.releases.filter(function(release) {
    const date = window.saturne.releaseNotes.dateOf(release);
    return (isNaN(year) || date.getFullYear() === year) && (isNaN(month) || date.getMonth() + 1 === month);
  });
};

/**
 * List of the releases shown, grouped by year; the release selected stays when it is still there, else the first
 * one is selected (the installed version on opening)
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {boolean} opening Whether the modal just got the list
 * @return {void}
 */
window.saturne.releaseNotes.renderList = function(opening) {
  const releaseNotes = window.saturne.releaseNotes;
  const state        = releaseNotes.state;
  const $modal       = releaseNotes.modal();
  const $list        = $modal.find('.saturne-release-notes__list').empty();
  const visible      = releaseNotes.visible();
  let year           = null;

  $modal.find('.saturne-release-notes__message').prop('hidden', true);
  visible.forEach(function(release) {
    const releaseYear = releaseNotes.dateOf(release).getFullYear();
    if (releaseYear !== year) {
      year = releaseYear;
      $('<li class="saturne-release-notes__group" role="presentation">').text(isNaN(year) ? '' : year).appendTo($list);
    }
    $list.append(releaseNotes.renderItem(release));
  });

  releaseNotes.renderCount(visible.length);
  if (visible.length === 0) {
    $('<li class="saturne-release-notes__empty" role="presentation">').text(releaseNotes.trans('empty')).appendTo($list);
    releaseNotes.clearDetail();
    return;
  }

  const installed = visible.find(release => release.installed);
  const kept      = visible.find(release => release.tag === state.selected);
  const target    = opening === true && installed ? installed : (kept || visible[0]);
  releaseNotes.select(target.tag);
};

/**
 * One release of the list
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object} release Release
 * @return {jQuery}
 */
window.saturne.releaseNotes.renderItem = function(release) {
  const releaseNotes = window.saturne.releaseNotes;
  const $item        = $('<li class="saturne-release-notes__item" role="option" tabindex="-1">').attr('data-tag', release.tag);
  const $line        = $('<span class="saturne-release-notes__item-line">').appendTo($item);

  $('<strong class="saturne-release-notes__item-tag">').text(release.tag).appendTo($line);
  $line.append(releaseNotes.renderBadges(release));
  $('<span class="saturne-release-notes__item-date">').text(releaseNotes.formatDate(releaseNotes.dateOf(release), {day: 'numeric', month: 'short'})).appendTo($line);
  if (release.title) {
    $('<span class="saturne-release-notes__item-title">').text(release.title).appendTo($item);
  }

  return $item;
};

/**
 * Badges of a release: installed, available, pre-release
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object} release Release
 * @return {jQuery[]}
 */
window.saturne.releaseNotes.renderBadges = function(release) {
  const badges = [];

  ['installed', 'newer', 'prerelease'].forEach(function(kind) {
    if (release[kind]) {
      badges.push($('<span class="saturne-release-notes__pill">').addClass('saturne-release-notes__pill--' + kind).text(window.saturne.releaseNotes.trans(kind)));
    }
  });

  return badges;
};

/**
 * Number of releases shown, and the button clearing the filters when one is set
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {number} count Releases shown
 * @return {void}
 */
window.saturne.releaseNotes.renderCount = function(count) {
  const releaseNotes = window.saturne.releaseNotes;
  const $modal       = releaseNotes.modal();
  const filtered     = releaseNotes.state.search !== '' || $modal.find('.saturne-release-notes__year').val() !== '' || $modal.find('.saturne-release-notes__month').val() !== '';
  let text           = releaseNotes.trans('count', [count]);

  if (count === 0) {
    text = releaseNotes.trans('count-none');
  } else if (count === 1) {
    text = releaseNotes.trans('count-one');
  }

  $modal.find('.saturne-release-notes__count').text(text);
  $modal.find('.saturne-release-notes__reset').prop('hidden', !filtered);
};

/**
 * Select a release: marked in the list, its notes shown
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {string} tag Tag of the release
 * @return {void}
 */
window.saturne.releaseNotes.select = function(tag) {
  const releaseNotes = window.saturne.releaseNotes;
  const $modal       = releaseNotes.modal();

  releaseNotes.state.selected = tag;
  $modal.find('.saturne-release-notes__item').each(function() {
    const selected = $(this).attr('data-tag') === tag;
    $(this).toggleClass('saturne-release-notes__item--selected', selected).attr('aria-selected', selected ? 'true' : 'false');
    if (selected && this.scrollIntoView) {
      this.scrollIntoView({block: 'nearest'});
    }
  });

  releaseNotes.renderNavigation();
  releaseNotes.loadNotes(tag);
};

/**
 * Previous and next buttons, with the version each one leads to
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.releaseNotes.renderNavigation = function() {
  const releaseNotes = window.saturne.releaseNotes;
  const $modal       = releaseNotes.modal();
  const visible      = releaseNotes.visible();
  const index        = visible.findIndex(release => release.tag === releaseNotes.state.selected);
  const buttons      = {previous: visible[index + 1], next: index > 0 ? visible[index - 1] : undefined};

  Object.keys(buttons).forEach(function(direction) {
    const $button = $modal.find('.saturne-release-notes__' + direction);
    $button.prop('disabled', index === -1 || !buttons[direction]);
    $button.find('.saturne-release-notes__nav-tag').text(index !== -1 && buttons[direction] ? buttons[direction].tag : '');
  });
};

/**
 * Move in the list shown: 1 to an older release, -1 to a more recent one
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {number} offset Offset in the list
 * @return {void}
 */
window.saturne.releaseNotes.step = function(offset) {
  const releaseNotes = window.saturne.releaseNotes;
  const visible      = releaseNotes.visible();
  const index        = visible.findIndex(release => release.tag === releaseNotes.state.selected);
  const target       = visible[index + offset];

  if (index !== -1 && target) {
    releaseNotes.select(target.tag);
  }
};

/**
 * Ask the server for the notes of a release, once: a request still running serves every caller
 *
 * @since   23.14.0
 * @version 23.16.1
 *
 * @param  {string} tag Tag of the release
 * @return {jqXHR}
 */
window.saturne.releaseNotes.fetchNotes = function(tag) {
  const state  = window.saturne.releaseNotes.state;
  const $modal = window.saturne.releaseNotes.modal();

  if (!state.pending[tag]) {
    state.pending[tag] = $.ajax({
      url: $modal.attr('data-url'),
      data: {action: 'get', token: $modal.attr('data-token'), module: $modal.attr('data-module'), tag: tag},
      dataType: 'json'
    }).done(function(release) {
      state.notes[tag] = release;
    }).fail(function() {
      delete state.pending[tag];
    });
  }

  return state.pending[tag];
};

/**
 * Notes of the release selected; the older one is asked meanwhile, "Previous version" then shows it at once
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {string} tag Tag of the release
 * @return {void}
 */
window.saturne.releaseNotes.loadNotes = function(tag) {
  const releaseNotes = window.saturne.releaseNotes;
  const state        = releaseNotes.state;
  const $modal       = releaseNotes.modal();
  const visible      = releaseNotes.visible();
  const older        = visible[visible.findIndex(release => release.tag === tag) + 1];

  if (state.notes[tag]) {
    $modal.removeClass('saturne-release-notes--loading-notes');
    releaseNotes.renderNotes(state.notes[tag]);
  } else {
    $modal.addClass('saturne-release-notes--loading-notes');
    releaseNotes.fetchNotes(tag).done(function(release) {
      if (state.selected === tag) {
        $modal.removeClass('saturne-release-notes--loading-notes');
        releaseNotes.renderNotes(release);
      }
    }).fail(function(xhr) {
      if (state.selected === tag) {
        $modal.removeClass('saturne-release-notes--loading-notes');
        releaseNotes.showError(xhr);
      }
    });
  }

  if (older && !state.notes[older.tag]) {
    releaseNotes.fetchNotes(older.tag);
  }
};

/**
 * Notes of the release selected, the words searched highlighted
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object} release Release, its notes in HTML cleaned by the server
 * @return {void}
 */
window.saturne.releaseNotes.renderNotes = function(release) {
  const releaseNotes = window.saturne.releaseNotes;
  const $modal       = releaseNotes.modal();
  const $head        = $modal.find('.saturne-release-notes__detail-head').prop('hidden', false);
  const $body        = $modal.find('.saturne-release-notes__body');

  $modal.find('.saturne-release-notes__message').prop('hidden', true);
  $head.find('.saturne-release-notes__detail-version').text(release.tag);
  $head.find('.saturne-release-notes__detail-badges').empty().append(releaseNotes.renderBadges(release));
  $head.find('.saturne-release-notes__detail-title').text(release.title || '').prop('hidden', !release.title);
  $head.find('.saturne-release-notes__detail-date').text(releaseNotes.formatDate(releaseNotes.dateOf(release), {weekday: 'long', day: 'numeric', month: 'long', year: 'numeric'}));
  $head.find('.saturne-release-notes__detail-link').attr('href', release.url || '#').prop('hidden', !release.url);

  $body.html(release.html);
  releaseNotes.highlight($body[0], releaseNotes.state.search);
  $modal.find('.saturne-release-notes__detail').scrollTop(0);
};

/**
 * Mark the words searched in the notes shown
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Element} container Notes
 * @param  {string}  search    Words searched
 * @return {void}
 */
window.saturne.releaseNotes.highlight = function(container, search) {
  const words = search.split(/\s+/).filter(word => word.length > 1).map(word => word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&'));
  if (!container || words.length === 0) {
    return;
  }

  // The split keeps the words found at the odd indexes; the test has no g flag, which would carry its position over
  const pattern = new RegExp('(' + words.join('|') + ')', 'i');
  const walker  = document.createTreeWalker(container, NodeFilter.SHOW_TEXT);
  const nodes   = [];
  while (walker.nextNode()) {
    nodes.push(walker.currentNode);
  }

  nodes.filter(node => pattern.test(node.nodeValue)).forEach(function(node) {
    const fragment = document.createDocumentFragment();
    node.nodeValue.split(pattern).forEach(function(part, index) {
      fragment.appendChild(index % 2 === 1 ? $('<mark>').text(part)[0] : document.createTextNode(part));
    });
    node.parentNode.replaceChild(fragment, node);
  });
};

/**
 * Empty the notes, when no release is shown
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.releaseNotes.clearDetail = function() {
  const $modal = window.saturne.releaseNotes.modal();

  window.saturne.releaseNotes.state.selected = '';
  $modal.removeClass('saturne-release-notes--loading-notes');
  $modal.find('.saturne-release-notes__detail-head').prop('hidden', true);
  $modal.find('.saturne-release-notes__body').empty();
  window.saturne.releaseNotes.renderNavigation();
};

/**
 * GitHub did not answer and no list was kept: the message, and the link to the releases on GitHub
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jqXHR} xhr Request
 * @return {void}
 */
window.saturne.releaseNotes.showError = function(xhr) {
  const releaseNotes = window.saturne.releaseNotes;
  const $modal       = releaseNotes.modal();
  const answer       = xhr.responseJSON || {};
  const $message     = $modal.find('.saturne-release-notes__message').prop('hidden', false);

  releaseNotes.clearDetail();
  $message.find('.saturne-release-notes__message-text').text(answer.error || releaseNotes.trans('unreachable'));
  $message.find('.saturne-release-notes__message-link').attr('href', answer.releasesUrl || '#').prop('hidden', !answer.releasesUrl);
};

/**
 * Words typed in the search: the list is asked again once the typing stops
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.releaseNotes.searchChanged = function() {
  const releaseNotes = window.saturne.releaseNotes;
  const search       = $(this).val().trim();

  clearTimeout(releaseNotes.state.searchTimer);
  releaseNotes.state.searchTimer = setTimeout(function() {
    if (search !== releaseNotes.state.search) {
      releaseNotes.state.search = search;
      releaseNotes.loadList();
    }
  }, 300);
};

/**
 * Clear the search, the year and the month
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.releaseNotes.resetFilters = function() {
  const releaseNotes = window.saturne.releaseNotes;
  const $modal       = releaseNotes.modal();
  const searched     = releaseNotes.state.search !== '';

  $modal.find('.saturne-release-notes__search-input').val('');
  $modal.find('.saturne-release-notes__year, .saturne-release-notes__month').val('');
  releaseNotes.state.search = '';
  if (searched) {
    releaseNotes.loadList();
  } else {
    releaseNotes.renderList();
  }
};

/**
 * Click on a release of the list
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.releaseNotes.itemClicked = function() {
  window.saturne.releaseNotes.select($(this).attr('data-tag'));
};

/**
 * Keys of the open modal: left and right arrows to move from a release to another, Escape to close. The fields keep
 * their arrows, and the up and down ones still scroll the notes
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {KeyboardEvent} event Key pressed
 * @return {void}
 */
window.saturne.releaseNotes.keyPressed = function(event) {
  const releaseNotes = window.saturne.releaseNotes;
  const offsets      = {ArrowLeft: 1, ArrowRight: -1};

  if (!releaseNotes.modal().hasClass('modal-active') || event.altKey || event.ctrlKey || event.metaKey) {
    return;
  }
  if (event.key === 'Escape') {
    releaseNotes.close();
    return;
  }
  if (offsets[event.key] === undefined || $(event.target).is('input, select, textarea')) {
    return;
  }

  event.preventDefault();
  releaseNotes.step(offsets[event.key]);
};
