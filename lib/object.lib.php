<?php

/* Copyright (C) 2022-2023 EVARISK <technique@evarisk.com>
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
 * \file    lib/object.lib.php
 * \ingroup saturne
 * \brief   Library files with common functions for Saturne Object
 */

/**
 * Load list of objects in memory from the database
 *
 * @param  string     $className             Object className
 * @param  string     $sortorder             Sort Order
 * @param  string     $sortfield             Sort field
 * @param  int        $limit                 Limit
 * @param  int        $offset                Offset
 * @param  array      $filter                Filter array. Example array('field'=>'value', 'customurl'=>...)
 * @param  string     $filtermode            Filter mode (AND/OR)
 * @param  bool       $extraFieldManagement  Option for manage extrafields with LEFT JOIN SQL
 * @param  bool       $multiEntityManagement Option for manage multi entities with WHERE
 * @param  bool       $categoryManagement    Option for manage categories with LEFT JOIN SQL
 * @param  string     $joinManagement        Option for manage JOIN SQL
 * @return int|array                         0 < if KO, array of pages if OK
 * @throws Exception|Error
 */
function saturne_fetch_all_object_type(string $className = '', string $sortorder = '', string $sortfield = '', int $limit = 0, int $offset = 0, array $filter = [], string $filtermode = 'AND', bool $extraFieldManagement = false, bool $multiEntityManagement = true, bool $categoryManagement = false, string $joinManagement = '', array $moreparams = [], string $selectManagement = '', array $moreSelects = [], string $groupByManagement = '')
{
    dol_syslog(__METHOD__, LOG_DEBUG);

    global $db;

    try {
        $object = new $className($db);
    } catch (Error $error) {
        dol_syslog(__METHOD__ . ' ' . $error->getMessage(), LOG_ERR);
        return -1;
    }

    $records      = [];
    $optionsArray = [];

    if ($extraFieldManagement) {
        require_once DOL_DOCUMENT_ROOT . '/core/class/extrafields.class.php';

        $extraFields = new ExtraFields($db);

        $extraFields->fetch_name_optionals_label($object->table_element);
        $optionsArray = (!empty($extraFields->attributes[$object->table_element]['label']) ? $extraFields->attributes[$object->table_element]['label'] : null);

        // A "separate" extrafield is only a form separator, it owns no column in the
        // <table>_extrafields table. Selecting it raises "Unknown column eft.<name>" and the whole
        // fetch returns -1, which most callers turn into an empty list without a word. Dropping
        // those names here keeps the SELECT and the array_options loop below in step
        if (is_array($optionsArray)) {
            foreach (array_keys($optionsArray) as $name) {
                if (($extraFields->attributes[$object->table_element]['type'][$name] ?? '') == 'separate') {
                    unset($optionsArray[$name]);
                }
            }
        }
    }
    if (empty($moreparams['count'])) {
        $objectFields = $object->getFieldList('t');
        if (strstr($objectFields, 't.fk_prospectlevel')) {
            $objectFields = preg_replace('/t.fk_prospectlevel,/', '', $objectFields);
        }
        if (is_array($optionsArray) && !empty($optionsArray) && $extraFieldManagement) {
            foreach (array_keys($optionsArray) as $name) {
                $objectFields .= ", eft." . $name;
            }
        }
    } else {
        $objectFields = 'COUNT(*) as nb';
    }

    $sql = 'SELECT ';
    $sql .= $objectFields;
    if (dol_strlen($selectManagement) > 0) {
        $sql .= $selectManagement;
    }
    $sql .= ' FROM `' . MAIN_DB_PREFIX . $object->table_element . '` as t';
    if ($extraFieldManagement) {
        $sql .= ' LEFT JOIN `' . MAIN_DB_PREFIX . $object->table_element . '_extrafields` as eft ON t.rowid = eft.fk_object';
    }
    if (dol_strlen($joinManagement) > 0) {
        $sql .= $joinManagement;
    }
    if (isModEnabled('categorie') && $categoryManagement) {
        require_once DOL_DOCUMENT_ROOT . '/categories/class/categorie.class.php';

        $sql .= Categorie::getFilterJoinQuery($object->element, 't.rowid');
    }
    if ($multiEntityManagement && isset($object->ismultientitymanaged) && $object->ismultientitymanaged == 1) {
        $sql .= ' WHERE t.entity IN (' . getEntity($object->element) . ')';
    } else {
        $sql .= ' WHERE 1 = 1';
    }

    // Manage filter
    $sqlwhere = [];
    if (count($filter) > 0) {
        foreach ($filter as $key => $value) {
            if ($key == 't.rowid') {
                $sqlwhere[] = $key . ' = ' . $value;
            } elseif (isset($object->fields[$key]['type']) && in_array($object->fields[$key]['type'], ['date', 'datetime', 'timestamp'])) {
                $sqlwhere[] = $key . ' = \'' . $object->db->idate($value) . '\'';
            } elseif ($key == 'customsql') {
                $sqlwhere[] = $value;
            } elseif (strpos($value, '%') === false) {
                $sqlwhere[] = $key . ' IN (' . $object->db->sanitize($object->db->escape($value)) . ')';
            } else {
                $sqlwhere[] = $key . ' LIKE \'%' . $object->db->escape($value) . '%\'';
            }
        }
    }

    if (count($sqlwhere) > 0) {
        $sql .= ' AND (' . implode(' ' . $filtermode . ' ', $sqlwhere) . ')';
    }

    if (dol_strlen($groupByManagement) > 0) {
        $sql .= $groupByManagement;
    }

    if (!empty($sortfield)) {
        $sql .= $object->db->order($sortfield, $sortorder);
    }
    if (!empty($limit)) {
        $sql .= ' ' . $object->db->plimit($limit, $offset);
    }

    $resql = $object->db->query($sql);
    if ($resql) {
        if (empty($moreparams['count'])) {
            $num = $object->db->num_rows($resql);
            $i = 0;
            while ($i < ($limit ? min($limit, $num) : $num)) {
                $obj = $object->db->fetch_object($resql);

                $record = new $className($db);
                $record->setVarsFromFetchObj($obj);

                if (dol_strlen($selectManagement) > 0) {
                    foreach ($moreSelects as $moreSelect) {
                        $record->$moreSelect = $obj->$moreSelect;
                    }
                }

                if (is_array($optionsArray) && !empty($optionsArray) && $extraFieldManagement) {
                    foreach ($optionsArray as $key => $value) {
                        $record->array_options['options_' . $key] = $obj->$key;
                    }
                }

                $records[$record->id] = $record;

                $i++;
            }
            $object->db->free($resql);
            return $records;
        } else {
            $nb = 0;

            $obj = $object->db->fetch_object($resql);
            if ($obj) {
                $nb = $obj->nb;
            }

            $object->db->free($resql);
            return $nb;
        }
    } else {
        $object->errors[] = 'Error ' . $object->db->lasterror();
        dol_syslog(__METHOD__ . ' ' . join(',', $object->errors), LOG_ERR);

        return -1;
    }
}

/**
 * Index where Saturne writes one of its tabs: the planned one (0 for the card, then 10, 20...), or the next free one when
 * a tab of the module already holds it. Written over, the tab of the module disappeared from the card without a word.
 * The tabs are sorted on their index: the tab of the module keeps its place, the one of Saturne comes right after it
 *
 * @param  array  $head    Tabs already prepared, the ones of the module first
 * @param  int    $index   Index planned by Saturne for its tab
 * @param  string $tabName Name of the tab of Saturne, for the log
 * @return int             Index to write the tab of Saturne at
 */
function saturne_get_free_head_index(array $head, int $index, string $tabName): int
{
    $freeIndex = $index;
    while (isset($head[$freeIndex])) {
        $freeIndex++;
    }

    // Logged for the module to number its tabs out of the indexes of Saturne
    if ($freeIndex != $index) {
        dol_syslog(__FUNCTION__ . ': index ' . $index . ' already held by the tab ' . ($head[$index][2] ?? '') . ' of the module, tab ' . $tabName . ' of Saturne moved to ' . $freeIndex, LOG_WARNING);
    }

    return $freeIndex;
}

/**
 * Prepare array of tabs for Object.
 *
 * @param  CommonObject $object            Object.
 * @param  array        $head              Tab menu entry.
 * @param  array        $moreparam         More parameters.
 * @param  bool         $showAttendantsTab Show attendants tab.
 * @param  bool         $showNoteTab       Show note tab.
 * @param  bool         $showDocumentTab   Show document tab.
 * @param  bool         $showAgendaTab     Show agenda tab.
 * @return array                           Array of tabs.
 * @throws Exception
 */
function saturne_object_prepare_head(CommonObject $object, $head = [], array $moreparam = [], bool $showAttendantsTab = false, bool $showNoteTab = true, bool $showDocumentTab = true, bool $showAgendaTab = true): array
{
    // Global variables definitions.
    global $conf, $db, $moduleName, $moduleNameLowerCase, $langs, $user;

    // Load translation files required by the page.
    saturne_load_langs();

    // Initialize values.
    $h          = 0;
    $objectType = $object->element;

    // This case will appear if module use saturne for manage head with hook each other
    if ($object->module !== $moduleNameLowerCase) {
        $moduleName          = $object->module;
        $moduleNameLowerCase = dol_strtolower($object->module);
    }

    if ($user->hasRight($moduleNameLowerCase, $objectType, 'read')) {
        $defaultMoreParams = [
            'parentType'         => $objectType, // Most of time, parentType is equal to objectType
            'specialName'        => $objectType,
            'documentType'       => '',
            'attendantTableMode' => 'advanced',
            'attendantTabName'   => 'Attendants',
            // Empty: "Events/Agenda", as in Dolibarr. A card short of room names it with one word ('Events')
            'agendaTabName'      => '',
            'handlePhoto'        => false,
            'showNav'            => 1,
        ];

        $moreparam = array_merge($defaultMoreParams, $moreparam);

        $moreparam['objectType']  = ($moreparam['parentType'] !== $objectType ? '&object_type=' . $objectType : '');
        $moreparam['handlePhoto'] = ($moreparam['handlePhoto'] ? '&handle_photo=' . 1 : '');
        $moreparam['showNav']     = ($moreparam['showNav'] ? '&show_nav=' . 1 : '');

        // Each tab of Saturne goes to its planned index, or to the next free one when a tab of the module already holds it
        $h = saturne_get_free_head_index($head, $h, 'card');
        $head[$h][0] = dol_buildpath('/' . $moduleNameLowerCase . '/view/' . $moreparam['parentType'] . '/' . $moreparam['parentType'] . '_card.php', 1) . '?id=' . $object->id . $moreparam['objectType'];
        $head[$h][1] = $conf->browser->layout != 'phone' ? '<i class="fas fa-info-circle pictofixedwidth"></i>' . $langs->trans(dol_ucfirst($moreparam['specialName'])) : '<i class="fas fa-info-circle"></i>';
        $head[$h][2] = 'card';
        $h = $h + 10;

        if ($showAttendantsTab) {
            // Libraries
            require_once __DIR__ . '/../class/saturnesignature.class.php';

            // Initialize technical objects
            $signatory = new SaturneSignature($db, $moduleNameLowerCase);

            $signatoriesArray = $signatory->fetchSignatories($object->id, $objectType);
            if (is_array($signatoriesArray) && !empty($signatoriesArray)) {
                $nbAttendants = count($signatoriesArray);
            } else {
                $nbAttendants = 0;
            }

            $h = saturne_get_free_head_index($head, $h, 'attendants');
            $head[$h][0] = dol_buildpath('/saturne/view/saturne_attendants.php', 1) . '?id=' . $object->id . '&module_name=' . $moduleName . '&object_type=' . $objectType . '&document_type=' . $moreparam['documentType'] . '&attendant_table_mode=' . $moreparam['attendantTableMode'];
            $head[$h][1] = $conf->browser->layout != 'phone' ? '<i class="fas fa-file-signature pictofixedwidth"></i>' . $langs->trans($moreparam['attendantTabName']) : '<i class="fas fa-file-signature"></i>';
            if ($nbAttendants > 0) {
                $head[$h][1] .= '<span class="badge marginleftonlyshort">' . $nbAttendants . '</span>';
            }
            $head[$h][2] = 'attendants';
            $h = $h + 10;
        }

        if ((isset($object->fields['note_public']) || isset($object->fields['note_private'])) && $showNoteTab) {
            $nbNote = 0;
            if (!empty($object->note_private)) {
                $nbNote++;
            }
            if (!empty($object->note_public)) {
                $nbNote++;
            }
            $h = saturne_get_free_head_index($head, $h, 'note');
            $head[$h][0] = dol_buildpath('/saturne/view/saturne_note.php', 1) . '?id=' . $object->id . '&module_name=' . $moduleName . '&object_type=' . $objectType . $moreparam['handlePhoto'];
            $head[$h][1] = $conf->browser->layout != 'phone' ? '<i class="fas fa-comment pictofixedwidth"></i>' . $langs->trans('Notes') : '<i class="fas fa-comment"></i>';
            if ($nbNote > 0) {
                $head[$h][1] .= (empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER) ? '<span class="badge marginleftonlyshort">' . $nbNote . '</span>' : '');
            }
            $head[$h][2] = 'note';
            $h = $h + 10;
        }

        if ($showDocumentTab) {
            require_once DOL_DOCUMENT_ROOT . '/core/lib/files.lib.php';
            require_once DOL_DOCUMENT_ROOT . '/core/class/link.class.php';
            $upload_dir = $conf->$moduleNameLowerCase->dir_output . '/' . $objectType . '/' . dol_sanitizeFileName($object->ref);
            $nbFiles = count(dol_dir_list($upload_dir, 'files', 0, '', '(\.meta|_preview.*\.png)$'));
            $nbLinks = Link::count($db, $objectType, $object->id);
            $h = saturne_get_free_head_index($head, $h, 'document');
            $head[$h][0] = dol_buildpath('/saturne/view/saturne_document.php', 1) . '?id=' . $object->id . '&module_name=' . $moduleName . '&object_type=' . $objectType . $moreparam['showNav'] . $moreparam['handlePhoto'];
            $head[$h][1] = $conf->browser->layout != 'phone' ? '<i class="fas fa-file-alt pictofixedwidth"></i>' . $langs->trans('Documents') : '<i class="fas fa-file-alt"></i>';
            if (($nbFiles + $nbLinks) > 0) {
                $head[$h][1] .= '<span class="badge marginleftonlyshort">' . ($nbFiles + $nbLinks) . '</span>';
            }
            $head[$h][2] = 'document';
            $h = $h + 10;
        }

        if ($showAgendaTab) {
            $h = saturne_get_free_head_index($head, $h, 'agenda');
            $head[$h][0] = dol_buildpath('/saturne/view/saturne_agenda.php', 1) . '?id=' . $object->id . '&module_name=' . $moduleName . '&object_type=' . $objectType . $moreparam['showNav'] . $moreparam['handlePhoto'];
            $agendaTabName = $moreparam['agendaTabName'] !== '' ? $langs->trans($moreparam['agendaTabName']) : $langs->trans('Events') . '/' . $langs->trans('Agenda');
            $head[$h][1]   = $conf->browser->layout != 'phone' ? '<i class="fas fa-calendar-alt pictofixedwidth"></i>' . $agendaTabName : '<i class="fas fa-calendar-alt"></i>';
            if (isModEnabled('agenda') && (!empty($user->rights->agenda->myactions->read) || !empty($user->rights->agenda->allactions->read))) {
                $nbEvent = 0;
                // Enable caching of object type count actioncomm
                require_once DOL_DOCUMENT_ROOT . '/core/lib/memory.lib.php';
                $cacheKey = 'count_events_' . $objectType . '_' . $object->id;
                $dataRetrieved = dol_getcache($cacheKey);
                if (!is_null($dataRetrieved)) {
                    $nbEvent = $dataRetrieved;
                } else {
                    $sql = 'SELECT COUNT(id) as nb';
                    $sql .= ' FROM ' . MAIN_DB_PREFIX . 'actioncomm';
                    $sql .= ' WHERE fk_element = ' . $object->id;
                    $sql .= " AND elementtype = '" . $objectType . '@' . $moduleNameLowerCase . "'";
                    $resql = $db->query($sql);
                    if ($resql) {
                        $obj = $db->fetch_object($resql);
                        $nbEvent = $obj->nb;
                    } else {
                        dol_syslog('Failed to count actioncomm ' . $db->lasterror(), LOG_ERR);
                    }
                    dol_setcache($cacheKey, $nbEvent, 120); // If setting cache fails, this is not a problem, so we do not test result.
                }
                if ($nbEvent > 0) {
                    $head[$h][1] .= '<span class="badge marginleftonlyshort">' . $nbEvent . '</span>';
                }
            }
            $head[$h][2] = 'agenda';
            ksort($head);
        }

        complete_head_from_modules($conf, $langs, $object, $head, $h, $objectType . '@' . $moduleNameLowerCase);

        complete_head_from_modules($conf, $langs, $object, $head, $h, $objectType . '@' . $moduleNameLowerCase, 'remove');
    }

    return $head;
}

/**
 * Get list of objects and their linked class and other infos
 *
 * @param  string    $type Object type to get the metadata from
 *                         Object types are :
 *                              product, productlot, user, thirdparty, contact,
 *                              project, task, invoice, order, contract, ticket, entrepot, shipping
 *                              propal, bom, reception, ficheinter, supplier_proposal, supplier_order
 *
 * @return array           Array of objects with metadata | empty array if type doesn't exist
 * @throws Exception
 */
function saturne_get_objects_metadata(string $type = ''): array
{
    global $conf, $db, $hookmanager, $langs, $user;

    // To add an object :

    // 'mainmenu'           => Object main menu
    // 'leftmenu'           => Object left menu
    // 'langs'              => Object translation
    // 'langfile'           => File lang translation
    // 'picto'              => Object picto for img_picto() function (equals $this->picto)
    // 'color'              => Picto color
    // 'class_name'         => Class name
    // 'name_field'         => Object name to be shown (ref, label, firstname, etc.)
    // 'label_field'        => Object name to be shown (ref, label, firstname, etc.)
    // 'post_name'          => Name of post sent retrieved by GETPOST() function
    // 'link_name'          => Name of object sourcetype in llx_element_element, special case for task we need to write module_task
    // 'tab_type'           => Tab type element for prepare_head function
    // 'table_element'      => Object name in database
    // 'fk_parent'          => OPTIONAL : Name of parent for objects as productlot, contact, task
    // 'parent_post'        => OPTIONAL : Name of parent post retrieved by GETPOST() function, it can be different from fk_parent
    // 'hook_name_card'     => Hook name object card from initHooks
    // 'hook_name_list'     => Hook name object list from initHooks
    // 'hook_name_document' => Hook name object document from initHooks
    // 'create_url'         => Path to creation card, no need to add "?action=create"
    // 'list_url'           => Path to list page
    // 'remember_sort'      => OPTIONAL : 1 to keep the last sort chosen by each user on the generic list
    // 'class_path'         => Path to object class
    // 'lib_path'           => Path to object lib
    //                         The four paths above are resolved by dol_buildpath(), which searches htdocs/ and
    //                         then every alternative root: write 'mymodule/class/myobject.class.php', without
    //                         'custom/', which is only the name of the default alternative root. The legacy
    //                         'custom/mymodule/...' form keeps working while that folder is named custom/.
    // 'alias_of'           => OPTIONAL : Key of the entry this one duplicates under a legacy name,
    //                         consumers iterating on the whole array must skip it to avoid processing the object twice
    // 'filter'             => OPTIONAL : SQL condition on the alias "t" of the object table, restricting the objects
    //                         offered by the selectors of linked objects (customsql of saturne_fetch_all_object_type())

    $objectsMetadata = [];

    if (isModEnabled('product')) {
        $objectsMetadata['product'] = [
            'mainmenu'       => 'products',
            'leftmenu'       => 'product',
            'langs'          => 'ProductOrService',
            'langfile'       => 'products',
            'picto'          => 'product',
            'color'          => '#a69944',
            'class_name'     => 'Product',
            'post_name'      => 'fk_product',
            'link_name'      => 'product',
            'tab_type'       => 'product',
            'table_element'  => 'product',
            'name_field'     => 'ref',
            'hook_name_card' => 'productcard',
            'hook_name_list' => 'productservicelist',
            'create_url'     => 'product/card.php',
            'list_url'       => 'product/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'product/class/product.class.php',
            'lib_path'       => 'core/lib/product.lib.php',
        ];
    }

    if (isModEnabled('productbatch')) {
        $objectsMetadata['productlot'] = [
            'mainmenu'       => '',
            'leftmenu'       => '',
            'langs'          => 'Batch',
            'langfile'       => 'productbatch',
            'picto'          => 'lot',
            'color'          => '#a69944',
            'class_name'     => 'ProductLot',
            'post_name'      => 'fk_productlot',
            'link_name'      => 'productlot',
            'tab_type'       => 'productlot',
            'table_element'  => 'product_lot',
            'name_field'     => 'batch',
            'fk_parent'      => 'fk_product',
            'parent_post'    => 'fk_product',
            'hook_name_card' => 'productlotcard',
            'hook_name_list' => 'product_lotlist',
            'create_url'     => 'product/stock/productlot_card.php',
            'list_url'       => 'product/stock/productlot_list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'product/stock/class/productlot.class.php',
            'lib_path'       => 'core/lib/product.lib.php',
        ];
    }

    if (isModEnabled('user')) {
        $objectsMetadata['user'] = [
            'mainmenu'       => '',
            'leftmenu'       => 'users',
            'langs'          => 'User',
            'langfile'       => 'users',
            'picto'          => 'user',
            'color'          => '#79633f',
            'class_name'     => 'User',
            'post_name'      => 'fk_user',
            'link_name'      => 'user',
            'tab_type'       => 'user',
            'table_element'  => 'user',
            'name_field'     => 'lastname, firstname',
            'hook_name_card' => 'usercard',
            'hook_name_list' => 'userlist',
            'create_url'     => 'user/card.php',
            'list_url'       => 'user/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'user/class/user.class.php',
            'lib_path'       => 'core/lib/usergroups.lib.php',
        ];

        // In the transverse mode of Multicompany every user sits in the master entity, getEntity('user') lets them all
        // through : the users of an entity are the members of its groups. Same rule as select_dolusers() of the core,
        // which shows them all to a superadmin of the master entity
        $isSuperAdminOfMasterEntity = $conf->entity == 1 && !empty($user->admin) && empty($user->entity);
        if (isModEnabled('multicompany') && getDolGlobalInt('MULTICOMPANY_TRANSVERSE_MODE') && !$isSuperAdminOfMasterEntity) {
            $objectsMetadata['user']['filter'] = 't.rowid IN (SELECT ug.fk_user FROM ' . $db->prefix() . 'usergroup_user as ug WHERE ug.entity IN (' . getEntity('usergroup') . '))';
        }
    }

    if (isModEnabled('societe')) {
        $objectsMetadata['thirdparty'] = [
            'mainmenu'       => 'companies',
            'leftmenu'       => 'thirdparties',
            'langs'          => 'ThirdParty',
            'langfile'       => 'companies',
            'picto'          => 'building',
            'color'          => '#6c6aa8',
            'class_name'     => 'Societe',
            'post_name'      => 'fk_soc',
            'link_name'      => 'societe',
            'tab_type'       => 'thirdparty',
            'table_element'  => 'societe',
            'name_field'     => 'nom',
            'hook_name_card' => 'thirdpartycard',
            'hook_name_list' => 'thirdpartylist',
            'create_url'     => 'societe/card.php',
            'list_url'       => 'societe/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'societe/class/societe.class.php',
            'lib_path'       => 'core/lib/company.lib.php',
        ];
        $objectsMetadata['contact'] = [
            'mainmenu'       => '',
            'leftmenu'       => 'contacts',
            'langs'          => 'Contact',
            'langfile'       => 'companies',
            'picto'          => 'address',
            'color'          => '#6c6aa8',
            'class_name'     => 'Contact',
            'post_name'      => 'fk_contact',
            'link_name'      => 'contact',
            'tab_type'       => 'contact',
            'table_element'  => 'socpeople',
            'name_field'     => 'lastname, firstname',
            'fk_parent'      => 'fk_soc',
            'parent_post'    => 'fk_soc',
            'hook_name_card' => 'contactcard',
            'hook_name_list' => 'contactlist',
            'create_url'     => 'contact/card.php',
            'list_url'       => 'contact/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'contact/class/contact.class.php',
            'lib_path'       => 'core/lib/contact.lib.php',
        ];
    }

    if (isModEnabled('project')) {
        $objectsMetadata['project'] = [
            'mainmenu'           => 'project',
            'leftmenu'           => 'projects',
            'langs'              => 'Project',
            'langfile'           => 'projects',
            'picto'              => 'project',
            'color'              => '#6c6aa8',
            'class_name'         => 'Project',
            'post_name'          => 'fk_project',
            'link_name'          => 'project',
            'tab_type'           => 'project',
            'table_element'      => 'projet',
            'name_field'         => 'ref, title',
            'label_field'        => 'title',
            'hook_name_card'     => 'projectcard',
            'hook_name_list'     => 'projectlist',
            'hook_name_document' => 'projectcarddocument',
            'create_url'         => 'projet/card.php',
            'list_url'           => 'projet/list.php',
            'defaultsort'        => 't.datec',
            'defaultorder'       => 'DESC',
            'class_path'         => 'projet/class/project.class.php',
            'lib_path'           => 'core/lib/project.lib.php',
        ];
        $objectsMetadata['task'] = [
            'mainmenu'       => '',
            'leftmenu'       => 'tasks',
            'langs'          => 'Task',
            'langfile'       => 'projects',
            'picto'          => 'projecttask',
            'color'          => '#6c6aa8',
            'class_name'     => 'SaturneTask',
            'post_name'      => 'fk_task',
            'link_name'      => 'project_task',
            'tab_type'       => 'task',
            'table_element'  => 'projet_task',
            'name_field'     => 'label',
            'label_field'    => 'label',
            'fk_parent'      => 'fk_projet',
            'parent_post'    => 'fk_project',
            'hook_name_card' => 'projecttaskcard',
            'hook_name_list' => 'tasklist',
            'create_url'     => 'projet/tasks.php',
            'list_url'       => 'projet/tasks/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'saturne/class/task/saturnetask.class.php',
            'lib_path'       => 'core/lib/project.lib.php',
        ];
        //@todo backward compatibility
        // Task::$element is 'project_task', so the object is still reachable with that legacy key
        $objectsMetadata['project_task']             = $objectsMetadata['task'];
        $objectsMetadata['project_task']['alias_of'] = 'task';
    }

    if (isModEnabled('facture')) {
        $objectsMetadata['invoice'] = [
            'mainmenu'       => 'billing',
            'leftmenu'       => 'customers_bills',
            'langs'          => 'Invoice',
            'langfile'       => 'bills',
            'picto'          => 'bill',
            'color'          => '#65953d',
            'class_name'     => 'Facture',
            'post_name'      => 'fk_invoice',
            'link_name'      => 'facture',
            'tab_type'       => 'invoice',
            'table_element'  => 'facture',
            'name_field'     => 'ref',
            'hook_name_card' => 'invoicecard',
            'hook_name_list' => 'invoicelist',
            'create_url'     => 'compta/facture/card.php',
            'list_url'       => 'compta/facture/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'compta/facture/class/facture.class.php',
            'lib_path'       => 'core/lib/invoice.lib.php',
        ];
    }

    if (isModEnabled('order')) {
        $objectsMetadata['order'] = [
            'mainmenu'       => 'billing',
            'leftmenu'       => 'orders',
            'langs'          => 'Order',
            'langfile'       => 'orders',
            'picto'          => 'order',
            'color'          => '#65953d',
            'class_name'     => 'Commande',
            'post_name'      => 'fk_order',
            'link_name'      => 'commande',
            'tab_type'       => 'order',
            'table_element'  => 'commande',
            'name_field'     => 'ref',
            'hook_name_card' => 'ordercard',
            'hook_name_list' => 'orderlist',
            'create_url'     => 'commande/card.php',
            'list_url'       => 'commande/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'commande/class/commande.class.php',
            'lib_path'       => 'core/lib/order.lib.php',
        ];
    }

    if (isModEnabled('contract')) {
        $objectsMetadata['contract'] = [
            'mainmenu'       => 'commercial',
            'leftmenu'       => 'contracts',
            'langs'          => 'Contract',
            'langfile'       => 'contracts',
            'picto'          => 'contract',
            'color'          => '#3bbfa8',
            'class_name'     => 'Contrat',
            'post_name'      => 'fk_contract',
            'link_name'      => 'contrat',
            'tab_type'       => 'contract',
            'table_element'  => 'contrat',
            'name_field'     => 'ref',
            'hook_name_card' => 'contractcard',
            'hook_name_list' => 'contractlist',
            'create_url'     => 'contrat/card.php',
            'list_url'       => 'contrat/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'contrat/class/contrat.class.php',
            'lib_path'       => 'core/lib/contract.lib.php',
        ];
        //@todo backward compatibility
        // Contrat::$element is 'contrat', so the object is still reachable with that legacy key
        $objectsMetadata['contrat']             = $objectsMetadata['contract'];
        $objectsMetadata['contrat']['alias_of'] = 'contract';
    }

    if (isModEnabled('ticket')) {
        $objectsMetadata['ticket'] = [
            'mainmenu'       => 'ticket',
            'leftmenu'       => 'ticket',
            'langs'          => 'Ticket',
            'picto'          => 'ticket',
            'color'          => '#3bbfa8',
            'class_name'     => 'Ticket',
            'post_name'      => 'fk_ticket',
            'link_name'      => 'ticket',
            'tab_type'       => 'ticket',
            'table_element'  => 'ticket',
            'name_field'     => 'ref, subject',
            'hook_name_card' => 'ticketcard',
            'hook_name_list' => 'ticketlist',
            'create_url'     => 'ticket/card.php',
            'list_url'       => 'ticket/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'ticket/class/ticket.class.php',
            'lib_path'       => 'core/lib/ticket.lib.php',
        ];
    }

    if (isModEnabled('stock')) {
        $objectsMetadata['entrepot'] = [
            'mainmenu'       => '',
            'leftmenu'       => 'stock',
            'langs'          => 'Warehouse',
            'langfile'       => 'stocks',
            'picto'          => 'stock',
            'color'          => '#3bbfa8',
            'class_name'     => 'Entrepot',
            'post_name'      => 'fk_entrepot',
            'link_name'      => 'stock',
            'tab_type'       => 'stock',
            'table_element'  => 'entrepot',
            'name_field'     => 'ref',
            'hook_name_card' => 'warehousecard',
            'hook_name_list' => 'stocklist',
            'create_url'     => 'product/stock/card.php',
            'list_url'       => 'product/stock/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'product/stock/class/entrepot.class.php',
            'lib_path'       => 'core/lib/stock.lib.php',
        ];

        $objectsMetadata['inventory'] = [
            'mainmenu'       => '',
            'leftmenu'       => 'stock_inventories',
            'langs'          => 'Inventories',
            'langfile'       => 'stocks',
            'picto'          => 'inventory',
            'color'          => '#a69944',
            'class_name'     => 'Inventory',
            'post_name'      => 'fk_inventory',
            'link_name'      => 'stock_inventory',
            'tab_type'       => 'inventory',
            'table_element'  => 'inventory',
            'name_field'     => 'ref',
            'hook_name_card' => 'inventorycard',
            'hook_name_list' => 'inventorylist',
            'create_url'     => 'product/inventory/card.php',
            'list_url'       => 'product/inventory/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'product/inventory/class/inventory.class.php',
            'lib_path'       => 'product/inventory/lib/inventory.lib.php',
        ];

        $objectsMetadata['mouvement'] = [
            'mainmenu'       => '',
            'leftmenu'       => '',
            'langs'          => 'Movements',
            'langfile'       => 'stocks',
            'picto'          => 'movement',
            'color'          => '#a69944',
            'class_name'     => 'MouvementStock',
            'post_name'      => 'fk_stock_mouvement',
            'link_name'      => 'stockmouvement',
            'tab_type'       => 'stock_mouvement',
            'table_element'  => 'stock_mouvement',
            'name_field'     => 'id',
            'hook_name_card' => '',
            'hook_name_list' => 'movementlist',
            'create_url'     => '',
            'list_url'       => 'product/stock/movement_list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'product/stock/class/mouvementstock.class.php',
            'lib_path'       => '',
        ];
    }

    if (isModEnabled('expedition')) {
        $objectsMetadata['shipping'] = [
            'mainmenu'       => '',
            'leftmenu'       => 'sendings',
            'langs'          => 'Shipments',
            'langfile'       => 'sendings',
            'picto'          => 'dolly',
            'class_name'     => 'SaturneExpedition',
            'post_name'      => 'fk_expedition',
            'link_name'      => 'shipping',
            'tab_type'       => 'delivery',
            'table_element'  => 'expedition',
            'name_field'     => 'ref',
            'hook_name_card' => 'ordershipmentcard',
            'hook_name_list' => 'propallist',
            'list_url'       => 'expedition/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'saturne/class/dolibarrobjects/saturneexpedition.class.php',
            'lib_path'       => 'core/lib/expedition.lib.php',
        ];
    }

    if (isModEnabled('propal')) {
        $objectsMetadata['propal'] = [
            'mainmenu'       => '',
            'leftmenu'       => 'propals',
            'langs'          => 'Proposal',
            'langfile'       => 'propal',
            'picto'          => 'propal',
            'color'          => '#65953d',
            'class_name'     => 'Propal',
            'post_name'      => 'fk_propal',
            'link_name'      => 'propal',
            'tab_type'       => 'propal',
            'table_element'  => 'propal',
            'name_field'     => 'ref',
            'hook_name_card' => 'propalcard',
            'hook_name_list' => 'propallist',
            'create_url'     => 'comm/propal/card.php',
            'list_url'       => 'comm/propal/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'comm/propal/class/propal.class.php',
            'lib_path'       => 'core/lib/propal.lib.php',
        ];
    }

    if (isModEnabled('mrp')) {
        $objectsMetadata['bom'] = [
            'mainmenu'       => 'mrp',
            'leftmenu'       => 'bom',
            'langs'          => 'MenuBOM',
            'langfile'       => 'mrp',
            'picto'          => 'bom',
            'color'          => '#a69944',
            'class_name'     => 'BOM',
            'post_name'      => 'fk_bom',
            'link_name'      => 'bom',
            'tab_type'       => 'bom@mrp',
            'table_element'  => 'bom_bom',
            'name_field'     => 'ref',
            'hook_name_card' => 'bomcard',
            'hook_name_list' => 'bomlist',
            'create_url'     => 'bom/bom_card.php',
            'list_url'       => 'bom/bom_list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'bom/class/bom.class.php',
            'lib_path'       => 'bom/lib/bom.lib.php',
        ];

        $objectsMetadata['mrp'] = [
            'mainmenu'       => 'mrp',
            'leftmenu'       => 'mo',
            'langs'          => 'Mrp',
            'langfile'       => 'mrp',
            'picto'          => 'mrp',
            'color'          => '#a69944',
            'class_name'     => 'Mo',
            'post_name'      => 'fk_mo',
            'link_name'      => 'mo',
            'tab_type'       => 'mo@mrp',
            'table_element'  => 'mrp_mo',
            'name_field'     => 'ref',
            'hook_name_card' => 'mocard',
            'hook_name_list' => 'molist',
            'create_url'     => 'mrp/mo_card.php',
            'list_url'       => 'mrp/mo_list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'mrp/class/mo.class.php',
            'lib_path'       => 'mrp/lib/mrp_mo.lib.php',
        ];
    }

    if (isModEnabled('reception')) {
        $objectsMetadata['reception'] = [
            'mainmenu'       => 'products',
            'leftmenu'       => 'receptions',
            'langs'          => 'Receptions',
            'langfile'       => 'receptions',
            'picto'          => 'dollyrevert',
            'color'          => '#599caf',
            'class_name'     => 'SaturneReception',
            'post_name'      => 'fk_reception',
            'link_name'      => 'reception',
            'tab_type'       => 'reception',
            'table_element'  => 'reception',
            'name_field'     => 'ref',
            'hook_name_card' => 'receptioncard',
            'hook_name_list' => 'receptionlist',
            'create_url'     => 'reception/card.php',
            'list_url'       => 'reception/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'saturne/class/dolibarrobjects/saturnereception.class.php',
            'lib_path'       => 'core/lib/reception.lib.php',
        ];
    }

    if (isModEnabled('ficheinter')) {
        $objectsMetadata['ficheinter'] = [
            'mainmenu'       => 'commercial',
            'leftmenu'       => 'ficheinter',
            'langs'          => 'Interventions',
            'langfile'       => 'interventions',
            'picto'          => 'intervention',
            'color'          => '#3bbfa8',
            'class_name'     => 'Fichinter',
            'post_name'      => 'fk_fichinter',
            'link_name'      => 'fichinter',
            'tab_type'       => 'fichinter',
            'table_element'  => 'fichinter',
            'name_field'     => 'ref',
            'hook_name_card' => 'interventioncard',
            'hook_name_list' => 'interventionlist',
            'create_url'     => 'fichinter/card.php',
            'list_url'       => 'fichinter/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'fichinter/class/fichinter.class.php',
            'lib_path'       => 'core/lib/fichinter.lib.php',
        ];
    }

    if (isModEnabled('supplier_proposal')) {
        $objectsMetadata['supplier_proposal'] = [
            'mainmenu'       => 'commercial',
            'leftmenu'       => 'propals_supplier',
            'langs'          => 'SupplierProposalShort',
            'langfile'       => 'supplier_proposal',
            'picto'          => 'supplier_proposal',
            'color'          => '#599caf',
            'class_name'     => 'SaturneSupplierProposal',
            'post_name'      => 'fk_supplier_proposal',
            'link_name'      => 'supplier_proposal',
            'tab_type'       => 'supplier_proposal',
            'table_element'  => 'supplier_proposal',
            'name_field'     => 'ref',
            'hook_name_card' => 'supplier_proposalcard',
            'hook_name_list' => 'supplier_proposallist',
            'create_url'     => 'supplier_proposal/card.php',
            'list_url'       => 'supplier_proposal/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'saturne/class/dolibarrobjects/saturnesupplierproposal.class.php',
            'lib_path'       => 'core/lib/supplier_proposal.lib.php',
        ];
    }

    if (isModEnabled('fournisseur')) {
        $objectsMetadata['supplier_order'] = [
            'mainmenu'       => 'commercial',
            'leftmenu'       => 'orders_suppliers',
            'langs'          => 'SupplierOrder',
            'langfile'       => 'orders',
            'picto'          => 'supplier_order',
            'color'          => '#599caf',
            'class_name'     => 'CommandeFournisseur',
            'post_name'      => 'fk_supplier_order',
            'link_name'      => 'order_supplier',
            'tab_type'       => 'ordersupplier',
            'table_element'  => 'commande_fournisseur',
            'name_field'     => 'ref',
            'hook_name_card' => 'ordersuppliercard',
            'hook_name_list' => 'supplierorderlist',
            'create_url'     => 'fourn/commande/card.php',
            'list_url'       => 'fourn/commande/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'fourn/class/fournisseur.commande.class.php',
            'lib_path'       => 'core/lib/fourn.lib.php',
        ];
    }

    if (isModEnabled('expensereport')) {
        $objectsMetadata['expensereport'] = [
            'mainmenu'       => 'hrm',
            'leftmenu'       => 'expensereport',
            'langs'          => 'ExpenseReport',
            'langfile'       => 'trips',
            'picto'          => 'trip',
            'color'          => '#e8bf7f',
            'class_name'     => 'ExpenseReport',
            'post_name'      => 'fk_expensereport',
            'link_name'      => 'expensereport',
            'tab_type'       => 'expensereport',
            'table_element'  => 'expensereport',
            'name_field'     => 'ref',
            'hook_name_card' => 'expensereportcard',
            'hook_name_list' => 'expensereportlist',
            'create_url'     => 'expensereport/card.php',
            'list_url'       => 'expensereport/list.php',
            'defaultsort'    => 't.datec',
            'defaultorder'   => 'DESC',
            'class_path'     => 'expensereport/class/expensereport.class.php',
            'lib_path'       => 'core/lib/expensereport.lib.php',
        ];
        //$objectsMetadata['supplier_invoice'] = [
//            'langs'      => 'SupplierInvoice',
//            'langfile'   => 'bills',
//            'picto'      => 'supplier_invoice',
//            'className'  => 'FactureFournisseur',
//            'post_name'  => 'fk_supplier_invoice',
//            'link_name'  => 'facture_fournisseur',
//            'tab_type'   => 'supplier_invoice',
//            'name_field' => 'ref',
//            'create_url' => 'fourn/facture/card.php',
//            'class_path' => 'fourn/class/fournisseur.facture.class.php',
//        ];
    }

    // Hook to add controllable objects from other modules
    $hookmanager->initHooks(['saturnegetobjectsmetadata']);
    $parameters = ['objectsMetadata' => $objectsMetadata];
    $hookmanager->executeHooks('saturneExtendGetObjectsMetadata', $parameters);
    if (is_array($hookmanager->resArray) && !empty($hookmanager->resArray)) {
        $objectsMetadata = array_merge($objectsMetadata, $hookmanager->resArray);
    }

    $objectsMetadataArray = [];
    $otherNameType        = '';
    if (is_array($objectsMetadata) && !empty($objectsMetadata)) {
        foreach ($objectsMetadata as $objectType => $objectMetadata) {
            if ($objectType != 'context' && $objectType != 'currentcontext') {
                if (!empty($objectMetadata['class_path'])) {
                    require_once dol_buildpath('/' . $objectMetadata['class_path']);
                }
                if (!empty($objectMetadata['lib_path'])) {
                    require_once dol_buildpath('/' . $objectMetadata['lib_path']);
                }
                $object       = new $objectMetadata['class_name']($db);
                $tableElement = $object->table_element;

                $objectsMetadataArray[$objectType] = [
                    'mainmenu'           => $objectMetadata['mainmenu'] ?? '',
                    'leftmenu'           => $objectMetadata['leftmenu'] ?? '',
                    'langs'              => $objectMetadata['langs'] ?? '',
                    'langfile'           => $objectMetadata['langfile'] ?? '',
                    'picto'              => $objectMetadata['picto'] ?? '',
                    'color'              => $objectMetadata['color'] ?? '',
                    'class_name'         => $objectMetadata['class_name'] ?? '',
                    'name_field'         => $objectMetadata['name_field'] ?? '',
                    'label_field'        => $objectMetadata['label_field'] ?? '',
                    'post_name'          => $objectMetadata['post_name'] ?? '',
                    'link_name'          => $objectMetadata['link_name'] ?? '',
                    'tab_type'           => $objectMetadata['tab_type'] ?? '',
                    'table_element'      => $tableElement ?? '',
                    'fk_parent'          => $objectMetadata['fk_parent'] ?? '',
                    'parent_post'        => $objectMetadata['parent_post'] ?? '',
                    'hook_name_card'     => $objectMetadata['hook_name_card'] ?? '',
                    'hook_name_list'     => $objectMetadata['hook_name_list'] ?? '',
                    'hook_name_document' => $objectMetadata['hook_name_document'] ?? '',
                    'create_url'         => $objectMetadata['create_url'] ?? '',
                    'list_url'           => $objectMetadata['list_url'] ?? '',
                    'defaultsort'        => $objectMetadata['defaultsort'] ?? 't.ref',
                    'defaultorder'       => $objectMetadata['defaultorder'] ?? 'ASC',
                    'remember_sort'      => $objectMetadata['remember_sort'] ?? 0,
                    'class_path'         => $objectMetadata['class_path'] ?? '',
                    'lib_path'           => $objectMetadata['lib_path'] ?? '',
                    'alias_of'           => $objectMetadata['alias_of'] ?? '',
                    'filter'             => $objectMetadata['filter'] ?? '',
                    'object'             => $object
                ];
                if (!empty($objectMetadata['langfile'])) {
                    $langs->load($objectMetadata['langfile']);
                }
                if (dol_strlen($type) > 0 && empty($otherNameType)) {
                    $otherNameType = (!empty(array_search($type, $objectMetadata)) ? $objectType : '');
                }
                $parameters = ['objectsMetadataArray' => $objectsMetadataArray, 'objectType' => $objectType];
                $hookmanager->executeHooks('saturneMoreObjectsMetadata', $parameters);
                if (is_array($hookmanager->resArray) && !empty($hookmanager->resArray)) {
                    $objectsMetadataArray[$objectType] = array_merge($hookmanager->resArray, $objectsMetadataArray[$objectType]);
                }
            }
        }
    }

    if (dol_strlen($type) > 0) {
        if (array_key_exists($type, $objectsMetadataArray)) {
            return $objectsMetadataArray[$type];
        } elseif (array_key_exists($otherNameType, $objectsMetadataArray)) {
            return $objectsMetadataArray[$otherNameType];
        } else {
            return [];
        }
    } else {
        return $objectsMetadataArray;
    }
}

/**
 * Build an unsaved object of the given type, to be used as the subject of a specimen document
 *
 * Document models call CommonObject methods on the object their document describes, so a preview
 * has to hand them a real object of that type: an empty stdClass makes them fatal on the first call
 *
 * @param  string $objectType          Object type the document describes (project, ticket, preventionplan, etc.)
 * @param  string $moduleNameLowerCase Module name in lower case
 * @return object                      Unsaved object of that type, an empty stdClass when the type is unknown
 */
function saturne_get_specimen_object(string $objectType, string $moduleNameLowerCase = '')
{
    global $db;

    // Module objects are registered under a module prefixed key, Dolibarr ones under their bare type
    $objectMetadata = saturne_get_objects_metadata($moduleNameLowerCase . '_' . $objectType);
    if (empty($objectMetadata['class_name'])) {
        $objectMetadata = saturne_get_objects_metadata($objectType);
    }

    if (!empty($objectMetadata['class_path']) && !empty($objectMetadata['class_name'])) {
        dol_include_once('/' . $objectMetadata['class_path']);
        if (class_exists($objectMetadata['class_name'])) {
            return new $objectMetadata['class_name']($db);
        }
    }

    return new stdClass();
}

/**
 * Require numbering modules of given objects
 *
 * @param  array      $numberingModulesNames Array of numbering modules names
 * @param  string     $moduleNameLowerCase   Module name in lower case
 * @return array      $variablesToReturn     Numbering modules classes, null for a module not found
 */
function saturne_require_objects_mod(array $numberingModulesNames, string $moduleNameLowerCase = ''): array
{
    global $db;

    $variablesToReturn = [];
    if (!empty($numberingModulesNames)) {
        foreach ($numberingModulesNames as $objectType => $numberingModulesName) {
            if (strstr($objectType, '_')) {
                $objectType = str_replace('_', '', $objectType);
            }

            $modPathCustom   = dol_buildpath('/' . $moduleNameLowerCase . '/core/modules/' . $moduleNameLowerCase . '/' . $objectType . '/' . $numberingModulesName . '.php');
            $modPathCustomDoc = dol_buildpath('/' . $moduleNameLowerCase . '/core/modules/' . $moduleNameLowerCase . '/' . $moduleNameLowerCase . 'documents/' . $objectType . '/' . $numberingModulesName . '.php');
            $modPathCustomDoc2 = dol_buildpath('/' . $moduleNameLowerCase . '/core/modules/' . $moduleNameLowerCase . '/' . $moduleNameLowerCase . 'documents/' . $objectType . 'document/' . $numberingModulesName . '.php');
            $modPathDolibarr = DOL_DOCUMENT_ROOT . '/core/modules/' . $objectType . '/' . $numberingModulesName . '.php';

            if (file_exists($modPathCustom)) {
                require_once $modPathCustom;
            } elseif (file_exists($modPathCustomDoc)) {
                require_once $modPathCustomDoc;
            } elseif (file_exists($modPathCustomDoc2)) {
                require_once $modPathCustomDoc2;
            } elseif (file_exists($modPathDolibarr)) {
                require_once $modPathDolibarr;
            } else {
                // Some modules file their numbering modules one folder deeper (digiriskelement/accident, riskanalysis/risk...):
                // without this lookup, getNextNumRef() only worked on pages that had preloaded the module with that folder in the key
                $nestedModPaths = glob(dol_buildpath('/' . $moduleNameLowerCase . '/core/modules/' . $moduleNameLowerCase) . '/*/' . $objectType . '/' . $numberingModulesName . '.php');
                if (!empty($nestedModPaths)) {
                    require_once $nestedModPaths[0];
                }
            }

            $varName             = 'ref' . ucfirst($objectType) . 'Mod';
            // An empty or unknown name (constant missing) gives null for the caller to test, not a fatal "new ''"
            $$varName            = (dol_strlen($numberingModulesName) && class_exists($numberingModulesName)) ? new $numberingModulesName($db) : null;
            $variablesToReturn[] = $$varName;
        }
    }

    return $variablesToReturn;
}

/**
 * Show object action for category
 *
 * @param  string    $moduleNameLowerCase Module name in lower case
 * @param  string    $objectType          Object type
 * @throws Exception
 */
function saturne_object_action_for_category(string $moduleNameLowerCase, string $objectType)
{
    // Global variables definitions
    global $user;

    $result = -1;
    if ($user->hasRight($moduleNameLowerCase, $objectType, 'write')) {
        // Global variables definitions
        global $action, $id, $langs, $object;

        // Every display of the card of the category goes through here
        if (!in_array($action, ['add_object_into_category', 'unlink_object_from_category'], true)) {
            return;
        }

        $objects   = saturne_fetch_all_object_type($objectType);
        $newObject = is_array($objects) ? ($objects[GETPOSTINT('object_id')] ?? null) : null;
        if ($newObject !== null) {
            if ($action == 'add_object_into_category') {
                $result = $object->add_type($newObject, $objectType);
                if ($result >= 0) {
                    setEventMessages($langs->trans('WasAddedSuccessfully', $newObject->ref), []);
                } else {
                    if ($object->error == 'DB_ERROR_RECORD_ALREADY_EXISTS') {
                        setEventMessages($langs->trans('ObjectAlreadyLinkedToCategory'), [], 'warnings');
                    } else {
                        setEventMessages($object->error, $object->errors, 'errors');
                    }
                }
            } elseif ($action == 'unlink_object_from_category') {
                $result = $object->del_type($newObject, $objectType);
                if ($result < 0) {
                    dol_print_error(null, $object->error);
                }
            }
            if ($result > 0) {
                header('Location: ' . $_SERVER['PHP_SELF'] . '?id=' . $id . '&type=' . $objectType);
                exit;
            }
        }
    }
}

/**
 * Show object list in category
 *
 * @param  string   $moduleNameLowerCase Module name in lower case
 * @param  string   $objectType          Object type
 * @param  bool     $showNewButton       Show the button creating an object, false when it is not created from a card of its own
 * @return string   $out                 HTML table for show/add/delete object list in category
 * @throws Exception
 */
function saturne_show_object_list_in_category(string $moduleNameLowerCase, string $objectType, bool $showNewButton = true): string
{
    // Global variables definitions
    global $user;

    $out = '';
    if ($user->hasRight($moduleNameLowerCase, $objectType, 'read')) {
        // Global variables definitions
        global $db, $form, $id, $langs;

        $langs->load($moduleNameLowerCase . '@' . $moduleNameLowerCase);

        // A deleted object keeps its row, and its categories
        $filter       = isset((new $objectType($db))->fields['status']) ? ['customsql' => 't.status >= 0'] : [];
        $objects      = saturne_fetch_all_object_type($objectType, '', '', 0, 0, $filter);
        $objectArrays = [];
        if (is_array($objects) && !empty($objects)) {
            foreach ($objects as $object) {
                $objectArrays[$object->id] = $object->ref;
            }

            $out .= '<form method="POST" action="' . $_SERVER['PHP_SELF'] . '?id=' . $id . '&type=' . $objectType . '">';
            $out .= '<input type="hidden" name="token" value="' . newToken() . '">';
            $out .= '<input type="hidden" name="action" value="add_object_into_category">';

            $out .= '<table class="noborder centpercent">';
            $out .= '<tr class="liste_titre"><td>';
            $out .= $langs->trans('AddObjectIntoCategory') . ' ';
            $out .= $form::selectarray('object_id', $objectArrays, '', 1);
            $out .= '<input type="submit" class="button buttongen" value="' . $langs->trans('ClassifyInCategory') . '"></td>';
            $out .= '</tr>';
            $out .= '</table>';
            $out .= '</form>';

            $newCardButton = '';
            if ($showNewButton) {
                $newCardButton = dolGetButtonTitle($langs->trans('New'), '', 'fa fa-plus-circle', dol_buildpath('/' . $moduleNameLowerCase . '/view/' . $objectType . '/' . $objectType . '_card.php', 1) . '?action=create&backtopage=' . urlencode($_SERVER['PHP_SELF'] . '?id=' . $id . '&type=' . $objectType), '', $user->hasRight($moduleNameLowerCase, $objectType, 'write'));
            }
            $object        = array_shift($objects);
            $picto         = $object->picto;

            $out .= load_fiche_titre($langs->transnoentities(ucfirst($objectType)), $newCardButton, 'object_' . $picto);
            $out .= '<table class="noborder centpercent">';
            $out .= '<tr class="liste_titre"><td colspan="3">' . $langs->trans('Ref') . '</td></tr>';

            $objects = saturne_fetch_all_object_type($objectType, '', '', 0, 0, ['customsql' => implode(' AND ', array_merge(['cp.fk_categorie = ' . ((int) $id)], $filter))], 'AND', false, true, true);
            if (is_array($objects) && !empty($objects)) {
                foreach ($objects as $object) {
                    $out .= '<tr class="oddeven"><td class="nowrap">';
                    $out .= $object->getNomUrl(1);
                    $out .= '</td><td class="right">';
                    if ($user->hasRight($moduleNameLowerCase, $objectType, 'write')) {
                        $out .= '<a href="' . $_SERVER['PHP_SELF'] . '?action=unlink_object_from_category&id=' . $id . '&type=' . $objectType . '&object_id=' . $object->id . '&token=' . newToken() . '">';
                        $out .= $langs->trans('DeleteFromCat');
                        $out .= img_picto($langs->trans('DeleteFromCat'), 'unlink', 'class="paddingleft"');
                        $out .= '</a>';
                    }
                    $out .= '</td></tr>';
                }
            } else {
                $out .= '<tr class="oddeven"><td colspan="2" class="opacitymedium">' . $langs->trans('ThisCategoryHasNoItems') . '</td></tr>';
            }
            $out .= '</table>';
        }
    }

    return $out;
}

/**
 * Move back the files of the objects of a module left under their (PROVn) directories once validated
 *
 * Until #1919 and #1920, SaturneObject::validate() left the attachments of a draft and the documents generated while it
 * was a draft under (PROVn), where the card of the validated object no longer reads them. Driven by the disk : only the
 * (PROVn) directories found under the output of the module, in the current entity, are looked at, and only their objects
 * are read. A directory is matched with its object class the way the generic pages of Saturne load it
 * (<module>/class/<element>.class.php, or the file named without the underscores of the element, and in it the class
 * of the element whatever its name) : it is the one of the element itself, <element>document, the one of a model
 * declared for <element>document or the type of a document recorded for the element. An object still in (PROVn) or
 * gone, a class that is not a Saturne object of the module and a directory two tables could claim are left as they are.
 * Moves only, never overwrites (see SaturneObject::moveRefDirectories()) : run again, it finds nothing left to do.
 *
 * Run once per module and entity in a request : the index page of a module calls it after init(), which may have called
 * it already, and so may the activation of Saturne in cascade. A module calls it from its init(), after _init(), to cover
 * its activation from Home > Modules : _init() writes the constant of the module without reloading $conf, which does not
 * know its output directory yet, it is reloaded here.
 *
 * @param  string $moduleNameLowerCase Module name, ex. dolisirh
 * @return int                         Number of objects whose directories were handled (0 when already run for this
 *                                     module and entity in the request), -1 if KO
 * @throws Exception
 */
function saturne_recover_prov_directories(string $moduleNameLowerCase): int
{
    global $conf, $db;

    // Modules already handled in this request, by entity
    static $done = [];

    require_once __DIR__ . '/../class/saturneobject.class.php';

    $moduleNameLowerCase = dol_strtolower($moduleNameLowerCase);
    $entity              = (int) $conf->entity;
    if (!preg_match('/^[a-z0-9_]+$/', $moduleNameLowerCase) || isset($done[$moduleNameLowerCase][$entity])) {
        return 0;
    }

    // Module enabled by this request : enabled for isModEnabled(), but $conf has no output directory for it
    if (empty($conf->$moduleNameLowerCase->multidir_output[$entity]) && isModEnabled($moduleNameLowerCase)) {
        $conf->setValues($db);
    }
    $outputDir = $conf->$moduleNameLowerCase->multidir_output[$entity] ?? '';
    if (empty($outputDir) || !is_dir($outputDir)) {
        return 0;
    }
    $done[$moduleNameLowerCase][$entity] = true;

    // The (PROVn) directories on the disk, by directory of the module output : the listing of the directory names is the
    // only work done when there is nothing to recover
    $provIds = [];
    foreach (scandir($outputDir) ?: [] as $directory) {
        if (!preg_match('/^[a-z0-9_-]+$/i', $directory) || !is_dir($outputDir . '/' . $directory)) {
            continue;
        }
        $handle = opendir($outputDir . '/' . $directory);
        if ($handle === false) {
            continue;
        }
        while (($entry = readdir($handle)) !== false) {
            if (preg_match('/^\(PROV([0-9]+)\)$/', $entry, $matches) && is_dir($outputDir . '/' . $directory . '/' . $entry)) {
                $provIds[$directory][(int) $matches[1]] = (int) $matches[1];
            }
        }
        closedir($handle);
    }
    if (empty($provIds)) {
        return 0;
    }

    // Elements whose files a directory can hold : its own name, <element>document, the elements a model is declared for
    // and the ones a document of this type was generated for
    $candidates = [];
    $names      = [];
    foreach (array_keys($provIds) as $directory) {
        $candidates[$directory][$directory] = $directory;
        if (preg_match('/^(.+)document$/', $directory, $matches)) {
            $candidates[$directory][$matches[1]] = $matches[1];
        }
        $names[] = "'" . $db->escape($directory) . "'";
        $names[] = "'" . $db->escape($directory . '_odt') . "'";
    }
    $sql  = 'SELECT nom AS directory, type AS element FROM ' . $db->prefix() . 'document_model WHERE nom IN (' . implode(',', $names) . ')';
    $sql .= ' UNION SELECT type AS directory, parent_type AS element FROM ' . $db->prefix() . 'saturne_object_documents';
    $sql .= " WHERE module_name = '" . $db->escape($moduleNameLowerCase) . "' AND type IN (" . implode(',', $names) . ')';
    $resql = $db->query($sql);
    if ($resql) {
        while ($obj = $db->fetch_object($resql)) {
            $directory = preg_replace('/_odt$/', '', (string) $obj->directory);
            $element   = preg_replace('/document$/', '', (string) $obj->element);
            if (isset($candidates[$directory]) && $element !== '') {
                $candidates[$directory][$element] = $element;
            }
        }
        $db->free($resql);
    }

    // The Saturne object of the module behind each element, null when there is none : a class file loaded the way the
    // generic pages of Saturne do, or named without the underscores of the element (doliletter_attendance_sheet in
    // doliletterattendancesheet.class.php), and in it the class of the element whatever its name (ReedcrmAddress for
    // address), a class whose constructor needs nothing more than the database handler
    $prototypes = [];
    $prototype  = function (string $element) use (&$prototypes, $db, $moduleNameLowerCase): ?SaturneObject {
        if (array_key_exists($element, $prototypes)) {
            return $prototypes[$element];
        }
        $prototypes[$element] = null;
        if (!preg_match('/^[a-z0-9_]+$/i', $element)) {
            return null;
        }

        foreach (array_unique([$element, str_replace('_', '', $element)]) as $fileName) {
            $classFile = dol_buildpath('/' . $moduleNameLowerCase . '/class/' . $fileName . '.class.php', 0);
            if (!is_file($classFile)) {
                continue;
            }
            require_once $classFile;

            foreach (get_declared_classes() as $className) {
                if (!is_subclass_of($className, 'SaturneObject') || is_a($className, 'SaturneDocuments', true)) {
                    continue;
                }
                $reflection = new ReflectionClass($className);
                if ($reflection->isAbstract() || realpath((string) $reflection->getFileName()) !== realpath($classFile)) {
                    continue;
                }
                // The other classes of the file (lines, metadata...) are left before being built
                $defaultElement = $reflection->getDefaultProperties()['element'] ?? '';
                if (!empty($defaultElement) && $defaultElement !== $element) {
                    continue;
                }
                $constructor = $reflection->getConstructor();
                if ($constructor !== null && $constructor->getNumberOfRequiredParameters() > 1) {
                    continue;
                }

                $object = new $className($db);
                if ($object->element !== $element || dol_strtolower($object->module) !== $moduleNameLowerCase || empty($object->table_element) || empty($object->fields['ref'])) {
                    continue;
                }

                return $prototypes[$element] = $object;
            }
        }

        return null;
    };

    // Who claims each (PROVn) directory, by table : a directory two tables could claim is left as it is
    $claims = [];
    foreach ($candidates as $directory => $elements) {
        foreach ($elements as $element) {
            $object = $prototype($element);
            if ($object === null) {
                continue;
            }
            foreach ($provIds[$directory] as $id) {
                $claims[$directory][$id][$object->table_element] = $element;
            }
        }
    }

    // Directories to move back, by table then object
    $toRecover = [];
    foreach ($claims as $directory => $claimsById) {
        foreach ($claimsById as $id => $tables) {
            if (count($tables) > 1) {
                dol_syslog(__FUNCTION__ . ' ' . $outputDir . '/' . $directory . '/(PROV' . $id . ') claimed by ' . implode(', ', array_keys($tables)) . ', left as it is', LOG_WARNING);
                continue;
            }
            $toRecover[key($tables)][$id]['element']       = reset($tables);
            $toRecover[key($tables)][$id]['directories'][] = $directory;
        }
    }

    $nbHandled = 0;
    $error     = 0;
    foreach ($toRecover as $tableElement => $objectsById) {
        $sample = $prototype(reset($objectsById)['element']);
        if ($sample === null) {
            continue;
        }

        $sql  = 'SELECT rowid, ref FROM ' . $db->prefix() . $tableElement;
        $sql .= ' WHERE rowid IN (' . implode(',', array_map('intval', array_keys($objectsById))) . ')';
        if (!empty($sample->fields['entity'])) {
            $sql .= ' AND entity = ' . $entity;
        }
        $resql = $db->query($sql);
        if (!$resql) {
            dol_syslog(__FUNCTION__ . ' ' . $db->lasterror(), LOG_ERR);
            $error++;
            continue;
        }
        $refs = [];
        while ($obj = $db->fetch_object($resql)) {
            // Only a validated object : a draft still in (PROVn) keeps its directories, validate() moves them
            if (!empty($obj->ref) && !preg_match('/^\(?PROV/i', $obj->ref)) {
                $refs[(int) $obj->rowid] = $obj->ref;
            }
        }
        $db->free($resql);

        foreach ($refs as $id => $ref) {
            $object = $prototype($objectsById[$id]['element']);
            if ($object === null) {
                continue;
            }
            $object         = clone $object;
            $object->id     = $id;
            $object->ref    = $ref;
            $object->entity = $entity;

            $db->begin();
            if ($object->moveRefDirectories('(PROV' . $id . ')', $ref, $objectsById[$id]['directories']) < 0) {
                $db->rollback();
                dol_syslog(__FUNCTION__ . ' ' . $object->element . ' ' . $id . ' : ' . $object->error, LOG_ERR);
                $error++;
                continue;
            }
            $db->commit();
            $nbHandled++;
        }
    }

    dol_syslog(__FUNCTION__ . ' ' . $moduleNameLowerCase . ' entity ' . $entity . ' : ' . $nbHandled . ' object(s) handled');

    return $error ? -1 : $nbHandled;
}

/**
 * Modules enabled in the current entity that are built on Saturne : their descriptor depends on modSaturne
 *
 * @return string[] Module names, ex. dolisirh
 */
function saturne_get_dependent_modules(): array
{
    global $conf;

    $modules = [];
    foreach (array_keys($conf->modules ?? []) as $moduleName) {
        $moduleName = dol_strtolower((string) $moduleName);
        if ($moduleName === 'saturne' || !preg_match('/^[a-z0-9_]+$/', $moduleName)) {
            continue;
        }
        // Core modules have no descriptor directory of their own : only the external ones are read
        $descriptorDir = dol_buildpath('/' . $moduleName . '/core/modules', 0);
        if (!is_dir($descriptorDir)) {
            continue;
        }
        foreach (glob($descriptorDir . '/mod*.class.php') ?: [] as $descriptorFile) {
            if (strpos((string) file_get_contents($descriptorFile), 'modSaturne') !== false) {
                $modules[] = $moduleName;
                break;
            }
        }
    }

    return $modules;
}
