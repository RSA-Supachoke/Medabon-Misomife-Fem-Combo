<?php
require __DIR__ . '/inc/lib.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') go('index.php');
require_login();
check_csrf();
audit('logout');
$_SESSION = [];
session_destroy();
go('login.php');
