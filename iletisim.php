<?php 
require_once "core/config.php";

// Tüm ayarları çek
$settings = [];
$res = $conn->query("SELECT * FROM site_settings");
if($res){
    while($r = $res->fetch_assoc()){
        $settings[$r['setting_key']] = $r['setting_value'];
    }
}

// Default ayarları belirle (sadece frontend görünümü için fallback)
$contact_address = !empty($settings['contact_address']) ? $settings['contact_address'] : 'Örnek Mah. Teknoloji Cad. No:42 Şişli, İstanbul';
$contact_phone = !empty($settings['contact_phone']) ? $settings['contact_phone'] : '+90 (500) 000 00 00';
$contact_email = !empty($settings['contact_email']) ? $settings['contact_email'] : 'bilgi@yntech.com';
$contact_hq_title = !empty($settings['contact_hq_title']) ? $settings['contact_hq_title'] : 'YNTech Headquarters';
$contact_map_url = !empty($settings['contact_map_url']) ? $settings['contact_map_url'] : 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d12035.79724108867!2d28.981882!3d41.066498!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x14cab6fca16f5c5b%3A0xe5a3632ab3076a0d!2zxZ5pxZ9saSwgxLBzdGFuYnVs!5e0!3m2!1str!2str!4v1700000000000!5m2!1str!2str';
$contact_whatsapp = !empty($settings['contact_whatsapp']) ? $settings['contact_whatsapp'] : '';

$status = ''; $message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['contact_submit'])) {
    
    // CSRF Check
    if (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        die("Security error: Invalid CSRF Token.");
    }

    require_once "includes/rate_limit.php";
    // Rate limit: 1 saatte 5 mesaj
    if (!check_rate_limit('contact', 5, 3600)) {
        $status = 'error';
        $message = 'Çok fazla mesaj gönderdiniz. Lütfen bir süre bekleyin veya doğrudan telefonla ulaşın.';
    } else {
        $name = htmlspecialchars(trim($_POST['name'] ?? ''));
        $company = htmlspecialchars(trim($_POST['company_name'] ?? ''));
        $phone = htmlspecialchars(trim($_POST['phone'] ?? ''));
        $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
        $subject = htmlspecialchars(trim($_POST['subject'] ?? ''));
        $user_msg = htmlspecialchars(trim($_POST['message'] ?? ''));

        if (!$email || empty($name) || empty($user_msg)) {
            $status = 'error';
            $message = 'Lütfen tüm alanları geçerli bir şekilde doldurun.';
        } else {
            // Sütunların varlığından emin ol (Hata almamak için sessizce ekle)
            $conn->query("ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS company VARCHAR(255) NULL AFTER name");
            $conn->query("ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS phone VARCHAR(50) NULL AFTER company");

            // --- Veritabanına Kaydet ---
            $stmt_db = $conn->prepare("INSERT INTO contact_messages (name, company, phone, email, subject, message) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt_db->bind_param("ssssss", $name, $company, $phone, $email, $subject, $user_msg);
            
            if ($stmt_db->execute()) {
                $status = 'success';
                $message = 'Mesajınız başarıyla iletildi. En kısa sürede size dönüş yapacağız.';

                // --- E-Posta Bildirimi ---
                try {
                    $mail = getMailer();
                    $mail->addAddress($mail->Username); 
                    $mail->addReplyTo($email, $name);
                    $mail->isHTML(true);
                    $mail->Timeout = 10;
                    $mail->Subject = "Yeni İletişim Mesajı: " . $subject;
                    $mail->Body = "
                        <div style='font-family: sans-serif; max-width: 600px; padding: 20px; border: 1px solid #eee; border-radius: 15px;'>
                            <h2 style='color: #0070b4;'>Yeni İletişim Formu Mesajı</h2>
                            <hr style='border: 0; border-top: 1px solid #eee; margin: 20px 0;'>
                            <p><b>Ad Soyad:</b> {$name}</p>
                            <p><b>Firma:</b> " . ($company ?: '-') . "</p>
                            <p><b>Telefon:</b> " . ($phone ?: '-') . "</p>
                            <p><b>E-Posta:</b> {$email}</p>
                            <p><b>Konu:</b> {$subject}</p>
                            <div style='background: #f9f9f9; padding: 15px; border-radius: 10px; margin-top: 20px;'>
                                <b>Mesaj:</b><br>" . nl2br($user_msg) . "
                            </div>
                        </div>";
                    
                    $mail->send();
            } catch (Exception $e) {
                // E-posta gitmese bile DB'ye kaydedildiği için kullanıcıya hata göstermiyoruz
                error_log("İletişim Formu Mail Hatası: " . $e->getMessage());
            }
        } else {
            $status = 'error';
            $message = 'Mesajınız kaydedilirken bir hata oluştu. Lütfen daha sonra tekrar deneyin.';
        }
        }
    }
}

require_once "includes/head.php";
?>
<title>İletişim | YNTech</title>

<body class="bg-surface text-on-surface overflow-x-hidden">
  <?php require_once 'navbar.php'; ?>

  <main class="pt-24 pb-20 relative px-6">
    <!-- Hero Section with Background Glow -->
    <!-- Subtle & Clean Background -->
    <div class="fixed inset-0 -z-10 bg-slate-50 dark:bg-slate-950 pointer-events-none">
        <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-primary/5 rounded-full blur-[120px]"></div>
    </div>

    <div class="max-w-7xl mx-auto py-12 px-6">
        <header class="text-center mb-16">
            <h1 class="text-5xl font-black text-slate-800 tracking-tight mb-4">Bizimle İletişime Geçin</h1>
            <p class="text-slate-500 font-medium max-w-2xl mx-auto">Hızlı fiyat teklifi, proje danışmanlığı veya ürün sorularınız için formu doldurun. Mümkün olan en kısa sürede dönüş yapıyoruz.</p>
        </header>

        <div class="flex flex-col lg:flex-row gap-8 items-start">
            <!-- Left Side: Contact Form -->
            <div class="lg:w-2/3 w-full order-2 lg:order-1">
                <div class="bg-white p-10 md:p-12 rounded-[3.5rem] shadow-[0_40px_80px_-20px_rgba(0,0,0,0.04)] border border-slate-100 relative">
                    <div class="mb-10">
                        <h2 class="text-2xl font-black text-slate-800 mb-2">İletişim Formu</h2>
                        <p class="text-slate-400 text-sm font-medium">Yıldızlı (*) alanların doldurulması zorunludur. Size en kısa sürede dönüş sağlayacağız.</p>
                    </div>

                    <?php if($status === 'success'): ?>
                        <div class="bg-emerald-50 border border-emerald-100 p-6 rounded-3xl mb-10 flex items-center gap-5 animate-slide-up">
                            <div class="w-12 h-12 bg-emerald-500 text-white rounded-2xl flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl notranslate" translate="no">check_circle</span>
                            </div>
                            <p class="text-emerald-700 font-bold text-sm"><?= $message ?></p>
                        </div>
                    <?php elseif($status === 'error'): ?>
                        <div class="bg-red-50 border border-red-100 p-6 rounded-3xl mb-10 flex items-center gap-5 animate-shake">
                            <div class="w-12 h-12 bg-red-500 text-white rounded-2xl flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-2xl notranslate" translate="no">error</span>
                            </div>
                            <p class="text-red-700 font-bold text-sm"><?= $message ?></p>
                        </div>
                    <?php endif; ?>

                    <form action="" method="POST" class="space-y-6">
                        <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="space-y-2">
                                <label class="text-[13px] font-black text-slate-700 ml-1">Ad Soyad <span class="text-red-500">*</span></label>
                                <input type="text" name="name" required value="<?php echo $_SESSION['user_name'] ?? ''; ?>" 
                                    class="w-full px-6 py-4 bg-white rounded-2xl border border-slate-200 focus:border-primary focus:ring-4 focus:ring-primary/5 outline-none transition-all font-bold text-slate-800 placeholder:text-slate-300" placeholder="Adınız ve Soyadınız">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[13px] font-black text-slate-700 ml-1">Firma Adı</label>
                                <input type="text" name="company_name" 
                                    class="w-full px-6 py-4 bg-white rounded-2xl border border-slate-200 focus:border-primary focus:ring-4 focus:ring-primary/5 outline-none transition-all font-bold text-slate-800 placeholder:text-slate-300" placeholder="Firma Adı">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[13px] font-black text-slate-700 ml-1">E-posta <span class="text-red-500">*</span></label>
                                <input type="email" name="email" required value="<?php echo $_SESSION['user_email'] ?? ''; ?>" 
                                    class="w-full px-6 py-4 bg-white rounded-2xl border border-slate-200 focus:border-primary focus:ring-4 focus:ring-primary/5 outline-none transition-all font-bold text-slate-800 placeholder:text-slate-300" placeholder="ornek@firma.com">
                            </div>
                            <div class="space-y-2">
                                <label class="text-[13px] font-black text-slate-700 ml-1">Telefon</label>
                                <input type="text" name="phone" 
                                    class="w-full px-6 py-4 bg-white rounded-2xl border border-slate-200 focus:border-primary focus:ring-4 focus:ring-primary/5 outline-none transition-all font-bold text-slate-800 placeholder:text-slate-300" placeholder="+90 5xx xxx xx xx">
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-[13px] font-black text-slate-700 ml-1">Konu <span class="text-red-500">*</span></label>
                            <input type="text" name="subject" required
                                class="w-full px-6 py-4 bg-white rounded-2xl border border-slate-200 focus:border-primary focus:ring-4 focus:ring-primary/5 outline-none transition-all font-bold text-slate-800 placeholder:text-slate-300" placeholder="Örn. Promosyon seti teklifi">
                        </div>

                        <div class="space-y-2">
                            <label class="text-[13px] font-black text-slate-700 ml-1">Mesajınız <span class="text-red-500">*</span></label>
                            <textarea name="message" required rows="5" 
                                class="w-full px-6 py-4 bg-white rounded-2xl border border-slate-200 focus:border-primary focus:ring-4 focus:ring-primary/5 outline-none transition-all font-medium text-slate-800 placeholder:text-slate-300 resize-none leading-relaxed" placeholder="İhtiyacınızı mümkün olduğunca net yazın: ürün grubu, adet, baskı türü, teslim tarihi..."></textarea>
                        </div>

                        <div class="pt-4">
                            <button type="submit" name="contact_submit" class="w-full bg-[#0070b4] text-white py-5 rounded-2xl font-black text-base shadow-xl hover:bg-[#005a92] hover:scale-[1.005] active:scale-95 transition-all flex items-center justify-center gap-3">
                                <span class="material-symbols-outlined text-xl notranslate" translate="no">send</span>
                                Gönder
                            </button>
                            <p class="text-[10px] text-slate-400 mt-4 text-center font-medium">Gönder butonuna basarak bilgilerinizin <span class="italic">yanıt vermek</span> amacıyla işleneceğini kabul etmiş olursunuz.</p>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Right Side: Company Info & Map -->
            <div class="lg:w-1/3 order-1 lg:order-2 space-y-8">
                <div class="bg-white p-8 rounded-[2.5rem] shadow-[0_20px_50px_rgba(0,0,0,0.03)] border border-slate-100 flex flex-col gap-8">
                    <h2 class="text-2xl font-black text-slate-800">İletişim Bilgileri</h2>

                    <div class="space-y-6">
                        <!-- Address -->
                        <div class="flex gap-4">
                            <div class="w-10 h-10 rounded-xl bg-primary/5 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-primary text-xl notranslate" translate="no">location_on</span>
                            </div>
                            <div>
                                <p class="text-xs font-black uppercase text-slate-800 mb-1">Adres</p>
                                <p class="text-slate-500 font-medium text-xs leading-relaxed"><?= htmlspecialchars($contact_address) ?></p>
                            </div>
                        </div>

                        <!-- Phones -->
                        <div class="flex gap-4">
                            <div class="w-10 h-10 rounded-xl bg-primary/5 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-primary text-xl notranslate" translate="no">call</span>
                            </div>
                            <div>
                                <p class="text-xs font-black uppercase text-slate-800 mb-3">Telefon Numaralarımız</p>
                                <div class="flex flex-wrap gap-2">
                                    <?php 
                                    $phones = explode(',', $contact_phone);
                                    foreach($phones as $p): ?>
                                    <span class="px-3 py-2 bg-slate-50 border border-slate-100 rounded-full text-xs font-black text-slate-700"><?= htmlspecialchars(trim($p)) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Email -->
                        <div class="flex gap-4">
                            <div class="w-10 h-10 rounded-xl bg-primary/5 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-primary text-xl notranslate" translate="no">mail</span>
                            </div>
                            <div>
                                <p class="text-xs font-black uppercase text-slate-800 mb-1">E-posta</p>
                                <p class="text-slate-500 font-bold text-xs"><?= htmlspecialchars($contact_email) ?></p>
                            </div>
                        </div>

                        <!-- WhatsApp -->
                        <div class="flex gap-4">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined text-emerald-600 text-xl notranslate" translate="no">chat</span>
                            </div>
                            <div>
                                <p class="text-xs font-black uppercase text-slate-800 mb-1">WhatsApp</p>
                                <p class="text-emerald-600 font-bold text-xs"><?= htmlspecialchars($contact_whatsapp ?: 'Hızlı Destek Hattı') ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Google Map Card -->
                <div class="rounded-[2.5rem] overflow-hidden aspect-[4/3] bg-white border border-slate-100 shadow-2xl relative group">
                    <iframe 
                        src="<?= $contact_map_url ?>" 
                        class="w-full h-full border-0 grayscale-[0.2] group-hover:grayscale-0 transition-all duration-700" 
                        allowfullscreen="" 
                        loading="lazy" 
                        referrerpolicy="no-referrer-when-downgrade">
                    </iframe>
                </div>
            </div>
        </div>
    </div>

    <?php require_once 'includes/footer.php'; ?>
  </main>

  <?php require_once 'includes/footer_scripts.php'; ?>
</body>
</html>
