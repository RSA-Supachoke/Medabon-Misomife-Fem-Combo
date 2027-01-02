<?php
// Patients' side of the intake form. No login: the private link and the ID number open one form.
const NO_SESSION = true;
require __DIR__ . '/../staff/inc/lib.php';
require __DIR__ . '/../staff/inc/intake.php';
require __DIR__ . '/../staff/inc/line.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./'); exit; }
intake_reply(function () {
    if (!$_POST) throw new IntakeError('ข้อมูลใหญ่เกินไป กรุณาลดขนาดรูปแล้วลองใหม่', 413);
    intake_tables();
    $do = post('do');
    if ($do === 'new') {
        $r = intake_create(intake_fields(post('f')));
        return ['token' => $r['d']['token'], 'ver' => (int)$r['ver'], 'ref' => $r['d']['ref']];
    }
    $r = intake_unlock(post('token'), post('id'));
    $out = intake_action($r, $do, null);
    if ($do === 'submit' && $r['status'] === 'draft' && $out['status'] === 'submitted' && intake_news($r['d'])) {
        // After the answer has gone out: the patient never waits for LINE, and a LINE problem never fails the form.
        register_shutdown_function(function () use ($r) {
            if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
            try { line_tell_group((int)$r['id'], !empty($r['d']['told'])); }
            catch (Throwable $e) { error_log('line: ' . get_class($e)); }
        });
    }
    return $out;
});
