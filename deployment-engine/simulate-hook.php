<?php
declare(strict_types=1);
// CLI-only signed webhook test; credentials are never printed.
if (PHP_SAPI !== 'cli' || !isset($argv[1]) || !preg_match('/^[a-f0-9]{40}$/D', $argv[1])) {
    fwrite(STDERR, "Usage: php simulate-hook.php <ops-control-head-sha>\n");
    exit(2);
}
$config = require __DIR__ . '/config.php';
$body = json_encode([
    'after' => $argv[1],
    'ref' => 'refs/heads/ops-control',
    'deleted' => false,
    'repository' => ['full_name' => 'rockcentral/rockcentral-data'],
], JSON_THROW_ON_ERROR);
$signature = 'sha256=' . hash_hmac('sha256', $body, $config['webhook_secret']);
$curl = curl_init('https://rockcentralpromotions.com/rc-ops/hook.php');
curl_setopt_array($curl, [
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => $body,
    CURLOPT_HTTPHEADER => [
        'Content-Type: application/json',
        'X-GitHub-Event: push',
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
if ($http !== 202) {
    fwrite(STDERR, "Hook test failed: HTTP $http " . substr($error, 0, 160) . "\n");
    exit(1);
}
echo "Signed hook accepted: HTTP 202\n";
