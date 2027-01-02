<?php
// Appointments taken from the patient sheets; used by followup.php and notify.php.
const EVENTS = [
    'd1' => ['ยาเม็ดที่ 1', 'd1d', 'd1t'], 'd2' => ['ยาชุดที่ 2', 'd2d', 'd2t'],
    'f7' => ['ติดตามครั้งที่ 1 (7 วัน)', 'f7', null], 'f14' => ['ติดตามครั้งที่ 2 (14 วัน)', 'f14', null],
];
function slot(array $d, string $ev): string { [, $date, $time] = EVENTS[$ev]; return trim($d[$date] . ' ' . ($time ? $d[$time] : '')); }

// One patient's appointments with the result and due group of each.
function record_events(int $id, array $d): array {
    $today = date('Y-m-d');
    $week = date('Y-m-d', strtotime('+7 days'));
    $out = [];
    foreach (EVENTS as $ev => [$label, $dateKey, $timeKey]) {
        $date = $d[$dateKey];
        if ($date === '') continue;
        $slot = slot($d, $ev);
        // A result belongs to one date: moving the appointment makes it due again.
        $fu = ($d['fu'][$ev]['slot'] ?? '') === $slot ? $d['fu'][$ev] : null;
        // "Send again tomorrow" moves only the follow-up, not the date on the patient's sheet.
        $due = $fu['next'] ?? $date;
        $group = ($fu['s'] ?? '') === 'done' ? 'done' : ($due < $today ? 'late' : ($due === $today ? 'today' : ($due <= $week ? 'week' : 'later')));
        $out[] = ['group' => $group, 'id' => $id, 'd' => $d, 'ev' => $ev, 'label' => $label, 'slot' => $slot, 'date' => $date, 'due' => $due, 'time' => $timeKey ? $d[$timeKey] : '', 'fu' => $fu];
    }
    return $out;
}

// Returns [lists by due group, number of patients without any date].
function followups(): array {
    $lists = ['late' => [], 'today' => [], 'week' => [], 'later' => [], 'done' => []];
    $undated = 0;
    $found = q('SELECT * FROM mb_records WHERE deleted_at IS NULL');
    while ($r = $found->fetch()) {
        $events = record_events((int)$r['id'], unseal($r['data_enc'], $r['uid']));
        foreach ($events as $e) $lists[$e['group']][] = $e;
        if (!$events) $undated++;
    }
    foreach ($lists as $k => &$l) usort($l, $k === 'done' ? fn($a, $b) => $b['fu']['at'] <=> $a['fu']['at'] : fn($a, $b) => [$a['due'], $a['slot'], $a['id']] <=> [$b['due'], $b['slot'], $b['id']]);
    unset($l);
    return [$lists, $undated];
}
