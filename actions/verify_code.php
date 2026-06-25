<?php
session_start();
require_once "../core/config.php";

header('Content-Type: application/json');

require_once "includes/rate_limit.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limit: 1 saatte 10 kod deneme
    if (!check_rate_limit('verify_code', 10, 3600)) {
        echo json_encode(['status' => 'error', 'message' => 'Çok fazla yanlış deneme yaptınız. Lütfen bir saat sonra tekrar deneyiniz.']);
        exit;
    }
    $email = trim($_POST['email'] ?? '');
    $code = trim($_POST['code'] ?? '');

    if (empty($email) || empty($code)) {
        echo json_encode(['status' => 'error', 'message' => 'Lütfen kodu eksiksiz girin.']);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, name, is_verified FROM users WHERE email = ? AND verify_token = ? LIMIT 1");
    $stmt->bind_param("ss", $email, $code);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        
        $update = $conn->prepare("UPDATE users SET is_verified = 1, verify_token = NULL WHERE id = ?");
        $update->bind_param("i", $user['id']);
        if ($update->execute()) {
            // Başarılı doğrulamada oturum aç
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_name'] = $user['name'];
            $_SESSION['user_email'] = $email;

            // Sync pending quotes from registration
            if (!empty($_SESSION['pending_sync_quotes'])) {
                syncGuestQuotes($conn, $user['id'], $_SESSION['pending_sync_quotes']);
                unset($_SESSION['pending_sync_quotes']);
            }
            
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Sistem hatası oluştu, lütfen tekrar deneyin.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Geçersiz doğrulama kodu.']);
    }
    exit;
} else {
    echo json_encode(['status' => 'error', 'message' => 'Sadece POST desteklenir.']);
}
