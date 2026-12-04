<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/multiproject.php';

function rc_assert(bool $ok, string $why): void
{
    if (!$ok) throw new RuntimeException($why);
}
function rc_clean_tree(string $path, string $safePrefix): void
{
    if (!str_starts_with($path, $safePrefix) || (!file_exists($path) && !is_link($path))) return;
    if (is_dir($path) && !is_link($path)) {
        foreach (new FilesystemIterator($path) as $entry) {
            rc_clean_tree($entry->getPathname(), $safePrefix);
        }
        rmdir($path);
    } else unlink($path);
}

$base = sys_get_temp_dir().'/rc-multiproject-test-'.bin2hex(random_bytes(8));
$root = $base.'/public_html';
$stage = $base.'/stage';
$req = [
 'schema'=>2,'project'=>'belfry-event','mode'=>'check',
 'request_id'=>'belfry-test-'.bin2hex(random_bytes(5)),
 'repository'=>'rockcentral/backstage',
 'source_branch'=>'event/belfry-2026-12-12',
 'revision'=>str_repeat('c',40),
 'files'=>[
  ['source'=>'event-packages/belfry-2026/public/index.php','target'=>'belfry/index.php'],
  ['source'=>'event-packages/belfry-2026/public/details/index.php','target'=>'belfry/details/index.php'],
 ]
];
$backupBase=dirname(__DIR__).'/backups';
$backupPath=$backupBase.'/project-'.$req['project'].'-'.substr($req['revision'],0,12).'-'.$req['request_id'];
try {
    rc_assert(rc_release_request(json_encode($req))['project']==='belfry-event','Valid request rejected');
    foreach ([
      ['source'=>'../../.env'],
      ['target'=>'../config.php'],
      ['target'=>'rc-ops/hook.php'],
      ['target'=>'belfry/.env'],
      ['target'=>'belfry/config.php']
    ] as $bad) {
        $copy=$req;
        $copy['files'][0]=array_merge($copy['files'][0],$bad);
        $rejected=false;
        try {rc_release_request(json_encode($copy));} catch (RuntimeException $e) {$rejected=true;}
        rc_assert($rejected,'Unsafe path accepted: '.json_encode($bad));
    }
    $copy=$req;
    $copy['files'][1]['target']='belfry/index.php';
    $rejected=false;
    try {rc_release_request(json_encode($copy));} catch(RuntimeException $e){$rejected=true;}
    rc_assert($rejected,'Duplicate target accepted');

    mkdir($root.'/belfry/details',0700,true);
    mkdir($stage.'/belfry/details',0700,true);
    file_put_contents($root.'/belfry/index.php','original index');
    file_put_contents($root.'/belfry/details/index.php','original form');
    file_put_contents($stage.'/belfry/index.php','new index');
    file_put_contents($stage.'/belfry/details/index.php','new form');

    unlink($root.'/belfry/details/index.php');
    symlink($base.'/outside-file',$root.'/belfry/details/index.php');
    $rejected=false;
    try {rc_publish_release($stage,$req,['document_root'=>$root]);}
    catch(RuntimeException $e) {$rejected=true;}
    rc_assert($rejected,'Symlink destination was not rejected');
    rc_assert(file_get_contents($root.'/belfry/index.php')==='original index','Failed release did not roll back original');
    rc_assert(is_link($root.'/belfry/details/index.php'),'Symlink was changed');

    // Each request id produces its own complete, private snapshot directory.
    rc_clean_tree($backupPath,$backupBase.'/project-');
    unlink($root.'/belfry/details/index.php');
    file_put_contents($root.'/belfry/details/index.php','original form');
    rc_publish_release($stage,$req,['document_root'=>$root]);
    rc_assert(file_get_contents($root.'/belfry/index.php')==='new index','Index not published');
    rc_assert(file_get_contents($root.'/belfry/details/index.php')==='new form','Form not published');
    rc_assert(file_get_contents($backupPath.'/belfry/index.php')==='original index','Index original backup missing');
    rc_assert(file_get_contents($backupPath.'/belfry/details/index.php')==='original form','Form original backup missing');
    echo "PASS: generic release request validation, traversal denial, reserved path denial, duplicate rejection, atomic file publish, backup, symlink rollback\n";
} finally {
    rc_clean_tree($base,$base.'/');
    rc_clean_tree($backupPath,$backupBase.'/project-');
}
