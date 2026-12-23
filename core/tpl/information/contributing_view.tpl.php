<?php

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
 * \file    core/tpl/information/contributing_view.tpl.php
 * \ingroup saturne
 * \brief   How to contribute to Saturne: path of a change, commit types and issue labels, rules, checks, and what the modules reuse
 *
 * Rendered by admin/information.php (inherits its scope).
 * Expects: $langs, $guide, $repositoryUrl.
 */

?>
<div class="saturne-information">
    <div class="saturne-information__head">
        <div class="saturne-information__intro">
            <div class="saturne-information__title"><?php echo $langs->trans('SaturneContributingTitle'); ?></div>
            <div class="saturne-information__help"><?php echo $langs->trans('SaturneContributingHelp'); ?></div>
        </div>
        <div class="saturne-information__links">
            <a class="saturne-information__link" href="<?php echo $repositoryUrl; ?>/issues/new" target="_blank" rel="noopener noreferrer"><i class="fas fa-bug"></i><?php echo $langs->trans('SaturneContributingReport'); ?></a>
            <a class="saturne-information__link" href="<?php echo $repositoryUrl; ?>/issues" target="_blank" rel="noopener noreferrer"><i class="fas fa-list"></i><?php echo $langs->trans('SaturneContributingIssues'); ?></a>
            <a class="saturne-information__link" href="<?php echo $repositoryUrl; ?>" target="_blank" rel="noopener noreferrer"><i class="fab fa-github"></i><?php echo $langs->trans('SaturneContributingSource'); ?></a>
        </div>
    </div>

    <h3 class="saturne-information__group"><?php echo $langs->trans('SaturneContributingSteps'); ?></h3>
    <p class="saturne-information__help"><?php echo $langs->trans('SaturneContributingStepsHelp'); ?> <a href="<?php echo $guide['example']; ?>" target="_blank" rel="noopener noreferrer"><?php echo $langs->trans('SaturneContributingExample'); ?></a></p>
    <ol class="saturne-information__grid saturne-information__grid--steps">
        <?php foreach ($guide['steps'] as $index => $step) : ?>
            <li class="saturne-information-card">
                <span class="saturne-information-card__icon"><?php echo $index + 1; ?></span>
                <div class="saturne-information-card__body">
                    <div class="saturne-information-card__name"><?php echo $langs->trans($step['label']); ?></div>
                    <div class="saturne-information-card__description"><?php echo $langs->trans($step['help']); ?></div>
                    <code class="saturne-information__code"><?php echo dol_escape_htmltag($step['code']); ?></code>
                </div>
            </li>
        <?php endforeach; ?>
    </ol>

    <div class="saturne-information__columns">
        <?php foreach (['SaturneContributingTypes' => $guide['types'], 'SaturneContributingLabels' => $guide['labels']] as $wordsLabel => $words) : ?>
            <section>
                <h3 class="saturne-information__group"><?php echo $langs->trans($wordsLabel); ?></h3>
                <dl class="saturne-information__panel">
                    <?php foreach ($words as $word) : ?>
                        <div class="saturne-information__row saturne-information__row--words">
                            <dt>
                                <?php foreach ($word['codes'] as $code) : ?>
                                    <code class="saturne-information__code"><?php echo $code; ?></code>
                                <?php endforeach; ?>
                            </dt>
                            <dd><?php echo $langs->trans($word['help']); ?></dd>
                        </div>
                    <?php endforeach; ?>
                </dl>
            </section>
        <?php endforeach; ?>
        <section>
            <h3 class="saturne-information__group"><?php echo $langs->trans('SaturneContributingRules'); ?></h3>
            <ul class="saturne-information__panel">
                <?php foreach ($guide['rules'] as $rule) : ?>
                    <li class="saturne-information__row"><i class="fas fa-check"></i><span><?php echo $langs->trans($rule); ?></span></li>
                <?php endforeach; ?>
            </ul>
        </section>
        <section>
            <h3 class="saturne-information__group"><?php echo $langs->trans('SaturneContributingNaming'); ?></h3>
            <dl class="saturne-information__panel">
                <?php foreach ($guide['naming'] as $naming) : ?>
                    <div class="saturne-information__row">
                        <dt><?php echo $langs->trans($naming['label']); ?></dt>
                        <dd><span class="saturne-information__form"><?php echo $naming['form']; ?></span><code class="saturne-information__code"><?php echo dol_escape_htmltag($naming['example']); ?></code></dd>
                    </div>
                <?php endforeach; ?>
            </dl>
        </section>
    </div>

    <h3 class="saturne-information__group"><?php echo $langs->trans('SaturneContributingChecks'); ?></h3>
    <p class="saturne-information__help"><?php echo $langs->trans('SaturneContributingChecksHelp'); ?></p>
    <dl class="saturne-information__panel">
        <?php foreach ($guide['checks'] as $check) : ?>
            <div class="saturne-information__row saturne-information__row--check">
                <dt><?php echo $langs->trans($check['help']); ?></dt>
                <dd><code class="saturne-information__code"><?php echo dol_escape_htmltag($check['command']); ?></code></dd>
            </div>
        <?php endforeach; ?>
    </dl>

    <h3 class="saturne-information__group"><?php echo $langs->trans('SaturneContributingBlocks'); ?></h3>
    <p class="saturne-information__help"><?php echo $langs->trans('SaturneContributingBlocksHelp'); ?></p>
    <div class="saturne-information__grid">
        <?php foreach ($guide['blocks'] as $block) : ?>
            <a class="saturne-information-card saturne-information-card--link" href="<?php echo $repositoryUrl . '/tree/develop/' . $block['path']; ?>" target="_blank" rel="noopener noreferrer">
                <span class="saturne-information-card__icon"><i class="<?php echo $block['icon']; ?>"></i></span>
                <span class="saturne-information-card__body">
                    <span class="saturne-information-card__name"><?php echo $block['name']; ?></span>
                    <span class="saturne-information-card__description"><?php echo $langs->trans($block['help']); ?></span>
                </span>
            </a>
        <?php endforeach; ?>
    </div>
</div>
