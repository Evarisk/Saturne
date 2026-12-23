<?php

/* Copyright (C) 2022-2025 EVARISK <technique@evarisk.com>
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
 *  \defgroup   saturne     Module Saturne
 *  \brief      Saturne module descriptor.
 *
 *  \file       core/modules/modSaturne.class.php
 *  \ingroup    saturne
 *  \brief      Description and activation file for module Saturne
 */

include_once DOL_DOCUMENT_ROOT . '/core/modules/DolibarrModules.class.php';

/**
 *  Description and activation class for module Saturne
 */
class modSaturne extends DolibarrModules
{
    /**
     * Constructor. Define names, constants, directories, boxes, permissions
     *
     * @param DoliDB $db Database handler
     */
    public function __construct($db)
    {
        global $langs, $conf;
        $this->db = $db;

        require_once __DIR__ . '/../../lib/saturne_functions.lib.php';

        saturne_load_langs();

        // ID for module (must be unique).
        // Use here a free id (See in Home -> System information -> Dolibarr for list of used module id).
        $this->numero = 436318;

        // Key text used to identify module (for permissions, menus, etc...)
        $this->rights_class = 'saturne';

        // Family can be 'base' (core modules),'crm','financial','hr','projects','products','ecm','technic' (transverse modules),'interface' (link with external tools),'other','...'
        // It is used to group modules by family in module setup page
        $this->family = '';

        // Module position in the family on 2 digits ('01', '10', '20', ...)
        $this->module_position = '';

        // Gives the possibility for the module, to provide his own family info and position of this family (Overwrite $this->family and $this->module_position. Avoid this)
        $this->familyinfo = ['Evarisk' => ['position' => '01', 'label' => $langs->trans('Evarisk')]];

        // Module label (no space allowed), used if translation string 'ModulePriseoName' not found (Priseo is name of module).
        $this->name = preg_replace('/^mod/i', '', get_class($this));

        // Module description, used if translation string 'ModulePriseoDesc' not found (Priseo is name of module).
        $this->description = $langs->trans('SaturneDescription');
        // Used only if file README.md and README-LL.md not found.
        $this->descriptionlong = $langs->trans('SaturneDescriptionLong');

        // Author
        $this->editor_name = 'Evarisk';
        $this->editor_url  = 'https://evarisk.com/';

        // Possible values for version are: 'development', 'experimental', 'dolibarr', 'dolibarr_deprecated' or a version string like 'x.y.z'
        $this->version = '23.18.0';

        // Url to the file with your last numberversion of this module
        //$this->url_last_version = 'http://www.example.com/versionmodule.txt';

        // Key used in llx_const table to save module status enabled/disabled (where SATURNE is value of property name of module in uppercase)
        $this->const_name = 'MAIN_MODULE_' . strtoupper($this->name);

        // Name of image file used for this module.
        // If file is in theme/yourtheme/img directory under name object_pictovalue.png, use this->picto='pictovalue'
        // If file is in module/img directory under name object_pictovalue.png, use this->picto='pictovalue@module'
        // To use a supported fa-xxx css style of font awesome, use this->picto='xxx'
        $this->picto = 'saturne_color@saturne';

        // Define some features supported by module (triggers, login, substitutions, menus, css, etc...)
        $this->module_parts = [
            // Set this to 1 if module has its own trigger directory (core/triggers)
            'triggers' => 1,
            // Set this to 1 if module has its own login method file (core/login)
            'login' => 0,
            // Set this to 1 if module has its own substitution function file (core/substitutions)
            'substitutions' => 1,
            // Set this to 1 if module has its own menus handler directory (core/menus)
            'menus' => 0,
            // Set this to 1 if module overwrite template dir (core/tpl)
            'tpl' => 1,
            // Set this to 1 if module has its own barcode directory (core/modules/barcode)
            'barcode' => 0,
            // Set this to 1 if module has its own models' directory (core/modules/xxx)
            'models' => 0,
            // Set this to 1 if module has its own printing directory (core/modules/printing)
            'printing' => 0,
            // Set this to 1 if module has its own theme directory (theme)
            'theme' => 0,
            // Set this to relative path of css file if module has its own css file
            'css' => ['/saturne/css/scss/modules/picto/_picto.min.css'],
            // Set this to relative path of js file if module must load a js on all pages
            'js' => [
                '/saturne/js/saturne.js',
                '/saturne/js/modules/menu.js',
                '/saturne/js/modules/toolbox.js',
            ],
            // Set here all hooks context managed by module. To find available hook context, make a "grep -r '>initHooks(' *" on source code. You can also set hook context to 'all'
            'hooks' => [
                'all',
                'saturnepublicinterface',
                'emailtemplates',
                'usercard',
                'category',
                'categoryindex',
                'elementproperties',
                'saturnegetobjectsmetadata'
            ],
            // Set this to 1 if features of module are opened to external users
            'moduleforexternal' => 0,
        ];

        // Dependencies
        $modulesList = [
            'DigiQuali'        => 'digiquali',
            'DoliMeet'         => 'dolimeet', // Former name of Doliopi, kept for the installs not upgraded yet
            'Doliopi'          => 'doliopi',
            'DoliCar'          => 'dolicar',
            'ReedCRM'          => 'reedcrm',
            'DoliSIRH'         => 'dolisirh',
            'DigiriskDolibarr' => 'digiriskdolibarr',
            'EasyURL'          => 'easyurl',
            'DigiKanban'       => 'digikanban',
            'DoliLetter'       => 'doliletter',
            'Priseo'           => 'priseo',
            'Fraispro'         => 'fraispro',
            'SupplierContract' => 'suppliercontract',
        ];

        // Data directories to create when module is enabled.
        // Example: this->dirs = array("/saturne/temp","/saturne/subdir");
        $this->dirs = ['/saturne/temp'];

        // Config pages. Put here list of php page, stored into saturne/admin directory, to use to set up module.
        $this->config_page_url = ['setup.php@saturne'];

        // A condition to hide module
        $this->hidden = false;
        // List of module class names as string that must be enabled if this module is enabled. Example: array('always1'=>'modModuleToEnable1','always2'=>'modModuleToEnable2', 'FR1'=>'modModuleToEnableFR'...)
        // Modules utilises par le socle lui-meme, donc inutiles a redeclarer dans les modules metier :
        // ECM heberge la galerie medias ($conf->ecm->dir_output n'existe que si le module est actif),
        // Agenda porte l'onglet Evenements alimente par le trigger, Fckeditor rend les champs de type
        // html des objets Saturne et Categorie porte les tags et le filtre des listes generiques
        $this->depends = ['modECM', 'modAgenda', 'modFckeditor', 'modCategorie'];
        foreach ($modulesList as $moduleName => $moduleNameLowerCase) {
            $this->requiredby[] = 'mod' . $moduleName; // List of module class names as string to disable if this one is disabled. Example: array('modModuleToDisable1', ...)
        }
        $this->conflictwith = []; // List of module class names as string this module is in conflict with. Example: array('modModuleToDisable1', ...)

        // The language file dedicated to your module
        $this->langfiles = ['saturne@saturne'];

        // Prerequisites
        $this->phpmin = [7, 4]; // Minimum version of PHP required by module
        $this->need_dolibarr_version = [23, 0]; // Minimum version of Dolibarr required by module
        $this->max_dolibarr_version = [24, 0]; // Maximum version of Dolibarr supported by module

        // Messages at activation
        $this->warnings_activation = []; // Warning to show when we activate module. array('always'='text') or array('FR'='textfr','MX'='textmx'...)
        $this->warnings_activation_ext = []; // Warning to show when we activate an external module. array('always'='text') or array('FR'='textfr','MX'='textmx'...)

        // Constants
        // List of particular constants to add when module is enabled (key, 'chaine', value, desc, visible, 'current' or 'allentities', deleteonunactive)
        // Example: $this->const=array(1 => array('SATURNE_MYNEWCONST1', 'chaine', 'myvalue', 'This is a constant to add', 1),
        //                             2 => array('SATURNE_MYNEWCONST2', 'chaine', 'myvalue', 'This is another constant to add', 0, 'current', 1)
        // );
        $i = 0;
        $this->const = [
            // CONST MODULE
            $i++ => ['SATURNE_VERSION','chaine', $this->version, '', 0, 'current'],
            $i++ => ['SATURNE_DB_VERSION', 'chaine', $this->version, '', 0, 'current'],
            $i++ => ['SATURNE_ENABLE_PUBLIC_INTERFACE', 'integer', 1, '', 0, 'current'],
            $i++ => ['SATURNE_SHOW_COMPANY_LOGO', 'integer', 0, '', 0, 'current'],
            $i++ => ['SATURNE_USE_CAPTCHA', 'integer', 0, '', 0, 'current'],
            $i++ => ['SATURNE_USE_ALL_EMAIL_MODE', 'integer', 1, '', 0, 'current'],
            $i++ => ['SATURNE_USE_CREATE_DOCUMENT_ON_ARCHIVE', 'integer', 1, '', 0, 'current'],
            $i++ => ['SATURNE_ATTENDANTS_ADD_STATUS_MANAGEMENT', 'integer', 0, '', 0, 'current'],
            $i++ => ['SATURNE_MEDIA_GALLERY_SHOW_ALL_MEDIA_INFOS', 'integer', 0, '', 0, 'current'],
            $i++ => ['SATURNE_MEDIA_MAX_WIDTH_MINI', 'integer', 128, '', 0, 'current'],
            $i++ => ['SATURNE_MEDIA_MAX_HEIGHT_MINI', 'integer', 72, '', 0, 'current'],
            $i++ => ['SATURNE_MEDIA_MAX_WIDTH_SMALL', 'integer', 480, '', 0, 'current'],
            $i++ => ['SATURNE_MEDIA_MAX_HEIGHT_SMALL', 'integer', 270, '', 0, 'current'],
            $i++ => ['SATURNE_MEDIA_MAX_WIDTH_MEDIUM', 'integer', 854, '', 0, 'current'],
            $i++ => ['SATURNE_MEDIA_MAX_HEIGHT_MEDIUM', 'integer', 480, '', 0, 'current'],
            $i++ => ['SATURNE_MEDIA_MAX_WIDTH_LARGE', 'integer', 1280, '', 0, 'current'],
            $i++ => ['SATURNE_MEDIA_MAX_HEIGHT_LARGE', 'integer', 720, '', 0, 'current'],
            $i++ => ['SATURNE_DISPLAY_NUMBER_MEDIA_GALLERY', 'integer', 8, '', 0, 'current'],
            $i++ => ['SATURNE_MEDIA_RESOLUTION_USED', 'chaine', 'fullHD-1920x1080', '', 0, 'current'],
            $i++ => ['SATURNE_SHOW_PATCH_NOTE_FROM_GITHUB', 'integer', 1, '', 0, 'current'],

            // CONST DOLIBARR
            $i++ => ['MAIN_ALLOW_SVG_FILES_AS_IMAGES', 'integer', 1, '', 0, 'current'],
            $i++ => ['MAIN_CACHE_COUNT ', 'integer', 1, '', 0, 'current'],
            $i   => ['CATEGORY_EDIT_IN_MENU_NOT_IN_POPUP', 'integer', 1, '', 0, 'current']

        ];

        if (!isset($conf->saturne) || !isset($conf->saturne->enabled)) {
            $conf->saturne = new stdClass();
            $conf->saturne->enabled = 0;
        }

        // Array to add new pages in new tabs
        // Example:
        // $this->tabs[] = array('data'=>'objecttype:+tabname2:SUBSTITUTION_Title2:mylangfile@saturne:$user->rights->othermodule->read:/saturne/mynewtab2.php?id=__ID__',   // To add another new tab identified by code tabname2. Label will be result of calling all substitution functions on 'Title2' key.
        // $this->tabs[] = array('data'=>'objecttype:-tabname:NU:conditiontoremove');
        $this->tabs = [];

        // Permissions provided by this module
        $this->rights = [];
        $r = 0;

        /* SATURNE PERMISSIONS */
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->trans('LireModule', 'Saturne');
        $this->rights[$r][4] = 'lire';
        $this->rights[$r][5] = 1;
        $r++;
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->trans('ReadModule', 'Saturne');
        $this->rights[$r][4] = 'read';
        $this->rights[$r][5] = 1;
        $r++;

        /* ADMINPAGE PANEL ACCESS PERMISSIONS */
        $this->rights[$r][0] = $this->numero . sprintf('%02d', $r + 1);
        $this->rights[$r][1] = $langs->transnoentities('ReadAdminPage', 'Saturne');
        $this->rights[$r][4] = 'adminpage';
        $this->rights[$r][5] = 'read';

        // Main menu entries to add
        $this->menu = [];
        $r = 0;

        // The config entry opens the first tab of the module setup: the list of its features when it declares some
        // (lib/feature.lib.php), else setup.php, unless the module ranks another page first
        require_once __DIR__ . '/../../lib/feature.lib.php';
        $moduleConfigPages = ['digiriskdolibarr' => '/digiriskdolibarr/admin/config/riskassessmentdocument.php'];
        foreach ($modulesList as $moduleName => $moduleNameLowerCase) {
            if (!empty(saturne_features($moduleNameLowerCase))) {
                $moduleConfigPages[$moduleNameLowerCase] = '/saturne/admin/modules.php?module_name=' . $moduleName;
            }
        }

        foreach ($modulesList as $moduleName => $moduleNameLowerCase) {
            $this->menu[$r++] = [
                'fk_menu'  => 'fk_mainmenu=' . $moduleNameLowerCase,
                'type'     => 'left',
                'titre'    => $langs->transnoentities('ModuleConfig', $moduleName),
                'prefix'   => img_picto($langs->transnoentities('ModuleConfig', $moduleName), 'fontawesome_fa-cog_fas', 'class="pictofixedwidth"'),
                'mainmenu' => $moduleNameLowerCase,
                'leftmenu' => $moduleNameLowerCase . '_config',
                'url'      => $moduleConfigPages[$moduleNameLowerCase] ?? '/' . $moduleNameLowerCase . '/admin/setup.php',
                'langs'    => $moduleNameLowerCase . '@' . $moduleNameLowerCase,
                'position' => 2000 + $r,
                'enabled'  => 'isModEnabled(\'' . $moduleNameLowerCase . '\')',
                'perms'    => '$user->hasRight(\'' . $moduleNameLowerCase . '\', \'adminpage\', \'read\')',
                'target'   => '',
                'user'     => 2,
            ];

            $this->menu[$r++] = [
                'fk_menu'  => 'fk_mainmenu=' . $moduleNameLowerCase,
                'type'     => 'left',
                'titre'    => $langs->transnoentities('ModuleConfigSaturne'),
                'prefix'   => img_picto($langs->transnoentities('ModuleConfigSaturne'), 'fontawesome_fa-cog_fas', 'class="pictofixedwidth"'),
                'mainmenu' => $moduleNameLowerCase,
                'leftmenu' => $moduleNameLowerCase . '_saturne_config',
                'url'      => '/saturne/admin/setup.php',
                'langs'    => 'saturne@saturne',
                'position' => 2000 + $r,
                'enabled'  => 'isModEnabled(\'saturne\')',
                'perms'    => '$user->hasRight(\'saturne\', \'adminpage\', \'read\')',
                'target'   => '',
                'user'     => 2,
            ];

            $this->menu[$r++] = [
                'fk_menu'  => 'fk_mainmenu=' . $moduleNameLowerCase,
                'type'     => 'left',
                'titre'    => $langs->transnoentities('MinimizeMenu'),
                'prefix'   => img_picto($langs->transnoentities('MinimizeMenu'), 'fontawesome_fa-chevron-circle-left_fas', 'class="pictofixedwidth saturne-toggle-menu"'),
                'mainmenu' => $moduleNameLowerCase,
                'leftmenu' => $moduleNameLowerCase . '_minimizemenu',
                'url'      => '',
                'langs'    => $moduleNameLowerCase . '@' . $moduleNameLowerCase,
                'position' => 2000 + $r,
                'enabled'  => 'isModEnabled(\'' . $moduleNameLowerCase . '\')',
                'perms'    => '$user->hasRight(\'' . $moduleNameLowerCase . '\', \'read\')',
                'target'   => '',
                'user'     => 2,
            ];
        }
    }

    /**
     * Function called when module is enabled
     * The init function add constants, boxes, permissions and menus (defined in constructor) into Dolibarr database
     * It also creates data directories
     *
     * @param  string     $options Options when enabling module ('', 'noboxes')
     * @return int                 1 if OK, 0 if KO
     * @throws Exception
     */
    public function init($options = ''): int
    {
        global $conf, $langs, $user;

        // Dolibarr runs init() before activating $this->depends : activate them first
        if (saturne_activate_module_dependencies($this) < 0) {
            return -1;
        }

        // Permissions
        $this->remove($options);

        $sql = [];
        // Load sql sub folders
        $sqlFolder = scandir(__DIR__ . '/../../sql');
        foreach ($sqlFolder as $subFolder) {
            if (!preg_match('/\./', $subFolder)) {
                $this->_load_tables('/saturne/sql/' . $subFolder . '/');
            }
        }

        $result = $this->_load_tables('/saturne/sql/');
        if ($result < 0) {
            return -1; // Do not activate module if error 'not allowed' returned when loading module SQL queries (the _load_table run sql with run_sql with the error allowed parameter set to 'default')
        }

        dolibarr_set_const($this->db, 'SATURNE_VERSION', $this->version, 'chaine', 0, '', $conf->entity);
        dolibarr_set_const($this->db, 'SATURNE_VERSION_DB_VERSION', $this->version, 'chaine', 0, '', $conf->entity);

        // Load Saturne libraries
        require_once __DIR__ . '/../../class/saturnemail.class.php';

        $saturneMail = new SaturneMail($this->db);

        $saturneMail->position = 100;

        $emailTemplates = [
            'email_template_document' => [
                'type_template' => 'document',
                'label'         => 'ObjectEmailDocumentLabel',
                'topic'         => 'ObjectEmailDocumentTopic',
                'content'       => 'ObjectEmailDocumentContent'
            ],
            'email_template_global_signature' => [
                'type_template' => 'signature',
                'label'         => 'EmailGlobalSignatureLabel',
                'topic'         => 'EmailGlobalSignatureTopic',
                'content'       => 'EmailGlobalSignatureContent'
            ],
            'email_template_signature' => [
                'type_template' => 'signature',
                'label'         => 'EmailSignatureLabel',
                'topic'         => 'EmailSignatureTopic',
                'content'       => 'EmailSignatureContent'
            ]
        ];

        foreach ($emailTemplates as $emailTemplate => $emailTemplateData) {
            $saturneMail->entity        = 0;
            $saturneMail->module        = 'saturne';
            $saturneMail->type_template = 'saturne_' . $emailTemplateData['type_template'];
            $saturneMail->lang          = 'fr_FR';
            $saturneMail->datec         = $this->db->idate(dol_now());
            $saturneMail->label         = $langs->transnoentities($emailTemplateData['label']);
            $saturneMail->position++;
            $saturneMail->enabled       = "isModEnabled('saturne')";
            $saturneMail->topic         = $langs->transnoentities($emailTemplateData['topic']);
            $saturneMail->content       = $langs->transnoentities($emailTemplateData['content']);
            $saturneMail->joinfiles     = 1;
            if ($saturneMail->fetch(getDolGlobalInt('SATURNE_' . dol_strtoupper($emailTemplate))) == 0) {
                $emailTemplateID = $saturneMail->create($user);
                dolibarr_set_const($this->db, 'SATURNE_' . dol_strtoupper($emailTemplate), $emailTemplateID, 'integer', 0, '', $conf->entity);
            }
        }

        // Create extrafields during init
        $extraFieldsArrays = [
            'electronic_signature' => ['Label' => 'ElectronicSignature', 'type' => 'text', 'elementtype' => ['user'], 'position' => $this->numero . 10, 'list' => 1, 'entity' => 0, 'langfile' => 'saturne@saturne', 'enabled' => "isModEnabled('saturne') && isModEnabled('user')"],
            'auto_signature'       => ['Label' => 'AutoSignature', 'type' => 'boolean', 'elementtype' => ['user'], 'position' => $this->numero . 15, 'list' => 1, 'entity' => 0, 'langfile' => 'saturne@saturne', 'enabled' => "isModEnabled('saturne') && isModEnabled('user')"],
            'favorite'             => ['Label' => 'Favorite', 'type' => 'boolean', 'elementtype' => ['links', 'ecm_files'], 'position' => $this->numero . 20, 'list' => 0, 'entity' => 0, 'langfile' => 'saturne@saturne', 'enabled' => "isModEnabled('saturne')"]
        ];

        saturne_manage_extrafields($extraFieldsArrays);

        $result = $this->_init($sql, $options);
        if ($result > 0) {
            $conf->setValues($this->db);

            // Files of the objects validated while they stayed under (PROVn), before #1920, for every module built on
            // Saturne in this entity : each module does it again at its own update (index_view.tpl.php)
            require_once __DIR__ . '/../../lib/object.lib.php';
            foreach (saturne_get_dependent_modules() as $moduleName) {
                saturne_recover_prov_directories($moduleName);
            }
        }

        return $result;
    }

    /**
     * Function called when module is disabled
     * Remove from database constants, boxes and permissions from Dolibarr database
     * Data directories are not deleted
     *
     * @param  string $options Options when enabling module ('', 'noboxes')
     * @return int             1 if OK, 0 if KO
     */
    public function remove($options = ''): int
    {
        $sql = [];
        return $this->_remove($sql, $options);
    }
}
