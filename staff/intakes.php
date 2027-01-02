<?php
// Forms sent by patients. ?list=1 feeds the name picker on the A4 sheet.
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/intake.php';
require_login();
intake_tables();
$slots = [];
foreach (q('SELECT intake_id, slot FROM mb_intake_files') as $s) $slots[$s['intake_id']][] = (int)$s['slot'];

if (isset($_GET['list'])) {
    $out = [];
    foreach (q(INTAKE_SELECT . ' HAVING linked IS NULL ORDER BY i.updated_at DESC LIMIT 300') as $r) {
        $f = intake_open($r)['d']['f'];
        $out[] = ['id' => (int)$r['id'], 'n' => intake_name($f), 'last4' => substr(id_key(fv($f, 'val:id_number')), -4),
            'date' => thai_date($r['updated_at']), 'done' => $r['status'] === 'submitted'];
    }
    json_out($out);
}

$term = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { check_csrf(); $term = post('q'); audit('search'); }
$key = id_key($term);
$rows = [];
foreach (q(INTAKE_SELECT . ' ORDER BY i.updated_at DESC') as $r) {
    if ($term === '' && count($rows) >= 100) break;
    $r = intake_open($r);
    $f = $r['d']['f'];
    if ($term !== '' && mb_stripos(intake_name($f), $term) === false && !(strlen($key) >= 5 && $key === id_key(fv($f, 'val:id_number')))) continue;
    $rows[] = $r;
}
page_top('แบบฟอร์มคนไข้'); ?>
<?php if (isset($_GET['deleted'])): ?><p class="ok">ลบแบบฟอร์มแล้ว</p><?php endif ?>
<div class="card"><label>ลิงก์แบบฟอร์มเปล่า <small>ส่งให้คนไข้ใหม่กรอกก่อนรับบริการ</small><input id="blank-link" readonly></label><button id="btn-blank">คัดลอกลิงก์</button> <span id="blank-msg" role="status"></span></div>
<form method="post" class="search"><?= csrf_field() ?>
<input name="q" value="<?= h($term) ?>" placeholder="ชื่อ หรือเลขบัตรแบบเต็ม" aria-label="ค้นหา"><button>ค้นหา</button></form>
<div class="card scroll"><?php if (!$rows): ?><p><?= $term !== '' ? 'ไม่พบแบบฟอร์มที่ค้นหา' : 'ยังไม่มีแบบฟอร์มจากคนไข้' ?></p><?php else: ?>
<table><thead><tr><th>ชื่อ</th><th>เลขบัตร</th><th>สถานะ</th><th>แก้ไขล่าสุด</th><th>เอกสารแนะนำ</th></tr></thead><tbody>
<?php foreach ($rows as $r): $f = $r['d']['f']; $miss = intake_missing($f, $slots[$r['id']] ?? []); ?><tr><td><a href="intake.php?id=<?= $r['id'] ?>"><?= h(intake_name($f) ?: '(ยังไม่ใส่ชื่อ)') ?></a></td><td><?= h(mask(id_key(fv($f, 'val:id_number')))) ?></td>
<td><?= $r['status'] === 'submitted' ? 'ส่งแล้ว' : 'ยังไม่ส่ง' ?><?= $miss ? ' · ขาดส่วนที่ ' . implode(', ', $miss) : '' ?></td><td><?= h(thai_dt(substr($r['updated_at'], 0, 10), substr($r['updated_at'], 11, 5))) ?></td>
<td><?php if ($r['linked']): ?><a href="edit.php?id=<?= $r['linked'] ?>">เปิดเอกสาร</a><?php else: ?><a href="edit.php?intake=<?= $r['id'] ?>">สร้างเอกสาร</a><?php endif ?></td></tr><?php endforeach ?>
</tbody></table><?php endif ?></div>
<script src="intakes.js?v=1"></script>
<?php page_end();
