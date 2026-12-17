<?php

/* Copyright (C) 2021-2025 EVARISK <technique@evarisk.com>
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
 * \file    core/triggers/interface_99_modSaturne_SaturneTriggers.class.php
 * \ingroup saturne
 * \brief   Saturne trigger.
 */

require_once DOL_DOCUMENT_ROOT . '/core/triggers/dolibarrtriggers.class.php';

// Load Saturne librairies.
require_once __DIR__ . '/../../lib/saturne_functions.lib.php';

/**
 *  Class of triggers for Saturne module
 */
class InterfaceSaturneTriggers extends DolibarrTriggers
{
    /**
     * @var DoliDB Database handler
     */
    protected $db;

    /**
     * Constructor
     *
     * @param DoliDB $db Database handler
     */
    public function __construct(DoliDB $db)
    {
        $this->db = $db;

        $this->name        = preg_replace('/^Interface/i', '', get_class($this));
        $this->family      = 'demo';
        $this->description = 'Saturne triggers.';
        $this->version     = '23.18.0';
        $this->picto       = 'saturne_color@saturne';
    }

    /**
     * Trigger name
     *
     * @return string Name of trigger file
     */
    public function getName(): string
    {
        return parent::getName();
    }

    /**
     * Trigger description
     *
     * @return string Description of trigger file
     */
    public function getDesc(): string
    {
        return parent::getDesc();
    }

    /**
     * Function called when a Dolibarr business event is done.
     * All functions "runTrigger" are triggered if file
     * is inside directory core/triggers
     *
     * @param  string       $action Event action code
     * @param  CommonObject $object Object
     * @param  User         $user   Object user
     * @param  Translate    $langs  Object langs
     * @param  Conf         $conf   Object conf
     * @return int                  0 < if KO, 0 if no triggered ran, >0 if OK
     * @throws Exception
     */
    public function runTrigger($action, $object, User $user, Translate $langs, Conf $conf): int
    {
        if (!isModEnabled('saturne')) {
            return 0; // If module is not enabled, we do nothing
        }

        // Every event of the instance comes through here, also those another module sends with an object that is not
        // a CommonObject (ExternalAccess passes its Context on externalAccessInitController): none of them concerns
        // Saturne, and the event prepared below reads an id and element that such an object may lack
        if (!($object instanceof CommonObject)) {
            return 0;
        }

        // A trigger never runs on a module page, so the $moduleNameLowerCase global it would rely on is not set
        $objectModuleName = saturne_get_module_name($object);

        saturne_load_langs([$objectModuleName . '@' . $objectModuleName]);

        // Data and type of action are stored into $object and $action
        dol_syslog("Trigger '" . $this->name . "' for action '$action' launched by " . __FILE__ . '. id=' . $object->id);

        require_once DOL_DOCUMENT_ROOT . '/comm/action/class/actioncomm.class.php';
        $now = dol_now();
        $actioncomm = new ActionComm($this->db);

        $actioncomm->elementtype = $object->element . '@' . $objectModuleName;
        $actioncomm->type_code   = 'AC_OTH_AUTO';
        $actioncomm->code        = 'AC_' . $action;
        $actioncomm->datep       = $now;
        $actioncomm->fk_element  = $object->id;
        $actioncomm->userownerid = $user->id;
        $actioncomm->percentage  = -1;

        // A user who registered an electronic signature and asked for it is signed as soon as the object is validated,
        // instead of being chased for a signature they already agreed to give
        if (preg_match('/_VALIDATE$/', $action) && $object instanceof SaturneObject) {
            require_once __DIR__ . '/../../class/saturnesignature.class.php';

            $autoSignatory = new SaturneSignature($this->db, $objectModuleName, $object->element);
            if ($autoSignatory->autoSignUsers($user, $object->id, $object->element) < 0) {
                setEventMessages($autoSignatory->error, $autoSignatory->errors, 'errors');
            }
        }

        switch ($action) {
            // CERTIFICATE
            case 'SATURNE_CERTIFICATE_CREATE':
                $actioncomm->label = $langs->transnoentities('ObjectCreateTrigger', $langs->transnoentities(ucfirst($object->element)), $object->ref);
                $actioncomm->create($user);
                break;

            case 'SATURNE_CERTIFICATE_MODIFY':
                $actioncomm->label = $langs->transnoentities('ObjectModifyTrigger', $langs->transnoentities(ucfirst($object->element)), $object->ref);
                $actioncomm->create($user);
                break;

            case 'SATURNE_CERTIFICATE_DELETE':
                $actioncomm->label = $langs->transnoentities('ObjectDeleteTrigger', $langs->transnoentities(ucfirst($object->element)), $object->ref);
                $actioncomm->create($user);
                break;

            case 'SATURNE_CERTIFICATE_VALIDATE':
                // A validation trigger runs before the object takes its final ref, kept meanwhile in newref, as in Dolibarr core:
                // the event is labelled with it, not with the (PROVn) one
                $actioncomm->label = $langs->transnoentities('ObjectValidateTrigger', $langs->transnoentities(ucfirst($object->element)), !empty($object->newref) ? $object->newref : $object->ref);
                $actioncomm->create($user);
                break;

            case 'SATURNE_CERTIFICATE_UNVALIDATE':
                $actioncomm->label = $langs->transnoentities('ObjectUnValidateTrigger', $langs->transnoentities(ucfirst($object->element)), $object->ref);
                $actioncomm->create($user);
                break;

            case 'SATURNE_CERTIFICATE_ARCHIVE':
                $actioncomm->label = $langs->transnoentities('ObjectArchivedTrigger', $langs->transnoentities(ucfirst($object->element)), $object->ref);
                $actioncomm->create($user);
                break;

            case 'SATURNE_CERTIFICATE_EXPIRE':
                $actioncomm->label = $langs->transnoentities('ObjectExpiredTrigger', $langs->transnoentities(ucfirst($object->element)), $object->ref);
                $actioncomm->create($user);
                break;

            case 'SATURNE_CERTIFICATE_SENTBYMAIL':
                $actioncomm->label = $langs->transnoentities('ObjectSentByMailTrigger', $langs->transnoentities(ucfirst($object->element)), $object->ref);
                $actioncomm->create($user);
                break;

            // SIGNATURE
            // MEDIA
            case 'SATURNE_MEDIA_LINK':
                // The library of a module gives medias to records of its own and to ones it keeps the
                // medias of (a Dolibarr ticket for Digirisk): the event goes to the agenda of the record,
                // under the module that owns it, or none for a record of Dolibarr itself
                $actioncomm->elementtype = !empty($object->module) ? $object->element . '@' . $object->module : $object->element;
                $langs->loadLangs(['medias@saturne']);
                $actioncomm->label = $langs->transnoentities('MediaLinkedTrigger', implode(', ', $object->context['medias'] ?? []));
                $actioncomm->create($user);
                break;

            case 'SATURNE_SIGNATURE_ADDATTENDANT':
                $actioncomm->elementtype = $object->object_type . '@' . $objectModuleName;
                $actioncomm->label       = $langs->transnoentities('AddAttendantTrigger', $langs->transnoentities($object->role) . ' ' . strtoupper($object->lastname) . ' ' . $object->firstname);
                if ($object->element_type == 'socpeople') {
                    $actioncomm->socpeopleassigned = [$object->element_id => $object->element_id];
                }
                $actioncomm->fk_element = $object->fk_object;
                $actioncomm->create($user);
                break;

            case 'SATURNE_SIGNATURE_SIGN':
                $actioncomm->elementtype = $object->object_type . '@' . $objectModuleName;
                $actioncomm->label       = $langs->transnoentities('SignedTrigger', $langs->transnoentities($object->role) . ' ' . strtoupper($object->lastname) . ' ' . $object->firstname);
                if ($object->element_type == 'socpeople') {
                    $actioncomm->socpeopleassigned = [$object->element_id => $object->element_id];
                }
                $actioncomm->fk_element = $object->fk_object;
                $actioncomm->create($user);
                break;

            case 'SATURNE_SIGNATURE_SIGN_PUBLIC':
                $actioncomm->elementtype = $object->object_type . '@' . $objectModuleName;
                $actioncomm->label       = $langs->transnoentities('SignedTrigger', $langs->transnoentities($object->role) . ' ' . strtoupper($object->lastname) . ' ' . $object->firstname);
                if ($object->element_type == 'socpeople') {
                    $actioncomm->socpeopleassigned = [$object->element_id => $object->element_id];
                }
                $actioncomm->fk_element = $object->fk_object;

                // The client can set HTTP header information (like $_SERVER['HTTP_CLIENT_IP'] ...) to any arbitrary value it wants. As such it's far more reliable to use $_SERVER['REMOTE_ADDR'], as this cannot be set by the user.
                $actioncomm->note_private .= (isset($_SERVER['REMOTE_ADDR']) && !empty($_SERVER['REMOTE_ADDR']) ? $langs->transnoentities('IPAddress') . ' : ' . $_SERVER['REMOTE_ADDR'] . '<br>' : $langs->transnoentities('NoData'));
                $actioncomm->userownerid  = 0;
                $actioncomm->type_code    = 'AC_PUBLIC';
                $actioncomm->create($user);
                break;

            case 'SATURNE_SIGNATURE_PENDING_SIGNATURE':
                $actioncomm->elementtype = $object->object_type . '@' . $objectModuleName;
                $actioncomm->label       = $langs->transnoentities('PendingSignatureTrigger', $langs->transnoentities($object->role) . ' ' . strtoupper($object->lastname) . ' ' . $object->firstname);
                if ($object->element_type == 'socpeople') {
                    $actioncomm->socpeopleassigned = [$object->element_id => $object->element_id];
                    $actioncomm->fk_contact        = $object->element_id;
                } else {
                    // A recipient user is assigned to the event as a recipient contact is: ActionComm stores no
                    // fk_user_action property, that column holds the owner, the user who sent the request, kept first
                    $actioncomm->userassigned = [
                        (int) $actioncomm->userownerid => ['id' => (int) $actioncomm->userownerid, 'transparency' => 0],
                        (int) $object->element_id      => ['id' => (int) $object->element_id, 'transparency' => 0],
                    ];
                }
                $actioncomm->fk_element   = $object->fk_object;
                $actioncomm->email_msgid  = $object->context['email_msgid'] ?? '';
                $actioncomm->email_from   = $object->context['email_from'] ?? '';
                $actioncomm->email_to     = $object->context['email_to'] ?? '';
                $actioncomm->email_subject = $object->context['email_subject'] ?? '';
                $actioncomm->note_private  = $object->context['email_body'] ?? '';
                $actioncomm->create($user);
                break;

            case 'SATURNE_SIGNATURE_ATTENDANCE_DELAY':
                $actioncomm->elementtype = $object->object_type . '@' . $objectModuleName;
                $actioncomm->label       = $langs->transnoentities('AttendanceDelayTrigger', $langs->transnoentities($object->role) . ' ' . strtoupper($object->lastname) . ' ' . $object->firstname);
                if ($object->element_type == 'socpeople') {
                    $actioncomm->socpeopleassigned = [$object->element_id => $object->element_id];
                }
                $actioncomm->fk_element = $object->fk_object;
                $actioncomm->create($user);
                break;

            case 'SATURNE_SIGNATURE_ATTENDANCE_ABSENT':
                $actioncomm->elementtype = $object->object_type . '@' . $objectModuleName;
                $actioncomm->label       = $langs->transnoentities('AttendanceAbsentTrigger', $langs->transnoentities($object->role) . ' ' . strtoupper($object->lastname) . ' ' . $object->firstname);
                if ($object->element_type == 'socpeople') {
                    $actioncomm->socpeopleassigned = [$object->element_id => $object->element_id];
                }
                $actioncomm->fk_element = $object->fk_object;
                $actioncomm->create($user);
                break;

            case 'SATURNE_SIGNATURE_UPDATEATTENDANT':
                $langs->load('companies');

                $actioncomm->elementtype = $object->object_type . '@' . $objectModuleName;
                $actioncomm->label       = $langs->transnoentities('UpdateAttendantTrigger', $langs->transnoentities($object->role) . ' ' . strtoupper($object->lastname) . ' ' . $object->firstname);

                // What the attendant was registered with stays readable after the correction
                $fieldLabels = ['firstname' => 'Firstname', 'lastname' => 'Lastname', 'email' => 'Email', 'phone' => 'Phone'];
                foreach ($object->context['attendant_changes'] ?? [] as $field => $change) {
                    $actioncomm->note_private .= $langs->transnoentities($fieldLabels[$field] ?? $field) . ' : ' . dol_escape_htmltag($change['old']) . ' &rarr; ' . dol_escape_htmltag($change['new']) . '<br>';
                }
                if (!empty($object->context['attendant_origin_updated'])) {
                    $actioncomm->note_private .= $langs->transnoentities($object->element_type == 'socpeople' ? 'UpdateAttendantOriginContactDone' : 'UpdateAttendantOriginUserDone');
                }

                if ($object->element_type == 'socpeople') {
                    $actioncomm->socpeopleassigned = [$object->element_id => $object->element_id];
                }
                $actioncomm->fk_element = $object->fk_object;
                $actioncomm->create($user);
                break;

            case 'SATURNE_SIGNATURE_DELETE':
                $actioncomm->elementtype = $object->object_type . '@' . $objectModuleName;
                $actioncomm->label       = $langs->transnoentities('DeletedTrigger', $langs->transnoentities($object->role) . ' ' . strtoupper($object->lastname) . ' ' . $object->firstname);
                if ($object->element_type == 'socpeople') {
                    $actioncomm->socpeopleassigned = [$object->element_id => $object->element_id];
                }
                $actioncomm->fk_element = $object->fk_object;
                $actioncomm->create($user);
                break;
        }
        return 0;
    }
}
