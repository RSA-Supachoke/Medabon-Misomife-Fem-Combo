<?php
// ?list=1 feeds the name picker on the A4 sheet. The list for people is index.php.
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/intake.php';
require_login();
if (!isset($_GET['list'])) go('index.php');
intake_tables();
$out = [];
foreach (q(INTAKE_SELECT . ' HAVING linked IS NULL ORDER BY i.updated_at DESC LIMIT 300') as $r) {
    $r = intake_open($r);
    $f = $r['d']['f'];
    $out[] = ['id' => (int)$r['id'], 'n' => intake_name($f), 'last4' => substr(id_key(fv($f, 'val:id_number')), -4), 'date' => thai_date($r['updated_at']),
        'state' => intake_reviewed($r) ? 'ตรวจแล้ว' : ($r['status'] === 'submitted' ? 'รอแพทย์ตรวจ' : 'กรอกไม่ครบ')];
}
json_out($out);
