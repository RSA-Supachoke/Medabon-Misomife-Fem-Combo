<?php
// Daily LINE reminder. Run by the Plesk scheduler; it cannot be run from the web.
if (PHP_SAPI !== 'cli') exit;
require __DIR__ . '/lib.php';
require __DIR__ . '/followups.php';
require __DIR__ . '/line.php';
if (!is_file(CONFIG_FILE)) exit(1);
$s = line_settings();
$today = date('Y-m-d');
if (!$s['on'] || $s['token'] === '' || !$s['to'] || $s['sent'] === $today) exit;
[$lists] = followups();
$late = count($lists['late']);
$due = count($lists['today']);
if ($late + $due === 0) exit;
// Counts only: patient names and medicines are never sent through LINE.
$err = line_push($s, 'นัดติดตามคนไข้ ' . thai_date($today) . "\nวันนี้ $due นัด\nเลยกำหนด ยังไม่ได้ติดตาม $late นัด\n\nเปิดดูรายชื่อ (ต้องเข้าสู่ระบบ)\nhttps://medabon-misomife-fem-combo.webappthink.com/staff/followup.php");
audit($err === '' ? 'line_sent' : 'line_fail', null, null, 'ระบบ');
if ($err !== '') { echo $err, "\n"; exit(1); }
$s['sent'] = $today;
line_save($s);
