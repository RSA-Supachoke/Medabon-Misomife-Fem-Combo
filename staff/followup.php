<?php
// Follow-up list built from the dates and times entered on each patient's sheet.
// Results are kept inside the encrypted record (key "fu"), so no extra table is needed.
require __DIR__ . '/inc/lib.php';
$me = require_login();
require __DIR__ . '/inc/followups.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $id = (int)post('id');
    $ev = post('ev');
    $do = post('do');
    if (!isset(EVENTS[$ev]) || !in_array($do, ['done', 'miss', 'next', 'undo'], true)) fail(400, 'คำสั่งไม่ถูกต้อง');
    db()->beginTransaction();
    q('SELECT id FROM mb_records WHERE id=? FOR UPDATE', [$id]);
    $r = load_record($id);
    $d = $r['d'];
    $slot = slot($d, $ev);
    if ($slot === '' || $slot !== post('slot')) fail(409, 'วันนัดของคนไข้รายนี้ถูกแก้ไขแล้ว กรุณาเปิดหน้าติดตามใหม่');
    $old = ($d['fu'][$ev]['slot'] ?? '') === $slot ? $d['fu'][$ev] : [];
    if ($do === 'next' && ($old['next'] ?? $d[EVENTS[$ev][1]]) > date('Y-m-d')) fail(409, 'รายการนี้ยังไม่ถึงกำหนด');
    if ($do === 'undo') unset($d['fu'][$ev]);
    else $d['fu'][$ev] = ['s' => $do, 'slot' => $slot, 'at' => now(), 'by' => $me['username'], 'miss' => ($old['miss'] ?? 0) + ($do === 'miss' ? 1 : 0),
        'quiet' => ($old['quiet'] ?? 0) + ($do === 'next' ? 1 : 0), 'next' => $do === 'next' ? date('Y-m-d', strtotime('+1 day')) : ($old['next'] ?? null)];
    q('UPDATE mb_records SET data_enc=?, updated_at=? WHERE id=?', [seal($d, $r['uid']), now(), $id]);
    audit('follow_' . $do, $id);
    db()->commit();
    go('followup.php?ok=' . $do);
}

$today = date('Y-m-d');
[$lists, $undated] = followups();
$doneTotal = count($lists['done']);
$lists['done'] = array_slice($lists['done'], 0, 100);

function show_list(array $items): void {
    if (!$items) { echo '<p class="none">ไม่มีรายการ</p>'; return; }
    echo '<ul class="fu">';
    foreach ($items as $i) {
        $fu = $i['fu'];
        $done = ($fu['s'] ?? '') === 'done';
        $moved = !$done && $i['due'] !== $i['date'];
        $state = match ($fu['s'] ?? '') {
            'done' => 'ติดตามเสร็จแล้ว',
            'next' => 'ไม่ตอบ ' . (int)$fu['quiet'] . ' ครั้ง เลื่อนล่าสุด',
            'miss' => 'ติดต่อไม่ได้ ' . (int)$fu['miss'] . ' ครั้ง ล่าสุด',
            default => '',
        }; ?>
<li id="f-<?= (int)$i['id'] ?>-<?= h($i['ev']) ?>"><div class="fu-when"><strong><?= h(thai_date($moved ? $i['due'] : $i['date'])) ?></strong><span><?= $moved ? 'ส่งใหม่ (นัดเดิม ' . h(thai_date($i['date'])) . ')' : ($i['time'] !== '' ? h($i['time']) . ' น.' : 'ไม่ระบุเวลา') ?></span></div>
<div class="fu-who"><a href="view.php?id=<?= (int)$i['id'] ?>"><?= h($i['d']['n']) ?></a><span><?= h($i['label']) ?> · <?= h(PACKS[$i['d']['pk']]) ?></span>
<?php if ($fu): ?><span class="<?= $done ? 'fu-done' : 'fu-miss' ?>"><?= h($state) ?> <?= h(thai_dt($fu['at'], substr($fu['at'], 11, 5))) ?> โดย <?= h($fu['by']) ?></span><?php endif ?></div>
<form method="post" class="row"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$i['id'] ?>"><input type="hidden" name="ev" value="<?= h($i['ev']) ?>"><input type="hidden" name="slot" value="<?= h($i['slot']) ?>">
<?php if ($done): ?><button name="do" value="undo" class="ghost">ยกเลิก</button>
<?php else: ?><button type="button" class="ghost" data-phone="<?= (int)$i['id'] ?>">ดูเบอร์</button><button name="do" value="miss" class="ghost">ติดต่อไม่ได้</button><?php if ($i['due'] <= date('Y-m-d')): ?><button name="do" value="next" class="ghost">ไม่ตอบ ส่งใหม่พรุ่งนี้</button><?php elseif ($moved): ?><button name="do" value="undo" class="ghost">ยกเลิกการเลื่อน</button><?php endif ?><button name="do" value="done">ติดตามเสร็จแล้ว</button><?php endif ?></form></li>
<?php }
    echo '</ul>';
}

page_top('ติดตามคนไข้');
$ok = ['done' => 'บันทึกว่าติดตามเสร็จแล้ว', 'next' => 'เลื่อนไปส่งใหม่พรุ่งนี้แล้ว', 'miss' => 'บันทึกว่าติดต่อไม่ได้ รายการยังอยู่ในหน้านี้', 'undo' => 'ยกเลิกผลการติดตามแล้ว'][$_GET['ok'] ?? ''] ?? ''; ?>
<?php if ($ok): ?><p class="ok" role="status"><?= h($ok) ?></p><?php endif ?>
<p>วันนี้ <?= h(thai_date($today)) ?> เวลา <?= date('H:i') ?> น.</p>
<p id="fu-msg" class="err" role="alert" hidden></p>
<section class="card<?= $lists['late'] ? ' late' : '' ?>"><h2>เลยกำหนด ยังไม่ได้ติดตาม (<?= count($lists['late']) ?>)</h2><?php show_list($lists['late']) ?></section>
<section class="card"><h2>วันนี้ (<?= count($lists['today']) ?>)</h2><?php show_list($lists['today']) ?></section>
<section class="card"><h2>7 วันข้างหน้า (<?= count($lists['week']) ?>)</h2><?php show_list($lists['week']) ?></section>
<details class="card"><summary>หลังจากนั้น (<?= count($lists['later']) ?>)</summary><?php show_list($lists['later']) ?></details>
<details class="card"><summary>ติดตามเสร็จแล้ว (<?= $doneTotal ?>)</summary><?php if ($doneTotal > 100): ?><p><small>แสดง 100 รายการล่าสุด</small></p><?php endif; show_list($lists['done']) ?></details>
<?php if ($undated): ?><p><small>มีคนไข้ <?= $undated ?> รายที่ยังไม่ได้กรอกวันที่ จึงไม่แสดงในหน้านี้</small></p><?php endif ?>
<script src="staff.js?v=2"></script>
<?php page_end();
