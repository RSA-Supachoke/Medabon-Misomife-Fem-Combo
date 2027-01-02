<?php
// Front page: every patient in one list, each with their step and the next thing to do.
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/intake.php';
require __DIR__ . '/inc/followups.php';
require __DIR__ . '/inc/flow.php';
require_login();
intake_tables();
// Search is POSTed so patient names and ID numbers never reach URLs or server logs.
$term = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { check_csrf(); $term = post('q'); if ($term !== '') audit('search'); }
$stage = $term === '' && is_string($_GET['s'] ?? null) && isset(STAGES[$_GET['s']]) ? $_GET['s'] : '';
$all = flow_items();
$count = array_fill_keys(array_keys(STAGES), 0);
foreach ($all as $i) $count[$i['stage']]++;
if ($term !== '') {
    $key = id_key($term);
    $num = digits($term);
    $rows = array_filter($all, fn($i) => mb_stripos($i['name'], $term) !== false || (strlen($key) >= 5 && $key === $i['idn']) || (strlen($num) >= 9 && $num === $i['ph']));
} else {
    $rows = array_filter($all, fn($i) => $stage === '' ? $i['stage'] !== 'done' : $i['stage'] === $stage);
}
$total = count($rows);
$rows = array_slice($rows, 0, 200);
page_top('คนไข้'); ?>
<?php if (isset($_GET['deleted'])): ?><p class="ok">ลบข้อมูลแล้ว</p><?php endif ?>
<div class="card start"><div><strong>คนไข้ใหม่</strong><span>ส่งลิงก์แบบฟอร์ม OPD ให้คนไข้กรอกทาง LINE</span></div>
<div class="row"><button type="button" id="btn-blank">คัดลอกลิงก์ OPD</button><a class="btn ghost" href="edit.php">สร้างเอกสารยาโดยไม่มีแบบฟอร์ม</a></div></div>
<form method="post" action="index.php" class="search"><?= csrf_field() ?>
<input name="q" value="<?= h($term) ?>" placeholder="ชื่อ หรือเลขบัตร/เบอร์โทรแบบเต็ม" aria-label="ค้นหา"><button>ค้นหา</button><?php if ($term !== ''): ?><a class="btn ghost" href="index.php">ล้างการค้นหา</a><?php endif ?></form>
<nav class="tabs" aria-label="ขั้นตอน"><a href="index.php"<?= $stage === '' && $term === '' ? ' aria-current="page"' : '' ?>>ยังไม่เสร็จ <b><?= count($all) - $count['done'] ?></b></a><?php foreach (STAGES as $k => $label): ?><a href="index.php?s=<?= $k ?>"<?= $stage === $k ? ' aria-current="page"' : '' ?>><?= h($label) ?> <b><?= $count[$k] ?></b></a><?php endforeach ?></nav>
<p id="copy-msg" role="status" hidden></p>
<div class="card"><?php if (!$rows): ?><p class="none"><?= $term !== '' ? 'ไม่พบคนไข้ที่ค้นหา' : 'ไม่มีคนไข้ในขั้นนี้' ?></p><?php else: ?>
<ul class="fu flow"><?php foreach ($rows as $i): ?><li<?= $i['urgent'] ? ' class="urgent"' : '' ?>><span class="pill s-<?= $i['stage'] ?>"><?= h(STAGES[$i['stage']]) ?></span>
<div class="fu-who"><a href="<?= h($i['url']) ?>"><?= h($i['name']) ?></a> <small>บัตรลงท้าย <?= h(substr($i['idn'], -4)) ?></small><span><?= h($i['note']) ?></span></div>
<?php if (isset($i['copy'])): ?><button type="button" class="ghost" data-copy-intake="<?= $i['copy'] ?>" data-csrf="<?= csrf() ?>"><?= h($i['btn']) ?></button><?php else: ?><a class="btn<?= in_array($i['rank'], [5, 6], true) ? ' ghost' : '' ?>" href="<?= h($i['go']) ?>"><?= h($i['btn']) ?></a><?php endif ?></li><?php endforeach ?></ul>
<?php if ($total > 200): ?><p><small>แสดง 200 จาก <?= $total ?> ราย ใช้ช่องค้นหาเพื่อหารายอื่น</small></p><?php endif; endif ?></div>
<script src="index.js?v=1"></script>
<?php page_end();
