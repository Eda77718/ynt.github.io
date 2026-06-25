<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
require_once __DIR__ . "/../../core/config.php";
if (php_sapi_name() !== 'cli' && (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true)) {
    die("Yetkisiz erişim.");
}

$base_path = ROOT_PATH;
$source_file = $base_path . "/kategoriler.php";


// 1. Ürün Verilerini Çek
$categories = [];
$all_products = [];
$cat_query = "SELECT * FROM categories";
$cat_res = $conn->query($cat_query);

while ($cat_row = $cat_res->fetch_assoc()) {
    $cat_id = $cat_row['id'];
    $slug = $cat_row['url_slug'];
    $cat_link = 'kategori-' . $slug;
    
    $categories[$slug] = [
        "id" => $cat_id,
        "title" => $cat_row['title'],
        "icon" => $cat_row['icon'],
        "img" => $cat_row['img'],
        "url" => $cat_link,
        "products" => []
    ];
    
    $prod_query = "SELECT * FROM products WHERE category_id = $cat_id AND is_active = 1";
    $prod_res = $conn->query($prod_query);
    while ($prod_row = $prod_res->fetch_assoc()) {
        $pid = $prod_row['id'];
        
        // Fetch gallery images
        $img_res = $conn->query("SELECT image_path FROM product_images WHERE product_id = $pid ORDER BY sort_order ASC, id ASC");
        $prod_row['gallery'] = [];
        while ($img_row = $img_res->fetch_assoc()) {
            $prod_row['gallery'][] = $img_row['image_path'];
        }

        
        $categories[$slug]["products"][] = $prod_row;
        $all_products[] = $prod_row;
    }
}

// Global Sorting: First added products first (ASC)
usort($all_products, function($a, $b) {
    return (int)$a['id'] - (int)$b['id'];
});

// 2. Şablonu Yükle ve Global JS Verisini Hazırla
$raw_content = file_get_contents($source_file);

$js_data = '
  <script>
    async function getUsdRate() {
        try {
            const r = await fetch("ajax/handler.php?action=get_currency");
            const d = await r.json();
            if (d.success) return parseFloat(d.data.rate);
        } catch (e) {}
        return 34.50;
    }

    async function syncPriceConversion() {
      try {
        const rate = await getUsdRate();
        document.querySelectorAll(".usd-rate-display").forEach(el => {
            el.textContent = "₺" + rate.toLocaleString("tr-TR", {minimumFractionDigits: 2, maximumFractionDigits: 2});
        });
        const rateText = document.getElementById("current-usd-rate-text");
        if (rateText) {
            rateText.textContent = "1 USD = ₺ " + rate.toLocaleString("tr-TR", {minimumFractionDigits: 4, maximumFractionDigits: 4});
        }
        document.querySelectorAll(".converted-price").forEach(el => {
            const usd = parseFloat(el.getAttribute("data-usd-price"));
            if (!isNaN(usd)) {
                el.textContent = "TL Karşılığı: ₺" + (usd * rate).toLocaleString("tr-TR", {minimumFractionDigits: 2, maximumFractionDigits: 2});
            }
        });
      } catch(e) {}
    }
    document.addEventListener("DOMContentLoaded", syncPriceConversion);

    // Global site search data
    window.siteProducts = ' . json_encode($all_products, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) . ';
  </script>
</body>';

$content_with_js = preg_replace('/<\/body>/', $js_data, $raw_content);

// 3. Sidebar ve Footer Kategorilerini Hazırla
$kategori_data = [];
$sidebar_html = '<div class="space-y-2">';
foreach ($categories as $slug => $data) {
    $kategori_data[] = [
        "title" => $data["title"],
        "icon" => $data["icon"],
        "img" => $data["img"],
        "url" => $data["url"]
    ];
    
    $sidebar_html .= '
    <a href="'.$data["url"].'" class="flex items-center justify-between p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 hover:border-primary/50 hover:shadow-md transition-all group">
        <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-colors notranslate" translate="no">'.$data["icon"].'</span>
            <span class="font-bold text-sm text-slate-700 dark:text-slate-300 group-hover:text-slate-900 dark:group-hover:text-white transition-colors">'.$data["title"].'</span>
        </div>
        <span class="material-symbols-outlined text-slate-300 group-hover:translate-x-1 transition-transform text-sm notranslate" translate="no">chevron_right</span>
    </a>';
}
$sidebar_html .= '</div>';

$footer_cats_html = "";
foreach ($kategori_data as $cat) {
    $footer_cats_html .= '<li><a class="text-slate-500 dark:text-slate-400 hover:text-sky-500 hover:translate-x-1 transition-all inline-block text-sm" href="'.$cat["url"].'">'.$cat["title"].'</a></li>'."\n";
}

$content = preg_replace('/<!--FOOTER_CATS-->(.*?)<!--\/FOOTER_CATS-->/s', '<!--FOOTER_CATS-->'."\n".$footer_cats_html.'<!--/FOOTER_CATS-->', $content_with_js);

// 4. index.php Oluştur
$template_path = $base_path . "/code.html";
if (!file_exists($template_path)) {
    $template_path = $base_path . "/index.php";
}
$home_content = file_get_contents($template_path);

// Slider Getir
$main_slides_html = "";
$slide_res = $conn->query("SELECT * FROM slider_items WHERE slider_type = 'main' AND is_active = 1 ORDER BY sort_order ASC");
if($slide_res && $slide_res->num_rows > 0) {
    $main_slides_html .= '<div class="swiper mainSwiper absolute inset-0"><div class="swiper-wrapper h-full">';
    while($s = $slide_res->fetch_assoc()) {
        $badge = !empty($s['badge_text']) ? '<span class="inline-block px-4 py-1.5 rounded-full '.($s['badge_class'] ?: 'bg-primary/30 text-white').' text-[10px] font-black tracking-widest uppercase mb-4 backdrop-blur-md border border-white/20 self-start">'.$s['badge_text'].'</span>' : '';
        
        $btn = "";
        if(!empty($s['button_text'])) {
            $btn_url = !empty($s['button_link']) ? $s['button_link'] : 'kategoriler.php';
            $btn = '<div class="flex items-center gap-4"><a href="'.$btn_url.'" class="bg-primary hover:bg-sky-600 text-white px-10 py-4 rounded-2xl font-black text-sm shadow-2xl shadow-primary/40 hover:scale-105 transition-all">'.$s['button_text'].'</a></div>';
        }
        
        $main_slides_html .= '
            <div class="swiper-slide h-full relative bg-slate-950 overflow-hidden">
              <img src="'.$s['image_path'].'" class="absolute inset-0 w-full h-full object-cover opacity-60">
              <div class="absolute inset-0 bg-gradient-to-r from-slate-950 via-slate-950/20 to-transparent text-white flex flex-col justify-center px-12 md:px-20 max-w-5xl">
                <div>'. $badge .'</div>
                <h2 class="text-4xl md:text-7xl font-black leading-[0.95] tracking-tighter mb-4 drop-shadow-2xl">'.$s['title'].'</h2>
                <p class="text-lg text-slate-300 font-medium mb-8 line-clamp-2 max-w-xl border-l-2 border-primary/40 pl-6 leading-relaxed">'.$s['subtitle'].'</p>
                '. $btn .'
              </div>
            </div>';
    }
    $main_slides_html .= '</div><div class="swiper-pagination"></div><div class="swiper-button-next !text-white !after:text-xl hidden md:flex"></div><div class="swiper-button-prev !text-white !after:text-xl hidden md:flex"></div></div>';
}
$home_content = preg_replace('/<!--\s*MAIN_SLIDER\s*-->/', $main_slides_html, $home_content);

// Side Sliders (İkili / Kampanya) Getir
$side_slides_html = "";
$side_res = $conn->query("SELECT * FROM slider_items WHERE slider_type = 'side' AND is_active = 1 ORDER BY sort_order ASC LIMIT 3");
$side_count = ($side_res) ? $side_res->num_rows : 0;

if($side_count > 0) {
    // Grid yapısını öğe sayısına göre ayarla
    $grid_cols = ($side_count == 1) ? "md:grid-cols-1" : (($side_count == 2) ? "md:grid-cols-2" : "md:grid-cols-2 lg:grid-cols-3");
    
    while($s = $side_res->fetch_assoc()) {
        $badge = !empty($s['badge_text']) ? '<span class="inline-block px-3 py-1 rounded-full '.($s['badge_class'] ?: 'bg-white/10 text-white').' text-[9px] font-black tracking-widest uppercase mb-3 backdrop-blur-md border border-white/10 self-start">'.$s['badge_text'].'</span>' : '';
        
        $btn = "";
        if(!empty($s['button_text'])) {
            $btn = '<div class="mt-auto"><div class="inline-flex items-center gap-2 text-white font-black text-[11px] uppercase tracking-widest group/btn border-b border-primary/50 pb-1 hover:border-primary transition-all">'.$s['button_text'].' <span class="material-symbols-outlined text-sm group-hover/btn:translate-x-1 transition-transform">arrow_forward</span></div></div>';
        }
        
        $side_link = !empty($s['button_link']) ? $s['button_link'] : 'kategoriler.php';

        $side_slides_html .= '
            <a href="'.$side_link.'" class="relative overflow-hidden rounded-[2.5rem] shadow-2xl border border-white/5 group bg-slate-900 min-h-[300px] flex flex-col">
                <img src="'.$s['image_path'].'" class="absolute inset-0 w-full h-full object-cover opacity-40 group-hover:scale-110 transition-transform duration-1000">
                <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/40 to-transparent p-10 flex flex-col justify-end transition-all duration-500 group-hover:pb-12">
                    '.$badge.'
                    <h3 class="text-2xl font-black text-white leading-[1.1] mb-2 tracking-tight">'.$s['title'].'</h3>
                    <p class="text-slate-400 text-xs font-bold uppercase tracking-wider mb-4 opacity-0 group-hover:opacity-100 transition-opacity">'.$s['subtitle'].'</p>
                    '.$btn.'
                </div>
            </a>';
    }
    
    // Grid sarmalayıcısını güncelle
    $home_content = preg_replace('/<section class="mb-16 grid grid-cols-1 md:grid-cols-2 gap-6">/', '<section class="mb-16 grid grid-cols-1 '.$grid_cols.' gap-6">', $home_content);
    $home_content = preg_replace('/<!--\s*SIDE_SLIDERS\s*-->/', $side_slides_html, $home_content);
    // Wrapper'ları kaldır ama içeriği tut
    $home_content = preg_replace('/<!--\s*SIDE_SLIDERS_WRAPPER_START\s*-->/', '', $home_content);
    $home_content = preg_replace('/<!--\s*SIDE_SLIDERS_WRAPPER_END\s*-->/', '', $home_content);
} else {
    // Bölümü tamamen uçur
    $home_content = preg_replace('/<!--\s*SIDE_SLIDERS_WRAPPER_START\s*-->.*?<!--\s*SIDE_SLIDERS_WRAPPER_END\s*-->/s', '', $home_content);
}


$home_categories_html = "";
foreach ($kategori_data as $cat) {
    $home_categories_html .= '
    <a href="'.$cat["url"].'" class="relative overflow-hidden rounded-3xl aspect-[4/5] group shadow-lg border border-slate-200 dark:border-slate-800">
      <img src="'.$cat["img"].'" alt="'.$cat["title"].'" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out"/>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
      <div class="absolute inset-0 p-5 flex flex-col justify-end transform group-hover:-translate-y-2 transition-transform duration-500">
        <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white mb-4 ring-1 ring-white/30 shrink-0">
          <span class="material-symbols-outlined text-xl notranslate flex items-center justify-center" style="width: 24px; height: 24px; line-height: 1;" translate="no">'.$cat["icon"].'</span>
        </div>
        <div class="h-[4.5rem] flex items-start overflow-hidden">
          <span class="font-bold text-white text-lg tracking-tight leading-tight">'.str_replace(' ', '<br>', $cat["title"]).'</span>
        </div>
      </div>
    </a>';
}


// Featured products for home page: Mixed from all categories
$featured_products = [];
$cat_iterators = [];
foreach($categories as $slug => $c_data) {
    if(!empty($c_data['products'])) {
        $cat_iterators[$slug] = 0;
    }
}

$c_slugs = array_keys($cat_iterators);
$c_count = count($c_slugs);
if ($c_count > 0) {
    while(count($featured_products) < 12) {
        $added_this_round = 0;
        foreach($c_slugs as $slug) {
            $idx = $cat_iterators[$slug];
            if(isset($categories[$slug]['products'][$idx])) {
                $featured_products[] = $categories[$slug]['products'][$idx];
                $cat_iterators[$slug]++;
                $added_this_round++;
            }
            if(count($featured_products) >= 12) break;
        }
        if($added_this_round === 0) break; // No more products left in any category
    }
}

// Fetch footer settings for index.php
$footer_settings = [];
$fs_res = $conn->query("SELECT * FROM site_settings WHERE setting_key LIKE 'footer_%'");
if($fs_res) {
    while($fsr = $fs_res->fetch_assoc()){
        $footer_settings[$fsr['setting_key']] = $fsr['setting_value'];
    }
}

$f_brand = $footer_settings['footer_brand'] ?? 'YNTech';
$f_copy  = $footer_settings['footer_copy'] ?? '© ' . date('Y') . ' YNTech. Günlük Yaşam İçin Yenilikçi Teknoloji. Tüm hakları saklıdır.';
$f_web   = $footer_settings['footer_social_web'] ?? '#';
$f_email = $footer_settings['footer_social_email'] ?? '#';
$f_share = $footer_settings['footer_social_share'] ?? '#';

$content = preg_replace('/<!--FOOTER_BRAND-->(.*?)<!--\/FOOTER_BRAND-->/s', '<!--FOOTER_BRAND-->'.$f_brand.'<!--/FOOTER_BRAND-->', $content);
$content = preg_replace('/<!--FOOTER_COPY-->(.*?)<!--\/FOOTER_COPY-->/s', '<!--FOOTER_COPY-->'.$f_copy.'<!--/FOOTER_COPY-->', $content);
$content = preg_replace('/<!--FOOTER_WEB-->(.*?)<!--\/FOOTER_WEB-->/s', '<!--FOOTER_WEB-->'.$f_web.'<!--/FOOTER_WEB-->', $content);
$content = preg_replace('/<!--FOOTER_EMAIL-->(.*?)<!--\/FOOTER_EMAIL-->/s', '<!--FOOTER_EMAIL-->'.$f_email.'<!--/FOOTER_EMAIL-->', $content);
$content = preg_replace('/<!--FOOTER_SHARE-->(.*?)<!--\/FOOTER_SHARE-->/s', '<!--FOOTER_SHARE-->'.$f_share.'<!--/FOOTER_SHARE-->', $content);

$home_products_html = "";
foreach ($featured_products as $prod) {
    $is_q = ($prod["is_quote_only"] == 1 || empty(trim($prod["price"])) || trim($prod["price"]) == "0" || trim($prod["price"]) == "0.00");
    $is_out_of_stock = ((int)($prod['stock_total'] ?? 0) <= 0 || ($prod['is_out_of_stock'] ?? 0) == 1);
    
    $is_q_str = $is_q ? 'true' : 'false';
    $is_oos_str = $is_out_of_stock ? 'true' : 'false';
    
    // Price parsing for generator
    $price_raw_gen = 0;
    if (!$is_q && !$is_out_of_stock) {
        $p_clean = preg_replace("/[^0-9,.]/", "", $prod["price"]);
        if (preg_match("/[.,](\d{1,2})$/", $p_clean, $m)) {
            $sep = $p_clean[strlen($p_clean)-strlen($m[0])];
            $price_raw_gen = ($sep == ".") ? (float)str_replace(",", "", $p_clean) : (float)str_replace([".", ","], ["", "."], $p_clean);
        } else {
            // Eğer ayırıcı yoksa veya tam sayıysa
            $price_raw_gen = (float)str_replace([".", ","], ["", ""], $p_clean);
        }
    }

    // Fiyat gösterim metni (Statik)
    $price_display_html = "";
    if ($is_out_of_stock) {
        $price_display_html = '<span class="text-sm">STOK SORUN</span>';
    } elseif ($is_q) {
        $price_display_html = '<span class="text-sm">TEKLİF ALIN</span>';
    } else {
        $formatted_gen = formatPrice($price_raw_gen);
        $price_display_html = ($prod["currency"] == "USD" ? "$ " : "") . $formatted_gen . ($prod["currency"] != "USD" ? " ₺" : "");
    }

    $home_products_html .= '
    <a href="urun-'.$prod["url_slug"].'" class="group bg-surface-container-lowest rounded-3xl p-4 border border-outline-variant hover:shadow-xl transition-all cursor-pointer hover:border-primary/50">
        <div class="relative aspect-square rounded-2xl overflow-hidden bg-surface-container mb-4">
            <img alt="" loading="lazy" decoding="async" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" src="'.$prod["img"].'"/>
            <span class="absolute top-3 left-3 bg-secondary-container text-on-secondary-container text-[10px] font-bold px-2 py-1 rounded-full shadow-lg">YENİ</span>
        </div>
        <div class="flex items-center justify-between mb-2 gap-2">
            <h4 class="font-bold text-base leading-tight group-hover:text-primary transition-colors line-clamp-2 min-h-[2.5rem] overflow-hidden" title="'.htmlspecialchars($prod["name"]).'">'.$prod["name"].'</h4>
            '.(($prod["color"] != "Yok" && $prod["color"] != "Standart" && !empty($prod["color"])) ? '
            <div class="flex items-center gap-1.5 px-2 py-1 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                '.(($hex = getColorHex($prod["color"])) ? '<div class="w-2.5 h-2.5 rounded-full border border-slate-300 shadow-sm" style="background-color:'.$hex.'"></div>' : '').'
                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter">'.$prod["color"].'</span>
            </div>' : '').'
        </div>

        <p class="text-on-surface-variant text-sm line-clamp-1 mb-4">'.htmlspecialchars($prod["description"]).'</p>
           <div class="flex flex-col border-t border-outline-variant/30 pt-3">
            <div class="flex items-center justify-between mb-1">
                <span class="text-2xl font-black text-primary">
                    '.$price_display_html.'
                </span>
                '.($is_out_of_stock ? '
                <button class="flex items-center gap-2 bg-amber-600 text-white px-3 py-1.5 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-amber-700 font-bold text-[12px]" onclick="event.preventDefault(); askStock(\''.addslashes($prod["name"]).'\')" title="Stok Sorun">
                    <span>Stok Sorun</span>
                    <span class="material-symbols-outlined text-[16px] notranslate" data-icon="contact_support" translate="no">contact_support</span>
                </button>' : ($is_q ? '
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote(\''.addslashes($prod["name"]).'\', \'Teklif Alınacak\', \''.$prod["img"].'\', \''.$prod["url_slug"].'\', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>' : '
                <?php if ($isLoggedIn): ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToCart(\''.$prod["id"].'\')" title="Satın Al">
                    <span>Satın Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" translate="no">shopping_cart</span>
                </button>
                <?php else: ?>
                <button class="flex items-center gap-2 bg-primary text-white px-4 py-2 rounded-xl active:scale-95 transition-all shadow-lg hover:bg-sky-600 font-bold text-sm" onclick="event.preventDefault(); addToQuote(\''.addslashes($prod["name"]).'\', \''.$prod["price"].'\', \''.$prod["img"].'\', \''.$prod["url_slug"].'\', false)" title="Teklif Al">
                    <span>Teklif Al</span>
                    <span class="material-symbols-outlined text-[18px] notranslate" data-icon="request_quote" translate="no">request_quote</span>
                </button>
                <?php endif; ?>')).'
            </div>
            '.((!$is_q && !$is_out_of_stock && $prod["currency"] == "USD") ? '
            <span class="text-[10px] font-bold text-emerald-600 uppercase tracking-tighter self-start converted-price" data-usd-price="'.$price_raw_gen.'">Hesaplanıyor...</span>' : '').'
        </div>
    </a>';
}

// Apply home content changes below
$categories_slider_html = '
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
        ' . $home_categories_html . '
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
        const s = document.getElementById(\'cat-slider\');
        const next = document.getElementById(\'cat-next-btn\');
        const prev = document.getElementById(\'cat-prev-btn\');
        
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
                s.style.scrollBehavior = \'auto\';
                s.scrollLeft = itemWidth;
                s.style.scrollBehavior = \'smooth\';
                setTimeout(() => isScrolling = false, 50);
            } else if (s.scrollLeft >= s.scrollWidth - s.clientWidth) {
                isScrolling = true;
                s.style.scrollBehavior = \'auto\';
                s.scrollLeft = s.scrollWidth - s.clientWidth - itemWidth;
                s.style.scrollBehavior = \'smooth\';
                setTimeout(() => isScrolling = false, 50);
            }
        };

        s.addEventListener(\'scroll\', handleScroll);

        const scrollSync = (dir) => {
            const amount = s.clientWidth * 0.8;
            s.scrollBy({ left: dir === \'left\' ? -amount : amount, behavior: \'smooth\' });
        };

        next.onclick = () => scrollSync(\'right\');
        prev.onclick = () => scrollSync(\'left\');
    })();
</script>
';

// Wrap items in min-width divs for the slider to work
$wrapped_items = "";
foreach ($kategori_data as $cat) {
    $wrapped_items .= '<div class="cat-item snap-start shrink-0">' . '
    <a href="'.$cat["url"].'" class="relative block overflow-hidden rounded-3xl aspect-[4/5] group shadow-lg border border-slate-200 dark:border-slate-800 h-full">
      <img src="'.$cat["img"].'" alt="'.$cat["title"].'" class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out"/>
      <div class="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/20 to-transparent"></div>
      <div class="absolute inset-0 p-5 flex flex-col justify-end transform group-hover:-translate-y-2 transition-transform duration-500">
        <div class="w-10 h-10 rounded-full bg-white/20 backdrop-blur-md flex items-center justify-center text-white mb-4 ring-1 ring-white/30 shrink-0">
          <span class="material-symbols-outlined text-xl notranslate flex items-center justify-center" style="width: 24px; height: 24px; line-height: 1;" translate="no">'.$cat["icon"].'</span>
        </div>
        <div class="flex items-start overflow-hidden">
          <span class="font-bold text-white text-lg tracking-tight leading-tight whitespace-normal">'.str_replace(' ', '<br>', $cat["title"]).'</span>
        </div>
      </div>
    </a></div>';
}

$final_slider_html = str_replace($home_categories_html, $wrapped_items, $categories_slider_html);

$home_content = preg_replace('/<div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-7 gap-4">\s*<!-- HOME_CATEGORIES -->(.*?)<!-- \/HOME_CATEGORIES -->\s*<\/div>/s', '<!-- HOME_CATEGORIES -->'."\n".$final_slider_html.'<!-- /HOME_CATEGORIES -->', $home_content);
$home_content = preg_replace('/<!-- HOME_PRODUCTS -->(.*?)<!-- \/HOME_PRODUCTS -->/s', '<!-- HOME_PRODUCTS -->'.$home_products_html.'<!-- /HOME_PRODUCTS -->', $home_content);

$button_html = '
    <div class="mt-16 text-center">
        <a href="kategoriler" class="inline-flex items-center gap-3 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-10 py-5 rounded-[2.5rem] font-black text-slate-800 dark:text-white hover:border-primary hover:shadow-2xl hover:-translate-y-1 transition-all group shadow-sm">
            TÜM YENİLİKLERİ GÖR 
            <span class="material-symbols-outlined text-primary group-hover:translate-x-1 transition-transform notranslate" translate="no">arrow_forward</span>
        </a>
    </div>';
$home_content = str_replace('<!-- /HOME_PRODUCTS -->'."\n".'      </div>', '<!-- /HOME_PRODUCTS -->'."\n".'      </div>' . $button_html, $home_content);

file_put_contents($base_path . "/index.php", $home_content);
echo "index.php generated successfully!\n";

// Update Sync Version for Auto Reload
file_put_contents(ROOT_PATH . "/core/sync_version.json", json_encode(["version" => time()]));

echo "Site data sync completed successfully!\n";
?>
