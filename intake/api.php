<?php
// Patients' side of the intake form. No login: the private link and the ID number open one form.
const NO_SESSION = true;
require __DIR__ . '/../staff/inc/lib.php';
require __DIR__ . '/../staff/inc/intake.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: ./'); exit; }
intake_reply(function () {
    if (!$_POST) throw new IntakeError('ข้อมูลใหญ่เกินไป กรุณาลดขนาดรูปแล้วลองใหม่', 413);
    intake_tables();
    $do = post('do');
    if ($do === 'new') {
        $r = intake_create(intake_fields(post('f')));
        return ['token' => $r['d']['token'], 'ver' => (int)$r['ver'], 'ref' => $r['d']['ref']];
    }
    return intake_action(intake_unlock(post('token'), post('id')), $do, null);
});
