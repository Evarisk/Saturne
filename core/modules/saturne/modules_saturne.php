<?php

/* Copyright (C) 2021-2025 EVARISK <technique@evarisk.com>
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
 * or see https://www.gnu.org/
 */

/**
 * \file    core/modules/saturne/modules_saturne.php
 * \ingroup saturne
 * \brief   File that contains parent class for saturne numbering models and saturne documents models.
 */

/**
 *  Parent class to manage saturne numbering rules.
 */
abstract class ModeleNumRefSaturne
{
    /**
     * Dolibarr version of the loaded numbering module ref.
     * @var string
     */
    public string $version = 'dolibarr'; // 'development', 'experimental', 'dolibarr'.

    /**
     * @var string Numbering module ref prefix.
     */
    public string $prefix = '';

    /**
     * @var string Numbering module ref suffix.
     */
    public string $suffix = '';

    /**
     * @var string Name.
     */
    public string $name = '';

    /**
     * @var string Error code (or message).
     */
    public string $error = '';

    /**
     * Return if a module can be used or not.
     *
     * @return bool true if module can be used.
     */
    public function isEnabled(): bool
    {
        return true;
    }

    /**
     * Returns the default description of the numbering template.
     *
     * @return string Text with description.
     */
    public function info(): string
    {
        global $langs;

        return $langs->trans('StandardModel', $this->prefix);
    }

    /**
     *    Return last value
     *
     * @param Object $object Object we need next value for
     * @return string                Value if KO, <0 if KO
     * @throws Exception
     */
    public function getLastValue(object $object)
    {
        global $db, $conf;

        // first we get the max value
        $posindice = strlen($this->prefix) + 1;
        $sql       = "SELECT MAX(CAST(SUBSTRING(ref FROM " . $posindice . ") AS SIGNED)) as max";
        $sql      .= ' FROM ' . MAIN_DB_PREFIX . $object->table_element;
        $sql      .= " WHERE ref LIKE '" . $db->escape($this->prefix) . "%'";
        if ($object->ismultientitymanaged == 1) {
            $sql .= " AND entity = " . $conf->entity;
        }
        $sql .= " ORDER BY rowid DESC LIMIT 1";

        $resql = $db->query($sql);

        if ($resql) {
            $obj = $db->fetch_object($resql);
        } else {
            dol_syslog(get_class($this) . '::getLastValue', LOG_DEBUG);
            return '-1';
        }
        return $this->prefix . $obj->max;
    }

    /**
     * Checks if the numbers already in the database do not
     * cause conflicts that would prevent this numbering working.
     *
     * @param  object $object Object we need next value for.
     * @return bool           False if conflicted, true if OK.
     */
    public function canBeActivated(object $object): bool
    {
        global $conf, $langs, $db;

        $coyymm = '';
        $max = '';

        $posIndice = strlen($this->prefix) + 6;
        $sql = 'SELECT MAX(CAST(SUBSTRING(ref FROM ' . $posIndice . ') AS SIGNED)) as max';
        $sql .= ' FROM ' . MAIN_DB_PREFIX . $object->table_element;
        $sql .= " WHERE ref LIKE '" . $db->escape($this->prefix) . "____-%'";
        if ($object->ismultientitymanaged == 1) {
            $sql .= ' AND entity = ' . $conf->entity;
        }

        $resql = $db->query($sql);
        if ($resql) {
            $row = $db->fetch_row($resql);
            if ($row) {
                $coyymm = substr($row[0], 0, 6);
                $max = $row[0];
            }
        }
        if ($coyymm && !preg_match('/' . $this->prefix . '[0-9][0-9][0-9][0-9]/i', $coyymm)) {
            $this->error = $langs->trans('ErrorNumRefModel', $max);
            return false;
        }

        return true;
    }

    /**
     * Return next free value.
     *
     * @param  object    $object Object we need next value for.
     * @return string            Value if OK, <0 if KO.
     * @throws Exception
     */
    public function getNextValue(object $object)
    {
        global $db, $conf;

        $sqlLike    = '____-%';
        $suffixSize = 4;

        // First we get the max value
        $posIndice = dol_strlen($this->prefix) + dol_strlen($sqlLike);
        $sql = 'SELECT MAX(CAST(SUBSTRING(ref FROM ' . $posIndice . ') AS SIGNED)) as max';
        $sql .= ' FROM ' . MAIN_DB_PREFIX . $object->table_element;
        $sql .= " WHERE ref LIKE '" . $db->escape($this->prefix) . $sqlLike . "'";
        if ($object->ismultientitymanaged == 1) {
            $sql .= ' AND entity = ' . $conf->entity;
        }

        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            if ($obj) {
                $max = intval($obj->max);
            } else {
                $max = 0;
            }
        } else {
            dol_syslog(get_class($this) . '::getNextValue', LOG_DEBUG);
            return '-1';
        }

        $date = !empty($object->date_creation) ? $object->date_creation : dol_now();
        $yymm = dol_print_date($date, "%y%m");

        if ($max >= (pow(10, 4) - 1)) {
            $num = $max + 1; // If counter > 9999, we do not format on 4 chars, we take number as it is
        } else {
            $num = sprintf('%0' . $suffixSize . 's', $max + 1);
        }

        dol_syslog(get_class($this) . '::getNextValue return ' . $this->prefix . $yymm . '-' . $num);
        return $this->prefix . $yymm . '-' . $num;
    }

    /**
     * Returns version of numbering module.
     *
     * @return string Value.
     */
    public function getVersion(): string
    {
        global $langs;

        if ($this->version == 'development') {
            return $langs->trans('VersionDevelopment');
        }
        if ($this->version == 'experimental') {
            return $langs->trans('VersionExperimental');
        }
        if ($this->version == 'dolibarr') {
            return DOL_VERSION;
        }
        if ($this->version) {
            return $this->version;
        }
        return $langs->trans('NotAvailable');
    }
}

/**
 *  Parent class to manage custom numbering rules.
 */
abstract class CustomModeleNumRefSaturne extends ModeleNumRefSaturne
{
    /**
     *  Return description of module
     *
     *  @return     string      Texte descripif
     */
    public function info(): string
    {

        global $conf, $langs, $db, $moduleNameLowerCase;

        $langs->load("bills");

        $form = new Form($db);
        $className = get_class($this);

        $modName = str_replace('mod_', '', $className);
        $confName = strtoupper($moduleNameLowerCase . '_' . $modName . '_ADDON');

        $texte = $langs->trans('GenericNumRefModelDesc') . "<br>\n";
        $texte .= '<form action="' . $_SERVER['PHP_SELF'] . '?module_name=' . $moduleNameLowerCase . '" method="POST">';
        $texte .= '<input type="hidden" name="token" value="' . newToken() . '">';
        $texte .= '<input type="hidden" name="action" value="update_mask">';
        $texte .= '<input type="hidden" name="mask" value="' . $confName . '">';
        $texte .= '<table class="nobordernopadding" width="100%">';

        $tooltip = $langs->trans("SaturneGenericMaskCodes");

        // Parametrage du prefix
        $texte .= '<tr><td>' . $langs->trans("Mask") . ':</td>';
        $texte .= '<td class="right">' . $form->textwithpicto('<input type="text" class="flat minwidth175" name="addon_value" value="' . ($conf->global->$confName ?? '') . '">', $tooltip, 1, 'help') . '</td>';

        $texte .= '<td class="left" rowspan="2">&nbsp; <input type="submit" class="button button-edit" name="Button"value="' . $langs->trans("Modify") . '"></td>';

        $texte .= '</tr>';

        $texte .= '</table>';
        $texte .= '</form>';

        return $texte;
    }

    /**
     *    Return last value
     *
     * @param Object $object Object we need next value for
     * @return string                Value if KO, <0 if KO
     * @throws Exception
     */
    public function getLastValue(object $object)
    {
        $nextValue = $this->getNextValue($object);

        $nextValueSuffix = preg_replace('/' . $this->prefix . '/', '', $nextValue);
        $nextValueNumber = ltrim($nextValueSuffix, '0');
        $nextValueNumber -= 1;

        $nextValueSuffixLength = dol_strlen($nextValueSuffix);
        $nextValueNumberLength = dol_strlen((string) $nextValueNumber);

        $zeroString = '';
        for ($i = 0; $i < ($nextValueSuffixLength - $nextValueNumberLength); $i++) {
            $zeroString .= '0';
        }

        return $this->prefix . $zeroString . $nextValueNumber;
    }

    /**
     *  Return next value
     *
     *  @return string                  Value if OK, 0 if KO
     */
    public function getNextValue(object $object): string
    {
        global $db, $conf;

        $underscoreString = '';
        for ($i = 1; $i < dol_strlen($this->suffix); $i++) {
            $underscoreString .= '_';
        }
        $sqlLike = $underscoreString . '%';
        $suffixSize = dol_strlen($this->suffix);

        // First we get the max value.
        // The counter starts right after the prefix: SUBSTRING must not skip the LIKE placeholders,
        // otherwise MAX() only reads the last digits of the ref and the counter loops on itself.
        $posIndice = dol_strlen($this->prefix) + 1;
        $sql = 'SELECT MAX(CAST(SUBSTRING(ref FROM ' . $posIndice . ') AS SIGNED)) as max';
        $sql .= ' FROM ' . MAIN_DB_PREFIX . $object->table_element;
        $sql .= " WHERE ref LIKE '" . $db->escape($this->prefix) . $sqlLike . "'";
        if ($object->ismultientitymanaged == 1) {
            $sql .= ' AND entity = ' . $conf->entity;
        }

        $resql = $db->query($sql);
        if ($resql) {
            $obj = $db->fetch_object($resql);
            if ($obj) {
                $max = intval($obj->max);
            } else {
                $max = 0;
            }
        } else {
            dol_syslog(get_class($this) . '::getNextValue', LOG_DEBUG);
            return '-1';
        }

        if ($max >= (pow(10, 4) - 1)) {
            $num = $max + 1; // If counter > 9999, we do not format on 4 chars, we take number as it is.
        } else {
            $num = sprintf('%0' . $suffixSize . 's', $max + 1);
        }

        dol_syslog(get_class($this) . '::getNextValue return ' . $this->prefix . $num);
        return $this->prefix . $num;
    }

    /**
     * Set prefix and suffix for custom value
     *
     * @param string $moduleNameLowerCase Module name
     * @param string $objectType          Object element type
     */
    public function setCustomValue(string $moduleNameLowerCase, string $objectType)
    {
        $refMod = getDolGlobalString(dol_strtoupper($moduleNameLowerCase .  '_' . $objectType .  '_' . $this->name) . '_ADDON');
        if (dol_strlen($refMod)) {
            $refModSplitted = preg_split('/\{/', $refMod);
            if (is_array($refModSplitted) && !empty($refModSplitted)) {
                $suffix       = preg_replace('/}/', '', $refModSplitted[1]);
                $this->prefix = $refModSplitted[0];
                $this->suffix = $suffix;
            }
        }
    }
}

require_once DOL_DOCUMENT_ROOT . '/core/class/commondocgenerator.class.php';

/**
 * Parent class for documents models.
 */
class SaturneDocumentModel extends CommonDocGenerator
{
    /**
     * @var array Minimum version of PHP required by module.
     * e.g.: PHP ≥ 5.5 = array(5, 5)
     */
    public $phpmin = [7, 4];

    /**
     * @var string Dolibarr version of the loaded document.
     */
    public $version = 'dolibarr';

    /**
     * @var string Module.
     */
    public string $module = '';

    /**
     * @var string Document type is the name of the file without suffix.
     */
    public string $document_type = '';

    /**
     * Height of one line of text, in the document unit. Each generator sets the value that
     * suits its layout, in its own constructor. It is declared here because six generators
     * across two modules were assigning it while no class ever declared it, which makes it
     * a dynamic property - deprecated since PHP 8.2, removed in PHP 9.
     *
     * @var float
     */
    public float $height = 5;

    /**
     * @var array RGB background colour of the title banner drawn by drawTable().
     */
    public array $tableTitleColor = [42, 157, 143];

    /**
     * @var float Height of that title banner, in the document unit.
     */
    public float $tableTitleHeight = 8;

    /**
     * @var string Horizontal alignment of the title inside its banner.
     */
    public string $tableTitleAlign = 'C';

    /**
     * @var array RGB background colour of the label cells, empty to leave them unfilled.
     */
    public array $tableLabelFillColor = [];

    /**
     * @var string Alignment of a cell whose column says nothing in the 'align' key.
     */
    public string $tableDefaultAlign = 'C';

    /**
     * @var float Subtracted from the document font size to get the font size of the cells.
     */
    public float $tableCellFontSizeOffset = 2;

    /**
     * @var float Vertical space left after a table, in the document unit.
     */
    public float $tableSpaceAfter = 0;

    /**
     * @var bool Start a table on a new page rather than let its first rows sit alone at the
     *           bottom of the current one. Only worth it for a table shorter than a page.
     */
    public bool $keepTableTogether = false;

    /**
     * @var bool Write the NoData label in an empty cell instead of leaving it blank.
     */
    public bool $tableFillEmptyCells = false;

    /**
     * Age in seconds past which a file of the temporary directory is a leftover of an interrupted generation: no
     * generation lasts that long, the PHP time limit stops it before
     */
    public const TEMP_FILE_LIFETIME = 3600;

    /**
     * @var string[] Temporary files of the generation running, given by getTempFilePath(), deleted when it ends.
     */
    protected array $tempFiles = [];

    /**
     * Constructor.
     *
     * @param  DoliDB $db                  Database handler.
     * @param  string $moduleNameLowerCase Module name.
     * @param  string $objectDocumentType  Object document type.
     */
    public function __construct(DoliDB $db, string $moduleNameLowerCase = 'saturne', string $objectDocumentType = 'saturne_documents')
    {
        global $langs;

        parent::__construct($db);

        require_once DOL_DOCUMENT_ROOT . '/core/lib/pdf.lib.php';

        $this->module         = $moduleNameLowerCase;
        $this->document_type  = $objectDocumentType;
        $this->name           = $langs->transnoentities('ODTDefaultTemplateName');
        $this->custom_name    = $langs->transnoentities('CustomODT');
        $this->description    = $langs->transnoentities('DocumentModelOdt');
        $this->custom_info    = false; //@todo remove info method in doc class for better management of custom_info
        $this->scandir        = dol_strtoupper($this->module) . '_' . dol_strtoupper($this->document_type) . '_ADDON_ODT_PATH';        // Name of constant that is used to save list of directories to scan.
        $this->custom_scandir = dol_strtoupper($this->module) . '_' . dol_strtoupper($this->document_type) . '_CUSTOM_ADDON_ODT_PATH';

        // Page size for A4 format.
        $this->type         = 'odt';
        $formatArray        = pdf_getFormat();
        $this->page_largeur = $formatArray['width'];
        $this->page_hauteur = $formatArray['height'];
        $this->format       = [$this->page_largeur, $this->page_hauteur];
        $this->marge_gauche = getDolGlobalInt('MAIN_PDF_MARGIN_LEFT', 10);
        $this->marge_droite = getDolGlobalInt('MAIN_PDF_MARGIN_RIGHT', 10);
        $this->marge_haute  = getDolGlobalInt('MAIN_PDF_MARGIN_TOP', 10);
        $this->marge_basse  = getDolGlobalInt('MAIN_PDF_MARGIN_BOTTOM', 10);

        $this->option_logo      = 1; // Display logo.
        $this->option_multilang = 1; // Available in several languages.
    }

    /**
     * Return list of active generation modules
     *
     * @param  DoliDB $db                Database handler
     * @param  string $type              Document type
     * @param  int    $maxfilenamelength Max length of value to show
     *
     * @return array|int                 List of templates
     * @throws Exception
     */
    public static function liste_modeles(DoliDB $db, string $type, int $maxfilenamelength = 0)
    {
        require_once __DIR__ . '/../../../lib/saturne_functions.lib.php';
        return saturne_get_list_of_models($db, $type, $maxfilenamelength);
    }

    /**
     * Return description of document model
     *
     * @param  Translate $langs Lang object to use for output
     *
     * @return string           Description
     */
    public function info(Translate $langs): string
    {
        global $conf;

        require_once __DIR__ . '/../../../lib/documents.lib.php';

        $confName = (!$this->custom_info ? $this->scandir : $this->custom_scandir);

        $info = $this->description . ' . <br>';
        $info .= '<form action="' . $_SERVER['PHP_SELF'] . '?module_name=' . $this->module . '#' . $this->document_type . '" method="POST"' . ($this->custom_info ? ' enctype="multipart/form-data"' : '') . '>';
        $info .= '<input type="hidden" name="token" value="' . newToken() . '">';
        $info .= '<input type="hidden" name="action" value="setModuleOptions">';
        $info .= '<input type="hidden" name="keyforuploaddir" value="' . $confName . '">';

        // List of directories area
        $infoTitle   = $langs->trans('ListOfDirectories');
        $listOfDir   = explode(',', preg_replace('/[\r\n]+/', ',', trim($conf->global->$confName)));
        $listOfFiles = [];
        foreach ($listOfDir as $key => $tmpDir) {
            $tmpDir = saturne_resolve_template_dir($tmpDir);
            if (!$tmpDir) {
                unset($listOfDir[$key]);
                continue;
            }
            if (!is_dir($tmpDir)) {
                $infoTitle .= img_warning($langs->trans('ErrorDirNotFound', $tmpDir), '');
            } else {
                $tmpFiles = dol_dir_list($tmpDir, 'files', 0, '\.(ods|odt)');
                if (count($tmpFiles)) {
                    $listOfFiles = array_merge($listOfFiles, $tmpFiles);
                }
            }
        }

        // Scan directories
        $nbFiles = count($listOfFiles);
        if (!empty($conf->global->$confName)) {
            $info .= $langs->trans('NumberOfModelFilesFound') . ': <b>';
            $info .= count($listOfFiles);
            $info .= '</b>';
        }

        if ($nbFiles) {
            $info .= '<div class="file-generation">';
            foreach ($listOfFiles as $file) {
                // Show list of found files
                $path = dol_buildpath('/' . $this->module . '/documents/', 2) . 'temp/';
                $info .= '<input type="hidden" class="template-name" value="' .  $file['name'] . '">';
                $info .= '<input type="hidden" class="template-type" value="' . $file['level1name'] . '">';
                $info .= '<input type="hidden" class="template-path" value="' . $path . '">';
                $info .= '- ' . $file['name'];
                if (!$this->custom_info) {
                    $info .= ' <a class="wpeo-button button-blue download-template" style="padding: 1px 2px;">' . img_picto('', 'download') . '</a>';
                } else {
                    $info .= ' <a class="wpeo-button button-blue" style="padding: 1px 2px;" href="' . DOL_URL_ROOT . '/document.php?modulepart=ecm&attachment=1&entity=' . $conf->entity . '&file=' . $this->module . '/' . dol_strtolower($this->document_type) . '/' . $file['name'] . '">' . img_picto('', 'fontawesome_fa-download_fas_#ffffff') . '</a>';
                    $info .= ' <a class="wpeo-button button-red" style="padding: 1px 2px;" href="' . $_SERVER['PHP_SELF'] . '?module_name=' . $this->module . '&modulepart=ecm&keyforuploaddir=' . $confName . '&action=deletefile&token=' . newToken() . '&file=' . urlencode(basename($file['name'])) . '&type=' . $this->document_type . '">' . img_picto('', 'fontawesome_fa-trash_fas_#ffffff') . '</a>';
                }
                $info .= '<br>';
            }
            $info .= '</div>';
        }

        if ($this->custom_info) {
            // Add input to upload a new template file
            $info .= '<div>' . $langs->trans('UploadNewTemplate') . ' <input type="file" name="userfile">';
            $info .= '<input type="submit" class="button" name="upload" value="' . dol_escape_htmltag($langs->trans('Upload')) . '">';
            $info .= '</div>';
        }

        $info .= '</form>';

        return $info;
    }

    /**
     * Set tmparray vars
     *
     * @param  array       $tmpArray    Temp array contains all document data
     * @param  Odf|Segment $listLines   Object to fill with data to convert in ODT Segment
     * @param  Translate   $outputLangs Lang object to use for output
     * @param  bool        $segmentVars It's ODT Segment or not
     *
     * @throws Exception
     */
    public static function setTmpArrayVars(array $tmpArray, $listLines, Translate $outputLangs, bool $segmentVars = true)
    {
        unset($tmpArray['object_fields']);
        unset($tmpArray['object_lines']);

        foreach ($tmpArray as $key => $val) {
            try {
                if (preg_match('/photo|picto/', $key) || preg_match('/logo$/', $key)) {
                    // Image.
                    // Not file_exists(): without a company logo, $val is the thumbs folder itself
                    if (is_file($val)) {
                        if (preg_match('/logo$/', $key)) {
                            // Scale the sharp _small thumbnail of the logo down into the 128x72 px box of the former
                            // _mini one, keeping its aspect ratio
                            $ratio     = 1;
                            // An empty or unreadable file warns and gives false: the ratio stays 1
                            $imageSize = @getimagesize($val);
                            if (is_array($imageSize) && $imageSize[0] > 0 && $imageSize[1] > 0) {
                                $ratio = min(128 / $imageSize[0], 72 / $imageSize[1], 1);
                            }
                            $listLines->setImage($key, $val, $ratio);
                        } else {
                            $listLines->setImage($key, $val);
                        }
                    } elseif (dol_strlen($val) > 0) {
                        if ($key == 'mycompany_logo') {
                            $listLines->setVars($key, $outputLangs->transnoentities('ErrorNoSocietyLogo'), true, 'UTF-8');
                        } else {
                            $listLines->setVars($key, $outputLangs->transnoentities('ErrorImageFileNotFound'), true, 'UTF-8');
                        }
                    } else {
                        $listLines->setVars($key, '', true, 'UTF-8');
                    }
                } elseif (preg_match('/signature/', $key) && is_file($val)) {
                    // A signature file that is not a readable image (empty, damaged) is left out of the document: it warned
                    // in getimagesize(), then read an offset of false (Saturne#2043)
                    $imageSize = @getimagesize($val);
                    if (is_array($imageSize) && $imageSize[0] > 0) {
                        $newWidth  = 200;
                        $ratio     = $newWidth / $imageSize[0];
                        $newHeight = $ratio * $imageSize[1];
                        dol_imageResizeOrCrop($val, 0, $newWidth, $newHeight);
                        $listLines->setImage($key, $val);
                    } else {
                        dol_syslog(__METHOD__ . ' signature ' . $key . ' is not a readable image: ' . $val, LOG_WARNING);
                        $listLines->setVars($key, '', true, 'UTF-8');
                    }
                } elseif (preg_match('/nocheck/', $key)) { // Text without check
                    $listLines->setVars($key, $val, true, 'UTF-8');
                } elseif (empty($val) && $val != '0') { // Text.
                    $listLines->setVars($key, $outputLangs->trans('NoData'), true, 'UTF-8');
                } else {
                    $listLines->setVars($key, html_entity_decode($val, ENT_QUOTES | ENT_HTML5), true, 'UTF-8');
                }
            } catch (OdfException | SegmentException $e) {
                dol_syslog($e->getMessage());
            }
        }
        if ($segmentVars) {
            $listLines->merge();
        }
    }

    /**
     * Set attendants segment
     *
     * @param  Odf       $odfHandler  Object builder odf library
     * @param  Translate $outputLangs Lang object to use for output
     * @param  array     $moreParam   More param (Object/user/etc)
     *
     * @throws Exception
     */
    public function setAttendantsSegment(Odf $odfHandler, Translate $outputLangs, array $moreParam)
    {
        global $conf, $moduleNameLowerCase, $langs;

        // Get attendants
        $foundTagForLines = 1;
        try {
            $segment   = (!empty($moreParam['segmentName']) ? $moreParam['segmentName'] : 'attendant');
            $listLines = $odfHandler->setSegment($segment);
        } catch (OdfException | OdfExceptionSegmentNotFound $e) {
            // We may arrive here if tags for lines not present into template
            $foundTagForLines = 0;
            $listLines        = '';
            dol_syslog($e->getMessage());
        }

        if ($foundTagForLines) {
            if (!empty($moreParam['object'])) {
                $signatory        = new SaturneSignature($this->db, $this->module, $moreParam['object']->element);
                if (!empty($moreParam['segmentName'])) {
                    $signatoriesArray = $signatory->fetchSignatory($moreParam['segmentName'], $moreParam['object']->id, $moreParam['object']->element);
                } else {
                    $signatoriesArray = $signatory->fetchSignatories($moreParam['object']->id, $moreParam['object']->element);
                }
                if (!empty($signatoriesArray) && is_array($signatoriesArray)) {
                    $nbAttendant = 0;
                    $tempDir     = $conf->$moduleNameLowerCase->multidir_output[$moreParam['object']->entity ?? 1] . '/temp/';
                    if (empty($moreParam['excludeAttendantsRole'])) {
                        $moreParam['excludeAttendantsRole'] = [];
                    }
                    foreach ($signatoriesArray as $objectSignatory) {
                        if (!in_array($objectSignatory->role, $moreParam['excludeAttendantsRole'])) {
                            $tmpArray[$segment . '_number']    = ++$nbAttendant;
                            $tmpArray[$segment . '_lastname']  = strtoupper($objectSignatory->lastname);
                            $tmpArray[$segment . '_firstname'] = dol_strlen($objectSignatory->firstname) > 0 ? ucfirst($objectSignatory->firstname) : '';
                            switch ($objectSignatory->attendance) {
                                case 1:
                                    $attendance = $outputLangs->trans('Delay');
                                    break;
                                case 2:
                                    $attendance = $outputLangs->trans('Absent');
                                    break;
                                default:
                                    $attendance = $outputLangs->transnoentities('Present');
                                    break;
                            }
                            switch ($objectSignatory->element_type) {
                                case 'user':
                                    $user    = new User($this->db);
                                    $societe = new Societe($this->db);
                                    $user->fetch($objectSignatory->element_id);
                                    $tmpArray[$segment . '_job'] = $user->job;
                                    if ($user->fk_soc > 0) {
                                        $societe->fetch($user->fk_soc);
                                        $tmpArray[$segment . '_company'] = $societe->name;
                                    } else {
                                        $tmpArray[$segment . '_company'] = $conf->global->MAIN_INFO_SOCIETE_NOM;
                                    }
                                    break;
                                case 'socpeople':
                                    require_once DOL_DOCUMENT_ROOT . '/contact/class/contact.class.php';

                                    $contact = new Contact($this->db);
                                    $societe = new Societe($this->db);
                                    $contact->fetch($objectSignatory->element_id);
                                    $tmpArray[$segment . '_job'] = $contact->poste;
                                    if ($contact->fk_soc > 0) {
                                        $societe->fetch($contact->fk_soc);
                                        $tmpArray[$segment . '_company'] = $societe->name;
                                    } else {
                                        $tmpArray[$segment . '_company'] = $conf->global->MAIN_INFO_SOCIETE_NOM;
                                    }
                                    break;
                                default:
                                    $tmpArray[$segment . '_job']     = '';
                                    $tmpArray[$segment . '_company'] = '';
                                    break;
                            }
                            $tmpArray[$segment . '_role']           = $outputLangs->transnoentities($objectSignatory->role);
                            $tmpArray[$segment . '_signature_date'] = dol_print_date($objectSignatory->signature_date, 'dayhour', 'tzuser');
                            $tmpArray[$segment . '_attendance']     = $attendance;
                            $signaturePath                          = '';
                            if (dol_strlen($objectSignatory->signature) > 0 && $objectSignatory->signature != $langs->transnoentities('FileGenerated')) {
                                $confSignatureName = dol_strtoupper($this->module) . '_SHOW_SIGNATURE_SPECIMEN';
                                if (empty($moreParam['specimen']) || getDolGlobalInt($confSignatureName) == 1) {
                                    $encodedImage = explode(',', $objectSignatory->signature)[1];
                                    $decodedImage = base64_decode($encodedImage);
                                    // A name of its own: signature<id>.png was shared by two generations of the same object
                                    $signaturePath = $this->getTempFilePath($tempDir, 'signature_' . $objectSignatory->id, 'png');
                                    file_put_contents($signaturePath, $decodedImage);
                                    $tmpArray[$segment . '_signature'] = $signaturePath;
                                } else {
                                    $tmpArray[$segment . '_signature'] = '';
                                }
                            } else {
                                $tmpArray[$segment . '_signature'] = '';
                            }
                            $this->setTmpArrayVars($tmpArray, $listLines, $outputLangs);
                            if ($signaturePath !== '') {
                                dol_delete_file($signaturePath, 1, 1, 1, null, false, 0);
                            }
                        }
                    }
                } else {
                    $tmpArray[$segment . '_number']         = '';
                    $tmpArray[$segment . '_lastname']       = '';
                    $tmpArray[$segment . '_firstname']      = '';
                    $tmpArray[$segment . '_job']            = '';
                    $tmpArray[$segment . '_company']        = '';
                    $tmpArray[$segment . '_role']           = '';
                    $tmpArray[$segment . '_signature_date'] = '';
                    $tmpArray[$segment . '_attendance']     = '';
                    $tmpArray[$segment . '_signature']      = '';
                    $this->setTmpArrayVars($tmpArray, $listLines, $outputLangs);
                }
                $odfHandler->mergeSegment($listLines);
            }
        }
    }

    /**
     * Fill odt tags.
     *
     * @param  Odf       $odfHandler  Object builder odf library.
     * @param  Translate $outputLangs Lang object to use for output.
     * @param  array     $tmpArray    Temp array contains all document data.
     * @param  array     $moreParam   More param (Object/user/etc).
     * @param  bool      $segmentVars It's ODT Segment or not.
     *
     * @throws Exception
     */
    public function fillTags(Odf $odfHandler, Translate $outputLangs, array $tmpArray, array $moreParam, bool $segmentVars = true)
    {
        $this->setTmpArrayVars($tmpArray, $odfHandler, $outputLangs, false);

        if ($segmentVars) {
            $this->fillTagsLines($odfHandler, $outputLangs, $moreParam);
        }
    }

    /**
     * Fill the translation tags of the template, as the ODT models of Dolibarr do: {lang_Key}, {__(Key)__},
     * and {__(Key|langfile)__} which loads the language file first.
     *
     * Only the tags found in the template are set: setting every known translation, as the core does,
     * would search the whole document once per key, and a merged document can weigh several MB.
     *
     * @param  Odf       $odfHandler      Object builder odf library
     * @param  Translate $outputLangs     Lang object to use for output
     * @param  string    $srcTemplatePath Full path of the template: its styles.xml holds the headers and footers
     * @return int                        Number of translation tags set
     */
    public function fillTranslationTags(Odf $odfHandler, Translate $outputLangs, string $srcTemplatePath = ''): int
    {
        $xml = (string) $odfHandler;
        if (dol_strlen($srcTemplatePath) && class_exists('ZipArchive')) {
            $zip = new ZipArchive();
            if ($zip->open($srcTemplatePath) === true) {
                $xml .= (string) $zip->getFromName('styles.xml');
                $zip->close();
            }
        }

        if (!preg_match_all('/\{(lang_([A-Za-z0-9_.\-]+)|__\(([A-Za-z0-9_.\-]+)(?:\|([A-Za-z0-9_@.\-]+))?\)__)\}/', $xml, $matches, PREG_SET_ORDER)) {
            return 0;
        }

        $tags = [];
        foreach ($matches as $match) {
            $tags[$match[1]] = $match;
        }

        foreach ($tags as $tag => $match) {
            if (!empty($match[4])) {
                $outputLangs->load($match[4]);
            }
            $key = !empty($match[2]) ? $match[2] : $match[3];
            try {
                $odfHandler->setVars($tag, $outputLangs->transnoentities($key), true, 'UTF-8');
            } catch (OdfException $e) {
                dol_syslog($e->getMessage(), LOG_INFO);
            }
        }

        return count($tags);
    }

    /**
     * Fill all odt tags for segments lines.
     *
     * @param  Odf       $odfHandler  Object builder odf library.
     * @param  Translate $outputLangs Lang object to use for output.
     * @param  array     $moreParam   More param (Object/user/etc).
     *
     * @return int                    1 if OK, <=0 if KO.
     * @throws Exception
     */
    public function fillTagsLines(Odf $odfHandler, Translate $outputLangs, array $moreParam): int
    {
        // Replace tags of lines.
        try {
            if (!empty($moreParam['multipleAttendantsSegment'])) {
                foreach ($moreParam['multipleAttendantsSegment'] as $multipleAttendantSegment) {
                    $moreParam['segmentName'] = $multipleAttendantSegment;
                    $this->setAttendantsSegment($odfHandler, $outputLangs, $moreParam);
                }
            } else {
                $this->setAttendantsSegment($odfHandler, $outputLangs, $moreParam);
            }
        } catch (OdfException $e) {
            $this->error = $e->getMessage();
            dol_syslog($this->error, LOG_WARNING);
            return -1;
        }
        return 0;
    }

    public function buildDocumentFilename($objectDocument, $outputLangs, $object, $moreParam, $srcTemplatePath = '')
    {
        global $conf, $langs;

        // Same fallback as SaturneObject::getNextNumRef(): a module updated without being reactivated
        // does not have a constant added since, and its empty value was instantiated as a class name
        $confRefModName   = dol_strtoupper($this->module) . '_' . dol_strtoupper($this->document_type) . '_ADDON';
        $refModClassName  = getDolGlobalString($confRefModName) ?: 'mod_' . $this->document_type . '_standard';
        $numberingModules = [(!empty($moreParam['subDir']) ? $moreParam['subDir'] : $this->module . 'documents/') . $this->document_type => $refModClassName];
        list($refModName) = saturne_require_objects_mod($numberingModules, $this->module);
        if (!is_object($refModName)) {
            $langs->load('errors');
            dol_syslog(__METHOD__ . ' numbering module ' . $refModClassName . ' (' . $confRefModName . ') not found', LOG_ERR);
            setEventMessages($langs->trans('ErrorModuleSetupNotComplete', $this->module), [], 'errors');
            return -1;
        }

        // The output directory is resolved before the document row is created: nothing below reads
        // the created document, and a failure after create() used to leave behind a row with no
        // last_main_doc, naming no file and having burnt a reference from the numbering counter.
        // multidir_output only ever holds the current entity, and getMultidirOutput() indexes it on
        // the object entity: a parent shared from another entity (multicompany) makes it warn then
        // return nothing. The document created here belongs to the current entity, so its file
        // belongs to the current entity directory.
        $objectEntity = empty($object->entity) ? $conf->entity : $object->entity;
        if (!isset($conf->{$this->module}->multidir_output[$objectEntity])) {
            $objectEntity = $conf->entity;
        }

        $uploadDir = $conf->{$this->module}->multidir_output[$objectEntity] ?? '';
        if (!$uploadDir) {
            setEventMessages($langs->trans('ErrorDirNotFound', $this->module . ' (entity ' . (int) $objectEntity . ')'), [], 'errors');
            return -1;
        }

        $dir = $uploadDir . '/' . $this->document_type . (dol_strlen($object->ref) > 0 ? '/' . $object->ref : '');
        if (!empty($moreParam['specimen']) && ($moreParam['zone'] ?? '') == 'public') {
            $dir .= '/public_specimen';
        }

        if (!file_exists($dir)) {
            if (dol_mkdir($dir) < 0) {
                $this->error = $langs->transnoentities('ErrorCanNotCreateDir', $dir);
                return -1;
            }
        }

        $objectDocumentRef    = $refModName->getNextValue($objectDocument);
        $objectDocument->ref  = $objectDocumentRef;
        $objectDocumentRef    = dol_sanitizeFileName($objectDocumentRef);
        $objectDocument->type = $this->document_type;
        $objectDocumentID     = $objectDocument->create($moreParam['user'], 1, $object);
        if ($objectDocumentID < 0) {
            setEventMessages($langs->trans('ErrorCreateObject'), [], 'errors');
            return -1;
        }

        $newFileTmp = $this->name;
        if ($this->type == 'odt') {
            $newFile    = basename($srcTemplatePath);
            $newFileTmp = preg_replace('/\.od([ts])/i', '', $newFile);
            $newFileTmp = preg_replace('/template_/i', '', $newFileTmp);
        }

        $societyName = preg_replace('/\./', '_', getDolGlobalString('MAIN_INFO_SOCIETE_NOM'));
        $date        = dol_print_date(dol_now(), 'dayxcard');
        $newFileTmp  = $date . (dol_strlen($object->ref) > 0 ? '_' . $object->ref : '') . '_' . $objectDocumentRef . (!empty($moreParam['hideTemplateName']) ? '' : '_' . $outputLangs->transnoentities($newFileTmp)) . '_' . (!empty($moreParam['documentName']) ? $moreParam['documentName'] : '') . $societyName . (!empty($moreParam['additionalName']) ? $moreParam['additionalName'] : '');

        if (!empty($moreParam['specimen'])) {
            $newFileTmp .= '_specimen';
        }
        $newFileTmp = str_replace(' ', '_', $newFileTmp);
        $newFileTmp = $newFileTmp . '.' . $this->type;
        // The ODT to PDF conversion passes the file name through escapeshellarg() then
        // escapeshellcmd(), which breaks on a quote or an "&" coming from the company name or a
        // label and makes LibreOffice convert nothing - issues #4860 and #1885
        require_once __DIR__ . '/../../../lib/documents.lib.php';
        $fileName   = saturne_sanitize_document_file_name($newFileTmp);

        $objectDocument->setValueFrom('last_main_doc', $fileName, '', null, '', '', $moreParam['user'], '', '');
        if (!empty($objectDocument->error)) {
            $objectDocument->errors[] = $objectDocument->ref;
            setEventMessages($objectDocument->error, $objectDocument->errors, 'errors');
            return -1;
        }

        return $dir . '/' . $fileName;
    }

    /**
     * Get the more param of a document generation
     *
     * Dolibarr 24 stopped forwarding them to write_file() and leaves them in the context of the document object,
     * so every write_file() of a module has to read them back through this method
     *
     * @param  SaturneDocuments $objectDocument Object source to build document
     * @param  array            $moreParam      More param received by write_file()
     * @return array                            More param of the generation (Object/user/etc)
     */
    public static function getMoreParam(SaturneDocuments $objectDocument, array $moreParam): array
    {
        if (!isset($moreParam['object']) && is_array($objectDocument->context['moreparams'] ?? null)) {
            $moreParam = array_merge($objectDocument->context['moreparams'], $moreParam);
        }

        return $moreParam;
    }

    /**
     * Path of a temporary file of the generation running, under a name of its own: two generations at the same time
     * shared the fixed names and took the image of one another. Deleted when the generation ends, even on an error
     *
     * @param  string $tempDir   Temporary directory, with its trailing slash
     * @param  string $prefix    Start of the file name
     * @param  string $extension Extension, without its dot
     * @return string            Full path of the file, not created yet
     * @throws Exception
     */
    public function getTempFilePath(string $tempDir, string $prefix, string $extension): string
    {
        $path = $tempDir . $prefix . '_' . uniqid() . bin2hex(random_bytes(4)) . '.' . $extension;

        $this->tempFiles[] = $path;

        return $path;
    }

    /**
     * Delete the temporary files of the generation running, the ones getTempFilePath() gave
     *
     * @return void
     */
    protected function deleteTempFiles(): void
    {
        // Without warning (the file may already be gone), hook nor ECM index: a temporary file is not a document
        foreach ($this->tempFiles as $path) {
            dol_delete_file($path, 1, 1, 1, null, false, 0);
        }

        $this->tempFiles = [];
    }

    /**
     * Delete the files a generation stopped by a fatal error or the time limit left in the temporary directory, its
     * cleanup never ran. Only past TEMP_FILE_LIFETIME: a younger file can belong to a generation still running. The
     * directories are left alone: odtphp works and cleans up in a subdirectory of its own, the others (uploads of a
     * public interface...) belong to their module
     *
     * @param  string $tempDir Temporary directory of the module
     * @return void
     */
    protected function deleteStaleTempFiles(string $tempDir): void
    {
        $limit = dol_now() - self::TEMP_FILE_LIFETIME;
        // Mode 1: dol_dir_list() only reads the dates when asked, an unread date counted every file as stale
        foreach (dol_dir_list($tempDir, 'files', 0, '', null, 'name', SORT_ASC, 1, 1) as $file) {
            if ($file['date'] < $limit) {
                dol_delete_file($file['fullname'], 1, 1, 1, null, false, 0);
            }
        }
    }

    /**
     * Function to build a document on disk. Its temporary files are deleted when it ends, even on an error or an
     * exception
     *
     * @param  SaturneDocuments $objectDocument  Object source to build document
     * @param  Translate        $outputLangs     Lang object to use for output
     * @param  string           $srcTemplatePath Full path of source filename for generator using a template file
     * @param  int              $hideDetails     Do not show line details
     * @param  int              $hideDesc        Do not show desc
     * @param  int              $hideRef         Do not show ref
     * @param  array            $moreParam       More param (Object/user/etc)
     * @return int                               1 if OK, <=0 if KO
     * @throws Exception
     */
    public function write_file(SaturneDocuments $objectDocument, Translate $outputLangs, string $srcTemplatePath, int $hideDetails = 0, int $hideDesc = 0, int $hideRef = 0, array $moreParam = []): int
    {
        try {
            return $this->writeOdtFile($objectDocument, $outputLangs, $srcTemplatePath, $hideDetails, $hideDesc, $hideRef, $moreParam);
        } finally {
            $this->deleteTempFiles();
        }
    }

    /**
     * Build the ODT document on disk, for write_file()
     *
     * @param  SaturneDocuments $objectDocument  Object source to build document
     * @param  Translate        $outputLangs     Lang object to use for output
     * @param  string           $srcTemplatePath Full path of source filename for generator using a template file
     * @param  int              $hideDetails     Do not show line details
     * @param  int              $hideDesc        Do not show desc
     * @param  int              $hideRef         Do not show ref
     * @param  array            $moreParam       More param (Object/user/etc)
     * @return int                               1 if OK, <=0 if KO
     * @throws Exception
     */
    protected function writeOdtFile(SaturneDocuments $objectDocument, Translate $outputLangs, string $srcTemplatePath, int $hideDetails = 0, int $hideDesc = 0, int $hideRef = 0, array $moreParam = []): int
    {
        global $action, $conf, $hookmanager, $langs, $moduleNameLowerCase, $mysoc;

        // Load Dolibarr libraries
        require_once DOL_DOCUMENT_ROOT . '/core/lib/company.lib.php'; // Need for get_substitutionarray_mysoc

        $moreParam = self::getMoreParam($objectDocument, $moreParam);

        $object = $moreParam['object'];

        if (empty($srcTemplatePath)) {
            dol_syslog('doc_' . $this->document_type . '_odt::write_file parameter srctemplatepath empty', LOG_WARNING);
            return -1;
        }
        if (empty($moduleNameLowerCase)) {
            $moduleNameLowerCase = $objectDocument->module;
        }

        // Add ODT generation hook
        $hookmanager->initHooks(['odtgeneration']);

        if (!is_object($outputLangs)) {
            $outputLangs = $langs;
        }

        $outputLangs->charset_output = 'UTF-8';

        // The document language only knows the module keys when it is the user language itself: a
        // language picked at generation is a fresh Translate, and every module key came out raw
        $outputLangs->loadLangs(['main', 'saturne@saturne', $moduleNameLowerCase . '@' . $moduleNameLowerCase]);

        // buildDocumentFilename() returns -1 on failure, the file path otherwise. Unchecked, the
        // generation carried on with -1 as a path, still reported a success to commonGenerateDocument()
        // and fired the _GENERATE trigger for a document that was never written.
        $file = $this->buildDocumentFilename($objectDocument, $outputLangs, $object, $moreParam);
        if (!is_string($file) || empty($file)) {
            $this->error = $outputLangs->transnoentities('ErrorFileNameCanNotBeBuilt');
            return -1;
        }

        dol_mkdir($conf->$moduleNameLowerCase->dir_temp);
        if (!is_writable($conf->$moduleNameLowerCase->dir_temp)) {
            $this->error = 'Failed to write in temp directory ' . $conf->$moduleNameLowerCase->dir_temp;
            dol_syslog('Error in write_file: ' . $this->error, LOG_ERR);
            return -1;
        }

        // Make substitution
        $substitutionArray = [];
        complete_substitutions_array($substitutionArray, $outputLangs, $object);
        // Call the ODTSubstitution hook
        $parameters = ['file' => $file, 'object' => $object, 'outputlangs' => $outputLangs, 'substitutionarray' => &$substitutionArray];
        $hookmanager->executeHooks('ODTSubstitution', $parameters, $this, $action); // Note that $action and $object may have been modified by some hooks

        // Open and load template
        require_once ODTPHP_PATH . 'odf.php';
        try {
            $odfHandler = new odf(
                $srcTemplatePath,
                [
                    'PATH_TO_TMP' => $conf->$moduleNameLowerCase->dir_temp,
                    'ZIP_PROXY' => getDolGlobalString('MAIN_ODF_ZIP_PROXY', 'PclZipProxy'), // PhpZipProxy or PclZipProxy. Got "bad compression method" error when using PhpZipProxy
                    'DELIMITER_LEFT' => '{',
                    'DELIMITER_RIGHT' => '}'
                ]
            );
        } catch (Exception $e) {
            $this->error = $e->getMessage();
            dol_syslog($e->getMessage());
            return -1;
        }

        // Define substitution array
        $substitutionArray         = getCommonSubstitutionArray($outputLangs, 0, null, $object);
        $arrayObjectFromProperties = $this->get_substitutionarray_each_var_object($object, $outputLangs);
        $arraySoc                  = $this->get_substitutionarray_mysoc($mysoc, $outputLangs);

        $tmpArray = array_merge($substitutionArray, $arrayObjectFromProperties, $arraySoc, $moreParam['tmparray']);
        if (isModEnabled('multicompany')) {
            $tmpArray['entity'] = $conf->entity;
        } else {
            $tmpArray['entity'] = '';
        }

        $this->fillTags($odfHandler, $outputLangs, $tmpArray, $moreParam);

        // Replace labels translated. After fillTags(): the tags of the segment lines are in the document once merged
        $this->fillTranslationTags($odfHandler, $outputLangs, $srcTemplatePath);
        $tmpArray = $outputLangs->get_translations_for_substitutions();

        // Call the beforeODTSave hook
        $parameters = ['odfHandler' => &$odfHandler, 'file' => $file, 'object' => $object, 'outputlangs' => $outputLangs, 'substitutionarray' => &$tmpArray];
        $hookmanager->executeHooks('beforeODTSave', $parameters, $this, $action); // Note that $action and $object may have been modified by some hooks

        $fileInfos = pathinfo($file);
        $pdfName = $fileInfos['filename'] . '.pdf';
        $confPdfName = dol_strtoupper($this->module) . '_AUTOMATIC_PDF_GENERATION';

        // Write new file
        if (!empty($conf->global->MAIN_ODT_AS_PDF) && $conf->global->$confPdfName > 0) {
            try {
                $odfHandler->exportAsAttachedPDF($file);

                // LibreOffice exits with code 0 even when it could not load the source file,
                // so the PDF has to be checked before announcing a success
                if (!file_exists($fileInfos['dirname'] . '/' . $pdfName)) {
                    throw new Exception('ODT to PDF conversion did not generate any file : ' . $pdfName);
                }

                $documentUrl = DOL_URL_ROOT . '/document.php';
                setEventMessages($langs->transnoentities('FileGenerated') . ' - ' . '<a href=' . $documentUrl . '?modulepart=' . $moduleNameLowerCase . '&file=' . urlencode($this->document_type . '/' . $object->ref . '/' . $pdfName) . '&entity=' . $conf->entity . '"' . '>' . $pdfName . '</a>', []);
            } catch (Exception $e) {
                $this->error = $e->getMessage();
                dol_syslog($e->getMessage());
                setEventMessages($langs->transnoentities('FileCouldNotBeGeneratedInPDF') . '<br>' . $langs->transnoentities('CheckDocumentationToEnablePDFGeneration'), [], 'errors');
            }
        } else {
            try {
                $odfHandler->saveToDisk($file);
            } catch (Exception $e) {
                $this->error = $e->getMessage();
                dol_syslog($e->getMessage());
                return -1;
            }
        }

        $parameters = ['odfHandler' => &$odfHandler, 'file' => $file, 'object' => $object, 'outputlangs' => $outputLangs, 'substitutionarray' => &$tmpArray];
        $hookmanager->executeHooks('afterODTCreation', $parameters, $this, $action); // Note that $action and $object may have been modified by some hooks

        if (!empty($conf->global->MAIN_UMASK)) {
            @chmod($file, octdec($conf->global->MAIN_UMASK));
        }

        // multidir_output is only keyed on the entities where the module is active: an object of
        // another entity falls back on the current one instead of emitting a warning.
        $multidirOutput = $conf->$moduleNameLowerCase->multidir_output;
        $tempDir        = ($multidirOutput[$object->entity ?? $conf->entity] ?? $multidirOutput[$conf->entity] ?? '') . '/temp/';

        // The temporary files of this generation are deleted by write_file(). The whole directory was emptied here, with
        // the files of the generations running at the same time: images missing from their document, unlink() warnings
        $this->deleteStaleTempFiles($tempDir);

        $odfHandler = null; // Destroy object

        return 1; // Success
    }

    /**
     * Add a page when the block about to be written would not fit on the current one.
     *
     * @param  mixed $pdf          PDF handler, a TCPDF instance.
     * @param  float $neededHeight Height the next block needs.
     * @return void
     */
    protected function checkPageBreak($pdf, float $neededHeight)
    {
        if ($pdf->GetY() + $neededHeight + $pdf->getBreakMargin() > $pdf->getPageHeight()) {
            $pdf->AddPage();
            $pdf->SetY($this->marge_haute);
        }
    }

    /**
     * Split a text in two : the longest beginning fitting in a given height, and the rest.
     *
     * @param  mixed  $pdf    PDF handler, a TCPDF instance.
     * @param  string $text   Text to split.
     * @param  float  $width  Width of the cell the text is written in.
     * @param  float  $height Height available for the beginning.
     * @return array          Beginning and rest, the rest being empty when everything fits.
     */
    protected function splitTextToHeight($pdf, string $text, float $width, float $height): array
    {
        // Measured with the border of the table cell, as drawTable() measures its rows
        if (dol_strlen($text) == 0 || $pdf->getStringHeight($width, $text, false, true, null, 1) <= $height) {
            return [$text, ''];
        }

        // Longest beginning that still fits, looked up by dichotomy : TCPDF exposes no way to
        // ask where it would have wrapped the text.
        $low  = 0;
        $high = dol_strlen($text);
        while ($low < $high) {
            $middle = (int) ceil(($low + $high) / 2);
            if ($pdf->getStringHeight($width, dol_substr($text, 0, $middle), false, true, null, 1) <= $height) {
                $low = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        // Always move forward, even when a single character does not fit : an empty beginning
        // would keep the caller looping on the same text for ever.
        $cut = max(1, $low);

        // Cut on a space so a word is not torn between two pages.
        $beginning = dol_substr($text, 0, $cut);
        $space     = function_exists('mb_strrpos') ? mb_strrpos($beginning, ' ') : strrpos($beginning, ' ');
        if ($space !== false && $space > 0) {
            $cut = $space;
        }

        return [dol_substr($text, 0, $cut), trim(dol_substr($text, $cut))];
    }

    /**
     * Draw a table whose every row is bounded, written over as many pages as it needs.
     *
     * The table is an array of 'rows', each row an array of cells indexed like 'widths'. A cell
     * is a string, or an array with a 'text' key and an optional 'label' flag for the heading
     * look. Optional keys : 'title' for the banner above the table, 'align' for the horizontal
     * alignment of each column, 'Ln' for the space left before the first row.
     *
     * @param  mixed $pdf             PDF handler, a TCPDF instance.
     * @param  array $table           Table to draw.
     * @param  float $tableWidth      Total width of the table.
     * @param  float $lineHeight      Height of a row holding a single line.
     * @param  float $defaultFontSize Font size of the document.
     * @return void
     */
    protected function drawTable($pdf, array $table, float $tableWidth, float $lineHeight, float $defaultFontSize)
    {
        global $langs;

        if (empty($table['rows']) || empty($table['widths'])) {
            return;
        }

        $widths       = $table['widths'];
        $aligns       = $table['align'] ?? [];
        $cellFontSize = $defaultFontSize - $this->tableCellFontSizeOffset;
        $usableHeight = $pdf->getPageHeight() - $pdf->getBreakMargin() - $this->marge_haute;

        // A short table reads better whole : ask for the room it needs before starting it.
        if ($this->keepTableTogether) {
            $this->checkPageBreak($pdf, min($lineHeight * (count($table['rows']) + 1), $usableHeight));
        }

        if (!empty($table['title'])) {
            $pdf->SetFont('', 'B', $defaultFontSize);
            $pdf->SetFillColor($this->tableTitleColor[0], $this->tableTitleColor[1], $this->tableTitleColor[2]);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetX($this->marge_gauche);
            $pdf->Cell($tableWidth, $this->tableTitleHeight, $table['title'], 1, 1, $this->tableTitleAlign, true);
            $pdf->SetTextColor(0, 0, 0);
            $pdf->SetFont('', '', $cellFontSize);
        }

        if (isset($table['Ln'])) {
            $pdf->Ln($table['Ln']);
        }

        foreach ($table['rows'] as $cells) {
            // Text and font of every cell, resolved once : a row longer than a page is written
            // over several of them and each fragment redraws the same cells.
            $texts   = [];
            $isLabel = [];
            foreach ($cells as $key => $cellData) {
                if (!isset($widths[$key])) {
                    continue;
                }
                if (is_array($cellData)) {
                    $texts[$key]   = (string) ($cellData['text'] ?? '');
                    $isLabel[$key] = !empty($cellData['label']);
                } else {
                    $texts[$key]   = (string) $cellData;
                    $isLabel[$key] = false;
                }
            }

            $firstFragment = true;
            while (true) {
                $maxHeight = $lineHeight;

                // Measured with the font the cell will be drawn with, and through
                // getStringHeight() which accounts for the cell padding : the row height is also
                // the MultiCell maximum, so an approximation would cut the text. With the border
                // too : MultiCell draws it, and its width widens the padding, so a height measured
                // without it is short by a hair and the last line of the cell is dropped.
                foreach ($texts as $key => $text) {
                    $pdf->SetFont('', $isLabel[$key] ? 'B' : '', $cellFontSize);
                    $height = $pdf->getStringHeight($widths[$key], $text, false, true, null, 1);

                    if ($height > $maxHeight) {
                        $maxHeight = $height;
                    }
                }

                // Send the whole row to the next page rather than let it be cut in half. A row
                // that would not fit on an empty page either is left where it is : it gets split
                // below, so moving it would only waste the end of the page.
                if ($maxHeight <= $usableHeight) {
                    $this->checkPageBreak($pdf, $maxHeight);
                }

                $availableHeight = $pdf->getPageHeight() - $pdf->getBreakMargin() - $pdf->GetY();
                $splitRow        = $maxHeight > $availableHeight;
                if ($splitRow) {
                    $maxHeight = $availableHeight;
                }

                $pdf->SetX($this->marge_gauche);

                $remaining = [];
                foreach ($texts as $key => $text) {
                    $pdf->SetFont('', $isLabel[$key] ? 'B' : '', $cellFontSize);

                    $fill = false;
                    if ($isLabel[$key] && !empty($this->tableLabelFillColor)) {
                        $pdf->SetFillColor($this->tableLabelFillColor[0], $this->tableLabelFillColor[1], $this->tableLabelFillColor[2]);
                        $fill = true;
                    }

                    if ($splitRow) {
                        list($text, $remaining[$key]) = $this->splitTextToHeight($pdf, $text, $widths[$key], $maxHeight);
                    }

                    // Only on the first fragment : a cell already written has to stay blank on
                    // the pages the rest of the row carries on to.
                    if ($this->tableFillEmptyCells && $firstFragment && dol_strlen($text) == 0) {
                        $text = $langs->transnoentities('NoData');
                    }

                    $x     = $pdf->GetX();
                    $y     = $pdf->GetY();
                    $align = $aligns[$key] ?? $this->tableDefaultAlign;

                    // Minimum and maximum both set to the row height : every cell of the row
                    // shares the same border, TCPDF keeps honouring the 'M' vertical alignment,
                    // and the tallest text still fits since the height was measured on it.
                    $pdf->MultiCell($widths[$key], $maxHeight, $text, 1, $align, $fill, 0, $x, $y, true, 0, false, true, $maxHeight, 'M');
                    $pdf->SetXY($x + $widths[$key], $y);
                }
                $pdf->Ln($maxHeight);

                if (dol_strlen(implode('', $remaining)) == 0) {
                    break;
                }

                // What is left carries on at the top of the next page, in the same cells : one
                // already emptied keeps its border, so the columns stay readable.
                $texts         = $remaining;
                $firstFragment = false;
                $pdf->AddPage();
                $pdf->SetY($this->marge_haute);
            }
        }

        if ($this->tableSpaceAfter > 0) {
            $pdf->Ln($this->tableSpaceAfter);
        }
    }

    /**
     * Write the footer on every page of the document, once its content is generated.
     *
     * @param  mixed     $pdf             PDF handler, a TCPDF instance.
     * @param  object    $object          Object the document is about.
     * @param  Translate $outputLangs     Lang object for output.
     * @param  float     $defaultFontSize Font size of the document.
     * @return void
     */
    protected function drawFooterOnEveryPage($pdf, $object, Translate $outputLangs, float $defaultFontSize)
    {
        // The footer itself belongs to the model : nothing to write without it.
        if (!method_exists($this, '_pagefooter')) {
            return;
        }

        // The count is read once : should a page still be appended, re-reading it here would
        // give the loop a moving end and hang the generation until the time limit.
        $numPages = $pdf->getNumPages();
        for ($page = 1; $page <= $numPages; $page++) {
            $pdf->setPage($page);

            // setPage() restores the automatic page break saved with the page, so it has to be
            // switched off again on each one : the footer is written past the break limit and
            // would otherwise append a page, which would in turn get a footer.
            $pdf->SetAutoPageBreak(false, 0);

            $this->_pagefooter($pdf, $object, $outputLangs, $defaultFontSize);
        }
    }

    /**
     * Draw an image as large as a box allows, its proportions kept.
     *
     * Given no size, TCPDF sizes an image from its pixels : a photo then spills over its box, and
     * over the edge of the page.
     *
     * @param  mixed  $pdf    PDF handler, a TCPDF instance.
     * @param  string $file   Image file.
     * @param  float  $x      Left of the box.
     * @param  float  $y      Top of the box.
     * @param  float  $width  Width of the box.
     * @param  float  $height Height of the box.
     * @param  string $align  Horizontal position of the image in the box : L, C or R.
     * @param  string $valign Vertical position of the image in the box : T, M or B.
     * @return array          Left, top, width and height of the image drawn, empty when the file is not a readable image.
     */
    protected function drawImageInBox($pdf, string $file, float $x, float $y, float $width, float $height, string $align = 'C', string $valign = 'M'): array
    {
        $imageSize = is_readable($file) ? @getimagesize($file) : false;
        if (empty($imageSize[0]) || empty($imageSize[1]) || $width <= 0 || $height <= 0) {
            return [];
        }

        $scale       = min($width / $imageSize[0], $height / $imageSize[1]);
        $imageWidth  = $imageSize[0] * $scale;
        $imageHeight = $imageSize[1] * $scale;

        $offsets = ['L' => 0, 'T' => 0, 'C' => 0.5, 'M' => 0.5, 'R' => 1, 'B' => 1];
        $imageX  = $x + ($width - $imageWidth) * ($offsets[$align] ?? 0.5);
        $imageY  = $y + ($height - $imageHeight) * ($offsets[$valign] ?? 0.5);

        $pdf->Image($file, $imageX, $imageY, $imageWidth, $imageHeight);

        return ['x' => $imageX, 'y' => $imageY, 'width' => $imageWidth, 'height' => $imageHeight];
    }

    /**
     * Draw the logo of the company in the top left corner of a box, as large as the box allows.
     *
     * @param  mixed  $pdf       PDF handler, a TCPDF instance.
     * @param  object $object    Object the document is about : its entity gives the logo folder.
     * @param  float  $x         Left of the box.
     * @param  float  $y         Top of the box.
     * @param  float  $maxWidth  Width of the box.
     * @param  float  $maxHeight Height of the box, the logo height of the PDF setup when not given.
     * @return float             Height of the logo drawn, 0 without logo : what follows goes below it.
     */
    protected function drawCompanyLogo($pdf, $object, float $x, float $y, float $maxWidth, float $maxHeight = 0): float
    {
        global $conf, $mysoc;

        if (getDolGlobalString('PDF_DISABLE_MYCOMPANY_LOGO') || empty($mysoc->logo)) {
            return 0;
        }

        $logoDir = getMultidirOutput($object, 'mycompany') ?: $conf->mycompany->dir_output;
        $logo    = $logoDir . '/logos/' . $mysoc->logo;
        // The small thumbnail keeps the document light, as on the documents of Dolibarr itself
        if (!getDolGlobalInt('MAIN_PDF_USE_LARGE_LOGO') && !empty($mysoc->logo_small) && is_readable($logoDir . '/logos/thumbs/' . $mysoc->logo_small)) {
            $logo = $logoDir . '/logos/thumbs/' . $mysoc->logo_small;
        }

        if ($maxHeight <= 0) {
            $maxHeight = getDolGlobalInt('MAIN_DOCUMENTS_LOGO_HEIGHT', 20);
        }

        $image = $this->drawImageInBox($pdf, $logo, $x, $y, $maxWidth, $maxHeight, 'L', 'T');

        return $image['height'] ?? 0;
    }
}
