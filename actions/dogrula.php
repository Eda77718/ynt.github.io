<?php
require_once "../core/config.php";

$message = '';
$is_success = false;

if (isset($_GET['token']) && !empty($_GET['token'])) {
    $token = $_GET['token'];

    // Tokeni kontrol et
    $stmt = $conn->prepare("SELECT id, name FROM users WHERE verify_token = ? AND is_verified = 0 LIMIT 1");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        
        // Kullanıcıyı doğrula
        $update_stmt = $conn->prepare("UPDATE users SET is_verified = 1, verify_token = NULL WHERE id = ?");
        $update_stmt->bind_param("i", $user['id']);
        
        if ($update_stmt->execute()) {
            $is_success = true;
            $message = "Tebrikler <b>{$user['name']}</b>! Hesabınız başarıyla doğrulandı. Artık giriş yapabilirsiniz.";
        } else {
            $message = "Doğrulama işlemi sırasında bir veritabanı hatası oluştu.";
        }
        $update_stmt->close();
    } else {
        $message = "Geçersiz veya süresi dolmuş bağlantı. Hesabınız zaten doğrulanmış olabilir.";
    }
    $stmt->close();
} else {
    $message = "Doğrulama tokeni eksik.";
}
?>
<?php require_once "includes/head.php"; ?>
<title>E-Posta Doğrulama | YNTech</title>
<body class="bg-slate-50 text-slate-800 overflow-x-hidden">
  <?php require_once 'navbar.php'; ?>

  <main class="min-h-screen pt-28 md:pt-32 px-4 pb-10 flex items-start md:items-center justify-center">
    <div class="w-full max-w-lg bg-white rounded-[3rem] shadow-[0_32px_64px_-16px_rgba(0,0,0,0.1)] p-8 md:p-14 text-center border border-white">
      
      <?php if ($is_success): ?>
          <div class="w-24 h-24 bg-emerald-50 rounded-full flex items-center justify-center mx-auto mb-8 text-emerald-500">
              <span class="material-symbols-outlined text-5xl notranslate" translate="no">verified</span>
          </div>
          <h1 class="text-3xl font-black tracking-tight text-slate-800 mb-4">Hesabınız Onaylandı!</h1>
          <p class="text-slate-500 font-medium leading-relaxed mb-10"><?= $message ?></p>
          <a href="giris.php" class="inline-block w-full bg-primary text-white py-5 rounded-[2rem] font-black text-lg shadow-xl hover:bg-sky-700 active:scale-95 transition-all">Giriş Yap</a>
      <?php else: ?>
          <div class="w-24 h-24 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-8 text-red-500">
              <span class="material-symbols-outlined text-5xl notranslate" translate="no">warning</span>
          </div>
          <h1 class="text-3xl font-black tracking-tight text-slate-800 mb-4">İşlem Başarısız</h1>
          <p class="text-slate-500 font-medium leading-relaxed mb-10"><?= $message ?></p>
          <a href="kayit" class="inline-block w-full bg-slate-100 text-slate-700 py-5 rounded-[2rem] font-black text-lg hover:bg-slate-200 transition-all">Kayıt Sayfasına Dön</a>
      <?php endif; ?>

    </div>
  </main>

<?php require_once 'includes/footer_scripts.php'; ?>
</body>
</html>
