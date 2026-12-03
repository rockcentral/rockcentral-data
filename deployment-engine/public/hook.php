<?php
declare(strict_types=1);
// Intentionally small public entrypoint; all secrets and execution remain outside public_html.
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
$private = dirname(__DIR__, 2) . '/rockcentral-ops/engine';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo '{"error":"Method not allowed"}';
    exit;
}
try {
    $config = require $private . '/config.php';
    if (!is_array($config) || !is_string($config['webhook_secret'] ?? null)
        || strlen($config['webhook_secret']) < 32) {
        throw new RuntimeException('Missing webhook configuration');
    }
    $length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($length < 1 || $length > 131072) {
        http_response_code(413);
        echo '{"error":"Invalid payload size"}';
        exit;
    }
    $body = file_get_contents('php://input');
    $signature = (string)($_SERVER['HTTP_X_HUB_SIGNATURE_256'] ?? '');
    $expected = 'sha256=' . hash_hmac('sha256', $body, $config['webhook_secret']);
    if (!hash_equals($expected, $signature)) {
        http_response_code(401);
        echo '{"error":"Invalid signature"}';
        exit;
    }
    if (($_SERVER['HTTP_X_GITHUB_EVENT'] ?? '') === 'ping') {
        echo '{"status":"ready"}';
        exit;
    }
    if (($_SERVER['HTTP_X_GITHUB_EVENT'] ?? '') !== 'push') {
        http_response_code(202);
        echo '{"status":"ignored"}';
        exit;
    }
    $event = json_decode($body, true, 512, JSON_THROW_ON_ERROR);
    $after = $event['after'] ?? null;
    if (!is_array($event) || ($event['repository']['full_name'] ?? '') !== 'rockcentral/rockcentral-data'
        || ($event['ref'] ?? '') !== 'refs/heads/ops-control'
        || ($event['deleted'] ?? false)
        || !is_string($after)
        || !preg_match('/^[a-f0-9]{40}$/D', $after)) {
        http_response_code(202);
        echo '{"status":"ignored"}';
        exit;
    }
    $queue = $private . '/queue/' . $after . '.json';
    $fh = @fopen($queue, 'x');
    if ($fh) {
        chmod($queue, 0600);
        fwrite($fh, json_encode(['after' => $after, 'at' => gmdate(DATE_ATOM)], JSON_THROW_ON_ERROR));
        fclose($fh);
    } elseif (!is_file($queue) && !is_file($private . '/processed/' . basename($queue))) {
        throw new RuntimeException('Unable to queue deployment');
    }
    http_response_code(202);
    echo '{"status":"queued"}';
    // Run without cron. If spawning is unavailable, the queue remains for CLI recovery.
    $cmd = 'nohup /usr/bin/php ' . escapeshellarg($private . '/worker.php')
        . ' >/dev/null 2>&1 < /dev/null &';
    exec($cmd);
} catch (Throwable $error) {
    error_log('RockCentral deploy hook: ' . $error->getMessage());
    http_response_code(503);
    echo '{"error":"Deployment service unavailable"}';
}
