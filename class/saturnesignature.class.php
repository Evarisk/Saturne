<?php

/* Copyright (C) 2021-2024 EVARISK <technique@evarisk.com>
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
 * \file        class/saturnesignature.class.php
 * \ingroup     saturne
 * \brief       This file is a CRUD class file for SaturneSignature (Create/Read/Update/Delete)
 */

// Load Dolibarr libraries.
require_once DOL_DOCUMENT_ROOT . '/core/lib/ticket.lib.php';

// Load Saturne libraries.
require_once __DIR__ . '/saturneobject.class.php';

/**
 * Class for SaturneSignature
 */
class SaturneSignature extends SaturneObject
{
    /**
     * @var DoliDB Database handler.
     */
    public $db;

    /**
     * @var string[] Array of error strings
     */
    public $errors = [];

    /**
     * @var string Module name.
     */
    public $module = 'saturne';

    /**
     * @var string Element type of object.
     */
    public $element = 'saturne_signature';

    /**
     * @var string Name of table without prefix where object is stored. This is also the key used for extrafields management.
     */
    public $table_element = 'saturne_object_signature';

    /**
     * @var int  Does this object support multicompany module ?
     * 0=No test on entity, 1=Test with field entity, 'field@table'=Test with link by field@table
     */
    public $ismultientitymanaged = 1;

    /**
     * @var int  Does object support extrafields ? 0=No, 1=Yes
     */
    public $isextrafieldmanaged = 0;

    /**
     * @var string String with name of icon for signature. Must be the part after the 'object_' into object_signature.png
     */
    public string $picto = '';

    public const STATUS_DELETED           = -1;
    public const STATUS_DRAFT             = 0;
    public const STATUS_REGISTERED        = 1;
    public const STATUS_PENDING_SIGNATURE = 3;
    public const STATUS_SIGNED            = 5;

    public const ATTENDANCE_PRESENT = 0;
    public const ATTENDANCE_DELAY   = 1;
    public const ATTENDANCE_ABSENT  = 2;

    /**
     * @var array  Array with all fields and their property. Do not use it as a static var. It may be modified by constructor.
     */
    public $fields = [
        'rowid'                => ['type' => 'integer',      'label' => 'TechnicalID',       'enabled' => 1, 'position' => 1,   'notnull' => 1, 'visible' => 0, 'noteditable' => 1, 'index' => 1, 'comment' => 'Id'],
        'entity'               => ['type' => 'integer',      'label' => 'Entity',            'enabled' => 1, 'position' => 10,  'notnull' => 1, 'visible' => 0, 'index' => 1],
        'date_creation'        => ['type' => 'datetime',     'label' => 'DateCreation',      'enabled' => 1, 'position' => 20,  'notnull' => 1, 'visible' => 0],
        'tms'                  => ['type' => 'timestamp',    'label' => 'DateModification',  'enabled' => 1, 'position' => 30,  'notnull' => 1, 'visible' => 0],
        'import_key'           => ['type' => 'varchar(14)',  'label' => 'ImportId',          'enabled' => 1, 'position' => 40,  'notnull' => 0, 'visible' => 0],
        'status'               => ['type' => 'smallint',     'label' => 'Status',            'enabled' => 1, 'position' => 50,  'notnull' => 0, 'visible' => 1, 'index' => 1],
        'role'                 => ['type' => 'varchar(255)', 'label' => 'Role',              'enabled' => 1, 'position' => 60,  'notnull' => 0, 'visible' => 3],
        'gender'               => ['type' => 'varchar(10)',  'label' => 'Gender',            'enabled' => 1, 'position' => 61,  'notnull' => 0, 'visible' => 3],
        'civility'             => ['type' => 'varchar(6)',   'label' => 'Civility',          'enabled' => 1, 'position' => 62,  'notnull' => 0, 'visible' => 3],
        'firstname'            => ['type' => 'varchar(255)', 'label' => 'Firstname',         'enabled' => 1, 'position' => 70,  'notnull' => 0, 'visible' => 3],
        'lastname'             => ['type' => 'varchar(255)', 'label' => 'Lastname',          'enabled' => 1, 'position' => 80,  'notnull' => 0, 'visible' => 3],
        'job'                  => ['type' => 'varchar(128)', 'label' => 'PostOrFunction',    'enabled' => 1, 'position' => 81,  'notnull' => 0, 'visible' => 3],
        'email'                => ['type' => 'varchar(255)', 'label' => 'Email',             'enabled' => 1, 'position' => 90,  'notnull' => 0, 'visible' => 3],
        'phone'                => ['type' => 'varchar(255)', 'label' => 'Phone',             'enabled' => 1, 'position' => 100, 'notnull' => 0, 'visible' => 3],
        'society_name'         => ['type' => 'varchar(255)', 'label' => 'SocietyName',       'enabled' => 1, 'position' => 110, 'notnull' => 0, 'visible' => 3],
        'signature_date'       => ['type' => 'datetime',     'label' => 'SignatureDate',     'enabled' => 1, 'position' => 120, 'notnull' => 0, 'visible' => 3],
        'signature_location'   => ['type' => 'varchar(255)', 'label' => 'SignatureLocation', 'enabled' => 1, 'position' => 125, 'notnull' => 0, 'visible' => 3],
        'signature_comment'    => ['type' => 'varchar(255)', 'label' => 'SignatureComment',  'enabled' => 1, 'position' => 130, 'notnull' => 0, 'visible' => 3],
        'element_id'           => ['type' => 'integer',      'label' => 'ElementType',       'enabled' => 1, 'position' => 140, 'notnull' => 1, 'visible' => 1, 'index' => 1],
        'element_type'         => ['type' => 'varchar(255)', 'label' => 'ElementType',       'enabled' => 1, 'position' => 150, 'notnull' => 0, 'visible' => 1],
        'module_name'          => ['type' => 'varchar(255)', 'label' => 'ModuleName',        'enabled' => 1, 'position' => 155, 'notnull' => 0, 'visible' => 1],
        'signature'            => ['type' => 'varchar(255)', 'label' => 'Signature',         'enabled' => 1, 'position' => 160, 'notnull' => 0, 'visible' => 3],
        'stamp'                => ['type' => 'varchar(255)', 'label' => 'Stamp',             'enabled' => 1, 'position' => 165, 'notnull' => 0, 'visible' => 3],
        'signature_url'        => ['type' => 'varchar(255)', 'label' => 'SignatureUrl',      'enabled' => 1, 'position' => 170, 'notnull' => 0, 'visible' => 1],
        'transaction_url'      => ['type' => 'varchar(255)', 'label' => 'TransactionUrl',    'enabled' => 1, 'position' => 180, 'notnull' => 0, 'visible' => 1],
        'last_email_sent_date' => ['type' => 'datetime',     'label' => 'SendMailDate',      'enabled' => 1, 'position' => 190, 'notnull' => 0, 'visible' => 3],
        'attendance'           => ['type' => 'smallint',     'label' => 'Attendance',        'enabled' => 1, 'position' => 194, 'notnull' => 0, 'visible' => 3],
        'json'                 => ['type' => 'text',         'label' => 'JSON',              'enabled' => 0, 'position' => 210, 'notnull' => 0, 'visible' => 0],
        'object_type'          => ['type' => 'varchar(255)', 'label' => 'object_type',       'enabled' => 1, 'position' => 195, 'notnull' => 0, 'visible' => 0],
        'fk_object'            => ['type' => 'integer',      'label' => 'FKObject',          'enabled' => 1, 'position' => 200, 'notnull' => 1, 'visible' => 0, 'index' => 1],
    ];

    /**
     * @var int ID
     */
    public int $rowid;

    /**
     * @var int Entity
     */
    public $entity;

    /**
     * @var int|string Creation date
     */
    public $date_creation;

    /**
     * @var int|string Timestamp
     */
    public $tms;

    /**
     * @var string Import key
     */
    public $import_key;

    /**
     * @var int Status
     */
    public $status;

    /**
     * @var string|null Role
     */
    public ?string $role;

    /**
     * @var string|null Gender
     */
    public ?string $gender = '';

    /**
     * @var string|null Civility
     */
    public ?string $civility = '';

    /**
     * @var string Firstname
     */
    public $firstname;

    /**
     * @var string Lastname
     */
    public $lastname;

    /**
     * @var string|null Post or Function
     */
    public ?string $job = '';

    /**
     * @var string|null Email
     */
    public ?string $email = '';

    /**
     * @var string|null Phone
     */
    public ?string $phone = '';

    /**
     * @var string|null Society name
     */
    public ?string $society_name = '';

    /**
     * @var int|string Signature date (unix timestamp or empty string)
     */
    public $signature_date = '';

    /**
     * @var string|null Signature location
     */
    public ?string $signature_location = '';

    /**
     * @var string|null Signature Comment
     */
    public ?string $signature_comment = '';

    /**
     * @var int Element id
     */
    public int $element_id;

    /**
     * @var string|null Element type
     */
    public ?string $element_type;

    /**
     * @var string|null Module name
     */
    public ?string $module_name;

    /**
     * @var string|null Signature
     */
    public ?string $signature = '';

    /**
     * @var string|null Stamp
     */
    public ?string $stamp = '';

    /**
     * @var string Signature url
     */
    public ?string $signature_url = '';

    /**
     * @var string|null Transaction url
     */
    public ?string $transaction_url = '';

    /**
     * @var int|string Last email sent date (unix timestamp or empty string)
     */
    public $last_email_sent_date = '';

    /**
     * @var int|null Attendance
     */
    public ?int $attendance = SaturneSignature::ATTENDANCE_PRESENT;

    /**
     * @var string|null Json
     */
    public ?string $json = null;

    /**
     * @var string Object type
     */
    public string $object_type = '';

    /**
     * @var int Object id
     */
    public int $fk_object = 0;

    /**
     * Constructor.
     *
     * @param DoliDB $db                  Database handler.
     * @param string $moduleNameLowerCase Module name.
     * @param string $objectType          Object element type.
     */
    public function __construct(DoliDB $db, string $moduleNameLowerCase = 'saturne', string $objectType = 'saturne_signature')
    {
        parent::__construct($db, $moduleNameLowerCase, $objectType);
    }

    /**
     * Set registered status
     *
     * @param  User $user      Object user that modify
     * @param  int  $notrigger 1 = Does not execute triggers, 0 = Execute triggers
     * @return int             0 < if KO, > 0 if OK
     */
    public function setRegistered(User $user, int $notrigger = 0): int
    {
        return $this->setStatusCommon($user, self::STATUS_REGISTERED, $notrigger, 'SATURNE_SIGNATURE_REGISTERED');
    }

    /**
     * Set pending status
     *
     * @param  User     $user      Object user that modify
     * @param  int|bool $notrigger 1/true = Does not execute triggers, 0/false = Execute triggers
     * @return int                 0 < if KO, > 0 if OK
     */
    public function setPending(User $user, $notrigger = 0): int
    {
        return $this->setStatusCommon($user, self::STATUS_PENDING_SIGNATURE, $notrigger, 'SATURNE_SIGNATURE_PENDING_SIGNATURE');
    }

    /**
     * Set signed status
     *
     * @param  User     $user      Object user that modify
     * @param  int|bool $notrigger 1/true = Does not execute triggers, 0/false = Execute triggers
     * @param  string   $zone      Zone (private or public)
     * @return int                 0 < if KO, > 0 if OK
     */
    public function setSigned(User $user, $notrigger = 0, string $zone = 'private'): int
    {
        return $this->setStatusCommon($user, self::STATUS_SIGNED, $notrigger, 'SATURNE_SIGNATURE_SIGN' . (($zone == 'public') ? '_PUBLIC' : ''));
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
        global $langs;

        if (empty($this->labelStatus) || empty($this->labelStatusShort)) {
            $this->labelStatus[self::STATUS_DELETED]           = $langs->transnoentities('Deleted');
            $this->labelStatus[self::STATUS_DRAFT]             = $langs->transnoentities('Draft');
            $this->labelStatus[self::STATUS_REGISTERED]        = $langs->transnoentities('Registered');
            $this->labelStatus[self::STATUS_PENDING_SIGNATURE] = $langs->transnoentities('PendingSignature');
            $this->labelStatus[self::STATUS_SIGNED]            = $langs->transnoentities('Signed');

            $this->labelStatusShort[self::STATUS_DELETED]           = $langs->transnoentitiesnoconv('Deleted');
            $this->labelStatusShort[self::STATUS_DRAFT]             = $langs->transnoentitiesnoconv('Draft');
            $this->labelStatusShort[self::STATUS_REGISTERED]        = $langs->transnoentitiesnoconv('Registered');
            $this->labelStatusShort[self::STATUS_PENDING_SIGNATURE] = $langs->transnoentitiesnoconv('PendingSignature');
            $this->labelStatusShort[self::STATUS_SIGNED]            = $langs->transnoentitiesnoconv('Signed');
        }

        // A status of an older version has no label: the absences of DoliMeet before its attendance rework (7 and 8)
        // are still found on old training sessions, they read as unknown rather than raising a warning
        if (!isset($this->labelStatus[$status], $this->labelStatusShort[$status])) {
            $label = $langs->transnoentities('Unknown') . ' (' . $status . ')';

            return dolGetStatus($label, $label, '', 'status0', $mode);
        }

        $statusType = 'status' . $status;
        if ($status == self::STATUS_SIGNED) {
            $statusType = 'status4';
        }

        return dolGetStatus($this->labelStatus[$status], $this->labelStatusShort[$status], '', $statusType, $mode);
    }

    /**
     * Create signatory in database
     *
     * @param  int|string $fk_object    ID of object linked
     * @param  string     $object_type  Type of object
     * @param  string     $element_type Type of resource
     * @param  array      $element_ids  ID of resource
     * @param  string     $role         Role of resource
     * @param  int        $noupdate     Update previous signatories
     * @return int
     * @throws Exception
     */
    public function setSignatory($fk_object, string $object_type, string $element_type, array $element_ids, string $role = '', int $noupdate = 0): int
    {
        global $conf, $user;

        $society = new Societe($this->db);
        $result  = 0;
        if (!empty($element_ids) && $element_ids > 0) {
            if (!$noupdate) {
                $this->deletePreviousSignatories($role, $fk_object, $object_type);
            }
            foreach ($element_ids as $element_id) {
                if ($element_id > 0) {
                    $signatory_data = '';
                    if ($element_type == 'user') {
                        $signatory_data = new User($this->db);
                        $signatory_data->fetch($element_id);

                        if ($signatory_data->socid > 0) {
                            $society->fetch($signatory_data->socid);
                            $this->society_name = $society->name;
                        } else {
                            $this->society_name = $conf->global->MAIN_INFO_SOCIETE_NOM;
                        }

                        $this->phone  = (!empty($signatory_data->user_mobile) ? $signatory_data->user_mobile : $signatory_data->office_phone);
                        $this->gender = $signatory_data->gender;
                        $this->job    = $signatory_data->job;
                    } elseif ($element_type == 'socpeople') {
                        $signatory_data = new Contact($this->db);
                        $signatory_data->fetch($element_id);
                        if (!is_object($signatory_data)) {
                            $signatory_data = new stdClass();
                        }

                        $society->fetch($signatory_data->socid);

                        $this->society_name = $society->name;
                        $this->phone        = (!empty($signatory_data->phone_mobile) ? $signatory_data->phone_mobile : (!empty($signatory_data->phone_pro) ? $signatory_data->phone_pro : $signatory_data->phone_perso));
                        $this->job          = $signatory_data->poste;
                    }

                    $this->status    = self::STATUS_REGISTERED;
                    $this->civility  = $signatory_data->civility_code;
                    $this->firstname = $signatory_data->firstname;
                    $this->lastname  = $signatory_data->lastname;
                    $this->email     = $signatory_data->email;
                    $this->role      = $role;

                    $this->element_type = $element_type;
                    $this->element_id   = $element_id;

                    $this->signature_url = generate_random_id();

                    $this->attendance = self::ATTENDANCE_PRESENT;

                    $this->object_type = $object_type;
                    $this->fk_object   = $fk_object;
                    $this->module_name = $this->module;

                    $result = $this->create($user);
                    if ($result > 0) {
                        $this->call_trigger('SATURNE_SIGNATURE_ADDATTENDANT', $user);
                    }
                }
            }
        }
        if ($result > 0) {
            return 1;
        } else {
            return -1;
        }
    }

    /**
     * Fetch signatory from database
     *
     * @param  string    $role        Role of resource
     * @param  int|null  $fk_object   ID of object linked
     * @param  string    $object_type ID of object linked
     * @return array|int
     * @throws Exception
     */
    public function fetchSignatory(string $role, ?int $fk_object, string $object_type)
    {
        // An object that was never fetched carries a null id, no signatory is linked to it
        $filter = ['customsql' => 'fk_object=' . ((int) $fk_object) . ' AND status > 0 AND object_type="' . $object_type . '"'];
        if (strlen($role)) {
            $filter['customsql'] .= ' AND role = "' . $role . '"';
            return $this->fetchAll('', '', 0, 0, $filter);
        } else {
            $signatories = $this->fetchAll('', '', 0, 0, $filter);
            if (!empty($signatories) && $signatories > 0) {
                $signatoriesArray = [];
                foreach ($signatories as $signatory) {
                    $signatoriesArray[$signatory->role][$signatory->id] = $signatory;
                }
                return $signatoriesArray;
            } else {
                return 0;
            }
        }
    }

    /**
     * Fetch signatories in database with parent ID
     *
     * @param  int|null      $fk_object   ID of object linked
     * @param  string        $object_type Type of object
     * @param  string        $morefilter  Filter
     * @return array|integer
     * @throws Exception
     */
    public function fetchSignatories(?int $fk_object, string $object_type, string $morefilter = '1 = 1')
    {
        // An object that was never fetched carries a null id, no signatory is linked to it
        $filter = ['customsql' => 'fk_object=' . ((int) $fk_object) . ' AND ' . $morefilter . ' AND object_type="' . $object_type . '"' . ' AND status > 0'];
        return $this->fetchAll('', '', 0, 0, $filter);
    }

    /**
     * Fetch signatories in database for several parent objects at once
     *
     * @param  int[]         $fk_objects  IDs of objects linked
     * @param  string        $object_type Type of object
     * @param  string        $morefilter  Filter
     * @return array<int, mixed>|integer
     * @throws Exception
     */
    public function fetchSignatoriesOfObjects(array $fk_objects, string $object_type, string $morefilter = '1 = 1')
    {
        $fk_objects = array_filter(array_map('intval', $fk_objects));
        if (empty($fk_objects)) {
            return [];
        }

        $filter = ['customsql' => 'fk_object IN (' . implode(',', $fk_objects) . ') AND ' . $morefilter . ' AND object_type="' . $object_type . '"' . ' AND status > 0'];
        return $this->fetchAll('', '', 0, 0, $filter);
    }

    /**
     * Fetch the electronic signature registered on a user card
     *
     * @param  int    $userID ID of the user
     * @return string         Signature as a data URL, empty when the user registered none
     * @throws Exception
     */
    public function fetchUserSignature(int $userID): string
    {
        $userSignatory = new self($this->db);

        $result = $userSignatory->fetchUserSignatory($userID);
        if ($result > 0 && dol_strlen($userSignatory->signature) > 0) {
            return $userSignatory->signature;
        }

        return '';
    }

    /**
     * Fetch the active electronic signature records of a user, in every entity
     *
     * A user is one person whatever the entity he works in : with multicompany, filtering on the
     * current entity gave him one signature per entity, each blind to the others
     *
     * @param  int                      $userID ID of the user
     * @return array<int,SaturneObject>|int Records, the one carrying the most recent signature first, < 0 if KO
     * @throws Exception
     */
    public function fetchUserSignatories(int $userID)
    {
        if ($userID <= 0) {
            return [];
        }

        $signatory                       = new self($this->db);
        $signatory->ismultientitymanaged = 0;

        $filter      = ['customsql' => 't.fk_object = ' . $userID . ' AND t.status > 0 AND t.object_type = "user" AND t.role = "UserSignature"'];
        $signatories = $signatory->fetchAll('DESC,DESC', 't.signature_date,t.rowid', 0, 0, $filter);
        if (!is_array($signatories)) {
            return $signatories;
        }

        return array_values($signatories);
    }

    /**
     * Load the electronic signature record of a user, whatever the entity it was created in
     *
     * @param  int $userID ID of the user
     * @return int         > 0 if OK, 0 if the user has no record, < 0 if KO
     * @throws Exception
     */
    public function fetchUserSignatory(int $userID): int
    {
        $signatories = $this->fetchUserSignatories($userID);
        if (!is_array($signatories)) {
            return -1;
        }
        if (empty($signatories)) {
            return 0;
        }

        return $this->fetch($signatories[0]->id);
    }

    /**
     * Save the electronic signature of a user on his single record, shared by every entity
     *
     * The record is updated where it stands, and the copies that older versions left in other entities
     * are retired so that every entity reads the same signature
     *
     * @param  User   $user      User that saves
     * @param  int    $userID    ID of the user owning the signature
     * @param  string $signature Signature as a data URL
     * @param  int    $noTrigger 0 = launch the signed trigger, 1 = disable it
     * @return int               > 0 if OK, < 0 if KO
     * @throws Exception
     */
    public function saveUserSignature(User $user, int $userID, string $signature, int $noTrigger = 0): int
    {
        if ($userID <= 0 || !self::isValidSignatureData($signature)) {
            return -1;
        }

        $signatories = $this->fetchUserSignatories($userID);
        if (!is_array($signatories)) {
            return -1;
        }

        if (empty($signatories)) {
            if ($this->setSignatory($userID, 'user', 'user', [$userID], 'UserSignature', 1) <= 0) {
                return -1;
            }
        } else {
            $this->fetch($signatories[0]->id);
            foreach (array_slice($signatories, 1) as $duplicate) {
                $duplicate->setDeleted($user, 1);
            }
        }

        $this->signature      = $signature;
        $this->signature_date = dol_now();

        if ($this->update($user, 1) <= 0) {
            return -1;
        }

        return $this->setSigned($user, $noTrigger);
    }

    /**
     * Check that a string is an image data URL, the only format the signature canvas produces
     *
     * The value is printed as an image source : anything else would be HTML injected in the page
     *
     * @param  string $signature Candidate signature
     * @return bool              True when it is a PNG or JPEG data URL
     */
    public static function isValidSignatureData(string $signature): bool
    {
        return (bool) preg_match('#^data:image/(png|jpeg);base64,[A-Za-z0-9+/=]+$#', $signature);
    }

    /**
     * Check that the signatory still has to sign : registered or waiting for its signature, not absent, and without a
     * recorded signature
     *
     * A recorded signature is only ever cleared from the back office (deleteSignatoriesSignatures(), run when the object
     * goes back to draft), which makes the signatory registered again
     *
     * @return bool True when a signature can be recorded for the signatory
     */
    public function isAwaitingSignature(): bool
    {
        return in_array((int) $this->status, [self::STATUS_REGISTERED, self::STATUS_PENDING_SIGNATURE], true)
            && dol_strlen((string) $this->signature) == 0
            && $this->attendance != self::ATTENDANCE_ABSENT;
    }

    /**
     * Check that the details of the attendant can still be corrected
     *
     * A signature attests the name, email and phone the attendant was registered with: once it is recorded, they stay
     * as they were signed. An absent attendant can still be corrected, a name can be wrong whether they came or not
     *
     * @return bool True while the attendant has not signed
     */
    public function canUpdateDetails(): bool
    {
        return in_array((int) $this->status, [self::STATUS_DRAFT, self::STATUS_REGISTERED, self::STATUS_PENDING_SIGNATURE], true)
            && dol_strlen((string) $this->signature) == 0;
    }

    /**
     * Fetch the record the attendant was copied from: the Dolibarr user or the contact of a third party
     *
     * @return User|Contact|null The record, null when it no longer exists
     */
    public function fetchOrigin(): ?CommonObject
    {
        if ($this->element_type == 'user') {
            $origin = new User($this->db);
        } elseif ($this->element_type == 'socpeople') {
            require_once DOL_DOCUMENT_ROOT . '/contact/class/contact.class.php';
            $origin = new Contact($this->db);
        } else {
            return null;
        }

        return $origin->fetch((int) $this->element_id) > 0 ? $origin : null;
    }

    /**
     * Check that a user may modify the record the attendant was copied from, with the rules of the card of that record
     *
     * @param  User         $user   User who corrects the attendant
     * @param  CommonObject $origin Record the attendant was copied from, see fetchOrigin()
     * @return bool                 True when the record can be corrected along with the attendant
     */
    public function canUserUpdateOrigin(User $user, CommonObject $origin): bool
    {
        global $conf;

        if (empty($origin->id)) {
            return false;
        }

        if ($origin instanceof Contact) {
            // Same check as contact/card.php, which also keeps an external user to the contacts of their own company
            return $user->hasRight('societe', 'contact', 'creer')
                && checkUserAccessToObject($user, ['contact'], $origin->id, 'socpeople&societe', '', '', 'rowid');
        }

        if ($origin instanceof User) {
            // Same rules as the Modify button of user/card.php: one's own card needs the right on oneself only
            $canEdit     = $origin->id == $user->id ? $user->hasRight('user', 'self', 'write') : $user->hasRight('user', 'user', 'write');
            $sameCompany = empty($user->socid) || $user->socid == $origin->socid;
            $sameEntity  = !isModEnabled('multicompany') || empty($user->entity) || $origin->entity == $conf->entity || (getDolGlobalString('MULTICOMPANY_TRANSVERSE_MODE') && $origin->entity == 1);

            return $canEdit && $sameCompany && $sameEntity;
        }

        return false;
    }

    /**
     * Tell what a correction of the attendant will reach, for the modal to say it before the user saves
     *
     * @param  User              $user   User who corrects the attendant
     * @param  CommonObject|null $origin Record the attendant was copied from, null or without id when it no longer exists
     * @return string                    'contact' or 'user' when the record is corrected too, 'readonly' when the user
     *                                   may not modify it, 'none' when it no longer exists
     */
    public function getOriginUpdateState(User $user, ?CommonObject $origin): string
    {
        if ($origin === null || empty($origin->id)) {
            return 'none';
        }
        if (!$this->canUserUpdateOrigin($user, $origin)) {
            return 'readonly';
        }

        return $origin instanceof Contact ? 'contact' : 'user';
    }

    /**
     * Correct the details of the attendant, and of the record it was copied from when one is given
     *
     * Only the fields the user changed are written on the record: a field corrected on the card since the attendant was
     * added keeps its value
     *
     * @param  User              $user    User who corrects the attendant
     * @param  array             $details New firstname, lastname, email and phone of the attendant
     * @param  CommonObject|null $origin  Record to correct along with the attendant, see canUserUpdateOrigin()
     * @return int                        Number of fields changed, 0 when nothing changed, < 0 if KO
     */
    public function updateDetails(User $user, array $details, ?CommonObject $origin = null): int
    {
        $changes = [];
        foreach (['firstname', 'lastname', 'email', 'phone'] as $field) {
            $newValue = trim((string) ($details[$field] ?? ''));
            if ($newValue !== (string) $this->$field) {
                $changes[$field] = ['old' => (string) $this->$field, 'new' => $newValue];
                $this->$field    = $newValue;
            }
        }

        if (empty($changes)) {
            return 0;
        }

        $this->db->begin();

        $result = $this->update($user, 1);
        if ($result > 0 && $origin !== null) {
            $result = $this->updateOriginDetails($user, $origin, $changes);
        }
        if ($result >= 0) {
            $this->context['attendant_changes']        = $changes;
            $this->context['attendant_origin_updated'] = $origin !== null;

            $result = $this->call_trigger('SATURNE_SIGNATURE_UPDATEATTENDANT', $user);
        }

        if ($result < 0) {
            $this->db->rollback();
            return -1;
        }

        $this->db->commit();
        return count($changes);
    }

    /**
     * Write the changed details of the attendant on the record it was copied from
     *
     * @param  User         $user    User who corrects the attendant
     * @param  CommonObject $origin  Record the attendant was copied from
     * @param  array        $changes Changed fields, with their old and new value
     * @return int                   Negative if KO, 0 or more if OK
     */
    private function updateOriginDetails(User $user, CommonObject $origin, array $changes): int
    {
        // The triggers of the record compare with this copy, and User::update() checks an email already taken against it
        $origin->oldcopy = clone $origin;

        foreach ($changes as $field => $change) {
            $originField          = $field == 'phone' ? $this->getOriginPhoneField($origin) : $field;
            $origin->$originField = $change['new'];
        }

        if ($origin instanceof User) {
            $result = $origin->update($user);
        } else {
            $result = $origin->update($origin->id, $user);
        }

        if ($result < 0) {
            $this->error  = $origin->error;
            $this->errors = $origin->errors;
        }

        return $result;
    }

    /**
     * Name the phone field of the record the phone of the attendant was copied from, see setSignatory()
     *
     * @param  CommonObject $origin Record the attendant was copied from
     * @return string               Field name, the mobile phone when the record has no phone yet
     */
    private function getOriginPhoneField(CommonObject $origin): string
    {
        $phoneFields = $origin instanceof User ? ['user_mobile', 'office_phone'] : ['phone_mobile', 'phone_pro', 'phone_perso'];
        foreach ($phoneFields as $phoneField) {
            if (!empty($origin->$phoneField)) {
                return $phoneField;
            }
        }

        return $phoneFields[0];
    }

    /**
     * Count the signature requests sent by email to each attendant of an object
     *
     * A request is an AC_SATURNE_SIGNATURE_PENDING_SIGNATURE event of the object. It carries a recipient contact as an
     * assigned contact, and a recipient user as an assigned user besides its owner, the user who sent it. A request a
     * user sent to themselves, as the ones sent to a user before recipients were assigned, carries no other user : the
     * address it was sent to, recorded with it, names its recipient
     *
     * @param  CommonObject       $object              Object the attendants sign
     * @param  string             $moduleNameLowerCase Module of the object
     * @param  SaturneSignature[] $signatories         Attendants to count the requests of
     * @return array<int, int>                         Number of requests sent, by signatory id
     */
    public function countSentSignatureRequests(CommonObject $object, string $moduleNameLowerCase, array $signatories): array
    {
        require_once DOL_DOCUMENT_ROOT . '/comm/action/class/actioncomm.class.php';

        $nbSent      = [];
        $actionComm  = new ActionComm($this->db);
        $actionComms = $actionComm->getActions(0, $object->id, $object->element . '@' . $moduleNameLowerCase, " AND code = 'AC_SATURNE_SIGNATURE_PENDING_SIGNATURE'");
        if (!is_array($actionComms)) {
            return $nbSent;
        }

        foreach ($actionComms as $actionComm) {
            $contactIds = array_map('intval', array_keys($actionComm->socpeopleassigned));
            $userIds    = [];
            if (empty($contactIds)) {
                $userIds = array_diff(array_map('intval', array_keys($actionComm->userassigned)), [(int) $actionComm->userownerid]);
            }
            $emailTo = dol_strtolower(trim((string) $actionComm->email_to));

            foreach ($signatories as $signatory) {
                if ($signatory->element_type == 'socpeople') {
                    $isRecipient = in_array((int) $signatory->element_id, $contactIds, true);
                } else {
                    $isRecipient = in_array((int) $signatory->element_id, $userIds, true)
                        || (empty($contactIds) && empty($userIds) && $emailTo !== '' && $emailTo === dol_strtolower(trim((string) $signatory->email)));
                }
                if ($isRecipient) {
                    $nbSent[$signatory->id] = ($nbSent[$signatory->id] ?? 0) + 1;
                }
            }
        }

        return $nbSent;
    }

    /**
     * Sign the signatory lines an attendant still has to sign on an object, with an already known signature
     *
     * @param  User   $user         Object user that makes the signature
     * @param  int    $fk_object    ID of object linked
     * @param  string $object_type  Type of object linked
     * @param  string $element_type Type of the signatory element (user, socpeople)
     * @param  int    $element_id   ID of the signatory element
     * @param  string $signature    Signature as a data URL
     * @return int                  < 0 if KO, 0 if the attendant has nothing left to sign, > 0 = number of signed lines
     * @throws Exception
     */
    public function signAsElement(User $user, int $fk_object, string $object_type, string $element_type, int $element_id, string $signature): int
    {
        $morefilter  = 't.element_type = "' . $this->db->escape($element_type) . '" AND t.element_id = ' . $element_id;
        $signatories = $this->fetchSignatories($fk_object, $object_type, $morefilter);
        if (!is_array($signatories) || empty($signatories)) {
            return 0;
        }

        $nbSigned = 0;
        foreach ($signatories as $signatory) {
            // An already signed line must not be overwritten, an absent attendant has nothing to sign
            if ($signatory->status == self::STATUS_SIGNED || $signatory->attendance == self::ATTENDANCE_ABSENT) {
                continue;
            }

            $signatory->signature      = $signature;
            $signatory->signature_date = dol_now();

            $result = $signatory->update($user, 1);
            if ($result > 0) {
                $result = $signatory->setSigned($user, false);
            }

            if ($result < 0) {
                $this->error  = $signatory->error;
                $this->errors = $signatory->errors;
                return -1;
            }

            $nbSigned++;
        }

        return $nbSigned;
    }

    /**
     * Sign the signatory lines a user still has to sign on an object, with an already known signature
     *
     * @param  User   $user        Object user that signs, only their own signatory lines are signed
     * @param  int    $fk_object   ID of object linked
     * @param  string $object_type Type of object linked
     * @param  string $signature   Signature as a data URL
     * @return int                 < 0 if KO, 0 if the user has nothing left to sign, > 0 = number of signed lines
     * @throws Exception
     */
    public function signAsUser(User $user, int $fk_object, string $object_type, string $signature): int
    {
        return $this->signAsElement($user, $fk_object, $object_type, 'user', $user->id, $signature);
    }

    /**
     * Sign the pending lines of the users that registered an electronic signature and asked to be signed automatically
     *
     * @param  User   $user        Object user that triggers the automatic signature
     * @param  int    $fk_object   ID of object linked
     * @param  string $object_type Type of object linked
     * @return int                 < 0 if KO, >= 0 = number of signed lines
     * @throws Exception
     */
    public function autoSignUsers(User $user, int $fk_object, string $object_type): int
    {
        $signatories = $this->fetchSignatories($fk_object, $object_type, 't.element_type = "user"');
        if (!is_array($signatories) || empty($signatories)) {
            return 0;
        }

        // A user holding several roles on the same object carries several lines, they are all signed in one call
        $userIDs = [];
        foreach ($signatories as $signatory) {
            if ($signatory->status == self::STATUS_SIGNED || $signatory->attendance == self::ATTENDANCE_ABSENT) {
                continue;
            }
            $userIDs[$signatory->element_id] = $signatory->element_id;
        }

        $nbSigned = 0;
        foreach ($userIDs as $userID) {
            if (!$this->isAutoSignatureEnabled($userID)) {
                continue;
            }

            $signature = $this->fetchUserSignature($userID);
            if (dol_strlen($signature) == 0) {
                continue;
            }

            $result = $this->signAsElement($user, $fk_object, $object_type, 'user', $userID, $signature);
            if ($result < 0) {
                return -1;
            }

            $nbSigned += $result;
        }

        return $nbSigned;
    }

    /**
     * Tell whether a user asked to be signed automatically on their user card
     *
     * @param  int  $userID ID of the user
     * @return bool         True when the user asked for the automatic signature
     */
    public function isAutoSignatureEnabled(int $userID): bool
    {
        $signatoryUser = new User($this->db);
        if ($signatoryUser->fetch($userID) <= 0) {
            return false;
        }

        $signatoryUser->fetch_optionals();

        return !empty($signatoryUser->array_options['options_auto_signature']);
    }

    /**
     * Check if signatories signed
     *
     * @param  int       $fk_object   ID of object linked
     * @param  string    $object_type Type of object
     * @return int
     * @throws Exception
     */
    public function checkSignatoriesSignatures(int $fk_object, string $object_type): int
    {
        $morefilter  = 'status != 0';
        $signatories = $this->fetchSignatories($fk_object, $object_type, $morefilter);
        if (!empty($signatories) && $signatories > 0) {
            foreach ($signatories as $signatory) {
                if ($signatory->status == self::STATUS_SIGNED || $signatory->attendance == self::ATTENDANCE_ABSENT) {
                    continue;
                } else {
                    return 0;
                }
            }
            return 1;
        } else {
            return -1;
        }
    }

    /**
     * Delete signatories signatures
     *
     * @param  int       $fk_object   ID of object linked
     * @param  string    $object_type Type of object
     * @return int
     * @throws Exception
     */
    public function deleteSignatoriesSignatures(int $fk_object, string $object_type): int
    {
        global $user;

        $signatories = $this->fetchSignatories($fk_object, $object_type);
        if (!empty($signatories) && $signatories > 0) {
            foreach ($signatories as $signatory) {
                if (dol_strlen($signatory->signature)) {
                    $signatory->signature      = '';
                    $signatory->signature_date = '';
                    $signatory->status         = self::STATUS_REGISTERED;
                    $signatory->attendance     = self::ATTENDANCE_PRESENT;
                    $signatory->update($user);
                }
            }
            return 1;
        } else {
            return -1;
        }
    }

    /**
     * Set previous signatories status to 0
     *
     * @param  string    $role        Role of resource
     * @param  int       $fk_object   ID of object linked
     * @param  string    $object_type Type of object linked
     * @return int
     * @throws Exception
     */
    public function deletePreviousSignatories(string $role, int $fk_object, string $object_type): int
    {
        global $user;

        $filter              = ['customsql' => ' role="' . $role . '" AND fk_object=' . $fk_object . ' AND status=1 AND object_type="' . $object_type . '"'];
        $signatoriesToDelete = $this->fetchAll('', '', 0, 0, $filter);
        if (!empty($signatoriesToDelete) && $signatoriesToDelete > 0) {
            foreach ($signatoriesToDelete as $signatoryToDelete) {
                $signatoryToDelete->setDeleted($user, 1);
            }
            return 1;
        } else {
            return -1;
        }
    }

    /**
     * Check if signatory has object
     *
     * @param  int    $objectID      Object ID
     * @param  string $tableElement  Name of table without prefix where object is stored
     * @param  int    $signatoryID   Element ID signatory
     * @param  string $signatoryType Element type signatory (user or socpeople)
     * @param  string $filter        More SQL filters (' AND ...')
     * @param  string $signatoryRole Role signatory
     * @return int                   SignatoryID if signatory has control else 0 or -1 if error
     */
    public function checkSignatoryHasObject(int $objectID, string $tableElement, int $signatoryID, string $signatoryType, string $filter, string $signatoryRole = 'Attendant'): int
    {
        $sql  = 'SELECT ' . $this->getFieldList('t');
        $sql .= ' FROM ' . MAIN_DB_PREFIX . $this->table_element . ' AS t';
        $sql .= ' LEFT JOIN ' . MAIN_DB_PREFIX . $tableElement . ' AS e ON (e.rowid = t.fk_object)';
        if (isset($this->ismultientitymanaged) && $this->ismultientitymanaged == 1) {
            $sql .= ' WHERE t.entity IN (' . getEntity($this->table_element) . ')';
        } else {
            $sql .= ' WHERE 1 = 1';
        }
        $sql .= ' AND e.rowid = ' . $objectID . ' AND t.status > 0 AND t.element_id = ' . $signatoryID . ' AND t.element_type = "' . $signatoryType . '"' . ' AND t.element_type = "' . $signatoryType . '"' . ' AND t.role = "' . $signatoryRole . '"';

        if (dol_strlen($filter) > 0) {
            $sql .= $filter;
        }

        $resql = $this->db->query($sql);
        if ($resql) {
            $obj = $this->db->fetch_object($resql);
            if ($obj) {
                $this->setVarsFromFetchObj($obj);

                return $this->id;
            } else {
                return 0;
            }
        } else {
            dol_print_error($this->db);
            return -1;
        }
    }

    /**
     * Clone an object into another one
     *
     * @param  User       $user     User that creates
     * @param  int        $fromID   ID of object to clone
     * @param  int        $objectID ID of object element to link with signatory
     * @return int                  New object created, <0 if KO
     * @throws Exception
     */
    public function createFromClone(User $user, int $fromID, int $objectID): int
    {
        dol_syslog(__METHOD__, LOG_DEBUG);

        $object = new self($this->db);

        $this->db->begin();

        // Load source object
        $object->fetchCommon($fromID);

        // Reset some properties
        unset($object->id);
        unset($object->fk_user_creat);
        unset($object->import_key);
        unset($object->signature_date);
        unset($object->last_email_sent_date);

        // Clear fields
        if (property_exists($object, 'date_creation')) {
            $object->date_creation = dol_now();
        }
        if (property_exists($object, 'fk_object')) {
            $object->fk_object = $objectID;
        }
        if (property_exists($object, 'status')) {
            $object->status = self::STATUS_REGISTERED;
        }
        if (property_exists($object, 'attendance')) {
            $object->attendance = self::ATTENDANCE_PRESENT;
        }
        if (property_exists($object, 'signature')) {
            $object->signature = '';
        }
        if (property_exists($object, 'signature_url')) {
            $object->signature_url = generate_random_id();
        }

        // Create clone
        $object->context['createfromclone'] = 'createfromclone';
        $result                             = $object->createCommon($user);
        unset($object->context['createfromclone']);

        // End
        if ($result > 0) {
            $this->db->commit();
            return $result;
        } else {
            $this->db->rollback();
            return -1;
        }
    }

    /**
     *  Return a link to the object card (with optionaly the picto)
     *
     *  @param  int     $withpicto              Include picto in link (0 = No picto, 1 = Include picto into link, 2 = Only picto)
     *  @param  string  $option                 On what the link point to ('nolink', ...)
     *  @param  int     $notooltip              1 = Disable tooltip
     *  @param  string  $morecss                Add more css on link
     *  @param  int     $save_lastsearch_value -1 = Auto, 0 = No save of lastsearch_values when clicking, 1 = Save lastsearch_values whenclicking
     *  @param  int     $addLabel               0 = Default, 1 = Add label into string, >1 = Add first chars into string
     *  @return string                          String with URL
     */
    public function getNomUrl(int $withpicto = 0, string $option = '', int $notooltip = 0, string $morecss = '', int $save_lastsearch_value = -1, int $addLabel = 0): string
    {
        global $action, $conf, $hookmanager, $langs;
        if (!empty($conf->dol_no_mouse_hover)) {
            // Force disable tooltips
            $notooltip = 1;
        }

        $result = '';
        $picto  = $this->element_type == 'socpeople' ? 'contact' : 'user';
        if ($this->element_type == 'user') {
            $user = new User($this->db);
            $url  = dol_buildpath('/user/card.php?id=' . $this->element_id, 1);
            $user->fetch($this->element_id);
        } else {
            $contact = new Contact($this->db);
            $url  = dol_buildpath('/contact/card.php?id=' . $this->element_id, 1);
            $contact->fetch($this->element_id);
        }

        $label = img_picto('', $picto) . ' <u>' . $langs->trans(ucfirst($picto)) . '</u>';
        if (isset($this->status)) {
            $label .= ' ' . $this->getLibStatut(5);
        }
        $label .= '<br>';
        $label .= '<b>' . $langs->trans('Name') . ' : </b> ' . $this->firstname . ' ' . $this->lastname;
        if ($this->element_type == 'user') {
            $label .= (!empty($this->gender) ? '<br><b>' . $langs->trans('Gender') . ' : </b> ' . $langs->trans('Gender' . $this->gender) : '');
            $label .= '<br><b>' . $langs->trans('Login') . ' : </b> ' . $user->login;
        }
        $label .= (!empty($this->job) ? '<br><b>' . $langs->trans('PostOrFunction') . ' : </b> ' . $this->job : '');
        $label .= (!empty($this->email) ? '<br><b>' . $langs->trans('Email') . ' : </b> ' . $this->email : '');
        $label .= (!empty($this->phone) ? '<br><b>' . $langs->trans('Phone') . ' : </b> ' . $this->phone : '');
        if ($this->element_type == 'socpeople') {
            $label .= (!empty($contact->address) ? '<br><b>' . $langs->trans('Address') . ' : </b> ' . $contact->address : '');
        } else {
            $label .= '<br><b>' . $langs->trans('Administrator') . ' : </b> ' . ($user->admin > 0 ? $langs->trans('Yes') : $langs->trans('No'));
            $label .= '<br><b>' . $langs->trans('Type') . ' : </b> ' . ($user->employee > 0 ? $langs->trans('InternalUser') : $langs->trans('ExternalUser'));
        }

        if ($option != 'nolink') {
            // Add param to save lastsearch_values or not
            $add_save_lastsearch_values = ($save_lastsearch_value == 1 ? 1 : 0);
            if ($save_lastsearch_value == -1 && preg_match('/list\.php/', $_SERVER['PHP_SELF'])) {
                $add_save_lastsearch_values = 1;
            }
            if ($add_save_lastsearch_values) {
                $url .= '&save_lastsearch_values=1';
            }
        }

        $linkclose = '';
        if (empty($notooltip)) {
            if (!empty($conf->global->MAIN_OPTIMIZEFORTEXTBROWSER)) {
                $label = $langs->trans('Show' . ucfirst($this->element));
                $linkclose .= ' alt="' . dol_escape_htmltag($label, 1) . '"';
            }
            $linkclose .= ' title="' . dol_escape_htmltag($label, 1) . '"';
            $linkclose .= ' class="classfortooltip' . ($morecss ? ' ' . $morecss : '') . '"';
        } else {
            $linkclose = ($morecss ? ' class="' . $morecss . '"' : '');
        }

        if ($option == 'nolink') {
            $linkstart = '<span';
        } else {
            $linkstart = '<a href="' . $url . '"';
        }
        if ($option == 'blank') {
            $linkstart .= 'target=_blank';
        }
        $linkstart .= $linkclose . '>';
        if ($option == 'nolink' || empty($url)) {
            $linkend = '</span>';
        } else {
            $linkend = '</a>';
        }

        $result .= $linkstart;

        if ($withpicto > 0) {
            $result .= img_picto('', $picto) . ' ';
        } else {
            if (!empty($this->gender)) {
                $picto = '<!-- picto photo user --><span class="nopadding userimg' . ($morecss ? ' ' . $morecss : '') . '">' . Form::showphoto('userphoto', $this, 0, 0, 0, 'userphotosmall', 'mini', 0, 1) . '</span>';
                $result .= $picto;
            } else {
                $result .= img_picto('', $picto) . ' ';
            }
        }

        if ($withpicto != 2) {
            $result .= (!empty($this->civility) ? $this->civility . ' ' : '') . $this->lastname . ' ' . $this->firstname;
        }

        $result .= $linkend;

        if ($withpicto != 2) {
            $result .= (($addLabel && property_exists($this, 'label')) ? '<span class="opacitymedium">' . ' - ' . dol_trunc($this->label, ($addLabel > 1 ? $addLabel : 0)) . '</span>' : '');
        }

        $hookmanager->initHooks([$this->element . 'dao']);
        $parameters = ['id' => $this->id, 'getnomurl' => $result];
        $reshook = $hookmanager->executeHooks('getNomUrl', $parameters, $this, $action);
        if ($reshook > 0) {
            $result = $hookmanager->resPrint;
        } else {
            $result .= $hookmanager->resPrint;
        }

        return $result;
    }
}
