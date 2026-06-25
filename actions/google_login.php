<?php
require_once __DIR__ . '/../core/google_config.php';

$google_id = null;
$email = null;
$name = null;

try {
    if (isset($_GET['code'])) {
        // Standart OAuth 2.0 Flow
        $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
        $client->setAccessToken($token);
        
        $google_oauth = new Google\Service\Oauth2($client);
        $google_account_info = $google_oauth->userinfo->get();
        
        $google_id = $google_account_info->id;
        $email = $google_account_info->email;
        $name = $google_account_info->name;
    } elseif (isset($_POST['credential'])) {
        // Google Identity Services (GSI) Flow - JWT
        $payload = $client->verifyIdToken($_POST['credential']);
        if ($payload) {
            $google_id = $payload['sub'];
            $email = $payload['email'];
            $name = $payload['name'];
        }
    }

    if ($google_id && $email) {
        // Veritabanı Kontrolü
        $stmt = $conn->prepare("SELECT id, name, email FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user) {
            // Kullanıcı varsa: google_id ve provider güncelle
            $update_stmt = $conn->prepare("UPDATE users SET google_id = ?, provider = 'google', is_verified = 1 WHERE id = ?");
            $update_stmt->bind_param("si", $google_id, $user['id']);
            $update_stmt->execute();
            
            $user_id = $user['id'];
            $user_name = $user['name'];
        } else {
            // Kayıt yoksa: Otomatik kayıt YAPMA, kayıt sayfasına uyarısıyla gönder
            $_SESSION['google_data'] = [
                'google_id' => $google_id,
                'email' => $email,
                'name' => $name
            ];
            header("Location: kayit.php?google=1&error=not_registered");
            exit;
        }

        // Session Başlat
        $_SESSION['user_id'] = $user_id;
        $_SESSION['user_name'] = $user_name;
        $_SESSION['user_email'] = $email;

        header("Location: hesabim.php");
        exit;
    }
    
    header("Location: giris.php?error=google_failed");
    exit;

} catch (Exception $e) {
    header("Location: giris.php?error=google_failed");
    exit;
}
