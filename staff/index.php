<?php
require __DIR__ . '/inc/lib.php';
require_login();
// Search is POSTed so patient names and ID numbers never reach URLs or server logs.
$term = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { check_csrf(); $term = post('q'); }
$num = digits($term);
$exact = strlen($num) >= 9 && preg_match('/^[\d\s-]+$/', $term);
$rows = [];
if ($term !== '') {
    audit('search');
    if ($exact) {
        $found = q('SELECT * FROM mb_records WHERE deleted_at IS NULL AND (id_hmac=? OR phone_hmac=?) ORDER BY id DESC LIMIT 200',
            [blind('id', $num), blind('phone', $num)]);
    } else {
        $found = q('SELECT * FROM mb_records WHERE deleted_at IS NULL ORDER BY id DESC');
    }
} else {
    $found = q('SELECT * FROM mb_records WHERE deleted_at IS NULL ORDER BY id DESC LIMIT 50');
}
while ($r = $found->fetch()) {
    $r['d'] = unseal($r['data_enc'], $r['uid']);
    if ($term !== '' && !$exact && mb_stripos($r['d']['n'], $term) === false) continue;
    $rows[] = $r;
    if (count($rows) >= 200) break;
}
page_top('รายชื่อคนไข้'); ?>
<form method="post" class="search"><?= csrf_field() ?>
<input name="q" value="<?= h($term) ?>" placeholder="ชื่อ หรือเลขบัตร/เบอร์โทรแบบเต็ม" aria-label="ค้นหา">
<button>ค้นหา</button><a class="btn" href="edit.php">+ เพิ่มคนไข้</a></form>
<?php if (isset($_GET['deleted'])): ?><p class="ok">ลบข้อมูลแล้ว</p><?php endif ?>
<div class="card scroll"><?php if (!$rows): ?><p><?= $term !== '' ? 'ไม่พบข้อมูลที่ค้นหา' : 'ยังไม่มีข้อมูลคนไข้' ?></p><?php else: ?>
<table><thead><tr><th>ชื่อ</th><th>เลขบัตร</th><th>ยา</th><th>ยาเม็ดที่ 1</th><th>นัด 7 วัน</th><th>นัด 14 วัน</th></tr></thead><tbody>
<?php foreach ($rows as $r): $d = $r['d']; ?><tr><td><a href="view.php?id=<?= $r['id'] ?>"><?= h($d['n']) ?></a></td><td><?= h(mask($d['id'])) ?></td><td><?= h(PACKS[$d['pk']]) ?></td><td><?= h(thai_date($d['d1d'])) ?></td><td><?= h(thai_date($d['f7'])) ?></td><td><?= h(thai_date($d['f14'])) ?></td></tr><?php endforeach ?>
</tbody></table><?php endif ?></div>
<?php page_end();
