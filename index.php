<?php require_once "core/config.php"; ?>
<?php 
$page_title = "YNTech | Teknoloji ve İnovasyon"; 
$meta_desc = "YNTech kurumsal B2B portalı. En yeni teknoloji ürünlerini ve kurumsal çözümlerimizi keşfedin.";
require_once "includes/head.php"; 
?>
<!-- Swiper CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

<body class="bg-surface text-on-surface">

  <!-- Header -->
  <?php require_once "navbar.php"; ?>

  <main class="pt-24 pb-8">
    <div class="max-w-7xl mx-auto px-6">

      <!-- Ana Banner Slider (Hero) -->
      <section
        class="mb-8 relative group/banner overflow-hidden rounded-[2.5rem] shadow-2xl border border-white/10 aspect-[21/9] md:aspect-[25/9]">
        <div class="swiper mainSwiper absolute inset-0"><div class="swiper-wrapper h-full">
            <div class="swiper-slide h-full relative bg-slate-950 overflow-hidden">
              <img src="assets/products/promosyon-wireless-masa-lambasi-002.jpg" class="absolute inset-0 w-full h-full object-cover opacity-60">
              <div class="absolute inset-0 bg-gradient-to-r from-slate-950 via-slate-950/20 to-transparent text-white flex flex-col justify-center px-12 md:px-20 max-w-5xl">
                <div></div>
                <h2 class="text-4xl md:text-7xl font-black leading-[0.95] tracking-tighter mb-4 drop-shadow-2xl">Günlük Yaşam İçin Yenilikçi Teknoloji</h2>
                <p class="text-lg text-slate-300 font-medium mb-8 line-clamp-2 max-w-xl border-l-2 border-primary/40 pl-6 leading-relaxed">Yeni nesil bağlantı ve güç ekosistemimizle premium teknolojiyi deneyimleyin.</p>
                <div class="flex items-center gap-4"><a href="kategoriler.php" class="bg-primary hover:bg-sky-600 text-white px-10 py-4 rounded-2xl font-black text-sm shadow-2xl shadow-primary/40 hover:scale-105 transition-all">ÜRÜNLERİ İNCELE</a></div>
              </div>
            </div>
            <div class="swiper-slide h-full relative bg-slate-950 overflow-hidden">
              <img src="assets/products/promosyon-usb-bellekler-001.jpg" class="absolute inset-0 w-full h-full object-cover opacity-60">
              <div class="absolute inset-0 bg-gradient-to-r from-slate-950 via-slate-950/20 to-transparent text-white flex flex-col justify-center px-12 md:px-20 max-w-5xl">
                <div></div>
                <h2 class="text-4xl md:text-7xl font-black leading-[0.95] tracking-tighter mb-4 drop-shadow-2xl">Kusursuz Çalışma Alanı</h2>
                <p class="text-lg text-slate-300 font-medium mb-8 line-clamp-2 max-w-xl border-l-2 border-primary/40 pl-6 leading-relaxed">Profesyoneller için tasarlanmış şık ve minimal donanımlarımızla verimliliğinizi artırın.</p>
                <div class="flex items-center gap-4"><a href="kategoriler.php" class="bg-primary hover:bg-sky-600 text-white px-10 py-4 rounded-2xl font-black text-sm shadow-2xl shadow-primary/40 hover:scale-105 transition-all">DAHA FAZLASI</a></div>
              </div>
            </div>
            <div class="swiper-slide h-full relative bg-slate-950 overflow-hidden">
              <img src="assets/products/watch_premium.png" class="absolute inset-0 w-full h-full object-cover opacity-60">
              <div class="absolute inset-0 bg-gradient-to-r from-slate-950 via-slate-950/20 to-transparent text-white flex flex-col justify-center px-12 md:px-20 max-w-5xl">
                <div></div>
                <h2 class="text-4xl md:text-7xl font-black leading-[0.95] tracking-tighter mb-4 drop-shadow-2xl">Yeni Nesil Giyilebilir Teknoloji</h2>
                <p class="text-lg text-slate-300 font-medium mb-8 line-clamp-2 max-w-xl border-l-2 border-primary/40 pl-6 leading-relaxed">Sağlığınızı takip edin, bağlı kalın ve akıllı saatlerimizle premium görünün.</p>
                <div class="flex items-center gap-4"><a href="kategoriler.php" class="bg-primary hover:bg-sky-600 text-white px-10 py-4 rounded-2xl font-black text-sm shadow-2xl shadow-primary/40 hover:scale-105 transition-all">SAATLERİ KEŞFET</a></div>
              </div>
            </div></div><div class="swiper-pagination"></div><div class="swiper-button-next !text-white !after:text-xl hidden md:flex"></div><div class="swiper-button-prev !text-white !after:text-xl hidden md:flex"></div></div>
      </section>

      <!-- İkili Slider Bölümü (Kampanyalar) -->
      
      <section class="mb-16 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        
            <a href="kategoriler.php" class="relative overflow-hidden rounded-[2.5rem] shadow-2xl border border-white/5 group bg-slate-900 min-h-[300px] flex flex-col">
                <img src="assets/products/powerbank_premium.png" class="absolute inset-0 w-full h-full object-cover opacity-40 group-hover:scale-110 transition-transform duration-1000">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent p-10 flex flex-col justify-end transition-all duration-500 group-hover:pb-12">
                    <span class="inline-block px-3 py-1 rounded-full bg-sky-500 text-[9px] font-black tracking-widest uppercase mb-3 backdrop-blur-md border border-white/10 self-start">Haftanın Fırsatı</span>
                    <h3 class="text-2xl font-black text-white leading-[1.1] mb-2 tracking-tight">Titan Charge</h3>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-4 opacity-0 group-hover:opacity-100 transition-opacity">20.000mAh Ultra hızlı, MagSafe destekli powerbank.</p>
                    
                </div>
            </a>
            <a href="kategoriler.php" class="relative overflow-hidden rounded-[2.5rem] shadow-2xl border border-white/5 group bg-slate-900 min-h-[300px] flex flex-col">
                <img src="assets/products/powerbank_premium.png" class="absolute inset-0 w-full h-full object-cover opacity-40 group-hover:scale-110 transition-transform duration-1000">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent p-10 flex flex-col justify-end transition-all duration-500 group-hover:pb-12">
                    <span class="inline-block px-3 py-1 rounded-full bg-sky-500 text-[9px] font-black tracking-widest uppercase mb-3 backdrop-blur-md border border-white/10 self-start">YENİ</span>
                    <h3 class="text-2xl font-black text-white leading-[1.1] mb-2 tracking-tight">Ultra Güç İstasyonu</h3>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-4 opacity-0 group-hover:opacity-100 transition-opacity">20.000mAh Hızlı Şarj Destekli Yeni Nesil Powerbank</p>
                    <div class="mt-auto"><div class="inline-flex items-center gap-2 text-white font-black text-[11px] uppercase tracking-widest group/btn border-b border-primary/50 pb-1 hover:border-primary transition-all">İNCELE <span class="material-symbols-outlined text-sm group-hover/btn:translate-x-1 transition-transform">arrow_forward</span></div></div>
                </div>
            </a>
            <a href="kategoriler.php" class="relative overflow-hidden rounded-[2.5rem] shadow-2xl border border-white/5 group bg-slate-900 min-h-[300px] flex flex-col">
                <img src="assets/products/headphones_premium.png" class="absolute inset-0 w-full h-full object-cover opacity-40 group-hover:scale-110 transition-transform duration-1000">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent p-10 flex flex-col justify-end transition-all duration-500 group-hover:pb-12">
                    <span class="inline-block px-3 py-1 rounded-full bg-orange-500 text-[9px] font-black tracking-widest uppercase mb-3 backdrop-blur-md border border-white/10 self-start">Premium</span>
                    <h3 class="text-2xl font-black text-white leading-[1.1] mb-2 tracking-tight">AeroSound Elite</h3>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-4 opacity-0 group-hover:opacity-100 transition-opacity">Hibrit ANC ve 60 saat kullanım süresi.</p>
                    
                </div>
            </a>
      </section>
      

      <!-- Kategoriler Bölümü -->
      <section class="mb-16">
        <div class="flex items-center justify-between mb-8 px-2">
          <div class="flex items-center gap-4">
            <div class="w-2 h-10 bg-primary rounded-full"></div>
            <h2 class="text-3xl font-black text-slate-900 dark:text-white tracking-tighter">Kategorilerimiz</h2>
          </div>
          <a href="kategoriler"
            class="text-xs font-black text-primary uppercase tracking-widest hover:translate-x-2 transition-transform flex items-center gap-2">
            Hepsini Gör <span class="material-symbols-outlined text-sm">arrow_forward</span>
          </a>
        </div>

        <!-- HOME_CATEGORIES -->

<div class="relative group/slider overflow-hidden">
    <!-- Slider Nav: Prev -->
    <button id="cat-prev-btn" class="absolute left-2 top-1/2 -translate-y-1/2 w-12 h-12 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md rounded-full shadow-xl border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-800 dark:text-white z-20 hover:bg-primary hover:text-white hover:scale-110 transition-all duration-300 opacity-0 group-hover/slider:opacity-100 hidden md:flex">
        <span class="material-symbols-outlined notranslate" translate="no">chevron_left</span>
    </button>
    
    <!-- Slider Nav: Next -->
    <button id="cat-next-btn" class="absolute right-2 top-1/2 -translate-y-1/2 w-12 h-12 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md rounded-full shadow-xl border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-800 dark:text-white z-20 hover:bg-primary hover:text-white hover:scale-110 transition-all duration-300 opacity-0 group-hover/slider:opacity-100 hidden md:flex">
        <span class="material-symbols-outlined notranslate" translate="no">chevron_right</span>
    </button>

    <div id="cat-slider" class="flex gap-4 overflow-x-auto whitespace-nowrap scroll-smooth no-scrollbar pb-4 -mx-2 px-2">
        <div class="cat-item snap-start shrink-0">
    <a href="kategori-usb-suruculer" class="relative block overflow-hidden rounded-3xl aspect-[4/5] group shadow-lg border border-slate-200 dark:border-slate-800 h-full">
      <img src="uploads/f6808513090de360ec3fa9bf43d0bc31.jpg" alt="USB Sürücüler" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out"/>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
      <div class="absolute inset-0 p-5 flex flex-col justify-end transform group-hover:-translate-y-2 transition-transform duration-500">
        <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white mb-4 ring-1 ring-white/30 shrink-0">
          <span class="material-symbols-outlined text-xl notranslate flex items-center justify-center" style="width: 24px; height: 24px; line-height: 1;" translate="no">usb</span>
        </div>
        <div class="flex items-start overflow-hidden">
          <span class="font-bold text-white text-lg tracking-tight leading-tight whitespace-normal">USB<br>Sürücüler</span>
        </div>
      </div>
    </a></div><div class="cat-item snap-start shrink-0">
    <a href="kategori-powerbank" class="relative block overflow-hidden rounded-3xl aspect-[4/5] group shadow-lg border border-slate-200 dark:border-slate-800 h-full">
      <img src="uploads/ed7b40adee87b893eb475ee15c1effa7.jpg" alt="Powerbank" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out"/>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
      <div class="absolute inset-0 p-5 flex flex-col justify-end transform group-hover:-translate-y-2 transition-transform duration-500">
        <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white mb-4 ring-1 ring-white/30 shrink-0">
          <span class="material-symbols-outlined text-xl notranslate flex items-center justify-center" style="width: 24px; height: 24px; line-height: 1;" translate="no">battery_charging_full</span>
        </div>
        <div class="flex items-start overflow-hidden">
          <span class="font-bold text-white text-lg tracking-tight leading-tight whitespace-normal">Powerbank</span>
        </div>
      </div>
    </a></div><div class="cat-item snap-start shrink-0">
    <a href="kategori-akilli-saatler" class="relative block overflow-hidden rounded-3xl aspect-[4/5] group shadow-lg border border-slate-200 dark:border-slate-800 h-full">
      <img src="uploads/4032f91be36fb05a2baf25d8c71d2218.jpg" alt="Akıllı Saatler" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out"/>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
      <div class="absolute inset-0 p-5 flex flex-col justify-end transform group-hover:-translate-y-2 transition-transform duration-500">
        <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white mb-4 ring-1 ring-white/30 shrink-0">
          <span class="material-symbols-outlined text-xl notranslate flex items-center justify-center" style="width: 24px; height: 24px; line-height: 1;" translate="no">watch</span>
        </div>
        <div class="flex items-start overflow-hidden">
          <span class="font-bold text-white text-lg tracking-tight leading-tight whitespace-normal">Akıllı<br>Saatler</span>
        </div>
      </div>
    </a></div><div class="cat-item snap-start shrink-0">
    <a href="kategori-bluetooth-kulakliklar" class="relative block overflow-hidden rounded-3xl aspect-[4/5] group shadow-lg border border-slate-200 dark:border-slate-800 h-full">
      <img src="uploads/191ea2ce4dbd794dfe71843146ab5223.jpg" alt="Bluetooth Kulaklıklar" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out"/>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
      <div class="absolute inset-0 p-5 flex flex-col justify-end transform group-hover:-translate-y-2 transition-transform duration-500">
        <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white mb-4 ring-1 ring-white/30 shrink-0">
          <span class="material-symbols-outlined text-xl notranslate flex items-center justify-center" style="width: 24px; height: 24px; line-height: 1;" translate="no">headphones</span>
        </div>
        <div class="flex items-start overflow-hidden">
          <span class="font-bold text-white text-lg tracking-tight leading-tight whitespace-normal">Bluetooth<br>Kulaklıklar</span>
        </div>
      </div>
    </a></div><div class="cat-item snap-start shrink-0">
    <a href="kategori-coklu-sarj-kablolari" class="relative block overflow-hidden rounded-3xl aspect-[4/5] group shadow-lg border border-slate-200 dark:border-slate-800 h-full">
      <img src="uploads/5825a25528c8d3da58720b5090b9d4f3.jpg" alt="Çoklu Şarj Kabloları" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out"/>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
      <div class="absolute inset-0 p-5 flex flex-col justify-end transform group-hover:-translate-y-2 transition-transform duration-500">
        <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white mb-4 ring-1 ring-white/30 shrink-0">
          <span class="material-symbols-outlined text-xl notranslate flex items-center justify-center" style="width: 24px; height: 24px; line-height: 1;" translate="no">cable</span>
        </div>
        <div class="flex items-start overflow-hidden">
          <span class="font-bold text-white text-lg tracking-tight leading-tight whitespace-normal">Çoklu<br>Şarj<br>Kabloları</span>
        </div>
      </div>
    </a></div><div class="cat-item snap-start shrink-0">
    <a href="kategori-bluetooth-hoparlorler" class="relative block overflow-hidden rounded-3xl aspect-[4/5] group shadow-lg border border-slate-200 dark:border-slate-800 h-full">
      <img src="uploads/23b96302e257b4348d3c396c19527681.jpg" alt="Bluetooth Hoparlörler" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out"/>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
      <div class="absolute inset-0 p-5 flex flex-col justify-end transform group-hover:-translate-y-2 transition-transform duration-500">
        <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white mb-4 ring-1 ring-white/30 shrink-0">
          <span class="material-symbols-outlined text-xl notranslate flex items-center justify-center" style="width: 24px; height: 24px; line-height: 1;" translate="no">speaker</span>
        </div>
        <div class="flex items-start overflow-hidden">
          <span class="font-bold text-white text-lg tracking-tight leading-tight whitespace-normal">Bluetooth<br>Hoparlörler</span>
        </div>
      </div>
    </a></div><div class="cat-item snap-start shrink-0">
    <a href="kategori-wireless-sarj-cihazlari" class="relative block overflow-hidden rounded-3xl aspect-[4/5] group shadow-lg border border-slate-200 dark:border-slate-800 h-full">
      <img src="uploads/b8b371a6769e31ce77e9205612bdbfb8.jpg" alt="Wireless Şarj Cihazları" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out"/>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
      <div class="absolute inset-0 p-5 flex flex-col justify-end transform group-hover:-translate-y-2 transition-transform duration-500">
        <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white mb-4 ring-1 ring-white/30 shrink-0">
          <span class="material-symbols-outlined text-xl notranslate flex items-center justify-center" style="width: 24px; height: 24px; line-height: 1;" translate="no">electric_bolt</span>
        </div>
        <div class="flex items-start overflow-hidden">
          <span class="font-bold text-white text-lg tracking-tight leading-tight whitespace-normal">Wireless<br>Şarj<br>Cihazları</span>
        </div>
      </div>
    </a></div><div class="cat-item snap-start shrink-0">
    <a href="kategori-powerbank-defter" class="relative block overflow-hidden rounded-3xl aspect-[4/5] group shadow-lg border border-slate-200 dark:border-slate-800 h-full">
      <img src="uploads/d87e348750e242bbed673ddcd59bc899.jpg" alt="Powerbank Defter" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out"/>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
      <div class="absolute inset-0 p-5 flex flex-col justify-end transform group-hover:-translate-y-2 transition-transform duration-500">
        <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white mb-4 ring-1 ring-white/30 shrink-0">
          <span class="material-symbols-outlined text-xl notranslate flex items-center justify-center" style="width: 24px; height: 24px; line-height: 1;" translate="no">book</span>
        </div>
        <div class="flex items-start overflow-hidden">
          <span class="font-bold text-white text-lg tracking-tight leading-tight whitespace-normal">Powerbank<br>Defter</span>
        </div>
      </div>
    </a></div>
    </div>
</div>

<style>
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    .cat-item { min-width: calc(100% / 2 - 1rem); }
    @media (min-width: 768px) { .cat-item { min-width: calc(100% / 4 - 1rem); } }
    @media (min-width: 1024px) { .cat-item { min-width: calc(100% / 7 - 1rem); } }
</style>

<script>
    (function() {
        const s = document.getElementById('cat-slider');
        const next = document.getElementById('cat-next-btn');
        const prev = document.getElementById('cat-prev-btn');
        
        // Clone items for infinite effect
        const items = Array.from(s.children);
        items.forEach(item => s.appendChild(item.cloneNode(true)));
        items.reverse().forEach(item => s.prepend(item.cloneNode(true)));

        // Set initial scroll to middle (the real items)
        const itemWidth = s.scrollWidth / 3;
        s.scrollLeft = itemWidth;

        let isScrolling = false;
        const handleScroll = () => {
            if (isScrolling) return;
            if (s.scrollLeft <= 0) {
                isScrolling = true;
                s.style.scrollBehavior = 'auto';
                s.scrollLeft = itemWidth;
                s.style.scrollBehavior = 'smooth';
                setTimeout(() => isScrolling = false, 50);
            } else if (s.scrollLeft >= s.scrollWidth - s.clientWidth) {
                isScrolling = true;
                s.style.scrollBehavior = 'auto';
                s.scrollLeft = s.scrollWidth - s.clientWidth - itemWidth;
                s.style.scrollBehavior = 'smooth';
                setTimeout(() => isScrolling = false, 50);
            }
        };

        s.addEventListener('scroll', handleScroll);

        const scrollSync = (dir) => {
            const amount = s.clientWidth * 0.8;
            s.scrollBy({ left: dir === 'left' ? -amount : amount, behavior: 'smooth' });
        };

        next.onclick = () => scrollSync('right');
        prev.onclick = () => scrollSync('left');
    })();
</script>
<!-- /HOME_CATEGORIES -->
      </section>

      <!-- Öne Çıkan Ürünler -->
      <section class="mb-24">
        <div class="flex items-center gap-4 mb-10 px-2">
          <div class="w-2 h-10 bg-emerald-500 rounded-full"></div>
          <h2 class="text-3xl font-black text-slate-900 dark:text-white tracking-tighter">Yeni Eklenenler</h2>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
          <!-- HOME_PRODUCTS -->
    <a href="urun-bolkar-siyah-32-gb-mini-type-c-otg-metal-usb-bellek" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/221401-32-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="BOLKAR SİYAH 32 GB MİNİ TYPE-C OTG METAL USB BELLEK">BOLKAR SİYAH 32 GB MİNİ TYPE-C OTG METAL USB BELLEK</h4>
            
            <div class="flex items-center gap-1.5 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                <div class="w-2.5 h-2.5 rounded-full border border-slate-300 shadow-sm" style="background-color:#0f172a"></div>
                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter">Siyah</span>
            </div>
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*OTG Type-C USB Bellek
*5 Yıl Garanti
*Karton Kutulu
*Baskı: Lazer</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    $ 14,80
                </span>
                
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart('21')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote('BOLKAR SİYAH 32 GB MİNİ TYPE-C OTG METAL USB BELLEK', '14.8', 'uploads/products/images/221401-32-main.jpg', 'bolkar-siyah-32-gb-mini-type-c-otg-metal-usb-bellek', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>
            </div>
            
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tighter self-start converted-price" data-usd-price="14.8">Hesaplanıyor...</span>
        </div>
    </a>
    <a href="urun-kayabeyi-10-000-mah-siyah-magsafe---wireless-powerbank" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/225501-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="KAYABEYİ 10.000 MAH SİYAH MAGSAFE  ve  WIRELESS POWERBANK">KAYABEYİ 10.000 MAH SİYAH MAGSAFE  ve  WIRELESS POWERBANK</h4>
            
            <div class="flex items-center gap-1.5 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                <div class="w-2.5 h-2.5 rounded-full border border-slate-300 shadow-sm" style="background-color:#0f172a"></div>
                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter">Siyah</span>
            </div>
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*10.000 mAh
*Kablosuz Sarj: 15W
*Kulaklık: 5W
*Akıllı Saat: 3W
*Hızlı Şarj
*Magsafe
*Standlı
*Type C Giriş: 5V~3A/22.5W
*Type C - USB Çıkış: 5V~3A/22.5W
*Kablo Type C - Lightning Çıkış: 5V~3A/22.5W
*2 Yıl Garanti
*Baskı: UV</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    $ 32,00
                </span>
                
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart('57')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote('KAYABEYİ 10.000 MAH SİYAH MAGSAFE  ve  WIRELESS POWERBANK', '32', 'uploads/products/images/225501-main.jpg', 'kayabeyi-10-000-mah-siyah-magsafe---wireless-powerbank', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>
            </div>
            
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tighter self-start converted-price" data-usd-price="32">Hesaplanıyor...</span>
        </div>
    </a>
    <a href="urun-ritim-siyah-akilli-kol-saati" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/257401-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="RİTİM SİYAH AKILLI KOL SAATİ">RİTİM SİYAH AKILLI KOL SAATİ</h4>
            
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*2.04 inch Amoled Ekran
*368 x 448 Ekran Çözünürlüğü
*Adım sayar
*Kalp atış hızı ölçümü
*Uyku takibi
*Kan oksijen seviyesi ölçümü
*Stres seviyesi ölçümü
*Spor modları
*Kalori harcama takibi
*Müzik kontrolü / depolama
*Hava durumu bilgisi
*Takvim  ve  hatırlatıcı
*Sesli asistan
*Android ve IOS uyumlu
*Baskı: Serigrafi</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    <span class="text-sm">STOK SORUN</span>
                </span>
                
                <button class="flex items-center gap-2 bg-amber-600 text-white px-3 py-1.5 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-amber-700 font-bold text-[12px]" onclick="event.preventDefault(); askStock('RİTİM SİYAH AKILLI KOL SAATİ')" title="Stok Sorun">
                    <span>Stok Sorun</span>
                    <span class="material-symbols-outlined text-[16px] notranslate" data-icon="contact_support" translate="no">contact_support</span>
                </button>
            </div>
            
        </div>
    </a>
    <a href="urun-beste-siyah-bluetooth-kulaklik" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/247201-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="BESTE SİYAH BLUETOOTH KULAKLIK">BESTE SİYAH BLUETOOTH KULAKLIK</h4>
            
            <div class="flex items-center gap-1.5 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                <div class="w-2.5 h-2.5 rounded-full border border-slate-300 shadow-sm" style="background-color:#0f172a"></div>
                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter">Siyah</span>
            </div>
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*Çalışma Aralığı 10 ~ Metre
*Şarj Kullanım Süresi 40 Saat
*Şarj Süresi 1.5 Saat
*Dokunmatik Komut İşlemi
*Ana ve ikincil kulak değiştirme
*Şarj Kutusu Kapasitesi 300 mAh
*Kulaklık Kapasitesi 35 mAh
*2 Yıl Garanti
*Baskı: UV, Serigrafi, Tampon</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    $ 27,00
                </span>
                
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart('79')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote('BESTE SİYAH BLUETOOTH KULAKLIK', '27', 'uploads/products/images/247201-main.jpg', 'beste-siyah-bluetooth-kulaklik', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>
            </div>
            
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tighter self-start converted-price" data-usd-price="27">Hesaplanıyor...</span>
        </div>
    </a>
    <a href="urun-cigdem-isikli-anahtarlik-coklu-kablo" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/265202-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="ÇİĞDEM IŞIKLI ANAHTARLIK ÇOKLU KABLO">ÇİĞDEM IŞIKLI ANAHTARLIK ÇOKLU KABLO</h4>
            
            <div class="flex items-center gap-1.5 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                <div class="w-2.5 h-2.5 rounded-full border border-slate-300 shadow-sm" style="background-color:#0f172a"></div>
                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter">Siyah</span>
            </div>
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*Çift Yön Led Işıklı
*Type-C  ve  USB Çift Girişli
*3lü Kablo Type-C - Lightning - Micro
*Type-C  ve  USB Giriş: 5V-2.4A -12W
*Type-C - Lightning - Micro Çıkış: 5V-2.4A-12W
*2 Yıl Garanti
*Baskı: Lazer</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    $ 4,20
                </span>
                
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart('81')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote('ÇİĞDEM IŞIKLI ANAHTARLIK ÇOKLU KABLO', '4.2', 'uploads/products/images/265202-main.jpg', 'cigdem-isikli-anahtarlik-coklu-kablo', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>
            </div>
            
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tighter self-start converted-price" data-usd-price="4.2">Hesaplanıyor...</span>
        </div>
    </a>
    <a href="urun-gul-siyah-bluetooth-hoparlor" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/265601-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="GÜL SİYAH BLUETOOTH HOPARLÖR">GÜL SİYAH BLUETOOTH HOPARLÖR</h4>
            
            <div class="flex items-center gap-1.5 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                <div class="w-2.5 h-2.5 rounded-full border border-slate-300 shadow-sm" style="background-color:#0f172a"></div>
                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter">Siyah</span>
            </div>
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*300 mAh
*Bluetooth Sürümü: 5.0
*Hoparlör Çıkışı: 3W
*Oynatma Süresi: 3-4 Saat
*Şarj Süresi: 1-2 Saat
*Mikro USB Şarj Girişi ve Kablosu
*Ebat: 60 Ø x 50mm
*10~ Metre Bağlantı Uzaklığı
*2 Yıl Garanti
*Baskı: Lazer</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    $ 16,00
                </span>
                
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart('85')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote('GÜL SİYAH BLUETOOTH HOPARLÖR', '16', 'uploads/products/images/265601-main.jpg', 'gul-siyah-bluetooth-hoparlor', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>
            </div>
            
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tighter self-start converted-price" data-usd-price="16">Hesaplanıyor...</span>
        </div>
    </a>
    <a href="urun-safak-siyah-masaustu-kablosuz-sarj-standi" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/268001-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="ŞAFAK SİYAH MASAÜSTÜ KABLOSUZ ŞARJ STANDI">ŞAFAK SİYAH MASAÜSTÜ KABLOSUZ ŞARJ STANDI</h4>
            
            <div class="flex items-center gap-1.5 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                <div class="w-2.5 h-2.5 rounded-full border border-slate-300 shadow-sm" style="background-color:#0f172a"></div>
                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter">Siyah</span>
            </div>
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*Kablosuz Şarj
*Type-C Giriş: 5V-3A
*Type-C - USB Çıkış: 15W
*Magsafe Çıkış: 15 W
*Kulaklık: 3W
*Saat: 2.5W
*Kalemlik
*2 Yıl Garanti
*Baskı: Serigrafi, UV</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    $ 39,50
                </span>
                
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart('89')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote('ŞAFAK SİYAH MASAÜSTÜ KABLOSUZ ŞARJ STANDI', '39.5', 'uploads/products/images/268001-main.jpg', 'safak-siyah-masaustu-kablosuz-sarj-standi', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>
            </div>
            
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tighter self-start converted-price" data-usd-price="39.5">Hesaplanıyor...</span>
        </div>
    </a>
    <a href="urun-250301-di-di-m-8000-mah-wireless-powerbank-defter-250301" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/250301-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="DİDİM 8000 MAH WIRELESS POWERBANK DEFTER">DİDİM 8000 MAH WIRELESS POWERBANK DEFTER</h4>
            
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*Wireless Çıkışı: 15W
*4 kademeli led ışıklı
*Type-C (Çift taraf Type-C çıkışlı)
*3A Hızlı Şarj Kablosu
*Giriş Akımı: 5V / 3A - 9V / 2A
*Çıkış Akımı: 5V / 3A - 9V / 2A
*Baskı: UV, Serigrafi, Lazer </p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    2.990,00 ₺
                </span>
                
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart('96')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote('DİDİM 8000 MAH WIRELESS POWERBANK DEFTER', '2990', 'uploads/products/images/250301-main.jpg', '250301-di-di-m-8000-mah-wireless-powerbank-defter-250301', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>
            </div>
            
        </div>
    </a>
    <a href="urun-aras-metal-usb-bellek--64-gb" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/222124-64-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="ARAS METAL USB BELLEK (64 GB)">ARAS METAL USB BELLEK (64 GB)</h4>
            
            <div class="flex items-center gap-1.5 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                
                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter">Metal</span>
            </div>
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*5 Yıl Garanti
*Karton Kutulu
*Baskı: Lazer</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    $ 15,20
                </span>
                
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart('22')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote('ARAS METAL USB BELLEK (64 GB)', '15.2', 'uploads/products/images/222124-64-main.jpg', 'aras-metal-usb-bellek--64-gb', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>
            </div>
            
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tighter self-start converted-price" data-usd-price="15.2">Hesaplanıyor...</span>
        </div>
    </a>
    <a href="urun-kucukler-10-000-mah-siyah-magsafe---wireless-powerbank" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/259301-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="KÜÇÜKLER 10.000 MAH SİYAH MAGSAFE  ve  WIRELESS POWERBANK">KÜÇÜKLER 10.000 MAH SİYAH MAGSAFE  ve  WIRELESS POWERBANK</h4>
            
            <div class="flex items-center gap-1.5 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                <div class="w-2.5 h-2.5 rounded-full border border-slate-300 shadow-sm" style="background-color:#0f172a"></div>
                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter">Siyah</span>
            </div>
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*10.000 mAh
*Kablosuz Şarj: 15W
*Magsafe
*Hızlı Şarj
*Standlı
*Dijital Led Ekran
*Led Işıklı
*Type C Giriş: 5V~3A/22.5W
*Type C - USB Çıkış: 5V~3A/22.5W
*Kablo Type C - Lightning Çıkış: 5V~3A/22.5W
*2 Yıl Garanti
*Baskı: Lazer</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    $ 34,00
                </span>
                
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart('59')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote('KÜÇÜKLER 10.000 MAH SİYAH MAGSAFE  ve  WIRELESS POWERBANK', '34', 'uploads/products/images/259301-main.jpg', 'kucukler-10-000-mah-siyah-magsafe---wireless-powerbank', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>
            </div>
            
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tighter self-start converted-price" data-usd-price="34">Hesaplanıyor...</span>
        </div>
    </a>
    <a href="urun-armoni-siyah-akilli-kol-saati" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/257501-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="ARMONİ SİYAH AKILLI KOL SAATİ">ARMONİ SİYAH AKILLI KOL SAATİ</h4>
            
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*1.73 inch Amoled Ekran
*466 x 466 Ekran Çözünürlüğü
*Adım sayar
*Kalp atış hızı ölçümü
*Uyku takibi
*Kan oksijen seviyesi ölçümü
*Stres seviyesi ölçümü
*Spor modları
*Kalori harcama takibi
*Müzik kontrolü / depolama
*Hava durumu bilgisi
*Takvim  ve  hatırlatıcı
*Sesli asistan
*Android ve IOS uyumlu
*Baskı: Serigrafi </p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    <span class="text-sm">STOK SORUN</span>
                </span>
                
                <button class="flex items-center gap-2 bg-amber-600 text-white px-3 py-1.5 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-amber-700 font-bold text-[12px]" onclick="event.preventDefault(); askStock('ARMONİ SİYAH AKILLI KOL SAATİ')" title="Stok Sorun">
                    <span>Stok Sorun</span>
                    <span class="material-symbols-outlined text-[16px] notranslate" data-icon="contact_support" translate="no">contact_support</span>
                </button>
            </div>
            
        </div>
    </a>
    <a href="urun-alaca-beyaz-bluetooth-kulaklik" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="uploads/products/images/247102-main.jpg"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="ALACA BEYAZ BLUETOOTH KULAKLIK">ALACA BEYAZ BLUETOOTH KULAKLIK</h4>
            
            <div class="flex items-center gap-1.5 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                <div class="w-2.5 h-2.5 rounded-full border border-slate-300 shadow-sm" style="background-color:#ffffff"></div>
                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter">Beyaz</span>
            </div>
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">*Çalışma Aralığı 10 ~ Metre
*Şarj Kullanım Süresi 40 Saat
*Şarj Süresi 1.5 Saat
*Dokunmatik Komut İşlemi
*Ana ve ikincil kulak değiştirme
*Şarj Kutusu Kapasitesi 200 mAh
*Kulaklık Kapasitesi 25 mAh
*2 Yıl Garanti
*Baskı: UV, Serigrafi, Tampon</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    $ 15,00
                </span>
                
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart('80')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote('ALACA BEYAZ BLUETOOTH KULAKLIK', '15', 'uploads/products/images/247102-main.jpg', 'alaca-beyaz-bluetooth-kulaklik', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>
            </div>
            
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tighter self-start converted-price" data-usd-price="15">Hesaplanıyor...</span>
        </div>
    </a><!-- /HOME_PRODUCTS -->
        </div>
      </section>

      <!-- Özellikler Bölümü (Neden YNTech?) -->
      <section class="mb-12 bg-slate-950 rounded-[3rem] p-12 md:p-20 shadow-2xl relative overflow-hidden">
        <div class="absolute inset-0 bg-[radial-gradient(circle_at_top_right,rgba(0,100,146,0.1),transparent)]"></div>
        <div class="relative z-10 text-center max-w-4xl mx-auto mb-16">
          <h2 class="text-3xl md:text-5xl font-black text-white mb-6 tracking-tighter">Teknoloji Tutkunları Neden
            YNTech'i Seçiyor?</h2>
          <p class="text-slate-400 text-lg font-medium leading-relaxed">
            Dijital yolculuğunuza güç katmak için son teknoloji mühendisliği insan odaklı tasarımla buluşturuyoruz.
          </p>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 relative z-10">
          <!-- Yüksek Kalite -->
          <div class="bg-white/5 border border-white/10 p-8 rounded-[2rem] hover:bg-white/10 transition-all group">
            <div
              class="w-12 h-12 rounded-2xl bg-sky-500/20 flex items-center justify-center text-sky-400 mb-6 group-hover:scale-110 transition-transform">
              <span class="material-symbols-outlined text-3xl notranslate" translate="no">verified</span>
            </div>
            <h3 class="text-xl font-black text-white mb-3">Yüksek Kalite</h3>
            <p class="text-slate-500 text-sm leading-relaxed">Her üründe askeri düzeyde malzeme kalitesi ve titiz test
              süreci.</p>
          </div>

          <!-- Hızlı Şarj -->
          <div class="bg-white/5 border border-white/10 p-8 rounded-[2rem] hover:bg-white/10 transition-all group">
            <div
              class="w-12 h-12 rounded-2xl bg-orange-500/20 flex items-center justify-center text-orange-400 mb-6 group-hover:scale-110 transition-transform">
              <span class="material-symbols-outlined text-3xl notranslate" translate="no">bolt</span>
            </div>
            <h3 class="text-xl font-black text-white mb-3">Hızlı Şarj</h3>
            <p class="text-slate-500 text-sm leading-relaxed">Güvenlikten ödün vermeden en yüksek hızları sunan tescilli
              teknoloji.</p>
          </div>

          <!-- Güvenilir -->
          <div class="bg-white/5 border border-white/10 p-8 rounded-[2rem] hover:bg-white/10 transition-all group">
            <div
              class="w-12 h-12 rounded-2xl bg-blue-500/20 flex items-center justify-center text-blue-400 mb-6 group-hover:scale-110 transition-transform">
              <span class="material-symbols-outlined text-3xl notranslate" translate="no">shield</span>
            </div>
            <h3 class="text-xl font-black text-white mb-3">Güvenilir</h3>
            <p class="text-slate-500 text-sm leading-relaxed">Kapsamlı garanti standartları ve 7/24 teknik destek hattı.
            </p>
          </div>

          <!-- Modern Tasarım -->
          <div class="bg-white/5 border border-white/10 p-8 rounded-[2rem] hover:bg-white/10 transition-all group">
            <div
              class="w-12 h-12 rounded-2xl bg-yellow-500/20 flex items-center justify-center text-yellow-400 mb-6 group-hover:scale-110 transition-transform">
              <span class="material-symbols-outlined text-3xl notranslate" translate="no">architecture</span>
            </div>
            <h3 class="text-xl font-black text-white mb-3">Modern Tasarım</h3>
            <p class="text-slate-500 text-sm leading-relaxed">Premium cihazlarınızı kusursuz tamamlayan estetik hatlar.
            </p>
          </div>
        </div>
      </section>

    </div>
  </main>

  <!-- Footer -->
  <?php require_once "includes/footer.php"; ?>

  <!-- Scripts -->
  <?php require_once "includes/footer_scripts.php"; ?>

  <!-- Swiper JS -->
  <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
  <script>
    const swiper = new Swiper('.mainSwiper', {
      loop: true,
      autoplay: { delay: 5000, disableOnInteraction: false },
      pagination: { el: '.swiper-pagination', clickable: true },
      navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
    });
  </script>

  <!-- Hidden Footer Markers for Generator -->
  <div style="display:none">
    <!--FOOTER_WEB-->#<!--/FOOTER_WEB-->
    <!--FOOTER_EMAIL-->#<!--/FOOTER_EMAIL-->
    <!--FOOTER_SHARE-->#<!--/FOOTER_SHARE-->
  </div>
</body>

</html>
