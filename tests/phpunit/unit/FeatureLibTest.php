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
use PHPUnit\Framework\TestCase;
use stdClass;

/**
 * Tests for lib/feature.lib.php: the features of a module, and what is hidden with them
 *
 * The module of the tests is written in a temporary folder: Saturne reads its features from there, as for a real one.
 */
class FeatureLibTest extends TestCase
{
    /**
     * @var string Root of the modules of the tests
     */
    private static $customDir = '';

    /**
     * Write the module declaring the features, once: the engine keeps in memory what it read
     */
    public static function setUpBeforeClass(): void
    {
        if (!defined('MAIN_DB_PREFIX')) {
            define('MAIN_DB_PREFIX', 'llx_');
        }

        self::$customDir = sys_get_temp_dir() . '/saturne_feature_' . getmypid();
        mkdir(self::$customDir . '/featuretest/lib', 0777, true);
        file_put_contents(self::$customDir . '/featuretest/lib/featuretest_features.lib.php', <<<'PHP'
<?php
function featuretest_features(): array
{
    return [
        'sale'    => ['pages' => ['view/sale.php', 'view/sale/', '/saturne/view/saturne_list.php?object_type=sale'], 'essential' => true, 'objects' => ['sale', 'salesline']],
        'mobile'  => ['pages' => ['view/frontend/'], 'requires' => ['sale'], 'shared' => ['admin/app.php']],
        'ticket'  => ['pages' => ['view/ticket.php?mode=mine'], 'dolibarr' => 'ticket', 'shared' => ['admin/app.php'], 'links' => ['public/ticket.php'], 'objects' => ['salesline']],
        'weather' => ['pages' => ['view/weather.php'], 'const' => 'FEATURETEST_WEATHER_ENABLED', 'optIn' => true, 'setupKey' => 'FEATURETEST_WEATHER_KEY'],
    ];
}
PHP
        );

        require_once __DIR__ . '/../../../lib/feature.lib.php';
        require_once __DIR__ . '/../../../lib/linked_object.lib.php';
    }

    /**
     * Remove the module of the tests
     */
    public static function tearDownAfterClass(): void
    {
        unlink(self::$customDir . '/featuretest/lib/featuretest_features.lib.php');
        rmdir(self::$customDir . '/featuretest/lib');
        rmdir(self::$customDir . '/featuretest');
        rmdir(self::$customDir);
    }

    /**
     * An entity having its features, all of them on but the one to ask for
     */
    protected function setUp(): void
    {
        global $conf;

        $conf                          = new Conf();
        $conf->modules                 = ['featuretest' => 'featuretest', 'saturne' => 'saturne', 'ticket' => 'ticket'];
        $conf->file                    = new stdClass();
        $conf->file->dol_document_root = ['main' => self::$customDir];

        $conf->global->FEATURETEST_FEATURES_CHOSEN = 1;
    }

    /**
     * Turn a feature off
     *
     * @param string $key Feature
     */
    private function turnOff(string $key): void
    {
        global $conf;

        $conf->global->{'FEATURETEST_FEATURE_' . strtoupper($key) . '_HIDDEN'} = 1;
    }

    // ─── Declaration ─────────────────────────────────────────────────────────

    public function testModuleWithoutDeclarationHasNoFeature(): void
    {
        $this->assertSame([], saturne_features('saturne'));
        $this->assertSame([], saturne_features('unknown'));
        $this->assertSame([], saturne_features('../featuretest'));
        $this->assertSame(['featuretest'], saturne_feature_modules());
    }

    public function testConstantIsNamedAfterTheModuleAndTheFeature(): void
    {
        $features = saturne_features('featuretest');

        $this->assertSame('FEATURETEST_FEATURE_SALE_HIDDEN', $features['sale']['const']);
        $this->assertSame('FEATURETEST_WEATHER_ENABLED', $features['weather']['const']);
        $this->assertSame('FeaturetestFeatureSale', saturne_feature_label_key('featuretest', 'sale'));
    }

    // ─── State ───────────────────────────────────────────────────────────────

    public function testFeatureFollowsItsSwitchTheOnesItRequiresAndItsDolibarrModule(): void
    {
        global $conf;

        $this->assertTrue(saturne_feature_enabled('featuretest', 'mobile'));
        $this->assertTrue(saturne_feature_enabled('featuretest', 'ticket'));
        $this->assertTrue(saturne_feature_enabled('featuretest', 'noFeature'));

        $this->turnOff('sale');
        unset($conf->modules['ticket']);

        $this->assertFalse(saturne_feature_enabled('featuretest', 'sale'));
        $this->assertFalse(saturne_feature_enabled('featuretest', 'mobile'));
        $this->assertFalse(saturne_feature_enabled('featuretest', 'ticket'));
    }

    public function testFeatureToAskForIsOffUntilItsConstantIsSet(): void
    {
        global $conf;

        $this->assertFalse(saturne_feature_enabled('featuretest', 'weather'));

        $conf->global->FEATURETEST_WEATHER_ENABLED = 1;

        $this->assertTrue(saturne_feature_enabled('featuretest', 'weather'));
    }

    public function testNothingIsOffBeforeTheEntityHasItsFeatures(): void
    {
        global $conf;

        $this->turnOff('sale');
        unset($conf->global->FEATURETEST_FEATURES_CHOSEN);

        $this->assertTrue(saturne_feature_enabled('featuretest', 'sale'));
        $this->assertFalse(saturne_feature_enabled('featuretest', 'weather'));
    }

    // ─── Links ───────────────────────────────────────────────────────────────

    /**
     * @return array<string, array{0: string, 1: bool}> URL, and whether it is still shown with the sales off
     */
    public function urlProvider(): array
    {
        return [
            'page'                       => ['/featuretest/view/sale.php?id=3', false],
            'page of a module in custom' => ['/dolibarr/custom/featuretest/view/sale.php', false],
            'page in a folder'           => ['/custom/featuretest/view/sale/card.php', false],
            'list of Saturne'            => ['/custom/saturne/view/saturne_list.php?mode=x&amp;object_type=sale', false],
            'page of a requiring one'    => ['/featuretest/view/frontend/home.php', false],
            'another list of Saturne'    => ['/custom/saturne/view/saturne_list.php?object_type=other', true],
            'another page'               => ['/featuretest/view/sales.php', true],
            'page of Dolibarr'           => ['/comm/propal/card.php?id=3', true],
            'nothing'                    => ['', true],
        ];
    }

    /**
     * @dataProvider urlProvider
     */
    public function testLinkIsHiddenWithTheFeatureOfItsPage(string $url, bool $isStillShown): void
    {
        $this->assertTrue(saturne_feature_url_visible($url));

        $this->turnOff('sale');

        $this->assertSame($isStillShown, saturne_feature_url_visible($url));
    }

    public function testPageIsToldApartByItsParameters(): void
    {
        $this->turnOff('ticket');

        $this->assertFalse(saturne_feature_url_visible('/featuretest/view/ticket.php?mode=mine', 'featuretest'));
        $this->assertTrue(saturne_feature_url_visible('/featuretest/view/ticket.php?mode=all', 'featuretest'));
        $this->assertTrue(saturne_feature_url_visible('/featuretest/view/ticket.php', 'featuretest'));
    }

    public function testSharedPageIsHiddenWithTheLastFeatureUsingIt(): void
    {
        $this->turnOff('mobile');
        $this->assertTrue(saturne_feature_url_visible('/featuretest/admin/app.php'));

        $this->turnOff('ticket');
        $this->assertFalse(saturne_feature_url_visible('/featuretest/admin/app.php'));
    }

    public function testPublicPageKeepsAnsweringWhileItsLinksAreHidden(): void
    {
        $this->turnOff('ticket');

        $owners = saturne_feature_owners('featuretest', saturne_feature_split_url('/featuretest/public/ticket.php', 'featuretest'));

        $this->assertFalse(saturne_feature_url_visible('/featuretest/public/ticket.php'));
        $this->assertSame([], saturne_feature_hiding('featuretest', $owners['pages'], $owners['shared']));
    }

    public function testTabsOfAFeatureThatIsOffAreRemovedWithTheirKeys(): void
    {
        $head = [3 => ['/featuretest/view/sale.php', 'Sale', 'sale'], 5 => ['/societe/card.php', 'Card', 'card'], 7 => 'separator'];

        $this->assertSame($head, saturne_feature_filter_head($head));

        $this->turnOff('sale');

        $this->assertSame([5, 7], array_keys(saturne_feature_filter_head($head)));
    }

    public function testRecordOfTwoFeaturesIsShownWhileOneIsOn(): void
    {
        $this->turnOff('sale');

        $this->assertFalse(saturne_feature_object_visible('featuretest', 'Sale'));
        $this->assertTrue(saturne_feature_object_visible('featuretest', 'salesline'));
        $this->assertTrue(saturne_feature_object_visible('featuretest', 'other'));
    }

    // ─── Menus ───────────────────────────────────────────────────────────────

    public function testMenuConditionTakesTheRequiredFeatures(): void
    {
        $this->assertSame(' && !getDolGlobalInt(\'FEATURETEST_FEATURE_MOBILE_HIDDEN\') && !getDolGlobalInt(\'FEATURETEST_FEATURE_SALE_HIDDEN\')', saturne_feature_menu_condition('featuretest', '/featuretest/view/frontend/home.php'));
        $this->assertSame(' && getDolGlobalInt(\'FEATURETEST_WEATHER_ENABLED\')', saturne_feature_menu_condition('featuretest', '/featuretest/view/weather.php'));
        $this->assertSame('', saturne_feature_menu_condition('featuretest', '/featuretest/view/weather.php', 'getDolGlobalInt(\'FEATURETEST_WEATHER_ENABLED\')'));
        $this->assertSame('', saturne_feature_menu_condition('featuretest', '/featuretest/index.php'));
    }

    public function testConditionOfAnythingElseIsAskedByFeature(): void
    {
        $this->assertSame(' && !getDolGlobalInt(\'FEATURETEST_FEATURE_MOBILE_HIDDEN\') && !getDolGlobalInt(\'FEATURETEST_FEATURE_SALE_HIDDEN\')', saturne_feature_condition('featuretest', ['mobile']));
        $this->assertSame('', saturne_feature_condition('featuretest', ['unknown']));
        $this->assertSame('', saturne_feature_condition('nomodule', ['mobile']));
    }

    public function testTitleOfTheMenuFollowsItsEntries(): void
    {
        $entry = function (string $url, string $fkMenu = 'fk_mainmenu=featuretest'): array {
            return ['fk_menu' => $fkMenu, 'url' => $url, 'enabled' => 'isModEnabled(\'featuretest\')'];
        };

        $menus = saturne_feature_add_menu_conditions('featuretest', [
            $entry('/featuretest/index.php'),
            $entry(''),
            $entry('/featuretest/view/sale.php'),
            $entry('/featuretest/view/weather.php', 'fk_mainmenu=featuretest,fk_leftmenu=sale'),
            $entry(''),
            $entry('/featuretest/view/sale.php'),
            $entry('/featuretest/index.php'),
            $entry('/featuretest/view/sale.php', 'fk_mainmenu=project'),
        ]);

        $sale    = 'isModEnabled(\'featuretest\') && !getDolGlobalInt(\'FEATURETEST_FEATURE_SALE_HIDDEN\')';
        $weather = 'isModEnabled(\'featuretest\') && getDolGlobalInt(\'FEATURETEST_WEATHER_ENABLED\')';

        $this->assertSame('isModEnabled(\'featuretest\')', $menus[0]['enabled']);
        $this->assertSame('isModEnabled(\'featuretest\') && ((' . $sale . ') || (' . $weather . '))', $menus[1]['enabled']);
        $this->assertSame($sale, $menus[2]['enabled']);
        $this->assertSame($weather, $menus[3]['enabled']);
        $this->assertSame('isModEnabled(\'featuretest\')', $menus[4]['enabled']);
        $this->assertSame($sale, $menus[7]['enabled']);
    }

    public function testObjectsOfAFeatureTurnedOffAreNotOffered(): void
    {
        $linkableObjects = [
            'product' => ['create_url' => 'product/card.php'],
            'sale'    => ['create_url' => 'custom/featuretest/view/sale.php'],
            'line'    => ['create_url' => '', 'list_url' => 'custom/featuretest/view/sale/list.php'],
            'move'    => ['create_url' => ''],
        ];

        $this->assertSame($linkableObjects, saturne_filter_offered_linkable_objects($linkableObjects));

        $this->turnOff('sale');

        $this->assertSame(['product', 'move'], array_keys(saturne_filter_offered_linkable_objects($linkableObjects)));
    }

    // ─── Unused features ─────────────────────────────────────────────────────

    public function testUnusedFeatureHasNoRecordOrMissesItsKey(): void
    {
        global $conf;

        $conf->global->FEATURETEST_WEATHER_ENABLED = 1;

        $this->assertSame(['ticket', 'weather'], saturne_feature_unused('featuretest', ['sale' => 0, 'mobile' => null, 'ticket' => 0, 'weather' => null]));

        $conf->global->FEATURETEST_WEATHER_KEY = 'key';
        $this->turnOff('ticket');

        $this->assertSame([], saturne_feature_unused('featuretest', ['sale' => 0, 'mobile' => null, 'ticket' => 0, 'weather' => null]));
    }

    public function testScheduledJobRunsWhileItsFeatureIsOn(): void
    {
        $this->assertSame('', saturne_feature_job_skipped('featuretest', 'sale'));
    }
}
