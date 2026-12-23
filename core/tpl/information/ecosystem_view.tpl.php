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
 * \file    core/tpl/information/ecosystem_view.tpl.php
 * \ingroup saturne
 * \brief   Modules of an editor: one card per module, the ones of this installation first
 *
 * Rendered by admin/information.php (inherits its scope).
 * Expects: $langs, $editor, $editorLogoUrl, $enabledCount, $cardGroups.
 */

?>
<div class="saturne-information">
    <div class="saturne-information__head">
        <a class="saturne-information__brand" href="<?php echo $editor['website']; ?>" target="_blank" rel="noopener noreferrer"><img src="<?php echo dol_escape_htmltag($editorLogoUrl); ?>" alt="<?php echo $editor['name']; ?>"></a>
        <div class="saturne-information__intro">
            <div class="saturne-information__title"><?php echo $langs->trans('SaturneEcosystemEnabledCount', $enabledCount, count($editor['modules'])); ?></div>
            <div class="saturne-information__help"><?php echo $langs->trans('SaturneEcosystemHelp', $editor['name']); ?></div>
        </div>
        <div class="saturne-information__links">
            <a class="saturne-information__link" href="mailto:<?php echo $editor['email']; ?>"><i class="fas fa-envelope"></i><?php echo $langs->trans('SaturneEcosystemSupport'); ?></a>
            <a class="saturne-information__link" href="https://demodoli.digirisk.com" target="_blank" rel="noopener noreferrer" title="<?php echo dol_escape_htmltag($langs->trans('SaturneEcosystemDemoHelp')); ?>"><i class="fas fa-play"></i><?php echo $langs->trans('SaturneEcosystemDemo'); ?></a>
            <a class="saturne-information__link" href="<?php echo $editor['github']; ?>" target="_blank" rel="noopener noreferrer"><i class="fab fa-github"></i>GitHub</a>
        </div>
    </div>

    <?php foreach ($cardGroups as $groupLabel => $cards) : ?>
        <h3 class="saturne-information__group"><?php echo $langs->trans($groupLabel); ?></h3>
        <div class="saturne-information__grid">
            <?php foreach ($cards as $card) : ?>
                <div class="saturne-information-card<?php echo $card['enabled'] ? '' : ' saturne-information-card--off'; ?>">
                    <?php if ($card['logo'] !== '') : ?>
                        <img class="saturne-information-card__logo" src="<?php echo dol_escape_htmltag($card['logo']); ?>" alt="">
                    <?php else : ?>
                        <span class="saturne-information-card__icon"><i class="<?php echo $card['icon']; ?>"></i></span>
                    <?php endif; ?>
                    <div class="saturne-information-card__body">
                        <div class="saturne-information-card__top">
                            <span class="saturne-information-card__name"><?php echo dol_escape_htmltag($card['name']); ?></span>
                            <?php if ($card['version'] !== '') : ?>
                                <span class="saturne-information-card__version"><?php echo dol_escape_htmltag($card['version']); ?></span>
                            <?php endif; ?>
                            <?php if ($card['enabled']) : ?>
                                <span class="saturne-information-card__state badge badge-status4"><?php echo $langs->trans('SaturneEcosystemEnabled'); ?></span>
                            <?php elseif ($card['installed']) : ?>
                                <span class="saturne-information-card__state badge badge-status5"><?php echo $langs->trans('SaturneEcosystemDisabled'); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="saturne-information-card__description"><?php echo $card['description']; ?></div>
                        <div class="saturne-information-card__links">
                            <?php if ($card['wikiUrl'] !== '') : ?>
                                <a href="<?php echo dol_escape_htmltag($card['wikiUrl']); ?>" target="_blank" rel="noopener noreferrer"><?php echo $langs->trans('SaturneEcosystemDocumentation'); ?></a>
                            <?php endif; ?>
                            <?php if ($card['newsUrl'] !== '') : ?>
                                <a href="<?php echo dol_escape_htmltag($card['newsUrl']); ?>" target="_blank" rel="noopener noreferrer"><?php echo $langs->trans('SaturneEcosystemNews'); ?></a>
                            <?php endif; ?>
                            <?php if ($card['action']) : ?>
                                <a class="saturne-information-card__action" href="<?php echo dol_escape_htmltag($card['action']['url']); ?>"<?php echo $card['action']['external'] ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>><i class="<?php echo $card['action']['icon']; ?>"></i><?php echo $card['action']['label']; ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
