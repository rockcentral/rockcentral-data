<?php
declare(strict_types=1);
header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');
$path = dirname(__DIR__, 2) . '/rockcentral-ops/engine/last-status.json';
if (!is_file($path)) {
    echo '{"project":"rockcentral-rewards","status":"not-run"}';
    exit;
}
$data = json_decode((string)file_get_contents($path), true);
if (!is_array($data)) {
    http_response_code(503);
    echo '{"status":"unavailable"}';
    exit;
}
// The private receipt contains details; only this safe summary is public.
echo json_encode([
    'project' => (string)($data['project'] ?? 'rockcentral-rewards'),
    'status' => (string)($data['status'] ?? 'unknown'),
    'at' => (string)($data['at'] ?? ''),
    'revision' => (string)($data['revision'] ?? ''),
    'mode' => (string)($data['mode'] ?? ''),
], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
