<?php
// One patient's intake form, opened by staff: the same page the patient fills in (../intake/index.html).
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/intake.php';
$me = require_login();
intake_tables();
$id = (int)($_GET['id'] ?? 0);
$r = intake_by_id($id);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post('do') === 'delete') {
        check_csrf();
        if ($me['role'] !== 'admin') fail(403, 'เฉพาะผู้ดูแลระบบเท่านั้น');
        q('UPDATE mb_intakes SET deleted_at=? WHERE id=?', [now(), $id]);
        audit('intake_delete', $id);
        go('intakes.php?deleted=1');
    }
    intake_reply(function () use ($r, $id, $me) {
        if (!$_POST) throw new IntakeError('ข้อมูลใหญ่เกินไป', 413);
        if (!hash_equals(csrf(), post('csrf'))) throw new IntakeError('หน้านี้หมดอายุ กรุณาเปิดใหม่', 403);
        if (!$r) throw new IntakeError('ไม่พบแบบฟอร์มนี้', 404);
        $f = $r['d']['f'];
        if (post('do') === 'pick') {
            audit('intake_pick', $id);
            return ['id' => $id, 'n' => intake_name($f), 'idn' => id_key(fv($f, 'val:id_number')), 'ph' => digits(fv($f, 'val:phone')), 'alerts' => intake_alerts($f),
                'ga' => intake_ga($f), 'missing' => intake_missing($f, intake_slots($id)), 'linked' => $r['linked'] ? (int)$r['linked'] : null];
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

ob_start(); ?>
<section class="staff-bar no-print" id="intake-boot" data-id="<?= $id ?>" data-csrf="<?= csrf() ?>" aria-label="สำหรับเจ้าหน้าที่">
  <div class="staff-bar-row"><a href="intakes.php">กลับไปรายการแบบฟอร์ม</a><strong><?= $r['status'] === 'submitted' ? 'คนไข้ส่งแล้ว ' . h(thai_dt(substr($d['sent'], 0, 10), substr($d['sent'], 11, 5))) : 'ยังไม่ส่ง' ?></strong><?php if ($miss): ?><span>ขาดส่วนที่ <?= implode(', ', $miss) ?></span><?php endif ?></div>
  <?php if ($ga = intake_ga($d['f'])): ?><p>อายุครรภ์: <?= h($ga) ?></p><?php endif ?>
  <?php if ($alerts): ?><ul><?php foreach ($alerts as $a): ?><li><?= h($a) ?></li><?php endforeach ?></ul><?php endif ?>
  <?php if ($d['staff']): ?><p>เจ้าหน้าที่แก้ไขล่าสุด: <?= h($d['staff']['by']) ?> <?= h(thai_dt(substr($d['staff']['at'], 0, 10), substr($d['staff']['at'], 11, 5))) ?></p><?php endif ?>
  <div class="staff-bar-row submit-row">
    <a class="btn btn-primary" href="edit.php?<?= $r['linked'] ? 'id=' . $r['linked'] : 'intake=' . $id ?>"><?= $r['linked'] ? 'เปิดเอกสารแนะนำ' : 'สร้างเอกสารแนะนำ' ?></a>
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
$html = str_replace('</body>', '<script src="intake.js?v=1"></script></body>', $html);
sheet_headers();
echo $html;
