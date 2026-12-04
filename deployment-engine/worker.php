<?php
declare(strict_types=1);

/**
 * RockCentral Ops: fixed-purpose GitHub request processor.
 * No HTTP access; no arbitrary commands, paths or repository inputs.
 */
require __DIR__ . '/lib.php';

$lock = fopen(__DIR__ . '/worker.lock', 'c');
if (!$lock || !flock($lock, LOCK_EX | LOCK_NB)) {
    exit(0); // Another worker already owns the queue
}

$queueFiles = glob(__DIR__ . '/queue/*.json') ?: [];
sort($queueFiles, SORT_STRING);
foreach ($queueFiles as $queueFile) {
    try {
        $event = json_decode((string)file_get_contents($queueFile), true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($event) || !is_string($event['after'] ?? null)
            || !preg_match('/^[a-f0-9]{40}$/D', $event['after'])) {
            throw new RuntimeException('Invalid queued event');
        }
        $result = process_push($event['after']);
        record_result($result);
        rename($queueFile, __DIR__ . '/processed/' . basename($queueFile));
    } catch (Throwable $error) {
        error_log('RockCentral deploy worker: ' . $error->getMessage());
        record_result([
            'status' => 'failed',
            'at' => gmdate(DATE_ATOM),
            'message' => 'Deployment request failed; see private server log',
        ]);
        rename($queueFile, __DIR__ . '/failed/' . basename($queueFile));
    }
}
flock($lock, LOCK_UN);
fclose($lock);
