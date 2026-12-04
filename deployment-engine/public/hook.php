<?php
declare(strict_types=1);
// Intentionally small public entrypoint; all secrets and execution remain outside public_html.
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
header('Content-Type: application/json; charset=utf-8');
$private = dirname(__DIR__, 2) . '/rockcentral-ops/engine';
function record_delivery(string $private, string $state): void {
    // One bounded private diagnostics record. Never log request bodies, headers or secrets.
    $path = $private . '/last-delivery.json';
    if (!is_dir($private) || !in_array($state, ['invalid-signature','authenticated-ping','ignored-event','queued','error'], true)) return;
    $line = json_encode(['state' => $state, 'at' => gmdate(DATE_ATOM)], JSON_THROW_ON_ERROR) . "\n";
    $tmp = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (file_put_contents($tmp, $line, LOCK_EX) !== strlen($line)) return;
    chmod($tmp, 0600);
    if (!rename($tmp, $path)) @unlink($tmp);
}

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
        record_delivery($private, 'invalid-signature');
        http_response_code(401);
        echo '{"error":"Invalid signature"}';
        exit;
    }
    if (($_SERVER['HTTP_X_GITHUB_EVENT'] ?? '') === 'ping') {
        record_delivery($private, 'authenticated-ping');
        echo '{"status":"ready"}';
        exit;
    }
    if (($_SERVER['HTTP_X_GITHUB_EVENT'] ?? '') !== 'push') {
        record_delivery($private, 'ignored-event');
        http_response_code(202);
        echo '{"status":"ignored"}';
        exit;
    }
    // GitHub can send application/json or application/x-www-form-urlencoded.
    // Verify HMAC over the original raw body above, before parsing either form.
    $mediaType = strtolower(trim(explode(';', (string)($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
    if ($mediaType === 'application/json') {
        $jsonPayload = $body;
    } elseif ($mediaType === 'application/x-www-form-urlencoded') {
        parse_str($body, $fields);
        $jsonPayload = $fields['payload'] ?? null;
        if (!is_string($jsonPayload)) {
            throw new RuntimeException('Form payload missing');
        }
    } else {
        http_response_code(415);
        echo '{"error":"Unsupported webhook content type"}';
        exit;
    }
    $event = json_decode($jsonPayload, true, 512, JSON_THROW_ON_ERROR);
    $after = $event['after'] ?? null;
    if (!is_array($event) || ($event['repository']['full_name'] ?? '') !== 'rockcentral/rockcentral-data'
        || ($event['ref'] ?? '') !== 'refs/heads/ops-control'
        || ($event['deleted'] ?? false)
        || !is_string($after)
        || !preg_match('/^[a-f0-9]{40}$/D', $after)) {
        record_delivery($private, 'ignored-event');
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
    record_delivery($private, 'queued');
    http_response_code(202);
    echo '{"status":"queued"}';
    // Run without cron. If spawning is unavailable, the queue remains for CLI recovery.
    $cmd = 'nohup /usr/bin/php ' . escapeshellarg($private . '/worker.php')
        . ' >/dev/null 2>&1 < /dev/null &';
    exec($cmd);
} catch (Throwable $error) {
    record_delivery($private, 'error');
    // Private diagnostic only. Do not return exceptions or signed payloads to callers.
    $detail = gmdate(DATE_ATOM) . ' ' . get_class($error) . ': ' . substr($error->getMessage(), 0, 600) . "\n";
    @file_put_contents($private . '/last-hook-error.log', $detail, LOCK_EX);
    @chmod($private . '/last-hook-error.log', 0600);
    error_log('RockCentral deploy hook: ' . $error->getMessage());
    http_response_code(503);
    echo '{"error":"Deployment service unavailable"}';
}
