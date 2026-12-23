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

use PHPUnit\Framework\TestCase;

/**
 * Tests for pure utility functions in lib/saturne_functions.lib.php.
 *
 * NOTE: saturne_functions.lib.php requires Dolibarr core class files via
 * DOL_DOCUMENT_ROOT. In CI, set up a Dolibarr checkout and export
 * DOL_DOCUMENT_ROOT to its htdocs/ directory before running these tests.
 * The tested functions themselves (saturne_show_notice, saturne_css_for_field)
 * have no runtime dependency on $db/$conf and pass in pure stub mode.
 */
class SaturneFunctionsTest extends TestCase
{
    /**
     * Load only the functions we need via targeted require_once.
     * saturne_functions.lib.php chains several requires; we rely on
     * DOL_DOCUMENT_ROOT pointing to a real (or stubbed) Dolibarr htdocs.
     */
    public static function setUpBeforeClass(): void
    {
        if (!function_exists('saturne_show_notice')) {
            require_once __DIR__ . '/../../../lib/saturne_functions.lib.php';
        }
    }

    // ─── saturne_show_notice ──────────────────────────────────────────────────

    public function testShowNoticeReturnsString(): void
    {
        $result = saturne_show_notice('Title', 'Message', 'error');

        $this->assertIsString($result);
    }

    public function testShowNoticeContainsWpeoNoticeClass(): void
    {
        $html = saturne_show_notice('Title', 'Message', 'info');

        $this->assertStringContainsString('wpeo-notice', $html);
        $this->assertStringContainsString('notice-info', $html);
    }

    public function testShowNoticeIsHiddenByDefault(): void
    {
        $html = saturne_show_notice();

        $this->assertStringContainsString('hidden', $html);
    }

    public function testShowNoticeIsVisibleWhenFlagSet(): void
    {
        $html = saturne_show_notice('T', 'M', 'error', 'my-id', true);

        $this->assertStringNotContainsString('hidden', $html);
    }

    public function testShowNoticeContainsTitleAndMessage(): void
    {
        $html = saturne_show_notice('My Title', 'My Message');

        $this->assertStringContainsString('My Title', $html);
        $this->assertStringContainsString('My Message', $html);
    }

    public function testShowNoticeContainsCloseButtonByDefault(): void
    {
        $html = saturne_show_notice();

        $this->assertStringContainsString('notice-close', $html);
    }

    public function testShowNoticeOmitsCloseButtonWhenDisabled(): void
    {
        $html = saturne_show_notice('T', 'M', 'error', 'id', false, false);

        $this->assertStringNotContainsString('notice-close', $html);
    }

    public function testShowNoticeContainsCustomId(): void
    {
        $html = saturne_show_notice('T', 'M', 'error', 'custom-notice-id');

        $this->assertStringContainsString('id="custom-notice-id"', $html);
    }

    public function testShowNoticeRendersTranslationInputs(): void
    {
        $html = saturne_show_notice('T', 'M', 'error', 'id', false, true, '', ['key1' => 'val1']);

        $this->assertStringContainsString('name="key1"', $html);
        $this->assertStringContainsString('value="val1"', $html);
    }

    // ─── saturne_css_for_field ────────────────────────────────────────────────

    public function testStatusKeyReturnsCenterClass(): void
    {
        $result = saturne_css_for_field([], 'status');

        $this->assertSame('center', $result);
    }

    public function testRefKeyReturnsNowraponallClass(): void
    {
        $result = saturne_css_for_field([], 'ref');

        $this->assertSame('nowraponall', $result);
    }

    public function testDateTypeReturnsCenterClass(): void
    {
        $result = saturne_css_for_field(['type' => 'date'], 'myfield');

        $this->assertSame('center', $result);
    }

    public function testDatetimeTypeReturnsCenterClass(): void
    {
        $result = saturne_css_for_field(['type' => 'datetime'], 'myfield');

        $this->assertSame('center', $result);
    }

    public function testIntegerTypeReturnsRightClass(): void
    {
        $result = saturne_css_for_field(['type' => 'integer', 'label' => 'Count'], 'quantity');

        $this->assertSame('right', $result);
    }

    public function testPriceTypeReturnsRightClass(): void
    {
        $result = saturne_css_for_field(['type' => 'price', 'label' => 'Amount'], 'amount');

        $this->assertSame('right', $result);
    }

    public function testIntegerTypeWithIdKeyReturnsEmpty(): void
    {
        // 'id' and 'rowid' keys are excluded from the right alignment.
        $result = saturne_css_for_field(['type' => 'integer', 'label' => 'ID'], 'id');

        $this->assertSame('', $result);
    }

    public function testIntegerTypeWithTechnicalIDLabelReturnsEmpty(): void
    {
        $result = saturne_css_for_field(['type' => 'integer', 'label' => 'TechnicalID'], 'myfield');

        $this->assertSame('', $result);
    }

    public function testCsslistAppendedToResult(): void
    {
        $result = saturne_css_for_field(['csslist' => 'bold'], 'ref');

        $this->assertStringContainsString('bold', $result);
    }

    public function testFallbackCssAppendedWhenNoCsslist(): void
    {
        $result = saturne_css_for_field(['css' => 'italic'], 'ref');

        $this->assertStringContainsString('italic', $result);
    }

    public function testUnknownKeyAndNoTypeReturnsEmpty(): void
    {
        $result = saturne_css_for_field([], 'unknown_field');

        $this->assertSame('', $result);
    }

    // ─── saturne_load_list_parameters ────────────────────────────────────────

    public function testLoadListParametersReturnsArrayWithExpectedKeys(): void
    {
        $result = saturne_load_list_parameters('testcontext');

        $this->assertIsArray($result);
        $this->assertArrayHasKey('confirm', $result);
        $this->assertArrayHasKey('contextpage', $result);
        $this->assertArrayHasKey('optioncss', $result);
        $this->assertArrayHasKey('mode', $result);
    }

    public function testLoadListParametersDefaultContextpage(): void
    {
        // Without $_REQUEST['contextpage'], falls back to '{contextName}list'.
        unset($_REQUEST['contextpage']);

        $result = saturne_load_list_parameters('myobject');

        $this->assertSame('myobjectlist', $result['contextpage']);
    }

    public function testLoadListParametersCustomContextpage(): void
    {
        $_REQUEST['contextpage'] = 'myCustomContext';

        $result = saturne_load_list_parameters('myobject');

        $this->assertSame('myCustomContext', $result['contextpage']);

        unset($_REQUEST['contextpage']);
    }

    // ─── saturne_list_filter_mode_param ───────────────────────────────────────

    public function testFilterModeParamUppercasesAndPrefixes(): void
    {
        $this->assertSame('SATURNE_LIST_FILTER_MODE_MYOBJECT', saturne_list_filter_mode_param('myobject'));
    }

    public function testFilterModeParamStripsSpecialChars(): void
    {
        $this->assertSame('SATURNE_LIST_FILTER_MODE_FOOBAR', saturne_list_filter_mode_param('foo-bar!'));
    }

    // ─── saturne_get_list_filter_mode ─────────────────────────────────────────

    public function testGetFilterModeDefaultsToClassicWhenNoPref(): void
    {
        global $user;
        $user       = new \stdClass();
        $user->conf = new \stdClass();

        $this->assertSame('classic', saturne_get_list_filter_mode('myobject'));
    }

    public function testGetFilterModeReturnsPanelWhenStored(): void
    {
        global $user;
        $user       = new \stdClass();
        $user->conf = new \stdClass();
        $key        = saturne_list_filter_mode_param('myobject');

        $user->conf->$key = 'panel';

        $this->assertSame('panel', saturne_get_list_filter_mode('myobject'));
    }

    public function testGetFilterModeDefaultsToClassicOnInvalidValue(): void
    {
        global $user;
        $user       = new \stdClass();
        $user->conf = new \stdClass();
        $key        = saturne_list_filter_mode_param('myobject');

        $user->conf->$key = 'garbage';

        $this->assertSame('classic', saturne_get_list_filter_mode('myobject'));
    }

    public function testGetFilterModeDefaultsToClassicOnEmptyListId(): void
    {
        $this->assertSame('classic', saturne_get_list_filter_mode(''));
    }

    // ─── saturne_admin_head_set_groups ────────────────────────────────────────

    /**
     * Tabs of a setup page, one per key, in the order of the keys
     *
     * @param  string[] $keys Keys of the tabs
     * @return array          Tabs, as <module>_admin_prepare_head() builds them
     */
    private function adminHead(array $keys): array
    {
        return array_map(function ($key) {
            return ['/admin/' . $key . '.php', $key, $key];
        }, $keys);
    }

    /**
     * Keys of the tabs of a group
     *
     * @param  array  $head     Tabs marked with their group
     * @param  string $groupKey Key of the group
     * @return string[]         Keys of its tabs, in the order of the bar
     */
    private function groupTabs(array $head, string $groupKey): array
    {
        return array_values(array_column(array_filter($head, function ($tab) use ($groupKey) {
            return ($tab['group']['key'] ?? '') === $groupKey;
        }), 2));
    }

    public function testAdminHeadOfSixTabsStaysFlat(): void
    {
        $head   = $this->adminHead(['question', 'sheet', 'control', 'documents', 'settings', 'about']);
        $groups = ['objects' => ['label' => 'Objects', 'picto' => 'fas fa-list', 'tabs' => ['question', 'sheet']]];

        $this->assertSame($head, saturne_admin_head_set_groups($head, $groups));
    }

    public function testAdminHeadPutsTheCommonTabsInTheSettingsGroup(): void
    {
        $head = $this->adminHead(['question', 'sheet', 'control', 'mapping', 'publicinterface', 'documents', 'settings', 'pwa', 'about']);

        $result = saturne_admin_head_set_groups($head);

        $this->assertSame(['publicinterface', 'documents', 'settings', 'pwa', 'about'], $this->groupTabs($result, 'settings'));
        $this->assertSame('TabGroupSettings', $result[6]['group']['label']);
        $this->assertSame('fas fa-cog', $result[6]['group']['picto']);
        // The settings tab leads the group: the group tab of the bar opens it
        $this->assertSame(0, $result[6]['group']['position']);
    }

    public function testAdminHeadPutsTheSettingsGroupLast(): void
    {
        $head   = $this->adminHead(['settings', 'question', 'questiongroup', 'answer', 'sheet', 'control', 'about']);
        $groups = ['questions' => ['label' => 'Questions', 'picto' => 'fas fa-question', 'tabs' => ['question', 'questiongroup', 'answer']]];

        $result = saturne_admin_head_set_groups($head, $groups);

        $this->assertSame(['question', 'questiongroup', 'answer', 'sheet', 'control', 'settings', 'about'], array_column($result, 2));
        $this->assertSame(range(0, 6), array_keys($result));
        $this->assertSame(['question', 'questiongroup', 'answer'], $this->groupTabs($result, 'questions'));
        $this->assertArrayNotHasKey('group', $result[3]);
    }

    public function testAdminHeadSettingsGroupTakesTheTabsOfTheModule(): void
    {
        $head   = $this->adminHead(['settings', 'pwa', 'pwa_app', 'calls', 'newsletter', 'propal', 'about']);
        $groups = ['settings' => ['tabs' => ['settings', 'pwa', 'pwa_app', 'about']]];

        $result = saturne_admin_head_set_groups($head, $groups);

        $this->assertSame(['settings', 'pwa', 'pwa_app', 'about'], $this->groupTabs($result, 'settings'));
        $this->assertSame(['calls', 'newsletter', 'propal'], array_slice(array_column($result, 2), 0, 3));
        // Only the tabs are the module's: the label and the picto stay the common ones
        $this->assertSame('TabGroupSettings', end($result)['group']['label']);
        $this->assertSame('fas fa-cog', end($result)['group']['picto']);
    }

    public function testInlineTextIsHtmlOnlyForARichTextField(): void
    {
        $this->assertSame('nohtml', saturne_get_inline_text_check('varchar(255)'));
        $this->assertSame('nohtml', saturne_get_inline_text_check('string'));
        $this->assertSame('nohtml', saturne_get_inline_text_check(''));
        $this->assertSame('restricthtml', saturne_get_inline_text_check('text'));
        $this->assertSame('restricthtml', saturne_get_inline_text_check('html'));
    }

    /**
     * Get the entries of an inline select, the selected one marked by a star and the disabled one by a dash.
     *
     * @param  array $val   Field definition
     * @param  mixed $value Recorded value
     * @return array        Entries
     */
    private function inlineSelectEntries(array $val, $value): array
    {
        $entries = [];
        foreach (saturne_get_inline_select_options($val, $value) as $option) {
            $entries[] = '[' . $option['value'] . ']' . ($option['selected'] ? '*' : '') . ($option['disabled'] ? '-' : '');
        }

        return $entries;
    }

    public function testInlineSelectShowsAnEmptyValueAsEmpty(): void
    {
        $val = ['type' => 'smallint', 'notnull' => 0, 'arrayofkeyval' => [0 => 'Informative', 1 => 'Mandatory']];

        $this->assertSame(['[]*', '[0]', '[1]'], $this->inlineSelectEntries($val, null));
        $this->assertSame(['[]*', '[0]', '[1]'], $this->inlineSelectEntries($val, ''));
    }

    public function testInlineSelectKeepsZeroApartFromEmpty(): void
    {
        $val = ['type' => 'smallint', 'notnull' => 0, 'arrayofkeyval' => [0 => 'Informative', 1 => 'Mandatory']];

        $this->assertSame(['[]', '[0]*', '[1]'], $this->inlineSelectEntries($val, 0));
        $this->assertSame(['[]', '[0]*', '[1]'], $this->inlineSelectEntries($val, '0'));
        // 0 out of the choices is no more one of them than any other value
        $this->assertSame(['[]*', '[1]', '[2]'], $this->inlineSelectEntries(['arrayofkeyval' => [1 => 'No', 2 => 'Yes']], 0));
    }

    public function testInlineSelectShowsAValueOutOfTheChoicesAsEmpty(): void
    {
        $this->assertSame(['[]*', '[a]', '[b]'], $this->inlineSelectEntries(['notnull' => -1, 'arrayofkeyval' => ['a' => 'A', 'b' => 'B']], 'c'));
    }

    public function testInlineSelectOfAMandatoryFieldNeverOffersTheEmptyEntry(): void
    {
        $val = ['type' => 'select', 'notnull' => 1, 'arrayofkeyval' => ['control' => 'Control', 'survey' => 'Survey']];

        $this->assertSame(['[control]', '[survey]*'], $this->inlineSelectEntries($val, 'survey'));
        $this->assertSame(['[]*-', '[control]', '[survey]'], $this->inlineSelectEntries($val, null));
    }

    public function testInlineSelectKeepsTheEmptyChoiceOfTheField(): void
    {
        $val = ['notnull' => 0, 'arrayofkeyval' => ['' => 'Proportional', 'all_or_nothing' => 'AllOrNothing']];

        $this->assertSame(['[]*', '[all_or_nothing]'], $this->inlineSelectEntries($val, null));
        $this->assertSame(['[]', '[all_or_nothing]*'], $this->inlineSelectEntries($val, 'all_or_nothing'));
        $this->assertSame('Proportional', saturne_get_inline_select_options($val, null)[0]['label']);
    }

    /**
     * A server without Internet access must get every script and stylesheet of the page.
     */
    public function testHeaderLoadsNoAssetFromTheInternet(): void
    {
        $header = new \ReflectionFunction('saturne_header');
        $lines  = array_slice(file($header->getFileName()), $header->getStartLine(), $header->getEndLine() - $header->getStartLine());

        $this->assertDoesNotMatchRegularExpression('/[\'"](https?:)?\/\/[a-z]/i', implode('', $lines));
    }

    /**
     * The calendar speaks every language of Saturne: English is built into flatpickr, the others have their own file.
     */
    public function testFlatpickrSpeaksTheLanguagesOfSaturne(): void
    {
        $root      = __DIR__ . '/../../../';
        $flatpickr = $root . 'js/includes/flatpickr/';

        $this->assertFileExists($flatpickr . 'flatpickr.min.js');
        $this->assertFileExists($flatpickr . 'flatpickr.min.css');
        $this->assertFileExists($flatpickr . 'LICENSE.md');

        foreach (glob($root . 'langs/*_*', GLOB_ONLYDIR) as $langDirectory) {
            $lang = substr(basename($langDirectory), 0, 2);
            if ($lang !== 'en') {
                $this->assertFileExists($flatpickr . 'l10n/' . $lang . '.js');
            }
        }
    }
}
