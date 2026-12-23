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
 * \file    core/tpl/feature/feature_list_view.tpl.php
 * \ingroup saturne
 * \brief   Features of a module: one card and one switch per feature, by group. Each switch is a form of its own, so the
 *          page works without JavaScript; js/modules/feature.js sends them without leaving the page.
 *
 * Rendered by admin/modules.php (inherits its scope).
 * Expects: $langs, $permissiontowrite, $pageUrl, $features, $featureGroups, $enabledCount, $choices.
 */

?>
<div class="saturne-features">
    <div class="saturne-features__head">
        <div class="saturne-features__intro">
            <div class="saturne-features__count"><?php echo $langs->trans('SaturneFeatureEnabledCount', $enabledCount, count($features)); ?></div>
            <div class="saturne-features__help"><?php echo $langs->trans('SaturneFeatureModulesHelp'); ?></div>
        </div>
        <?php if ($permissiontowrite) : ?>
            <div class="saturne-features__choices">
                <?php foreach ($choices as $choiceKey => $choice) : ?>
                    <form method="POST" action="<?php echo dol_escape_htmltag($pageUrl); ?>"<?php echo $choice['confirm'] ? ' data-confirm="' . dol_escape_htmltag($choice['confirm']) . '"' : ''; ?>>
                        <input type="hidden" name="token" value="<?php echo newToken(); ?>">
                        <input type="hidden" name="action" value="setfeatures">
                        <input type="hidden" name="choice" value="<?php echo $choiceKey; ?>">
                        <button type="submit" class="saturne-features__choice" title="<?php echo dol_escape_htmltag($choice['help']); ?>">
                            <i class="<?php echo $choice['icon']; ?>"></i><?php echo $choice['label']; ?>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <?php foreach ($featureGroups as $featureGroup) : ?>
        <?php if ($featureGroup['label'] !== '') : ?>
            <h3 class="saturne-features__group"><?php echo $featureGroup['label']; ?></h3>
        <?php endif; ?>
        <div class="saturne-features__grid">
            <?php foreach ($featureGroup['cards'] as $featureKey => $card) : ?>
                <form method="POST" action="<?php echo dol_escape_htmltag($pageUrl); ?>" class="saturne-feature<?php echo $card['enabled'] ? '' : ' saturne-feature--off'; ?>" data-feature="<?php echo $featureKey; ?>">
                    <input type="hidden" name="token" value="<?php echo newToken(); ?>">
                    <input type="hidden" name="action" value="setfeature">
                    <input type="hidden" name="feature" value="<?php echo $featureKey; ?>">
                    <input type="hidden" name="state" value="<?php echo $card['enabled'] ? 0 : 1; ?>">

                    <span class="saturne-feature__icon"><i class="<?php echo $card['icon']; ?>"></i></span>
                    <div class="saturne-feature__body">
                        <div class="saturne-feature__label"><?php echo dol_escape_htmltag($card['label']); ?></div>
                        <div class="saturne-feature__description"><?php echo dol_escape_htmltag($card['description']); ?></div>
                        <div class="saturne-feature__facts">
                            <?php if ($card['missingDolibarr']) : ?>
                                <span class="saturne-feature__need"><?php echo $langs->trans('SaturneFeatureNeedsDolibarr', $card['missingDolibarr']); ?></span>
                            <?php elseif ($card['missingFeatures']) : ?>
                                <span class="saturne-feature__need"><?php echo $langs->trans('SaturneFeatureNeeds', $card['missingFeatures']); ?></span>
                            <?php elseif ($card['hasMissingKey']) : ?>
                                <span class="saturne-feature__need"><?php echo $langs->trans('SaturneFeatureNeedsKey'); ?></span>
                            <?php elseif ($card['isUnused']) : ?>
                                <span class="saturne-feature__need"><?php echo $langs->trans('SaturneFeatureNeverUsed'); ?></span>
                            <?php elseif ($card['usage']) : ?>
                                <span><?php echo dol_escape_htmltag($card['usage']); ?></span>
                            <?php endif; ?>
                            <?php if ($card['setupUrl']) : ?>
                                <a href="<?php echo dol_escape_htmltag($card['setupUrl']); ?>"><i class="fas fa-cog"></i><?php echo $langs->trans('SaturneFeatureSetup'); ?></a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <button type="submit" class="saturne-feature__switch" role="switch" aria-checked="<?php echo $card['enabled'] ? 'true' : 'false'; ?>" aria-label="<?php echo dol_escape_htmltag($card['label']); ?>"<?php echo !$permissiontowrite || $card['missingDolibarr'] ? ' disabled' : ''; ?>></button>
                </form>
            <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</div>
