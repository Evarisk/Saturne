<?php
// Global variables definitions.
global $conf, $db, $langs, $hookmanager, $moduleName, $moduleNameLowerCase, $user;

// Load Dolibarr libraries.
require_once DOL_DOCUMENT_ROOT . '/core/lib/admin.lib.php';
require_once DOL_DOCUMENT_ROOT . '/core/lib/functions2.lib.php';

// Load Saturne libraries.
if (!isset($showDashboard) || $showDashboard === true) {
    require_once __DIR__ . '/../../../class/saturnedashboard.class.php';
}

// Load Module libraries.
require_once dol_buildpath('/' . $moduleNameLowerCase . '/core/modules/mod' . $moduleName . '.class.php');

// Load translation files required by the page.
saturne_load_langs();

// Get parameters.
$action = GETPOST('action', 'aZ09');

// Initialize technical objects.
$classname = 'mod' . $moduleName;
$modModule = new $classname($db);
if (!isset($showDashboard) || $showDashboard === true) {
    $dashboard = new SaturneDashboard($db, $moduleNameLowerCase);
}

$upload_dir = $conf->$moduleNameLowerCase->multidir_output[$conf->entity ?? 1];

$hookmanager->initHooks([$moduleNameLowerCase . 'index', 'globalcard']);

// Security check.
$permissiontoread = $user->hasRight($moduleNameLowerCase, 'read');
saturne_check_access($permissiontoread, null, true);

/*
 * Actions
*/

$parameters = [];
$reshook    = $hookmanager->executeHooks('doActions', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks.
if ($reshook < 0) {
    setEventMessages($hookmanager->error, $hookmanager->errors, 'errors');
}

if (empty($reshook)) {
    if ($action == 'close_notice') {
        dolibarr_set_const($db, strtoupper($moduleName) . '_SHOW_PATCH_NOTE', 0, 'integer', 0, '', $conf->entity);
    }

    // Actions adddashboardinfo, closedashboardinfo, generate_csv
    require_once __DIR__ . '/../actions/dashboard_actions.tpl.php';
}

/*
 * View
 */

$title   = $langs->trans('ModuleArea', $moduleName);
$helpUrl = 'FR:Module_' . $moduleName;

saturne_header(0, '', $title . ' ' . $modModule->version, $helpUrl);

$moduleJustUpdated   = strtoupper($moduleName) . '_JUST_UPDATED';
$moduleVersion       = strtoupper($moduleName) . '_VERSION';
$moduleShowPatchNote = strtoupper($moduleName) . '_SHOW_PATCH_NOTE';

$moduleUpdateNeededDolibarrVersion = '';
$moduleUpdateNeededSaturneVersion  = '';
$saturneVersion                    = '';

if (getDolGlobalString($moduleVersion) !== $modModule->version) {
    // init() is called here without the Dolibarr version check activateModule() makes first: once remove() has run, a refused init() leaves the module disabled in this entity
    $neededDolibarrVersion = $modModule->need_dolibarr_version ?? 0;
    // Same for Saturne, shipped separately: the module declares in need_saturne_version the oldest one its code runs on
    $neededSaturneVersion = $modModule->need_saturne_version ?? 0;
    if (is_array($neededSaturneVersion)) {
        require_once __DIR__ . '/../../modules/modSaturne.class.php';
        $saturneVersion = (new modSaturne($db))->version;
    }
    if (is_array($neededDolibarrVersion) && versioncompare(versiondolibarrarray(), $neededDolibarrVersion) < 0) {
        $moduleUpdateNeededDolibarrVersion = versiontostring($neededDolibarrVersion);
    } elseif (is_array($neededSaturneVersion) && versioncompare(explode('.', $saturneVersion), $neededSaturneVersion) < 0) {
        $moduleUpdateNeededSaturneVersion = versiontostring($neededSaturneVersion);
    } else {
        $modModule->remove();
        if ($modModule->init() > 0) {
            dolibarr_set_const($db, $moduleJustUpdated, 1, 'integer', 0, '', $conf->entity);
            dolibarr_set_const($db, $moduleShowPatchNote, 1, 'integer', 0, '', $conf->entity);

            // Files of the objects validated while they stayed under (PROVn), before #1920 : moved back at each update, a
            // single time when init() of the module already did it (#1939)
            require_once __DIR__ . '/../../../lib/object.lib.php';
            saturne_recover_prov_directories($moduleNameLowerCase);
        } else {
            setEventMessages($langs->trans('ModuleUpdateFailed', $moduleName, $modModule->version), array_filter(array_merge([$modModule->error], (array) $modModule->errors)), 'errors');
        }
    }
}

// Release notes of every version, read from GitHub when the modal opens (core/tpl/modal/modal_release_notes.tpl.php).
// A single button opens it: the one of the notice after an update, then the one of the title once the notice is closed.
// The title comes after the update above, which turns the notice on
$showReleaseNotes = getDolGlobalInt('SATURNE_SHOW_PATCH_NOTE_FROM_GITHUB') > 0;
$showPatchNote    = $showReleaseNotes && getDolGlobalInt($moduleShowPatchNote) > 0;
if ($showReleaseNotes) {
    // The repository stays on the server: the modal only names its module (core/ajax/release_notes.php)
    $_SESSION['saturne_release_notes_repository'][$moduleName] = !empty($moreParams['specialModuleNameLowerCase']) ? $moreParams['specialModuleNameLowerCase'] : $moduleNameLowerCase;

    if (!$showPatchNote) {
        $morehtmlright = ($morehtmlright ?? '') . dolGetButtonTitle($langs->trans('ReleaseNotes'), $langs->trans('ShowReleaseNotes'), 'fa fa-bullhorn', '#', '', 1, ['attr' => ['class' => 'saturne-release-notes-open'], 'forcenohideoftext' => 1]);
    }
}

// The nogreyscale class keeps the module's colored logo visible: Dolibarr v23 applies grayscale(90%) to fiche-title pictos (see style.scss override).
print load_fiche_titre($title . ' ' . $modModule->version, $morehtmlright ?? '', $moduleNameLowerCase . '_color.png@' . $moduleNameLowerCase, 0, '', 'nogreyscale');

if (dol_strlen($moduleUpdateNeededDolibarrVersion) > 0) : ?>
    <div class="wpeo-notice notice-warning">
        <div class="notice-content">
            <div class="notice-subtitle"><strong><?php echo $langs->trans('ModuleUpdate', $moduleName); ?></strong>
                <?php echo $langs->trans('ModuleUpdateNeedDolibarrVersion', $modModule->version, $moduleUpdateNeededDolibarrVersion, DOL_VERSION) ?>
            </div>
        </div>
    </div>
<?php endif;

if (dol_strlen($moduleUpdateNeededSaturneVersion) > 0) : ?>
    <div class="wpeo-notice notice-warning">
        <div class="notice-content">
            <div class="notice-subtitle"><strong><?php echo $langs->trans('ModuleUpdate', $moduleName); ?></strong>
                <?php echo $langs->trans('ModuleUpdateNeedSaturneVersion', $modModule->version, $moduleUpdateNeededSaturneVersion, $saturneVersion) ?>
            </div>
        </div>
    </div>
<?php endif;

if (getDolGlobalInt($moduleJustUpdated) === 1) : ?>
    <div class="wpeo-notice notice-success">
        <div class="notice-content">
            <div class="notice-subtitle"><strong><?php echo $langs->trans('ModuleUpdate', $moduleName); ?></strong>
                <?php echo $langs->trans('ModuleHasBeenUpdatedTo', $moduleName, $modModule->version) ?>
            </div>
        </div>
    </div>
    <?php dolibarr_set_const($db, $moduleJustUpdated, 0, 'integer', 0, '', $conf->entity);
endif;

if ($showPatchNote) : ?>
    <div class="wpeo-notice notice-info">
        <input type="hidden" name="token" value="<?php echo newToken(); ?>">
        <div class="notice-content">
            <div class="notice-title"><?php echo $langs->trans('ModulePatchNote', $moduleName, $modModule->version); ?>
                <div class="show-patchnote wpeo-button button-square-40 button-blue wpeo-tooltip-event saturne-release-notes-open" aria-label="<?php echo $langs->trans('ShowPatchNote'); ?>">
                    <i class="fas fa-list button-icon"></i>
                </div>
            </div>
        </div>
        <div class="notice-close notice-close-forever wpeo-tooltip-event" aria-label="<?php echo $langs->trans('DontShowPatchNote'); ?>" data-direction="left"><i class="fas fa-times"></i></div>
    </div>
<?php endif;

if ($showReleaseNotes) {
    require __DIR__ . '/../modal/modal_release_notes.tpl.php';
}

$parameters = [];
$reshook    = $hookmanager->executeHooks('saturneIndex', $parameters, $object, $action); // Note that $action and $object may have been modified by some hooks
if (empty($reshook)) {
    print $hookmanager->resPrint;
}

print '<div class="fichecenter">';

if (!isset($showDashboard) || $showDashboard === true) {
    $dashboard->show_dashboard($moreParams ?? []);
}

print '</div>';

// End of page
llxFooter();
$db->close();
