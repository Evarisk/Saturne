<?php

/* Copyright (C) 2021-2026 EVARISK <technique@evarisk.com>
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
 * \file    class/saturneobject.class.php
 * \ingroup saturne
 * \brief   This file is a CRUD class file for SaturneObject (Create/Read/Update/Delete)
 */

// Load Dolibarr Libraries
require_once DOL_DOCUMENT_ROOT . '/core/class/commonobject.class.php';

// Load Saturne libraries
require_once __DIR__ . '/../lib/object.lib.php';

/**
 * Class for SaturneObject
 */
abstract class SaturneObject extends CommonObject
{
    /**
     * @var int<0,1>|string Does this object support multicompany module ?
     *                      0 = No test on entity, 1 = Test with field entity,
     *                     'field@table' = Test with link by field@table
     */
    public $ismultientitymanaged = 1;

    /**
     * @var int<0,1> Does object support extrafields ? 0 = No, 1 = Yes
     */
    public $isextrafieldmanaged = 0;

    /**
     * @var int<0,1> Does object support category module ? 0 = No, 1 = Yes
     */
    public int $isCategoryManaged = 1;

    /**
     * @var string Name of icon for saturne_object
     *             Must be a 'fa-xxx' fontawesome code (or 'fa-xxx_fa_color_size')
     *             or 'saturne_object@saturne' if picto is file 'img/object_saturne_object.png'
     */
    public string $picto = '';

    /**
     * @var int Identifiant demande au dernier fetch(), 0 si l'objet n'a jamais ete charge
     */
    public int $fetchedId = 0;

    /**
     * @var string Reference demandee au dernier fetch()
     */
    public string $fetchedRef = '';

    /**
     * @var int|null Resultat du dernier fetch(), null tant que l'objet n'a jamais ete charge
     */
    public ?int $fetchedResult = null;

    public const STATUS_DELETED   = -1;
    public const STATUS_DRAFT     = 0;
    public const STATUS_VALIDATED = 1;
    public const STATUS_LOCKED    = 2;
    public const STATUS_ARCHIVED  = 3;

    /**
     * Constructor
     *
     * @param DoliDB $db                  Database handler
     * @param string $moduleNameLowerCase Module name
     * @param string $objectType          Object element type
     */
    public function __construct(DoliDB $db, string $moduleNameLowerCase = 'saturne', string $objectType = 'saturne_object')
    {
        global $langs;

        $this->db      = $db;
        $this->module  = $moduleNameLowerCase;
        $this->element = $objectType;

        if (!getDolGlobalInt('MAIN_SHOW_TECHNICAL_ID') && isset($this->fields['rowid'])) {
            $this->fields['rowid']['visible'] = 0;
        }
        if (!isModEnabled('multicompany') && isset($this->fields['entity'])) {
            $this->fields['entity']['enabled'] = 0;
        }

        // Unset fields that are disabled
        foreach ($this->fields as $key => $val) {
            if (isset($val['enabled']) && empty($val['enabled'])) {
                unset($this->fields[$key]);
            }
        }

        // Translate some data of arrayofkeyval
        if (is_object($langs)) {
            foreach ($this->fields as $key => $val) {
                if (!empty($val['arrayofkeyval']) && is_array($val['arrayofkeyval'])) {
                    foreach ($val['arrayofkeyval'] as $key2 => $val2) {
                        $this->fields[$key]['arrayofkeyval'][$key2] = $langs->trans($val2);
                    }
                }
            }
        }
    }

    /**
     * Create object into database
     *
     * @param  User        $user      User that creates
     * @param  int<0,1>    $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,max>            Return integer 0 < if KO, ID of created object if OK
     */
    public function create(User $user, int $noTrigger = 0): int
    {
        return $this->createCommon($user, $noTrigger);
    }

    /**
     * Load object in memory from the database
     *
     * @param  int         $id            ID object
     * @param  string|null $ref           Ref
     * @param  string      $moreWhere     More SQL filters (' AND ...')
     * @param  int<0,1>    $noExtraFields 0 = Default to load extrafields, 1 = No extrafields
     * @param  int<0,1>    $noLines       0 = Default to load lines, 1 = No lines
     * @return int<-4,1>                  Return integer 0 < if KO, 0 if not found, > 0 if OK
     */
    public function fetch($id, ?string $ref = '', string $moreWhere = '', int $noExtraFields = 0, int $noLines = 0): int
    {
        $id = (int) $id;
        $result = $this->fetchCommon($id, $ref, $moreWhere, $noExtraFields);

        // La tentative est memorisee pour saturne_check_access(), qui redirige sur un
        // enregistrement introuvable. C'est ce qui distingue un objet volontairement vide, jamais
        // charge, d'un enregistrement demande puis absent
        $this->fetchedId     = $id;
        $this->fetchedRef    = (string) $ref;
        $this->fetchedResult = $result;

        if ($result > 0 && !empty($this->table_element_line) && empty($noLines)) {
            $this->fetchLines('', $noExtraFields);
        }
        return $result;
    }

    /**
     * Load object lines in memory from the database
     *
     * @param  string    $morewhere     More SQL filters (' AND ...')
     * @param  int<0,1>  $noExtraFields 0 = Default to load extrafields, 1 = No extrafields
     * @return int<-1,1>                Return integer 0 < if KO, > 0 if OK
     */
    public function fetchLines(string $morewhere = '', int $noExtraFields = 0): int
    {
        $this->lines = [];
        return $this->fetchLinesCommon($morewhere, $noExtraFields);
    }

    /**
     * Load list of objects in memory from the database
     * Using a fetchAll() with limit = 0 is a very bad practice
     * Instead, try to forge yourself an optimized SQL request with
     * your own loop with start and stop pagination
     *
     * @param  string     $sortorder      Sort Order
     * @param  string     $sortfield      Sort field
     * @param  int        $limit          Limit the number of lines returned
     * @param  int        $offset         Offset
     * @param  array      $filter         Filter as a Universal Search string*
     *                                    Example: '((client:=:1) OR ((client:>=:2)
     *                                           AND (client:<=:3))) AND (client:!=:8) AND (nom:like:'a%')'
     * @param  string     $filtermode     No longer used
     * @return array<int,self>|int<-1,-1> Return integer < 0 if KO, array of pages if OK
     * @throws Exception
     */
    public function fetchAll(string $sortorder = '', string $sortfield = '', int $limit = 0, int $offset = 0, array $filter = [], string $filtermode = 'AND')
    {
        dol_syslog(__METHOD__, LOG_DEBUG);

        $records = [];

        $sql = 'SELECT ';
        $sql .= $this->getFieldList('t');
        $sql .= ' FROM ' . $this->db->prefix() . $this->table_element . ' as t';
        if (!empty($this->isextrafieldmanaged) && $this->isextrafieldmanaged == 1) {
            $sql .= ' LEFT JOIN ' . $this->db->prefix() . $this->table_element . '_extrafields as te ON te.fk_object = t.rowid';
        }
        if (isset($this->ismultientitymanaged) && (int) $this->ismultientitymanaged == 1) {
            $sql .= ' WHERE t.entity IN (' . getEntity($this->element) . ')';
        } elseif (preg_match('/^\w+@\w+$/', (string) $this->ismultientitymanaged)) {
            $tmpArray = explode('@', (string) $this->ismultientitymanaged);
            $sql .= ' LEFT JOIN ' . $this->db->prefix() . $tmpArray[1] . ' as pt ON t.' . $this->db->sanitize($tmpArray[0]) . ' = pt.rowid';
            $sql .= ' WHERE pt.entity IN (' . getEntity($this->element) . ')';
        } else {
            $sql .= ' WHERE 1 = 1';
        }

        // Manage filter
        $sqlwhere = [];
        if (count($filter) > 0) {
            foreach ($filter as $key => $value) {
                if ($key == 't.rowid') {
                    $sqlwhere[] = $key . ' = ' . ((int) $value);
                } elseif (isset($this->fields[$key]['type']) && in_array($this->fields[$key]['type'], ['date', 'datetime', 'timestamp'])) {
                    $sqlwhere[] = $key . " = '" . $this->db->idate($value) . "'";
                } elseif ($key == 'customsql') {
                    $sqlwhere[] = $value;
                } elseif (strpos($value, '%') === false) {
                    $sqlwhere[] = $key . ' IN (' . $this->db->sanitize($this->db->escape($value)) . ')';
                } else {
                    $sqlwhere[] = $key . " LIKE '%" . $this->db->escape($value) . "%'";
                }
            }
        }
        if (count($sqlwhere) > 0) {
            $sql .= ' AND (' . implode(' ' . $filtermode . ' ', $sqlwhere) . ')';
        }

        if (!empty($sortfield)) {
            $sql .= $this->db->order($sortfield, $sortorder);
        }
        if (!empty($limit)) {
            $sql .= $this->db->plimit($limit, $offset);
        }

        $resql = $this->db->query($sql);
        if ($resql) {
            $num = $this->db->num_rows($resql);
            $i = 0;
            while ($i < ($limit ? min($limit, $num) : $num)) {
                $obj = $this->db->fetch_object($resql);

                $record = new static($this->db);
                $record->setVarsFromFetchObj($obj);

                $records[$record->id] = $record;

                $i++;
            }
            $this->db->free($resql);

            // Load extrafields for every fetched record with a single query instead of
            // one fetch_optionals() per row (N+1). Falls back to the per-row behaviour for
            // element types relying on computed/geometry/encrypted extrafields.
            if (!empty($this->isextrafieldmanaged) && !empty($records)) {
                $this->loadExtraFieldsForRecords($records);
            }

            return $records;
        } else {
            $this->errors[] = 'Error ' . $this->db->lasterror();
            dol_syslog(__METHOD__ . ' ' . implode(',', $this->errors), LOG_ERR);

            return -1;
        }
    }

    /**
     * Load extrafield values for a set of records already fetched by fetchAll() using a
     * single query, instead of one fetch_optionals() per record (avoids an N+1 on lists).
     *
     * The produced array_options is identical to fetch_optionals(): each record with a row
     * gets its non-separate values (dates converted with jdate), and each record without a
     * row gets every option initialised to null. Element types using computed, geometry or
     * encrypted extrafields fall back to the per-record fetch_optionals() to stay exact.
     *
     * @param  array<int,self> $records Records indexed by id, as built by fetchAll()
     * @return void
     */
    protected function loadExtraFieldsForRecords(array $records): void
    {
        global $extrafields;

        if (empty($this->table_element)) {
            return;
        }

        if (!isset($extrafields) || !is_object($extrafields)) {
            require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';
            $extrafields = new ExtraFields($this->db);
        }
        if (empty($extrafields->attributes[$this->table_element]['loaded'])) {
            $extrafields->fetch_name_optionals_label($this->table_element);
        }

        $labels = $extrafields->attributes[$this->table_element]['label'] ?? null;
        if (!is_array($labels) || empty($labels)) {
            return;
        }
        $types    = $extrafields->attributes[$this->table_element]['type'] ?? [];
        $computed = $extrafields->attributes[$this->table_element]['computed'] ?? [];

        // Computed, geometry and encrypted extrafields keep the exact per-record behaviour
        // of fetch_optionals() (formula evaluation, ST_AsWKT read, dolDecrypt).
        $needsPerRecord = !empty(array_filter($computed));
        foreach ($types as $type) {
            if (in_array($type, ['point', 'multipts', 'linestrg', 'polygon', 'password'], true)) {
                $needsPerRecord = true;
                break;
            }
        }
        if ($needsPerRecord) {
            foreach ($records as $record) {
                $record->fetch_optionals();
            }
            return;
        }

        $tableElement = ($this->table_element === 'categorie') ? 'categories' : $this->table_element;

        $columns = [];
        foreach ($labels as $name => $label) {
            if (empty($types[$name]) || !in_array($types[$name], ['separate', 'point', 'multipts', 'linestrg', 'polygon'], true)) {
                $columns[] = $this->db->sanitize($name);
            }
        }
        if (empty($columns)) {
            return;
        }

        $ids  = implode(',', array_map('intval', array_keys($records)));
        $sql  = 'SELECT fk_object, ' . implode(', ', $columns);
        $sql .= ' FROM ' . $this->db->prefix() . $tableElement . '_extrafields';
        $sql .= ' WHERE fk_object IN (' . $ids . ')';

        $resql = $this->db->query($sql);
        if (!$resql) {
            // On any error, fall back to the safe per-record path.
            foreach ($records as $record) {
                $record->fetch_optionals();
            }
            return;
        }

        $rowsByObject = [];
        while ($obj = $this->db->fetch_object($resql)) {
            $rowsByObject[(int) $obj->fk_object] = $obj;
        }
        $this->db->free($resql);

        foreach ($records as $id => $record) {
            $record->array_options = [];
            if (isset($rowsByObject[$id])) {
                $obj = $rowsByObject[$id];
                foreach ($labels as $key => $val) {
                    if (!empty($types[$key]) && in_array($types[$key], ['separate', 'point', 'multipts', 'linestrg', 'polygon'], true)) {
                        continue;
                    }
                    if (!property_exists($obj, $key)) {
                        continue;
                    }
                    if (!empty($types[$key]) && in_array($types[$key], ['date', 'datetime'], true)) {
                        $record->array_options['options_' . $key] = $this->db->jdate($obj->$key);
                    } else {
                        $record->array_options['options_' . $key] = $obj->$key;
                    }
                }
            } else {
                foreach ($labels as $key => $val) {
                    $record->array_options['options_' . $key] = null;
                }
            }
        }
    }

    /**
     * Update object into database
     *
     * The date of modification is set here: updateCommon() writes every field back, the previous date that fetch()
     * loaded included, which kept the database from dating the modification (#1180).
     *
     * @param  User       $user      User that modifies
     * @param  int<0,1>   $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>             Return integer 0 < if KO, > 0 if OK
     */
    public function update(User $user, int $noTrigger = 0): int
    {
        if (isset($this->fields['tms'])) {
            $this->tms = dol_now();
        }

        return $this->updateCommon($user, $noTrigger);
    }

    /**
     * Delete object in database
     *
     * @param  User        $user       User that deletes
     * @param  int<0,1>    $noTrigger  0 = launch triggers after, 1 = disable triggers
     * @param  bool        $softDelete Don't delete object
     * @return int<-1,1>               Return integer 0 < if KO, > 0 if OK
     */
    public function delete(User $user, int $noTrigger = 0, bool $softDelete = true): int
    {
        return $softDelete
            ? $this->setDeleted($user, $noTrigger)
            : $this->deleteCommon($user, $noTrigger);
    }

    /**
     * Validate object
     *
     * @param  User      $user      User making status change
     * @param  int<0,1>  $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>            Return integer 0 < if OK, 0 = Nothing done, > 0 if KO
     * @throws Exception
     */
    public function validate(User $user, int $noTrigger = 0): int
    {
        $error = 0;

        // Protection
        if ($this->status == static::STATUS_VALIDATED) {
            dol_syslog(get_class($this) . '::validate action abandonned: already validated', LOG_WARNING);
            return 0;
        }

        $this->db->begin();

        // Define new ref
        if ((preg_match('/^\(?PROV/i', $this->ref) || empty($this->ref))) {
            $num = $this->getNextNumRef();
        } else {
            $num = $this->ref;
        }
        $this->newref = $num;

        if (!empty($num)) {
            // Validate
            $sql  = 'UPDATE ' . $this->db->prefix() . $this->table_element;
            $sql .= " SET ";
            if (!empty($this->fields['ref'])) {
                $sql .= " ref = '" . $this->db->escape($num) . "',";
            }
            $sql .= ' status = ' . static::STATUS_VALIDATED;
            $sql .= ' WHERE rowid = ' . ($this->id);

            dol_syslog(get_class($this) . '::validate()', LOG_DEBUG);
            $resql = $this->db->query($sql);
            if (!$resql) {
                dol_print_error($this->db);
                $this->error = $this->db->lasterror();
                $error++;
            }

            if (!$error && !$noTrigger) {
                // Call trigger
                $result = $this->call_trigger(dol_strtoupper($this->element) . '_VALIDATE', $user);
                if ($result < 0) {
                    $error++;
                }
                // End call triggers
            }
        }

        if (!$error) {
            $this->oldref = $this->ref;

            // Rename directories if dir was a temporary ref : the attachments, and the documents generated while a draft
            if (preg_match('/^\(?PROV/i', $this->ref) && $this->moveRefDirectories($this->ref, $num) < 0) {
                $error++;
            }
        }

        // Set new ref and current status
        if (!$error) {
            $this->ref    = $num;
            $this->status = static::STATUS_VALIDATED;
        }

        if (!$error) {
            $this->db->commit();
            return 1;
        } else {
            $this->db->rollback();
            return -1;
        }
    }

    /**
     * Directories of the module output that keep the files of the object under its ref
     *
     * The one of the object (attachments, answer photos...) and, apart, the ones of the documents generated for it,
     * each under <document type>/<ref> : <element>document, the type of each model declared for the object
     * (addDocumentModel(<model>, '<element>document'), the model name without its _odt suffix : a training session of
     * DoliMeet has its attendance sheets under attendancesheetdocument), and any other type recorded for the object in
     * llx_saturne_object_documents. A module keeping other files under the ref of its object adds their directory by
     * overriding this method.
     *
     * @return string[] Directories, relative to the output directory of the module, without the ref
     */
    public function getRefDirectories(): array
    {
        $refDirectories = [$this->element, $this->element . 'document'];

        $sql  = 'SELECT nom AS type FROM ' . $this->db->prefix() . 'document_model';
        $sql .= " WHERE type = '" . $this->db->escape($this->element . 'document') . "'";
        if ($this->id > 0) {
            $sql .= ' UNION SELECT type FROM ' . $this->db->prefix() . 'saturne_object_documents';
            $sql .= ' WHERE parent_id = ' . ((int) $this->id);
            $sql .= " AND parent_type = '" . $this->db->escape($this->element) . "'";
            $sql .= " AND module_name = '" . $this->db->escape($this->module) . "'";
        }

        $resql = $this->db->query($sql);
        if ($resql) {
            while ($obj = $this->db->fetch_object($resql)) {
                // The type names a directory : nothing that could lead out of the output of the module
                $type = preg_replace('/_odt$/', '', (string) $obj->type);
                if (preg_match('/^[a-z0-9_-]+$/i', $type)) {
                    $refDirectories[] = $type;
                }
            }
            $this->db->free($resql);
        }

        return array_values(array_unique($refDirectories));
    }

    /**
     * Move the directories of the object from a ref to another one, the rows of llx_ecm_files of their files with them
     *
     * Run by validate() when a draft takes its definitive ref in place of (PROVn), and by saturne_recover_prov_directories()
     * for an object validated before its files followed. Nothing is ever overwritten : a directory whose destination does
     * not exist yet moves at once, otherwise its files join the destination one by one and a file the destination already
     * has stays where it is, with its directory. The files named after the old ref take the new one, the others keep their
     * name (a generated document carries the ref it was generated with). The index is updated first, in the transaction of
     * the caller, the disk once every update went through.
     *
     * @param  string      $oldRef         Ref the files are stored under, ex. (PROV12)
     * @param  string      $newRef         Ref they go to
     * @param  string[]    $refDirectories Directories to handle, relative to the output directory of the module : all the
     *                                     ones of getRefDirectories() when empty
     * @return int<-1,max>                 Number of directories moved or merged, -1 if KO
     */
    public function moveRefDirectories(string $oldRef, string $newRef, array $refDirectories = []): int
    {
        global $conf;

        require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';

        // Output of the module of the object : getMultidirOutput($this) looks for the conf of the element
        // ($conf->survey), not the one of the module ($conf->digiquali), and never found the directory
        $moduleNameLowerCase = dol_strtolower($this->module);
        $entity              = !empty($this->entity) ? (int) $this->entity : (int) $conf->entity;
        $moduleOutputDir     = $conf->$moduleNameLowerCase->multidir_output[$entity] ?? '';

        $oldRef = dol_sanitizeFileName($oldRef);
        $newRef = dol_sanitizeFileName($newRef);
        if (empty($moduleOutputDir) || $oldRef === '' || $newRef === '' || $oldRef === $newRef) {
            return 0;
        }

        // Paths of the index are relative to DOL_DATA_ROOT : <module>/<directory>/<ref>, behind the entity beyond the first one
        $toEcmPath = function (string $path): string {
            return preg_replace('/^' . preg_quote(DOL_DATA_ROOT, '/') . '\//', '', $path);
        };
        // A file named after the old ref takes the new one, in its own directory
        $renamed = function (string $relativePath) use ($oldRef, $newRef): string {
            $fileName = preg_replace('/^' . preg_quote($oldRef, '/') . '/', $newRef, basename($relativePath));
            return (dirname($relativePath) !== '.' ? dirname($relativePath) . '/' : '') . $fileName;
        };

        $moves  = []; // Whole directories, the destination does not exist : source => destination
        $merges = []; // Files joining an existing destination : [source, destination, [relative source => relative destination]]
        foreach (!empty($refDirectories) ? $refDirectories : $this->getRefDirectories() as $refDirectory) {
            $dirSource = $moduleOutputDir . '/' . $refDirectory . '/' . $oldRef;
            $dirDest   = $moduleOutputDir . '/' . $refDirectory . '/' . $newRef;
            if (!dol_is_dir($dirSource)) {
                continue;
            }
            if (!file_exists($dirDest)) {
                $moves[$dirSource] = $dirDest;
                continue;
            }

            $files = [];
            foreach (dol_dir_list($dirSource, 'files', 1, '', null, 'name', SORT_ASC, 0, 1) as $fileEntry) {
                $relativeDest = $renamed($fileEntry['relativename']);
                if (file_exists($dirDest . '/' . $relativeDest)) {
                    dol_syslog(get_class($this) . '::moveRefDirectories ' . $dirDest . '/' . $relativeDest . ' already exists, ' . $fileEntry['fullname'] . ' is kept', LOG_WARNING);
                    continue;
                }
                $files[$fileEntry['relativename']] = $relativeDest;
            }
            if (!empty($files)) {
                $merges[] = [$dirSource, $dirDest, $files];
            }
        }

        foreach ($moves as $dirSource => $dirDest) {
            $ecmDirSource = $toEcmPath($dirSource);
            $ecmDirDest   = $toEcmPath($dirDest);
            $inDirSource  = "(filepath = '" . $this->db->escape($ecmDirSource) . "' OR filepath LIKE '" . $this->db->escape($this->db->escapeforlike($ecmDirSource)) . "/%') AND entity = " . $entity;

            // The files named after the old ref, in the directory and its sub-directories, as on the disk below
            $sql  = 'UPDATE ' . $this->db->prefix() . 'ecm_files';
            $sql .= " SET filename = CONCAT('" . $this->db->escape($newRef) . "', SUBSTR(filename, " . (strlen($oldRef) + 1) . '))';
            $sql .= " WHERE filename LIKE '" . $this->db->escape($this->db->escapeforlike($oldRef)) . "%' AND " . $inDirSource;
            if (!$this->db->query($sql)) {
                $this->error = $this->db->lasterror();
                return -1;
            }

            // Then the path of every file of the directory and of its sub-directories (answer photos...)
            $sql  = 'UPDATE ' . $this->db->prefix() . 'ecm_files';
            $sql .= " SET filepath = CONCAT('" . $this->db->escape($ecmDirDest) . "', SUBSTR(filepath, " . (strlen($ecmDirSource) + 1) . '))';
            $sql .= ' WHERE ' . $inDirSource;
            if (!$this->db->query($sql)) {
                $this->error = $this->db->lasterror();
                return -1;
            }
        }

        // Merged files : the row of each file that moves, a file kept where it is keeps its row
        foreach ($merges as [$dirSource, $dirDest, $files]) {
            foreach ($files as $relativeSource => $relativeDest) {
                $sql  = 'UPDATE ' . $this->db->prefix() . 'ecm_files';
                $sql .= " SET filepath = '" . $this->db->escape($toEcmPath(dirname($dirDest . '/' . $relativeDest))) . "',";
                $sql .= " filename = '" . $this->db->escape(basename($relativeDest)) . "'";
                $sql .= " WHERE filepath = '" . $this->db->escape($toEcmPath(dirname($dirSource . '/' . $relativeSource))) . "'";
                $sql .= " AND filename = '" . $this->db->escape(basename($relativeSource)) . "' AND entity = " . $entity;
                if (!$this->db->query($sql)) {
                    $this->error = $this->db->lasterror();
                    return -1;
                }
            }
        }

        foreach ($moves as $dirSource => $dirDest) {
            dol_syslog(get_class($this) . '::moveRefDirectories rename dir ' . $dirSource . ' into ' . $dirDest);
            if (!@rename($dirSource, $dirDest)) {
                dol_syslog(get_class($this) . '::moveRefDirectories cannot rename ' . $dirSource . ' into ' . $dirDest, LOG_ERR);
                continue;
            }

            // Rename docs starting with $oldRef with $newRef, never over an existing file
            $listOfFiles = dol_dir_list($dirDest, 'files', 1, '^' . preg_quote($oldRef, '/'));
            foreach ($listOfFiles as $fileEntry) {
                $fileDest = $fileEntry['path'] . '/' . basename($renamed($fileEntry['name']));
                if (!file_exists($fileDest)) {
                    @rename($fileEntry['path'] . '/' . $fileEntry['name'], $fileDest);
                }
            }
        }

        foreach ($merges as [$dirSource, $dirDest, $files]) {
            dol_syslog(get_class($this) . '::moveRefDirectories merge ' . count($files) . ' file(s) of ' . $dirSource . ' into ' . $dirDest);
            foreach ($files as $relativeSource => $relativeDest) {
                dol_mkdir(dirname($dirDest . '/' . $relativeDest));
                if (!@rename($dirSource . '/' . $relativeSource, $dirDest . '/' . $relativeDest)) {
                    dol_syslog(get_class($this) . '::moveRefDirectories cannot move ' . $dirSource . '/' . $relativeSource, LOG_ERR);
                }
            }

            // Remove the directories the merge emptied, deepest first : rmdir() leaves the ones still holding a file
            $dirs = dol_dir_list($dirSource, 'directories', 1, '', null, 'name', SORT_ASC, 0, 1);
            usort($dirs, function ($a, $b) {
                return strlen($b['fullname']) <=> strlen($a['fullname']);
            });
            foreach ($dirs as $dir) {
                @rmdir($dir['fullname']);
            }
            @rmdir($dirSource);
        }

        return count($moves) + count($merges);
    }

    /**
     * Set deleted status
     *
     * @param  User      $user      Object user that modify
     * @param  int<0,1>  $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>            Return integer 0 < if KO, > 0 if OK
     */
    public function setDeleted(User $user, int $noTrigger = 0): int
    {
        return $this->setStatusCommon($user, static::STATUS_DELETED, $noTrigger, strtoupper($this->element) . '_DELETE');
    }

    /**
     * Set draft status
     *
     * @param  User      $user      Object user that modify
     * @param  int<0,1>  $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>            Return integer 0 < if KO, > 0 if OK
     */
    public function setDraft(User $user, int $noTrigger = 0): int
    {
        // Protection
        if ($this->status <= static::STATUS_DRAFT) {
            return 0;
        }

        return $this->setStatusCommon($user, static::STATUS_DRAFT, $noTrigger, strtoupper($this->element) . '_UNVALIDATE');
    }

    /**
     * Set locked status
     *
     * @param  User      $user      Object user that modify
     * @param  int<0,1>  $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>            Return integer 0 < if KO, > 0 if OK
     */
    public function setLocked(User $user, int $noTrigger = 0): int
    {
        return $this->setStatusCommon($user, static::STATUS_LOCKED, $noTrigger, strtoupper($this->element) . '_LOCK');
    }

    /**
     * Set archived status
     *
     * @param  User      $user      Object user that modify
     * @param  int<0,1>  $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>            Return integer 0 < if KO, > 0 if OK
     */
    public function setArchived(User $user, int $noTrigger = 0): int
    {
        return $this->setStatusCommon($user, static::STATUS_ARCHIVED, $noTrigger, strtoupper($this->element) . '_ARCHIVE');
    }

    /**
     * Set unarchived status (back to validated)
     *
     * @param  User      $user      Object user that modify
     * @param  int<0,1>  $noTrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,1>            Return integer 0 < if KO, 0 if not archived, > 0 if OK
     */
    public function setUnarchived(User $user, int $noTrigger = 0): int
    {
        // Protection : seul un élément archivé peut être désarchivé
        if ((int) $this->status !== static::STATUS_ARCHIVED) {
            return 0;
        }

        return $this->setStatusCommon($user, static::STATUS_VALIDATED, $noTrigger, strtoupper($this->element) . '_UNARCHIVE');
    }

    /**
     * Is the object in a state where its content can still be modified?
     *
     * True only for draft/validated. Locked, archived (and deleted) objects are read-only.
     * This is the server-side counterpart of the UI convention `status < STATUS_LOCKED`.
     *
     * @return bool True if content modifications are allowed
     */
    public function isModifiable(): bool
    {
        return (int) $this->status >= static::STATUS_DRAFT
            && (int) $this->status < static::STATUS_LOCKED;
    }

    /**
     * Can the object be locked now?
     *
     * Only a validated object can be locked. An object with its own conditions (verdict, signatures...)
     * overrides it, so that the mass lock skips what the card would not let lock.
     *
     * @return bool True if the object can be locked
     */
    public function isLockable(): bool
    {
        return (int) $this->status == static::STATUS_VALIDATED;
    }

    /**
     * Return array of data to show into a tooltip
     * This method must be implemented in each object class
     *
     * @param  array<string,mixed>   $params params to construct tooltip data
     * @return array<string,string>         Data to show in tooltip
     */
    public function getTooltipContentArray($params): array
    {
        global $langs;

        // The tooltip is fetched by core/ajax/ajaxtooltip.php, which loads no module language file: without them,
        // the element name and the status are shown untranslated (Control, StatusDraft...)
        $langs->loadLangs(['object@saturne', $this->module . '@' . $this->module]);

        $datas = [];

        if (getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER')) {
            return ['optimize' => $langs->trans('Show' . dol_ucfirst($this->element))];
        }
        $datas['picto'] = img_picto('', $this->picto) . ' <u>' . $langs->trans(dol_ucfirst($this->element)) . '</u>';
        if (isset($this->status)) {
            $datas['picto'] .= ' ' . $this->getLibStatut(5);
        }
        // isset() rather than property_exists(): a typed property left uninitialized
        // by a failed fetch() does exist, but reading it raises a fatal error
        if (isset($this->ref)) {
            $datas['ref'] = '<br><b>' . $langs->trans('Ref') . ' : </b> ' . $this->ref;
        }
        if (isset($this->label)) {
            $datas['label'] = '<br><b>' . $langs->trans('Label') . ' : </b> ' . $this->label;
        }

        return $datas;
    }

    /**
     * Return a link to the object card (with optionaly the picto)
     *
     * @param  int     $withPicto           Include picto in link (0 = No picto, 1 = Include picto into link, 2 = Only picto)
     * @param  string  $option              On what the link point to ('nolink', ...)
     * @param  int     $noToolTip           1 = Disable tooltip
     * @param  string  $moreCSS             Add more css on link
     * @param  int     $saveLastSearchValue -1 = Auto, 0 = No save of lastsearch_values when clicking, 1 = Save lastsearch_values whenclicking
     * @param  int     $addLabel            0 = Default, 1 = Add label into string, >1 = Add first chars into string
     * @return string                       String with URL
     */
    public function getNomUrl(int $withPicto = 0, string $option = '', int $noToolTip = 0, string $moreCSS = '', int $saveLastSearchValue = -1, int $addLabel = 0): string
    {
        global $action, $conf, $hookmanager, $langs;

        if (!empty($conf->dol_no_mouse_hover)) {
            // Force disable tooltips
            $noToolTip = 1;
        }

        $result = '';
        $params = [
            'id'         => $this->id,
            'objecttype' => $this->element . ($this->module ? '@' . $this->module : ''),
            'option'     => $option,
        ];
        $classForTooltip = 'classfortooltip';
        $dataParams      = '';
        if (getDolGlobalInt('MAIN_ENABLE_AJAX_TOOLTIP')) {
            $classForTooltip = 'classforajaxtooltip';
            $dataParams      = ' data-params="' . dol_escape_htmltag(json_encode($params)) . '"';
            $label           = '';
        } else {
            $label = implode($this->getTooltipContentArray($params));
        }

        $baseurl = dol_buildpath('/' . $this->module . '/view/' . $this->element . '/' . $this->element . '_card.php', 1);
        $query   = ['id' => $this->id];
        if ($option !== 'nolink') {
            // Add param to save lastsearch_values or not
            $addSaveLastSearchValues = ($saveLastSearchValue == 1 ? 1 : 0);
            if ($saveLastSearchValue == -1 && isset($_SERVER['PHP_SELF']) && preg_match('/list\.php/', $_SERVER['PHP_SELF'])) {
                $addSaveLastSearchValues = 1;
            }
            if ($addSaveLastSearchValues) {
                $query = array_merge($query, ['save_lastsearch_values' => 1]);
            }
        }
        // TODO: replace with dolBuildUrl($baseurl, $query) once Dolibarr 22 support is dropped (function introduced in Dolibarr 24)
        $url = $baseurl . '?' . http_build_query($query);

        $linkclose = '';
        if (empty($noToolTip)) {
            if (getDolGlobalInt('MAIN_OPTIMIZEFORTEXTBROWSER')) {
                $label      = $langs->trans('Show' . dol_ucfirst($this->element));
                $linkclose .= ' alt="' . dolPrintHTMLForAttribute($label) . '"';
            }
            $linkclose .= ($label ? ' title="' . dolPrintHTMLForAttribute($label) . '"' : ' title="tocomplete"');
            $linkclose .= $dataParams . ' class="' . $classForTooltip . ($moreCSS ? ' ' . $moreCSS : '') . '"';
        } else {
            $linkclose = ($moreCSS ? ' class="' . $moreCSS . '"' : '');
        }

        if ($option == 'nolink') {
            $linkstart = '<span';
        } else {
            $linkstart = '<a href="' . $url . '"';
        }
        if ($option == 'blank') {
            $linkstart .= ' target=_blank';
        }
        $linkstart .= $linkclose . '>';
        if ($option == 'nolink') {
            $linkend = '</span>';
        } else {
            $linkend = '</a>';
        }

        $result .= $linkstart;

        if (empty($this->showphoto_on_popup)) {
            if ($withPicto) {
                $result .= img_object(($noToolTip ? '' : $label), ($this->picto ?: 'generic'), (($withPicto != 2) ? 'class="paddingright"' : ''), 0, 0, $noToolTip ? 0 : 1);
            }
            //@todo gérer le else
        }

        if ($withPicto != 2) {
            $result .= $this->ref;
        }

        $result .= $linkend;

        if ($withPicto != 2) {
            if ($withPicto == 3) {
                $addLabel = 1;
            }
            $result .= (($addLabel && isset($this->label)) ? '<span class="opacitymedium"> - <span contenteditable="true" data-field="label">' . dol_trunc($this->label, ($addLabel > 1 ? $addLabel : 0)) . '</span></span>' : '');
        }

        $hookmanager->initHooks([$this->element . 'dao']);
        $parameters = ['id' => $this->id, 'getnomurl' => &$result];
        $resHook    = $hookmanager->executeHooks('getNomUrl', $parameters, $this, $action);
        if ($resHook > 0) {
            $result = $hookmanager->resPrint;
        } else {
            $result .= $hookmanager->resPrint;
        }

        return $result;
    }

    /**
     * Initialize status labels
     *
     * @return void
     */
    protected function initStatutLabels(): void
    {
        global $langs;

        $this->labelStatus[static::STATUS_DELETED]      = $langs->transnoentitiesnoconv('Deleted');
        $this->labelStatus[static::STATUS_DRAFT]        = $langs->transnoentitiesnoconv('StatusDraft');
        $this->labelStatus[self::STATUS_VALIDATED]      = $langs->transnoentitiesnoconv('Validated');
        $this->labelStatus[self::STATUS_LOCKED]         = $langs->transnoentitiesnoconv('Locked');
        $this->labelStatus[self::STATUS_ARCHIVED]       = $langs->transnoentitiesnoconv('Archived');

        $this->labelStatusShort[static::STATUS_DELETED] = $langs->transnoentitiesnoconv('Deleted');
        $this->labelStatusShort[static::STATUS_DRAFT]   = $langs->transnoentitiesnoconv('StatusDraft');
        $this->labelStatusShort[self::STATUS_VALIDATED] = $langs->transnoentitiesnoconv('Validated');
        $this->labelStatusShort[self::STATUS_LOCKED]    = $langs->transnoentitiesnoconv('Locked');
        $this->labelStatusShort[self::STATUS_ARCHIVED]  = $langs->transnoentitiesnoconv('Archived');
    }

    /**
     * Return the status type for dolGetStatus
     *
     * @param  int    $status ID status
     * @return string         Status type
     */
    protected function getStatusType(int $status): string
    {
        // TODO: PHP8+ replace switch with match()
        switch ($status) {
            case self::STATUS_VALIDATED:
                return 'status4';
            case self::STATUS_LOCKED:
                return 'status6';
            case self::STATUS_ARCHIVED:
                return 'status8';
            case self::STATUS_DELETED:
                return 'status9';
            default:
                return 'status' . $status;
        }
    }

    /**
     * Return the status
     *
     * @param  int    $status ID status
     * @param  int    $mode   0 = long label, 1 = short label, 2 = Picto + short label, 3 = Picto, 4 = Picto + long label, 5 = Short label + Picto, 6 = Long label + Picto
     * @return string         Label of status
     */
    public function LibStatut(int $status, int $mode = 0): string
    {
        if (empty($this->labelStatus) || empty($this->labelStatusShort)) {
            $this->initStatutLabels();
        }

        return dolGetStatus($this->labelStatus[$status], $this->labelStatusShort[$status], '', $this->getStatusType($status), $mode);
    }

    /**
     * Return the label of the status
     *
     * @param  int    $mode 0 = long label, 1 = short label, 2 = Picto + short label, 3 = Picto, 4 = Picto + long label, 5 = Short label + Picto, 6 = Long label + Picto
     * @return string       Label of status
     */
    public function getLibStatut(int $mode = 0): string
    {
        // Status null (object not fetched, empty column): LibStatut() is typed int, a fatal otherwise
        return $this->LibStatut((int) $this->status, $mode);
    }

    /**
     * Load the info information in the object
     *
     * @param  int  $id ID of object
     * @return void
     */
    public function info(int $id): void
    {
        $sql = 'SELECT t.rowid, t.date_creation as datec';
        if (!empty($this->isextrafieldmanaged) && $this->isextrafieldmanaged == 1) {
            // An object that never had any extrafield has no row there: GREATEST() gives null as soon as one value is null
            $sql .= ', GREATEST(t.tms, COALESCE(te.tms, t.tms)) as datem';
        } else {
            $sql .= ', t.tms as datem';
        }
        if (!empty($this->fields['fk_user_creat'])) {
            $sql .= ', t.fk_user_creat';
        }
        if (!empty($this->fields['fk_user_modif'])) {
            $sql .= ', t.fk_user_modif';
        }
        $sql .= ' FROM ' . $this->db->prefix() . $this->table_element . ' as t';
        if (!empty($this->isextrafieldmanaged) && $this->isextrafieldmanaged == 1) {
            $sql .= ' LEFT JOIN ' . $this->db->prefix() . $this->table_element . '_extrafields as te ON te.fk_object = t.rowid';
        }
        $sql .= ' WHERE t.rowid = ' . $id;

        $result = $this->db->query($sql);
        if ($result) {
            if ($this->db->num_rows($result)) {
                $obj = $this->db->fetch_object($result);

                $this->id = $obj->rowid;

                if (!empty($this->fields['fk_user_creat'])) {
                    $this->user_creation_id = $obj->fk_user_creat;
                }
                if (!empty($this->fields['fk_user_modif'])) {
                    $this->user_modification_id = $obj->fk_user_modif;
                }

                $this->date_creation     = $this->db->jdate($obj->datec);
                $this->date_modification = empty($obj->datem) ? '' : $this->db->jdate($obj->datem);
            }

            $this->db->free($result);
        } else {
            dol_print_error($this->db);
        }
    }

    /**
     * Initialise object with example values
     * ID must be 0 if object instance is a specimen
     *
     * @return void
     */
    public function initAsSpecimen(): void
    {
        $this->initAsSpecimenCommon();
    }

    /**
     * Returns the reference to the following non-used object depending on the active numbering module
     *
     * @param  string $objectType Object type (used to get the numbering module if $this->element is not wanted for this object)
     *
     * @return string             Object free reference
     */
    public function getNextNumRef(string $objectType = ''): string
    {
        global $langs;

        $moduleNameUpperCase      = dol_strtoupper($this->module);
        $element                  = $objectType ?: $this->element;
        $modRefConfName           = $moduleNameUpperCase . '_' . dol_strtoupper($element) . '_ADDON';
        $numberingModuleName      = [$objectType ? $this->element . '/' . $element : $element => getDolGlobalString($modRefConfName, 'mod_' . $element . '_standard')];
        list($objNumberingModule) = saturne_require_objects_mod($numberingModuleName, dol_strtolower($this->module));

        if (is_object($objNumberingModule)) {
            $numRef = $objNumberingModule->getNextValue($this);

            if ($numRef != '' && $numRef != '-1') {
                return $numRef;
            } else {
                $this->error = $objNumberingModule->error;
                return '';
            }
        } else {
            print $langs->trans('Error') . ' ' . $langs->trans('ClassNotFound') . ' ' . getDolGlobalString($moduleNameUpperCase);
            return '';
        }
    }

    /**
     * Sets object to given categories
     *
     * Assign the object to all categories not yet assigned
     * Unassign object from existing categories not supplied in $categories (if $removeExisting==true)
     * If $removeExisting is false, existing categories are left untouched
     *
     * @param  int[]|int $categories     Category ID or array of Categories IDs
     * @param  string    $typeCateg      Category type ('customer', 'supplier', 'website_page', ...)
     *                                   defined into const class Categorie type
     * @param  boolean   $removeExisting True : Remove existing categories from Object if not supplies by $categories,
     *                                   False : Let them
     * @return int                       Return integer <0 if KO, >0 if OK
    */
    public function setCategories($categories, string $typeCateg = '', bool $removeExisting = false): int
    {
        if ($this->isCategoryManaged == 1) {
            $typeCateg = $typeCateg ?: $this->element;
            return parent::setCategoriesCommon($categories, $typeCateg, $removeExisting);
        }
        return 0;
    }

    /**
     * Delete all links between an object $this
     *
     * @param  int|null  $sourceid   Object source id
     * @param  string    $sourcetype Object source type
     * @param  int|null  $targetid   Object target id
     * @param  string    $targettype Object target type
     * @param  int       $rowid      Row id of line to delete. If defined, other parameters are not used.
     * @param  User|null $f_user     User that create
     * @param  int<0,1>  $notrigger  1 = Does not execute triggers, 0 = execute triggers
     * @return int                   > 0 if OK, <0 if KO
     * @see add_object_linked(), updateObjectLinked(), fetchObjectLinked()
     */
    public function deleteObjectLinked($sourceid = null, $sourcetype = '', $targetid = null, $targettype = '', $rowid = 0, $f_user = null, $notrigger = 0)
    {
        global $user;

        $deletesource = false;
        $deletetarget = false;
        $f_user       = isset($f_user) ? $f_user : $user;

        if (!empty($sourceid) && !empty($sourcetype) && !empty($targetid) && !empty($targettype)) {
            $deletesource = true;
            $deletetarget = true;
        } elseif (!empty($sourceid) && !empty($sourcetype) && empty($targetid) && empty($targettype)) {
            $deletesource = true;
        } elseif (empty($sourceid) && empty($sourcetype) && !empty($targetid) && !empty($targettype)) {
            $deletetarget = true;
        }

        $sourceid   = (!empty($sourceid) ? $sourceid : $this->id);
        $sourcetype = (!empty($sourcetype) ? $sourcetype : $this->element);
        $targetid   = (!empty($targetid) ? $targetid : $this->id);
        $targettype = (!empty($targettype) ? $targettype : $this->element);
        $this->db->begin();
        $error = 0;

        if (!$notrigger) {
            // Call trigger
            $this->context['link_id']          = $rowid;
            $this->context['link_source_id']   = $sourceid;
            $this->context['link_source_type'] = $sourcetype;
            $this->context['link_target_id']   = $targetid;
            $this->context['link_target_type'] = $targettype;

            $result = $this->call_trigger('OBJECT_LINK_DELETE', $f_user);
            if ($result < 0) {
                $error++;
            }
            // End call triggers
        }

        if (!$error) {
            $sql  = 'DELETE FROM ' . $this->db->prefix() . 'element_element';
            $sql .= ' WHERE';
            if ($rowid > 0) {
                $sql .= ' rowid = ' . ((int) $rowid);
            } else {
                if ($deletesource && $deletetarget) {
                    $sql .= ' (fk_source = ' . ((int) $sourceid) . " AND sourcetype = '" . $this->db->escape($sourcetype) . "')";
                    $sql .= ' AND';
                    $sql .= ' (fk_target = ' . ((int) $targetid) . " AND targettype = '" . $this->db->escape($targettype) . "')";
                } elseif ($deletesource) {
                    $sql .= ' fk_source = ' . ((int) $sourceid) . " AND sourcetype = '" . $this->db->escape($sourcetype) . "'";
                    $sql .= ' AND fk_target = ' . ((int) $sourceid) . " AND targettype = '" . $this->db->escape($targettype) . "'";
                } elseif ($deletetarget) {
                    $sql .= ' fk_target = ' . ((int) $targetid) . " AND targettype = '" . $this->db->escape($targettype) . "'";
                    $sql .= ' AND fk_source = ' . ((int) $targetid) . " AND sourcetype = '" . $this->db->escape($targettype) . "'";
                } else {
                    $sql .= ' (fk_source = ' . ((int) $sourceid) . " AND sourcetype = '" . $this->db->escape($sourcetype) . "')";
                    $sql .= ' OR';
                    $sql .= ' (fk_target = ' . ((int) $targetid) . " AND targettype = '" . $this->db->escape($targettype) . "')";
                }
            }

            dol_syslog(get_class($this) . "::deleteObjectLinked", LOG_DEBUG);
            if (!$this->db->query($sql)) {
                $this->error = $this->db->lasterror();
                $this->errors[] = $this->error;
                $error++;
            }
        }

        if (!$error) {
            $this->db->commit();
            return 1;
        } else {
            $this->db->rollback();
            return 0;
        }
    }

    /**
     * Update object into database, the stored one being kept in oldcopy for the triggers (#2134)
     *
     * The core leaves oldcopy to the caller, who seldom sets it: a trigger could not tell what the update changes.
     * A copy set by the caller is left alone.
     *
     * @param  User     $user      User that modifies
     * @param  int<0,1> $notrigger 0 = launch triggers after, 1 = disable triggers
     * @return int<-1,max>         Return integer 0 < if KO, ID of the object if OK
     */
    public function updateCommon(User $user, $notrigger = 0)
    {
        $loadOldCopy = !$notrigger && empty($this->oldcopy) && $this->id > 0;
        if ($loadOldCopy) {
            // With its extrafields: without them, the core takes a password extrafield for a new one and encrypts it again
            $storedObject  = clone $this;
            $this->oldcopy = $storedObject->fetchCommon($this->id) > 0 ? $storedObject : null;
        }

        $result = parent::updateCommon($user, $notrigger);

        if ($loadOldCopy) {
            $this->oldcopy = null;
        }

        return $result;
    }

    /**
     * Get the fields and the extrafields whose value differs from the one of oldcopy (#2134)
     *
     * The technical fields and the passwords are left out. The values are readable ones, in plain text, both empty for a
     * field that has nothing readable (JSON). Meant for the triggers: oldcopy only lasts for the update.
     *
     * @return array<string, array{label: string, old: string, new: string}> Changes by field, "options_" prefixed for an extrafield
     */
    public function getChangedFields(): array
    {
        global $langs;

        if (!is_object($this->oldcopy)) {
            return [];
        }

        $changes         = [];
        $technicalFields = ['rowid', 'entity', 'ref_ext', 'import_key', 'date_creation', 'tms', 'date_modification', 'fk_user_creat', 'fk_user_modif', 'last_main_doc', 'model_pdf'];
        foreach ($this->fields as $field => $info) {
            if (in_array($field, $technicalFields, true) || strpos($info['type'], 'password') === 0) {
                continue;
            }

            $oldValue = $this->oldcopy->$field ?? null;
            $newValue = $this->$field ?? null;
            if ($this->getComparableFieldValue($info, $oldValue) !== $this->getComparableFieldValue($info, $newValue)) {
                $changes[$field] = [
                    'label' => $this->getReadableFieldLabel($field),
                    'old'   => $this->getReadableFieldValue($field, $oldValue, $this->oldcopy),
                    'new'   => $this->getReadableFieldValue($field, $newValue, $this),
                ];
            }
        }

        if (empty($this->array_options) || !is_array($this->array_options)) {
            return $changes;
        }

        require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';

        $extraFields = new ExtraFields($this->db);
        $labels      = $extraFields->fetch_name_optionals_label($this->table_element);
        foreach ($labels as $key => $label) {
            $type = $extraFields->attributes[$this->table_element]['type'][$key] ?? '';
            if (!array_key_exists('options_' . $key, $this->array_options) || in_array($type, ['password', 'separate'], true)) {
                continue;
            }

            $values = [];
            foreach ([$this->oldcopy->array_options['options_' . $key] ?? '', $this->array_options['options_' . $key] ?? ''] as $value) {
                $values[] = is_array($value) ? implode(',', $value) : (string) $value;
            }
            // Same value once the form went through: an unchecked box is 0 or empty, a price may lose its decimals
            if ($values[0] === $values[1] || (is_numeric($values[0] ?: 0) && is_numeric($values[1] ?: 0) && (float) $values[0] === (float) $values[1])) {
                continue;
            }

            $readableValues = [];
            foreach ($values as $value) {
                if ($type == 'boolean') {
                    $readableValues[] = yn((int) $value);
                } else {
                    $readableValues[] = $value === '' ? $langs->transnoentities('EmptyFieldValue') : $this->getShortPlainText($extraFields->showOutputField($key, $value, '', $this->table_element));
                }
            }
            $changes['options_' . $key] = ['label' => $langs->transnoentities($label), 'old' => $readableValues[0], 'new' => $readableValues[1]];
        }

        return $changes;
    }

    /**
     * Describe the fields getChangedFields() returns, one per line
     *
     * @return string HTML, empty when nothing changed or when the object has no oldcopy
     */
    public function getChangesDescription(): string
    {
        $description = '';
        foreach ($this->getChangedFields() as $change) {
            $description .= dol_escape_htmltag($change['label']);
            if ($change['old'] !== '' || $change['new'] !== '') {
                $description .= ' : ' . dol_escape_htmltag($change['old']) . ' → ' . dol_escape_htmltag($change['new']);
            }
            $description .= '<br>';
        }

        return $description;
    }

    /**
     * Sum the fields getChangedFields() returns up on one line, for the label of an event
     *
     * A short value is given before and after, a longer one only has its field named.
     *
     * @return string Plain text, empty when nothing changed or when the object has no oldcopy
     */
    public function getChangesSummary(): string
    {
        $summary = [];
        foreach ($this->getChangedFields() as $change) {
            $hasShortValues = ($change['old'] !== '' || $change['new'] !== '') && dol_strlen($change['old']) <= 30 && dol_strlen($change['new']) <= 30;
            $summary[]      = $change['label'] . ($hasShortValues ? ' ' . $change['old'] . ' → ' . $change['new'] : '');
        }

        return implode(', ', $summary);
    }

    /**
     * Get the value of a field in a form where two equal values are identical
     *
     * A value read from the database and the one of a form seldom have the same type: '48' and 48, null, '' and 0.
     *
     * @param  array<string, mixed> $info  Definition of the field
     * @param  mixed                $value Value of the field
     * @return string                      Value to compare
     */
    private function getComparableFieldValue(array $info, $value): string
    {
        if (is_array($value) || is_object($value)) {
            return (string) json_encode($value);
        }
        if ($this->isInt($info) || $this->isFloat($info) || $this->isDate($info) || $info['type'] == 'boolean') {
            // -1 is what the lists of a form send when nothing is chosen
            $isLink = strpos($info['type'], 'integer:') === 0;
            $value  = (float) $value;

            return (string) ($isLink && $value < 0 ? 0.0 : $value);
        }

        return trim(str_replace("\r\n", "\n", (string) $value));
    }

    /**
     * Get the label of a field as a user reads it outside of its column, in plain text
     *
     * To complete in a child class for the fields whose label is cut short for the lists.
     *
     * @param  string $field Name of the field
     * @return string        Translated label
     */
    protected function getReadableFieldLabel(string $field): string
    {
        global $langs;

        return $langs->transnoentities($this->fields[$field]['label']);
    }

    /**
     * Get the value of a field as a user reads it, in plain text
     *
     * To complete in a child class for the fields whose value only makes sense there, such as the position of a category.
     *
     * @param  string $field  Name of the field
     * @param  mixed  $value  Value of the field
     * @param  object $source Object the value comes from: this one, or the one of oldcopy
     * @return string         Readable value, empty when the field has none
     */
    protected function getReadableFieldValue(string $field, $value, object $source): string
    {
        global $langs;

        $info = $this->fields[$field];
        if (is_array($value) || is_object($value) || (is_string($value) && preg_match('/^[\[{]/', $value) && json_decode($value) !== null)) {
            return '';
        }
        if ($info['type'] == 'boolean') {
            return yn((int) $value);
        }

        $isLink = preg_match('/^(integer|link|sellist)\b.*:/', $info['type']) === 1;
        if ($value === null || $value === '' || ($isLink && $value <= 0)) {
            return $langs->transnoentities('EmptyFieldValue');
        }
        if (isset($info['arrayofkeyval'][$value])) {
            return $langs->transnoentities($info['arrayofkeyval'][$value]);
        }
        if ($field == 'status' && is_numeric($value)) {
            return $this->getShortPlainText($this->LibStatut((int) $value));
        }
        if ($this->isDate($info)) {
            return dol_print_date($value, $info['type'] == 'date' ? 'day' : 'dayhour', 'tzuserrel');
        }
        if ($isLink) {
            return $this->getShortPlainText($this->showOutputField($info, $field, $value));
        }
        if ($this->isFloat($info)) {
            return price($value);
        }

        return $this->getShortPlainText((string) $value);
    }

    /**
     * Get a text without its HTML, on one line and cut to a length an event can show
     *
     * @param  string $text Text, HTML or not
     * @return string       Plain text
     */
    private function getShortPlainText(string $text): string
    {
        return dol_trunc(trim((string) preg_replace('/\s+/u', ' ', dol_string_nohtmltag($text, 1))), 200);
    }

    /**
     * Write generic information of trigger description
     *
     * Starts with what the update changes, when the trigger is the one of a modification.
     *
     * @return string Description to display in actioncomm->note_private
     */
    public function getTriggerDescription(): string
    {
        global $conf, $db, $langs, $mysoc;

        // CreatedByLogin and ModifiedByLogin
        $langs->load('other');

        $ret  = $this->getChangesDescription();
        $ret .= $langs->transnoentities('TechnicalID') . ' : ' . $this->id . '<br>';
        if (property_exists($this, 'ref') && !empty($this->ref)) {
            $ret .= $langs->transnoentities('Ref') . ' : ' . $this->ref . '<br>';
        }
        if (property_exists($this, 'label') && !empty($this->label)) {
            $ret .= $langs->transnoentities('Label') . ' : ' . $this->label . '<br>';
        }
        if (property_exists($this, 'description') && !empty($this->description)) {
            $ret .= $langs->transnoentities('Description') . ' : ' . $this->description . '<br>';
        }

        $ret .= $langs->transnoentities('DateCreation') . ' : ' . dol_print_date($this->date_creation, 'dayhoursec', 'tzuserrel') . '<br>';
        $ret .= $langs->transnoentities('DateModification') . ' : ' . dol_print_date($this->date_modification ?: $this->tms, 'dayhoursec', 'tzuserrel') . '<br>';

        if (property_exists($this, 'fk_user_creat') &&  !empty($this->fk_user_creat)) {
            $userTmp = new User($db);
            $result  = $userTmp->fetch($this->fk_user_creat);
            if ($result > 0) {
                $ret .= $langs->transnoentities('CreatedByLogin') . ' : ' . $userTmp->getFullName($langs) . '<br>';
            }
        }
        if (property_exists($this, 'fk_user_modif') && !empty($this->fk_user_modif)) {
            $userTmp = $userTmp ?? new User($db);
            $result  = $userTmp->fetch($this->fk_user_modif);
            if ($result > 0) {
                $ret .= $langs->transnoentities('ModifiedByLogin') . ' : ' . $userTmp->getFullName($langs) . '<br>';
            }
        }

        $ret .= $langs->transnoentities('EntityNumber') . ' : ' . $conf->entity . '<br>';
        $ret .= $langs->transnoentities('EntityName') . ' : ' . $mysoc->name . '<br>';

        if (property_exists($this, 'fk_soc') && isModEnabled('societe')) {
            $result = $this->fetch_thirdparty();
            if ($result > 0 && is_object($this->thirdparty)) {
                $ret .= $langs->transnoentities('ThirdParty') . ' : ' . (dol_strlen($this->thirdparty->name) > 0 ? $this->thirdparty->name : $langs->transnoentities('NoData')) . '<br>';
            }
        }
        if (property_exists($this, 'fk_project') && isModEnabled('project')) {
            $result = $this->fetchProject();
            if ($result > 0 && is_object($this->project)) {
                $ret .= $langs->transnoentities('Project') . ' : ' . $this->project->ref . ' ' . $this->project->title . '<br>';
            }
        }

        if (property_exists($this, 'note_public') && !empty($this->note_public)) {
            $ret .= $langs->transnoentities('NotePublic') . ' : ' . $this->note_public . '<br>';
        }
        if (property_exists($this, 'note_private') && !empty($this->note_private)) {
            $ret .= $langs->transnoentities('NotePrivate') . ' : ' . $this->note_private . '<br>';
        }
        if (property_exists($this, 'status') && !empty($this->status) && isset($this->fields['status']['arrayofkeyval'][$this->status])) {
            $ret .= $langs->transnoentities('Status') . ' : ' . $langs->transnoentities($this->fields['status']['arrayofkeyval'][$this->status]) . '<br>';
        }

        return $ret;
    }

    /**
     * Return a thumb for kanban views
     *
     * @param  string                   $option     Where point the link (0 => main card, 1,2 => shipment, 'nolink' => No link)
     * @param  array<string,mixed>|null $moreParams Parameters for load kanban view
     * @return string                               HTML code for Kanban thumb
     */
    public function getKanbanView(string $option = '', ?array $moreParams = null): string
    {
        $selected = (empty($moreParams['selected']) ? 0 : $moreParams['selected']);

        $out  = '<div class="box-flex-item box-flex-grow-zero">';
        $out .= '<div class="info-box info-box-sm">';
        $out .= '<span class="info-box-icon bg-infobox-action">';
        $out .= img_picto('', $this->picto);
        $out .= '</span>';
        $out .= '<div class="info-box-content">';
        $out .= '<span class="info-box-ref inline-block tdoverflowmax150 valignmiddle">' . (method_exists($this, 'getNomUrl') ? $this->getNomUrl() : $this->ref) . '</span>';
        if ($selected >= 0) {
            $out .= '<input id="cb' . $this->id . '" class="flat checkforselect fright" type="checkbox" name="toselect[]" value="' . $this->id . '"' . ($selected ? ' checked="checked"' : '') . '>';
        }
        if (isset($this->label)) {
            $out .= '<div class="inline-block opacitymedium valignmiddle tdoverflowmax100">' . $this->label . '</div>';
        }
        if (isset($this->thirdparty) && is_object($this->thirdparty)) {
            $out .= '<br><div class="info-box-ref tdoverflowmax150">' . $this->thirdparty->getNomUrl(1) . '</div>';
        }
        if (isset($this->status) && method_exists($this, 'getLibStatut')) {
            $out .= '<br><div class="info-box-status">' . $this->getLibStatut(3) . '</div>';
        }
        $out .= '</div>';
        $out .= '</div>';
        $out .= '</div>';

        return $out;
    }

    /**
     * Return validation test result for a field
     *
     * @param  array  $fields     Array of properties of field to show
     * @param  string $fieldKey   Key of attribute
     * @param  string $fieldValue Value of attribute
     * @return bool               Return false if fail true on success, see $this->error for error message
     */
    public function validateField($fields, $fieldKey, $fieldValue): bool
    {
        global $langs;

        $validationResult = true;

        $commonValidationResult = parent::validateField($fields, $fieldKey, $fieldValue);

        if ($commonValidationResult) {
            $field = $fields[$fieldKey] ?? null;
            if (isset($field)) {
                if (isset($field['bounds']['min'])) {
                    $min = $field['bounds']['min'];
                    if ($fieldValue < $min) {
                        $this->setFieldError($fieldKey, $langs->trans('FieldMinValue', dol_strtolower(html_entity_decode($langs->trans($field['label']), ENT_COMPAT, 'UTF-8')), $min));
                        $validationResult = false;
                    }
                }
                if (isset($field['bounds']['max'])) {
                    $max = $field['bounds']['max'];
                    if ($fieldValue > $max) {
                        $this->setFieldError($fieldKey, $langs->trans('FieldMaxValue', dol_strtolower(html_entity_decode($langs->trans($field['label']), ENT_COMPAT, 'UTF-8')), $max));
                        $validationResult = false;
                    }
                }
            }
        }

        return $commonValidationResult && $validationResult;
    }
}
