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

use Conf;
use DoliDB;
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Tests for lib/ecosystem.lib.php: the modules of the ecosystem pages, their state on the installation, and the texts of
 * the contribution page
 *
 * The modules of the tests are written in a temporary folder: Saturne reads their descriptor from there, as for real ones.
 */
class EcosystemLibTest extends TestCase
{
    /**
     * @var string Root of the modules of the tests
     */
    private static $customDir = '';

    /**
     * @var DoliDB Database handler given to the descriptors, which do not read it
     */
    private $db;

    /**
     * Write the modules read by the tests: a former name and a new one, a broken one
     */
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../../../lib/ecosystem.lib.php';

        self::$customDir = sys_get_temp_dir() . '/saturne_ecosystem_' . getmypid();
        self::writeDescriptor('ecoformer', 'modEcoFormer', "public \$version = '1.0.0'; public \$config_page_url = ['setup.php@ecoformer'];");
        self::writeDescriptor('econew', 'modEcoNew', "public \$version = '2.0.0'; public \$config_page_url = 'config.php';");
        self::writeDescriptor('ecobroken', 'modEcoBroken', 'this is not PHP');
    }

    /**
     * Remove the modules of the tests
     */
    public static function tearDownAfterClass(): void
    {
        foreach (glob(self::$customDir . '/*/core/modules/*.php') ?: [] as $descriptor) {
            unlink($descriptor);
            rmdir(dirname($descriptor));
            rmdir(dirname($descriptor, 2));
            rmdir(dirname($descriptor, 3));
        }
        rmdir(self::$customDir);
    }

    protected function setUp(): void
    {
        global $conf, $db;

        $conf                          = new Conf();
        $conf->file                    = new stdClass();
        $conf->file->dol_document_root = [self::$customDir];

        $this->db = $db;
    }

    /**
     * Write the descriptor of a module of the tests
     *
     * @param string $directory Directory of the module
     * @param string $className Class of its descriptor
     * @param string $body      Body of the class
     */
    private static function writeDescriptor(string $directory, string $className, string $body): void
    {
        mkdir(self::$customDir . '/' . $directory . '/core/modules', 0777, true);
        file_put_contents(self::$customDir . '/' . $directory . '/core/modules/' . $className . '.class.php', '<?php class ' . $className . ' { ' . $body . ' }');
    }

    /**
     * Keys of a language file of Saturne
     *
     * @param  string             $language Language
     * @return array<string, int>
     */
    private static function languageKeys(string $language): array
    {
        preg_match_all('/^(\w+)\s*=\s*\S/m', (string) file_get_contents(__DIR__ . '/../../../langs/' . $language . '/saturne.lang'), $matches);

        return array_flip($matches[1]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function languages(): array
    {
        return ['French' => ['fr_FR'], 'English' => ['en_US'], 'German' => ['de_DE']];
    }

    // ─── saturne_ecosystem_editors ────────────────────────────────────────────

    public function testEveryEditorHasALogoShippedWithSaturne(): void
    {
        foreach (saturne_ecosystem_editors() as $key => $editor) {
            $this->assertFileExists(__DIR__ . '/../../../img/' . $editor['logo'], $key);
            $this->assertStringStartsWith('https://', $editor['website'], $key);
        }
    }

    public function testEveryModuleHasALogoShippedWithSaturneOrAnIcon(): void
    {
        foreach (saturne_ecosystem_editors() as $editor) {
            foreach ($editor['modules'] as $key => $module) {
                if (isset($module['logo'])) {
                    $this->assertFileExists(__DIR__ . '/../../../img/' . $module['logo'], $key);
                } else {
                    $this->assertNotEmpty($module['icon'] ?? '', $key);
                }
            }
        }
    }

    /**
     * @dataProvider languages
     */
    public function testEveryModuleSaysWhatItIsFor(string $language): void
    {
        $keys = self::languageKeys($language);
        foreach (saturne_ecosystem_editors() as $editor) {
            foreach ($editor['modules'] as $module) {
                $this->assertArrayHasKey('SaturneEcosystem' . substr((string) reset($module['descriptors']), 3), $keys);
            }
        }
    }

    // ─── saturne_contributing_guide ───────────────────────────────────────────

    /**
     * @dataProvider languages
     */
    public function testEveryTextOfTheGuideIsTranslated(string $language): void
    {
        $keys  = self::languageKeys($language);
        $guide = saturne_contributing_guide();
        array_walk_recursive($guide, function ($value) use ($keys) {
            if (strpos((string) $value, 'SaturneContributing') === 0) {
                $this->assertArrayHasKey($value, $keys);
            }
        });
    }

    public function testEveryBlockOfTheGuideExists(): void
    {
        foreach (saturne_contributing_guide()['blocks'] as $block) {
            $this->assertFileExists(__DIR__ . '/../../../' . $block['path']);
        }
    }

    // ─── saturne_ecosystem_setup_path ─────────────────────────────────────────

    public function testSetupPathReadsEveryFormOfTheDescriptor(): void
    {
        $this->assertSame('/digiquali/admin/setup.php', saturne_ecosystem_setup_path(['setup.php@digiquali'], 'digiquali'));
        $this->assertSame('/ezcompta/admin/setup.php', saturne_ecosystem_setup_path('setup.php@ezcompta', 'ezcompta'));
        $this->assertSame('/mymodule/admin/contract.php', saturne_ecosystem_setup_path(['contract.php'], 'mymodule'));
        $this->assertSame('', saturne_ecosystem_setup_path([], 'mymodule'));
        $this->assertSame('', saturne_ecosystem_setup_path('', 'mymodule'));
    }

    // ─── saturne_ecosystem_module_state ───────────────────────────────────────

    public function testStateOfAModuleNotInstalled(): void
    {
        $state = saturne_ecosystem_module_state($this->db, ['descriptors' => ['ecoabsent' => 'modEcoAbsent']]);

        $this->assertFalse($state['installed']);
        $this->assertFalse($state['enabled']);
        $this->assertSame('', $state['version']);
    }

    public function testStateReadsTheVersionInTheModule(): void
    {
        $state = saturne_ecosystem_module_state($this->db, ['descriptors' => ['ecoformer' => 'modEcoFormer']]);

        $this->assertTrue($state['installed']);
        $this->assertFalse($state['enabled']);
        $this->assertSame('1.0.0', $state['version']);
        $this->assertStringEndsWith('/ecoformer/admin/setup.php', $state['setupUrl']);
    }

    public function testStateKeepsTheFormerNameWhileItIsTheOneEnabled(): void
    {
        global $conf;

        $module = ['descriptors' => ['econew' => 'modEcoNew', 'ecoformer' => 'modEcoFormer']];
        $this->assertSame('2.0.0', saturne_ecosystem_module_state($this->db, $module)['version']);

        $conf->modules = ['ecoformer' => 'ecoformer'];
        $state         = saturne_ecosystem_module_state($this->db, $module);
        $this->assertTrue($state['enabled']);
        $this->assertSame('1.0.0', $state['version']);
        $this->assertSame('modEcoFormer', $state['className']);
    }

    public function testStateOfABrokenModuleHasNoVersion(): void
    {
        $state = saturne_ecosystem_module_state($this->db, ['descriptors' => ['ecobroken' => 'modEcoBroken']]);

        $this->assertTrue($state['installed']);
        $this->assertSame('', $state['version']);
        $this->assertSame('', $state['setupUrl']);
    }
}
