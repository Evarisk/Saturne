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
 * \file    class/saturnereleasenotes.class.php
 * \ingroup saturne
 * \brief   Release notes of a module, read from its GitHub releases, for the modal of the module index
 *          (core/tpl/modal/modal_release_notes.tpl.php, core/ajax/release_notes.php, js/modules/releaseNotes.js)
 */

/**
 * Release notes of a module
 *
 * The GitHub API answers 60 calls per hour and per address without a token, and several instances often share a
 * server: the releases are asked at most once every CACHE_LIFETIME per repository, then kept in the temporary
 * directory of Saturne for every entity. A list read before still serves when GitHub does not answer.
 */
class SaturneReleaseNotes
{
    /**
     * Seconds a downloaded list serves before GitHub is asked again
     */
    public const CACHE_LIFETIME = 21600;

    /**
     * Seconds between two calls to GitHub, after a failure or for a list without the installed version
     */
    public const RETRY_DELAY = 600;

    /**
     * Releases asked per page, the maximum of the API
     */
    public const PER_PAGE = 100;

    /**
     * Pages read at most
     */
    public const MAX_PAGES = 5;

    /**
     * Format of the cache files: a list written by another way of reading the releases is downloaded again
     */
    public const CACHE_FORMAT = 1;

    /**
     * @var string Owner of the repository on GitHub
     */
    public $owner;

    /**
     * @var string Repository on GitHub
     */
    public $repository;

    /**
     * @var string Directory of the cache files, none without it
     */
    public $cacheDirectory;

    /**
     * @var string Error of the last call to GitHub
     */
    public $error = '';

    /**
     * Constructor
     *
     * @param string $owner          Owner of the repository on GitHub, the editor of the module
     * @param string $repository     Repository on GitHub
     * @param string $cacheDirectory Directory of the cache files
     */
    public function __construct(string $owner, string $repository, string $cacheDirectory = '')
    {
        $this->owner          = strtolower($owner);
        $this->repository     = strtolower($repository);
        $this->cacheDirectory = $cacheDirectory;
    }

    /**
     * Whether a name can be an owner or a repository on GitHub
     *
     * @param  string $name Name to check
     * @return bool
     */
    public static function isValidName(string $name): bool
    {
        return preg_match('/^[A-Za-z0-9][A-Za-z0-9_.-]{0,99}$/', $name) === 1;
    }

    /**
     * Page of the releases on GitHub
     *
     * @return string
     */
    public function getReleasesUrl(): string
    {
        return 'https://github.com/' . $this->owner . '/' . $this->repository . '/releases';
    }

    /**
     * Releases of the repository, the most recent first
     *
     * A list without the installed version is asked again after RETRY_DELAY instead of CACHE_LIFETIME: the module has
     * just been updated, its release was published after the last call
     *
     * @param  string $installedVersion Version of the module installed
     * @return array{releases: list<array{tag: string, title: string, date: string, prerelease: bool, url: string, body: string}>, fetchedAt: int, stale: bool}|null Null when no list could be read, see $error
     */
    public function fetchReleases(string $installedVersion = ''): ?array
    {
        $now   = time();
        $cache = $this->readCache();

        $expired = $cache === null || $now - $cache['fetchedAt'] > self::CACHE_LIFETIME;
        $missing = $cache !== null && $installedVersion !== '' && !self::hasTag($cache['releases'], $installedVersion);
        $allowed = $cache === null || $now - $cache['checkedAt'] > self::RETRY_DELAY;

        if (($expired || $missing) && $allowed) {
            $cache = $cache ?? ['releases' => [], 'fetchedAt' => 0, 'checkedAt' => 0, 'etag' => ''];

            $cache['checkedAt'] = $now;
            $answer             = $this->download($cache['releases'] !== [] ? $cache['etag'] : '');
            if ($answer !== null) {
                if ($answer['modified']) {
                    $cache['releases'] = $answer['releases'];
                    $cache['etag']     = $answer['etag'];
                }
                $cache['fetchedAt'] = $now;
            }
            $this->writeCache($cache);
        }

        if ($cache === null || ($cache['releases'] === [] && $cache['fetchedAt'] === 0)) {
            if ($this->error === '') {
                $this->error = 'GitHub was not reached in the last ' . self::RETRY_DELAY . ' seconds';
            }
            return null;
        }

        return [
            'releases'  => $cache['releases'],
            'fetchedAt' => $cache['fetchedAt'],
            'stale'     => $now - $cache['fetchedAt'] > self::CACHE_LIFETIME,
        ];
    }

    /**
     * Whether a list holds a release
     *
     * @param  array<int, array<string, mixed>> $releases Releases
     * @param  string                           $tag      Tag of the release
     * @return bool
     */
    public static function hasTag(array $releases, string $tag): bool
    {
        foreach ($releases as $release) {
            if (($release['tag'] ?? '') === $tag) {
                return true;
            }
        }

        return false;
    }

    /**
     * Releases of an answer of the GitHub API, the drafts left out
     *
     * The heading on the first line of the notes ("# [DigiQuali] [23.5.0] - Feature - Fix") becomes the title of
     * the release, without the module and the version that the modal already shows; the notes go on without it.
     * GitHub gives them the most recent first
     *
     * @param  array<int|string, mixed> $items Releases of the answer
     * @return list<array{tag: string, title: string, date: string, prerelease: bool, url: string, body: string}>
     */
    public static function normalize(array $items): array
    {
        $releases = [];
        foreach ($items as $item) {
            if (!is_array($item) || !empty($item['draft']) || !is_string($item['tag_name'] ?? null) || $item['tag_name'] === '') {
                continue;
            }

            $tag  = $item['tag_name'];
            $name = is_string($item['name'] ?? null) ? trim($item['name']) : '';
            $body = is_string($item['body'] ?? null) ? str_replace(["\r\n", "\r"], "\n", $item['body']) : '';

            $split = self::splitTitle($body, $tag);
            $title = $split['title'] !== '' ? $split['title'] : self::titleFromName($name, $tag);

            $releases[] = [
                'tag'        => $tag,
                'title'      => $title,
                'date'       => (string) ($item['published_at'] ?? ($item['created_at'] ?? '')),
                'prerelease' => !empty($item['prerelease']),
                'url'        => is_string($item['html_url'] ?? null) ? $item['html_url'] : '',
                'body'       => $split['body'],
            ];
        }

        return $releases;
    }

    /**
     * Title of a release from the heading of its notes
     *
     * @param  string $body Notes of the release, in Markdown
     * @param  string $tag  Tag of the release
     * @return array{title: string, body: string} Title, empty without heading, and the notes without the heading
     */
    public static function splitTitle(string $body, string $tag): array
    {
        // Only the heading of the release ("[Module] [Version] - ...", or "[Version](link to the comparison)" in the
        // oldest ones): a section heading opening the notes ("## Added") stays in them
        $lines = explode("\n", ltrim($body, "\n"));
        if (!preg_match('/^#{1,6}\s+((\s*\[[^\]]*\](\([^)]*\))?)+)(.*)$/', trim($lines[0]), $matches)) {
            return ['title' => '', 'body' => $body];
        }

        $title = trim((string) preg_replace('/^\s*[-–—:|\/]+\s*/u', '', $matches[4]));
        if ($title === $tag || $title === 'v' . $tag) {
            $title = '';
        }

        array_shift($lines);

        return ['title' => $title, 'body' => ltrim(implode("\n", $lines), "\n")];
    }

    /**
     * Title of a release from its name, for the releases whose notes have no heading
     *
     * The name often repeats the module and the version ("DigiQuali 21.2.0 - Feature"): what precedes the version goes
     * with it. A date alone ("DigiRisk Release 9.5.0 - 31/08/2022") is no title, the modal already shows the date
     *
     * @param  string $name Name of the release
     * @param  string $tag  Tag of the release
     * @return string
     */
    public static function titleFromName(string $name, string $tag): string
    {
        $position = strpos($name, $tag);
        if ($position !== false) {
            $name = trim((string) preg_replace('/^\s*[-–—:|\/]+\s*/u', '', substr($name, $position + strlen($tag))));
        }
        if ($name === $tag || preg_match('/^[\d\s\/.\-]*$/', $name)) {
            return '';
        }

        return $name;
    }

    /**
     * Releases holding every word searched, in their version, title or notes, case and accents ignored
     *
     * @param  array<int, array<string, mixed>> $releases Releases
     * @param  string                           $search   Words searched
     * @return list<array<string, mixed>>
     */
    public static function filter(array $releases, string $search): array
    {
        $words = array_filter(preg_split('/\s+/u', self::fold($search)) ?: [], static function ($word) {
            return $word !== '';
        });
        if ($words === []) {
            return array_values($releases);
        }

        $found = [];
        foreach ($releases as $release) {
            $text = self::fold(($release['tag'] ?? '') . ' ' . ($release['title'] ?? '') . ' ' . ($release['body'] ?? ''));
            foreach ($words as $word) {
                if (strpos($text, $word) === false) {
                    continue 2;
                }
            }
            $found[] = $release;
        }

        return $found;
    }

    /**
     * Text in lower case and without accents, for the search
     *
     * @param  string $text Text
     * @return string
     */
    public static function fold(string $text): string
    {
        $text = function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);

        return strtr($text, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'å' => 'a',
            'ç' => 'c',
            'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ì' => 'i',
            'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'õ' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u',
            'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae',
            '’' => "'",
        ]);
    }

    /**
     * Notes of a release in HTML
     *
     * Issue numbers at the head of a list item ("- #123 fix: ...") mean nothing outside GitHub: they go, as before.
     * The notes hold raw HTML (images with a width) that the safe mode of Parsedown would escape: they are rendered
     * whole, then cleaned of any script by dol_htmlwithnojs(). Links open in a new tab, images load when reached
     *
     * @param  string $body Notes of the release, in Markdown
     * @return string
     */
    public static function render(string $body): string
    {
        if (!class_exists('Parsedown')) {
            require_once DOL_DOCUMENT_ROOT . '/includes/parsedown/Parsedown.php';
        }

        $body = (string) preg_replace('/^(\s*[-*]\s+)#\d{1,5}\b\s*/m', '$1', $body);
        $html = (string) (new Parsedown())->text($body);
        $html = dol_htmlwithnojs($html);

        $html = (string) preg_replace('/<a\s(?![^>]*\btarget=)/i', '<a target="_blank" rel="noopener noreferrer" ', $html);

        return (string) preg_replace('/<img\s(?![^>]*\bloading=)/i', '<img loading="lazy" ', $html);
    }

    /**
     * Ask GitHub for the releases
     *
     * @param  string $etag Tag of the list known, GitHub then answers 304 when it did not change
     * @return array{modified: bool, releases: list<array{tag: string, title: string, date: string, prerelease: bool, url: string, body: string}>, etag: string}|null Null on failure, see $error
     */
    protected function download(string $etag): ?array
    {
        require_once DOL_DOCUMENT_ROOT . '/core/lib/geturl.lib.php';

        $releases = [];
        $newEtag  = '';
        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $headers = ['Accept: application/vnd.github+json', 'X-GitHub-Api-Version: 2022-11-28'];
            if ($page === 1 && $etag !== '') {
                $headers[] = 'If-None-Match: ' . $etag;
            }

            $pageEtag = '';
            $options  = [
                CURLOPT_HEADERFUNCTION => static function ($handle, string $header) use (&$pageEtag): int {
                    if (stripos($header, 'etag:') === 0) {
                        $pageEtag = trim(substr($header, 5));
                    }
                    return strlen($header);
                },
            ];

            $url    = 'https://api.github.com/repos/' . rawurlencode($this->owner) . '/' . rawurlencode($this->repository) . '/releases?per_page=' . self::PER_PAGE . '&page=' . $page;
            $answer = getURLContent($url, 'GET', '', 1, $headers, ['https'], 0, -1, 5, 15, $options);
            $code   = (int) ($answer['http_code'] ?? 0);

            if ($page === 1 && $code === 304) {
                return ['modified' => false, 'releases' => [], 'etag' => $etag];
            }
            if ($code !== 200) {
                $this->error = 'GitHub answered ' . $code . (!empty($answer['curl_error_msg']) ? ' (' . $answer['curl_error_msg'] . ')' : '') . ' for ' . $url;
                dol_syslog(__METHOD__ . ' ' . $this->error, LOG_WARNING);
                return null;
            }

            $items = json_decode((string) ($answer['content'] ?? ''), true);
            if (!is_array($items)) {
                $this->error = 'GitHub answered something else than a list for ' . $url;
                dol_syslog(__METHOD__ . ' ' . $this->error, LOG_WARNING);
                return null;
            }

            if ($page === 1) {
                $newEtag = $pageEtag;
            }
            $releases = array_merge($releases, self::normalize($items));
            if (count($items) < self::PER_PAGE) {
                break;
            }
        }

        return ['modified' => true, 'releases' => $releases, 'etag' => $newEtag];
    }

    /**
     * Path of the cache file of the repository
     *
     * @return string Empty without cache directory
     */
    protected function getCacheFile(): string
    {
        if ($this->cacheDirectory === '') {
            return '';
        }

        return $this->cacheDirectory . '/' . $this->owner . '-' . $this->repository . '.json';
    }

    /**
     * List read before
     *
     * @return array{releases: list<array{tag: string, title: string, date: string, prerelease: bool, url: string, body: string}>, fetchedAt: int, checkedAt: int, etag: string}|null
     */
    protected function readCache(): ?array
    {
        $file = $this->getCacheFile();
        if ($file === '' || !is_readable($file)) {
            return null;
        }

        $cache = json_decode((string) file_get_contents($file), true);
        if (!is_array($cache) || !is_array($cache['releases'] ?? null) || ($cache['format'] ?? 0) !== self::CACHE_FORMAT) {
            return null;
        }

        return [
            'releases'  => array_values($cache['releases']),
            'fetchedAt' => (int) ($cache['fetchedAt'] ?? 0),
            'checkedAt' => (int) ($cache['checkedAt'] ?? 0),
            'etag'      => (string) ($cache['etag'] ?? ''),
        ];
    }

    /**
     * Keep the list for the next calls
     *
     * @param  array<string, mixed> $cache List and dates of the calls
     * @return void
     */
    protected function writeCache(array $cache): void
    {
        $file = $this->getCacheFile();
        if ($file === '') {
            return;
        }

        if (!is_dir($this->cacheDirectory)) {
            dol_mkdir($this->cacheDirectory);
        }

        // Written aside then renamed: a page reading the file meanwhile never gets half of it
        $temporary = $file . '.' . getmypid() . '.tmp';
        if (file_put_contents($temporary, (string) json_encode(['format' => self::CACHE_FORMAT] + $cache)) !== false) {
            @rename($temporary, $file);
        }
    }
}
