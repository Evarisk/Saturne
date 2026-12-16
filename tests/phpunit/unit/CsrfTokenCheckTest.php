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
use RuntimeException;
use SaturneCsrfTokenCheck;

/**
 * Tests for dev/ci/csrf-token.php, the « Jeton CSRF » check.
 *
 * Each missing token comes with its corrected form: the check must see the first and accept the second.
 */
class CsrfTokenCheckTest extends TestCase
{
    /**
     * Load the script once: its command line block only runs when it is the invoked script.
     */
    public static function setUpBeforeClass(): void
    {
        require_once __DIR__ . '/../../../dev/ci/csrf-token.php';
    }

    /**
     * Findings of a source, as « rule:line ».
     *
     * @param  string       $code Source
     * @param  string       $path Path, for its extension
     * @return list<string>       Findings
     */
    private function findings(string $code, string $path = 'card.php'): array
    {
        return array_map(static function (array $finding): string {
            return $finding['rule'] . ':' . $finding['line'];
        }, SaturneCsrfTokenCheck::analyse($code, $path));
    }

    // ─── Forms ────────────────────────────────────────────────────────────────

    public function testPostFormNeedsAToken(): void
    {
        $form = "<?php\nprint '<form method=\"POST\" action=\"' . \$_SERVER['PHP_SELF'] . '\">';\n%sprint '</form>';\n";

        $this->assertSame(['form:2'], $this->findings(sprintf($form, '')));
        $this->assertSame([], $this->findings(sprintf($form, "print '<input type=\"hidden\" name=\"token\" value=\"' . newToken() . '\">';\n")));
    }

    public function testTokenOfTheNextFormDoesNotCount(): void
    {
        $code = "<form method=\"post\">\n</form>\n<form method=\"post\">\n<input name=\"token\">\n</form>\n";

        $this->assertSame(['form:1'], $this->findings($code));
    }

    public function testTokenHeldByAVariableOrAHelper(): void
    {
        $this->assertSame([], $this->findings("<?php\n\$fields = '<input name=\"token\" value=\"' . newToken() . '\">';\nprint '<form method=\"POST\">';\nprint \$fields;\nprint '</form>';\n"));
        $this->assertSame([], $this->findings("<?php\nprint '<form method=\"POST\">';\nprint saturne_show_documents('x');\nprint '</form>';\n"));
    }

    public function testGetFormIsLeftAlone(): void
    {
        $this->assertSame([], $this->findings("<form method=\"GET\" action=\"list.php\">\n</form>\n"));
    }

    public function testActionOfAPostFormIsCheckedOnce(): void
    {
        $code = "<?php\nprint '<form method=\"POST\" action=\"' . \$url . '?action=save\">';\nprint '<input name=\"token\">';\nprint '</form>';\n";

        $this->assertSame([], $this->findings($code));
    }

    // ─── Addresses ────────────────────────────────────────────────────────────

    public function testActionLinkNeedsAToken(): void
    {
        $link = "<?php\nprint '<a href=\"' . \$_SERVER['PHP_SELF'] . '?id=' . \$id . '&amp;action=editline%s\">';\n";

        $this->assertSame(['url:2'], $this->findings(sprintf($link, '')));
        $this->assertSame([], $this->findings(sprintf($link, "&amp;token=' . newToken() . '")));
    }

    public function testTokenOfTheNeighbourLinkDoesNotCount(): void
    {
        $code = "<?php\nprint '<a href=\"?action=editline\">a</a><a href=\"?action=deleteline&token=' . newToken() . '\">b</a>';\n";

        $this->assertSame(['url:2'], $this->findings($code));
    }

    public function testActionsDolibarrExempts(): void
    {
        $this->assertSame([], $this->findings("<?php\nprint '<a href=\"?action=create\">';\nprint '<a href=\"?action=edit\">';\nprint '<a href=\"?action=displayall\">';\n"));
        $this->assertSame(['url:2'], $this->findings("<?php\nprint '<a href=\"?massaction=edit\">';\n"));
    }

    public function testTokenAddedByAnotherStatement(): void
    {
        $this->assertSame([], $this->findings("<?php\n\$url  = '?action=toggle&type=' . \$type;\n\$url .= '&token=' . newToken();\n"));
        $this->assertSame([], $this->findings("<?php\n\$base = '?id=1&token=' . newToken();\nprint '<a href=\"' . \$base . '&action=toggle\">';\n"));
    }

    public function testCommentedLinkDoesNotCount(): void
    {
        $this->assertSame([], $this->findings("<?php\n// print '<a href=\"?action=classify\">';\n/* ?action=classify */\n"));
        $this->assertSame([], $this->findings("// location.href = '?action=classify';\n", 'a.js'));
    }

    // ─── AJAX calls ───────────────────────────────────────────────────────────

    /**
     * Calls of Saturne and of its modules that Dolibarr 24 refused, with their correction.
     *
     * @return array<string, array{string, string}>
     */
    public static function ajaxCalls(): array
    {
        return [
            'reading action (Saturne#2132)' => [
                "$.ajax({\n    url: \$modal.attr('data-url'),\n    data: {action: 'list', module: 'x'},\n  });",
                "$.ajax({\n    url: \$modal.attr('data-url'),\n    data: {action: 'list', token: \$modal.attr('data-token'), module: 'x'},\n  });"
            ],
            'address received as a parameter (DoliCal#153)' => [
                "$.ajax({url: url || config.urls.interventions, data: {action: 'window'}});",
                "$.ajax({url: url || config.urls.interventions, data: {action: 'window', token: token()}});"
            ],
            'post with plain values' => [
                '$.post(window.location.href, {tz: url});',
                '$.post(window.location.href, {tz: url, token: token()});'
            ],
            'fetch' => [
                "fetch('/card.php', {method: 'POST', body: 'a=1'});",
                "fetch('/card.php?token=' + token(), {method: 'POST', body: 'a=1'});"
            ]
        ];
    }

    /**
     * @dataProvider ajaxCalls
     */
    public function testAjaxCallNeedsAToken(string $missing, string $fixed): void
    {
        $function = "window.saturne.x.load = function(url) {\n  %s\n};\n";

        $this->assertSame(['ajax:2'], $this->findings(sprintf($function, $missing), 'x.js'));
        $this->assertSame([], $this->findings(sprintf($function, $fixed), 'x.js'));
    }

    public function testTokenSetBeforeTheCall(): void
    {
        $this->assertSame([], $this->findings("window.a.b = function() {\n  const data = new FormData();\n  data.append('token', t);\n  $.ajax({url: 'x', type: 'POST', data: data});\n};\n", 'x.js'));
        $this->assertSame([], $this->findings("window.a.b = function() {\n  let url = document.URL + '?action=addline';\n  url += '&token=' + t;\n  $.ajax({url: url, type: 'POST'});\n};\n", 'x.js'));
        $this->assertSame([], $this->findings("window.a.b = function() {\n  let url = '/card.php?action=updatetitle';\n  $.ajax({url: url, type: 'POST', data: {title: 'x', token: t}});\n};\n", 'x.js'));
    }

    public function testTokenOfAnotherFunctionDoesNotCount(): void
    {
        $code = "window.a.b = function() {\n  const data = {token: t};\n};\n\nwindow.a.c = function() {\n  const data = {title: 'x'};\n  $.ajax({url: 'x', type: 'POST', data: data});\n};\n";

        $this->assertSame(['ajax:7'], $this->findings($code, 'x.js'));
    }

    public function testTokenReadByTheAnswerDoesNotCount(): void
    {
        $code = "window.a.b = function() {\n  $.ajax({url: 'x', type: 'POST', success: function(resp) { token = resp.token; }});\n};\n";

        $this->assertSame(['ajax:2'], $this->findings($code, 'x.js'));
    }

    public function testWholeFormAndCallerValuesAreAccepted(): void
    {
        $this->assertSame([], $this->findings("window.a.b = function(form) {\n  $.ajax({url: form.attr('action'), type: 'POST', data: form.serialize()});\n};\n", 'x.js'));
        $this->assertSame([], $this->findings("window.a.b = function(payload) {\n  $.ajax({url: 'x', type: 'POST', data: payload});\n};\n", 'x.js'));
    }

    public function testOutsideServiceAndPlainReadAreAccepted(): void
    {
        $this->assertSame([], $this->findings("$.post('https://example.org/api', {a: 1});\n", 'x.js'));
        $this->assertSame([], $this->findings("$.get(document.URL, function(resp) {});\n", 'x.js'));
    }

    // ─── Exemptions ───────────────────────────────────────────────────────────

    public function testPublicPageIsNotRead(): void
    {
        $this->assertSame([], $this->findings("<?php\nif (!defined('NOCSRFCHECK')) {\n    define('NOCSRFCHECK', 1);\n}\nprint '<form method=\"POST\"></form>';\n"));
        $this->assertSame(['form:3'], $this->findings("<?php\n// define('NOCSRFCHECK', 1);\nprint '<form method=\"POST\"></form>';\n"));
    }

    public function testExemptionNeedsItsReason(): void
    {
        $this->assertSame([], $this->findings("<?php // csrf-exempt: template of a public page ?>\n<form method=\"POST\">\n</form>\n"));
        $this->assertSame(['exemption:2'], $this->findings("<?php // csrf-exempt ?>\n<form method=\"POST\">\n</form>\n"));
        $this->assertSame(['form:6'], $this->findings("<?php // csrf-exempt: too far above ?>\n\n\n\n\n<form method=\"POST\">\n</form>\n"));
    }

    // ─── Module ───────────────────────────────────────────────────────────────

    public function testSaturneIsClean(): void
    {
        $this->expectOutputRegex('/^0 jeton\(s\) manquant\(s\) dans [1-9]\d* fichiers\.$/');
        $this->assertSame(0, SaturneCsrfTokenCheck::run(dirname(__DIR__, 3)));
    }

    public function testReadingNothingIsAnError(): void
    {
        $this->expectException(RuntimeException::class);
        SaturneCsrfTokenCheck::run(__DIR__ . '/missing');
    }
}
