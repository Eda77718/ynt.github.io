<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
$_SESSION = [];
session_destroy();
header('Location: login');
exit;

