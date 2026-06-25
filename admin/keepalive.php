<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }

// Giriş kontrolü
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['status' => 'unauthorized']);
    exit;
}

// Aktiviteyi güncelle
$_SESSION['last_activity'] = time();
echo json_encode(['status' => 'ok', 'time' => time()]);

