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
 * \file    core/tpl/feature/feature_disabled_view.tpl.php
 * \ingroup saturne
 * \brief   Shown in place of a page whose feature is off
 *
 * Rendered by saturne_feature_show_disabled() (inherits its scope).
 * Expects: $langs, $feature, $featureKey, $featureLabel, $missingDolibarr, $permissionToRead, $canEnable, $modulesUrl,
 * $backToPage.
 */

?>
<div class="saturne-feature-off">
    <span class="saturne-feature__icon"><i class="<?php echo $feature['icon']; ?>"></i></span>
    <div class="saturne-feature-off__title"><?php echo $langs->trans('SaturneFeatureIsDisabled', $featureLabel); ?></div>
    <div class="saturne-feature-off__help">
        <?php
        if ($missingDolibarr) {
            echo $langs->trans('SaturneFeatureNeedsDolibarr', $missingDolibarr);
        } else {
            echo $langs->trans($canEnable ? 'SaturneFeatureIsDisabledHelp' : 'SaturneFeatureIsDisabledAskAdmin');
        }
        ?>
    </div>
    <div class="saturne-feature-off__actions">
        <?php if ($canEnable) : ?>
            <form method="POST" action="<?php echo dol_escape_htmltag($modulesUrl); ?>">
                <input type="hidden" name="token" value="<?php echo newToken(); ?>">
                <input type="hidden" name="action" value="setfeature">
                <input type="hidden" name="feature" value="<?php echo $featureKey; ?>">
                <input type="hidden" name="state" value="1">
                <input type="hidden" name="backtopage" value="<?php echo dol_escape_htmltag($backToPage); ?>">
                <button type="submit" class="saturne-feature-off__enable"><?php echo $langs->trans('SaturneFeatureEnable'); ?></button>
            </form>
        <?php endif; ?>
        <?php if ($permissionToRead) : ?>
            <a href="<?php echo dol_escape_htmltag($modulesUrl); ?>"><?php echo $langs->trans('SaturneFeatureSeeModules'); ?></a>
        <?php endif; ?>
    </div>
</div>
