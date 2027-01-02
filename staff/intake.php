<?php
// One patient's intake form, opened by staff: the same page the patient fills in (../intake/index.html).
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/intake.php';
$id = (int)($_GET['id'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'GET') $_SESSION['next'] = "intake.php?id=$id"; // the LINE message links here; login.php comes back
$me = require_login();
unset($_SESSION['next']);
intake_tables();
$r = intake_by_id($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('do') === 'delete') {
        check_csrf();
        if ($me['role'] !== 'admin') fail(403, 'เฉพาะผู้ดูแลระบบเท่านั้น');
        q('UPDATE mb_intakes SET deleted_at=? WHERE id=?', [now(), $id]);
        audit('intake_delete', $id);
        go('index.php?deleted=1');
    }
    if (post('do') === 'review') {
        check_csrf();
        if (!$r) fail(404, 'ไม่พบแบบฟอร์มนี้');
        if ($r['status'] !== 'submitted' || intake_missing($r['d']['f'], intake_slots($id))) fail(409, 'แบบฟอร์มยังไม่ครบหรือคนไข้ยังไม่ส่ง จึงยังบันทึกว่าตรวจแล้วไม่ได้');
        $d = $r['d'];
        $d['review'] = ['by' => $me['username'], 'at' => now(), 'ver' => (int)$r['ver']];
        // The version the doctor was looking at must still be the current one.
        if ((int)post('ver') !== (int)$r['ver'] || !q('UPDATE mb_intakes SET data_enc=? WHERE id=? AND ver=?', [seal($d, $r['uid']), $id, $r['ver']])->rowCount()) fail(409, 'แบบฟอร์มนี้เพิ่งถูกแก้ไข กรุณาเปิดใหม่แล้วตรวจอีกครั้ง');
        audit('intake_review', $id);
        go("intake.php?id=$id");
    }
    intake_reply(function () use ($r, $id, $me) {
        if (!$_POST) throw new IntakeError('ข้อมูลใหญ่เกินไป', 413);
        if (!hash_equals(csrf(), post('csrf'))) throw new IntakeError('หน้านี้หมดอายุ กรุณาเปิดใหม่', 403);
        if (!$r) throw new IntakeError('ไม่พบแบบฟอร์มนี้', 404);
        $f = $r['d']['f'];
        if (post('do') === 'pick') {
            audit('intake_pick', $id);
            return ['id' => $id, 'n' => intake_name($f), 'idn' => id_key(fv($f, 'val:id_number')), 'ph' => digits(fv($f, 'val:phone')), 'alerts' => intake_alerts($f),
                'ga' => intake_ga($f), 'missing' => intake_missing($f, intake_slots($id)), 'reviewed' => intake_reviewed($r), 'linked' => $r['linked'] ? (int)$r['linked'] : null];
        }
        if (post('do') === 'link') { audit('intake_link', $id); return ['token' => $r['d']['token']]; }
        if (post('do') === 'save') audit('intake_edit', $id);
        return intake_action($r, post('do'), $me);
    });
}
if (!$r) fail(404, 'ไม่พบแบบฟอร์มนี้');
audit('intake_view', $id);
$d = $r['d'];
$miss = intake_missing($d['f'], intake_slots($id));
$alerts = intake_alerts($d['f']);
$reviewed = intake_reviewed($r);
$ready = !$miss && $r['status'] === 'submitted';

ob_start(); ?>
<section class="staff-bar no-print" id="intake-boot" data-id="<?= $id ?>" data-csrf="<?= csrf() ?>" aria-label="สำหรับเจ้าหน้าที่">
  <div class="staff-bar-row"><a href="index.php">กลับไปรายชื่อคนไข้</a><strong><?= $r['status'] === 'submitted' ? 'คนไข้ส่งแล้ว ' . h(thai_dt(substr($d['sent'], 0, 10), substr($d['sent'], 11, 5))) : 'ยังไม่ส่ง' ?></strong><?php if ($miss): ?><span>ขาดส่วนที่ <?= implode(', ', $miss) ?></span><?php endif ?></div>
  <?php if ($ga = intake_ga($d['f'])): ?><p>อายุครรภ์: <?= h($ga) ?></p><?php endif ?>
  <?php if ($alerts): ?><ul><?php foreach ($alerts as $a): ?><li><?= h($a) ?></li><?php endforeach ?></ul><?php endif ?>
  <?php if ($d['staff']): ?><p>เจ้าหน้าที่แก้ไขล่าสุด: <?= h($d['staff']['by']) ?> <?= h(thai_dt(substr($d['staff']['at'], 0, 10), substr($d['staff']['at'], 11, 5))) ?></p><?php endif ?>
  <?php if ($reviewed): ?><p><strong>ตรวจข้อมูลแล้ว</strong> โดย <?= h($d['review']['by']) ?> <?= h(thai_dt(substr($d['review']['at'], 0, 10), substr($d['review']['at'], 11, 5))) ?></p>
  <?php elseif (isset($d['review'])): ?><p>ข้อมูลถูกแก้ไขหลังการตรวจครั้งก่อน ต้องตรวจใหม่</p><?php endif ?>
  <div class="staff-bar-row submit-row">
    <?php if ($ready && !$reviewed): ?><form method="post" id="staff-review" data-alerts="<?= count($alerts) ?>"><?= csrf_field() ?><input type="hidden" name="ver" value="<?= (int)$r['ver'] ?>"><button name="do" value="review" class="btn btn-primary">ตรวจแล้ว ใช้ยาได้</button></form><?php endif ?>
    <a class="btn <?= $ready && !$reviewed ? 'btn-secondary' : 'btn-primary' ?>" href="edit.php?<?= $r['linked'] ? 'id=' . $r['linked'] : 'intake=' . $id ?>"><?= $r['linked'] ? 'เปิดเอกสารยา' : 'เลือกเอกสารยา' ?></a>
    <?php if (!$r['linked']): ?><button type="button" class="btn btn-secondary" id="staff-copy-link">คัดลอกลิงก์แก้ไขให้คนไข้</button><?php endif ?>
    <?php if ($me['role'] === 'admin'): ?><form method="post" id="staff-delete"><?= csrf_field() ?><button name="do" value="delete" class="btn btn-secondary">ลบ</button></form><?php endif ?>
    <span id="staff-link-msg" role="status"></span>
  </div>
</section>
<?php $bar = ob_get_clean();

$html = (string)file_get_contents(__DIR__ . '/../intake/index.html');
if (!str_contains($html, '<!-- staff-slot -->')) fail(500, 'ไฟล์ intake/index.html ไม่ตรงกับระบบเจ้าหน้าที่ กรุณาอัปโหลดเวอร์ชันล่าสุด');
$html = preg_replace('~\b(src|href|data-example-img)="(?!https?:|#|data:|\./)(?=[\w./-]+\.(?:js|css|jpg|png)\b)~', '$1="../intake/', $html);
$html = str_replace('<!-- staff-slot -->', $bar, $html);
$html = preg_replace('~<title>.*?</title>~s', '<title>แบบฟอร์มคนไข้ — ระบบคนไข้</title>', $html);
$html = str_replace('</body>', '<script src="intake.js?v=2"></script></body>', $html);
sheet_headers();
echo $html;
