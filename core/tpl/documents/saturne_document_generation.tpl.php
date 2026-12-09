<?php

/* Copyright (C) 2026 EVARISK
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    core/tpl/documents/saturne_document_generation.tpl.php
 * \ingroup saturne
 * \brief   Documents generated in the background (js/modules/documentGeneration.js): a pill per generation at the
 *          bottom right of the page, with its steps, and the details of one in a modal on "Show more": where it
 *          stands, its files once done, the list of its steps folded in a block. Printed by saturne_header() on every
 *          page of the back office; the JS writes the pills, the files and the lines of the list.
 */

global $langs;

$langs->load('saturne@saturne');

$translations = [
    'starting'      => $langs->trans('DocumentGenerationStarting'),
    'resuming'      => $langs->trans('DocumentGenerationResuming'),
    'stopping'      => $langs->trans('DocumentGenerationStopping'),
    'step-short'    => $langs->trans('DocumentGenerationStepShort', '%s', '%s'),
    'steps-unit'    => $langs->trans('DocumentGenerationStepsUnit'),
    'running'       => $langs->trans('DocumentGenerationRunning'),
    'done'          => $langs->trans('DocumentGenerationDone'),
    'failed'        => $langs->trans('DocumentGenerationFailed'),
    'stopped'       => $langs->trans('DocumentGenerationStopped'),
    'badge-running' => $langs->trans('DocumentGenerationBadgeRunning'),
    'badge-done'    => $langs->trans('DocumentGenerationBadgeDone'),
    'pill-done'     => $langs->trans('DocumentGenerationPillDone'),
    'pill-failed'   => $langs->trans('DocumentGenerationPillFailed'),
    'pill-stopped'  => $langs->trans('DocumentGenerationPillStopped'),
    'started-by'    => $langs->trans('DocumentGenerationStartedBy', '%s', '%s'),
    'duration'      => $langs->trans('DocumentGenerationDuration', '%s'),
    'archive'       => $langs->trans('DocumentGenerationArchive'),
    'unexpected'    => $langs->trans('DocumentGenerationUnexpected', '%s'),
];
?>

<div class="saturne-document-generations" id="saturneDocumentGenerations" hidden
     data-url="<?php echo dol_escape_htmltag(dol_buildpath('/saturne/core/ajax/document_generation.php', 1)); ?>"
     data-token="<?php echo newToken(); ?>"
     <?php foreach ($translations as $key => $translation) : ?>
         data-trans-<?php echo $key; ?>="<?php echo dol_escape_htmltag($translation); ?>"
     <?php endforeach; ?>>
</div>

<template id="saturneDocumentGenerationPillTemplate">
    <div class="saturne-document-generation-pill" role="status">
        <i class="saturne-document-generation-pill__icon" aria-hidden="true"></i>
        <div class="saturne-document-generation-pill__body">
            <span class="saturne-document-generation-pill__title"></span>
            <span class="saturne-document-generation-pill__progress">
                <span class="saturne-document-generation-pill__bar" aria-hidden="true"><span class="saturne-document-generation-pill__bar-value"></span></span>
                <span class="saturne-document-generation-pill__count"></span>
            </span>
        </div>
        <a class="saturne-document-generation-pill__download" target="_blank" rel="noopener" hidden
           title="<?php echo dol_escape_htmltag($langs->trans('Download')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('Download')); ?>">
            <i class="fas fa-download" aria-hidden="true"></i>
        </a>
        <button type="button" class="saturne-document-generation-pill__more"><?php echo dol_escape_htmltag($langs->trans('DocumentGenerationShowMore')); ?></button>
        <button type="button" class="saturne-document-generation-pill__dismiss" hidden
                title="<?php echo dol_escape_htmltag($langs->trans('DocumentGenerationDismiss')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->trans('DocumentGenerationDismiss')); ?>">
            <i class="fas fa-times" aria-hidden="true"></i>
        </button>
    </div>
</template>

<div class="wpeo-modal modal-close-only-with-button saturne-document-generation" id="saturneDocumentGenerationModal"
     role="dialog" aria-modal="true" aria-labelledby="saturneDocumentGenerationTitle">
    <div class="modal-container">
        <div class="saturne-document-generation__head">
            <span class="saturne-document-generation__head-icon" aria-hidden="true"><i class="fas fa-file-alt"></i></span>
            <div class="saturne-document-generation__head-text">
                <h2 class="saturne-document-generation__title" id="saturneDocumentGenerationTitle"></h2>
                <p class="saturne-document-generation__meta"></p>
            </div>
            <span class="saturne-document-generation__badge"></span>
            <button type="button" class="saturne-document-generation__close modal-close" aria-label="<?php echo dol_escape_htmltag($langs->trans('DocumentGenerationHide')); ?>">
                <i class="fas fa-times" aria-hidden="true"></i>
            </button>
        </div>

        <div class="saturne-document-generation__body">
            <div class="saturne-document-generation__progress">
                <div class="saturne-document-generation__progress-line">
                    <span class="saturne-document-generation__count" aria-live="polite"></span>
                    <span class="saturne-document-generation__elapsed"></span>
                </div>
                <div class="saturne-document-generation__bar" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                    <span class="saturne-document-generation__bar-value"></span>
                </div>
                <p class="saturne-document-generation__current" hidden>
                    <i class="fas fa-spinner fa-spin" aria-hidden="true"></i><span class="saturne-document-generation__current-label"></span>
                </p>
            </div>

            <p class="saturne-document-generation__error" hidden></p>
            <p class="saturne-document-generation__hint" hidden>
                <i class="fas fa-info-circle" aria-hidden="true"></i><?php echo dol_escape_htmltag($langs->trans('DocumentGenerationBackground')); ?>
            </p>
            <div class="saturne-document-generation__files" hidden></div>

            <details class="saturne-document-generation__steps" hidden>
                <summary>
                    <i class="fas fa-chevron-right saturne-document-generation__chevron" aria-hidden="true"></i><?php echo dol_escape_htmltag($langs->trans('DocumentGenerationDetails')); ?>
                    <span class="saturne-document-generation__steps-count"></span>
                </summary>
                <ul class="saturne-document-generation__step-list"></ul>
            </details>
        </div>

        <div class="saturne-document-generation__foot">
            <button type="button" class="wpeo-button button-grey saturne-document-generation__stop" hidden>
                <i class="fas fa-stop pictofixedwidth" aria-hidden="true"></i><?php echo dol_escape_htmltag($langs->trans('DocumentGenerationStop')); ?>
            </button>
            <button type="button" class="wpeo-button button-blue saturne-document-generation__dismiss" hidden><?php echo dol_escape_htmltag($langs->trans('DocumentGenerationDismiss')); ?></button>
            <button type="button" class="wpeo-button button-blue modal-close saturne-document-generation__hide"><?php echo dol_escape_htmltag($langs->trans('DocumentGenerationHide')); ?></button>
        </div>
    </div>
</div>
