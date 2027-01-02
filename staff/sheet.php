<?php
// The blank A4 sheet and link maker. It used to be the public front page.
require __DIR__ . '/inc/lib.php';
$_SESSION['next'] = 'sheet.php'; // login.php comes back here
require_login();
unset($_SESSION['next']);
sheet_headers();
// Choosing a name here opens that patient's own sheet (edit.php).
echo str_replace(['</head>', '</body>'], ['<link rel="stylesheet" href="sheet.css?v=2"></head>', '<script src="picker.js?v=2"></script></body>'], sheet_html());
