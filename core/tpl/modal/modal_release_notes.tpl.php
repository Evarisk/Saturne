<?php

/* Copyright (C) 2026 EVARISK <technique@evarisk.com>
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
 * \file    core/tpl/modal/modal_release_notes.tpl.php
 * \ingroup saturne
 * \brief   Modal of the release notes of a module: its releases on GitHub, filtered by words and period, the notes of
 *          the one selected. Filled on opening by js/modules/releaseNotes.js from core/ajax/release_notes.php
 */

/**
 * The following vars must be defined:
 * Global   : $langs
 * Objects  : $modModule
 * Variable : $moduleName
 */

$releaseNotesMonths = [];
for ($releaseNotesMonth = 1; $releaseNotesMonth <= 12; $releaseNotesMonth++) {
    $releaseNotesMonths[$releaseNotesMonth] = $langs->transnoentities('Month' . sprintf('%02d', $releaseNotesMonth));
}

// The %s are filled by the JS: given back as they are, transnoentities() would replace them by nothing
$releaseNotesTranslations = [
    'installed'   => $langs->transnoentities('ReleaseNotesInstalled'),
    'newer'       => $langs->transnoentities('ReleaseNotesNewer'),
    'prerelease'  => $langs->transnoentities('ReleaseNotesPrerelease'),
    'count'       => $langs->transnoentities('ReleaseNotesCount', '%s'),
    'count-one'   => $langs->transnoentities('ReleaseNotesCountOne'),
    'count-none'  => $langs->transnoentities('ReleaseNotesCountNone'),
    'newer-count' => $langs->transnoentities('ReleaseNotesNewerCount', '%s'),
    'up-to-date'  => $langs->transnoentities('ReleaseNotesUpToDate'),
    'stale'       => $langs->transnoentities('ReleaseNotesStale', '%s'),
    'unreachable' => $langs->transnoentities('ReleaseNotesUnreachable'),
    'empty'       => $langs->transnoentities('ReleaseNotesEmpty'),
];
?>

<div class="wpeo-modal saturne-release-notes" id="patch-note"
    data-url="<?php echo dol_escape_htmltag(dol_buildpath('/saturne/core/ajax/release_notes.php', 1)); ?>"
    data-token="<?php echo newToken(); ?>"
    data-module="<?php echo dol_escape_htmltag($moduleName); ?>"
    data-installed="<?php echo dol_escape_htmltag($modModule->version); ?>"
    data-locale="<?php echo dol_escape_htmltag(str_replace('_', '-', $langs->defaultlang)); ?>"
    <?php foreach ($releaseNotesTranslations as $releaseNotesKey => $releaseNotesTranslation) : ?>
    data-trans-<?php echo $releaseNotesKey; ?>="<?php echo dol_escape_htmltag($releaseNotesTranslation); ?>"
    <?php endforeach; ?>>
    <div class="modal-container wpeo-modal-event" role="dialog" aria-labelledby="saturne-release-notes-title">
        <div class="saturne-release-notes__head">
            <span class="saturne-release-notes__head-icon"><i class="fas fa-bullhorn"></i></span>
            <div class="saturne-release-notes__head-text">
                <h2 class="saturne-release-notes__head-title" id="saturne-release-notes-title"><?php echo $langs->trans('ReleaseNotesOf', $moduleName); ?></h2>
                <p class="saturne-release-notes__head-meta">
                    <?php echo $langs->trans('ReleaseNotesYourVersion', '<strong>' . dol_escape_htmltag($modModule->version) . '</strong>'); ?>
                    <span class="saturne-release-notes__summary"></span>
                </p>
            </div>
            <button type="button" class="saturne-release-notes__close modal-close" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('CloseModal')); ?>"><i class="fas fa-times"></i></button>
        </div>

        <div class="saturne-release-notes__layout">
            <aside class="saturne-release-notes__sidebar">
                <div class="saturne-release-notes__filters">
                    <label class="saturne-release-notes__search">
                        <i class="fas fa-search"></i>
                        <input type="search" class="saturne-release-notes__search-input" placeholder="<?php echo dol_escape_htmltag($langs->transnoentities('ReleaseNotesSearch')); ?>" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('ReleaseNotesSearch')); ?>" autocomplete="off">
                    </label>
                    <div class="saturne-release-notes__period">
                        <select class="saturne-release-notes__year" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('Year')); ?>">
                            <option value=""><?php echo $langs->trans('ReleaseNotesAllYears'); ?></option>
                        </select>
                        <select class="saturne-release-notes__month" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('Month')); ?>">
                            <option value=""><?php echo $langs->trans('ReleaseNotesAllMonths'); ?></option>
                            <?php foreach ($releaseNotesMonths as $releaseNotesMonth => $releaseNotesMonthLabel) : ?>
                                <option value="<?php echo $releaseNotesMonth; ?>"><?php echo dol_escape_htmltag($releaseNotesMonthLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="saturne-release-notes__filters-footer">
                        <span class="saturne-release-notes__count"></span>
                        <button type="button" class="saturne-release-notes__reset" hidden><?php echo $langs->trans('ReleaseNotesResetFilters'); ?></button>
                    </div>
                </div>
                <ul class="saturne-release-notes__list" role="listbox" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('ReleaseNotesVersions')); ?>"></ul>
            </aside>

            <section class="saturne-release-notes__detail" aria-live="polite">
                <header class="saturne-release-notes__detail-head" hidden>
                    <div class="saturne-release-notes__detail-line">
                        <span class="saturne-release-notes__detail-version"></span>
                        <span class="saturne-release-notes__detail-badges"></span>
                        <a class="saturne-release-notes__detail-link" target="_blank" rel="noopener noreferrer" href="#">
                            <?php echo $langs->trans('ReleaseNotesOnGitHub'); ?> <i class="fas fa-external-link-alt"></i>
                        </a>
                    </div>
                    <h3 class="saturne-release-notes__detail-title"></h3>
                    <p class="saturne-release-notes__detail-date"></p>
                </header>
                <div class="saturne-release-notes__message" hidden>
                    <i class="fas fa-cloud"></i>
                    <p class="saturne-release-notes__message-text"></p>
                    <a class="saturne-release-notes__message-link" target="_blank" rel="noopener noreferrer" href="#" hidden><?php echo $langs->trans('ReleaseNotesOnGitHub'); ?> <i class="fas fa-external-link-alt"></i></a>
                </div>
                <div class="saturne-release-notes__body"></div>
            </section>
        </div>

        <div class="saturne-release-notes__foot">
            <button type="button" class="saturne-release-notes__nav saturne-release-notes__previous" disabled>
                <i class="fas fa-chevron-left"></i>
                <span><?php echo $langs->trans('ReleaseNotesPrevious'); ?></span>
                <strong class="saturne-release-notes__nav-tag"></strong>
            </button>
            <span class="saturne-release-notes__hint"><?php echo $langs->trans('ReleaseNotesKeyboardHint'); ?></span>
            <button type="button" class="saturne-release-notes__nav saturne-release-notes__next" disabled>
                <strong class="saturne-release-notes__nav-tag"></strong>
                <span><?php echo $langs->trans('ReleaseNotesNext'); ?></span>
                <i class="fas fa-chevron-right"></i>
            </button>
        </div>
    </div>
</div>
