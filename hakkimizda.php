<?php 
require_once "core/config.php";

// Ayarlar tablosu yoksa oluştur ve varsayılanları ekle
$conn->query("CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(50) PRIMARY KEY,
    setting_value TEXT NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Varsayılan ayarları denetle ve yoksa ekle
$default_settings = [
    'about_badge' => 'Hikayemiz',
    'about_title' => 'Günlük Cihazlarda <span class="text-primary">İnovasyonu</span> Yeniden Tanımlıyoruz',
    'about_description' => 'YNTech, karmaşık teknoloji ile günlük kullanım kolaylığı arasındaki boşluğu doldurmak gibi basit bir misyonla doğdu. Biz sadece aksesuar üretmiyoruz; dijital yaşamınızın altyapısını inşa ediyoruz.',
    'about_stat1_value' => '500k+',
    'about_stat1_label' => 'Mutlu Kullanıcı',
    'about_stat2_value' => '100+',
    'about_stat2_label' => 'İnovatif Ürün',
    'about_image_path' => 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&q=80&w=1200'
];

foreach ($default_settings as $key => $val) {
    if(empty($val)) continue;
    $stmt = $conn->prepare("INSERT IGNORE INTO site_settings (setting_key, setting_value) VALUES (?, ?)");
    $stmt->bind_param("ss", $key, $val);
    $stmt->execute();
}

// Tüm ayarları çek
$settings = [];
$res = $conn->query("SELECT * FROM site_settings");
if($res){
    while($r = $res->fetch_assoc()){
        $settings[$r['setting_key']] = $r['setting_value'];
    }
}

require_once "includes/head.php";
?>
<title>Hakkımızda | YNTech</title>

<body class="bg-surface text-on-surface">
  <?php require_once 'navbar.php'; ?>

  <main class="pt-24 pb-20">
    <!-- About Hero: More Compact & Premium -->
    <section class="mt-8 px-6 max-w-7xl mx-auto">
        <div class="flex flex-col lg:flex-row gap-12 rounded-[2.5rem] overflow-hidden bg-white/50 dark:bg-slate-900/50 backdrop-blur-xl p-8 md:p-12 border border-slate-100 dark:border-slate-800 shadow-xl relative group">
            <!-- Subtle Decorative Elements -->
            <div class="absolute -top-24 -left-24 w-64 h-64 bg-primary/10 rounded-full blur-3xl opacity-50 group-hover:bg-primary/20 transition-all duration-1000"></div>
            <div class="absolute -bottom-24 -right-24 w-64 h-64 bg-sky-400/10 rounded-full blur-3xl opacity-50 group-hover:bg-sky-400/20 transition-all duration-1000"></div>
            
            <div class="lg:w-7/12 space-y-6 relative z-10">
                <?php if(!empty($settings['about_badge'])): ?>
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-primary/5 text-primary border border-primary/10 backdrop-blur-md">
                    <span class="material-symbols-outlined text-[14px] notranslate" translate="no">history_edu</span>
                    <span class="text-[10px] font-black uppercase tracking-[0.2em]"><?= htmlspecialchars($settings['about_badge']) ?></span>
                </div>
                <?php endif; ?>
                
                <h1 class="text-3xl md:text-5xl font-black tracking-tight leading-[1.1] text-slate-900 dark:text-white">
                    <?= $settings['about_title'] ?>
                </h1>
                
                <p class="text-slate-500 dark:text-slate-400 text-base md:text-lg leading-relaxed max-w-2xl">
                    <?= nl2br(htmlspecialchars($settings['about_description'])) ?>
                </p>
                
                <div class="flex flex-wrap gap-8 pt-4">
                    <?php if(!empty($settings['about_stat1_value'])): ?>
                    <div class="flex flex-col">
                        <span class="text-3xl font-black text-slate-900 dark:text-white"><?= htmlspecialchars($settings['about_stat1_value']) ?></span>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-1"><?= htmlspecialchars($settings['about_stat1_label']) ?></span>
                    </div>
                    <?php endif; ?>
                    
                    <?php if(!empty($settings['about_stat2_value'])): ?>
                    <div class="w-px h-10 bg-slate-200 dark:bg-slate-800 self-center hidden sm:block"></div>
                    <div class="flex flex-col">
                        <span class="text-3xl font-black text-slate-900 dark:text-white"><?= htmlspecialchars($settings['about_stat2_value']) ?></span>
                        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-1"><?= htmlspecialchars($settings['about_stat2_label']) ?></span>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="lg:w-5/12 relative group/img">
                <div class="absolute -inset-2 bg-gradient-to-br from-primary/20 to-sky-400/20 rounded-[2rem] blur-xl opacity-0 group-hover/img:opacity-100 transition-opacity duration-700"></div>
                <div class="relative rounded-[2rem] overflow-hidden aspect-[4/3] lg:aspect-square shadow-2xl border border-white/20 dark:border-slate-800/50">
                    <img class="w-full h-full object-cover grayscale-[0.2] group-hover/img:grayscale-0 group-hover/img:scale-105 transition-all duration-1000" 
                        src="<?= (strpos($settings['about_image_path'], 'http') === 0 || strpos($settings['about_image_path'], 'uploads/') === 0) ? htmlspecialchars($settings['about_image_path']) : 'uploads/'.htmlspecialchars($settings['about_image_path']) ?>" alt="YNTech Team">
                </div>
            </div>
        </div>
    </section>

    <!-- Core Values Section -->
    <section class="mt-12 px-6 max-w-7xl mx-auto grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="p-8 rounded-[2rem] bg-slate-50 dark:bg-slate-900/30 border border-slate-100 dark:border-slate-800 group hover:bg-white dark:hover:bg-slate-900 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                <span class="material-symbols-outlined notranslate" translate="no">bolt</span>
            </div>
            <h4 class="text-lg font-black text-slate-900 dark:text-white mb-3 tracking-tight">İnovatif Yaklaşım</h4>
            <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">Teknolojinin sınırlarını zorlayan, her üründe fark yaratan yenilikçi çözümler üretiyoruz.</p>
        </div>
        
        <div class="p-8 rounded-[2rem] bg-slate-50 dark:bg-slate-900/30 border border-slate-100 dark:border-slate-800 group hover:bg-white dark:hover:bg-slate-900 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-sky-500/10 text-sky-500 flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                <span class="material-symbols-outlined notranslate" translate="no">verified</span>
            </div>
            <h4 class="text-lg font-black text-slate-900 dark:text-white mb-3 tracking-tight">Üstün Kalite</h4>
            <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">Dayanıklılık ve estetiği bir araya getiren materyallerle, uzun ömürlü bir deneyim sunuyoruz.</p>
        </div>
        
        <div class="p-8 rounded-[2rem] bg-slate-50 dark:bg-slate-900/30 border border-slate-100 dark:border-slate-800 group hover:bg-white dark:hover:bg-slate-900 transition-all">
            <div class="w-12 h-12 rounded-2xl bg-indigo-500/10 text-indigo-500 flex items-center justify-center mb-6 group-hover:scale-110 transition-transform">
                <span class="material-symbols-outlined notranslate" translate="no">language</span>
            </div>
            <h4 class="text-lg font-black text-slate-900 dark:text-white mb-3 tracking-tight">Global Bakış Açısı</h4>
            <p class="text-sm text-slate-500 dark:text-slate-400 leading-relaxed">Dünya trendlerini takip ediyor, kullanıcılarımıza global standartlarda teknoloji ulaştırıyoruz.</p>
        </div>
    </section>

    <?php require_once 'includes/footer.php'; ?>
  </main>

  <?php require_once 'includes/footer_scripts.php'; ?>
</body>
</html>
