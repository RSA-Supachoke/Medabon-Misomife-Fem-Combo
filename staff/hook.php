<?php
// LINE webhook. Its only job is to learn the ID of the staff group: LINE gives a group's ID
// nowhere else. Every other message is ignored and nothing is stored from it.
const NO_SESSION = true;
require __DIR__ . '/inc/lib.php';
require __DIR__ . '/inc/line.php';
$body = (string)file_get_contents('php://input', false, null, 0, 1_000_000);
$s = line_settings();
$sig = base64_encode(hash_hmac('sha256', $body, $s['secret'], true));
if ($s['secret'] === '' || !hash_equals($sig, (string)($_SERVER['HTTP_X_LINE_SIGNATURE'] ?? ''))) { http_response_code(403); exit; }
foreach (json_decode($body, true)['events'] ?? [] as $e) {
    if ($s['code'] === '' || $s['code_until'] < time()) break;
    if (($e['type'] ?? '') !== 'message' || ($e['source']['type'] ?? '') !== 'group') continue;
    if (!preg_match('/^\s*เชื่อมกลุ่ม\s*(\d{6})\s*$/u', (string)($e['message']['text'] ?? ''), $m)) continue;
    if (!hash_equals($s['code'], $m[1])) {
        // Anyone can invite the account to a group, so guessing the code is limited.
        if (++$s['tries'] >= 10) $s['code'] = '';
        line_save($s);
        continue;
    }
    if (!preg_match('/^C[0-9a-f]{32}$/', (string)($e['source']['groupId'] ?? ''))) continue;
    $s['group'] = $e['source']['groupId'];
    $s['code'] = '';
    $s = line_hook_restore($s);
    line_save($s);
    audit('line_group', null, null, 'LINE');
    line_api($s['token'], '/v2/bot/message/reply', ['replyToken' => (string)($e['replyToken'] ?? ''), 'messages' => [['type' => 'text', 'text' => 'เชื่อมกลุ่มนี้แล้ว เมื่อคนไข้ส่งแบบฟอร์ม OPD ครบ ระบบจะแจ้งที่นี่']]]);
}
