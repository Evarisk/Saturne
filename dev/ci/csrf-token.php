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
 * Controle « Jeton CSRF » de la CI (Evarisk/Saturne#2143).
 *
 * Dolibarr 24 refuse (403) tout POST et toute action en GET sans jeton : MAIN_SECURITY_CSRF_WITH_TOKEN
 * y vaut 3 par defaut, 2 en 23. Le refus vient de main.inc.php, avant le script : rien dans le journal
 * PHP, et un bouton ou une fenetre simplement muets (#2132).
 *
 * Le script signale, dans les .php et les .js d'un module :
 *   - un formulaire POST dont le contenu ne porte pas de jeton ;
 *   - une adresse portant une action ecrite en dur (?action=xxx) sans jeton, sauf les actions que
 *     Dolibarr dispense (create, edit, presend...) ;
 *   - un appel AJAX en POST, ou portant une action, sans jeton.
 *
 * Le jeton peut etre pose ailleurs que dans l'appel : les variables qu'il utilise sont suivies dans la
 * fonction. Une valeur recue en parametre ne peut pas l'etre, l'appel est alors accepte : un vert dit
 * « aucun oubli visible », le test sur une instance protegee reste necessaire.
 *
 * Exceptions : un fichier qui definit NOCSRFCHECK (page publique) n'est pas lu ; ailleurs, un
 * commentaire « csrf-exempt: <raison> » sur la ligne ou dans les trois precedentes. La raison est exigee.
 *
 * Usage : php dev/ci/csrf-token.php [--module=<dossier du module>]
 *
 * Sortie : annotations GitHub (::error) et bilan. Code retour 1 si un jeton manque, 2 sur une erreur.
 */

/**
 * Recherche des formulaires, des liens d'action et des appels AJAX sans jeton.
 */
final class SaturneCsrfTokenCheck
{
    /**
     * Dossiers qui ne partent pas chez le client, ou dont le code n'est pas le notre.
     */
    private const IGNORED = ['.git', '.github', '.phan', 'build', 'dev', 'doc', 'docs', 'includes', 'node_modules', 'test', 'tests', 'vendor'];

    /**
     * Actions en GET que main.inc.php de Dolibarr 24.0 dispense de jeton, avec celles qui commencent par « display ».
     */
    private const FREE_ACTIONS = [
        'check', 'create', 'create2', 'createcard', 'createsite', 'edit', 'editcontract', 'editcss', 'editfile', 'editsecurity',
        'editvalidator', 'file_manager', 'getCategories', 'history', 'presend', 'presend_addmessage', 'preview', 'reconcile',
        'specimen', 'testsetup', 'undeployconfirmed', 'validatenewpassword', 'view'
    ];

    /**
     * Ce qui prouve un jeton : son nom, ou l'envoi d'un formulaire entier, dont le jeton est controle a part.
     */
    private const TOKEN = '/token|\.serialize(?:Array)?\s*\(|new\s+FormData\s*\(\s*[^)\s]/i';

    /**
     * Balise d'un formulaire POST.
     */
    private const POST_FORM = '/\bmethod\s*=\s*\\\\?["\']?\s*post/i';

    /**
     * Fonctions PHP qui ecrivent elles-memes le jeton du formulaire ou elles sont appelees.
     */
    private const TOKEN_HELPERS = '/\b(?:saturne_show_documents|showdocuments)\s*\(/';

    /**
     * Appels AJAX reconnus.
     */
    private const AJAX = '/(?:\$|\bjQuery)\.(?:ajax|get|post|getJSON)\s*\(|(?<![\w$.>])(?:window\.)?fetch\s*\(|\bsendBeacon\s*\(/';

    /**
     * Noms qui ne peuvent pas porter un jeton.
     */
    private const BUILT_IN = ['$', 'document', 'jQuery', 'location', 'null', 'this', 'true', 'false', 'window', '$this', '$langs', '$conf', '$user', '$db', '$_SERVER'];

    /**
     * Nombre de lignes lues avant un appel ecrit dans un .php, ou la fonction JavaScript n'est pas decoupee.
     */
    private const PHP_WINDOW = 40;

    /**
     * Nombre de lignes lues apres : le jeton s'ajoute souvent a l'instruction suivante.
     */
    private const PHP_AFTER = 12;

    /**
     * Lignes au-dessus d'un constat ou se lit une exception.
     */
    private const EXEMPT_ABOVE = 3;

    /**
     * Missing tokens of a source file.
     *
     * @param  string                                          $code Source
     * @param  string                                          $path Path, for its extension
     * @return list<array{line: int, rule: string, text: string}>    Findings, by line
     */
    public static function analyse(string $code, string $path): array
    {
        $isPhp = substr($path, -4) === '.php';
        $code  = str_replace("\r\n", "\n", $code);
        $clean = $isPhp ? self::blankPhpComments($code) : self::blankJsComments($code);

        if ($isPhp && preg_match('/define\s*\(\s*[\'"]NOCSRFCHECK[\'"]/', $clean)) {
            return [];
        }

        $findings = array_merge(
            self::forms($clean, $isPhp),
            self::urls($clean, $isPhp),
            self::ajaxCalls($clean, $isPhp)
        );

        $lines = explode("\n", $code);
        $kept  = [];
        foreach ($findings as $finding) {
            $reason = self::exemption($lines, $finding['line']);
            if ($reason === '') {
                $finding['rule'] = 'exemption';
            }
            if ($reason === null || $reason === '') {
                $finding['text'] = trim((string) preg_replace('/\s+/', ' ', $lines[$finding['line'] - 1]));
                // Une adresse dans un appel AJAX est vue par les deux regles : un seul constat par ligne
                $kept[$finding['line']] = $kept[$finding['line']] ?? $finding;
            }
        }
        ksort($kept);

        return array_values($kept);
    }

    /**
     * POST forms without a token between their opening and closing tags.
     *
     * @param  string                               $code  Source without comments
     * @param  bool                                 $isPhp PHP source
     * @return list<array{line: int, rule: string}>        Findings
     */
    private static function forms(string $code, bool $isPhp): array
    {
        $findings = [];
        preg_match_all('/<form\b/i', $code, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as $match) {
            $start = $match[1];
            // Les attributs vont jusqu'a la balise suivante : « > » est ambigu, une fleche PHP en contient un
            $tagEnd = preg_match('/<[a-z\/]/i', $code, $next, PREG_OFFSET_CAPTURE, $start + 5) ? $next[0][1] : strlen($code);
            if (!preg_match(self::POST_FORM, substr($code, $start, $tagEnd - $start))) {
                continue;
            }
            $end  = stripos($code, '</form', $start);
            $body = $end === false ? substr($code, $start) : substr($code, $start, $end - $start);
            if (preg_match('/token/i', $body) || ($isPhp && preg_match(self::TOKEN_HELPERS, $body)) || self::followed($body, $code, $isPhp)) {
                continue;
            }
            $findings[] = ['line' => self::lineOf($code, $start), 'rule' => 'form'];
        }

        return $findings;
    }

    /**
     * Addresses carrying a literal action, without a token in their statement.
     *
     * @param  string                               $code  Source without comments
     * @param  bool                                 $isPhp PHP source
     * @return list<array{line: int, rule: string}>        Findings
     */
    private static function urls(string $code, bool $isPhp): array
    {
        $findings = [];
        preg_match_all('/[?&](?:amp;)?(mass)?action=([A-Za-z0-9_]+)/', $code, $matches, PREG_OFFSET_CAPTURE | PREG_SET_ORDER);
        foreach ($matches as $match) {
            if ($match[1][0] === '' && self::isFree($match[2][0])) {
                continue;
            }
            $offset    = $match[0][1];
            $statement = self::statement($code, $offset);
            $scope     = self::scope($code, $offset, $isPhp);
            if (preg_match('/token/i', $statement) || self::inPostForm($code, $offset) || self::followed($statement, $scope, $isPhp) || self::completed($statement, $scope, $isPhp)) {
                continue;
            }
            $findings[] = ['line' => self::lineOf($code, $offset), 'rule' => 'url'];
        }

        return $findings;
    }

    /**
     * Whether an address is the target of a POST form, which the rule of the forms already checks.
     *
     * @param  string $code   Source without comments
     * @param  int    $offset Offset of the address
     * @return bool           True inside the opening tag of a POST form
     */
    private static function inPostForm(string $code, int $offset): bool
    {
        $start = strripos(substr($code, 0, $offset), '<form');

        return $start !== false && !preg_match('/<[a-z\/]/i', substr($code, $start + 5, $offset - $start - 5))
            && preg_match(self::POST_FORM, substr($code, $start, 1000)) === 1;
    }

    /**
     * Whether the token is added where the address is used: $url . '&token=', or the data of the AJAX call.
     *
     * @param  string $statement Statement writing the address
     * @param  string $scope     Code around it
     * @param  bool   $isPhp     PHP source
     * @return bool              True when the token is found, or when the address is returned to a caller
     */
    private static function completed(string $statement, string $scope, bool $isPhp): bool
    {
        if (!$isPhp && preg_match('/^\s*return\b/', $statement)) {
            return true;
        }
        // Une variable, pas « ?id= » ni un attribut HTML
        if (!preg_match('/(?:(?:^|\)|\b(?:const|let|var))\s*([A-Za-z_]\w*)|(\$\w+))(?:\[[^\]]*\])?\s*[.+]?=(?![=>]).*?[?&](?:amp;)?(?:mass)?action=/ms', $statement, $match)) {
            return false;
        }
        $name = '(?<![\w$.])' . preg_quote($match[2] ?? $match[1], '/') . '(?!\w)';
        if (preg_match('/^.*' . $name . '.*token|^.*token.*' . $name . '/im', $scope)) {
            return true;
        }
        preg_match_all(self::AJAX, $scope, $calls, PREG_OFFSET_CAPTURE);
        foreach ($calls[0] as $call) {
            $text = self::withoutFunctions(self::balanced($scope, $call[1] + strlen($call[0]) - 1, $isPhp), $isPhp);
            if (preg_match('/' . $name . '/', $text) && (preg_match(self::TOKEN, $text) || self::followed($text, $scope, $isPhp))) {
                return true;
            }
        }

        return false;
    }

    /**
     * AJAX calls posting, or carrying a literal action, without a token.
     *
     * @param  string                               $code  Source without comments
     * @param  bool                                 $isPhp PHP source
     * @return list<array{line: int, rule: string}>        Findings
     */
    private static function ajaxCalls(string $code, bool $isPhp): array
    {
        $findings = [];
        preg_match_all(self::AJAX, $code, $matches, PREG_OFFSET_CAPTURE);
        foreach ($matches[0] as $match) {
            $open = $match[1] + strlen($match[0]) - 1;
            // Les rappels (success, done...) ne font pas partie de la requete : leur code est ecarte
            $call  = $match[0] . substr(self::withoutFunctions(self::balanced($code, $open, $isPhp), $isPhp), 1);
            $posts = preg_match('/\.post\s*\($|sendBeacon/', $match[0]) || preg_match('/\b(?:type|method)[\'"]?\s*:\s*\\\\?[\'"]post/i', $call);
            $acts  = preg_match('/\baction[\'"]?\s*:\s*\\\\?[\'"]([A-Za-z0-9_]+)/', $call, $action) && !self::isFree($action[1]);
            if (!$posts && !$acts) {
                continue;
            }
            if (preg_match('/^[^,]*[\'"]https?:\/\//', substr($call, strlen($match[0])))) {
                // Service exterieur : Dolibarr ne recoit pas cet appel
                continue;
            }
            // L'action est ecrite dans l'appel : le jeton va avec elle, un parametre ne prouve rien
            if (preg_match(self::TOKEN, $call) || self::followed($call, self::scope($code, $match[1], $isPhp), $isPhp, !$acts)) {
                continue;
            }
            $findings[] = ['line' => self::lineOf($code, $match[1]), 'rule' => 'ajax'];
        }

        return $findings;
    }

    /**
     * Whether a variable used by an expression carries the token, or comes from a caller this file does not show.
     *
     * @param  string $expression Expression to resolve
     * @param  string $scope      Code where its variables are set
     * @param  bool   $isPhp      PHP source
     * @param  bool   $trusts     Accept a value received as a parameter, whose caller is not shown
     * @param  int    $depth      Levels already followed
     * @return bool               True when the token is found, or cannot be ruled out
     */
    private static function followed(string $expression, string $scope, bool $isPhp, bool $trusts = true, int $depth = 0): bool
    {
        foreach (self::carriers($expression) as $name) {
            $quoted = preg_quote($name, '/');
            // $x = ..., x += ..., x.append(...), x.token = ..., x['token'] = ...
            $set = '/(?<![\w$.])' . $quoted . '(?:\.\w+|\[[^\]]*\])*\s*(?:[.+]?=(?!=)|\.(?:append|set|push)\s*\()/';
            if (preg_match_all($set, $scope, $places, PREG_OFFSET_CAPTURE)) {
                foreach ($places[0] as $place) {
                    $value = self::assignment($scope, $place[1], $isPhp);
                    if (preg_match(self::TOKEN, $value)) {
                        return true;
                    }
                    $value = substr($value, strlen($place[0]));
                    if ($depth < 3 && !preg_match('/(?<![\w$.])' . $quoted . '(?![\w$])/', $value) && self::followed($value, $scope, $isPhp, $trusts, $depth + 1)) {
                        return true;
                    }
                }
            } elseif ($trusts && preg_match('/\bfunction\b[^(]*\([^)]*(?<![\w$])' . $quoted . '(?![\w$])[^)]*\)|\([^()]*(?<![\w$])' . $quoted . '(?![\w$])[^()]*\)\s*=>|(?<![\w$.])' . $quoted . '\s*=>/', $scope)) {
                // Recu en parametre : c'est l'appelant qui pose le jeton
                return true;
            }
        }

        return false;
    }

    /**
     * Variables an address, or the data of a request, is made of.
     *
     * The values of an object literal are left out: in {tz: timezone}, timezone is not going to bring a token.
     *
     * @param  string       $expression Expression
     * @return list<string>             Names
     */
    private static function carriers(string $expression): array
    {
        $name     = '([A-Za-z_$][\w$]*)';
        $names    = [];
        $patterns = [
            // PHP : toute variable de l'expression, sauf $object->id et les autres proprietes
            '/(\$[A-Za-z_]\w*)(?!\w|->|::)/',
            // JavaScript : url: x, + x, x +, (x, ...x et la variable affectee par l'instruction
            '/\b(?:url|data|body|headers)[\'"]?\s*:\s*' . $name . '/',
            '/\+\s*' . $name . '/',
            '/(?<![\w$.])' . $name . '(?:\.\w+(?:\(\))?)*\s*\+(?!=)/',
            '/[(,]\s*' . $name . '(?:\.\w+(?:\(\))?)*\s*(?=[,)])/',
            '/\.\.\.' . $name . '/',
            '/^\s*(?:const\s+|let\s+|var\s+)?' . $name . '(?:\.\w+)*\s*\+?=(?!=)/m'
        ];
        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $expression, $matches);
            $names = array_merge($names, $matches[1]);
        }

        return array_values(array_diff(array_unique($names), self::BUILT_IN));
    }

    /**
     * Right side of an assignment, or argument of a call, with the function bodies it declares taken out.
     *
     * @param  string $scope Code
     * @param  int    $start Start of the assignment
     * @param  bool   $isPhp PHP source
     * @return string        Text up to the end of the statement
     */
    private static function assignment(string $scope, int $start, bool $isPhp): string
    {
        $depth  = 0;
        $quote  = '';
        $length = strlen($scope);
        $end    = $length;
        for ($i = $start; $i < $length; $i++) {
            $char = $scope[$i];
            if ($quote !== '') {
                if ($char === '\\') {
                    $i++;
                } elseif ($char === $quote) {
                    $quote = '';
                }
            } elseif ($char === '"' || $char === "'" || $char === '`') {
                $quote = $char;
            } elseif (in_array($char, ['(', '[', '{'], true)) {
                $depth++;
            } elseif ((in_array($char, [')', ']', '}'], true) && --$depth < 0) || ($char === ';' && $depth === 0)) {
                $end = $i;
                break;
            }
        }

        return self::withoutFunctions(substr($scope, $start, $end - $start), $isPhp);
    }

    /**
     * Code with its functions replaced by {}, parameters included: a callback reads the answer, it sends nothing.
     *
     * @param  string $code  Code
     * @param  bool   $isPhp PHP source
     * @return string        Code
     */
    private static function withoutFunctions(string $code, bool $isPhp): string
    {
        $offset = 0;
        while (preg_match('/(?:\bfunction\b[^(]*\([^)]*\)|(?:\([^()]*\)|[\w$]+)\s*=>)\s*\{/', $code, $match, PREG_OFFSET_CAPTURE, $offset)) {
            $start  = $match[0][1];
            $open   = $start + strlen($match[0][0]) - 1;
            $body   = self::balanced($code, $open, $isPhp);
            $code   = substr($code, 0, $start) . '{}' . substr($code, $open + strlen($body));
            $offset = $start + 2;
        }

        return $code;
    }

    /**
     * Text from an opening bracket to its closing one.
     *
     * @param  string $code  Code
     * @param  int    $open  Offset of the opening bracket
     * @param  bool   $isPhp PHP source: the JavaScript is cut by PHP strings, its quotes do not pair
     * @return string        Text, brackets included
     */
    private static function balanced(string $code, int $open, bool $isPhp): string
    {
        $pairs  = ['(' => ')', '{' => '}', '[' => ']'];
        $opens  = $code[$open];
        $closes = $pairs[$opens];
        $depth  = 0;
        $quote  = '';
        $length = strlen($code);
        for ($i = $open; $i < $length; $i++) {
            $char = $code[$i];
            if ($quote !== '') {
                if ($char === '\\') {
                    $i++;
                } elseif ($char === $quote) {
                    $quote = '';
                }
            } elseif (!$isPhp && ($char === '"' || $char === "'" || $char === '`')) {
                $quote = $char;
            } elseif ($char === $opens) {
                $depth++;
            } elseif ($char === $closes && --$depth === 0) {
                return substr($code, $open, $i - $open + 1);
            }
        }

        return substr($code, $open);
    }

    /**
     * Code where the variables of a call are set: its top level statement in a .js, the lines around in a .php.
     *
     * @param  string $code   Source without comments
     * @param  int    $offset Offset of the call
     * @param  bool   $isPhp  PHP source
     * @return string         Scope
     */
    private static function scope(string $code, int $offset, bool $isPhp): string
    {
        $end = strpos($code, "\n", $offset);
        $end = $end === false ? strlen($code) : $end;
        if ($isPhp) {
            $start = $offset;
            for ($i = 0; $i < self::PHP_WINDOW && $start > 0; $i++) {
                $previous = strrpos(substr($code, 0, $start - 1), "\n");
                $start    = $previous === false ? 0 : $previous + 1;
            }
            for ($i = 0; $i < self::PHP_AFTER && $end < strlen($code); $i++) {
                $next = strpos($code, "\n", $end + 1);
                $end  = $next === false ? strlen($code) : $next;
            }
            return substr($code, $start, $end - $start);
        }

        // Une fonction de module commence en colonne 0 : window.saturne.xxx.yyy = function() {
        $start = preg_match_all('/^[A-Za-z$(][^\n]*\{[ \t]*$/m', substr($code, 0, $offset), $starts, PREG_OFFSET_CAPTURE) ? end($starts[0])[1] : 0;
        $stop  = preg_match('/^\}/m', $code, $match, PREG_OFFSET_CAPTURE, $offset) ? $match[0][1] : strlen($code);

        return substr($code, $start, $stop - $start);
    }

    /**
     * Statement around an offset.
     *
     * @param  string $code   Source without comments
     * @param  int    $offset Offset
     * @return string         Statement
     */
    private static function statement(string $code, int $offset): string
    {
        $start = 0;
        foreach ([";\n", "{\n", "}\n", "?>", "\n\n"] as $border) {
            $found = strrpos(substr($code, 0, $offset), $border);
            $start = $found === false ? $start : max($start, $found + strlen($border));
        }
        $stop = preg_match('/;[ \t]*(?:\n|\?>)|\n\n/', $code, $match, PREG_OFFSET_CAPTURE, $offset) ? $match[0][1] : strlen($code);

        // Au moins la ligne entiere : dans un gabarit, la balise PHP fermante coupe l'attribut href en deux
        $lineStart = strrpos(substr($code, 0, $offset), "\n");
        $lineStop  = strpos($code, "\n", $offset);
        $start     = min($start, $lineStart === false ? 0 : $lineStart + 1);
        $stop      = max($stop, $lineStop === false ? strlen($code) : $lineStop);

        // Plusieurs liens dans la meme instruction : le jeton du voisin ne vaut pas pour celui-ci
        $before = strrpos(substr($code, 0, $offset), 'href=');
        $after  = strpos($code, 'href=', $offset);
        $start  = $before === false ? $start : max($start, $before + strlen('href='));
        $stop   = $after === false ? $stop : min($stop, $after);

        return substr($code, $start, $stop - $start);
    }

    /**
     * Whether Dolibarr accepts an action in GET without a token.
     *
     * @param  string $action Action
     * @return bool           True when no token is needed
     */
    private static function isFree(string $action): bool
    {
        return strpos($action, 'display') === 0 || in_array($action, self::FREE_ACTIONS, true);
    }

    /**
     * Reason of the exemption written next to a line.
     *
     * @param  list<string> $lines Lines of the source
     * @param  int          $line  Line of the finding, from 1
     * @return string|null         Reason, '' when it is missing, null without exemption
     */
    private static function exemption(array $lines, int $line): ?string
    {
        for ($i = $line; $i >= max(1, $line - self::EXEMPT_ABOVE); $i--) {
            if (preg_match('/csrf-exempt\b:?\s*(.*)$/', $lines[$i - 1], $match)) {
                return trim((string) preg_replace('/(\*\/|\?>|-->).*$/', '', $match[1]));
            }
        }

        return null;
    }

    /**
     * Line of an offset.
     *
     * @param  string $code   Source
     * @param  int    $offset Offset
     * @return int            Line, from 1
     */
    private static function lineOf(string $code, int $offset): int
    {
        return substr_count($code, "\n", 0, $offset) + 1;
    }

    /**
     * PHP source with its comments blanked, offsets and lines unchanged.
     *
     * @param  string $code Source
     * @return string       Source
     */
    private static function blankPhpComments(string $code): string
    {
        $clean = '';
        foreach (token_get_all($code) as $token) {
            if (is_array($token) && ($token[0] === T_COMMENT || $token[0] === T_DOC_COMMENT)) {
                $clean .= preg_replace('/[^\n]/', ' ', $token[1]);
            } else {
                $clean .= is_array($token) ? $token[1] : $token;
            }
        }

        return $clean;
    }

    /**
     * JavaScript source with its comments blanked, offsets and lines unchanged.
     *
     * @param  string $code Source
     * @return string       Source
     */
    private static function blankJsComments(string $code): string
    {
        // Les chaines et les expressions regulieres sont consommees d'abord : « // » d'une adresse n'est pas un commentaire
        $pattern = '~"(?:\\\\.|[^"\\\\\n])*"|\'(?:\\\\.|[^\'\\\\\n])*\'|`(?:\\\\.|[^`\\\\])*`'
            . '|(?<=[(,=:\[!&|?{};])[ \t]*/(?![/*])(?:\\\\.|\[(?:\\\\.|[^\]\\\\\n])*\]|[^/\\\\\n\[])+/[a-z]*'
            . '|//[^\n]*|/\*.*?\*/~s';

        return (string) preg_replace_callback($pattern, static function (array $match): string {
            $isComment = strpos($match[0], '//') === 0 || strpos($match[0], '/*') === 0;
            return $isComment ? (string) preg_replace('/[^\n]/', ' ', $match[0]) : $match[0];
        }, $code);
    }

    /**
     * Source files of a module.
     *
     * @param  string       $root Module directory
     * @return list<string>       Paths relative to the module, sorted
     */
    public static function files(string $root): array
    {
        $directory = new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS);
        $filter    = new RecursiveCallbackFilterIterator($directory, static function (SplFileInfo $file): bool {
            return $file->isDir() ? !in_array($file->getFilename(), self::IGNORED, true) : (bool) preg_match('/(?<!\.min)\.(?:js|php)$/', $file->getFilename());
        });
        $files = [];
        foreach (new RecursiveIteratorIterator($filter) as $file) {
            $files[] = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        }
        sort($files);

        return $files;
    }

    /**
     * Check a module and print the findings.
     *
     * @param  string $root Module directory
     * @return int          0 without finding, 1 with findings
     */
    public static function run(string $root): int
    {
        $root  = rtrim(str_replace('\\', '/', $root), '/');
        $files = is_dir($root) ? self::files($root) : [];
        if (!$files) {
            throw new RuntimeException('aucun fichier .php ou .js lu dans ' . $root);
        }
        $messages = [
            'form'      => 'Formulaire POST sans jeton : ajouter <input type="hidden" name="token" value="\' . newToken() . \'">.',
            'url'       => 'Action dans une adresse sans jeton : ajouter &token=\' . newToken().',
            'ajax'      => 'Appel AJAX sans jeton : envoyer token, lu par window.saturne.toolbox.getToken() ou pose en data-token.',
            'exemption' => 'Exception csrf-exempt sans raison : ecrire pourquoi ce code n\'a pas besoin de jeton.'
        ];
        $count = 0;
        foreach ($files as $file) {
            $code = file_get_contents($root . '/' . $file);
            if ($code === false) {
                throw new RuntimeException('lecture impossible de ' . $file);
            }
            foreach (self::analyse($code, $file) as $finding) {
                $count++;
                echo '::error file=' . $file . ',line=' . $finding['line'] . ',title=Jeton CSRF::' . $messages[$finding['rule']] . "\n";
                echo '    ' . $file . ':' . $finding['line'] . '  ' . substr($finding['text'], 0, 160) . "\n";
            }
        }
        echo $count . ' jeton(s) manquant(s) dans ' . count($files) . " fichiers.\n";

        return $count > 0 ? 1 : 0;
    }
}

// Ne s'execute qu'en ligne de commande, pas quand un test inclut le fichier pour appeler analyse().
$arguments = PHP_SAPI === 'cli' && is_array($_SERVER['argv'] ?? null) ? array_map('strval', $_SERVER['argv']) : [];
if (isset($arguments[0]) && realpath($arguments[0]) === __FILE__) {
    $module = dirname(__DIR__, 2);
    foreach (array_slice($arguments, 1) as $arg) {
        if (preg_match('/^--module=(.+)$/s', $arg, $m)) {
            $module = $m[1];
        } else {
            fwrite(STDERR, 'argument inattendu : ' . $arg . "\n");
            exit(2);
        }
    }
    try {
        exit(SaturneCsrfTokenCheck::run($module));
    } catch (Throwable $e) {
        echo '::error title=Jeton CSRF::' . $e->getMessage() . "\n";
        exit(2);
    }
}
