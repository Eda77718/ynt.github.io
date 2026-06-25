<?php
require_once "core/config.php";

$error = '';
$success = '';
$mode = 'request';
$token_to_verify = '';

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $mode = 'reset';
    $token_to_verify = $_GET['token'];
    
    // Check if token is valid and not expired
    $stmt = $conn->prepare("SELECT id FROM users WHERE reset_token = ? AND reset_expires > NOW() LIMIT 1");
    $stmt->bind_param("s", $token_to_verify);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 0) {
        $error = "Geçersiz veya süresi dolmuş sıfırlama bağlantısı. Lütfen tekrar talep edin.";
        $mode = 'request';
    }
    $stmt->close();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF Koruması
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "Güvenlik hatası: Geçersiz CSRF token. Lütfen sayfayı yenileyip tekrar deneyin.";
    } else {

    if ($mode === 'request' && isset($_POST['email'])) {
        $email = filter_var(trim($_POST['email']), FILTER_SANITIZE_EMAIL);
        
        $stmt = $conn->prepare("SELECT id, name FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();
        
        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();
            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', time() + 3600); // 1 hour valid
            
            $update = $conn->prepare("UPDATE users SET reset_token = ?, reset_expires = ? WHERE id = ?");
            $update->bind_param("ssi", $token, $expires, $user['id']);
            
            if ($update->execute()) {
                $site_url = "http://" . $_SERVER['HTTP_HOST'] . "/yntech";
                $reset_link = $site_url . "/sifre-sifirla.php?token=" . $token;
                
                $subject = "YNTech - Şifre Sıfırlama Talebi";
                $body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 10px;'>
                    <h2 style='color: #006492;'>Şifre Sıfırlama</h2>
                    <p>Merhaba <b>{$user['name']}</b>,</p>
                    <p>Şifrenizi sıfırlamak için bir talepte bulundunuz. Aşağıdaki butona tıklayarak yeni şifrenizi belirleyebilirsiniz:</p>
                    <div style='text-align: center; margin: 30px 0;'>
                        <a href='{$reset_link}' style='background-color: #006492; color: #ffffff; padding: 12px 24px; text-decoration: none; border-radius: 5px; font-weight: bold;'>Şifremi Sıfırla</a>
                    </div>
                    <p>Eğer butona tıklayamazsanız, aşağıdaki linki kopyalayıp tarayıcınızın adres çubuğuna yapıştırabilirsiniz:</p>
                    <p><a href='{$reset_link}'>{$reset_link}</a></p>
                    <p style='color: #ba1a1a;'>Bu bağlantı 1 saat boyunca geçerlidir.</p>
                </div>";

                if (sendEmail($email, $subject, $body)) {
                    $success = "Şifre sıfırlama bağlantısı e-posta adresinize gönderildi.";
                } else {
                    $error = "E-posta gönderilirken bir hata oluştu.";
                }
            }
            $update->close();
        } else {
            // Güvenlik: Kullanıcı bulunamasa bile aynı mesajı göster (E-posta taramasını engellemek için)
            $success = "Şifre sıfırlama bağlantısı e-posta adresinize gönderildi.";
        }
        $stmt->close();
    } 
    elseif ($mode === 'reset' && isset($_POST['password'])) {
        $password = $_POST['password'];
        
        if (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $error = "Şifreniz en az 8 karakter olmalı, büyük harf, küçük harf ve rakam içermelidir.";
        } else {
            $hashed = password_hash($password, PASSWORD_BCRYPT);
            
            $stmt = $conn->prepare("UPDATE users SET password = ?, reset_token = NULL, reset_expires = NULL WHERE reset_token = ?");
            $stmt->bind_param("ss", $hashed, $token_to_verify);
            
            if ($stmt->execute()) {
                $success = "Şifreniz başarıyla değiştirildi. Şimdi giriş yapabilirsiniz.";
                $mode = 'done';
            } else {
                $error = "Şifre güncellenirken bir hata oluştu.";
            }
            $stmt->close();
        }
    }
    } // CSRF check else end
}

<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title>Şifre Sıfırlama | YNTech</title>
  <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet"/>
  <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet"/>
  <script id="tailwind-config">
    tailwind.config = { theme: { extend: { colors: { primary: "#006492" } } } }
  </script>
  <style> body { font-family: 'Inter', sans-serif; } </style>
</head>
  <?php require_once 'navbar.php'; ?>

  <div class="min-h-screen flex items-center justify-center p-4 pt-24">

  <div class="w-full max-w-md bg-white rounded-[3rem] shadow-[0_32px_64px_-16px_rgba(0,0,0,0.1)] p-10 md:p-14 border border-white">
      <div class="text-center mb-10">
          <div class="w-20 h-20 bg-sky-50 rounded-full flex items-center justify-center mx-auto mb-6 text-primary">
              <span class="material-symbols-outlined text-4xl notranslate" translate="no">key</span>
          </div>
          <h1 class="text-3xl font-black tracking-tight text-primary mb-2">Şifre Sıfırlama</h1>
          <p class="text-slate-500 font-medium text-sm">
            <?= $mode === 'request' ? 'E-posta adresinizi girin, sıfırlama bağlantısı gönderelim.' : 'Yeni şifrenizi belirleyin.' ?>
          </p>
      </div>

      <?php if ($error): ?>
      <div class="bg-red-50 text-red-600 p-4 rounded-2xl border border-red-100 flex items-center gap-3 mb-8">
          <span class="material-symbols-outlined shrink-0 notranslate" translate="no">error</span>
          <p class="text-xs font-bold"><?= $error ?></p>
      </div>
      <?php endif; ?>
      
      <?php if ($success): ?>
      <div class="bg-emerald-50 text-emerald-600 p-4 rounded-2xl border border-emerald-100 flex items-center gap-3 mb-8">
          <span class="material-symbols-outlined shrink-0 notranslate" translate="no">check_circle</span>
          <p class="text-xs font-bold"><?= $success ?></p>
      </div>
      <?php endif; ?>

      <?php if ($mode === 'request'): ?>
      <form method="POST" action="" class="space-y-6">
          <?= csrf_field() ?>
          <div class="space-y-2">
              <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-2">Kayıtlı E-Posta</label>
              <div class="relative">
                  <span class="material-symbols-outlined absolute left-6 top-1/2 -translate-y-1/2 text-slate-400 notranslate" translate="no">mail</span>
                  <input type="email" name="email" required class="w-full pl-14 pr-6 py-4 bg-slate-50 rounded-2xl border-none focus:ring-4 focus:ring-primary/10 text-sm font-bold">
              </div>
          </div>
          <button type="submit" class="w-full bg-primary text-white py-5 rounded-[2rem] font-black text-lg shadow-xl hover:bg-sky-700 active:scale-95 transition-all mt-6">BAĞLANTI GÖNDER</button>
      </form>
      
      <?php elseif ($mode === 'reset'): ?>
      <form method="POST" action="" class="space-y-6">
          <?= csrf_field() ?>
          <div class="space-y-2">
              <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-2">Yeni Şifre (8+ Karakter, Büyük/Küçük/Rakam)</label>
              <div class="relative">
                  <span class="material-symbols-outlined absolute left-6 top-1/2 -translate-y-1/2 text-slate-400 notranslate" translate="no">lock</span>
                  <input type="password" name="password" id="password-field" required 
                         pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" 
                         title="En az 8 karakter, bir büyük harf, bir küçük harf ve bir rakam içermelidir."
                         class="w-full pl-14 pr-14 py-4 bg-slate-50 rounded-2xl border-none focus:ring-4 focus:ring-primary/10 text-sm font-bold">
                  <button type="button" onclick="togglePassword('password-field', this)" class="absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors">
                      <span class="material-symbols-outlined text-xl notranslate" translate="no">visibility</span>
                  </button>
              </div>
          </div>
          <button type="submit" class="w-full bg-primary text-white py-5 rounded-[2rem] font-black text-lg shadow-xl hover:bg-sky-700 active:scale-95 transition-all mt-6">ŞİFREYİ GÜNCELLE</button>
      </form>
      
      <?php elseif ($mode === 'done'): ?>
      <a href="giris.php" class="inline-block w-full text-center bg-primary text-white py-5 rounded-[2rem] font-black text-lg shadow-xl hover:bg-sky-700 active:scale-95 transition-all">GİRİŞ YAP</a>
      <?php endif; ?>

  <?php require_once 'includes/footer_scripts.php'; ?>
</body>
</html>
