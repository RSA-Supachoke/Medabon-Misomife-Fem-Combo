<?php
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/intake.php';
require __DIR__ . '/inc/followups.php';
require __DIR__ . '/inc/flow.php';
$me = require_login();
$id = (int)($_GET['id'] ?? 0);
$r = load_record($id);
$d = $r['d'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $do = post('do');
    if ($do === 'delete') {
        if ($me['role'] !== 'admin') fail(403, 'เฉพาะผู้ดูแลระบบเท่านั้น');
        q('UPDATE mb_records SET deleted_at=? WHERE id=?', [now(), $id]);
        audit('delete', $id);
        go('index.php?deleted=1');
    }
    if ($do === 'reveal' || $do === 'link') {
        audit($do, $id);
        $out = ['id' => $d['id'], 'ph' => $d['ph']];
        // The staff note is deliberately left out of what the patient receives.
        if ($do === 'link') foreach (['n','pk','d1d','d1t','d2d','d2t','m','f7','f14','ln'] as $k) $out['payload'][$k] = $d[$k];
        header('Content-Type: application/json; charset=utf-8');
        exit(json_encode($out, JSON_UNESCAPED_UNICODE));
    }
    fail(400, 'คำสั่งไม่ถูกต้อง');
}
audit('view', $id);
intake_tables();
$form = intake_for_record($id);
$sent = isset(sent_records()[$id]);
$events = record_events($id, $d);
$left = count(array_filter($events, fn($e) => $e['group'] !== 'done'));
$steps = [
    ['แบบฟอร์ม OPD', $form !== null, $form ? 'มีแล้ว' : 'ไม่มีแบบฟอร์ม'],
    ['แพทย์ตรวจ', $form && intake_reviewed($form), $form ? (intake_reviewed($form) ? 'โดย ' . $form['d']['review']['by'] : 'ยังไม่บันทึกว่าตรวจ') : 'ไม่มีแบบฟอร์ม'],
    ['เอกสารยา', $sent, $sent ? 'สร้างลิงก์แล้ว' : 'ยังไม่ส่ง'],
    ['ติดตาม', $events && !$left, !$events ? 'ยังไม่ใส่วันนัด' : ($left ? "เหลือ $left นัด" : 'ครบทุกนัด')],
];
page_top($d['n']); ?>
<ol class="steps"><?php foreach ($steps as [$label, $ok, $text]): ?><li<?= $ok ? ' class="ok-step"' : '' ?>><strong><?= h($label) ?></strong><span><?= h($text) ?></span></li><?php endforeach ?></ol>
<?php if (isset($_GET['saved'])): ?><p class="ok">บันทึกแล้ว</p><?php endif ?>
<div class="card" id="record" data-csrf="<?= csrf() ?>"><dl>
<dt>เลขบัตรประชาชน</dt><dd id="v-id"><?= h(mask($d['id'])) ?></dd>
<dt>เบอร์โทรศัพท์</dt><dd id="v-ph"><?= h(mask($d['ph'])) ?></dd>
<dt>ชนิดยา</dt><dd><?= h(PACKS[$d['pk']]) ?></dd>
<dt>ยาเม็ดที่ 1</dt><dd><?= h(thai_dt($d['d1d'], $d['d1t'])) ?></dd>
<dt>ยาชุดที่ 2</dt><dd><?= h(thai_dt($d['d2d'], $d['d2t'])) ?></dd>
<dt>วิธีใช้ชุดที่ 2</dt><dd><?= h(METHODS[$d['m']]) ?></dd>
<dt>นัดติดตาม</dt><dd><?= h(thai_date($d['f7'])) ?> และ <?= h(thai_date($d['f14'])) ?></dd>
<dt>LINE คลินิก</dt><dd><?= h($d['ln']) ?></dd>
<dt>หมายเหตุ</dt><dd class="pre"><?= h($d['note'] ?: '-') ?></dd></dl>
<div class="row"><button id="btn-link">สร้างลิงก์เอกสารยา</button><button id="btn-reveal" class="ghost">แสดงเลขเต็ม</button><a class="btn ghost" href="edit.php?id=<?= $id ?>">แก้ไขเอกสารยา</a></div>
<p id="msg" role="status"></p>
<div id="link-box" hidden><label>ลิงก์สำหรับคนไข้ <small>เปิดด้วยเลขบัตรและเบอร์โทรของคนไข้</small><textarea id="link-out" rows="4" readonly></textarea></label><button id="btn-copy">คัดลอกลิงก์</button></div></div>
<?php if ($form): $alerts = intake_alerts($form['d']['f']); ?><section class="card"><h2>ข้อมูลจากแบบฟอร์ม OPD</h2><p>อายุครรภ์: <?= h(intake_ga($form['d']['f']) ?: 'ไม่ระบุ') ?></p>
<?php if ($alerts): ?><ul class="alerts"><?php foreach ($alerts as $a): ?><li><?= h($a) ?></li><?php endforeach ?></ul><?php else: ?><p>ไม่พบข้อควรระวังที่คนไข้แจ้ง</p><?php endif ?>
<a href="intake.php?id=<?= (int)$form['id'] ?>">เปิดแบบฟอร์มเต็ม</a></section><?php endif ?>
<section class="card"><h2>การติดตาม</h2><?php if (!$events): ?><p class="none">ยังไม่ใส่วันนัดในเอกสารยา</p><?php else: ?><ul class="fu"><?php foreach ($events as $e): ?><li><div class="fu-when"><strong><?= h(thai_date($e['due'])) ?></strong></div><div class="fu-who"><?= h($e['label']) ?><span class="<?= $e['group'] === 'done' ? 'fu-done' : ($e['group'] === 'late' ? 'fu-miss' : '') ?>"><?= ['done' => 'ติดตามเสร็จแล้ว', 'late' => 'เลยกำหนด', 'today' => 'วันนี้'][$e['group']] ?? 'ยังไม่ถึงกำหนด' ?></span></div><a href="followup.php#f-<?= $id ?>-<?= h($e['ev']) ?>">บันทึกผล</a></li><?php endforeach ?></ul><?php endif ?></section>
<?php if ($me['role'] === 'admin'): ?><form method="post" class="danger" data-confirm="ลบข้อมูลคนไข้รายนี้?"><?= csrf_field() ?><input type="hidden" name="do" value="delete"><button class="ghost">ลบข้อมูล</button></form><?php endif ?>
<script src="../crypto-link.js"></script><script src="staff.js?v=2"></script>
<?php page_end();
