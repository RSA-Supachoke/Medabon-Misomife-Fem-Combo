<?php
// LINE Messaging API. Settings are encrypted and stored outside the web root.
// Messages go only to the listed staff IDs (push), never to all friends of the account (broadcast).
define('LINE_FILE', PRIVATE_DIR . '/line.enc');
const LINE_OA = '@591ufnto';

function line_settings(): array {
    $d = is_file(LINE_FILE) ? unseal((string)file_get_contents(LINE_FILE), 'line-settings') : [];
    return $d + ['token' => '', 'to' => [], 'on' => false, 'sent' => ''];
}
function line_save(array $d): void {
    $tmp = LINE_FILE . '.' . bin2hex(random_bytes(4));
    if (file_put_contents($tmp, seal($d, 'line-settings')) === false || !chmod($tmp, 0600) || !rename($tmp, LINE_FILE)) throw new RuntimeException('cannot save LINE settings');
}
/** @return array{0:int,1:array} HTTP status (0 = no connection) and decoded body */
function line_api(string $token, string $path, ?array $body = null): array {
    $c = curl_init((cfg()['line_api'] ?? 'https://api.line.me') . $path);
    $head = ['Authorization: Bearer ' . $token];
    if ($body !== null) {
        $head[] = 'Content-Type: application/json';
        curl_setopt_array($c, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => json_encode($body, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)]);
    }
    curl_setopt_array($c, [CURLOPT_HTTPHEADER => $head, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15]);
    $out = curl_exec($c);
    return [(int)curl_getinfo($c, CURLINFO_RESPONSE_CODE), is_string($out) ? (json_decode($out, true) ?: []) : []];
}
function line_problem(int $code): string {
    return match (true) {
        $code === 200 => '',
        $code === 0 => 'เชื่อมต่อ LINE ไม่ได้',
        $code === 401 => 'Channel access token ไม่ถูกต้องหรือหมดอายุ',
        $code === 400 => 'LINE ไม่รับ User ID นี้ ตรวจว่าเป็น ID จากช่องทางเดียวกับ token',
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
