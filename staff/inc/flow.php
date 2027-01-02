<?php
// The clinic's order of work: OPD form -> checked by the doctor -> medicine sheet -> follow-up.
// Needs lib.php, intake.php and followups.php. Nothing is stored here; the step is worked out from the records.
const STAGES = ['fill' => 'กรอกไม่ครบ', 'review' => 'รอแพทย์ตรวจ', 'doc' => 'รอส่งเอกสารยา', 'follow' => 'ติดตาม', 'done' => 'เสร็จแล้ว'];

// Records whose patient link has been made at least once.
function sent_records(): array {
    return array_fill_keys(q("SELECT DISTINCT record_id FROM mb_audit WHERE action='link' AND record_id IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN), true);
}

// Every patient once: forms without a sheet yet, then saved sheets. Most urgent first.
function flow_items(): array {
    $slots = [];
    foreach (q('SELECT intake_id, slot FROM mb_intake_files') as $s) $slots[$s['intake_id']][] = (int)$s['slot'];
    $items = [];
    foreach (q(INTAKE_SELECT . ' HAVING linked IS NULL') as $r) {
        $r = intake_open($r);
        $f = $r['d']['f'];
        $id = (int)$r['id'];
        $miss = intake_missing($f, $slots[$id] ?? []);
        $alerts = count(intake_alerts($f));
        $i = ['name' => intake_name($f) ?: '(ยังไม่ใส่ชื่อ)', 'idn' => id_key(fv($f, 'val:id_number')), 'ph' => digits(fv($f, 'val:phone')), 'url' => "intake.php?id=$id", 'at' => $r['updated_at'], 'urgent' => false];
        if ($miss || $r['status'] !== 'submitted') {
            $i += ['stage' => 'fill', 'rank' => 4, 'note' => $miss ? 'ขาดส่วนที่ ' . implode(', ', $miss) : 'กรอกครบแล้ว แต่ยังไม่กดส่ง', 'btn' => 'คัดลอกลิงก์ให้กรอกต่อ', 'copy' => $id];
        } elseif (!intake_reviewed($r)) {
            $i += ['stage' => 'review', 'rank' => 2, 'note' => 'ข้อมูลครบแล้ว' . ($alerts ? " · มีข้อควรระวัง $alerts ข้อ" : ''), 'btn' => 'ตรวจข้อมูล', 'go' => "intake.php?id=$id"];
        } else {
            $i += ['stage' => 'doc', 'rank' => 3, 'note' => 'ตรวจแล้วโดย ' . $r['d']['review']['by'] . ($alerts ? " · มีข้อควรระวัง $alerts ข้อ" : ''), 'btn' => 'เลือกเอกสารยา', 'go' => "edit.php?intake=$id"];
        }
        $items[] = $i;
    }
    $sent = sent_records();
    foreach (q('SELECT * FROM mb_records WHERE deleted_at IS NULL') as $r) {
        $d = unseal($r['data_enc'], $r['uid']);
        $id = (int)$r['id'];
        $items[] = record_stage($id, $d, isset($sent[$id])) + ['name' => $d['n'], 'idn' => $d['id'], 'ph' => $d['ph'], 'url' => "view.php?id=$id", 'at' => $r['updated_at'], 'urgent' => false];
    }
    // Overdue visits: oldest first. Everything else: latest change first.
    usort($items, fn($a, $b) => $a['rank'] <=> $b['rank'] ?: (isset($a['due'], $b['due']) ? $a['due'] <=> $b['due'] : $b['at'] <=> $a['at']));
    return $items;
}

function record_stage(int $id, array $d, bool $sent): array {
    $events = record_events($id, $d);
    $open = array_values(array_filter($events, fn($e) => $e['group'] !== 'done'));
    $pack = PACKS[$d['pk']];
    if ($events && !$open) return ['stage' => 'done', 'rank' => 6, 'note' => "$pack · ติดตามครบทุกนัด", 'btn' => 'เปิดข้อมูล', 'go' => "view.php?id=$id"];
    if (!$sent && empty($d['fu'])) return ['stage' => 'doc', 'rank' => 3, 'note' => "$pack · บันทึกแล้ว ยังไม่ส่งลิงก์ให้คนไข้", 'btn' => 'ส่งเอกสารยา', 'go' => "view.php?id=$id"];
    if (!$events) return ['stage' => 'follow', 'rank' => 3, 'note' => "$pack · ยังไม่ใส่วันนัด", 'btn' => 'ใส่วันนัด', 'go' => "edit.php?id=$id"];
    usort($open, fn($a, $b) => $a['due'] <=> $b['due']);
    $e = $open[0];
    $note = $e['label'] . ' ' . thai_date($e['due']);
    if ($e['group'] === 'late') return ['stage' => 'follow', 'rank' => 0, 'due' => $e['due'], 'urgent' => true, 'note' => "เลยกำหนด · $note", 'btn' => 'ติดตาม', 'go' => "followup.php#f-$id-{$e['ev']}"];
    if ($e['group'] === 'today') return ['stage' => 'follow', 'rank' => 1, 'due' => $e['due'], 'urgent' => true, 'note' => "นัดวันนี้ · $note", 'btn' => 'ติดตาม', 'go' => "followup.php#f-$id-{$e['ev']}"];
    return ['stage' => 'follow', 'rank' => 5, 'due' => $e['due'], 'note' => "นัดถัดไป · $note", 'btn' => 'เปิดข้อมูล', 'go' => "view.php?id=$id"];
}
