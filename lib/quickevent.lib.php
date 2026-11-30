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
 * \file    lib/quickevent.lib.php
 * \ingroup saturne
 * \brief   Library of the quick event of the core cards: a modal traces an event that happened outside Dolibarr (an
 *          email sent from a mailbox, a phone call) without leaving the card, where the "+" of the events block opens
 *          the full form of the agenda on another page
 */

/**
 * Action posted by the quick event modal, handled by the doActions hook before the core actions of the card
 */
const SATURNE_QUICK_EVENT_ACTION = 'add_saturne_quick_event';

/**
 * Return the core cards that offer the quick event.
 *
 * Each card is keyed by its hook context and gives the class of the object it shows, so that the hooks never run on
 * another object, and the parts of the page to read again once an event is added: the events block printed by
 * FormActions::showactions(), plus the message timeline on the ticket card.
 *
 * @return array<string, array{class: string, zones: string[]}> Cards keyed by hook context
 */
function saturne_quick_event_cards(): array
{
    $eventsBlock = '.fiche > .fichecenter > .fichehalfright';

    return [
        'thirdpartycard'   => ['class' => 'Societe', 'zones' => [$eventsBlock]],
        'contactcard'      => ['class' => 'Contact', 'zones' => [$eventsBlock]],
        'propalcard'       => ['class' => 'Propal', 'zones' => [$eventsBlock]],
        'ordercard'        => ['class' => 'Commande', 'zones' => [$eventsBlock]],
        'invoicecard'      => ['class' => 'Facture', 'zones' => [$eventsBlock]],
        'projectcard'      => ['class' => 'Project', 'zones' => [$eventsBlock]],
        'interventioncard' => ['class' => 'Fichinter', 'zones' => [$eventsBlock]],
        'contractcard'     => ['class' => 'Contrat', 'zones' => [$eventsBlock]],
        'ticketcard'       => ['class' => 'Ticket', 'zones' => [$eventsBlock, '.fiche ul.timeline']],
    ];
}

/**
 * Return the context of the quick event card the hook runs on, for the hooks that get no object (addHtmlHeader).
 *
 * @param  array  $parameters Hook metadata (context, etc...)
 * @return string             Hook context of the card, empty on another page
 */
function saturne_quick_event_get_context(array $parameters): string
{
    $cards = saturne_quick_event_cards();
    foreach (explode(':', (string) ($parameters['context'] ?? '')) as $context) {
        if (isset($cards[$context])) {
            return $context;
        }
    }

    return '';
}

/**
 * Return the quick event card the hook runs on, when it shows the object it is meant for.
 *
 * @param  array       $parameters Hook metadata (context, etc...)
 * @param  object|null $object     Object given to the hook
 * @return array{class: string, zones: string[]}|null Card, null on another page or another object
 */
function saturne_quick_event_get_card(array $parameters, $object): ?array
{
    $context = saturne_quick_event_get_context($parameters);
    if ($context === '') {
        return null;
    }

    $card = saturne_quick_event_cards()[$context];

    return $object instanceof $card['class'] ? $card : null;
}

/**
 * Tell whether the user may trace an event on an object from its card.
 *
 * The same right as the "+" of the events block of the core, for an event owned by the user.
 *
 * @param  User   $user   Current user
 * @param  object $object Object shown on the card
 * @return bool           True if the quick event button and modal are shown
 */
function saturne_quick_event_can_add(User $user, $object): bool
{
    return isModEnabled('agenda') && !empty($object->id) && $user->hasRight('agenda', 'myactions', 'create');
}

/**
 * Return the event types offered by the quick event modal.
 *
 * @param  Translate $langs Translation object
 * @return array<string, array{label: string, icon: string}> Types keyed by c_actioncomm code
 */
function saturne_quick_event_get_types(Translate $langs): array
{
    return [
        'AC_EMAIL' => ['label' => $langs->trans('QuickEventTypeEmail'), 'icon' => 'fas fa-envelope'],
        'AC_TEL'   => ['label' => $langs->trans('QuickEventTypeCall'), 'icon' => 'fas fa-phone-alt'],
        'AC_RDV'   => ['label' => $langs->trans('QuickEventTypeMeeting'), 'icon' => 'fas fa-handshake'],
        'AC_OTH'   => ['label' => $langs->trans('QuickEventTypeOther'), 'icon' => 'fas fa-ellipsis-h'],
    ];
}

/**
 * Return how an event is linked to an object, the way the "+" of the events block links it on each card.
 *
 * - A thirdparty: the event is only linked to it (socid), as its events block lists the events by thirdparty.
 * - A contact: its thirdparty, and the contact as a participant, which its events block reads.
 * - A project: the project and its thirdparty, as its events block lists the events by project.
 * - Any other object: the object itself (elementtype, fk_element), its thirdparty and its project. ActionComm::create()
 *   turns the historic element types (facture, commande, contrat) into the ones the events blocks read.
 *
 * @param  object $object Object shown on the card
 * @return array{socid: int, fk_project: int, elementtype: string, fk_element: int, contact_id: int} Links of the event
 */
function saturne_quick_event_get_links($object): array
{
    $links = ['socid' => 0, 'fk_project' => 0, 'elementtype' => '', 'fk_element' => 0, 'contact_id' => 0];
    $id    = (int) $object->id;

    switch ($object->element) {
        case 'societe':
            $links['socid'] = $id;
            break;
        case 'contact':
            $links['socid']      = (int) ($object->socid ?? 0);
            $links['contact_id'] = $id;
            break;
        case 'project':
            $links['socid']      = (int) ($object->socid ?? 0);
            $links['fk_project'] = $id;
            break;
        default:
            $links['socid']       = (int) ($object->socid ?? ($object->fk_soc ?? 0));
            $links['fk_project']  = (int) ($object->fk_project ?? ($object->fk_projet ?? 0));
            $links['elementtype'] = (string) $object->element;
            $links['fk_element']  = $id;
    }

    return $links;
}

/**
 * Trace an event on an object: linked as saturne_quick_event_get_links() says, owned by the current user.
 *
 * A past event is a trace, like the emails Dolibarr records itself: it gets no progress, so that it never shows
 * up in the events to do. A future one, typically a meeting, is an event to do.
 *
 * @param  object    $object      Object the event is about
 * @param  User      $user        Current user, owner of the event
 * @param  Translate $langs       Translation object
 * @param  string    $typeCode    Code of the event type, one of saturne_quick_event_get_types()
 * @param  int       $date        Date of the event, timestamp
 * @param  string    $label       Label of the event
 * @param  string    $description Description of the event, for instance the email that was sent
 * @param  string[]  $errors      Errors, filled when the event is not created
 * @return int                    Id of the event, <0 on error
 */
function saturne_quick_event_add($object, User $user, Translate $langs, string $typeCode, int $date, string $label, string $description, array &$errors): int
{
    $errors = [];
    if (!array_key_exists($typeCode, saturne_quick_event_get_types($langs))) {
        $errors[] = $langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('Type'));
    }
    if ($date <= 0) {
        $errors[] = $langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('Date'));
    }
    if (trim($label) === '') {
        $errors[] = $langs->trans('ErrorFieldRequired', $langs->transnoentitiesnoconv('Label'));
    }
    if (!empty($errors)) {
        return -1;
    }

    require_once DOL_DOCUMENT_ROOT . '/comm/action/class/actioncomm.class.php';

    $links      = saturne_quick_event_get_links($object);
    $actionComm = new ActionComm($object->db);

    $actionComm->type_code    = $typeCode;
    $actionComm->label        = $label;
    $actionComm->note_private = $description;
    $actionComm->datep        = $date;
    $actionComm->datef        = $date;
    $actionComm->percentage   = $date > dol_now() ? 0 : -1;
    $actionComm->userownerid  = $user->id;
    $actionComm->socid        = $links['socid'];
    $actionComm->fk_project   = $links['fk_project'];
    if ($links['elementtype'] !== '') {
        $actionComm->elementtype = $links['elementtype'];
        $actionComm->fk_element  = $links['fk_element'];
    }
    if ($links['contact_id'] > 0) {
        $actionComm->contact_id        = $links['contact_id'];
        // The values create() writes for every participant contact
        $actionComm->socpeopleassigned = [$links['contact_id'] => ['id' => $links['contact_id'], 'mandatory' => 0, 'answer_status' => 0, 'transparency' => 0]];
    }

    $result = $actionComm->create($user);
    if ($result <= 0) {
        // ActionComm reports some errors as translation keys
        $errors = array_map([$langs, 'trans'], array_merge(array_filter([$actionComm->error]), $actionComm->errors));
        if (empty($errors)) {
            $errors[] = $langs->trans('Error');
        }
        return -1;
    }

    return $result;
}
