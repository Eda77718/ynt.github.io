<?php
if (empty($conn)) {
    require_once __DIR__ . '/core/config.php';
}

// Kullanıcının oturum durumu kontrol ediliyor
$isLoggedIn = isset($_SESSION['user_id']);

// Kategorileri navbar için çekiyoruz (Mobil drawer için)
$nav_cats_res = $conn->query("SELECT * FROM categories ORDER BY title ASC");
$nav_categories = [];
if ($nav_cats_res) {
    while($nc = $nav_cats_res->fetch_assoc()) {
        $nav_categories[] = $nc;
    }
}

// WhatsApp URL'ini sayfa bazlı özelleştirmek için değişken tanımlıyoruz. 
// Footer bunu kontrol edip kullanacak.
$wa_message = urlencode("Merhaba, " . $_SERVER['HTTP_HOST'] . " üzerinden size ulaşıyorum.");
$wa_url = "https://wa.me/905348516809?text=" . $wa_message;
?>
<?php if (!$isLoggedIn): ?>
<!-- Google One Tap -->
<div id="g_id_onload"
     data-client_id="1013072424228-n3epi85fgoe5scgaq3ddt5tl5pfmfeif.apps.googleusercontent.com"
     data-context="signin"
     data-ux_mode="redirect"
     data-login_uri="<?= (env('APP_URL', 'http://127.0.0.1/yntech')) . '/actions/google_login.php' ?>"
     data-itp_support="true"
     data-auto_prompt="true">
</div>
<?php endif; ?>
<!-- Header -->
<header class="fixed top-0 w-full z-50 bg-white/80 dark:bg-slate-900/80 backdrop-blur-md border-b border-slate-200 dark:border-slate-800 shadow-sm">
  <div class="flex items-center justify-between px-6 py-4 max-w-7xl mx-auto">
    <div class="flex items-center gap-4">
      <button onclick="openMobileDrawer()" class="md:hidden flex items-center justify-center w-10 h-10 rounded-full bg-sky-50 dark:bg-sky-900/30 text-sky-500 dark:text-sky-400 active:scale-95 duration-200 border border-sky-100 dark:border-sky-800/50 transition-all hover:bg-sky-100 dark:hover:bg-sky-900/50">
        <span class="material-symbols-outlined text-xl notranslate" translate="no" data-icon="menu">menu</span>
      </button>
      <a href="<?= $site_url ?>" class="hover:opacity-80 transition-opacity">
        <img src="<?= $site_url ?>assets/img/logo.png" alt="YNTech Logo" class="h-12 md:h-16 w-auto object-contain">
      </a>
    </div>
    <div class="hidden md:flex items-center gap-8" id="nav-links">
      <a class="nav-link text-slate-600 dark:text-slate-400 font-medium hover:text-sky-500 transition-colors" href="<?= $site_url ?>index">Ana Sayfa</a>
      <a class="nav-link text-slate-600 dark:text-slate-400 font-medium hover:text-sky-500 transition-colors" href="<?= $site_url ?>kategoriler">Kategoriler</a>
      <a class="nav-link text-slate-600 dark:text-slate-400 font-medium hover:text-sky-500 transition-colors" href="<?= $site_url ?>hakkimizda">Hakkımızda</a>
      <a class="nav-link text-slate-600 dark:text-slate-400 font-medium hover:text-sky-500 transition-colors" href="<?= $site_url ?>iletisim">İletişim</a>
    </div>
    <div class="flex items-center gap-3">
      <!-- USD Ticker -->
      <div class="hidden lg:flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-100 dark:border-emerald-800/50 transition-all hover:bg-emerald-100 dark:hover:bg-emerald-900/50 cursor-pointer group" title="Güncel Dolar Kuru">
        <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400 group-hover:rotate-12 transition-transform notranslate" translate="no">attach_money</span>
        <div class="flex flex-col leading-none">
          <span class="text-[9px] font-black text-emerald-600/60 dark:text-emerald-400/60 uppercase tracking-tighter">USD/TRY</span>
          <span id="usd-rate" class="usd-rate-display text-xs font-black text-emerald-700 dark:text-emerald-300">...</span>
        </div>
      </div>

      <!-- Global Search -->
        <div class="relative group" id="global-search-container">
          <span class="material-symbols-outlined absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm group-focus-within:text-sky-500 transition-colors pointer-events-none notranslate" translate="no">search</span>
          <input type="text" id="global-search-input" placeholder="Ara..." class="pl-10 pr-4 py-2 bg-slate-50 dark:bg-slate-800 border-none rounded-2xl text-xs font-bold outline-none focus:ring-4 focus:ring-sky-500/10 transition-all w-32 sm:w-48 lg:w-64 shadow-inner dark:shadow-none focus:bg-white dark:focus:bg-slate-750">
          
          <!-- Search Popover: Centered fixed on mobile, Right-aligned absolute on desktop -->
          <div id="search-popover" class="hidden fixed md:absolute left-4 right-4 md:left-auto md:right-0 top-[72px] md:top-full mt-2 w-auto md:w-[450px] bg-white/95 dark:bg-slate-900/95 backdrop-blur-2xl rounded-[2.5rem] shadow-[0_50px_100px_-20px_rgba(0,0,0,0.3)] border border-white/20 dark:border-slate-800 z-[100] overflow-hidden">
            <div class="p-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
              <span class="text-[10px] font-black uppercase tracking-widest text-slate-400">Arama Sonuçları</span>
              <span class="text-[10px] font-bold text-primary px-2 py-0.5 rounded-full bg-primary/10">Ürünler</span>
            </div>
            <div id="search-results" class="max-h-[450px] overflow-y-auto p-2 scrollbar-thin scrollbar-thumb-slate-200">
              <div class="p-16 flex flex-col items-center justify-center text-center text-slate-400">
                <div class="w-16 h-16 rounded-3xl bg-slate-50 dark:bg-slate-800 flex items-center justify-center mb-4">
                  <span class="material-symbols-outlined text-3xl opacity-20 notranslate" translate="no">search</span>
                </div>
                <p class="text-sm font-bold tracking-tight text-slate-500">Aramaya başlayın...</p>
                <p class="text-[10px] uppercase font-bold tracking-tighter mt-1 opacity-50">Ürün adı veya kodu yazın</p>
              </div>
            </div>
          </div>
        </div>

      <?php if ($isLoggedIn): ?>
        <?php
          $cart_cnt_res = $conn->query("SELECT SUM(quantity) as total FROM cart_items WHERE user_id = " . intval($_SESSION['user_id']));
          $cart_cnt_row = $cart_cnt_res ? $cart_cnt_res->fetch_assoc() : null;
          $cart_badge_count = (int)($cart_cnt_row['total'] ?? 0);
        ?>
        <a href="<?= $site_url ?>sepet" class="relative w-10 h-10 flex items-center justify-center rounded-full bg-sky-50 dark:bg-sky-900/30 text-sky-500 dark:text-sky-400 active:scale-95 duration-200 border border-sky-100 dark:border-sky-800/50 transition-all hover:bg-sky-100 dark:hover:bg-sky-900/50" title="Sepetim">
          <span class="material-symbols-outlined text-xl notranslate" translate="no">shopping_cart</span>
          <?php if ($cart_badge_count > 0): ?>
          <span id="cart-badge" class="absolute -top-1.5 -right-1.5 bg-primary text-white text-[9px] font-black w-5 h-5 flex items-center justify-center rounded-full border-2 border-white dark:border-slate-900 shadow-sm"><?= $cart_badge_count ?></span>
          <?php else: ?>
          <span id="cart-badge" class="absolute -top-1.5 -right-1.5 bg-primary text-white text-[9px] font-black w-5 h-5 items-center justify-center rounded-full hidden border-2 border-white dark:border-slate-900 shadow-sm">0</span>
          <?php endif; ?>
        </a>
      <?php else: ?>
        <a href="<?= $site_url ?>tekliflerim" class="relative w-10 h-10 flex items-center justify-center rounded-full bg-sky-50 dark:bg-sky-900/30 text-sky-500 dark:text-sky-400 active:scale-95 duration-200 border border-sky-100 dark:border-sky-800/50 transition-all hover:bg-sky-100 dark:hover:bg-sky-900/50" title="Tekliflerim">
          <span class="material-symbols-outlined text-xl notranslate" translate="no" data-icon="receipt_long">receipt_long</span>
          <span id="quote-badge" class="absolute -top-1.5 -right-1.5 bg-error text-white text-[9px] font-black w-5 h-5 flex items-center justify-center rounded-full hidden border-2 border-white dark:border-slate-900 shadow-sm">0</span>
        </a>
      <?php endif; ?>
      
      <div class="hidden md:flex items-center border-l border-slate-200 dark:border-slate-800 pl-3">
          <?php if($isLoggedIn): ?>
              <div class="relative group">
                <a class="flex items-center gap-2 bg-emerald-50 dark:bg-emerald-950/30 text-emerald-600 dark:text-emerald-400 border border-emerald-100 dark:border-emerald-800/50 px-5 py-2 rounded-full font-bold shadow-sm hover:bg-emerald-100 dark:hover:bg-emerald-900/40 transition-all active:scale-95" href="<?= $site_url ?>hesabim">
                  <span class="material-symbols-outlined text-[18px] notranslate" translate="no">account_circle</span>Hesabım
                </a>
                
                <!-- Dropdown Menu -->
                <div class="absolute top-full right-0 mt-3 w-64 bg-white/90 dark:bg-slate-900/90 backdrop-blur-2xl rounded-[2rem] shadow-2xl border border-slate-100 dark:border-slate-800 p-2 invisible group-hover:visible opacity-0 group-hover:opacity-100 translate-y-2 group-hover:translate-y-0 transition-all duration-300 z-[100]">
                  <div class="p-4 border-b border-slate-100 dark:border-slate-800">
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Hoş Geldiniz</p>
                    <p class="text-slate-900 dark:text-white font-black truncate"><?php echo $_SESSION['user_name']; ?></p>
                  </div>
                  <div class="p-2 space-y-1">
                    <a href="hesabim" class="flex items-center gap-3 px-4 py-3 rounded-2xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors group/item">
                      <span class="material-symbols-outlined text-slate-400 group-hover/item:text-primary transition-colors notranslate" translate="no">person</span>
                      <span class="font-bold text-sm text-slate-600 dark:text-slate-300">Profilim ve Tekliflerim</span>
                    </a>
                    <a href="iletisim" class="flex items-center gap-3 px-4 py-3 rounded-2xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors group/item">
                      <span class="material-symbols-outlined text-slate-400 group-hover/item:text-primary transition-colors notranslate" translate="no">help_center</span>
                      <span class="font-bold text-sm text-slate-600 dark:text-slate-300">Destek Al</span>
                    </a>
                    <a href="./" class="flex items-center gap-3 px-4 py-3 rounded-2xl hover:bg-slate-50 dark:hover:bg-slate-800 transition-colors group/item">
                      <span class="material-symbols-outlined text-slate-400 group-hover/item:text-primary transition-colors notranslate" translate="no">home</span>
                      <span class="font-bold text-sm text-slate-600 dark:text-slate-300">Anasayfaya Dön</span>
                    </a>
                    <div class="h-px bg-slate-100 dark:bg-slate-800 my-1 mx-2"></div>
                    <a href="<?= $site_url ?>logout" class="flex items-center gap-3 px-4 py-3 rounded-2xl hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors group/item">
                      <span class="material-symbols-outlined text-red-400 notranslate" translate="no">logout</span>
                      <span class="font-bold text-sm text-red-600 dark:text-red-400">Çıkış Yap</span>
                    </a>
                  </div>
                </div>
              </div>
          <?php else: ?>
              <a class="flex items-center justify-center bg-primary text-white border border-transparent px-5 py-2 rounded-full font-bold shadow-md hover:bg-sky-700 hover:shadow-lg transition-all active:scale-95" href="<?= $site_url ?>giris">
                <span class="material-symbols-outlined text-[18px] mr-1 inline-block notranslate" translate="no">login</span>Giriş Yap
              </a>
          <?php endif; ?>
      </div>
    </div>
  </div>
</header>

<!-- Mobile Drawer Overlay -->
<div id="mobile-drawer" class="fixed inset-0 z-[100] hidden lg:hidden">
  <div class="fixed inset-0 bg-slate-950/40 backdrop-blur-md opacity-0 transition-opacity duration-500 ease-out" id="drawer-overlay" onclick="closeMobileDrawer()"></div>
  <div class="fixed top-0 left-0 bottom-0 w-[85%] max-w-[320px] bg-white dark:bg-slate-900 shadow-[20px_0_50px_-10px_rgba(0,0,0,0.3)] transform -translate-x-full transition-transform duration-500 cubic-bezier(0.4, 0, 0.2, 1) flex flex-col overflow-hidden rounded-r-[2.5rem]" id="drawer-content">
    
    <!-- Drawer Header: User Profile -->
    <div class="relative p-8 pb-6 overflow-hidden">
      <div class="absolute top-0 right-0 w-32 h-32 bg-primary/5 rounded-full -mr-16 -mt-16 blur-3xl"></div>
      
      <div class="flex items-center justify-between mb-8 relative z-10">
        <a href="./" class="hover:opacity-80 transition-opacity">
          <h1 class="text-2xl font-black tracking-tighter text-sky-600 dark:text-sky-400">YNTech</h1>
        </a>
        <button onclick="closeMobileDrawer()" class="w-10 h-10 flex items-center justify-center rounded-2xl bg-slate-50 dark:bg-slate-800 text-slate-400 hover:text-slate-900 dark:hover:text-white transition-all active:scale-90">
          <span class="material-symbols-outlined text-xl notranslate" translate="no">close</span>
        </button>
      </div>

      <?php if($isLoggedIn): ?>
        <a href="<?= $site_url ?>hesabim" class="flex items-center gap-4 group p-1">
          <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-primary to-sky-400 flex items-center justify-center text-white shadow-lg shadow-primary/20 ring-4 ring-primary/5 transition-transform group-active:scale-95">
            <span class="material-symbols-outlined text-2xl notranslate" translate="no">person</span>
          </div>
          <div class="flex-1 min-w-0">
            <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-0.5">Hoş Geldiniz</p>
            <p class="text-slate-900 dark:text-white font-black truncate text-lg leading-tight"><?= $_SESSION['user_name'] ?></p>
          </div>
        </a>
      <?php else: ?>
        <div class="space-y-4">
          <div class="flex items-center gap-3 mb-2">
            <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
              <span class="material-symbols-outlined text-xl notranslate" translate="no">account_circle</span>
            </div>
            <div>
              <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Aramıza Katılın</p>
              <p class="text-sm font-black text-slate-900 dark:text-white tracking-tighter">Hesabınıza Erişin</p>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-3">
            <a href="<?= $site_url ?>giris" class="flex items-center justify-center gap-2 bg-primary text-white py-3 rounded-2xl font-black text-xs shadow-lg shadow-primary/10 active:scale-95 transition-all">
              <span class="material-symbols-outlined text-sm notranslate" translate="no">login</span>
              Giriş Yap
            </a>
            <a href="<?= $site_url ?>kayit" class="flex items-center justify-center gap-2 bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200 py-3 rounded-2xl font-black text-xs border border-slate-200 dark:border-slate-700 active:scale-95 transition-all">
              <span class="material-symbols-outlined text-sm notranslate" translate="no">person_add</span>
              Kayıt Ol
            </a>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Drawer Body -->
    <div class="flex-1 overflow-y-auto px-6 py-4 space-y-8 scrollbar-thin scrollbar-thumb-slate-200 no-scrollbar">

      <!-- Mobile USD Ticker -->
      <div class="flex items-center gap-3 px-4 py-3 bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-100 dark:border-emerald-800/50 rounded-2xl">
        <div class="w-10 h-10 rounded-xl bg-white dark:bg-slate-800 flex items-center justify-center shadow-sm shrink-0">
          <span class="material-symbols-outlined text-emerald-600 dark:text-emerald-400 notranslate" translate="no">attach_money</span>
        </div>
        <div>
          <p class="text-[10px] font-black uppercase tracking-widest text-emerald-600/60 dark:text-emerald-400/60 mb-0.5">Güncel Dolar Kuru</p>
          <p class="text-sm font-black text-emerald-700 dark:text-emerald-300 usd-rate-display">...</p>
        </div>
      </div>

      <!-- Nav Groups -->
      <div class="space-y-1">
        <p class="px-3 text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-3">Keşfet</p>
        <a href="./" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl text-slate-600 dark:text-slate-300 font-bold hover:bg-primary/5 hover:text-primary transition-all group">
          <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-colors notranslate" translate="no">home</span>
          <span>Ana Sayfa</span>
        </a>
        <a href="<?= $site_url ?>sepet" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl text-slate-600 dark:text-slate-300 font-bold hover:bg-primary/5 hover:text-primary transition-all group">
          <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-colors notranslate" translate="no">shopping_cart</span>
          <span>Sepetim</span>
          <?php if (isset($cart_badge_count) && $cart_badge_count > 0): ?>
            <span class="ml-auto bg-primary text-white text-[10px] font-black px-2 py-0.5 rounded-full ring-4 ring-primary/5"><?= $cart_badge_count ?></span>
          <?php endif; ?>
        </a>

        <!-- Kategoriler Grubu (Açılır Menü / Accordion) -->
        <div class="pt-2">
          <details class="group/accordion">
            <summary class="flex items-center justify-between px-4 py-3.5 rounded-2xl text-slate-600 dark:text-slate-300 font-bold hover:bg-primary/5 hover:text-primary transition-all cursor-pointer list-none">
              <div class="flex items-center gap-4">
                <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-colors notranslate" translate="no">grid_view</span>
                <span>Kategoriler</span>
              </div>
              <span class="material-symbols-outlined text-slate-400 transition-transform group-open/accordion:rotate-180 notranslate" translate="no">expand_more</span>
            </summary>
            <div class="pl-12 pr-4 pb-2 pt-1 space-y-1">
              <?php foreach($nav_categories as $nc): ?>
              <a href="kategori-<?= $nc['url_slug'] ?>" class="flex items-center gap-3 py-3 text-slate-500 dark:text-slate-400 font-bold hover:text-primary transition-colors text-sm border-b border-slate-50 dark:border-slate-850 last:border-0 grow">
                <span class="material-symbols-outlined text-[18px] notranslate" translate="no"><?= $nc['icon'] ?></span>
                <span><?= htmlspecialchars($nc['title']) ?></span>
              </a>
              <?php endforeach; ?>
            </div>
          </details>
        </div>
      </div>

      <div class="space-y-1">
        <p class="px-3 text-[10px] font-black text-slate-400 uppercase tracking-[0.2em] mb-3">Kurumsal</p>
        <a href="<?= $site_url ?>hakkimizda" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl text-slate-600 dark:text-slate-300 font-bold hover:bg-primary/5 hover:text-primary transition-all group">
          <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-colors notranslate" translate="no">info</span>
          <span>Hakkımızda</span>
        </a>
        <a href="<?= $site_url ?>iletisim" class="flex items-center gap-4 px-4 py-3.5 rounded-2xl text-slate-600 dark:text-slate-300 font-bold hover:bg-primary/5 hover:text-primary transition-all group">
          <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-colors notranslate" translate="no">mail</span>
          <span>İletişim</span>
        </a>
      </div>

    </div>

    <!-- Drawer Footer -->
    <div class="p-6 mt-auto border-t border-slate-100 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50">
      <?php if($isLoggedIn): ?>
        <a href="<?= $site_url ?>logout" class="flex items-center gap-4 px-6 py-4 rounded-[1.5rem] bg-red-50 text-red-600 font-black hover:bg-red-100 transition-all active:scale-95 group">
          <span class="material-symbols-outlined notranslate" translate="no">logout</span>
          <span>Güvenli Çıkış</span>
        </a>
      <?php else: ?>
        <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest text-center mb-4">Hızlı Erişim</p>
        <div class="grid grid-cols-2 gap-3">
          <a href="<?= $site_url ?>giris" class="flex items-center justify-center gap-2 bg-primary text-white py-4 rounded-[1.5rem] font-black text-sm shadow-xl shadow-primary/20 active:scale-95 transition-all">
            Giriş
          </a>
          <a href="kayit" class="flex items-center justify-center gap-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 py-4 rounded-[1.5rem] font-black text-sm active:scale-95 transition-all">
            Kaydol
          </a>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>

<!-- Mobile Bottom Navigation Bar -->
<div class="fixed bottom-0 left-0 right-0 z-[60] lg:hidden">
  <div class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-xl border-t border-slate-200 dark:border-slate-800 px-6 py-3 flex items-center justify-between shadow-[0_-10px_40px_-15px_rgba(0,0,0,0.1)]">
    <a href="./" class="flex flex-col items-center gap-1 group">
      <div class="w-10 h-6 flex items-center justify-center rounded-full group-hover:bg-primary/10 transition-colors">
        <span class="material-symbols-outlined text-[22px] <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'text-primary' : 'text-slate-400 group-hover:text-primary' ?> notranslate" translate="no">home</span>
      </div>
      <span class="text-[10px] font-black uppercase tracking-tighter <?= (basename($_SERVER['PHP_SELF']) == 'index.php') ? 'text-primary font-black' : 'text-slate-500' ?>">Anasayfa</span>
    </a>
    
    <a href="<?= $site_url ?>kategoriler" class="flex flex-col items-center gap-1 group">
      <div class="w-10 h-6 flex items-center justify-center rounded-full group-hover:bg-primary/10 transition-colors">
        <span class="material-symbols-outlined text-[22px] <?= (basename($_SERVER['PHP_SELF']) == 'kategori.php' || basename($_SERVER['PHP_SELF']) == 'kategoriler.php') ? 'text-primary' : 'text-slate-400 group-hover:text-primary' ?> notranslate" translate="no">grid_view</span>
      </div>
      <span class="text-[10px] font-black uppercase tracking-tighter <?= (basename($_SERVER['PHP_SELF']) == 'kategori.php' || basename($_SERVER['PHP_SELF']) == 'kategoriler.php') ? 'text-primary' : 'text-slate-500' ?>">Kategoriler</span>
    </a>

    <a href="sepet" class="flex flex-col items-center gap-1 group relative">
      <div class="w-10 h-6 flex items-center justify-center rounded-full group-hover:bg-primary/10 transition-colors">
        <span class="material-symbols-outlined text-[22px] <?= (basename($_SERVER['PHP_SELF']) == 'sepet.php') ? 'text-primary' : 'text-slate-400 group-hover:text-primary' ?> notranslate" translate="no">shopping_cart</span>
      </div>
      <?php if (isset($cart_badge_count) && $cart_badge_count > 0): ?>
        <span class="absolute -top-1 right-0 bg-primary text-white text-[8px] font-black w-4 h-4 flex items-center justify-center rounded-full border-2 border-white dark:border-slate-900"><?= $cart_badge_count ?></span>
      <?php endif; ?>
      <span class="text-[10px] font-black uppercase tracking-tighter <?= (basename($_SERVER['PHP_SELF']) == 'sepet.php') ? 'text-primary' : 'text-slate-500' ?>">Sepetim</span>
    </a>

    <a href="<?= $isLoggedIn ? 'hesabim.php' : 'giris.php' ?>" class="flex flex-col items-center gap-1 group">
      <div class="w-10 h-6 flex items-center justify-center rounded-full group-hover:bg-primary/10 transition-colors">
        <span class="material-symbols-outlined text-[22px] <?= (basename($_SERVER['PHP_SELF']) == 'hesabim.php' || basename($_SERVER['PHP_SELF']) == 'giris.php' || basename($_SERVER['PHP_SELF']) == 'kayit.php') ? 'text-primary' : 'text-slate-400 group-hover:text-primary' ?> notranslate" translate="no">person</span>
      </div>
      <span class="text-[10px] font-black uppercase tracking-tighter <?= (basename($_SERVER['PHP_SELF']) == 'hesabim.php' || basename($_SERVER['PHP_SELF']) == 'giris.php' || basename($_SERVER['PHP_SELF']) == 'kayit.php') ? 'text-primary' : 'text-slate-500' ?>"><?= $isLoggedIn ? 'Hesabım' : 'Giriş / Kayıt' ?></span>
    </a>
  </div>
</div>

<!-- Global Floating WhatsApp Button -->
<a id="whatsapp-fab" href="<?= isset($wa_url) ? $wa_url : "https://wa.me/905348516809?text=" . urlencode("Merhaba, teknik destek almak istiyorum.") ?>" 
   target="_blank" 
   class="fixed bottom-24 right-4 md:bottom-8 md:right-8 z-[70] flex items-center justify-center w-14 h-14 md:w-16 md:h-16 bg-emerald-500 text-white rounded-full shadow-[0_10px_40px_rgba(16,185,129,0.4)] hover:bg-emerald-600 hover:scale-110 active:scale-95 transition-all group overflow-hidden" title="WhatsApp">
    <div class="absolute inset-0 bg-gradient-to-tr from-emerald-600/20 to-transparent"></div>
    <svg viewBox="0 0 24 24" class="w-8 h-8 relative z-10 fill-current" xmlns="http://www.w3.org/2000/svg">
        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.005 0C5.37 0 .002 5.368.002 12.004c0 2.092.547 4.137 1.588 5.933L.057 23.947l6.23-1.635a11.86 11.86 0 005.718 1.456h.005c6.635 0 12.003-5.368 12.003-12.004 0-3.211-1.25-6.233-3.522-8.504"></path>
    </svg>
</a>
<?php if (isset($_SESSION['user_id'])): ?>
<script>
    // Hesabın silinip silinmediğini sayfa yenilenmeden arka planda kontrol et
    setInterval(function checkSession() {
        fetch('ajax/handler.php?action=check_session')
            .then(res => res.json())
            .then(data => {
                if (data.valid === false) {
                    // Kullanıcı silinmiş, hemen yönlendir
                    window.location.href = 'giris.php?error=account_deleted';
                }
            })
            .catch(err => console.error('Session check failed:', err));
    }, 10000); // 10 saniyede bir kontrol et
</script>
<?php endif; ?>

