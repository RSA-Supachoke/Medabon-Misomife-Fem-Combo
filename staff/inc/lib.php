<?php
declare(strict_types=1);

// Config and encryption keys live outside the web root.
define('PRIVATE_DIR', dirname(__DIR__, 3) . '/medabon-private');
define('CONFIG_FILE', PRIVATE_DIR . '/config.php');
const IDLE_SECONDS = 1800;
const LINES = ['@166oouft', '@591ufnto'];
const PACKS = ['medabon' => 'Medabon', 'misomife' => 'Misomife-Fem Combo'];
const METHODS = ['' => 'ยังไม่ระบุ', 'm_sublingual' => 'อมใต้ลิ้น', 'm_vaginal' => 'สอดช่องคลอด'];
const ACTIONS = [
    'login' => 'เข้าสู่ระบบ', 'logout' => 'ออกจากระบบ', 'login_fail' => 'เข้าสู่ระบบไม่สำเร็จ',
    'search' => 'ค้นหา', 'view' => 'เปิดดูข้อมูล', 'reveal' => 'แสดงเลขบัตร/เบอร์เต็ม',
    'link' => 'สร้างลิงก์คนไข้', 'create' => 'เพิ่มข้อมูล', 'update' => 'แก้ไขข้อมูล', 'delete' => 'ลบข้อมูล',
    'follow_done' => 'ติดตามเสร็จแล้ว', 'follow_next' => 'ไม่ตอบ เลื่อนส่งใหม่', 'follow_miss' => 'ติดต่อไม่ได้', 'follow_undo' => 'ยกเลิกผลติดตาม',
    'line_set' => 'ตั้งค่า LINE', 'line_test' => 'ทดสอบส่ง LINE', 'line_sent' => 'ส่งแจ้งเตือน LINE', 'line_fail' => 'ส่งแจ้งเตือน LINE ไม่สำเร็จ',
    'user_add' => 'เพิ่มผู้ใช้', 'user_toggle' => 'เปิด/ปิดผู้ใช้', 'password' => 'เปลี่ยนรหัสผ่าน',
    'intake_view' => 'เปิดแบบฟอร์มคนไข้', 'intake_edit' => 'แก้ไขแบบฟอร์มคนไข้', 'intake_pick' => 'เลือกคนไข้จากแบบฟอร์ม',
    'intake_link' => 'คัดลอกลิงก์แบบฟอร์ม', 'intake_delete' => 'ลบแบบฟอร์มคนไข้',
];

date_default_timezone_set('Asia/Bangkok');
ini_set('display_errors', '0');
if (PHP_SAPI !== 'cli') { // notify.php runs from the scheduler, without a browser session
header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');
}
if (PHP_SAPI !== 'cli' && !defined('NO_SESSION')) { // the patients' intake/api.php has no login
session_name('mbstaff');
session_set_cookie_params([
    'path' => '/staff/', 'httponly' => true, 'samesite' => 'Strict',
    // Only plain-HTTP localhost development may send the cookie without TLS.
    'secure' => !in_array($_SERVER['SERVER_NAME'] ?? '', ['127.0.0.1', 'localhost'], true),
]);
ini_set('session.use_strict_mode', '1');
session_start();
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function now(): string { return date('Y-m-d H:i:s'); }
function digits($s): string { return preg_replace('/\D/', '', (string)$s); }
function client_ip(): string { return substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45); }
function post(string $k): string { $v = $_POST[$k] ?? ''; return is_string($v) ? trim($v) : ''; }
function go(string $to): never { header('Location: ' . $to, true, 303); exit; }
function fail(int $code, string $msg): never {
    http_response_code($code);
    page_top('ไม่สำเร็จ', false);
    echo '<div class="card"><p class="err">' . h($msg) . '</p><a href="index.php">กลับหน้าหลัก</a></div>';
    page_end();
    exit;
}

function cfg(): array {
    static $c = null;
    if ($c === null) {
        if (!is_file(CONFIG_FILE)) go('setup.php');
        $c = require CONFIG_FILE;
    }
    return $c;
}
function connect_db(string $host, string $name, string $user, string $pass): PDO {
    return new PDO("mysql:host=$host;dbname=$name;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $c = cfg();
        $pdo = connect_db($c['db_host'], $c['db_name'], $c['db_user'], $c['db_pass']);
    }
    return $pdo;
}
function q(string $sql, array $args = []): PDOStatement { $s = db()->prepare($sql); $s->execute($args); return $s; }

// --- encryption: AES-256-GCM, bound to the record uid so blobs cannot be swapped
function seal(array $data, string $uid): string {
    $iv = random_bytes(12);
    $ct = openssl_encrypt(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'aes-256-gcm',
        hex2bin(cfg()['enc_key']), OPENSSL_RAW_DATA, $iv, $tag, $uid);
    return base64_encode($iv . $tag . $ct);
}
function unseal(string $blob, string $uid): array {
    $raw = base64_decode($blob, true);
    $pt = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', hex2bin(cfg()['enc_key']), OPENSSL_RAW_DATA,
        substr($raw, 0, 12), substr($raw, 12, 16), $uid);
    if ($pt === false) throw new RuntimeException('decrypt failed');
    return json_decode($pt, true, 512, JSON_THROW_ON_ERROR);
}
function blind(string $kind, string $digits): string { return hash_hmac('sha256', "$kind:$digits", hex2bin(cfg()['mac_key'])); }

// --- auth
function audit(string $action, ?int $record = null, ?array $user = null, string $name = ''): void {
    $user ??= $GLOBALS['me'] ?? null;
    q('INSERT INTO mb_audit (user_id, username, action, record_id, ip, created_at) VALUES (?,?,?,?,?,?)',
        [$user['id'] ?? null, mb_substr($user['username'] ?? $name, 0, 50), $action, $record, client_ip(), now()]);
}
function require_login(bool $admin = false): array {
    cfg();
    $id = $_SESSION['uid'] ?? null;
    if ($id && time() - ($_SESSION['seen'] ?? 0) > IDLE_SECONDS) { $_SESSION = array_intersect_key($_SESSION, ['next' => 1]); $id = null; }
    $u = $id ? q('SELECT * FROM mb_users WHERE id=? AND active=1', [$id])->fetch() : false;
    // A password change invalidates every other session of that user.
    if (!$u || !hash_equals($_SESSION['pw'] ?? '', hash('sha256', $u['pass_hash']))) go('login.php');
    $_SESSION['seen'] = time();
    $GLOBALS['me'] = $u;
    if ($admin && $u['role'] !== 'admin') fail(403, 'เฉพาะผู้ดูแลระบบเท่านั้น');
    return $u;
}
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function check_csrf(): void {
    if (!hash_equals(csrf(), post('csrf'))) fail(403, 'หน้านี้หมดอายุ กรุณาลองใหม่');
}
function password_problem(string $p): string {
    if (mb_strlen($p) < 10) return 'รหัสผ่านต้องยาวอย่างน้อย 10 ตัวอักษร';
    if (strlen($p) > 72) return 'รหัสผ่านยาวเกินไป';
    return '';
}

// --- records
function load_record(int $id): array {
    $r = q('SELECT * FROM mb_records WHERE id=? AND deleted_at IS NULL', [$id])->fetch();
    if (!$r) fail(404, 'ไม่พบข้อมูลนี้');
    return $r + ['d' => unseal($r['data_enc'], $r['uid'])];
}
function mask(string $d): string { return str_repeat('•', max(0, strlen($d) - 4)) . substr($d, -4); }
function thai_date(string $d): string {
    if (!preg_match('/^(\d{4})-(\d\d)-(\d\d)/', $d, $m)) return '-';
    $mo = ['ม.ค.','ก.พ.','มี.ค.','เม.ย.','พ.ค.','มิ.ย.','ก.ค.','ส.ค.','ก.ย.','ต.ค.','พ.ย.','ธ.ค.'];
    return (int)$m[3] . ' ' . $mo[$m[2] - 1] . ' ' . ($m[1] + 543);
}
function thai_dt(string $d, string $t): string { return $d === '' ? '-' : thai_date($d) . ($t !== '' ? " เวลา $t น." : ''); }

// --- the A4 sheet (inc/sheet-template.php), used by sheet.php and edit.php
function sheet_html(): string {
    ob_start();
    require __DIR__ . '/sheet-template.php';
    // Its scripts, styles and pictures are in the site root, one folder up.
    return preg_replace('~\b(src|href)="(?!https?:|#|data:)(?=[\w.-]+\.(?:js|css|jpg|png)\b)~', '$1="../', (string)ob_get_clean());
}
function sheet_headers(): void {
    // Saving the sheet as PNG (html2canvas) needs inline styles and data/blob images. Scripts stay restricted.
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' data: blob:; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
}

// --- layout
function page_top(string $title, bool $nav = true): void {
    $me = $GLOBALS['me'] ?? null; ?>
<!DOCTYPE html>
<html lang="th"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> — ระบบคนไข้</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Thai:wght@400;600;700&display=swap">
<link rel="stylesheet" href="staff.css?v=2"></head><body>
<header><strong>ระบบข้อมูลคนไข้</strong><?php if ($nav && $me): ?>
<nav><a href="index.php">รายชื่อ</a><a href="intakes.php">แบบฟอร์มคนไข้</a><a href="followup.php">ติดตาม</a><a href="edit.php">เพิ่มคนไข้</a><a href="sheet.php">เอกสารเปล่า</a><?php if ($me['role'] === 'admin'): ?><a href="log.php">บันทึกการเข้าดู</a><a href="line.php">แจ้งเตือน LINE</a><?php endif ?><a href="users.php">บัญชีผู้ใช้</a></nav>
<form method="post" action="logout.php"><?= csrf_field() ?><span><?= h($me['username']) ?></span><button class="ghost">ออก</button></form><?php endif ?></header>
<main><h1><?= h($title) ?></h1>
<?php }
function page_end(): void { echo '</main></body></html>'; }
