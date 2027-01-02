<?php
// LINE Messaging API. Settings are encrypted and stored outside the web root.
// Messages go only to the listed staff IDs (push), never to all friends of the account (broadcast).
define('LINE_FILE', PRIVATE_DIR . '/line.enc');
const LINE_OA = '@591ufnto';
const SITE = 'https://kkrsaopd.webappthink.com/';
const LINE_HOOK = SITE . 'staff/hook.php';

function line_settings(): array {
    $d = is_file(LINE_FILE) ? unseal((string)file_get_contents(LINE_FILE), 'line-settings') : [];
    return $d + ['token' => '', 'to' => [], 'on' => false, 'sent' => '',
        // staff group: channel secret, group ID, one-time code, and the webhook to put back afterwards
        'secret' => '', 'group' => '', 'code' => '', 'code_until' => 0, 'tries' => 0, 'old_hook' => ''];
}
function line_save(array $d): void {
    $tmp = LINE_FILE . '.' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, seal($d, 'line-settings')) === false || !chmod($tmp, 0600) || !rename($tmp, LINE_FILE)) throw new RuntimeException('cannot save LINE settings');
}
/** @return array{0:int,1:array} HTTP status (0 = no connection) and decoded body */
function line_api(string $token, string $path, ?array $body = null, string $method = 'POST', int $wait = 15): array {
    $c = curl_init((cfg()['line_api'] ?? 'https://api.line.me') . $path);
    $head = ['Authorization: Bearer ' . $token];
    if ($body !== null) {
        $head[] = 'Content-Type: application/json';
        curl_setopt_array($c, [CURLOPT_CUSTOMREQUEST => $method, CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
    curl_setopt_array($c, [CURLOPT_HTTPHEADER => $head, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => $wait]);
    $out = curl_exec($c);
    return [(int)curl_getinfo($c, CURLINFO_RESPONSE_CODE), is_string($out) ? (json_decode($out, true) ?: []) : []];
}
function line_problem(int $code): string {
    return match (true) {
        $code === 200 => '',
        $code === 0 => 'เชื่อมต่อ LINE ไม่ได้',
        $code === 401 => 'Channel access token ไม่ถูกต้องหรือหมดอายุ',
        $code === 400 => 'LINE ไม่รับผู้รับนี้ ตรวจว่า User ID มาจากช่องทางเดียวกับ token หรือ LINE OA ยังอยู่ในกลุ่ม',
        $code === 429 => 'ส่งเกินโควตาข้อความของ LINE OA',
        default => "LINE ตอบกลับรหัส $code",
    };
}
/** Sends to every recipient; returns the first problem, or '' when all were accepted. */
function line_push(array $s, string $text): string {
    $err = '';
    foreach ($s['to'] as $to) {
        $p = line_problem(line_api($s['token'], '/v2/bot/message/push', ['to' => $to, 'messages' => [['type' => 'text', 'text' => $text]]])[0]);
        if ($err === '') $err = $p;
    }
    return $err;
}
function line_hook(string $token): array {
    [$code, $d] = line_api($token, '/v2/bot/channel/webhook/endpoint');
    return ['code' => $code, 'url' => (string)($d['endpoint'] ?? ''), 'active' => (bool)($d['active'] ?? false)];
}
function line_hook_set(string $token, string $url): string {
    return line_problem(line_api($token, '/v2/bot/channel/webhook/endpoint', ['endpoint' => $url], 'PUT')[0]);
}
/** Puts back the webhook another system was using before the group was linked. */
function line_hook_restore(array $s): array {
    if ($s['old_hook'] !== '' && line_hook_set($s['token'], $s['old_hook']) === '') $s['old_hook'] = '';
    return $s;
}
/** Tells the staff group that a form is ready. No name and no health details. */
function line_tell_group(int $intake, bool $again): void {
    $s = line_settings();
    if ($s['token'] === '' || $s['group'] === '') return;
    $text = ($again ? 'คนไข้แก้แบบฟอร์ม OPD หลังตรวจแล้ว ต้องตรวจใหม่' : 'คนไข้ส่งแบบฟอร์ม OPD ครบแล้ว รอแพทย์ตรวจ')
        . "\n" . thai_dt(date('Y-m-d'), date('H:i')) . "\n\nเปิดดู (ต้องเข้าสู่ระบบ)\n" . SITE . "staff/intake.php?id=$intake";
    $code = line_api($s['token'], '/v2/bot/message/push', ['to' => $s['group'], 'messages' => [['type' => 'text', 'text' => $text]]], 'POST', 8)[0];
    audit($code === 200 ? 'line_sent' : 'line_fail', $intake, null, 'ระบบ');
}
