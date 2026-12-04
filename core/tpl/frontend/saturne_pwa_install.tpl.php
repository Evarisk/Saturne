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
 * \file    core/tpl/frontend/saturne_pwa_install.tpl.php
 * \ingroup saturne
 * \brief   "Install the application" banner of a module PWA, and the help sheet shown when the browser
 *          cannot install it from a button (iPhone, Firefox). Rendered hidden: js/modules/pwaInstall.js
 *          reveals it unless the application already runs installed. The banner has no outer margin,
 *          the page placing it gives the spacing.
 */

/**
 * The following vars must be defined :
 * Global   : $langs, $moduleName, $moduleNameLowerCase (set by the module main.inc.php)
 */

$pwaInstallAppName = dol_escape_htmltag($moduleName);
$pwaInstallIconUrl = dol_buildpath('/' . $moduleNameLowerCase . '/img/' . $moduleNameLowerCase . '_color_192.png', 1); ?>

<div class="saturne-pwa-install" data-module="<?php echo dol_escape_htmltag($moduleNameLowerCase); ?>">
    <img class="saturne-pwa-install__icon" src="<?php echo $pwaInstallIconUrl; ?>" alt="">
    <div class="saturne-pwa-install__text">
        <span class="saturne-pwa-install__title"><?php echo $langs->trans('SaturnePwaInstallTitle'); ?></span>
        <span class="saturne-pwa-install__description"><?php echo $langs->trans('SaturnePwaInstallDescription', $pwaInstallAppName); ?></span>
    </div>
    <button type="button" class="saturne-pwa-install__button" data-action="saturne-pwa-install"><?php echo $langs->trans('SaturnePwaInstallButton'); ?></button>
    <button type="button" class="saturne-pwa-install__dismiss" data-action="saturne-pwa-install-dismiss" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('SaturnePwaInstallLater')); ?>">
        <i class="fas fa-times"></i>
    </button>
</div>

<div class="saturne-pwa-install-overlay" data-action="saturne-pwa-install-help-close"></div>
<div class="saturne-pwa-install-help" role="dialog" aria-modal="true" aria-labelledby="saturne-pwa-install-help-title" data-platform="other">
    <div class="saturne-pwa-install-help__header">
        <span id="saturne-pwa-install-help-title" class="saturne-pwa-install-help__title"><?php echo $langs->trans('SaturnePwaInstallTitle'); ?></span>
        <button type="button" class="saturne-pwa-install-help__close" data-action="saturne-pwa-install-help-close" aria-label="<?php echo dol_escape_htmltag($langs->transnoentities('Close')); ?>">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <ol class="saturne-pwa-install-help__steps saturne-pwa-install-help__steps--ios">
        <li><i class="fas fa-share-square"></i><span><?php echo $langs->trans('SaturnePwaInstallIosStep1'); ?></span></li>
        <li><i class="far fa-plus-square"></i><span><?php echo $langs->trans('SaturnePwaInstallIosStep2'); ?></span></li>
        <li><i class="fas fa-check"></i><span><?php echo $langs->trans('SaturnePwaInstallIosStep3', $pwaInstallAppName); ?></span></li>
    </ol>

    <ol class="saturne-pwa-install-help__steps saturne-pwa-install-help__steps--other">
        <li><i class="fas fa-ellipsis-v"></i><span><?php echo $langs->trans('SaturnePwaInstallOtherStep1'); ?></span></li>
        <li><i class="fas fa-download"></i><span><?php echo $langs->trans('SaturnePwaInstallOtherStep2'); ?></span></li>
        <li><i class="fas fa-check"></i><span><?php echo $langs->trans('SaturnePwaInstallOtherStep3', $pwaInstallAppName); ?></span></li>
    </ol>

    <p class="saturne-pwa-install-help__note"><?php echo $langs->trans('SaturnePwaInstallAlreadyInstalled', $pwaInstallAppName); ?></p>
</div>
