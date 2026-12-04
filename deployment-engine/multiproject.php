<?php
declare(strict_types=1);

/**
 * RockCentral Ops v2: project-agnostic, file-only release support.
 * Loaded by the original signed webhook worker. No HTTP entrypoint.
 *
 * The signed ops-control commit authorises a single exact source revision and
 * explicit file map. Source repositories must belong to the RockCentral account.
 * This adapter deliberately does not run migrations or accept shell commands.
 */

function rc_release_path(string $value, bool $target = false): string
{
    if ($value === '' || strlen($value) > 320 || str_contains($value, '\\')
        || str_starts_with($value, '/') || str_contains($value, '//')
        || preg_match('/[\x00-\x1f\x7f]/', $value)) {
        throw new RuntimeException('Invalid release path');
    }
    $segments = explode('/', $value);
    foreach ($segments as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..'
            || (!preg_match('/^[a-zA-Z0-9_.@ -]+$/D', $segment))
            || (str_starts_with($segment, '.') && $segment !== '.htaccess')) {
            throw new RuntimeException('Unsafe release path');
        }
    }
    if ($target) {
        if (in_array(strtolower($segments[0]), ['rc-ops', 'cgi-bin', '.well-known'], true)) {
            throw new RuntimeException('Protected deployment destination');
        }
        foreach ($segments as $segment) {
            if (in_array(strtolower($segment), ['.env', '.git', 'rockcentral-private', 'private', 'config.php'], true)) {
                throw new RuntimeException('Protected file or directory');
            }
        }
    }
    return $value;
}

function rc_release_request(string $json): array
{
    $request = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($request) || ($request['schema'] ?? null) !== 2
        || !is_string($request['project'] ?? null)
        || !preg_match('/^[a-z][a-z0-9-]{1,49}$/D', $request['project'])
        || !in_array($request['mode'] ?? null, ['check', 'deploy'], true)
        || !is_string($request['request_id'] ?? null)
        || !preg_match('/^[a-zA-Z0-9_-]{8,80}$/D', $request['request_id'])
        || !is_string($request['revision'] ?? null)
        || !preg_match('/^[a-f0-9]{40}$/D', $request['revision'])
        || !is_string($request['repository'] ?? null)
        || !preg_match('#^rockcentral/[a-zA-Z0-9._-]{1,80}$#D', $request['repository'])
        || !is_string($request['source_branch'] ?? null)
        || !preg_match('#^[a-zA-Z0-9][a-zA-Z0-9._/-]{0,150}$#D', $request['source_branch'])
        || str_contains($request['source_branch'], '..')
        || str_contains($request['source_branch'], '//')
        || str_ends_with($request['source_branch'], '/')
        || !is_array($request['files'] ?? null)
        || count($request['files']) < 1 || count($request['files']) > 100) {
        throw new RuntimeException('Invalid project release manifest');
    }
    $destinations = [];
    foreach ($request['files'] as $entry) {
        if (!is_array($entry) || !is_string($entry['source'] ?? null)
            || !is_string($entry['target'] ?? null)) {
            throw new RuntimeException('Release file mapping incomplete');
        }
        rc_release_path($entry['source']);
        $destination = rc_release_path($entry['target'], true);
        if (isset($destinations[$destination])) {
            throw new RuntimeException('Duplicate release destination');
        }
        $destinations[$destination] = true;
        if (isset($entry['sha256']) && (!is_string($entry['sha256'])
            || !preg_match('/^[a-f0-9]{64}$/D', $entry['sha256']))) {
            throw new RuntimeException('Invalid file digest');
        }
    }
    return $request;
}

/** Reject symlinked parent directories including nested ancestors. */
function rc_ensure_parent(string $root, string $relative): string
{
    $segments = explode('/', dirname($relative));
    $path = $root;
    foreach ($segments as $segment) {
        if ($segment === '.') continue;
        $path .= '/' . $segment;
        if (is_link($path)) throw new RuntimeException('Symlinked release directory');
        if (!is_dir($path) && !mkdir($path, 0755)) {
            throw new RuntimeException('Could not create release directory');
        }
        if (is_link($path) || !is_dir($path)) {
            throw new RuntimeException('Invalid release directory');
        }
    }
    return dirname($root . '/' . $relative);
}

/**
 * Stage is keyed by target-relative paths; no user-controlled command executes.
 * The existing hosting webroot is the only permissible destination.
 */
function rc_publish_release(string $stage, array $request, array $config): void
{
    $root = realpath((string)($config['document_root'] ?? ''));
    if (!$root || !is_dir($root) || basename($root) !== 'public_html') {
        throw new RuntimeException('Unexpected document root');
    }
    $backupBase = __DIR__ . '/backups';
    if (!is_dir($backupBase) && !mkdir($backupBase, 0700, true)) {
        throw new RuntimeException('Cannot prepare release backups');
    }
    $backup = $backupBase . '/project-' . $request['project'] . '-'
        . substr($request['revision'], 0, 12) . '-' . $request['request_id'];
    if (!mkdir($backup, 0700)) throw new RuntimeException('Could not create release snapshot');
    $changes = [];
    try {
        foreach ($request['files'] as $entry) {
            $relative = rc_release_path($entry['target'], true);
            $target = $root . '/' . $relative;
            rc_ensure_parent($root, $relative);
            if (is_link($target) || (file_exists($target) && !is_file($target))) {
                throw new RuntimeException('Unsafe release target');
            }
            $candidate = $stage . '/' . $relative;
            if (!is_file($candidate) || is_link($candidate)) {
                throw new RuntimeException('Release staging file missing');
            }
            $new = file_get_contents($candidate);
            if ($new === false) throw new RuntimeException('Cannot read release candidate');
            $old = is_file($target) ? file_get_contents($target) : null;
            if (is_file($target) && $old === false) throw new RuntimeException('Cannot back up target');
            if ($new === $old) continue;

            $snapshot = $backup . '/' . $relative;
            if (!is_dir(dirname($snapshot)) && !mkdir(dirname($snapshot), 0700, true)) {
                throw new RuntimeException('Cannot create snapshot directory');
            }
            if ($old !== null && file_put_contents($snapshot, $old, LOCK_EX) !== strlen($old)) {
                throw new RuntimeException('Snapshot write failed');
            }
            if ($old !== null) chmod($snapshot, 0600);

            $temp = $target . '.rcdeploy-' . bin2hex(random_bytes(6));
            try {
                if (file_put_contents($temp, $new, LOCK_EX) !== strlen($new)
                    || !chmod($temp, 0644)
                    || !rename($temp, $target)) {
                    throw new RuntimeException('Could not publish release file');
                }
            } finally {
                if (is_file($temp)) unlink($temp);
            }
            $changes[] = ['target' => $target, 'old' => $old, 'snapshot' => $snapshot];
        }
    } catch (Throwable $error) {
        foreach (array_reverse($changes) as $change) {
            if ($change['old'] === null) {
                @unlink($change['target']);
            } else {
                @copy($change['snapshot'], $change['target']);
                @chmod($change['target'], 0644);
            }
        }
        throw $error;
    }
}

function rc_process_release(string $manifestText, array $config): array
{
    $request = rc_release_request($manifestText);
    $previousPath = __DIR__ . '/last-project-request.json';
    $previous = is_file($previousPath)
        ? json_decode((string)file_get_contents($previousPath), true) : null;
    if (($previous['request_id'] ?? '') === $request['request_id']) {
        return ['project' => $request['project'], 'status' => 'unchanged',
            'at' => gmdate(DATE_ATOM), 'revision' => $request['revision'],
            'mode' => $request['mode'], 'message' => 'Already processed'];
    }

    $repo = __DIR__ . '/project-checkouts/' . $request['project'];
    if (!is_dir(dirname($repo)) && !mkdir(dirname($repo), 0700, true)) {
        throw new RuntimeException('Cannot prepare project checkout');
    }
    $url = 'https://github.com/' . $request['repository'] . '.git';
    if (!is_dir($repo . '/.git')) {
        command(['/usr/bin/git', 'clone', '--quiet', '--no-checkout', '--depth=1', $url, $repo]);
    } else {
        $existing = trim(command(['/usr/bin/git', '-C', $repo, 'remote', 'get-url', 'origin']));
        if (!hash_equals($url, $existing)) throw new RuntimeException('Project repository changed');
    }
    command(['/usr/bin/git', '-C', $repo, 'fetch', '--quiet', '--depth=1',
        'origin', 'refs/heads/' . $request['source_branch']]);
    $head = trim(command(['/usr/bin/git', '-C', $repo, 'rev-parse', 'FETCH_HEAD']));
    if (!hash_equals($request['revision'], $head)) {
        throw new RuntimeException('Requested revision is not the reviewed source branch head');
    }

    $stage = __DIR__ . '/staging/' . bin2hex(random_bytes(10));
    if (!mkdir($stage, 0700, true)) throw new RuntimeException('Cannot stage release');
    foreach ($request['files'] as $entry) {
        $source = rc_release_path($entry['source']);
        $target = rc_release_path($entry['target'], true);
        $dest = $stage . '/' . $target;
        if (!is_dir(dirname($dest)) && !mkdir(dirname($dest), 0700, true)) {
            throw new RuntimeException('Cannot stage release subdirectory');
        }
        $contents = command(['/usr/bin/git', '-C', $repo, 'show',
            $request['revision'] . ':' . $source]);
        if (strlen($contents) > 1048576) throw new RuntimeException('Oversize release file');
        if (isset($entry['sha256']) && !hash_equals($entry['sha256'], hash('sha256', $contents))) {
            throw new RuntimeException('Release content digest mismatch');
        }
        if (file_put_contents($dest, $contents, LOCK_EX) !== strlen($contents)) {
            throw new RuntimeException('Could not stage source file');
        }
        if (str_ends_with(strtolower($target), '.php')) {
            command(['/usr/bin/php', '-l', $dest]);
        }
    }
    if ($request['mode'] === 'deploy') rc_publish_release($stage, $request, $config);
    write_json_atomic($previousPath, ['request_id' => $request['request_id'],
        'project' => $request['project'], 'revision' => $request['revision'],
        'mode' => $request['mode']]);
    return ['project' => $request['project'],
        'status' => $request['mode'] === 'deploy' ? 'deployed' : 'validated',
        'at' => gmdate(DATE_ATOM), 'revision' => $request['revision'],
        'mode' => $request['mode'], 'request_id' => $request['request_id'],
        'message' => 'Project file checks passed'];
}
