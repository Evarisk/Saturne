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

namespace Saturne\Tests\Unit;

use PHPUnit\Framework\TestCase;
use stdClass;
use Ticket;
use Translate;
use User;

/**
 * Tests for lib/quickevent.lib.php
 *
 * The quick event must be linked the way the "+" of the events block of each core card links an event, or it would
 * not show up in that block.
 */
class QuickEventLibTest extends TestCase
{
    /**
     * Load quickevent.lib.php once for the entire class.
     */
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../../../lib/quickevent.lib.php';
    }

    /**
     * An object of the given element, with the properties the cards fill
     *
     * @param  string               $element    Element of the object
     * @param  array<string, mixed> $properties Other properties
     * @return stdClass                         Object
     */
    private function objectOf(string $element, array $properties = []): stdClass
    {
        $object          = new stdClass();
        $object->id      = 42;
        $object->element = $element;
        foreach ($properties as $name => $value) {
            $object->$name = $value;
        }

        return $object;
    }

    // ─── saturne_quick_event_get_links ────────────────────────────────────────

    public function testThirdpartyEventIsOnlyLinkedToTheThirdparty(): void
    {
        $links = saturne_quick_event_get_links($this->objectOf('societe'));

        $this->assertSame(['socid' => 42, 'fk_project' => 0, 'elementtype' => '', 'fk_element' => 0, 'contact_id' => 0], $links);
    }

    public function testContactEventGetsTheContactAsParticipantAndItsThirdparty(): void
    {
        $links = saturne_quick_event_get_links($this->objectOf('contact', ['socid' => 7]));

        $this->assertSame(['socid' => 7, 'fk_project' => 0, 'elementtype' => '', 'fk_element' => 0, 'contact_id' => 42], $links);
    }

    public function testProjectEventIsLinkedByProjectAndThirdparty(): void
    {
        $links = saturne_quick_event_get_links($this->objectOf('project', ['socid' => 7]));

        $this->assertSame(['socid' => 7, 'fk_project' => 42, 'elementtype' => '', 'fk_element' => 0, 'contact_id' => 0], $links);
    }

    public function testOtherObjectEventIsLinkedToTheObjectItsThirdpartyAndItsProject(): void
    {
        $links = saturne_quick_event_get_links($this->objectOf('propal', ['socid' => 7, 'fk_project' => 3]));

        $this->assertSame(['socid' => 7, 'fk_project' => 3, 'elementtype' => 'propal', 'fk_element' => 42, 'contact_id' => 0], $links);
    }

    public function testThirdpartyFallsBackOnFkSoc(): void
    {
        $links = saturne_quick_event_get_links($this->objectOf('ticket', ['fk_soc' => 9]));

        $this->assertSame(9, $links['socid']);
        $this->assertSame(0, $links['fk_project']);
    }

    // ─── saturne_quick_event_get_context / saturne_quick_event_get_card ──────

    public function testContextIsFoundAmongTheContextsOfThePage(): void
    {
        $this->assertSame('propalcard', saturne_quick_event_get_context(['context' => 'propalcard:globalcard:main']));
        $this->assertSame('', saturne_quick_event_get_context(['context' => 'propallist:main']));
    }

    public function testCardIsOnlyReturnedForTheObjectItShows(): void
    {
        global $db;

        $card = saturne_quick_event_get_card(['context' => 'ticketcard:globalcard'], new Ticket($db));

        $this->assertNotNull($card);
        $this->assertSame('Ticket', $card['class']);
        $this->assertContains('.fiche ul.timeline', $card['zones']);
        $this->assertNull(saturne_quick_event_get_card(['context' => 'ticketcard:globalcard'], new stdClass()));
        $this->assertNull(saturne_quick_event_get_card(['context' => 'ticketlist'], new Ticket($db)));
    }

    // ─── saturne_quick_event_add ──────────────────────────────────────────────

    public function testQuickEventRefusesMissingFieldsBeforeCreatingAnything(): void
    {
        global $conf, $db;

        $errors = [];
        $result = saturne_quick_event_add(new Ticket($db), new User($db), new Translate('', $conf), 'AC_UNKNOWN', 0, '  ', '', $errors);

        $this->assertSame(-1, $result);
        $this->assertCount(3, $errors);
    }
}
