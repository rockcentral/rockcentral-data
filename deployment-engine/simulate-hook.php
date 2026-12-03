<?php
declare(strict_types=1);
// CLI-only signed webhook test; credentials are never printed.
if (PHP_SAPI !== 'cli' || !isset($argv[1]) || !preg_match('/^[a-f0-9]{40}$/D', $argv[1])) {
    fwrite(STDERR, "Usage: php simulate-hook.php <ops-control-head-sha>\n");
    exit(2);
}
$scenario = $argv[2] ?? 'valid';
if (!in_array($scenario, ['valid', 'form', 'wrong-ref', 'wrong-repo', 'bad-signature', 'ping'], true)) { fwrite(STDERR, "Unknown test scenario\n"); exit(2); }
$config = require __DIR__ . '/config.php';
$body = json_encode([
    'after' => $argv[1],
    'ref' => $scenario === 'wrong-ref' ? 'refs/heads/main' : 'refs/heads/ops-control',
    'deleted' => false,
    'repository' => ['full_name' => $scenario === 'wrong-repo' ? 'rockcentral/other-project' : 'rockcentral/rockcentral-data'],
], JSON_THROW_ON_ERROR);
$mime = $scenario === 'form' ? 'application/x-www-form-urlencoded' : 'application/json';
if ($scenario === 'form') $body = http_build_query(['payload' => $body]);
$signature = 'sha256=' . hash_hmac('sha256', $body, $config['webhook_secret']);
if ($scenario === 'bad-signature') $signature = 'sha256=' . str_repeat('0', 64);
$curl = curl_init('https://rockcentralpromotions.com/rc-ops/hook.php');
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => [
        'Content-Type: ' . $mime,
        'X-GitHub-Event: ' . ($scenario === 'ping' ? 'ping' : 'push'),
        'X-Hub-Signature-256: ' . $signature,
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 20,
    CURLOPT_FOLLOWLOCATION => false,
]);
$response = curl_exec($curl);
$http = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
$error = curl_error($curl);
curl_close($curl);
$expectedStatus = $scenario === 'bad-signature' ? 401 : ($scenario === 'ping' ? 200 : 202);
if ($http !== $expectedStatus) {
    fwrite(STDERR, "Hook test failed: HTTP $http " . substr($error, 0, 160) . "\n");
    exit(1);
}
echo "Hook scenario $scenario accepted: HTTP $http\n";
