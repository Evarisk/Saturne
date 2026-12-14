<?php

/* Copyright (C) 2022-2026 EVARISK <technique@evarisk.com>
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

use ActionsSaturne;
use DoliDB;
use PHPUnit\Framework\TestCase;

/**
 * Tests for class/actions_saturne.class.php
 *
 * Saturne hooks the 'all' context: HookManager::initHooks() builds ActionsSaturne in the contexts of every module,
 * with the database handler of their hook manager, which may be null (#2124). Pure stub mode.
 */
class ActionsSaturneTest extends TestCase
{
    /**
     * @var mixed Database handler of the page before the test
     */
    private $pageDb;

    /**
     * Load actions_saturne.class.php once for the entire class.
     */
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../../../class/actions_saturne.class.php';
    }

    /**
     * Keep the database handler of the page.
     */
    protected function setUp(): void
    {
        $this->pageDb = $GLOBALS['db'] ?? null;
    }

    /**
     * Give the database handler of the page back.
     */
    protected function tearDown(): void
    {
        $GLOBALS['db'] = $this->pageDb;
    }

    public function testConstructorKeepsTheDatabaseHandlerOfTheHookManager(): void
    {
        $GLOBALS['db'] = $this->createMock(DoliDB::class);
        $db            = $this->createMock(DoliDB::class);

        $actions = new ActionsSaturne($db);

        $this->assertSame($db, $actions->db);
    }

    public function testConstructorWithoutDatabaseHandlerUsesTheOneOfThePage(): void
    {
        $GLOBALS['db'] = $this->createMock(DoliDB::class);

        $actions = new ActionsSaturne(null);

        $this->assertSame($GLOBALS['db'], $actions->db);
    }

    public function testConstructorWithoutAnyDatabaseHandlerDoesNotEndThePage(): void
    {
        $GLOBALS['db'] = null;

        $actions = new ActionsSaturne(null);

        $this->assertNull($actions->db);
    }
}
