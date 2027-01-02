<?php
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/line.php';
require_login(true);
$s = line_settings();
$err = $ok = $other = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('do') === 'test') {
        $err = $s['token'] === '' || !$s['to'] ? 'กรุณาบันทึก token และ User ID ก่อน' : line_push($s, 'ทดสอบแจ้งเตือนจากระบบติดตามคนไข้ ใช้งานได้แล้ว');
        audit('line_test');
        if ($err === '') $ok = 'LINE รับข้อความแล้ว ถ้าไม่เห็นในมือถือ ให้เพิ่ม ' . LINE_OA . ' เป็นเพื่อนก่อน';
    } elseif (post('do') === 'group') {
        $secret = post('secret') ?: $s['secret'];
        $hook = $s['token'] === '' ? null : line_hook($s['token']);
        if (!$hook) $err = 'กรุณาบันทึก Channel access token ก่อน';
        elseif (!preg_match('/^[0-9a-f]{32}$/', $secret)) $err = 'Channel secret ต้องเป็นตัวอักษรหรือตัวเลข 32 ตัว ดูที่แท็บ Basic settings';
        elseif (!in_array($hook['code'], [200, 404], true)) $err = line_problem($hook['code']);
        elseif ($hook['url'] !== '' && $hook['url'] !== LINE_HOOK && post('replace') !== '1') {
            $err = LINE_OA . ' ต่อกับระบบอื่นอยู่';
            $other = $hook['url'];
        } else {
            if ($hook['url'] !== LINE_HOOK) {
                $err = line_hook_set($s['token'], LINE_HOOK);
                $s['old_hook'] = $hook['url'];
            }
            if ($err === '') {
                $s = ['secret' => $secret, 'code' => sprintf('%06d', random_int(0, 999999)), 'code_until' => time() + 1800, 'tries' => 0] + $s;
                audit('line_set');
            }
        }
        // Kept even after an error, so the secret need not be typed again.
        if (preg_match('/^[0-9a-f]{32}$/', $secret)) $s['secret'] = $secret;
        line_save($s);
    } elseif (post('do') === 'group_stop' || post('do') === 'group_off') {
        $s = line_hook_restore($s);
        $s['code'] = '';
        if (post('do') === 'group_off') $s['group'] = '';
        line_save($s);
        audit('line_set');
        $ok = $s['old_hook'] === '' ? 'ยกเลิกแล้ว' : '';
        if (!$ok) $err = 'คืนค่า webhook เดิมไม่สำเร็จ กรุณากดอีกครั้ง';
    } elseif (post('do') === 'group_test') {
        $err = $s['group'] === '' ? 'ยังไม่ได้เชื่อมกลุ่ม' : line_push(['to' => [$s['group']]] + $s, 'ทดสอบแจ้งเตือนเข้ากลุ่มเจ้าหน้าที่ ใช้งานได้แล้ว');
        audit('line_test');
        if ($err === '') $ok = 'ส่งเข้ากลุ่มแล้ว';
    } elseif (post('do') === 'clear') {
        line_hook_restore($s);
        @unlink(LINE_FILE);
        $s = line_settings();
        audit('line_set');
        $ok = 'ลบการเชื่อมต่อแล้ว';
    } else {
        $token = post('token') ?: $s['token'];
        $to = array_values(array_unique(preg_split('/[\s,]+/', post('to'), -1, PREG_SPLIT_NO_EMPTY)));
        if ($token === '' || !preg_match('~^[\w+/=.-]{20,1000}$~', $token)) $err = 'กรุณาใส่ Channel access token ให้ถูกต้อง';
        elseif (!$to || count($to) > 10 || preg_grep('/^[UC][0-9a-f]{32}$/', $to, PREG_GREP_INVERT)) $err = 'User ID ต้องขึ้นต้นด้วย U ตามด้วยตัวอักษรหรือตัวเลข 32 ตัว (ไม่ใช่ชื่อ LINE ID) ใส่ได้ไม่เกิน 10 คน';
        else {
            [$code, $bot] = line_api($token, '/v2/bot/info');
            $err = line_problem($code);
            if ($err === '' && !in_array(LINE_OA, [$bot['basicId'] ?? '', $bot['premiumId'] ?? ''], true)) $err = 'token นี้เป็นของบัญชีอื่น ไม่ใช่ ' . LINE_OA;
        }
        if ($err === '') {
            $s = ['token' => $token, 'to' => $to, 'on' => post('on') === '1'] + $s;
            line_save($s);
            audit('line_set');
            $ok = 'บันทึกแล้ว เชื่อมต่อกับ ' . LINE_OA . ' ได้';
        }
    }
}
$linking = $s['code'] !== '' && $s['code_until'] > time();
page_top('แจ้งเตือนทาง LINE'); ?>
<?php if ($err): ?><p class="err" role="alert"><?= h($err) ?></p><?php endif; if ($ok): ?><p class="ok" role="status"><?= h($ok) ?></p><?php endif ?>
<div class="card"><h2>1. นัดประจำวัน ส่งถึงเจ้าหน้าที่รายคน</h2><p>ส่งวันละครั้งจาก <?= LINE_OA ?> ถึงเจ้าหน้าที่ที่ระบุเท่านั้น ข้อความมีแค่จำนวนนัด ไม่มีชื่อคนไข้ วันที่ไม่มีนัดและไม่มีรายการค้างจะไม่ส่ง</p>
<form method="post"><?= csrf_field() ?>
<label>Channel access token <small><?= $s['token'] !== '' ? 'บันทึกไว้แล้ว เว้นว่างได้ถ้าไม่เปลี่ยน' : 'จาก LINE Developers แท็บ Messaging API' ?></small><input type="password" name="token" autocomplete="off"></label>
<label>User ID ของผู้รับ <small>บรรทัดละ 1 คน ดูที่ Your user ID ในแท็บ Basic settings</small><textarea name="to" rows="3" autocomplete="off"><?= h($err && isset($_POST['to']) ? post('to') : implode("\n", $s['to'])) ?></textarea></label>
<label>สถานะ<select name="on"><option value="1">เปิดแจ้งเตือน</option><option value="0"<?= $s['token'] !== '' && !$s['on'] ? ' selected' : '' ?>>ปิดแจ้งเตือน</option></select></label>
<button>บันทึก</button></form></div>
<div class="card" id="group"><h2>2. แบบฟอร์มครบแล้ว ส่งเข้ากลุ่มเจ้าหน้าที่</h2>
<p>แจ้งเมื่อคนไข้ส่งแบบฟอร์ม OPD ครบ และเมื่อคนไข้แก้แบบฟอร์มที่ตรวจแล้ว ข้อความไม่มีชื่อคนไข้ มีเพียงเวลาและลิงก์ที่ต้องเข้าสู่ระบบ</p>
<?php if ($linking): $hook = line_hook($s['token']); ?>
<?php if (!$hook['active']): ?><p class="err">ยังไม่ได้เปิด Use webhook: ไปที่ LINE Developers แท็บ Messaging API เปิด Use webhook แล้วโหลดหน้านี้ใหม่</p><?php endif ?>
<p>พิมพ์ข้อความนี้ในกลุ่มที่มี <?= LINE_OA ?> ภายใน <?= max(1, intdiv($s['code_until'] - time(), 60)) ?> นาที</p>
<p class="code">เชื่อมกลุ่ม <?= h($s['code']) ?></p><p>เมื่อสำเร็จ <?= LINE_OA ?> จะตอบในกลุ่ม แล้วโหลดหน้านี้ใหม่</p>
<div class="row"><a class="btn" href="line.php#group">ตรวจผล</a><form method="post"><?= csrf_field() ?><button name="do" value="group_stop" class="ghost">ยกเลิก</button></form></div>
<?php else: ?>
<?php if ($s['group'] !== ''): ?><p class="ok">เชื่อมกลุ่มแล้ว</p>
<div class="row"><form method="post"><?= csrf_field() ?><button name="do" value="group_test" class="ghost">ส่งทดสอบเข้ากลุ่ม</button></form>
<form method="post" class="danger" data-confirm="หยุดแจ้งเตือนเข้ากลุ่มนี้?"><?= csrf_field() ?><input type="hidden" name="do" value="group_off"><button class="ghost">เลิกเชื่อมกลุ่ม</button></form></div>
<?php else: ?><form method="post"><?= csrf_field() ?><input type="hidden" name="do" value="group">
<label>Channel secret <small><?= $s['secret'] !== '' ? 'บันทึกไว้แล้ว เว้นว่างได้' : 'จาก LINE Developers แท็บ Basic settings' ?></small><input type="password" name="secret" autocomplete="off"></label>
<?php if ($other !== ''): ?><p class="err">webhook ปัจจุบัน: <?= h($other) ?><br>ระหว่างเชื่อมกลุ่ม ระบบนั้นจะไม่ได้รับข้อความ เมื่อเชื่อมเสร็จหรือกดยกเลิก จะคืนค่าเดิมให้</p>
<label class="check"><input type="checkbox" name="replace" value="1" required>สลับมาใช้ชั่วคราว</label><?php endif ?>
<button>เริ่มเชื่อมกลุ่ม</button></form><?php endif; endif ?></div>
<?php if ($s['token'] !== ''): ?><div class="row"><form method="post"><?= csrf_field() ?><button name="do" value="test" class="ghost">ส่งข้อความทดสอบ</button></form>
<form method="post" class="danger" data-confirm="ลบ token และผู้รับทั้งหมด?"><?= csrf_field() ?><input type="hidden" name="do" value="clear"><button class="ghost">ลบการเชื่อมต่อ</button></form></div>
<p><small>ส่งแจ้งเตือนอัตโนมัติครั้งล่าสุด: <?= $s['sent'] ? h(thai_date($s['sent'])) : 'ยังไม่เคยส่ง' ?></small></p><?php endif ?>
<script src="staff.js?v=2"></script>
<?php page_end();
