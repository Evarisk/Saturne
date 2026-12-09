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
 * \file    js/modules/userQuickCreate.js
 * \ingroup saturne
 * \brief   JavaScript quick creation of a user from a user select, form printed by saturne_get_user_quick_create_html()
 */

window.saturne.userQuickCreate = {};

/**
 * Select whose select2 dropdown is open: a search finding nobody in it offers to create the person
 */
window.saturne.userQuickCreate.openSelect = null;

/**
 * userQuickCreate init
 *
 * @since   23.14.0
 * @version 23.14.0
 * @return  {void}
 */
window.saturne.userQuickCreate.init = function init() {
  window.saturne.userQuickCreate.event();
};

/**
 * Bind the handlers, delegated so that a form added by an AJAX reload is covered too.
 *
 * The search field of select2 is rendered again on every keyup, after the input event: the offer to
 * create the person searched for is added after both.
 *
 * @since   23.14.0
 * @version 23.14.0
 * @return  {void}
 */
window.saturne.userQuickCreate.event = function event() {
  $(document).on('click', '.saturne-user-quick-create-open', window.saturne.userQuickCreate.onOpenClick);
  $(document).on('keydown', '.saturne-user-quick-create-open', window.saturne.userQuickCreate.onOpenKeydown);
  $(document).on('click', '.saturne-user-quick-create__cancel', window.saturne.userQuickCreate.onCancel);
  $(document).on('click', '.saturne-user-quick-create__submit', window.saturne.userQuickCreate.onSubmit);
  $(document).on('keydown', '.saturne-user-quick-create input', window.saturne.userQuickCreate.onFieldKeydown);
  $(document).on('input', '.saturne-user-quick-create__lastname, .saturne-user-quick-create__firstname', window.saturne.userQuickCreate.onNameInput);
  $(document).on('click', '.saturne-user-quick-create__existing-choice', window.saturne.userQuickCreate.onExistingChoice);
  $(document).on('select2:open', 'select', window.saturne.userQuickCreate.onSelectOpen);
  $(document).on('select2:close', 'select', window.saturne.userQuickCreate.onSelectClose);
  $(document).on('input keyup', '.select2-search__field', window.saturne.userQuickCreate.onSearchInput);
  $(document).on('keydown', '.select2-search__field', window.saturne.userQuickCreate.onSearchKeydown);
  $(document).on('click', '.saturne-user-quick-create-offer', window.saturne.userQuickCreate.onOfferClick);
};

/**
 * Return the quick creation form of a user select.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {string} selectId Id of the user select
 * @return {jQuery}          The form, empty if the select has none
 */
window.saturne.userQuickCreate.getPanel = function getPanel(selectId) {
  return $('.saturne-user-quick-create').filter(function() {
    return $(this).attr('data-select-id') === selectId;
  }).first();
};

/**
 * Return the user select of a quick creation form.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $panel The form
 * @return {jQuery}        The select
 */
window.saturne.userQuickCreate.getSelect = function getSelect($panel) {
  return $(document.getElementById($panel.attr('data-select-id')));
};

/**
 * Lowercase a text and remove its accents, to compare names as the search of the selects does.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {string} text Text to normalize
 * @return {string}      Normalized text
 */
window.saturne.userQuickCreate.normalize = function normalize(text) {
  return (text || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
};

/**
 * Split a search into a last name and a first name. A single word is the last name, words in capitals the
 * last name too ("DUPONT Jean"); otherwise the words follow the order the user lists show the names in.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {string}  term           Text searched for in the select
 * @param  {boolean} firstnameFirst Whether the lists show the first name first
 * @return {Object}                 lastname and firstname
 */
window.saturne.userQuickCreate.splitName = function splitName(term, firstnameFirst) {
  const words     = (term || '').trim().split(/\s+/).filter(Boolean);
  const capitals  = words.filter(word => word.length > 1 && word === word.toUpperCase() && word !== word.toLowerCase());
  if (words.length <= 1) {
    return {lastname: words.join(''), firstname: ''};
  }
  if (capitals.length > 0 && capitals.length < words.length) {
    return {lastname: capitals.join(' '), firstname: words.filter(word => !capitals.includes(word)).join(' ')};
  }

  const firstWord = words.shift();
  const rest      = words.join(' ');
  return firstnameFirst ? {lastname: rest, firstname: firstWord} : {lastname: firstWord, firstname: rest};
};

/**
 * Open the form under its select, filled from the search that found nobody if any.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $panel The form
 * @param  {string} term   Text searched for in the select, may be empty
 * @return {void}
 */
window.saturne.userQuickCreate.open = function open($panel, term) {
  if (term) {
    const name = window.saturne.userQuickCreate.splitName(term, $panel.attr('data-firstname-first') === '1');
    $panel.find('.saturne-user-quick-create__lastname').val(name.lastname);
    $panel.find('.saturne-user-quick-create__firstname').val(name.firstname);
  }

  $panel.removeClass('hidden');
  window.saturne.userQuickCreate.showError($panel, '');
  window.saturne.userQuickCreate.suggest($panel);
  $panel.find('.saturne-user-quick-create__lastname').trigger('focus');
};

/**
 * Close the form, emptied after a creation or a cancel.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $panel The form
 * @return {void}
 */
window.saturne.userQuickCreate.close = function close($panel) {
  $panel.addClass('hidden');
  $panel.find('input').val('');
  $panel.find('.saturne-user-quick-create__existing').addClass('hidden');
  window.saturne.userQuickCreate.showError($panel, '');
};

/**
 * Show an error in the form, or hide it with an empty message.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $panel  The form
 * @param  {string} message Message, printed as text
 * @return {void}
 */
window.saturne.userQuickCreate.showError = function showError($panel, message) {
  $panel.find('.saturne-user-quick-create__error').text(message || '').toggleClass('hidden', !message);
};

/**
 * Toggle the form of the "+" next to the select.
 *
 * @since   23.14.0
 * @version 23.14.0
 * @return  {void}
 */
window.saturne.userQuickCreate.onOpenClick = function onOpenClick() {
  const $panel = $(document.getElementById($(this).attr('data-panel')));
  if ($panel.hasClass('hidden')) {
    window.saturne.userQuickCreate.open($panel, '');
  } else {
    window.saturne.userQuickCreate.close($panel);
  }
};

/**
 * Open the form with the keyboard, the "+" being a span.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {KeyboardEvent} event Key pressed
 * @return {void}
 */
window.saturne.userQuickCreate.onOpenKeydown = function onOpenKeydown(event) {
  if (event.key === 'Enter' || event.key === ' ') {
    event.preventDefault();
    $(this).trigger('click');
  }
};

/**
 * Close the form without creating anything.
 *
 * @since   23.14.0
 * @version 23.14.0
 * @return  {void}
 */
window.saturne.userQuickCreate.onCancel = function onCancel() {
  window.saturne.userQuickCreate.close($(this).closest('.saturne-user-quick-create'));
};

/**
 * Enter creates the user instead of posting the form of the page around, Escape closes.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {KeyboardEvent} event Key pressed
 * @return {void}
 */
window.saturne.userQuickCreate.onFieldKeydown = function onFieldKeydown(event) {
  const $panel = $(this).closest('.saturne-user-quick-create');
  if (event.key === 'Enter') {
    event.preventDefault();
    $panel.find('.saturne-user-quick-create__submit').trigger('click');
  } else if (event.key === 'Escape') {
    event.preventDefault();
    window.saturne.userQuickCreate.close($panel);
  }
};

/**
 * Refresh the people of the list bearing the name being typed.
 *
 * @since   23.14.0
 * @version 23.14.0
 * @return  {void}
 */
window.saturne.userQuickCreate.onNameInput = function onNameInput() {
  window.saturne.userQuickCreate.suggest($(this).closest('.saturne-user-quick-create'));
};

/**
 * Show the users of the select matching every word of the last name and first name typed, so that a
 * person already listed is chosen rather than created twice.
 *
 * A select left empty by saturne_select_users() is matched against the source select of the page.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $panel The form
 * @return {void}
 */
window.saturne.userQuickCreate.suggest = function suggest($panel) {
  const normalize = window.saturne.userQuickCreate.normalize;
  const typed     = $panel.find('.saturne-user-quick-create__lastname').val() + ' ' + $panel.find('.saturne-user-quick-create__firstname').val();
  const words     = normalize(typed).split(/\s+/).filter(Boolean);
  const $existing = $panel.find('.saturne-user-quick-create__existing');
  const $list     = $existing.find('.saturne-user-quick-create__existing-list').empty();

  let $select = window.saturne.userQuickCreate.getSelect($panel);
  if ($select.hasClass('saturne-user-select-lazy')) {
    $select = $('select.saturne-user-select-source').first();
  }

  $select.find('option').each(function() {
    const label = $(this).text();
    const text  = normalize(label);
    if (words.length === 0 || $list.children().length >= 5) {
      return false;
    }
    if (parseInt($(this).val(), 10) > 0 && words.every(word => text.indexOf(word) !== -1)) {
      $('<button type="button" class="button button-cancel small saturne-user-quick-create__existing-choice">')
        .attr('data-user-id', $(this).val())
        .text(label)
        .appendTo($list);
    }
  });

  $existing.toggleClass('hidden', $list.children().length === 0);
};

/**
 * Select a person already listed instead of creating them.
 *
 * @since   23.14.0
 * @version 23.14.0
 * @return  {void}
 */
window.saturne.userQuickCreate.onExistingChoice = function onExistingChoice() {
  const $panel  = $(this).closest('.saturne-user-quick-create');
  const $select = window.saturne.userQuickCreate.getSelect($panel);
  const userId  = $(this).attr('data-user-id');

  // A lazy select holds its preselected entry only
  if (!$select.find('option').filter(function() { return $(this).val() === userId; }).length) {
    $select.append(new Option($(this).text(), userId));
  }
  $select.val(userId).trigger('change');
  window.saturne.userQuickCreate.close($panel);
};

/**
 * Create the user, then add them to the select and select them.
 *
 * @since   23.14.0
 * @version 23.14.0
 * @return  {void}
 */
window.saturne.userQuickCreate.onSubmit = function onSubmit() {
  const $button   = $(this);
  const $panel    = $button.closest('.saturne-user-quick-create');
  const $lastname = $panel.find('.saturne-user-quick-create__lastname');

  if ($lastname.val().trim() === '') {
    window.saturne.userQuickCreate.showError($panel, $panel.attr('data-lastname-required'));
    $lastname.trigger('focus');
    return;
  }

  $button.prop('disabled', true);
  window.saturne.userQuickCreate.showError($panel, '');

  $.ajax({
    url: window.saturne.toolbox.getSaturneUrlRoot() + '/core/ajax/user_quick_create.php',
    method: 'POST',
    dataType: 'json',
    data: {
      action:    'create_user',
      token:     window.saturne.toolbox.getToken(),
      lastname:  $lastname.val().trim(),
      firstname: $panel.find('.saturne-user-quick-create__firstname').val().trim(),
      email:     $panel.find('.saturne-user-quick-create__email').val().trim(),
      groupid:   $panel.find('select').val() || 0
    }
  })
    .done(function(response) {
      window.saturne.userQuickCreate.onCreated($panel, response);
    })
    .fail(function(xhr) {
      window.saturne.userQuickCreate.showError($panel, (xhr.responseJSON && xhr.responseJSON.error) || xhr.statusText);
    })
    .always(function() {
      $button.prop('disabled', false);
    });
};

/**
 * Select the user created in the select. The other user selects of the page with a quick creation form,
 * and the source of the lazy selects, list them too: they exist now, and a second creation would be offered
 * as a homonym.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $panel   The form
 * @param  {Object} response Answer of core/ajax/user_quick_create.php: success, id, label, error
 * @return {void}
 */
window.saturne.userQuickCreate.onCreated = function onCreated($panel, response) {
  if (!response || !response.success) {
    window.saturne.userQuickCreate.showError($panel, (response && response.error) || '');
    return;
  }

  const $select = window.saturne.userQuickCreate.getSelect($panel);
  $('.saturne-user-quick-create').not($panel).each(function() {
    window.saturne.userQuickCreate.getSelect($(this)).append(new Option(response.label, response.id));
  });
  $('select.saturne-user-select-source').first().not($select).append(new Option(response.label, response.id));
  $select.append(new Option(response.label, response.id, true, true)).trigger('change');

  window.saturne.userQuickCreate.close($panel);

  if (typeof $.jnotify === 'function') {
    $.jnotify($('<span>').text($panel.attr('data-created-label').replace('%s', response.label)).html(), '3000', false);
  }
};

/**
 * Remember the select whose dropdown opens.
 *
 * @since   23.14.0
 * @version 23.14.0
 * @return  {void}
 */
window.saturne.userQuickCreate.onSelectOpen = function onSelectOpen() {
  window.saturne.userQuickCreate.openSelect = this;
};

/**
 * Forget the select whose dropdown closes.
 *
 * @since   23.14.0
 * @version 23.14.0
 * @return  {void}
 */
window.saturne.userQuickCreate.onSelectClose = function onSelectClose() {
  window.saturne.userQuickCreate.openSelect = null;
};

/**
 * After select2 renders the results of a search, offer to create the person searched for when nobody
 * matches, in a select that has a quick creation form.
 *
 * @since   23.14.0
 * @version 23.14.0
 * @return  {void}
 */
window.saturne.userQuickCreate.onSearchInput = function onSearchInput() {
  const select = window.saturne.userQuickCreate.openSelect;
  if (!select) {
    return;
  }

  const $panel = window.saturne.userQuickCreate.getPanel(select.id);
  if (!$panel.length) {
    return;
  }

  const term = $(this).val().trim();
  setTimeout(function() {
    window.saturne.userQuickCreate.renderOffer($panel, term);
  }, 0);
};

/**
 * Add the "Create the user" entry to the results of the open dropdown when they hold no user.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $panel The form of the select
 * @param  {string} term   Text searched for
 * @return {void}
 */
window.saturne.userQuickCreate.renderOffer = function renderOffer($panel, term) {
  const $results = $('.select2-container--open .select2-results__options');
  $results.find('.saturne-user-quick-create-offer').remove();

  if (term === '' || $results.find('.select2-results__option').not('.select2-results__message, .loading-results').length > 0) {
    return;
  }

  $('<li class="select2-results__option saturne-user-quick-create-offer" role="option">')
    .attr('data-term', term)
    .append($('<span class="fas fa-user-plus pictofixedwidth">'))
    .append($('<span>').text($panel.attr('data-offer-label').replace('%s', term)))
    .appendTo($results);
};

/**
 * Enter in a search that found nobody opens the creation of the person searched for.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {KeyboardEvent} event Key pressed
 * @return {void}
 */
window.saturne.userQuickCreate.onSearchKeydown = function onSearchKeydown(event) {
  const $offer = $('.select2-container--open .saturne-user-quick-create-offer');
  if (event.key === 'Enter' && $offer.length) {
    event.preventDefault();
    $offer.first().trigger('click');
  }
};

/**
 * Close the dropdown and open the form filled with the text searched for.
 *
 * Bound on click: the dropdown of select2 stops the propagation of mousedown (AttachBody), so that a
 * mousedown in it does not close it.
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {MouseEvent} event Click on the entry
 * @return {void}
 */
window.saturne.userQuickCreate.onOfferClick = function onOfferClick(event) {
  const select = window.saturne.userQuickCreate.openSelect;
  if (!select) {
    return;
  }

  event.preventDefault();
  const $panel = window.saturne.userQuickCreate.getPanel(select.id);
  const term   = $(this).attr('data-term');

  $(select).select2('close');
  window.saturne.userQuickCreate.open($panel, term);
};
