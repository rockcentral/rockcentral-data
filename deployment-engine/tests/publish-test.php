<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require dirname(__DIR__) . '/lib.php';

function assert_check(bool $value, string $description): void {
    if (!$value) throw new RuntimeException($description);
}
function clean_test_tree(string $path, string $guard): void {
    if (!str_starts_with($path, $guard) || !file_exists($path)) return;
    if (is_dir($path) && !is_link($path)) {
        foreach (new FilesystemIterator($path) as $item) {
            clean_test_tree($item->getPathname(), $guard);
        }
        rmdir($path);
    } else {
        unlink($path);
    }
}
$base = sys_get_temp_dir() . '/rc-ops-acceptance-' . bin2hex(random_bytes(8));
$root = $base . '/public_html';
$stage = $base . '/stage';
$idFail = 'rollback-test-' . bin2hex(random_bytes(6));
$idPass = 'publish-test-' . bin2hex(random_bytes(6));
$revision = str_repeat('c', 40);
$backupDir = dirname(__DIR__) . '/backups';
try {
    mkdir($root . '/rewards', 0700, true);
    mkdir($stage . '/rewards', 0700, true);
    foreach (source_files() as $path) {
        $live = $root . '/' . $path;
        $candidate = $stage . '/' . $path;
        if (!is_dir(dirname($live))) mkdir(dirname($live), 0700, true);
        if (!is_dir(dirname($candidate))) mkdir(dirname($candidate), 0700, true);
        file_put_contents($live, "old: $path\n");
        file_put_contents($candidate, "new: $path\n");
    }

    // Force a failure at the final file after the worker has touched earlier files.
    $last = $root . '/rewards/screen/index.html';
    unlink($last);
    symlink($base . '/outside-file', $last);
    $failed = false;
    try {
        publish_files($stage, $revision, $idFail, ['document_root' => $root]);
    } catch (RuntimeException) {
        $failed = true;
    }
    assert_check($failed, 'Expected a symlink safety rejection');
    assert_check(file_get_contents($root . '/rewards/index.php') === "old: rewards/index.php\n",
        'Earlier file was not rolled back');
    assert_check(is_link($last), 'Unsafe symlink was unexpectedly overwritten');
    unlink($last);
    file_put_contents($last, "old: rewards/screen/index.html\n");

    // Ordinary publication should write only the known files and keep previous copies.
    publish_files($stage, $revision, $idPass, ['document_root' => $root]);
    foreach (source_files() as $path) {
        assert_check(file_get_contents($root . '/' . $path) === "new: $path\n", 'Publish mismatch: ' . $path);
    }
    assert_check(
        file_get_contents($backupDir . '/rewards-' . substr($revision, 0, 12) . '-' . $idPass . '/index.php')
            === "old: rewards/index.php\n",
        'Pre-release snapshot missing'
    );
    echo "PASS: fixed file allowlist, atomic update, original file snapshots, symlink rejection, partial rollback\n";
} finally {
    clean_test_tree($base, $base);
    foreach ([$idFail, $idPass] as $id) {
        $p = $backupDir . '/rewards-' . substr($revision, 0, 12) . '-' . $id;
        clean_test_tree($p, $backupDir . '/rewards-');
    }
}
