<?php
// Patient intake forms: shared by intake/api.php (patients) and the staff pages.
// Patients open a saved form with its private link plus their ID number.
const INTAKE_STAFF_FIELDS = ['val:hn_cn', 'val:service_code_9', 'val:doh_drug_reg'];
const INTAKE_MAX_FAILS = 10;
const INTAKE_LOCK_MINUTES = 15;
const INTAKE_NEW_PER_HOUR = 40; // per IP address; clinics and mobile networks share one

class IntakeError extends RuntimeException {
    public function __construct(string $msg, public int $http = 422) { parent::__construct($msg); }
}

function intake_tables(): void {
    $sql = require __DIR__ . '/schema.php';
    db()->exec($sql['intakes']);
    db()->exec($sql['intake_files']);
}

// --- the form's answers: val:<id>, radio:<name>, chk:<id or name:value>
function fv(array $f, string $k): string { return is_string($f[$k] ?? null) ? trim($f[$k]) : ''; }
function fc(array $f, string $k): bool { return ($f["chk:$k"] ?? false) === true; }
function fgroup(array $f, string $name, array $ids): bool {
    foreach ($f as $k => $v) if ($v === true && str_starts_with($k, "chk:$name:")) return true;
    foreach ($ids as $id) if (fc($f, $id)) return true;
    return false;
}
function id_key(string $raw): string { return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $raw)); }
function thai_id_ok(string $d): bool {
    if (!preg_match('/^\d{13}$/', $d)) return false;
    for ($i = $sum = 0; $i < 12; $i++) $sum += (int)$d[$i] * (13 - $i);
    return (11 - $sum % 11) % 10 === (int)$d[12];
}
function intake_fields(string $json): array {
    $f = json_decode($json, true);
    if (!is_array($f) || count($f) > 200) throw new IntakeError('ข้อมูลไม่ถูกต้อง');
    foreach ($f as $k => $v) {
        if (!preg_match('/^(val|radio|chk):[^\x00-\x1f]{1,120}$/u', (string)$k) || !(is_bool($v) || (is_string($v) && mb_strlen($v) <= 2000))) throw new IntakeError('ข้อความบางช่องยาวเกินไป');
    }
    $id = id_key(fv($f, 'val:id_number'));
    if (fv($f, 'val:id_type') === 'passport' ? !preg_match('/^[A-Z0-9]{5,20}$/', $id) : !thai_id_ok($id)) throw new IntakeError('เลขบัตรประชาชนไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง');
    return $f;
}
function intake_name(array $f): string { return trim(fv($f, 'val:title_prefix') . fv($f, 'val:full_name')); }
function intake_date(array $f, string $p): ?DateTimeImmutable {
    [$d, $m, $y] = [(int)fv($f, "val:{$p}_day"), (int)fv($f, "val:{$p}_month"), (int)fv($f, "val:{$p}_year_be") - 543];
    return $y > 1900 && checkdate($m, $d, $y) ? new DateTimeImmutable("$y-$m-$d") : null;
}
function intake_age(array $f): ?int { $d = intake_date($f, 'dob'); return $d ? $d->diff(new DateTimeImmutable('today'))->y : null; }

// Parts of the form that are still incomplete. $slots: files already stored.
function intake_missing(array $f, array $slots): array {
    $has = fn(string ...$k) => !in_array('', array_map(fn($x) => fv($f, $x), $k), true);
    $age = intake_age($f);
    $ok = [
        1 => $age !== null && fc($f, 'callback_consent') && $has('val:title_prefix', 'val:full_name', 'val:id_number', 'val:shipping_address', 'val:phone', 'val:guardian_name', 'val:guardian_relation', 'val:guardian_phone', 'radio:marital_status', 'radio:health_right'),
        2 => $has('radio:counseling_result', 'radio:pregnancy_context') && fgroup($f, 'unprepared_reasons', ['chk_reason_other']),
        3 => intake_date($f, 'lmp') !== null && $has('val:gravida', 'radio:menstrual_regularity', 'radio:attempted_this_preg', 'radio:has_disease', 'radio:regular_meds', 'radio:drug_allergy', 'radio:anemia_transfusion', 'radio:heart_lung_history')
            && fgroup($f, 'contraception', ['chk_iud', 'chk_contra_other']) && fgroup($f, 'surgery_history', ['chk_cs', 'chk_surgery_other']) && fgroup($f, 'health_behaviors', ['chk_smoke']),
        4 => $has('radio:scr_ckd', 'radio:scr_ectopic', 'radio:scr_iud_in_situ', 'radio:scr_steroid_asthma', 'radio:scr_bleeding_anemia'),
        5 => $has('val:weight_kg', 'val:height_cm', 'val:us_ga_weeks'),
        6 => !array_diff([1, 2, 3], $slots),
        7 => fc($f, 'consent_method_med') && fc($f, 'consent_agreed') && in_array(5, $slots, true) && ($age === null || $age >= 15 || in_array(6, $slots, true)),
    ];
    return array_keys(array_filter($ok, fn($x) => !$x));
}

// What the clinic should see before giving the medicine.
function intake_alerts(array $f): array {
    $a = [];
    $detail = fn(string $label, string $k) => $label . ': ' . (fv($f, $k) ?: 'ไม่ได้ระบุ');
    if (fv($f, 'radio:scr_ectopic') === 'มี') $a[] = 'ข้อห้ามใช้ยา: สงสัยท้องนอกมดลูก';
    if (fv($f, 'radio:scr_ckd') === 'มี') $a[] = 'ข้อห้ามใช้ยา: ไตวายเรื้อรังรุนแรง';
    if (fv($f, 'radio:drug_allergy') === 'แพ้') $a[] = $detail('แพ้ยา', 'val:drug_allergy_detail');
    if (fv($f, 'radio:scr_iud_in_situ') === 'มี') $a[] = 'ใส่ห่วงอนามัยอยู่';
    if (fv($f, 'radio:scr_steroid_asthma') === 'มี') $a[] = 'ใช้สเตียรอยด์ระยะยาว หรือหอบหืดคุมไม่ได้';
    if (fv($f, 'radio:scr_bleeding_anemia') === 'มี') $a[] = 'เลือดออกผิดปกติ ใช้ยาละลายลิ่มเลือด หรือซีดรุนแรง';
    if (fv($f, 'radio:anemia_transfusion') === 'เคย') $a[] = 'เคยซีดหรือรับเลือด';
    if (fv($f, 'radio:heart_lung_history') === 'เคย') $a[] = 'เคยเป็นโรคหัวใจหรือปอด';
    if (fv($f, 'radio:has_disease') === 'มี') $a[] = $detail('โรคประจำตัว', 'val:disease_detail');
    if (fv($f, 'radio:regular_meds') === 'มี') $a[] = $detail('ยาประจำ', 'val:regular_meds_detail');
    if (fv($f, 'radio:attempted_this_preg') === 'มี') $a[] = $detail('เคยพยายามยุติครรภ์นี้', 'val:attempted_detail');
    if (fv($f, 'radio:counseling_result') === 'ตั้งครรภ์ต่อ') $a[] = 'ผลการปรึกษา: เลือกตั้งครรภ์ต่อ';
    if (($age = intake_age($f)) !== null && $age < 15) $a[] = "อายุ $age ปี ต้องมีผู้ปกครองลงนาม";
    return $a;
}
function intake_ga(array $f): string {
    $out = [];
    if ($lmp = intake_date($f, 'lmp')) {
        $days = $lmp->diff(new DateTimeImmutable('today'));
        if (!$days->invert && $days->days <= 300) $out[] = 'นับจาก LMP ถึงวันนี้ ' . intdiv($days->days, 7) . ' สัปดาห์ ' . $days->days % 7 . ' วัน' . ($days->days > 84 ? ' (เกิน 12 สัปดาห์)' : '');
    }
    if (($w = fv($f, 'val:us_ga_weeks')) !== '') {
        $d = (int)fv($f, 'val:us_ga_days');
        $out[] = "อัลตราซาวด์ที่กรอกไว้ $w สัปดาห์ $d วัน" . ((int)$w * 7 + $d > 84 ? ' (เกิน 12 สัปดาห์)' : '');
    }
    return implode(' · ', $out);
}

// --- storage
const INTAKE_SELECT = 'SELECT i.*, (SELECT r.id FROM mb_records r WHERE r.id=i.record_id AND r.deleted_at IS NULL) AS linked FROM mb_intakes i WHERE i.deleted_at IS NULL';
function intake_open(array $row): array { return $row + ['d' => unseal($row['data_enc'], $row['uid'])]; }
// Checked by the doctor. Any later change to the answers bumps ver and needs a new check.
function intake_reviewed(array $r): bool { return $r['status'] === 'submitted' && ($r['d']['review']['ver'] ?? 0) === (int)$r['ver']; }
// Tell the staff group once per form, and again only when a form that was already checked changes.
function intake_news(array $d): bool { return empty($d['told']) || ($d['review']['at'] ?? '') >= $d['told']; }
function intake_slots(int $id): array { return array_map('intval', q('SELECT slot FROM mb_intake_files WHERE intake_id=?', [$id])->fetchAll(PDO::FETCH_COLUMN)); }
function intake_by_id(int $id): ?array { $r = q(INTAKE_SELECT . ' AND i.id=?', [$id])->fetch(); return $r ? intake_open($r) : null; }
function intake_for_record(int $record): ?array { $r = q(INTAKE_SELECT . ' AND i.record_id=? ORDER BY i.id DESC LIMIT 1', [$record])->fetch(); return $r ? intake_open($r) : null; }

function intake_create(array $f): array {
    $ip = blind('ip', client_ip());
    if (q('SELECT COUNT(*) FROM mb_intakes WHERE ip_hmac=? AND created_at>?', [$ip, date('Y-m-d H:i:s', time() - 3600)])->fetchColumn() >= INTAKE_NEW_PER_HOUR) throw new IntakeError('มีการส่งแบบฟอร์มจากเครือข่ายนี้มากเกินไป กรุณาลองใหม่ภายหลัง', 429);
    foreach (INTAKE_STAFF_FIELDS as $k) unset($f[$k]);
    $uid = bin2hex(random_bytes(16));
    $token = bin2hex(random_bytes(24));
    $d = ['ref' => 'SC-' . substr((string)((int)date('Y') + 543), 2) . date('md') . '-' . random_int(1000, 9999), 'token' => $token, 'f' => $f, 'sent' => '', 'staff' => null];
    q('INSERT INTO mb_intakes (uid, token_hash, id_hmac, data_enc, ip_hmac, created_at, updated_at) VALUES (?,?,?,?,?,?,?)',
        [$uid, hash('sha256', $token), blind('id', id_key(fv($f, 'val:id_number'))), seal($d, $uid), $ip, now(), now()]);
    return intake_by_id((int)db()->lastInsertId());
}

// A patient's link and ID number. Wrong numbers are counted and the form locks for a while.
function intake_unlock(string $token, string $id): array {
    $r = preg_match('/^[0-9a-f]{48}$/', $token) ? q(INTAKE_SELECT . ' AND i.token_hash=?', [hash('sha256', $token)])->fetch() : false;
    if (!$r) throw new IntakeError('ไม่พบแบบฟอร์มนี้ กรุณาตรวจว่าคัดลอกลิงก์มาครบ หรือติดต่อคลินิก', 404);
    if ($r['locked_until'] !== null && $r['locked_until'] > now()) throw new IntakeError('ใส่เลขบัตรผิดหลายครั้ง กรุณารอ ' . INTAKE_LOCK_MINUTES . ' นาทีแล้วลองใหม่', 429);
    if (!hash_equals($r['id_hmac'], blind('id', id_key($id)))) {
        q('UPDATE mb_intakes SET fails=fails+1 WHERE id=?', [$r['id']]);
        q('UPDATE mb_intakes SET fails=0, locked_until=? WHERE id=? AND fails>=?', [date('Y-m-d H:i:s', time() + INTAKE_LOCK_MINUTES * 60), $r['id'], INTAKE_MAX_FAILS]);
        throw new IntakeError('เลขบัตรไม่ตรงกับแบบฟอร์มนี้', 403);
    }
    if ($r['linked']) throw new IntakeError('คลินิกรับข้อมูลของท่านแล้ว หากต้องการแก้ไข กรุณาแจ้งคลินิกทาง LINE', 423);
    if ($r['fails']) q('UPDATE mb_intakes SET fails=0 WHERE id=?', [$r['id']]);
    return intake_open($r);
}

function intake_state(array $r, bool $staff): array {
    $d = $r['d'];
    if (!$staff) foreach (INTAKE_STAFF_FIELDS as $k) unset($d['f'][$k]);
    return ['f' => (object)$d['f'], 'slots' => intake_slots((int)$r['id']), 'sent' => $d['sent'] === '' ? '' : thai_dt(substr($d['sent'], 0, 10), substr($d['sent'], 11, 5)),
        'status' => $r['status'], 'ver' => (int)$r['ver'], 'ref' => $d['ref'],
        'edited' => $d['staff'] ? thai_dt(substr($d['staff']['at'], 0, 10), substr($d['staff']['at'], 11, 5)) : ''];
}

// Actions both sides share. $staff is the signed-in user, or null for the patient.
function intake_action(array $r, string $do, ?array $staff): array {
    $id = (int)$r['id'];
    $d = $r['d'];
    if ($do === 'open') return intake_state($r, (bool)$staff);
    if ($do === 'save') {
        $f = intake_fields(post('f'));
        if (!$staff) foreach (INTAKE_STAFF_FIELDS as $k) { unset($f[$k]); if (isset($d['f'][$k])) $f[$k] = $d['f'][$k]; }
        $d['f'] = $f;
        if ($staff) $d['staff'] = ['by' => $staff['username'], 'at' => now()];
        // A patient's change needs a new signature, so the form is a draft again until it is sent.
        $status = $staff ? $r['status'] : 'draft';
        $n = q('UPDATE mb_intakes SET id_hmac=?, data_enc=?, status=?, ver=ver+1, updated_at=? WHERE id=? AND ver=?',
            [blind('id', id_key(fv($f, 'val:id_number'))), seal($d, $r['uid']), $status, now(), $id, (int)post('ver')])->rowCount();
        if (!$n) throw new IntakeError('แบบฟอร์มนี้เพิ่งถูกแก้ไขจากอีกเครื่อง กรุณาเปิดใหม่เพื่อดูข้อมูลล่าสุดก่อนแก้ไข', 409);
        if (!$staff) q('DELETE FROM mb_intake_files WHERE intake_id=? AND slot IN (5,6)', [$id]);
        return ['ver' => (int)$r['ver'] + 1];
    }
    $slot = (int)post('slot');
    if (in_array($do, ['file', 'getfile'], true) && ($slot < 1 || $slot > 6)) throw new IntakeError('ไฟล์ไม่ถูกต้อง');
    if ($do === 'getfile') {
        $blob = q('SELECT data_enc FROM mb_intake_files WHERE intake_id=? AND slot=?', [$id, $slot])->fetchColumn();
        return ['u' => $blob === false ? '' : unseal($blob, $r['uid'] . ':' . $slot)['u']];
    }
    if ($do === 'file') {
        if (!$staff && $r['status'] !== 'draft') throw new IntakeError('กรุณาเปิดแบบฟอร์มใหม่แล้วลองอีกครั้ง', 409);
        $u = post('u');
        if ($u === '') { q('DELETE FROM mb_intake_files WHERE intake_id=? AND slot=?', [$id, $slot]); return ['ok' => 1]; }
        $ok = strlen($u) <= 4_000_000 && preg_match('~^data:image/(jpeg|png);base64,([A-Za-z0-9+/]+=*)$~', $u, $m)
            && ($info = @getimagesizefromstring((string)base64_decode($m[2], true))) && $info['mime'] === "image/$m[1]";
        if (!$ok) throw new IntakeError('รูปภาพไม่ถูกต้องหรือใหญ่เกินไป');
        q('REPLACE INTO mb_intake_files (intake_id, slot, data_enc, updated_at) VALUES (?,?,?,?)', [$id, $slot, seal(['u' => $u], $r['uid'] . ':' . $slot), now()]);
        return ['ok' => 1];
    }
    if ($do === 'submit') {
        $missing = intake_missing($d['f'], intake_slots($id));
        if ($missing && !$staff) throw new IntakeError('ยังกรอกไม่ครบในส่วนที่ ' . implode(', ', $missing));
        if (!$missing && $r['status'] === 'draft') {
            $d['sent'] = now();
            if (!$staff && intake_news($d)) $d['told'] = now();
            $n = q("UPDATE mb_intakes SET status='submitted', data_enc=?, updated_at=?, ver=ver+1 WHERE id=? AND ver=?", [seal($d, $r['uid']), now(), $id, $r['ver']])->rowCount();
            if (!$n) throw new IntakeError('แบบฟอร์มนี้เพิ่งถูกแก้ไขจากอีกเครื่อง กรุณาเปิดใหม่', 409);
            $r = intake_by_id($id);
        }
        return ['missing' => $missing, 'ver' => (int)$r['ver'], 'status' => $r['status']];
    }
    throw new IntakeError('คำสั่งไม่ถูกต้อง', 400);
}

function json_out(array $a, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode($a, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
}
function intake_reply(callable $fn): never {
    try { json_out($fn()); }
    catch (IntakeError $e) { json_out(['error' => $e->getMessage()], $e->http); }
    catch (Throwable $e) { error_log('intake: ' . get_class($e) . ' ' . $e->getMessage()); json_out(['error' => 'ระบบขัดข้อง กรุณาลองใหม่อีกครั้ง'], 500); }
}
