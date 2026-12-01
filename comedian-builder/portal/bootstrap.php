<?php
declare(strict_types=1);
/** Private comedian portfolio runtime. Keep the file and SQLite outside public_html. */
// Optional private hosting configuration, not included in source control or release artifacts.
if (is_file(__DIR__.'/config.local.php')) require_once __DIR__.'/config.local.php';
function cpConfig(string $key, ?string $default = null): string {
    $value = getenv('COMEDIAN_'.strtoupper($key));
    return $value === false ? ($default ?? '') : $value;
}
function cpRoot(): string {
    $root = cpConfig('PRIVATE_ROOT', __DIR__.'/private');
    if (!is_dir($root) && !mkdir($root, 0700, true) && !is_dir($root)) throw new RuntimeException('Private storage unavailable');
    return realpath($root) ?: $root;
}
function cpDb(): PDO {
    static $db = null;
    if ($db) return $db;
    $db = new PDO('sqlite:'.cpRoot().'/portfolio.sqlite', null, null, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $db->exec('PRAGMA foreign_keys=ON');
    $db->exec('PRAGMA busy_timeout=5000');
    $db->exec('PRAGMA journal_mode=WAL');
    $db->exec("CREATE TABLE IF NOT EXISTS sites (
        id TEXT PRIMARY KEY, slug TEXT NOT NULL UNIQUE COLLATE NOCASE,
        name TEXT NOT NULL, public_url TEXT NOT NULL, hosted_path TEXT NOT NULL DEFAULT '',
        adapter TEXT NOT NULL DEFAULT 'pending', status TEXT NOT NULL DEFAULT 'pending'
          CHECK(status IN ('pending','pilot','active','paused')),
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS site_aliases (
        alias TEXT PRIMARY KEY COLLATE NOCASE, site_id TEXT NOT NULL REFERENCES sites(id)
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS site_domains (
        host TEXT PRIMARY KEY COLLATE NOCASE, site_id TEXT NOT NULL REFERENCES sites(id),
        is_primary INTEGER NOT NULL DEFAULT 0 CHECK(is_primary IN(0,1)), verified_at TEXT
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS users (
        id TEXT PRIMARY KEY, email TEXT NOT NULL UNIQUE COLLATE NOCASE,
        name TEXT NOT NULL, password_hash TEXT, google_subject TEXT UNIQUE,
        verified_at TEXT, disabled_at TEXT, created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS memberships (
        user_id TEXT NOT NULL REFERENCES users(id), site_id TEXT NOT NULL REFERENCES sites(id),
        role TEXT NOT NULL CHECK(role IN ('editor','designer')),
        PRIMARY KEY(user_id,site_id)
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS platform_roles (
        user_id TEXT PRIMARY KEY REFERENCES users(id), role TEXT NOT NULL CHECK(role='designer')
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS auth_tokens (
        token_hash TEXT PRIMARY KEY, user_id TEXT NOT NULL REFERENCES users(id),
        kind TEXT NOT NULL CHECK(kind IN('invite','reset')),
        expires_at INTEGER NOT NULL, used_at INTEGER, created_at INTEGER NOT NULL
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS auth_throttle (
        bucket TEXT PRIMARY KEY, count INTEGER NOT NULL, window_start INTEGER NOT NULL
    )");
    $db->exec("CREATE TABLE IF NOT EXISTS audit_events (
        id INTEGER PRIMARY KEY AUTOINCREMENT, actor_id TEXT, site_id TEXT,
        event TEXT NOT NULL, detail TEXT NOT NULL DEFAULT '', at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    )");
    return $db;
}
function cpUuid(): string {
    $h = bin2hex(random_bytes(16));
    $h[12]='4'; $h[16]=dechex((hexdec($h[16])&3)|8);
    return substr($h,0,8).'-'.substr($h,8,4).'-'.substr($h,12,4).'-'.substr($h,16,4).'-'.substr($h,20);
}
function cpEscape(mixed $s): string { return htmlspecialchars((string)$s, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function cpOrigin(): string {
    $origin = rtrim(cpConfig('ORIGIN', 'http://127.0.0.1:8088'),'/');
    if (!preg_match('#^https?://[^/]+$#D',$origin)) throw new RuntimeException('Invalid configured origin');
    return $origin;
}
function cpStartSession(): void {
    if(session_status()===PHP_SESSION_ACTIVE)return;
    ini_set('session.use_strict_mode','1');
    ini_set('session.use_only_cookies','1');
    session_name('rockcentral_comedian_auth');
    session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>str_starts_with(cpOrigin(),'https://'),'httponly'=>true,'samesite'=>'Lax']);
    session_start();
}
function cpCsrf(): string {
    cpStartSession();
    if(!isset($_SESSION['cp_csrf'])) $_SESSION['cp_csrf']=bin2hex(random_bytes(32));
    return (string)$_SESSION['cp_csrf'];
}
function cpCheckCsrf(): void {
    if(!hash_equals(cpCsrf(),(string)($_POST['csrf']??''))) {http_response_code(403);throw new RuntimeException('Invalid form token');}
}
function cpRedirect(string $path): never {
    if(!preg_match('#^/(?!/)#',$path))throw new RuntimeException('Unsafe redirect');
    header('Location: '.$path, true, 303);exit;
}
function cpAudit(?string $actor, ?string $site, string $event, string $detail=''): void {
    cpDb()->prepare('INSERT INTO audit_events(actor_id,site_id,event,detail) VALUES(?,?,?,?)')->execute([$actor,$site,$event,mb_substr($detail,0,400)]);
}
