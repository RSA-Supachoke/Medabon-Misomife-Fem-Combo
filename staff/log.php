<?php
require __DIR__ . '/inc/lib.php';
require_login(true);
$rows = q('SELECT * FROM mb_audit ORDER BY id DESC LIMIT 300')->fetchAll();
page_top('บันทึกการเข้าดู'); ?>
<div class="card scroll"><table><thead><tr><th>เวลา</th><th>ผู้ใช้</th><th>การกระทำ</th><th>รหัสข้อมูล</th><th>IP</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?><tr><td><?= h($r['created_at']) ?></td><td><?= h($r['username']) ?></td><td><?= h(ACTIONS[$r['action']] ?? $r['action']) ?></td><td><?= h($r['record_id'] ?? '-') ?></td><td><?= h($r['ip']) ?></td></tr><?php endforeach ?>
</tbody></table></div><p><small>แสดง 300 รายการล่าสุด</small></p>
<?php page_end();
