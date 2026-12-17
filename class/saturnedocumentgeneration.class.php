<?php

/* Copyright (C) 2026 EVARISK
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 */

/**
 * \file    class/saturnedocumentgeneration.class.php
 * \ingroup saturne
 * \brief   Documents generated in the background.
 *
 * The documents box of a page hands its generation to the server instead of waiting for it
 * (js/modules/documentGeneration.js): core/ajax/document_generation.php records a job, then the browser posts the
 * form of the box to its page as before, with the id of the job. saturne.main.inc.php sees that id (bootWorker()):
 * the page answers the browser at once and goes on alone, whatever the browser does next. The generation is the one
 * of the page, unchanged (core/tpl/documents/documents_action.tpl.php or the page's own code), which reports here its
 * steps and its files.
 *
 * Every page of the user reads the jobs, to show where they stand. A job whose request died is posted again by the
 * next page that sees it, and goes on from the step it reached: the steps a request finished are not run again.
 *
 * One JSON file per job in the temp folder of Saturne for the entity, written under the lock jobs.lock; <id>.lock
 * is held by the request running the job as long as it lives.
 */

/**
 * Class SaturneDocumentGeneration
 */
class SaturneDocumentGeneration
{
    public const STATUS_RUNNING = 'running';
    public const STATUS_DONE    = 'done';
    public const STATUS_FAILED  = 'failed';
    public const STATUS_STOPPED = 'stopped';

    /**
     * Requests a job may use: one that dies in the middle is replaced by the next page that sees it, up to this
     * number, so that a step that kills the server does not loop
     */
    public const MAX_WORKERS = 3;

    /** Seconds a job the user never dismissed is kept once it ended, or stopped giving news */
    public const MAX_AGE = 604800;

    /**
     * @var SaturneDocumentGeneration|null Job the current request runs, null when it is not a worker
     */
    private static $current = null;

    /**
     * @var string Folder of the jobs of the entity
     */
    private $dir;

    /**
     * @var string Id of the job the request runs, '' when it is not a worker
     */
    private $jobId = '';

    /**
     * @var resource|null Lock held while the request runs the job
     */
    private $workerLock = null;

    /**
     * Constructor
     */
    public function __construct()
    {
        global $conf;

        $tempDir   = $conf->saturne->multidir_temp[$conf->entity] ?? ($conf->saturne->dir_temp ?? DOL_DATA_ROOT . '/saturne/temp');
        $this->dir = $tempDir . '/documentgeneration';
    }

    /**
     * Return the job the current request runs
     *
     * @return SaturneDocumentGeneration|null Null when the request is not a worker: the page generates as before
     */
    public static function current(): ?SaturneDocumentGeneration
    {
        return self::$current;
    }

    /**
     * Take the job the request was posted for, then answer the browser at once: the rest of the page, its generation,
     * runs without it. A job already run by another request, ended or unknown gets its answer and the page stops
     *
     * @param  User   $user  User of the request
     * @param  string $jobId Id of the job
     * @return void
     */
    public static function bootWorker(User $user, string $jobId): void
    {
        $generation = new self();
        $answer     = $generation->claim($user, $jobId);
        if ($answer !== 'started') {
            self::releaseBrowser(['worker' => $answer]);
            exit;
        }

        self::$current = $generation;

        // The generation writes nothing worth keeping in the session: releasing it lets the user browse meanwhile
        session_write_close();
        ignore_user_abort(true);
        @set_time_limit(0);
        register_shutdown_function([$generation, 'shutdown']);

        // The page redirects once its document is made, but its answer left long before: PHP would log a warning each
        // time. Any other warning goes on to the log
        set_error_handler(static function (int $level, string $message): bool {
            return strpos($message, 'headers already sent') !== false;
        }, E_WARNING);

        self::releaseBrowser(['worker' => 'started']);
    }

    /**
     * Record a new job, for the page of a documents box
     *
     * @param  User                                    $user     User generating
     * @param  string                                  $url      Page of the documents box, path and query
     * @param  array<int, array{name: string, value: string}> $params Fields of the form of the box
     * @param  string                                  $title    Document generated, for the user
     * @param  string                                  $subtitle Object it is generated for, for the user
     * @return array{job: array<string, mixed>, existing: bool}|null The job, or the same one already running; null if KO
     */
    public function start(User $user, string $url, array $params, string $title, string $subtitle = ''): ?array
    {
        global $langs;

        $this->cleanUp();

        // The same form of the same page, already being generated: it is followed instead of being done twice
        $target = md5($url . "\n" . json_encode($params));
        foreach ($this->readAll() as $job) {
            if ($job['status'] === self::STATUS_RUNNING && ($job['target'] ?? '') === $target) {
                return ['job' => $job, 'existing' => true];
            }
        }

        $now = dol_now();
        $job = [
            'id'            => bin2hex(random_bytes(8)),
            'status'        => self::STATUS_RUNNING,
            'title'         => $title,
            'subtitle'      => $subtitle,
            'url'           => $url,
            'params'        => $params,
            'target'        => $target,
            'user'          => (int) $user->id,
            'userName'      => $user->getFullName($langs),
            'created'       => $now,
            'heartbeat'     => $now,
            'ended'         => 0,
            'workers'       => 0,
            'stopRequested' => false,
            'error'         => '',
            'files'         => [],
            // Until the page tells its own steps, the document is the only one
            'steps'         => [self::newStep('document', $title)],
        ];

        $saved = $this->withLock(LOCK_EX, function () use ($job) {
            return $this->save($job);
        });

        return $saved ? ['job' => $job, 'existing' => false] : null;
    }

    /**
     * Return a job
     *
     * @param  string                    $id Id of the job
     * @return array<string, mixed>|null
     */
    public function read(string $id): ?array
    {
        return $this->withLock(LOCK_SH, function () use ($id) {
            return $this->load($id);
        });
    }

    /**
     * Return the jobs a page of the user shows: its own ones, and those of others it follows
     *
     * @param  User          $user     User
     * @param  array<string> $followed Ids of jobs of other users the page follows
     * @return array<int, array<string, mixed>>
     */
    public function listForUser(User $user, array $followed = []): array
    {
        $jobs = array_filter($this->readAll(), function (array $job) use ($user, $followed) {
            return (int) $job['user'] === (int) $user->id || in_array($job['id'], $followed, true);
        });
        usort($jobs, function (array $first, array $second) {
            return $first['created'] <=> $second['created'];
        });

        return $jobs;
    }

    /**
     * Ask a job of the user to stop: its request stops before its next step. A job no request runs stops at once
     *
     * @param  string                    $id   Id of the job
     * @param  User                      $user User
     * @return array<string, mixed>|null       Job, null if it is not one of the user
     */
    public function requestStop(string $id, User $user): ?array
    {
        $job = $this->read($id);
        if ($job === null || (int) $job['user'] !== (int) $user->id) {
            return null;
        }

        $job = $this->update($id, function (array $job) {
            if ($job['status'] === self::STATUS_RUNNING) {
                $job['stopRequested'] = true;
            }
            return $job;
        });

        if (is_array($job) && $job['status'] === self::STATUS_RUNNING && !$this->isWorkerAlive($id)) {
            $job = $this->update($id, function (array $job) {
                return $job['status'] === self::STATUS_RUNNING ? $this->end($job, self::STATUS_STOPPED) : $job;
            });
        }

        return $job;
    }

    /**
     * Dismiss an ended job of the user: it is removed
     *
     * @param  string $id   Id of the job
     * @param  User   $user User
     * @return bool         False if it is not an ended job of the user
     */
    public function dismiss(string $id, User $user): bool
    {
        return (bool) $this->withLock(LOCK_EX, function () use ($id, $user) {
            $job = $this->load($id);
            if ($job === null || (int) $job['user'] !== (int) $user->id || $job['status'] === self::STATUS_RUNNING) {
                return false;
            }

            $this->delete($id);

            return true;
        });
    }

    /**
     * Tell whether a request runs the job
     *
     * @param  string $id Id of the job
     * @return bool
     */
    public function isWorkerAlive(string $id): bool
    {
        $path = $this->path($id, 'lock');
        if ($path === '' || !is_file($path)) {
            return false;
        }

        $handle = @fopen($path, 'c');
        if ($handle === false) {
            return false;
        }

        $isFree = flock($handle, LOCK_EX | LOCK_NB);
        if ($isFree) {
            flock($handle, LOCK_UN);
        }
        fclose($handle);

        return !$isFree;
    }

    /**
     * Return a job as the pages show it
     *
     * @param  array<string, mixed> $job  Job
     * @param  User                 $user User of the page
     * @return array<string, mixed>
     */
    public function toStatus(array $job, User $user): array
    {
        $mine  = (int) $job['user'] === (int) $user->id;
        $steps = [];
        $done  = 0;
        foreach ($job['steps'] as $step) {
            $result  = is_array($step['result'] ?? null) ? $step['result'] : [];
            $steps[] = [
                'label' => $step['label'],
                'depth' => (int) ($step['depth'] ?? 0),
                'state' => $step['state'],
                'error' => $step['error'] ?? '',
                'name'  => $result['name'] ?? '',
                'url'   => $result['url'] ?? '',
            ];
            if ($step['state'] === 'done') {
                $done++;
            }
        }

        $files = [];
        foreach ($job['files'] as $file) {
            $files[] = [
                'name' => $file['name'],
                'url'  => $file['url'],
                'size' => !empty($file['size']) ? self::formatSize((int) $file['size']) : '',
            ];
        }

        return [
            'id'            => $job['id'],
            'status'        => $job['status'],
            'mine'          => $mine,
            'title'         => $job['title'],
            'subtitle'      => $job['subtitle'],
            'userName'      => $job['userName'],
            'created'       => dol_print_date($job['created'], 'dayhour', 'tzuserrel'),
            'createdAt'     => (int) $job['created'],
            // Seconds it ran, or has been running
            'elapsed'       => (int) max(0, ($job['ended'] ?: dol_now()) - $job['created']),
            'workers'       => (int) $job['workers'],
            'workerAlive'   => $job['status'] === self::STATUS_RUNNING && $this->isWorkerAlive($job['id']),
            'stopRequested' => (bool) $job['stopRequested'],
            'error'         => $job['error'],
            'files'         => $files,
            'done'          => $done,
            'total'         => count($steps),
            'steps'         => $steps,
            // The page of the job, and its form: posted again by a page of the user to go on with it
            'url'           => $job['url'],
            'params'        => $mine ? $job['params'] : [],
        ];
    }

    /**
     * Set the steps of the job, for a generation made of several ones: the steps a previous request of the job
     * reached keep their state, under the same key
     *
     * @param  array<int, array{key: string, label: string, depth?: int}> $steps Steps, in their order
     * @return void
     */
    public function plan(array $steps): void
    {
        $this->update($this->jobId, function (array $job) use ($steps) {
            $known = [];
            foreach ($job['steps'] as $step) {
                $known[$step['key']] = $step;
            }

            $job['steps'] = [];
            foreach ($steps as $step) {
                $newStep = self::newStep((string) $step['key'], (string) $step['label'], (int) ($step['depth'] ?? 0));
                if (isset($known[$newStep['key']])) {
                    $newStep['state']  = $known[$newStep['key']]['state'];
                    $newStep['result'] = $known[$newStep['key']]['result'] ?? null;
                }
                $job['steps'][] = $newStep;
            }

            return $job;
        });
    }

    /**
     * Run a step of the job, unless a previous request of the job finished it
     *
     * The callback throws an exception when the step fails: the job fails and the request stops. A step returning
     * ['name' => file name, 'url' => download URL] shows its file
     *
     * @param  string   $key      Key of the step
     * @param  callable $callback Step
     * @return mixed              What the step returned, now or in the previous request
     */
    public function runStep(string $key, callable $callback)
    {
        $step = $this->startStep($key);
        if ($step['state'] === 'done') {
            return $step['result'];
        }

        try {
            $result = $callback();
        } catch (Throwable $exception) {
            $this->abort($exception->getMessage());
        }

        $this->completeStep($key, $result);

        return $result;
    }

    /**
     * Mark a step as running. A stop the user asked for stops the request here
     *
     * @param  string               $key Key of the step
     * @return array<string, mixed>      Step, in the state 'done' if a previous request of the job finished it
     */
    public function startStep(string $key): array
    {
        $current = [];
        $job     = $this->update($this->jobId, function (array $job) use ($key, &$current) {
            if ($job['status'] !== self::STATUS_RUNNING) {
                return $job;
            }
            if ($job['stopRequested']) {
                return $this->end($job, self::STATUS_STOPPED);
            }

            $index = self::findStep($job, $key);
            if ($index === null) {
                $job['steps'][] = self::newStep($key, $key);
                $index          = count($job['steps']) - 1;
            }
            if ($job['steps'][$index]['state'] !== 'done') {
                $job['steps'][$index]['state'] = 'running';
                $job['steps'][$index]['error'] = '';
            }

            $job['heartbeat'] = dol_now();
            $current          = $job['steps'][$index];

            return $job;
        });

        if (!is_array($job) || $job['status'] !== self::STATUS_RUNNING) {
            exit;
        }

        return $current;
    }

    /**
     * Mark a step as done
     *
     * @param  string $key    Key of the step
     * @param  mixed  $result What the step returned, given back to a later request of the job
     * @return void
     */
    public function completeStep(string $key, $result = null): void
    {
        $this->update($this->jobId, function (array $job) use ($key, $result) {
            $index = self::findStep($job, $key);
            if ($index !== null) {
                $job['steps'][$index]['state']  = 'done';
                $job['steps'][$index]['result'] = $result;
            }
            $job['heartbeat'] = dol_now();

            return $job;
        });
    }

    /**
     * End the job with its files, and the request with it
     *
     * @param  array<int, array{name: string, url: string, size?: int}> $files Files generated, the main one first, size in bytes
     * @return never
     */
    public function finish(array $files = []): void
    {
        $this->update($this->jobId, function (array $job) use ($files) {
            $job['files'] = $files;
            return $this->end($job, self::STATUS_DONE);
        });

        exit;
    }

    /**
     * End the job in error, and the request with it
     *
     * @param  string $error Error, for the user
     * @return never
     */
    public function abort(string $error): void
    {
        $this->update($this->jobId, function (array $job) use ($error) {
            return $this->end($job, self::STATUS_FAILED, $error);
        });

        exit;
    }

    /**
     * End of the request running the job: a page that did not end the job itself tells how it went by its
     * messages. A page ending without error generated its document, its documents box lists it
     *
     * @return void
     */
    public function shutdown(): void
    {
        global $langs;

        if ($this->jobId === '') {
            return;
        }

        $lastError = error_get_last();
        $isFatal   = is_array($lastError) && in_array($lastError['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR], true);
        if ($isFatal) {
            dol_syslog(__METHOD__ . ' job ' . $this->jobId . ': ' . $lastError['message'], LOG_ERR);
        }

        // The session is closed, but setEventMessages() still fills it for the request
        $errors = array_filter(array_map('dol_string_nohtmltag', (array) ($_SESSION['dol_events']['errors'] ?? [])));

        $this->update($this->jobId, function (array $job) use ($isFatal, $errors, $langs) {
            if ($job['status'] !== self::STATUS_RUNNING) {
                return $job;
            }
            if ($isFatal) {
                return $this->end($job, self::STATUS_FAILED, $langs->transnoentities('DocumentGenerationServerError'));
            }
            if ($job['stopRequested']) {
                return $this->end($job, self::STATUS_STOPPED);
            }
            if (!empty($errors)) {
                return $this->end($job, self::STATUS_FAILED, implode(' ', $errors));
            }

            return $this->end($job, self::STATUS_DONE);
        });

        $this->releaseWorkerLock();
    }

    /**
     * Take a job for the request
     *
     * @param  User   $user  User of the request
     * @param  string $jobId Id of the job
     * @return string        'started', or why not: 'unknown', 'finished', 'busy'
     */
    private function claim(User $user, string $jobId): string
    {
        global $langs;

        $job = $this->read($jobId);
        if ($job === null || (int) $job['user'] !== (int) $user->id) {
            return 'unknown';
        }
        if ($job['status'] !== self::STATUS_RUNNING) {
            return 'finished';
        }
        if (!$this->acquireWorkerLock($jobId)) {
            return 'busy';
        }

        $langs->load('saturne@saturne');
        $job = $this->update($jobId, function (array $job) use ($langs) {
            if ($job['status'] !== self::STATUS_RUNNING) {
                return $job;
            }

            $job['workers']++;
            $job['heartbeat'] = dol_now();
            if ($job['workers'] > self::MAX_WORKERS) {
                return $this->end($job, self::STATUS_FAILED, $langs->transnoentities('DocumentGenerationInterrupted'));
            }

            return $job;
        });

        if (!is_array($job) || $job['status'] !== self::STATUS_RUNNING) {
            $this->releaseWorkerLock();
            return 'finished';
        }

        $this->jobId = $jobId;

        return 'started';
    }

    /**
     * End a job: the step running takes the state of the end, the steps left are skipped
     *
     * @param  array<string, mixed> $job    Job
     * @param  string               $status STATUS_DONE, STATUS_FAILED or STATUS_STOPPED
     * @param  string               $error  Error, for STATUS_FAILED
     * @return array<string, mixed>
     */
    private function end(array $job, string $status, string $error = ''): array
    {
        foreach ($job['steps'] as &$step) {
            if ($status === self::STATUS_DONE) {
                $step['state'] = 'done';
            } elseif ($step['state'] === 'running' && $status === self::STATUS_FAILED) {
                $step['state'] = 'error';
                $step['error'] = $error;
            } elseif ($step['state'] === 'running' || $step['state'] === 'pending') {
                $step['state'] = 'skipped';
            }
        }
        unset($step);

        $job['status'] = $status;
        $job['error']  = $error;
        $job['ended']  = dol_now();

        return $job;
    }

    /**
     * Return the size of a file as people read it: dol_print_size() stays in kilobytes, an archive of 4.6 MB is
     * clearer than 4748 KB
     *
     * @param  int    $size Size in bytes
     * @return string
     */
    private static function formatSize(int $size): string
    {
        global $langs;

        if ($size < 1048576) {
            return dol_print_size($size, 1, 1);
        }

        return number_format($size / 1048576, 1, $langs->transnoentitiesnoconv('SeparatorDecimal'), '') . ' ' . $langs->transnoentitiesnoconv('Mb');
    }

    /**
     * Return a new step
     *
     * @param  string               $key   Key
     * @param  string               $label Label
     * @param  int                  $depth Indentation in the list of the steps
     * @return array<string, mixed>
     */
    private static function newStep(string $key, string $label, int $depth = 0): array
    {
        return ['key' => $key, 'label' => $label, 'depth' => $depth, 'state' => 'pending', 'error' => '', 'result' => null];
    }

    /**
     * Return the index of a step
     *
     * @param  array<string, mixed> $job Job
     * @param  string               $key Key of the step
     * @return int|null
     */
    private static function findStep(array $job, string $key): ?int
    {
        foreach ($job['steps'] as $index => $step) {
            if ($step['key'] === $key) {
                return $index;
            }
        }

        return null;
    }

    /**
     * Answer the browser now, and drop what the page prints next
     *
     * @param  array<string, mixed> $data Answer
     * @return void
     */
    private static function releaseBrowser(array $data): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        $body = json_encode($data);
        top_httphead('application/json');
        header('Content-Length: ' . strlen($body));
        header('Connection: close');
        echo $body;
        flush();
        if (function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
        }

        ob_start(function () {
            return '';
        }, 4096);
    }

    /**
     * Remove the jobs left: ended long ago, or no request ran them for long
     *
     * @return void
     */
    private function cleanUp(): void
    {
        $limit = dol_now() - self::MAX_AGE;
        foreach ($this->readAll() as $job) {
            $isOld = $job['status'] === self::STATUS_RUNNING ? $job['heartbeat'] < $limit && !$this->isWorkerAlive($job['id']) : $job['ended'] < $limit;
            if ($isOld) {
                $this->withLock(LOCK_EX, function () use ($job) {
                    $this->delete($job['id']);
                });
            }
        }
    }

    /**
     * Return every job of the entity
     *
     * @return array<int, array<string, mixed>>
     */
    private function readAll(): array
    {
        $jobs = $this->withLock(LOCK_SH, function () {
            $jobs = [];
            foreach (glob($this->dir . '/*.json') ?: [] as $path) {
                $job = $this->load(basename($path, '.json'));
                if ($job !== null) {
                    $jobs[] = $job;
                }
            }
            return $jobs;
        });

        return is_array($jobs) ? $jobs : [];
    }

    /**
     * Change a job under the lock
     *
     * @param  string                    $id       Id of the job
     * @param  callable                  $callback Callback, given the job, returning it changed
     * @return array<string, mixed>|null           Job changed, null if not found
     */
    private function update(string $id, callable $callback): ?array
    {
        return $this->withLock(LOCK_EX, function () use ($id, $callback) {
            $job = $this->load($id);
            if ($job === null) {
                return null;
            }

            $job = $callback($job);
            $this->save($job);

            return $job;
        });
    }

    /**
     * Run a callback under the lock of the jobs: shared to read them, exclusive to write them
     *
     * @param  int      $operation LOCK_SH or LOCK_EX
     * @param  callable $callback  Callback
     * @return mixed               What the callback returns, null if the lock cannot be taken
     */
    private function withLock(int $operation, callable $callback)
    {
        if (!is_dir($this->dir) && dol_mkdir($this->dir) < 0) {
            return null;
        }

        $handle = @fopen($this->dir . '/jobs.lock', 'c');
        if ($handle === false) {
            return null;
        }

        try {
            flock($handle, $operation);
            return $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }
    }

    /**
     * Return the path of a file of a job
     *
     * @param  string $id        Id of the job
     * @param  string $extension 'json' or 'lock'
     * @return string            '' for an id that is not one
     */
    private function path(string $id, string $extension): string
    {
        return preg_match('/^[0-9a-f]{16}$/', $id) ? $this->dir . '/' . $id . '.' . $extension : '';
    }

    /**
     * Load a job, the caller holding the lock
     *
     * @param  string                    $id Id of the job
     * @return array<string, mixed>|null
     */
    private function load(string $id): ?array
    {
        $path = $this->path($id, 'json');
        if ($path === '' || !is_file($path)) {
            return null;
        }

        $job = json_decode((string) file_get_contents($path), true);

        return is_array($job) && isset($job['id'], $job['status'], $job['steps']) ? $job : null;
    }

    /**
     * Write a job, the caller holding the lock
     *
     * @param  array<string, mixed> $job Job
     * @return bool
     */
    private function save(array $job): bool
    {
        $path = $this->path($job['id'], 'json');

        return $path !== '' && file_put_contents($path, json_encode($job)) !== false;
    }

    /**
     * Delete the files of a job, the caller holding the lock
     *
     * @param  string $id Id of the job
     * @return void
     */
    private function delete(string $id): void
    {
        foreach (['json', 'lock'] as $extension) {
            $path = $this->path($id, $extension);
            if ($path !== '' && is_file($path)) {
                @unlink($path);
            }
        }
    }

    /**
     * Take the lock of the job for the request, held until its end
     *
     * @param  string $id Id of the job
     * @return bool       False if another request holds it
     */
    private function acquireWorkerLock(string $id): bool
    {
        $path = $this->path($id, 'lock');
        if ($path === '' || (!is_dir($this->dir) && dol_mkdir($this->dir) < 0)) {
            return false;
        }

        $handle = @fopen($path, 'c');
        if ($handle === false) {
            return false;
        }
        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return false;
        }

        $this->workerLock = $handle;

        return true;
    }

    /**
     * Release the lock of the job
     *
     * @return void
     */
    private function releaseWorkerLock(): void
    {
        if ($this->workerLock !== null) {
            flock($this->workerLock, LOCK_UN);
            fclose($this->workerLock);
            $this->workerLock = null;
        }
    }
}
