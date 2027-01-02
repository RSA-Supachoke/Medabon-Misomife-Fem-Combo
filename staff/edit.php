<?php
// Patient form drawn on the same A4 sheet the patient sees (inc/sheet-template.php).
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/intake.php';
$me = require_login();
$id = (int)($_GET['id'] ?? 0);
$rec = $id ? load_record($id) : null;
intake_tables();
$blank = ['n'=>'','id'=>'','ph'=>'','pk'=>'medabon','d1d'=>'','d1t'=>'','d2d'=>'','d2t'=>'','m'=>'','f7'=>'','f14'=>'','ln'=>LINES[0],'note'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($blank as $k => $_) $d[$k] = post($k);
    $d['id'] = digits($d['id']);
    $d['ph'] = digits($d['ph']);
    $okDate = fn($v) => $v === '' || (($t = DateTime::createFromFormat('!Y-m-d', $v)) && $t->format('Y-m-d') === $v);
    $okTime = fn($v) => $v === '' || preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $v);
    $err = '';
    if ($d['n'] === '' || mb_strlen($d['n']) > 150) $err = 'กรุณากรอกชื่อ-นามสกุลบนเอกสาร';
    elseif (strlen($d['id']) !== 13) $err = 'เลขบัตรประชาชนต้องครบ 13 หลัก';
    elseif (!in_array(strlen($d['ph']), [9, 10], true)) $err = 'เบอร์โทรศัพท์ต้องมี 9–10 หลัก';
    elseif (!isset(PACKS[$d['pk']], METHODS[$d['m']]) || !in_array($d['ln'], LINES, true)) $err = 'ตัวเลือกไม่ถูกต้อง';
    elseif (!$okDate($d['d1d']) || !$okDate($d['d2d']) || !$okDate($d['f7']) || !$okDate($d['f14']) || !$okTime($d['d1t']) || !$okTime($d['d2t'])) $err = 'วันที่หรือเวลาไม่ถูกต้อง';
    elseif (mb_strlen($d['note']) > 2000) $err = 'หมายเหตุยาวเกินไป';
    // A patient chosen from the intake forms: only the same ID number may be joined to that form.
    $from = $rec || post('intake') === '' ? null : intake_by_id((int)post('intake'));
    if ($err === '' && post('intake') !== '' && !$rec) {
        if (!$from) $err = 'ไม่พบแบบฟอร์มที่เลือก กรุณาเลือกชื่อใหม่';
        elseif ($from['linked']) $err = 'แบบฟอร์มนี้มีเอกสารแล้ว กรุณาเปิดจากหน้าคนไข้';
        elseif (!hash_equals($from['id_hmac'], blind('id', $d['id']))) $err = 'เลขบัตรไม่ตรงกับแบบฟอร์มของชื่อที่เลือก กรุณาเลือกชื่อใหม่ หรือแก้เลขบัตรในแบบฟอร์มก่อน';
    }
    header('Content-Type: application/json; charset=utf-8');
    if ($err !== '') {
        http_response_code(422);
        exit(json_encode(['error' => $err], JSON_UNESCAPED_UNICODE));
    }
    // Follow-up results (followup.php) are not on this form, so carry them over.
    if (isset($rec['d']['fu'])) $d['fu'] = $rec['d']['fu'];
    $hm = [blind('id', $d['id']), blind('phone', $d['ph'])];
    if ($rec) {
        q('UPDATE mb_records SET id_hmac=?, phone_hmac=?, data_enc=?, updated_at=? WHERE id=?', [...$hm, seal($d, $rec['uid']), now(), $id]);
        audit('update', $id);
    } else {
        $uid = bin2hex(random_bytes(16));
        q('INSERT INTO mb_records (uid, id_hmac, phone_hmac, data_enc, created_by, created_at, updated_at) VALUES (?,?,?,?,?,?,?)', [$uid, ...$hm, seal($d, $uid), $me['id'], now(), now()]);
        $id = (int)db()->lastInsertId();
        audit('create', $id);
        if ($from) q('UPDATE mb_intakes SET record_id=? WHERE id=?', [$id, $from['id']]);
    }
    exit(json_encode(['id' => $id]));
}

$d = $rec['d'] ?? $blank;
$joined = $rec ? intake_for_record($id) : null;
$info = $joined ? ['id' => (int)$joined['id'], 'alerts' => intake_alerts($joined['d']['f']), 'ga' => intake_ga($joined['d']['f']), 'missing' => intake_missing($joined['d']['f'], intake_slots((int)$joined['id'])), 'reviewed' => intake_reviewed($joined)] : null;
$html = sheet_html();
$button = '~<!-- staff-slot:button -->.*?<!-- /staff-slot:button -->~s';
if (!preg_match($button, $html) || !str_contains($html, '<!-- staff-slot:panel -->')) fail(500, 'ไฟล์ sheet-template.php ไม่ตรงกับระบบเจ้าหน้าที่ กรุณาอัปโหลดเวอร์ชันล่าสุด');
if ($rec) audit('reveal', $id); // the sheet shows the full ID and phone number

ob_start(); ?>
<section class="staff-panel no-print" id="staff-panel" aria-label="ข้อมูลสำหรับเจ้าหน้าที่" data-id="<?= $id ?: '' ?>" data-csrf="<?= csrf() ?>" data-pick="<?= $rec ? '' : ((int)($_GET['intake'] ?? 0) ?: '') ?>" data-info="<?= $info ? h(json_encode($info, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) : '' ?>" data-record="<?= h(json_encode($d, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)) ?>">
  <div class="staff-panel-head"><strong id="staff-title"><?= $rec ? 'แก้ไขข้อมูลคนไข้' : 'เพิ่มคนไข้' ?></strong><span><a href="followup.php">ติดตาม</a> · <a href="index.php">คนไข้</a></span></div>
  <div class="staff-fields">
    <label>เลขบัตรประชาชน (13 หลัก)<input id="staff-id" inputmode="numeric" maxlength="20" autocomplete="off"></label>
    <label>เบอร์โทรศัพท์<input id="staff-ph" type="tel" maxlength="15" autocomplete="off"></label>
    <label>หมายเหตุ (คนไข้ไม่เห็น)<textarea id="staff-note" rows="1" maxlength="2000"></textarea></label>
  </div>
  <div class="intake-info" id="intake-info" hidden></div>
  <p id="staff-msg" role="status" hidden></p>
</section>
<?php $panel = ob_get_clean();

$html = preg_replace($button, '<button type="button" id="staff-save" class="tool-btn staff-save">บันทึกลงฐานข้อมูล</button>', $html);
$html = str_replace('<!-- staff-slot:panel -->', $panel, $html);
$html = preg_replace('~<title>.*?</title>~s', '<title>' . ($rec ? 'แก้ไขข้อมูลคนไข้' : 'เพิ่มคนไข้') . ' — ระบบคนไข้</title>', $html);
$html = str_replace('</head>', '<link rel="stylesheet" href="sheet.css?v=2"></head>', $html);
$html = str_replace('</body>', '<script src="sheet.js?v=3"></script><script src="picker.js?v=2"></script></body>', $html);
sheet_headers();
echo $html;
