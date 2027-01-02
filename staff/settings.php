<?php
require __DIR__ . '/inc/lib.php';
$me = require_login();
$admin = $me['role'] === 'admin';
page_top('ตั้งค่า'); ?>
<ul class="card links">
<li><a href="users.php">บัญชีผู้ใช้</a><span><?= $admin ? 'เปลี่ยนรหัสผ่าน เพิ่มหรือปิดผู้ใช้' : 'เปลี่ยนรหัสผ่านของฉัน' ?></span></li>
<?php if ($admin): ?><li><a href="line.php">แจ้งเตือน LINE</a><span>นัดประจำวัน และแจ้งเข้ากลุ่มเมื่อคนไข้ส่งแบบฟอร์ม</span></li>
<li><a href="log.php">บันทึกการเข้าดู</a><span>ใครเปิดหรือแก้ข้อมูลเมื่อไร</span></li><?php endif ?>
<li><a href="sheet.php">เอกสารยาเปล่า</a><span>พิมพ์หรือบันทึกเป็นรูปโดยไม่เก็บลงฐานข้อมูล</span></li>
</ul>
<?php page_end();
