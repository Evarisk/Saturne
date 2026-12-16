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
use Translate;

/**
 * Tests for the statement rewriting of lib/entity_transfer.lib.php
 *
 * Those functions read the SQL of a dump: a value holding a comma, a parenthesis or an
 * escaped quote must survive the rewriting untouched.
 */
class EntityTransferLibTest extends TestCase
{
    /**
     * @var string Base directory of the fake install built by a test
     */
    private $installDir = '';

    /**
     * Load entity_transfer.lib.php once for the entire class.
     */
    public static function setUpBeforeClass(): void
    {
        // The WHERE templates and the statements name their tables with the prefix of the install
        if (!defined('MAIN_DB_PREFIX')) {
            define('MAIN_DB_PREFIX', 'llx_');
        }

        require_once __DIR__ . '/../../../lib/entity_transfer.lib.php';
    }

    // ─── saturne_entity_transfer_split_values ─────────────────────────────────

    public function testSplitValuesReadsEveryTuple(): void
    {
        $tuples = saturne_entity_transfer_split_values("('1', 'a'), ('2', 'b')");

        $this->assertCount(2, $tuples);
        $this->assertSame(["'1'", "'a'"], $tuples[0]);
        $this->assertSame(["'2'", "'b'"], $tuples[1]);
    }

    public function testSplitValuesKeepsCommasInsideStrings(): void
    {
        $tuples = saturne_entity_transfer_split_values("('1', 'Dupont, Jean'), ('2', 'x')");

        $this->assertSame(["'1'", "'Dupont, Jean'"], $tuples[0]);
        $this->assertSame(["'2'", "'x'"], $tuples[1]);
    }

    public function testSplitValuesKeepsParenthesesInsideStrings(): void
    {
        $tuples = saturne_entity_transfer_split_values("('Atelier (nord)', NULL)");

        $this->assertSame(["'Atelier (nord)'", 'NULL'], $tuples[0]);
    }

    public function testSplitValuesKeepsEscapedQuotes(): void
    {
        $tuples = saturne_entity_transfer_split_values("('L\\'atelier', 'b')");

        $this->assertSame(["'L\\'atelier'", "'b'"], $tuples[0]);
    }

    // ─── saturne_entity_transfer_drop_unknown_columns ─────────────────────────

    public function testDropUnknownColumnsRemovesTheColumnAndItsValues(): void
    {
        $statement = "INSERT INTO llx_societe (`rowid`, `nom`, `ref_int`) VALUES ('1', 'ACME', 'x'), ('2', 'Globex', NULL)";
        $rewritten = saturne_entity_transfer_drop_unknown_columns($statement, ['rowid', 'nom']);

        $this->assertSame("INSERT INTO llx_societe (`rowid`, `nom`) VALUES ('1', 'ACME'), ('2', 'Globex')", $rewritten);
    }

    public function testDropUnknownColumnsLeavesAKnownStatementAlone(): void
    {
        $statement = "INSERT INTO llx_societe (`rowid`, `nom`) VALUES ('1', 'ACME')";

        $this->assertSame($statement, saturne_entity_transfer_drop_unknown_columns($statement, ['rowid', 'nom', 'tms']));
    }

    public function testDropUnknownColumnsKeepsValuesHoldingSeparators(): void
    {
        $statement = "INSERT INTO llx_societe (`nom`, `note`, `ref_int`) VALUES ('Dupont, Jean', 'Atelier (nord)', 'x')";
        $rewritten = saturne_entity_transfer_drop_unknown_columns($statement, ['nom', 'note']);

        $this->assertSame("INSERT INTO llx_societe (`nom`, `note`) VALUES ('Dupont, Jean', 'Atelier (nord)')", $rewritten);
    }

    public function testDropUnknownColumnsHandlesReplaceAndIgnore(): void
    {
        $replace = saturne_entity_transfer_drop_unknown_columns("REPLACE INTO llx_c_x (`rowid`, `dead`) VALUES ('1', '2')", ['rowid']);
        $ignore  = saturne_entity_transfer_drop_unknown_columns("INSERT IGNORE INTO llx_c_x (`rowid`, `dead`) VALUES ('1', '2')", ['rowid']);

        $this->assertSame("REPLACE INTO llx_c_x (`rowid`) VALUES ('1')", $replace);
        $this->assertSame("INSERT IGNORE INTO llx_c_x (`rowid`) VALUES ('1')", $ignore);
    }

    public function testDropUnknownColumnsLeavesAStatementWithNoKnownColumnAlone(): void
    {
        $statement = "INSERT INTO llx_societe (`dead_one`, `dead_two`) VALUES ('1', '2')";

        $this->assertSame($statement, saturne_entity_transfer_drop_unknown_columns($statement, ['rowid']));
    }

    public function testDropUnknownColumnsLeavesWhatItDoesNotUnderstandAlone(): void
    {
        $statement = 'DELETE FROM llx_societe WHERE entity IN (1)';

        $this->assertSame($statement, saturne_entity_transfer_drop_unknown_columns($statement, ['rowid']));
    }

    // ─── saturne_entity_transfer_path_map / relocate_path ────────────────────

    /**
     * Translations of an entity 22 of a Linux server imported as entity 1 of a Windows one.
     *
     * @return array<string,array<string,string>>
     */
    private function entity22Map(): array
    {
        $source = ['entities' => [22], 'data_root' => '/srv/source/documents', 'document_root' => '/srv/source/htdocs'];

        return saturne_entity_transfer_path_map($source, 1, 'C:/wamp64/www/dolibarr/documents', 'C:/wamp64/www/dolibarr/htdocs');
    }

    public function testRelocateDropsTheEntityDirectoryOfAnEcmFilepath(): void
    {
        $map = $this->entity22Map();

        $this->assertSame('ecm/digiriskdolibarr/riskassessmentdocument', saturne_entity_transfer_relocate_path('22/ecm/digiriskdolibarr/riskassessmentdocument', $map['leading'], true));
        $this->assertSame('digiriskdolibarr/x/DU.odt', saturne_entity_transfer_relocate_path('22/digiriskdolibarr/x/DU.odt', $map['leading'], true));
    }

    public function testRelocateLeavesAnotherEntityAlone(): void
    {
        $map = $this->entity22Map();

        $this->assertSame('220/ecm/x', saturne_entity_transfer_relocate_path('220/ecm/x', $map['leading'], true));
        $this->assertSame('ecm/22/x', saturne_entity_transfer_relocate_path('ecm/22/x', $map['leading'], true));
        $this->assertSame('DOL_DATA_ROOT/220/ecm/x', saturne_entity_transfer_relocate_path('DOL_DATA_ROOT/220/ecm/x', $map['anywhere']));
    }

    public function testRelocateRewritesTheConstantOfACustomTemplate(): void
    {
        $map = $this->entity22Map();

        $this->assertSame('DOL_DATA_ROOT/ecm/digiriskdolibarr/riskassessmentdocument/', saturne_entity_transfer_relocate_path('DOL_DATA_ROOT/22/ecm/digiriskdolibarr/riskassessmentdocument/', $map['anywhere']));
        $this->assertSame('DOL_DATA_ROOT/doctemplates/products', saturne_entity_transfer_relocate_path('DOL_DATA_ROOT/doctemplates/products', $map['anywhere']));
    }

    public function testRelocateRewritesTheAbsolutePathOfAModelPdf(): void
    {
        $map = $this->entity22Map();

        $this->assertSame(
            'riskassessmentdocument_odt:C:/wamp64/www/dolibarr/documents/ecm/digiriskdolibarr/riskassessmentdocument/template.odt',
            saturne_entity_transfer_relocate_path('riskassessmentdocument_odt:/srv/source/documents/22/ecm/digiriskdolibarr/riskassessmentdocument/template.odt', $map['anywhere'])
        );
        $this->assertSame(
            'workunitdocument_odt:C:/wamp64/www/dolibarr/htdocs/custom/digiriskdolibarr/documents/doctemplates/workunitdocument/template.odt',
            saturne_entity_transfer_relocate_path('workunitdocument_odt:/srv/source/htdocs/custom/digiriskdolibarr/documents/doctemplates/workunitdocument/template.odt', $map['anywhere'])
        );
    }

    public function testRelocateMatchesARootAsAWholeDirectory(): void
    {
        $map = $this->entity22Map();

        $this->assertSame('/srv/source/documents2/x', saturne_entity_transfer_relocate_path('/srv/source/documents2/x', $map['anywhere']));
    }

    public function testPathMapKeepsTheEntityDirectoryOfATargetEntity(): void
    {
        $map = saturne_entity_transfer_path_map(['entities' => [22]], 3, '/t/documents', '/t/htdocs');

        $this->assertSame('3/ecm/x', saturne_entity_transfer_relocate_path('22/ecm/x', $map['leading'], true));
        $this->assertSame('DOL_DATA_ROOT/3/ecm/x', saturne_entity_transfer_relocate_path('DOL_DATA_ROOT/22/ecm/x', $map['anywhere']));
    }

    public function testPathMapOfTheFirstEntityOnlyMovesTheRoots(): void
    {
        $map = saturne_entity_transfer_path_map(['entities' => [1], 'data_root' => '/s/documents'], 1, '/t/documents', '/t/htdocs');

        $this->assertSame([], $map['leading']);
        $this->assertSame(['/s/documents' => '/t/documents'], $map['anywhere']);
    }

    public function testPathMapIsEmptyOnTheSameInstallAndEntity(): void
    {
        $map = saturne_entity_transfer_path_map(['entities' => [2], 'data_root' => '/d', 'document_root' => '/h'], 2, '/d', '/h');

        $this->assertSame(['anywhere' => [], 'leading' => []], $map);
    }

    // ─── saturne_entity_transfer_guess_roots ──────────────────────────────────

    public function testGuessRootsReadsTheModelPdfOfTheDocuments(): void
    {
        $roots = saturne_entity_transfer_guess_roots([
            'riskassessmentdocument_odt',
            'workunitdocument_odt:/home/client/public_html/custom/digiriskdolibarr/documents/doctemplates/workunitdocument/template.odt',
            'riskassessmentdocument_odt:/home/client/documents/22/ecm/digiriskdolibarr/riskassessmentdocument/template.odt'
        ], 22);

        $this->assertSame(['data_root' => '/home/client/documents', 'document_root' => '/home/client/public_html'], $roots);
    }

    public function testGuessRootsReadsAWindowsPath(): void
    {
        $roots = saturne_entity_transfer_guess_roots(['x_odt:C:/wamp64/www/dolibarr/documents/5/ecm/y/template.odt'], 5);

        $this->assertSame('C:/wamp64/www/dolibarr/documents', $roots['data_root']);
    }

    // ─── saturne_entity_transfer_upload_limit (#2156) ─────────────────────────

    /**
     * @return array<string, array{array<string, int|string>, string}>
     */
    public static function uploadLimitProvider(): array
    {
        $dolibarr = 'EntityImportDolibarrLimit';

        return [
            'Dolibarr is the lowest'       => [['max' => '2048', 'maxmin' => '2048', 'maxphptoshow' => 131072, 'maxphptoshowparam' => 'upload_max_filesize'], $dolibarr],
            'PHP is the lowest'            => [['max' => '20000', 'maxmin' => 2048, 'maxphptoshow' => 2048, 'maxphptoshowparam' => 'upload_max_filesize'], 'EntityImportPhpLimit:upload_max_filesize'],
            'post_max_size is the lowest'  => [['max' => '20000', 'maxmin' => 1024, 'maxphptoshow' => 1024, 'maxphptoshowparam' => 'post_max_size'], 'EntityImportPhpLimit:post_max_size'],
            'both stand at the same size'  => [['max' => '2048', 'maxmin' => '2048', 'maxphptoshow' => 2048, 'maxphptoshowparam' => 'upload_max_filesize'], $dolibarr . ' + EntityImportPhpLimit:upload_max_filesize'],
            'no limit in PHP'              => [['max' => '2048', 'maxmin' => '2048', 'maxphptoshow' => '', 'maxphptoshowparam' => ''], $dolibarr],
            'upload_max_filesize no limit' => [['max' => '20000', 'maxmin' => 8192, 'maxphptoshow' => '', 'maxphptoshowparam' => ''], 'EntityImportPhpLimit:post_max_size'],
        ];
    }

    /**
     * @dataProvider uploadLimitProvider
     *
     * @param array<string, int|string> $maxFileSize Result of getMaxFileSizeArray()
     * @param string                    $expected    Settings to name
     */
    public function testUploadLimitNamesTheSettingThatBlocks(array $maxFileSize, string $expected): void
    {
        global $conf;

        // The stub of the bootstrap returns the key alone, the name of the PHP setting is needed here
        $langs = new class ('', $conf) extends Translate {
            /**
             * @param mixed $key
             * @param mixed ...$args
             */
            public function transnoentities($key, ...$args): string
            {
                return implode(':', array_merge([$key], $args));
            }
        };

        $this->assertSame($expected, saturne_entity_transfer_upload_limit($maxFileSize, $langs));
    }

    // ─── saturne_entity_transfer_is_external_module ───────────────────────────

    public function testIsExternalModuleFindsAModuleOfEveryAlternativeRoot(): void
    {
        $this->buildInstall();

        $this->assertTrue(saturne_entity_transfer_is_external_module('digiriskdolibarr'));
        $this->assertTrue(saturne_entity_transfer_is_external_module('dolimeet'));
    }

    public function testIsExternalModuleLeavesTheCoreModulesOut(): void
    {
        $this->buildInstall();

        $this->assertFalse(saturne_entity_transfer_is_external_module('user'));
        $this->assertFalse(saturne_entity_transfer_is_external_module('unknown'));
        $this->assertFalse(saturne_entity_transfer_is_external_module(''));
    }

    // ─── Tables that used to stay behind (#2049) ──────────────────────────────

    public function testRightsAndDocumentModelsAreNoLongerExcluded(): void
    {
        $excluded = saturne_entity_transfer_excluded_tables();

        $this->assertNotContains('user_rights', $excluded);
        $this->assertNotContains('usergroup_rights', $excluded);
        $this->assertNotContains('document_model', $excluded);
        $this->assertContains('rights_def', $excluded);
    }

    public function testCoreScopeTakesContactsTimeAndRightsAlong(): void
    {
        $patterns = saturne_entity_transfer_core_patterns();

        foreach (saturne_entity_transfer_resolved_tables() as $table) {
            $this->assertContains($table, $patterns);
        }
    }

    public function testConstantsAreWrittenWithoutTheirRowidAndPurgedByName(): void
    {
        $options = saturne_entity_transfer_table_options('const');

        $this->assertSame(['rowid'], $options['drop_columns']);
        $this->assertSame('names', $options['purge']);
    }

    public function testDocumentModelsAreAddedNextToThoseOfTheTarget(): void
    {
        $options = saturne_entity_transfer_table_options('document_model');

        $this->assertSame('INSERT IGNORE INTO', $options['verb']);
        $this->assertSame('none', $options['purge']);
        $this->assertSame([], saturne_entity_transfer_table_options('societe'));
    }

    public function testStockMovementsFollowTheirWarehouse(): void
    {
        $schema = [
            'entrepot'        => ['rowid' => 'int(11)', 'entity' => 'int(11)'],
            'stock_mouvement' => ['rowid' => 'int(11)', 'fk_product' => 'int(11)', 'fk_entrepot' => 'int(11)']
        ];

        $child = saturne_entity_transfer_child_where('stock_mouvement', $schema);

        $this->assertSame('fk_entrepot IN (SELECT rowid FROM llx_entrepot WHERE entity IN ({{ENTITIES}}))', $child['where']);
    }

    public function testRightsFollowTheExportedUsersOnly(): void
    {
        $schema = [
            'user'        => ['rowid' => 'int(11)', 'entity' => 'int(11)'],
            'usergroup'   => ['rowid' => 'int(11)', 'entity' => 'int(11)'],
            'rights_def'  => ['id' => 'int(11)', 'entity' => 'int(11)'],
            'user_rights' => ['rowid' => 'int(11)', 'entity' => 'int(11)', 'fk_user' => 'int(11)', 'fk_id' => 'int(11)']
        ];

        $where = saturne_entity_transfer_rights_where('user_rights', $schema, ['user']);

        $this->assertStringContainsString('fk_user IN (SELECT rowid FROM llx_user WHERE entity IN ({{ENTITIES}}))', $where);
        $this->assertStringContainsString('fk_id IN (SELECT id FROM llx_rights_def WHERE entity IN ({{ENTITIES}}))', $where);
        $this->assertNull(saturne_entity_transfer_rights_where('usergroup_rights', $schema, ['user']));
    }

    public function testResolvedSelectFiltersTheTableBeforeTheJoin(): void
    {
        $sql = saturne_entity_transfer_resolved_select('usergroup_rights', 'entity IN (10)');

        $this->assertStringContainsString('FROM (SELECT * FROM llx_usergroup_rights WHERE entity IN (10)) AS t', $sql);
        $this->assertStringContainsString('d.id = t.fk_id AND d.entity = t.entity', $sql);
        $this->assertStringEndsWith('ORDER BY t.rowid', $sql);
    }

    public function testAContactFindsItsTypeByCodeOnTheTarget(): void
    {
        $row = ['datecreate' => '2024-12-18 10:00:00', 'statut' => '4', 'element_id' => '13', 'fk_socpeople' => '20',
            'element' => 'project', 'source' => 'internal', 'code' => 'PROJECTCONTRIBUTOR'];

        $statement = saturne_entity_transfer_resolved_statement('element_contact', $row, 1, $this->quote());

        $this->assertSame(
            'INSERT IGNORE INTO llx_element_contact (`datecreate`, `statut`, `element_id`, `fk_c_type_contact`, `fk_socpeople`)'
            . " SELECT '2024-12-18 10:00:00', 4, 13, rowid, 20 FROM llx_c_type_contact"
            . " WHERE element = 'project' AND source = 'internal' AND code = 'PROJECTCONTRIBUTOR'",
            $statement
        );
    }

    public function testARightFindsItsDefinitionInTheTargetEntity(): void
    {
        $row = ['owner' => '41', 'module' => 'digiriskdolibarr', 'perms' => 'risk', 'subperms' => null];

        $statement = saturne_entity_transfer_resolved_statement('usergroup_rights', $row, 1, $this->quote());

        $this->assertSame(
            'INSERT IGNORE INTO llx_usergroup_rights (`entity`, `fk_usergroup`, `fk_id`) SELECT 1, 41, id FROM llx_rights_def'
            . " WHERE entity = 1 AND module = 'digiriskdolibarr' AND perms = 'risk' AND COALESCE(subperms, '') = ''",
            $statement
        );
    }

    public function testResolvedStatementsSurviveThePrefixRewriting(): void
    {
        $row = ['owner' => '7', 'module' => 'user', 'perms' => 'user', 'subperms' => 'lire'];

        $statement = saturne_entity_transfer_resolved_statement('user_rights', $row, 1, $this->quote());

        $this->assertStringContainsString('INTO llx_user_rights', $statement);
        $this->assertSame($statement, saturne_entity_transfer_drop_unknown_columns($statement, ['entity']));
    }

    public function testNamesConditionNeverMatchesWithoutNames(): void
    {
        $this->assertSame('1 = 0', saturne_entity_transfer_names_condition('name', [], $this->quote()));
        $this->assertSame("(name IN ('A', 'B'))", saturne_entity_transfer_names_condition('name', ['A', 'B', 'A'], $this->quote()));
    }

    // ─── Paging of the export (#2051) ─────────────────────────────────────────

    public function testPageShrinksWithTheLargestColumnType(): void
    {
        $this->assertSame(2000, saturne_entity_transfer_page_size(['rowid' => 'int(11)', 'label' => 'varchar(255)']));
        $this->assertSame(500, saturne_entity_transfer_page_size(['rowid' => 'int(11)', 'note' => 'text']));
        $this->assertSame(100, saturne_entity_transfer_page_size(['rowid' => 'int(11)', 'note' => 'text', 'signature' => 'longtext']));
        $this->assertSame(100, saturne_entity_transfer_page_size(['rowid' => 'int(11)', 'content' => 'MEDIUMBLOB']));
    }

    public function testFirstPageStartsAtTheBeginningOfTheKey(): void
    {
        $sql = saturne_entity_transfer_page_sql('llx_const', ['name', 'value', 'rowid'], 'entity IN (10)', 'rowid', null, 100);

        $this->assertSame('SELECT `name`, `value`, `rowid` FROM llx_const WHERE entity IN (10) ORDER BY rowid LIMIT 100', $sql);
    }

    public function testNextPageStartsAfterTheLastKeyWithoutOffset(): void
    {
        $sql = saturne_entity_transfer_page_sql('llx_element_time', ['rowid'], "elementtype = 'task' OR elementtype = 'ticket'", 'rowid', "'4242'", 500);

        $this->assertSame("SELECT `rowid` FROM llx_element_time WHERE (elementtype = 'task' OR elementtype = 'ticket') AND rowid > '4242' ORDER BY rowid LIMIT 500", $sql);
        $this->assertStringNotContainsString('OFFSET', $sql);
    }

    public function testTableWithoutPrimaryKeyIsReadInOneGo(): void
    {
        $sql = saturne_entity_transfer_page_sql('llx_categorie_project', ['fk_categorie', 'fk_project'], 'fk_project IN (1)', '', null, 2000);

        $this->assertSame('SELECT `fk_categorie`, `fk_project` FROM llx_categorie_project WHERE fk_project IN (1)', $sql);
    }

    /**
     * Quote a value as the export does, without a database handler.
     *
     * @return callable Turns a value into an SQL literal
     */
    private function quote(): callable
    {
        return function ($value) {
            return ($value === null ? 'NULL' : "'" . addslashes((string) $value) . "'");
        };
    }

    /**
     * Remove the fake install of a test and forget its roots.
     */
    protected function tearDown(): void
    {
        global $conf;

        $conf->file = null;

        if ($this->installDir !== '') {
            $this->removeDir($this->installDir);
            $this->installDir = '';
        }
    }

    /**
     * Build an install whose main root holds a core module and whose two alternative roots
     * hold a module each, and declare its roots as Dolibarr does in $conf->file.
     */
    private function buildInstall(): void
    {
        global $conf;

        $this->installDir = sys_get_temp_dir() . '/saturne-entity-transfer-' . uniqid();
        foreach (['htdocs/user', 'htdocs/custom/digiriskdolibarr', 'htdocs/custom2/dolimeet'] as $dir) {
            mkdir($this->installDir . '/' . $dir, 0777, true);
        }

        $conf->file = new \stdClass();
        $conf->file->dol_document_root = [
            'main' => $this->installDir . '/htdocs',
            'alt0' => $this->installDir . '/htdocs/custom',
            'alt1' => $this->installDir . '/htdocs/custom2',
        ];
    }

    /**
     * Remove a directory tree made of directories only.
     *
     * @param string $dir Directory to remove
     */
    private function removeDir(string $dir): void
    {
        foreach (array_diff((array) scandir($dir), ['.', '..']) as $entry) {
            $this->removeDir($dir . '/' . $entry);
        }
        rmdir($dir);
    }
}
