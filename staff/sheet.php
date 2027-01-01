<?php
// The blank A4 sheet and link maker. It used to be the public front page.
require __DIR__ . '/inc/lib.php';
$_SESSION['next'] = 'sheet.php'; // login.php comes back here
require_login();
unset($_SESSION['next']);
sheet_headers();
echo sheet_html();
