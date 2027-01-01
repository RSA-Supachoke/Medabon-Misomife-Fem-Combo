<?php
require __DIR__ . '/inc/lib.php';
if (is_file(CONFIG_FILE)) go('login.php');

// First visit writes a one-time code outside the web root: only someone with
// access to the hosting account can read it and finish the setup.
$codeFile = PRIVATE_DIR . '/setup-code.txt';
if (!is_dir(PRIVATE_DIR)) @mkdir(PRIVATE_DIR, 0700);
if (!is_file($codeFile)) {
    @file_put_contents($codeFile, bin2hex(random_bytes(12)));
    @chmod($codeFile, 0600);
}
$code = is_file($codeFile) ? trim((string)file_get_contents($codeFile)) : '';
$err = $code === '' ? 'สร้างโฟลเดอร์ medabon-private ไม่ได้ กรุณาตรวจสิทธิ์ของโฮสต์' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $err === '') {
    check_csrf();
    $user = post('username');
    $pass = (string)($_POST['password'] ?? '');
    if (!hash_equals($code, post('code'))) { sleep(1); $err = 'รหัสติดตั้งไม่ถูกต้อง'; }
    elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $user)) $err = 'ชื่อผู้ใช้ใช้ได้เฉพาะ a-z 0-9 . _ - (3–50 ตัว)';
    elseif ($p = password_problem($pass)) $err = $p;
    elseif ($pass !== ($_POST['password2'] ?? '')) $err = 'รหัสผ่านสองช่องไม่ตรงกัน';
    elseif (!preg_match('/^[A-Za-z0-9._:-]+$/', post('db_host')) || !preg_match('/^[A-Za-z0-9_.-]+$/', post('db_name'))) $err = 'ชื่อโฮสต์หรือชื่อฐานข้อมูลไม่ถูกต้อง';
    else {
        try {
            $pdo = connect_db(post('db_host'), post('db_name'), post('db_user'), (string)($_POST['db_pass'] ?? ''));
            foreach (require __DIR__ . '/inc/schema.php' as $sql) $pdo->exec($sql);
            if ($pdo->query('SELECT COUNT(*) FROM mb_users')->fetchColumn() > 0) {
                $err = 'ฐานข้อมูลนี้มีระบบอยู่แล้ว ต้องใช้ไฟล์ config.php เดิม (มีกุญแจถอดรหัส)';
            } else {
                $c = ['db_host' => post('db_host'), 'db_name' => post('db_name'), 'db_user' => post('db_user'),
                    'db_pass' => (string)($_POST['db_pass'] ?? ''),
                    'enc_key' => bin2hex(random_bytes(32)), 'mac_key' => bin2hex(random_bytes(32))];
                $tmp = CONFIG_FILE . '.tmp';
                if (file_put_contents($tmp, "<?php\nreturn " . var_export($c, true) . ";\n") === false) throw new RuntimeException('write');
                chmod($tmp, 0600);
                $pdo->prepare("INSERT INTO mb_users (username, pass_hash, role, created_at) VALUES (?,?,'admin',?)")
                    ->execute([$user, password_hash($pass, PASSWORD_DEFAULT), now()]);
                rename($tmp, CONFIG_FILE);
                unlink($codeFile);
                go('login.php?ready=1');
            }
        } catch (PDOException $e) { $err = 'เชื่อมต่อฐานข้อมูลไม่ได้ กรุณาตรวจชื่อฐานข้อมูล ผู้ใช้ และรหัสผ่าน'; }
        catch (RuntimeException $e) { $err = 'เขียนไฟล์ตั้งค่าไม่ได้'; }
    }
}
page_top('ติดตั้งระบบครั้งแรก', false); ?>
<form method="post" class="card" autocomplete="off"><?= csrf_field() ?>
<?php if ($err): ?><p class="err" role="alert"><?= h($err) ?></p><?php endif ?>
<label>รหัสติดตั้ง <small>เปิดไฟล์ medabon-private/setup-code.txt ใน Plesk File Manager</small><input name="code" required></label>
<h2>ฐานข้อมูล MySQL</h2>
<div class="two"><label>โฮสต์<input name="db_host" value="<?= h(post('db_host') ?: 'localhost') ?>" required></label>
<label>ชื่อฐานข้อมูล<input name="db_name" value="<?= h(post('db_name')) ?>" required></label>
<label>ผู้ใช้ฐานข้อมูล<input name="db_user" value="<?= h(post('db_user')) ?>" required></label>
<label>รหัสผ่านฐานข้อมูล<input type="password" name="db_pass" required></label></div>
<h2>ผู้ดูแลระบบคนแรก</h2>
<label>ชื่อผู้ใช้<input name="username" value="<?= h(post('username')) ?>" required></label>
<div class="two"><label>รหัสผ่าน <small>อย่างน้อย 10 ตัว</small><input type="password" name="password" autocomplete="new-password" required></label>
<label>ยืนยันรหัสผ่าน<input type="password" name="password2" autocomplete="new-password" required></label></div>
<button>ติดตั้ง</button></form>
<?php page_end();
