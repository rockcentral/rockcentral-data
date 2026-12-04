<?php
declare(strict_types=1);

/**
 * Restricted release engine. Readable public source; configuration and receipts
 * live in a server-private installation directory.
 */
require_once __DIR__ . '/multiproject.php';

function ops_config(): array
{
    $file = __DIR__ . '/config.php';
    if (!is_file($file)) {
        throw new RuntimeException('Ops configuration not installed');
    }
    $config = require $file;
    if (!is_array($config)
        || !isset($config['repository'], $config['document_root'], $config['source_branch'])) {
        throw new RuntimeException('Ops configuration invalid');
    }
    return $config;
}

function command(array $argv, ?string $cwd = null): string
{
    $options = ['bypass_shell' => true];
    $process = proc_open(
        array_merge(['/usr/bin/timeout', '75'], $argv),
        [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
        $pipes,
        $cwd,
        null,
        $options
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to launch restricted command');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1], 1048576);
    $stderr = stream_get_contents($pipes[2], 8192);
    fclose($pipes[1]);
    fclose($pipes[2]);
    $code = proc_close($process);
    if ($code !== 0) {
        throw new RuntimeException('Command failed (' . $code . '): ' . substr(trim((string)$stderr), 0, 400));
    }
    return (string)$stdout;
}

function write_json_atomic(string $path, array $record): void
{
    $json = json_encode($record, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) . "\n";
    $tmp = $path . '.' . bin2hex(random_bytes(5)) . '.tmp';
    if (file_put_contents($tmp, $json, LOCK_EX) !== strlen($json)) {
        throw new RuntimeException('Cannot write result');
    }
    chmod($tmp, 0600);
    if (!rename($tmp, $path)) {
        unlink($tmp);
        throw new RuntimeException('Cannot publish result');
    }
}

function record_result(array $result): void
{
    $public = [
        'project' => $result['project'] ?? 'rockcentral-rewards',
        'status' => $result['status'] ?? 'unknown',
        'at' => $result['at'] ?? gmdate(DATE_ATOM),
        'revision' => substr((string)($result['revision'] ?? ''), 0, 12),
        'mode' => $result['mode'] ?? null,
        'message' => $result['message'] ?? null,
    ];
    write_json_atomic(__DIR__ . '/last-status.json', $public);
    write_json_atomic(__DIR__ . '/logs/receipt-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.json', $result);
}

function source_files(): array
{
    // Only these paths can be published. Never deploy test files or private records.
    return [
        'rewards/index.php',
        'rewards/.htaccess',
        'rewards/lib/registration.php',
        'rewards/lib/.htaccess',
        'rewards/assets/rewards.css',
        'rewards/assets/qr.svg',
        'rewards/screen/index.html',
    ];
}

function process_push(string $after): array
{
    $config = ops_config();
    $repo = __DIR__ . '/checkout';
    $url = $config['repository'];
    $branch = $config['source_branch'];
    if ($url !== 'https://github.com/rockcentral/rockcentral-data.git'
        || $branch !== 'feat/rewards-pre-registration-20261203') {
        throw new RuntimeException('Unapproved repository or branch');
    }
    if (!is_dir($repo . '/.git')) {
        command(['/usr/bin/git', 'clone', '--quiet', '--no-checkout', '--depth=1', $url, $repo]);
    }

    // Use the exact signed GitHub push commit, not a mutable latest filename.
    command(['/usr/bin/git', '-C', $repo, 'fetch', '--quiet', '--depth=1', 'origin', 'refs/heads/ops-control']);
    $head = trim(command(['/usr/bin/git', '-C', $repo, 'rev-parse', 'FETCH_HEAD']));
    if (!hash_equals($head, $after)) {
        throw new RuntimeException('Control branch changed before request was processed');
    }

    // A reviewed v2 release request supports any RockCentral-owned website
    // through an exact, signed source revision and explicit file map.
    // Keep the proven Rewards v1 path for existing control requests.
    $multiManifest = null;
    try {
        $multiManifest = command(['/usr/bin/git', '-C', $repo,
            'show', $after . ':deploy-requests/release.json']);
    } catch (RuntimeException $error) {
        // Missing new manifest: retain the existing Rewards release flow.
        // This fallback is only for the v1 control branch.
    }
    if ($multiManifest !== null) {
        $candidate = rc_release_request($multiManifest);
        $lastProject = is_file(__DIR__ . '/last-project-request.json')
            ? json_decode((string)file_get_contents(__DIR__ . '/last-project-request.json'), true)
            : null;
        // A new v2 request takes priority. If it has already run, continue to
        // check the original Rewards request so the pilot still deploys normally.
        if (($lastProject['request_id'] ?? '') !== $candidate['request_id']) {
            return rc_process_release($multiManifest, $config);
        }
    }

    $manifestText = command(['/usr/bin/git', '-C', $repo, 'show', $after . ':deploy-requests/rewards.json']);
    $m = json_decode($manifestText, true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($m) || ($m['project'] ?? '') !== 'rockcentral-rewards'
        || !in_array($m['mode'] ?? '', ['check', 'deploy'], true)
        || !is_string($m['revision'] ?? null)
        || !preg_match('/^[a-f0-9]{40}$/D', $m['revision'])
        || ($m['source_branch'] ?? '') !== $branch
        || !is_string($m['request_id'] ?? null)
        || !preg_match('/^[a-zA-Z0-9_-]{8,80}$/D', $m['request_id'])) {
        throw new RuntimeException('Invalid deployment manifest');
    }
    $previous = is_file(__DIR__ . '/last-request.json')
        ? json_decode((string)file_get_contents(__DIR__ . '/last-request.json'), true)
        : null;
    if (($previous['request_id'] ?? '') === $m['request_id']) {
        return [
            'status' => 'unchanged', 'at' => gmdate(DATE_ATOM),
            'revision' => $m['revision'], 'mode' => $m['mode'], 'message' => 'Already processed',
        ];
    }

    command(['/usr/bin/git', '-C', $repo, 'fetch', '--quiet', '--depth=1', 'origin', 'refs/heads/' . $branch]);
    $revision = trim(command(['/usr/bin/git', '-C', $repo, 'rev-parse', 'FETCH_HEAD']));
    if (!hash_equals($m['revision'], $revision)) {
        throw new RuntimeException('Manifest revision does not match current approved source branch');
    }

    $stage = __DIR__ . '/staging/' . bin2hex(random_bytes(8));
    if (!mkdir($stage, 0700, true)) {
        throw new RuntimeException('Cannot create staging directory');
    }
    $paths = array_merge(source_files(), ['rewards/tests/registration-test.php']);
    foreach ($paths as $path) {
        $destination = $stage . '/' . $path;
        if (!is_dir(dirname($destination)) && !mkdir(dirname($destination), 0700, true)) {
            throw new RuntimeException('Cannot stage directory');
        }
        $data = command(['/usr/bin/git', '-C', $repo, 'show', $revision . ':' . $path]);
        if (file_put_contents($destination, $data) !== strlen($data)) {
            throw new RuntimeException('Cannot stage file');
        }
    }

    command(['/usr/bin/php', '-l', $stage . '/rewards/index.php']);
    command(['/usr/bin/php', '-l', $stage . '/rewards/lib/registration.php']);
    $test = trim(command(['/usr/bin/php', $stage . '/rewards/tests/registration-test.php']));
    if (!str_starts_with($test, 'PASS:')) {
        throw new RuntimeException('Storage regression test did not pass');
    }
    if ($m['mode'] === 'deploy') {
        publish_files($stage, $revision, $m['request_id'], $config);
    }

    write_json_atomic(__DIR__ . '/last-request.json', [
        'request_id' => $m['request_id'], 'revision' => $revision, 'mode' => $m['mode'],
    ]);
    return [
        'status' => $m['mode'] === 'deploy' ? 'deployed' : 'validated',
        'at' => gmdate(DATE_ATOM), 'revision' => $revision, 'mode' => $m['mode'],
        'request_id' => $m['request_id'], 'message' => 'Checks passed',
    ];
}

function publish_files(string $stage, string $revision, string $requestId, array $config): void
{
    $root = realpath($config['document_root']);
    if (!$root || !is_dir($root) || basename($root) !== 'public_html') {
        throw new RuntimeException('Unexpected document root');
    }
    $backup = __DIR__ . '/backups/rewards-' . substr($revision, 0, 12) . '-' . $requestId;
    if (!mkdir($backup, 0700, true)) {
        throw new RuntimeException('Cannot create rollback snapshot');
    }
    $changed = [];
    try {
        foreach (source_files() as $source) {
            $relative = substr($source, strlen('rewards/'));
            $target = $root . '/rewards/' . $relative;
            $parent = dirname($target);
            if (!is_dir($parent) && !mkdir($parent, 0755, true)) {
                throw new RuntimeException('Cannot make public subdirectory');
            }
            if (is_link($target) || is_link($parent)
                || !str_starts_with(realpath($parent) ?: '', $root . '/rewards')) {
                throw new RuntimeException('Unsafe publication path');
            }
            $original = is_file($target) ? file_get_contents($target) : null;
            $new = file_get_contents($stage . '/' . $source);
            if ($new === false) {
                throw new RuntimeException('Staged file disappeared');
            }
            if ($original === $new) {
                continue;
            }
            $backupPath = $backup . '/' . $relative;
            if (!is_dir(dirname($backupPath)) && !mkdir(dirname($backupPath), 0700, true)) {
                throw new RuntimeException('Cannot create backup directory');
            }
            if ($original !== null && file_put_contents($backupPath, $original) !== strlen($original)) {
                throw new RuntimeException('Cannot back up original');
            }
            $temporary = $target . '.rcdeploy-' . bin2hex(random_bytes(5));
            if (file_put_contents($temporary, $new) !== strlen($new) || !chmod($temporary, 0644)
                || !rename($temporary, $target)) {
                throw new RuntimeException('Could not replace public file');
            }
            $changed[] = ['target' => $target, 'backup' => $original === null ? null : $backupPath];
        }
    } catch (Throwable $e) {
        foreach (array_reverse($changed) as $change) {
            if ($change['backup'] === null) {
                @unlink($change['target']);
            } else {
                @copy($change['backup'], $change['target']);
                @chmod($change['target'], 0644);
            }
        }
        throw $e;
    }
}
