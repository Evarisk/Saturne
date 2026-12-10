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
 * \file    js/modules/documentGeneration.js
 * \ingroup saturne
 * \brief   Documents generated in the background.
 *
 * The documents boxes of the pages loading Saturne (data-generation-title) hand their generation to the server: a job
 * is recorded (core/ajax/document_generation.php), then the form of the box is posted to its page with the id of the
 * job, which answers at once and generates alone (class/saturnedocumentgeneration.class.php). The page stays usable:
 * a pill at the bottom right tells the step reached, "Show more" opens the details in a modal
 * (core/tpl/documents/saturne_document_generation.tpl.php). Every page of the back office reads the jobs of the user,
 * and posts again a job no request runs any more.
 */

/**
 * Init documentGeneration JS
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 */
window.saturne.documentGeneration = {};

/**
 * Jobs shown, by id, as the server last told them
 *
 * @type {Object<string, Object>}
 */
window.saturne.documentGeneration.jobs = {};

/**
 * Jobs of other users the page follows: the same document, which they started first
 *
 * @type {string[]}
 */
window.saturne.documentGeneration.followed = [];

/**
 * Requests the page sent to run each job, by id: {at, count}
 *
 * @type {Object<string, Object>}
 */
window.saturne.documentGeneration.launches = {};

/**
 * Job the modal shows
 *
 * @type {string|null}
 */
window.saturne.documentGeneration.modalJobId = null;

/**
 * Job the list of steps of the modal was written for
 *
 * @type {string|null}
 */
window.saturne.documentGeneration.renderedModalJobId = null;

/**
 * Job and phase (running, ended) the block of the steps was last opened or folded for
 *
 * @type {string|null}
 */
window.saturne.documentGeneration.renderedModalPhase = null;

/**
 * Timer of the next reading of the jobs
 *
 * @type {number|null}
 */
window.saturne.documentGeneration.pollTimer = null;

/**
 * Milliseconds between two readings of the jobs, while one runs
 *
 * @type {number}
 */
window.saturne.documentGeneration.pollDelay = 1000;

/**
 * Milliseconds a request sent to run a job has to take it, before the page sends another one
 *
 * @type {number}
 */
window.saturne.documentGeneration.launchDelay = 8000;

/**
 * Requests a page sends to run a job: the server ends the job after a few dead ones anyway
 *
 * @type {number}
 */
window.saturne.documentGeneration.maxLaunches = 4;

/**
 * Key telling the other pages of the browser that the user has jobs to show
 *
 * @type {string}
 */
window.saturne.documentGeneration.storageKey = 'saturne.documentGeneration.active';

/**
 * Icon of each state of a step
 *
 * @type {Object<string, string>}
 */
window.saturne.documentGeneration.stepIcons = {
  pending: 'far fa-circle',
  running: 'fas fa-spinner fa-spin',
  done: 'fas fa-check-circle',
  error: 'fas fa-times-circle',
  skipped: 'fas fa-minus-circle'
};

/**
 * Icon of each status of a job
 *
 * @type {Object<string, string>}
 */
window.saturne.documentGeneration.statusIcons = {
  running: 'fas fa-spinner fa-spin',
  done: 'fas fa-check-circle',
  failed: 'fas fa-times-circle',
  stopped: 'fas fa-minus-circle'
};

/**
 * Init: a page with a documents box always reads the jobs, they may come from another browser. The other pages only
 * when this browser knows the user has some
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.documentGeneration.init = function() {
  const generation = window.saturne.documentGeneration;

  if (!$('#saturneDocumentGenerations').length) {
    return;
  }

  generation.event();
  if ($('.saturne-documents[data-generation-title]').length || generation.hasActiveJobs()) {
    generation.refresh();
  }
};

/**
 * Events
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.documentGeneration.event = function() {
  const generation = window.saturne.documentGeneration;

  // On the window, after the handlers of the page on the document: they may complete the form
  // (ticket_qqoqcp.js of Digirisk) or cancel its sending. The sending rather than the click: Enter sends it too
  window.addEventListener('submit', generation.start);
  $(document).on('click', '.saturne-document-generation-pill__more', function() {
    generation.show($(this).closest('.saturne-document-generation-pill').attr('data-job-id'));
  });
  $(document).on('click', '.saturne-document-generation-pill__dismiss', function() {
    generation.dismiss($(this).closest('.saturne-document-generation-pill').attr('data-job-id'));
  });
  $(document).on('click', '#saturneDocumentGenerationModal .saturne-document-generation__stop', generation.stop);
  $(document).on('click', '#saturneDocumentGenerationModal .saturne-document-generation__dismiss', function() {
    generation.dismiss(generation.modalJobId);
  });

  // Back to a page from the next one: the browser may show it as it was left, the jobs are read again
  $(window).on('pageshow', function(event) {
    if (event.originalEvent && event.originalEvent.persisted) {
      generation.refresh();
    }
  });
};

/**
 * Send the generation of a documents box to the background: the job is recorded, then the form posted to its page
 * with the id of the job. If the job cannot be recorded, the form is sent as before
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {SubmitEvent} event Sending of a form
 * @return {void}
 */
window.saturne.documentGeneration.start = function(event) {
  const generation = window.saturne.documentGeneration;
  const form       = event.target;

  if (event.defaultPrevented || !form || form.id !== 'builddoc_form') {
    return;
  }

  const $form = $(form);
  const $box  = $form.closest('.saturne-documents[data-generation-title]');
  if (!$box.length || !$form.find('[name="model"]').val()) {
    return;
  }

  event.preventDefault();
  generation.removeLoaders($form);

  const url    = new URL($form.attr('action') || window.location.href, window.location.href);
  const params = $form.serializeArray().filter(param => param.name !== 'token' && param.name !== 'action');

  generation.request({
    action: 'start',
    url: url.pathname + url.search,
    params: JSON.stringify(params),
    title: $box.attr('data-generation-title'),
    subtitle: $box.attr('data-generation-subtitle') || ''
  }).then(function(data) {
    const job = data.job;

    if (!job.mine && generation.followed.indexOf(job.id) === -1) {
      generation.followed.push(job.id);
    }
    generation.jobs[job.id] = job;
    generation.setActiveJobs(true);

    // The same document already being generated is followed, not started twice
    if (!data.existing) {
      generation.launch(job);
    }

    generation.render();
    generation.flash(job.id);
    generation.poll();
  }).catch(function() {
    form.submit();
  });
};

/**
 * Remove the loaders Saturne and the module put on the box and its button at the click: the page stays usable
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $form Form of the documents box
 * @return {void}
 */
window.saturne.documentGeneration.removeLoaders = function($form) {
  const $table  = $form.find('.div-table-responsive-no-min');
  const $button = $form.find('#builddoc_generatebutton');

  window.saturne.loader.remove($table);
  $table.removeClass('wpeo-loader').children('.loader-spin').remove();
  window.saturne.loader.remove($button);
  $button.removeClass('button-disable').addClass('button-blue');
};

/**
 * Post the form of a job to its page: the page answers at once and generates alone. Its answer says nothing the
 * reading of the jobs does not
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object} job Job
 * @return {void}
 */
window.saturne.documentGeneration.launch = function(job) {
  const generation = window.saturne.documentGeneration;
  const launch     = generation.launches[job.id] || {at: 0, count: 0};

  launch.at    = Date.now();
  launch.count++;
  generation.launches[job.id] = launch;

  const data = job.params.concat([
    {name: 'action', value: 'builddoc'},
    {name: 'token', value: generation.getToken()},
    {name: 'saturne_generation_job', value: job.id}
  ]);
  $.ajax({url: job.url, type: 'POST', data: $.param(data), global: false});
};

/**
 * Post again a job of the user no request runs: the one running it died, or never came
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object} job Job
 * @return {void}
 */
window.saturne.documentGeneration.relaunch = function(job) {
  const generation = window.saturne.documentGeneration;
  const launch     = generation.launches[job.id];

  if (!job.mine || job.status !== 'running' || job.workerAlive) {
    return;
  }
  if (launch && (Date.now() - launch.at < generation.launchDelay || launch.count >= generation.maxLaunches)) {
    return;
  }

  generation.launch(job);
};

/**
 * Read the jobs, show them, and read them again in a while as long as one runs
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {Promise}
 */
window.saturne.documentGeneration.refresh = function() {
  const generation = window.saturne.documentGeneration;

  clearTimeout(generation.pollTimer);

  return generation.request({action: 'status', followed: generation.followed.join(',')}).then(function(data) {
    const previous = generation.jobs;

    generation.jobs = {};
    data.jobs.forEach(function(job) {
      generation.jobs[job.id] = job;
    });
    generation.followed = generation.followed.filter(id => generation.jobs[id]);
    generation.setActiveJobs(data.jobs.some(job => job.mine));

    // A job seen running that just ended well: the documents box of its page lists the new file
    const ended = data.jobs.filter(job => job.status === 'done' && previous[job.id] && previous[job.id].status === 'running');
    if (ended.some(generation.isOnJobPage)) {
      generation.reloadDocuments();
    }

    generation.render();

    const running = data.jobs.filter(job => job.status === 'running');
    running.forEach(generation.relaunch);
    if (running.length) {
      generation.poll();
    }
  }).catch(function() {
    // No answer this time: tried again a bit later as long as a job runs
    if (Object.values(generation.jobs).some(job => job.status === 'running')) {
      generation.poll(generation.pollDelay * 3);
    }
  });
};

/**
 * Read the jobs again in a while
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {number} [delay] Milliseconds, pollDelay by default
 * @return {void}
 */
window.saturne.documentGeneration.poll = function(delay) {
  const generation = window.saturne.documentGeneration;

  clearTimeout(generation.pollTimer);
  generation.pollTimer = setTimeout(generation.refresh, delay || generation.pollDelay);
};

/**
 * Show the pills of the jobs, and the job of the modal while it is open
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.documentGeneration.render = function() {
  const generation = window.saturne.documentGeneration;
  const $container = $('#saturneDocumentGenerations');
  const $modal     = $('#saturneDocumentGenerationModal');
  const jobs       = Object.values(generation.jobs).sort((first, second) => first.createdAt - second.createdAt);

  $container.children('.saturne-document-generation-pill').each(function() {
    if (!generation.jobs[$(this).attr('data-job-id')]) {
      $(this).remove();
    }
  });

  jobs.forEach(function(job) {
    let $pill = $container.children('[data-job-id="' + job.id + '"]');
    if (!$pill.length) {
      $pill = $(document.getElementById('saturneDocumentGenerationPillTemplate').content.firstElementChild.cloneNode(true));
      $pill.attr('data-job-id', job.id).appendTo($container);
    }
    generation.renderPill($pill, job);
  });
  $container.prop('hidden', jobs.length === 0);

  if ($modal.hasClass('modal-active') && generation.modalJobId) {
    const job = generation.jobs[generation.modalJobId];
    if (job) {
      generation.renderModal($modal, job);
    } else {
      $modal.removeClass('modal-active');
    }
  }
};

/**
 * Show a job in its pill: the step reached while it runs, how it ended then
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $pill Pill
 * @param  {Object} job   Job
 * @return {void}
 */
window.saturne.documentGeneration.renderPill = function($pill, job) {
  const generation = window.saturne.documentGeneration;
  const $container = $('#saturneDocumentGenerations');
  const isRunning  = job.status === 'running';
  const file       = job.status === 'done' && job.files.length ? job.files[0] : null;

  $pill.attr('data-status', job.status);
  $pill.toggleClass('saturne-document-generation-pill--indeterminate', isRunning && job.total < 2);
  $pill.find('.saturne-document-generation-pill__icon').attr('class', 'saturne-document-generation-pill__icon ' + generation.statusIcons[job.status]);
  $pill.find('.saturne-document-generation-pill__title').text(job.subtitle ? job.title + ' · ' + job.subtitle : job.title);
  $pill.find('.saturne-document-generation-pill__bar').prop('hidden', !isRunning);
  $pill.find('.saturne-document-generation-pill__bar-value').css('width', generation.percent(job) + '%');
  $pill.find('.saturne-document-generation-pill__count').text(isRunning ? generation.format($container.attr('data-trans-step-short'), [generation.currentStep(job), job.total]) : $container.attr('data-trans-pill-' + job.status));
  $pill.find('.saturne-document-generation-pill__download').prop('hidden', !file).attr('href', file ? file.url : null).attr('title', file ? file.name : null);
  $pill.find('.saturne-document-generation-pill__dismiss').prop('hidden', isRunning);
};

/**
 * Open the details of a job
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {string} jobId Id of the job
 * @return {void}
 */
window.saturne.documentGeneration.show = function(jobId) {
  const generation = window.saturne.documentGeneration;
  const $modal     = $('#saturneDocumentGenerationModal');
  const job        = generation.jobs[jobId];

  if (!job) {
    return;
  }

  generation.modalJobId = jobId;
  generation.renderModal($modal, job);
  $modal.addClass('modal-active');

  // A hidden list does not scroll: the step running is brought in sight once the modal shows
  const $running = $modal.find('.saturne-document-generation__step[data-state="running"]');
  if ($running.length) {
    generation.scrollTo($modal.find('.saturne-document-generation__step-list'), $running);
  }
};

/**
 * Show a job in the modal: its state in the header, its progress, its files once done, and its steps in a block
 * open while it runs, folded once it ended
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $modal Modal
 * @param  {Object} job    Job
 * @return {void}
 */
window.saturne.documentGeneration.renderModal = function($modal, job) {
  const generation  = window.saturne.documentGeneration;
  const $container  = $('#saturneDocumentGenerations');
  const isRunning   = job.status === 'running';
  const isMultiStep = job.total > 1;

  $modal.find('.saturne-document-generation__title').text(job.subtitle ? job.title + ' · ' + job.subtitle : job.title);
  $modal.find('.saturne-document-generation__meta').text(generation.format($container.attr('data-trans-started-by'), [job.userName, job.created]));
  generation.renderBadge($modal.find('.saturne-document-generation__badge'), job);
  generation.renderProgress($modal, job);

  $modal.find('.saturne-document-generation__error').prop('hidden', job.status !== 'failed' || !job.error).text(job.error);
  $modal.find('.saturne-document-generation__hint').prop('hidden', !isRunning || !job.mine);
  generation.renderFiles($modal.find('.saturne-document-generation__files'), job);
  generation.renderSteps($modal, job);

  $modal.toggleClass('saturne-document-generation--indeterminate', isRunning && !isMultiStep);
  ['done', 'failed', 'stopped'].forEach(function(status) {
    $modal.toggleClass('saturne-document-generation--' + status, job.status === status);
  });

  $modal.find('.saturne-document-generation__stop').prop('hidden', !isRunning || !job.mine || !isMultiStep).prop('disabled', job.stopRequested);
  $modal.find('.saturne-document-generation__dismiss').prop('hidden', isRunning);
  $modal.find('.saturne-document-generation__hide').prop('hidden', !isRunning);
};

/**
 * Show the progress of a job in the modal: the steps done of a generation made of several, the state of one made of
 * a single step, how long it took, and what the server does now
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $modal Modal
 * @param  {Object} job    Job
 * @return {void}
 */
window.saturne.documentGeneration.renderProgress = function($modal, job) {
  const generation = window.saturne.documentGeneration;
  const $container = $('#saturneDocumentGenerations');
  const $count     = $modal.find('.saturne-document-generation__count').empty();
  const duration   = generation.formatDuration(job.elapsed);
  const current    = generation.currentLabel(job);

  if (job.total > 1) {
    $('<strong>').text(job.done + ' / ' + job.total).appendTo($count);
    $count.append(document.createTextNode(' ' + $container.attr('data-trans-steps-unit')));
  } else {
    $count.text($container.attr('data-trans-' + (job.status === 'running' ? 'running' : job.status)));
  }

  $modal.find('.saturne-document-generation__elapsed').text(job.status === 'running' ? duration : generation.format($container.attr('data-trans-duration'), [duration]));
  $modal.find('.saturne-document-generation__bar').attr('aria-valuenow', generation.percent(job));
  $modal.find('.saturne-document-generation__bar-value').css('width', generation.percent(job) + '%');
  $modal.find('.saturne-document-generation__current').prop('hidden', !current);
  $modal.find('.saturne-document-generation__current-label').text(current);
};

/**
 * Return what the server does now for a running job: stopping, starting, resuming, or the step it generates
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object} job Job
 * @return {string}     '' when there is nothing to tell
 */
window.saturne.documentGeneration.currentLabel = function(job) {
  const $container  = $('#saturneDocumentGenerations');
  const runningStep = job.steps.find(step => step.state === 'running');

  if (job.status !== 'running') {
    return '';
  }
  if (job.stopRequested) {
    return $container.attr('data-trans-stopping');
  }
  if (!job.workerAlive) {
    return $container.attr(job.workers > 0 ? 'data-trans-resuming' : 'data-trans-starting');
  }

  return job.total > 1 && runningStep ? runningStep.label : '';
};

/**
 * Show the state of a job in the header of the modal
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $badge Badge
 * @param  {Object} job    Job
 * @return {void}
 */
window.saturne.documentGeneration.renderBadge = function($badge, job) {
  const $container = $('#saturneDocumentGenerations');
  const badges     = {
    running: {icon: '', label: 'badge-running'},
    done: {icon: 'fas fa-check', label: 'badge-done'},
    failed: {icon: 'fas fa-times', label: 'pill-failed'},
    stopped: {icon: 'fas fa-minus', label: 'pill-stopped'}
  };
  const badge = badges[job.status] || badges.running;

  if ($badge.attr('data-status') === job.status) {
    return;
  }

  $badge.attr('data-status', job.status).empty();
  if (badge.icon) {
    $('<i>', {class: badge.icon, 'aria-hidden': 'true'}).appendTo($badge);
  } else {
    $('<span>', {class: 'saturne-document-generation__badge-dot', 'aria-hidden': 'true'}).appendTo($badge);
  }
  $badge.append(document.createTextNode($container.attr('data-trans-' + badge.label)));
};

/**
 * Show the files of a job once done, a card each: the document by the name of what was generated, its type and size,
 * its file name on hover
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $files Block of the files
 * @param  {Object} job    Job
 * @return {void}
 */
window.saturne.documentGeneration.renderFiles = function($files, job) {
  const $container = $('#saturneDocumentGenerations');
  const icons      = {pdf: 'fa-file-pdf', zip: 'fa-file-archive', doc: 'fa-file-alt'};
  const isShown    = job.status === 'done' && job.files.length > 0;

  $files.prop('hidden', !isShown);
  if (!isShown || $files.attr('data-job-id') === job.id) {
    return;
  }

  $files.attr('data-job-id', job.id).empty();
  job.files.forEach(function(file) {
    const extension = (file.name.split('.').pop() || '').toLowerCase();
    const kind      = extension === 'pdf' || extension === 'zip' ? extension : 'doc';
    const $file     = $('<a>', {class: 'saturne-document-generation__file', href: file.url, target: '_blank', rel: 'noopener', title: file.name});
    const $text     = $('<span>', {class: 'saturne-document-generation__file-text'});

    $('<span>', {class: 'saturne-document-generation__file-icon saturne-document-generation__file-icon--' + kind, 'aria-hidden': 'true'})
      .append($('<i>', {class: 'fas ' + icons[kind]}))
      .appendTo($file);
    $('<strong>').text(kind === 'zip' ? $container.attr('data-trans-archive') : job.title).appendTo($text);
    $('<small>').text([extension.toUpperCase(), file.size].filter(Boolean).join(' · ')).appendTo($text);
    $text.appendTo($file);
    $('<i>', {class: 'fas fa-download saturne-document-generation__file-download', 'aria-hidden': 'true'}).appendTo($file);
    $file.appendTo($files);
  });
};

/**
 * Show the steps of a job in the block of the modal: open while it runs, folded once it ended, as the user left it
 * in between. A generation of a single step has no block
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $modal Modal
 * @param  {Object} job    Job
 * @return {void}
 */
window.saturne.documentGeneration.renderSteps = function($modal, job) {
  const generation = window.saturne.documentGeneration;
  const $details   = $modal.find('.saturne-document-generation__steps');
  const $steps     = $modal.find('.saturne-document-generation__step-list');
  const phase      = job.id + ':' + (job.status === 'running' ? 'running' : 'ended');

  $details.prop('hidden', job.total < 2);
  $modal.find('.saturne-document-generation__steps-count').text(job.total);
  if (generation.renderedModalPhase !== phase) {
    $details.prop('open', job.status === 'running');
    generation.renderedModalPhase = phase;
  }

  if (generation.renderedModalJobId !== job.id || $steps.children().length !== job.steps.length) {
    $steps.empty();
    job.steps.forEach(function(step, index) {
      const next = job.steps[index + 1];
      generation.addStep($steps, step, !!next && next.depth > step.depth);
    });
    generation.renderedModalJobId = job.id;
  }

  let $running = null;
  job.steps.forEach(function(step, index) {
    const $step = $steps.children().eq(index);
    if ($step.attr('data-state') !== step.state) {
      $step.attr('data-state', step.state);
      $step.find('.saturne-document-generation__step-icon').attr('class', 'saturne-document-generation__step-icon ' + generation.stepIcons[step.state]);
      if (step.state === 'running') {
        $running = $step;
      }
    }
    if (step.url && !$step.find('.saturne-document-generation__step-file').length) {
      $('<a>', {class: 'saturne-document-generation__step-file', href: step.url, target: '_blank', rel: 'noopener', title: step.name, 'aria-label': step.name})
        .append($('<i>', {class: 'fas fa-download', 'aria-hidden': 'true'}))
        .appendTo($step);
    }
    if (step.error && !$step.find('.saturne-document-generation__step-error').length) {
      $('<span>', {class: 'saturne-document-generation__step-error'}).text(step.error).appendTo($step);
    }
  });
  if ($running && $modal.hasClass('modal-active') && $details.prop('open')) {
    generation.scrollTo($steps, $running);
  }
};

/**
 * Add a step to the list of the modal
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery}  $steps  List
 * @param  {Object}  step    Step
 * @param  {boolean} isGroup True when the next steps are under it (a groupment and its work units)
 * @return {jQuery}          Line of the step
 */
window.saturne.documentGeneration.addStep = function($steps, step, isGroup) {
  const $step = $('<li>', {class: 'saturne-document-generation__step' + (isGroup ? ' saturne-document-generation__step--group' : '')}).css('--depth', step.depth);

  $('<i>', {class: 'saturne-document-generation__step-icon', 'aria-hidden': 'true'}).appendTo($step);
  $('<span>', {class: 'saturne-document-generation__step-label'}).text(step.label).appendTo($step);

  return $step.appendTo($steps);
};

/**
 * Write a duration the way people say it: 13 s, 2 min 05 s, 1 h 04 min
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {number} seconds Seconds
 * @return {string}
 */
window.saturne.documentGeneration.formatDuration = function(seconds) {
  const total   = Math.max(0, Math.round(seconds || 0));
  const minutes = Math.floor(total / 60);

  if (total < 60) {
    return total + ' s';
  }
  if (minutes < 60) {
    return minutes + ' min ' + String(total % 60).padStart(2, '0') + ' s';
  }

  return Math.floor(minutes / 60) + ' h ' + String(minutes % 60).padStart(2, '0') + ' min';
};

/**
 * Ask the job of the modal to stop: its request ends the step running first
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.documentGeneration.stop = function() {
  const generation = window.saturne.documentGeneration;

  $(this).prop('disabled', true);
  generation.request({action: 'stop', id: generation.modalJobId}).then(function(data) {
    generation.jobs[data.job.id] = data.job;
    generation.render();
    generation.poll();
  }).catch(function() {
    generation.poll();
  });
};

/**
 * Remove an ended job: its pill, its details, and its record for a job of the user
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {string} jobId Id of the job
 * @return {void}
 */
window.saturne.documentGeneration.dismiss = function(jobId) {
  const generation = window.saturne.documentGeneration;
  const job        = generation.jobs[jobId];

  if (!job || job.status === 'running') {
    return;
  }

  delete generation.jobs[jobId];
  generation.followed = generation.followed.filter(id => id !== jobId);
  if (generation.modalJobId === jobId) {
    $('#saturneDocumentGenerationModal').removeClass('modal-active');
    generation.modalJobId = null;
  }
  generation.render();
  generation.setActiveJobs(Object.values(generation.jobs).some(otherJob => otherJob.mine));

  if (job.mine) {
    generation.request({action: 'dismiss', id: jobId}).catch(function() {});
  }
};

/**
 * Tell whether the page is the one of a job
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object}  job Job
 * @return {boolean}
 */
window.saturne.documentGeneration.isOnJobPage = function(job) {
  return new URL(job.url, window.location.href).pathname === window.location.pathname;
};

/**
 * Draw the documents boxes of the page again, as the server draws them now: the file just generated is listed
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {void}
 */
window.saturne.documentGeneration.reloadDocuments = function() {
  $.ajax({url: window.location.href.replace(/#.*$/, ''), dataType: 'html', global: false}).then(function(html) {
    // Parsed in a document of its own: its images do not load, its scripts run once the boxes are in the page
    const $page = $('<div>').append($.parseHTML(html, document.implementation.createHTMLDocument(''), true));

    $('.saturne-documents').each(function(index) {
      const $fresh = $page.find('.saturne-documents').eq(index);
      if ($fresh.length) {
        $(this).replaceWith($fresh);
      }
    });
    window.saturne.document.initFileLists();
  });
};

/**
 * Make the pill of a job blink, to show where it went
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {string} jobId Id of the job
 * @return {void}
 */
window.saturne.documentGeneration.flash = function(jobId) {
  const $pill = $('#saturneDocumentGenerations').children('[data-job-id="' + jobId + '"]');

  $pill.removeClass('saturne-document-generation-pill--flash');
  // Read the layout so that the animation starts again
  void $pill.width();
  $pill.addClass('saturne-document-generation-pill--flash').one('animationend', function() {
    $(this).removeClass('saturne-document-generation-pill--flash');
  });
};

/**
 * Bring a step of the list in sight
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {jQuery} $steps List
 * @param  {jQuery} $step  Step
 * @return {void}
 */
window.saturne.documentGeneration.scrollTo = function($steps, $step) {
  $steps.scrollTop($steps.scrollTop() + $step.position().top - $steps.innerHeight() / 2);
};

/**
 * Return the number of the step running, counted from 1
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object} job Job
 * @return {number}
 */
window.saturne.documentGeneration.currentStep = function(job) {
  return Math.min(job.done + 1, job.total);
};

/**
 * Return the share of the steps done, in percent
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object} job Job
 * @return {number}
 */
window.saturne.documentGeneration.percent = function(job) {
  if (job.status === 'done') {
    return 100;
  }

  return job.total ? Math.round(job.done * 100 / job.total) : 0;
};

/**
 * Call core/ajax/document_generation.php
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {Object}  data Parameters, action first
 * @return {Promise}      Answer, or the error to show
 */
window.saturne.documentGeneration.request = function(data) {
  const generation = window.saturne.documentGeneration;
  const $container = $('#saturneDocumentGenerations');

  return new Promise(function(resolve, reject) {
    $.ajax({
      url: $container.attr('data-url'),
      type: 'POST',
      dataType: 'json',
      global: false,
      data: Object.assign({token: generation.getToken()}, data)
    }).done(resolve).fail(function(xhr) {
      reject((xhr.responseJSON && xhr.responseJSON.error) || generation.format($container.attr('data-trans-unexpected'), [xhr.status]));
    });
  });
};

/**
 * Return the token of the page
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {string}
 */
window.saturne.documentGeneration.getToken = function() {
  return $('#saturneDocumentGenerations').attr('data-token') || window.saturne.toolbox.getToken();
};

/**
 * Tell whether this browser knows the user has jobs to show
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @return {boolean}
 */
window.saturne.documentGeneration.hasActiveJobs = function() {
  try {
    return window.localStorage.getItem(window.saturne.documentGeneration.storageKey) === '1';
  } catch (error) {
    // Storage blocked (private window): the pages with a documents box read the jobs anyway
    return false;
  }
};

/**
 * Tell the other pages of this browser whether the user has jobs to show
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {boolean} isActive True if the user has some
 * @return {void}
 */
window.saturne.documentGeneration.setActiveJobs = function(isActive) {
  try {
    if (isActive) {
      window.localStorage.setItem(window.saturne.documentGeneration.storageKey, '1');
    } else {
      window.localStorage.removeItem(window.saturne.documentGeneration.storageKey);
    }
  } catch (error) {
    // Storage blocked: the pages with a documents box read the jobs anyway
  }
};

/**
 * Put values in a translation, in the order of its %s
 *
 * @memberof Saturne_Document_Generation
 *
 * @since   23.14.0
 * @version 23.14.0
 *
 * @param  {string} text   Translation
 * @param  {Array}  values Values
 * @return {string}
 */
window.saturne.documentGeneration.format = function(text, values) {
  let index = 0;

  return String(text || '').replace(/%s/g, function() {
    const value = index < values.length ? values[index] : '';
    index++;
    return String(value);
  });
};
