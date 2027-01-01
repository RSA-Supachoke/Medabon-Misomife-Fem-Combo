<?php
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/line.php';
require_login(true);
$s = line_settings();
$err = $ok = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    if (post('do') === 'test') {
        $err = $s['token'] === '' || !$s['to'] ? 'กรุณาบันทึก token และ User ID ก่อน' : line_push($s, 'ทดสอบแจ้งเตือนจากระบบติดตามคนไข้ ใช้งานได้แล้ว');
        audit('line_test');
        if ($err === '') $ok = 'LINE รับข้อความแล้ว ถ้าไม่เห็นในมือถือ ให้เพิ่ม ' . LINE_OA . ' เป็นเพื่อนก่อน';
    } elseif (post('do') === 'clear') {
        $s = ['token' => '', 'to' => [], 'on' => false, 'sent' => ''];
        line_save($s);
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
page_top('แจ้งเตือนนัดทาง LINE'); ?>
<?php if ($err): ?><p class="err" role="alert"><?= h($err) ?></p><?php endif; if ($ok): ?><p class="ok" role="status"><?= h($ok) ?></p><?php endif ?>
<div class="card"><p>ส่งวันละครั้งจาก <?= LINE_OA ?> ถึงเจ้าหน้าที่ที่ระบุเท่านั้น ข้อความมีแค่จำนวนนัด ไม่มีชื่อคนไข้ วันที่ไม่มีนัดและไม่มีรายการค้างจะไม่ส่ง</p>
<form method="post"><?= csrf_field() ?>
<label>Channel access token <small><?= $s['token'] !== '' ? 'บันทึกไว้แล้ว เว้นว่างได้ถ้าไม่เปลี่ยน' : 'จาก LINE Developers แท็บ Messaging API' ?></small><input type="password" name="token" autocomplete="off"></label>
<label>User ID ของผู้รับ <small>บรรทัดละ 1 คน ดูที่ Your user ID ในแท็บ Basic settings</small><textarea name="to" rows="3" autocomplete="off"><?= h($err && isset($_POST['to']) ? post('to') : implode("\n", $s['to'])) ?></textarea></label>
<label>สถานะ<select name="on"><option value="1">เปิดแจ้งเตือน</option><option value="0"<?= $s['token'] !== '' && !$s['on'] ? ' selected' : '' ?>>ปิดแจ้งเตือน</option></select></label>
<button>บันทึก</button></form></div>
<?php if ($s['token'] !== ''): ?><div class="row"><form method="post"><?= csrf_field() ?><button name="do" value="test" class="ghost">ส่งข้อความทดสอบ</button></form>
<form method="post" class="danger" data-confirm="ลบ token และผู้รับทั้งหมด?"><?= csrf_field() ?><input type="hidden" name="do" value="clear"><button class="ghost">ลบการเชื่อมต่อ</button></form></div>
<p><small>ส่งแจ้งเตือนอัตโนมัติครั้งล่าสุด: <?= $s['sent'] ? h(thai_date($s['sent'])) : 'ยังไม่เคยส่ง' ?></small></p><?php endif ?>
<script src="staff.js?v=2"></script>
<?php page_end();
