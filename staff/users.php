<?php
require __DIR__ . '/inc/lib.php';
$me = require_login();
$admin = $me['role'] === 'admin';
$err = $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = post('do');
    $pass = (string)($_POST['password'] ?? '');
    if ($do === 'password') {
        if (!password_verify((string)($_POST['old'] ?? ''), $me['pass_hash'])) $err = 'รหัสผ่านเดิมไม่ถูกต้อง';
        elseif ($p = password_problem($pass)) $err = $p;
        else {
            $hash = password_hash($pass, PASSWORD_DEFAULT);
            q('UPDATE mb_users SET pass_hash=? WHERE id=?', [$hash, $me['id']]);
            $_SESSION['pw'] = hash('sha256', $hash);
            audit('password');
            $ok = 'เปลี่ยนรหัสผ่านแล้ว';
        }
    } elseif (!$admin) fail(403, 'เฉพาะผู้ดูแลระบบเท่านั้น');
    elseif ($do === 'add') {
        $name = post('username');
        if (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $name)) $err = 'ชื่อผู้ใช้ใช้ได้เฉพาะ a-z 0-9 . _ - (3–50 ตัว)';
        elseif ($p = password_problem($pass)) $err = $p;
        elseif (q('SELECT 1 FROM mb_users WHERE username=?', [$name])->fetch()) $err = 'มีชื่อผู้ใช้นี้แล้ว';
        else {
            q('INSERT INTO mb_users (username, pass_hash, role, created_at) VALUES (?,?,?,?)', [$name, password_hash($pass, PASSWORD_DEFAULT), post('role') === 'admin' ? 'admin' : 'staff', now()]);
            audit('user_add');
            $ok = 'เพิ่มผู้ใช้แล้ว';
        }
    } elseif ($do === 'toggle' && (int)post('id') !== (int)$me['id']) {
        q('UPDATE mb_users SET active=1-active WHERE id=?', [(int)post('id')]);
        audit('user_toggle');
        $ok = 'ปรับสถานะผู้ใช้แล้ว';
    }
}
page_top('บัญชีผู้ใช้');
if ($err) echo '<p class="err" role="alert">' . h($err) . '</p>';
if ($ok) echo '<p class="ok">' . h($ok) . '</p>'; ?>
<form method="post" class="card"><?= csrf_field() ?><input type="hidden" name="do" value="password"><h2>เปลี่ยนรหัสผ่านของฉัน</h2>
<div class="two"><label>รหัสผ่านเดิม<input type="password" name="old" autocomplete="current-password" required></label>
<label>รหัสผ่านใหม่ <small>อย่างน้อย 10 ตัว</small><input type="password" name="password" autocomplete="new-password" required></label></div><button>เปลี่ยนรหัสผ่าน</button></form>
<?php if ($admin): ?><form method="post" class="card" autocomplete="off"><?= csrf_field() ?><input type="hidden" name="do" value="add"><h2>เพิ่มผู้ใช้</h2>
<div class="two"><label>ชื่อผู้ใช้<input name="username" required></label><label>รหัสผ่าน<input type="password" name="password" autocomplete="new-password" required></label>
<label>สิทธิ์<select name="role"><option value="staff">เจ้าหน้าที่</option><option value="admin">ผู้ดูแลระบบ</option></select></label></div><button>เพิ่ม</button></form>
<div class="card scroll"><table><thead><tr><th>ผู้ใช้</th><th>สิทธิ์</th><th>สถานะ</th><th></th></tr></thead><tbody>
<?php foreach (q('SELECT * FROM mb_users ORDER BY id') as $u): ?><tr><td><?= h($u['username']) ?></td><td><?= $u['role'] === 'admin' ? 'ผู้ดูแลระบบ' : 'เจ้าหน้าที่' ?></td><td><?= $u['active'] ? 'ใช้งาน' : 'ปิดอยู่' ?></td><td><?php if ($u['id'] != $me['id']): ?><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="toggle"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="ghost"><?= $u['active'] ? 'ปิด' : 'เปิด' ?></button></form><?php endif ?></td></tr><?php endforeach ?>
</tbody></table></div><?php endif;
echo '<script src="eye.js?v=1"></script>';
page_end();
