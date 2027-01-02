<?php
require __DIR__ . '/inc/lib.php';
cfg();
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $name = mb_substr(post('username'), 0, 50);
    $since = date('Y-m-d H:i:s', time() - 900);
    q('DELETE FROM mb_login_fails WHERE created_at < ?', [$since]);
    $byName = (int)q('SELECT COUNT(*) FROM mb_login_fails WHERE username=? AND ip=?', [$name, client_ip()])->fetchColumn();
    $byIp = (int)q('SELECT COUNT(*) FROM mb_login_fails WHERE ip=?', [client_ip()])->fetchColumn();
    $total = (int)q('SELECT COUNT(*) FROM mb_login_fails WHERE username=?', [$name])->fetchColumn();
    if ($byName >= 5 || $byIp >= 20 || $total >= 50) {
        http_response_code(429);
        $err = 'ลองผิดหลายครั้งเกินไป กรุณารอ 15 นาที';
    } else {
        $u = q('SELECT * FROM mb_users WHERE username=? AND active=1', [$name])->fetch();
        // Always verify something so a missing user takes as long as a wrong password.
        $hash = $u['pass_hash'] ?? password_hash('x', PASSWORD_DEFAULT);
        if (password_verify((string)($_POST['password'] ?? ''), $hash) && $u) {
            $next = preg_match('/^(sheet\.php|intake\.php\?id=\d+)$/D', $_SESSION['next'] ?? '') ? $_SESSION['next'] : 'index.php';
            session_regenerate_id(true);
            $_SESSION = ['uid' => $u['id'], 'seen' => time(), 'pw' => hash('sha256', $u['pass_hash'])];
            q('DELETE FROM mb_login_fails WHERE username=? AND ip=?', [$name, client_ip()]);
            audit('login', null, $u);
            go($next);
        }
        q('INSERT INTO mb_login_fails (username, ip, created_at) VALUES (?,?,?)', [$name, client_ip(), now()]);
        audit('login_fail', null, null, $name);
        $err = 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง';
    }
}
page_top('เข้าสู่ระบบเจ้าหน้าที่', false); ?>
<form method="post" class="card narrow"><?= csrf_field() ?>
<?php if (isset($_GET['ready'])): ?><p class="ok">ติดตั้งเสร็จแล้ว เข้าสู่ระบบได้เลย</p><?php endif ?>
<?php if ($err): ?><p class="err" role="alert"><?= h($err) ?></p><?php endif ?>
<label>ชื่อผู้ใช้<input name="username" autocomplete="username" required autofocus></label>
<label>รหัสผ่าน<input type="password" name="password" autocomplete="current-password" required></label>
<button>เข้าสู่ระบบ</button></form>
<script src="eye.js?v=1"></script>
<?php page_end();
