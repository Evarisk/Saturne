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
use SaturneReleaseNotes;

/**
 * Tests for class/saturnereleasenotes.class.php
 *
 * The releases of GitHub become the list of the modal: title taken from the heading of the notes, drafts left out,
 * search on every word, case and accents ignored.
 */
class SaturneReleaseNotesTest extends TestCase
{
    /**
     * Load the class once for the entire class.
     */
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../../../class/saturnereleasenotes.class.php';
    }

    /**
     * The heading of a release loses the module and the version, the notes go on without it
     */
    public function testSplitTitleTakesTheHeadingOfTheRelease(): void
    {
        $split = SaturneReleaseNotes::splitTitle("# [DigiQuali] [23.5.0] - Droit de modifier la configuration\n\nDescription", '23.5.0');

        $this->assertSame('Droit de modifier la configuration', $split['title']);
        $this->assertSame('Description', $split['body']);
    }

    /**
     * The oldest releases open on a link to the comparison: no title, the heading still leaves the notes
     */
    public function testSplitTitleDropsTheComparisonLinkOfTheOldReleases(): void
    {
        $split = SaturneReleaseNotes::splitTitle("#### [8.5.0](https://github.com/Evarisk/Digirisk/compare/8.4.0...8.5.0)\n- fix", '8.5.0');

        $this->assertSame('', $split['title']);
        $this->assertSame('- fix', $split['body']);
    }

    /**
     * A section heading opening the notes belongs to them
     */
    public function testSplitTitleKeepsASectionHeading(): void
    {
        $body  = "## Added\n- feature";
        $split = SaturneReleaseNotes::splitTitle($body, '1.0.0');

        $this->assertSame('', $split['title']);
        $this->assertSame($body, $split['body']);
    }

    /**
     * Drafts and items without tag are left out; the name serves as title when the notes have no heading
     */
    public function testNormalizeLeavesOutDraftsAndFallsBackOnTheName(): void
    {
        $releases = SaturneReleaseNotes::normalize([
            ['tag_name' => '2.0.0', 'name' => '2.0.0', 'draft' => true, 'body' => 'draft'],
            ['tag_name' => '1.1.0', 'name' => 'Big update', 'published_at' => '2026-11-27T17:21:11Z', 'html_url' => 'https://github.com/o/r/releases/tag/1.1.0', 'body' => "No heading\r\nhere"],
            ['name' => 'no tag'],
            'not a release',
        ]);

        $this->assertCount(1, $releases);
        $this->assertSame('1.1.0', $releases[0]['tag']);
        $this->assertSame('Big update', $releases[0]['title']);
        $this->assertSame('2026-11-27T17:21:11Z', $releases[0]['date']);
        $this->assertSame("No heading\nhere", $releases[0]['body']);
        $this->assertFalse($releases[0]['prerelease']);
    }

    /**
     * The name loses the module and the version it repeats; a date alone is no title
     */
    public function testTitleFromNameDropsTheModuleAndTheVersion(): void
    {
        $this->assertSame('Introduction aux processus', SaturneReleaseNotes::titleFromName('DigiQuali 21.2.0 - Introduction aux processus', '21.2.0'));
        $this->assertSame('', SaturneReleaseNotes::titleFromName('DigiRisk Release 9.5.0 - 31/08/2022', '9.5.0'));
        $this->assertSame('', SaturneReleaseNotes::titleFromName('9.5.0', '9.5.0'));
        $this->assertSame('', SaturneReleaseNotes::titleFromName('', '9.5.0'));
        $this->assertSame('Big update', SaturneReleaseNotes::titleFromName('Big update', '1.1.0'));
    }

    /**
     * Every word must be found, in the version, the title or the notes, whatever their case and accents
     */
    public function testFilterNeedsEveryWordCaseAndAccentsIgnored(): void
    {
        $releases = [
            ['tag' => '23.5.0', 'title' => 'Réponses mieux contrôlées', 'body' => 'Droit de modifier la configuration'],
            ['tag' => '23.4.0', 'title' => 'Contrôles obligatoires', 'body' => 'Période de contrôle'],
        ];

        $this->assertSame(['23.5.0'], array_column(SaturneReleaseNotes::filter($releases, 'REPONSES configuration'), 'tag'));
        $this->assertSame(['23.5.0', '23.4.0'], array_column(SaturneReleaseNotes::filter($releases, 'controle'), 'tag'));
        $this->assertSame(['23.4.0'], array_column(SaturneReleaseNotes::filter($releases, '23.4'), 'tag'));
        $this->assertSame([], SaturneReleaseNotes::filter($releases, 'controle absent'));
        $this->assertCount(2, SaturneReleaseNotes::filter($releases, '   '));
    }

    /**
     * Only plain names reach the URL of the API
     */
    public function testIsValidNameRefusesAnythingButAPlainName(): void
    {
        $this->assertTrue(SaturneReleaseNotes::isValidName('digiriskdolibarr'));
        $this->assertTrue(SaturneReleaseNotes::isValidName('Evarisk'));
        $this->assertFalse(SaturneReleaseNotes::isValidName('../evil'));
        $this->assertFalse(SaturneReleaseNotes::isValidName('a/b'));
        $this->assertFalse(SaturneReleaseNotes::isValidName(''));
    }

    /**
     * The list is searched by tag
     */
    public function testHasTag(): void
    {
        $releases = [['tag' => '23.5.0'], ['tag' => '23.4.0']];

        $this->assertTrue(SaturneReleaseNotes::hasTag($releases, '23.4.0'));
        $this->assertFalse(SaturneReleaseNotes::hasTag($releases, '23.6.0'));
    }
}
