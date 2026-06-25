<?php
require_once "../core/config.php";

header('Content-Type: application/json');

require_once "includes/rate_limit.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limit: 1 saatte 3 kod isteme
    if (!check_rate_limit('resend_code', 3, 3600)) {
        echo json_encode(['status' => 'error', 'message' => 'Çok fazla kod talep ettiniz. Lütfen bir saat sonra tekrar deneyiniz.']);
        exit;
    }
    $email = trim($_POST['email'] ?? '');

    if (empty($email)) {
        echo json_encode(['status' => 'error', 'message' => 'Geçersiz istek.']);
        exit;
    }

    $stmt = $conn->prepare("SELECT id, name, is_verified FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows === 1) {
        $user = $res->fetch_assoc();
        
        if ($user['is_verified'] == 1) {
            echo json_encode(['status' => 'error', 'message' => 'Bu hesap zaten onaylı.']);
            exit;
        }

        $code = sprintf("%06d", mt_rand(1, 999999));
        
        $update = $conn->prepare("UPDATE users SET verify_token = ? WHERE id = ?");
        $update->bind_param("si", $code, $user['id']);
        if ($update->execute()) {
            
            $subject = "YNTech - Yeni Doğrulama Kodunuz";
            $body = "
            <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 10px;'>
                <h2 style='color: #006492;'>Yeni Onay Kodu Talebi</h2>
                <p>Merhaba <b>{$user['name']}</b>,</p>
                <p>Yeni bir doğrulama kodu talep ettiniz. Hesabınızı doğrulamak için aşağıdaki 6 haneli kodu kullanabilirsiniz:</p>
                <div style='text-align: center; margin: 30px 0;'>
                    <span style='background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 15px 30px; font-size: 32px; font-weight: bold; letter-spacing: 10px; color: #006492; display: inline-block;'>{$code}</span>
                </div>
            </div>";

            sendEmail($email, $subject, $body);

            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Veritabanı hatası.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Kullanıcı bulunamadı.']);
    }
    exit;
} else {
    echo json_encode(['status' => 'error', 'message' => 'Geçersiz metod.']);
}
