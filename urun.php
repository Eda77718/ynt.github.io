<?php
require_once "core/config.php";

$slug = $_GET['slug'] ?? '';
if (empty($slug)) {
    header('Location: ./');
    exit;
}

// Ürünü çek
$stmt = $conn->prepare("
    SELECT p.*, c.title as cat_title, c.url_slug as cat_slug 
    FROM products p 
    JOIN categories c ON p.category_id = c.id 
    WHERE p.url_slug = ? AND p.is_active = 1 LIMIT 1
");
$stmt->bind_param("s", $slug);
$stmt->execute();
$prod = $stmt->get_result()->fetch_assoc();

if (!$prod) {
    header('HTTP/1.0 404 Not Found');
    header('Location: ./');
    exit;
}

// Galeri
$stmt_img = $conn->prepare("SELECT image_path FROM product_images WHERE product_id = ? ORDER BY sort_order ASC, id ASC");
$stmt_img->bind_param("i", $prod['id']);
$stmt_img->execute();
$img_res = $stmt_img->get_result();
$gallery = [];
while ($img_row = $img_res->fetch_assoc()) $gallery[] = $img_row['image_path'];
if (empty($gallery) && !empty($prod['img'])) $gallery[] = $prod['img'];
if (empty($gallery)) $gallery[] = 'assets/img/no-image.png';

// Varyantlar (Kod Grup)
$group_variants = [];
if (!empty($prod['group_code'])) {
    $stmt2 = $conn->prepare("SELECT * FROM products WHERE group_code = ? AND id != ? AND is_active = 1");
    $stmt2->bind_param("si", $prod['group_code'], $prod['id']);
    $stmt2->execute();
    $res = $stmt2->get_result();
    while ($v = $res->fetch_assoc()) $group_variants[] = $v;
}

// Kur Bilgisi (YENİ SİSTEM)
$usd_rate = getUsdRate($conn);

// Price & Stock Logic
$is_quote_mode = ($prod['is_quote_only'] == 1 || empty(trim($prod['price'])) || trim($prod['price']) == '0');
$is_out_of_stock = ((int)($prod['stock_total'] ?? 0) <= 0);
$currency_sym = ($prod['currency'] == 'USD') ? '$' : '₺';
$price_raw = parsePrice($prod['price']);

// SEO Settings
$page_title = htmlspecialchars($prod['name']) . " | " . htmlspecialchars($prod['cat_title']) . " | YNTech";
$clean_desc = strip_tags($prod['description']);
$meta_desc = !empty($prod['meta_description']) ? $prod['meta_description'] : (mb_substr($clean_desc, 0, 160) . (mb_strlen($clean_desc) > 160 ? '...' : ''));
$meta_keys = !empty($prod['meta_keywords']) ? $prod['meta_keywords'] : (htmlspecialchars($prod['name']) . ", " . htmlspecialchars($prod['cat_title']) . ", teknoloji ürünleri, kurumsal hediyeler, YNTech");

require_once "includes/head.php";
?>
<body class="bg-slate-50 dark:bg-slate-950">
    <?php require_once "navbar.php"; ?>

    <main class="py-24">
        <div class="max-w-7xl mx-auto px-6">
            <!-- Breadcrumb -->
            <nav class="flex items-center gap-2 text-xs font-bold text-slate-400 mb-8 overflow-x-auto whitespace-nowrap scrollbar-none">
                <a href="./">Anasayfa</a>
                <span class="material-symbols-outlined text-sm">chevron_right</span>
                <a href="kategori-<?= $prod['cat_slug'] ?>"><?= htmlspecialchars($prod['cat_title']) ?></a>
                <span class="material-symbols-outlined text-sm">chevron_right</span>
                <span class="text-slate-900 dark:text-white"><?= htmlspecialchars($prod['name']) ?></span>
            </nav>

            <div class="flex flex-col lg:flex-row gap-8">
                <!-- Sol: Galeri -->
                <div class="w-full lg:w-1/2">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-4 rounded-xl shadow-sm">
                        <!-- Ana Resim Container -->
                        <div class="relative group/gallery aspect-square overflow-hidden rounded-lg bg-slate-50 dark:bg-slate-950">
                            <div id="gallery-slider" class="flex transition-transform duration-500 ease-in-out h-full w-full">
                                <?php foreach($gallery as $idx => $gimg): ?>
                                    <div class="w-full h-full shrink-0 flex-none">
                                        <a href="<?= $gimg ?>" data-fancybox="gallery" class="block w-full h-full">
                                            <img src="<?= $gimg ?>" <?= ($idx === 0) ? 'id="main-product-img"' : '' ?> class="w-full h-full object-contain">
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            
                            <!-- Oklar -->
                            <?php if(count($gallery) > 1): ?>
                            <button onclick="navigateGallery(-1)" class="absolute left-4 top-1/2 -translate-y-1/2 w-10 h-10 bg-white/80 dark:bg-slate-900/80 backdrop-blur-md rounded-full flex items-center justify-center shadow-lg border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white opacity-0 group-hover/gallery:opacity-100 transition-all hover:bg-sky-600 hover:text-white z-10">
                                <span class="material-symbols-outlined notranslate">chevron_left</span>
                            </button>
                            <button onclick="navigateGallery(1)" class="absolute right-4 top-1/2 -translate-y-1/2 w-10 h-10 bg-white/80 dark:bg-slate-900/80 backdrop-blur-md rounded-full flex items-center justify-center shadow-lg border border-slate-200 dark:border-slate-800 text-slate-800 dark:text-white opacity-0 group-hover/gallery:opacity-100 transition-all hover:bg-sky-600 hover:text-white z-10">
                                <span class="material-symbols-outlined notranslate">chevron_right</span>
                            </button>
                            <?php endif; ?>
                        </div>

                        <!-- Thumbnails -->
                        <div class="flex flex-wrap gap-3 mt-4" <?= (count($gallery) <= 1) ? 'style="display:none;"' : '' ?>>
                            <?php foreach ($gallery as $idx => $gimg): ?>
                                <button onclick="setGalleryImage(<?= $idx ?>)" id="thumb-<?= $idx ?>" class="thumb-btn w-16 h-16 rounded border-2 <?= ($idx==0)?'border-sky-600':'border-slate-200' ?> hover:border-sky-600 overflow-hidden transition-all">
                                    <img src="<?= $gimg ?>" class="w-full h-full object-cover">
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Sağ: Bilgiler -->
                <div class="w-full lg:w-1/2">
                    <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-8 rounded-xl shadow-sm">
                        <h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-4"><?= htmlspecialchars($prod['name']) ?></h1>
                        
                        <div class="flex flex-col mb-8 pb-8 border-b border-slate-100 dark:border-slate-800">
                            <?php if ($is_out_of_stock): ?>
                                <span class="text-3xl font-bold text-amber-600 uppercase">Stok Sorunuz</span>
                            <?php elseif ($is_quote_mode): ?>
                                <span class="text-3xl font-bold text-slate-400 uppercase tracking-tight">Fiyat Sorunuz</span>
                            <?php else: ?>
                                <div class="flex items-end gap-3">
                                    <span class="text-3xl font-bold text-sky-600">
                                        <?= ($currency_sym === '$' ? '$ ' : '') . formatPrice($price_raw) . ($currency_sym === '₺' ? ' ₺' : '') ?>
                                    </span>
                                    <span class="text-xs font-bold text-slate-400 mb-1">+ KDV</span>
                                </div>
                                <?php if($currency_sym === '$'): ?>
                                    <p class="text-sm font-bold text-emerald-600 mt-1 uppercase tracking-tighter" data-usd-price="<?= number_format($price_raw, 2, '.', '') ?>" id="converted-price-display">≈ ₺ <?= formatPrice($price_raw * $usd_rate) ?></p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>

                        <div class="grid grid-cols-2 gap-4 mb-8">
                            <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-lg">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Ürün Kodu</p>
                                <p class="font-bold text-sm uppercase"><?= htmlspecialchars($prod['sku']) ?></p>
                            </div>
                            <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-lg">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Kod Grup</p>
                                <p class="font-bold text-sm uppercase"><?= htmlspecialchars($prod['group_code']) ?></p>
                            </div>
                            <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-lg">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Renk</p>
                                <div class="flex items-center gap-2">
                                    <?php $hex = getColorHex($prod['color']); if($hex): ?>
                                        <div class="w-4 h-4 rounded-full border border-slate-200 shadow-sm" style="background-color: <?= $hex ?>"></div>
                                    <?php endif; ?>
                                    <p class="font-bold text-sm uppercase"><?= htmlspecialchars($prod['color']) ?></p>
                                </div>
                            </div>
                            <div class="p-4 bg-slate-50 dark:bg-slate-800 rounded-lg">
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Merkez Stok</p>
                                <p class="font-bold text-sm uppercase text-sky-600"><?= $prod['stock_total'] ?> Adet</p>
                            </div>
                        </div>

                        <!-- Baskı Seçimi (Dinamik - Panelden) -->
                        <?php 
                        $print_settings = json_decode($prod['printing_settings'] ?? '{}', true);
                        $is_print_global_active = $print_settings['enabled'] ?? true;
                        
                        $available_prints = [];
                        if ($is_print_global_active) {
                            $saved_types = $print_settings['types'] ?? [];
                            foreach ($saved_types as $t_name => $t_data) {
                                if ($t_data['enabled'] ?? false) {
                                    $available_prints[] = $t_name;
                                }
                            }
                        }
                        
                        // Panelde hiç ayar yoksa eski usul açıklamadan çek (Geriye dönük uyumluluk)
                        if ($is_print_global_active && empty($available_prints)) {
                            $desc_upper = mb_strtoupper($prod['description'] ?? '', 'UTF-8');
                            if (str_contains($desc_upper, 'LAZER')) $available_prints[] = 'Lazer Baskı';
                            if (str_contains($desc_upper, 'UV')) $available_prints[] = 'UV Baskı';
                            if (str_contains($desc_upper, 'SERİGRAF') || str_contains($desc_upper, 'SERIGRAF')) $available_prints[] = 'Serigrafi Baskı';
                            if (str_contains($desc_upper, 'TAMPON')) $available_prints[] = 'Tampon Baskı';
                            if (str_contains($desc_upper, 'NAKIŞ') || str_contains($desc_upper, 'NAKIS')) $available_prints[] = 'Nakış';
                            if (str_contains($desc_upper, 'DTF')) $available_prints[] = 'DTF Baskı';
                            if (str_contains($desc_upper, 'SICAK') || str_contains($desc_upper, 'SIKAC')) $available_prints[] = 'Sıcak Baskı';
                            if (str_contains($desc_upper, 'GOFRE')) $available_prints[] = 'Gofre Baskı';
                            
                            if (empty($available_prints)) {
                                $available_prints = ['Lazer Baskı', 'UV Baskı', 'Serigrafi Baskı', 'Tampon Baskı', 'Nakış', 'DTF Baskı', 'Sıcak Baskı', 'Gofre Baskı'];
                            }
                        }
                        ?>
                        <?php if ($is_print_global_active): ?>
                        <div class="mb-8 p-6 bg-slate-50 dark:bg-slate-800 rounded-xl border-l-4 border-sky-600">
                            <div class="flex items-center justify-between mb-4">
                                <h4 class="text-xs font-bold uppercase tracking-widest">Baskı Hizmeti</h4>
                                <label class="flex items-center cursor-pointer">
                                    <input type="checkbox" id="wants-printing" class="sr-only peer" onchange="togglePrinting(this.checked)">
                                    <div class="relative w-12 h-6 bg-slate-200 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-6 peer-checked:after:border-white after:content-[''] after:absolute after:top-[3px] after:left-[3px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-[18px] after:w-[18px] after:transition-all after:duration-300 after:shadow-sm peer-checked:bg-sky-600 peer-hover:after:scale-105"></div>
                                    <span class="ml-3 text-[11px] font-black text-slate-500 dark:text-slate-400 uppercase tracking-widest group-hover:text-sky-600 transition-colors">İstiyorum</span>
                                </label>
                            </div>
                            <div id="printing-panel" class="space-y-6 pt-2 hidden">
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                    <div class="flex flex-col gap-2">
                                        <label class="text-[9px] font-black uppercase text-slate-400 tracking-widest">Baskı Türü</label>
                                        <select id="print-type" onchange="updatePrintDetails()" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-4 py-3 rounded-xl text-xs font-bold outline-none focus:border-sky-600 transition-all appearance-none cursor-pointer">
                                            <?php foreach($available_prints as $ptype): ?>
                                                <?php $pt_val = str_contains($ptype, 'Baskı') || $ptype == 'Nakış' ? $ptype : $ptype . ' Baskı'; ?>
                                                <option value="<?= $pt_val ?>"><?= $pt_val ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div id="print-detail-container" class="flex flex-col gap-2 hidden">
                                        <label class="text-[9px] font-black uppercase text-slate-400 tracking-widest">Baskı Seçeneği</label>
                                        <select id="print-side" onchange="calcTotal()" class="w-full bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 px-4 py-3 rounded-xl text-xs font-bold outline-none focus:border-sky-600 transition-all appearance-none cursor-pointer">
                                            <!-- JS ile dolacak -->
                                        </select>
                                    </div>
                                </div>
                                
                                <div class="space-y-3">
                                    <input type="text" id="print-text" placeholder="Baskı yapılacak metni yazınız..." class="w-full bg-white dark:bg-slate-900 border border-slate-200 px-4 py-2.5 rounded-lg text-xs font-medium focus:border-sky-600 outline-none transition-all">
                                    
                                    <div class="relative">
                                        <div class="space-y-3">
                                            <input type="file" id="print-logo" class="hidden" onchange="updateFileName(this)">
                                            
                                            <!-- Logo Preview & Upload Button -->
                                            <div id="logo-preview-container" class="hidden relative w-full aspect-video rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 overflow-hidden shadow-inner group">
                                                <img id="logo-preview-img" src="" class="w-full h-full object-contain p-4">
                                                <div class="absolute inset-0 bg-slate-900/40 opacity-0 group-hover:opacity-100 transition-opacity flex items-center justify-center gap-2">
                                                    <button type="button" onclick="document.getElementById('print-logo').click()" class="p-2 bg-white rounded-full text-slate-900 hover:scale-110 transition-transform">
                                                        <span class="material-symbols-outlined text-sm">sync</span>
                                                    </button>
                                                    <button type="button" onclick="removeLogo()" class="p-2 bg-red-500 rounded-full text-white hover:scale-110 transition-transform">
                                                        <span class="material-symbols-outlined text-sm">delete</span>
                                                    </button>
                                                </div>
                                            </div>

                                            <button type="button" id="logo-upload-btn" onclick="document.getElementById('print-logo').click()" class="w-full flex items-center justify-center gap-2 bg-slate-100 dark:bg-slate-800 border border-dashed border-slate-300 dark:border-slate-700 p-3 rounded-lg text-[10px] font-black uppercase tracking-widest text-slate-500 hover:bg-slate-200 transition-all">
                                                <span class="material-symbols-outlined text-sm">upload_file</span>
                                                <span id="logo-file-name">Logo / Görsel Yükle</span>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Baskı Tarifesi Bilgi Kutusu -->
                                <div id="print-info-box" class="hidden p-3 bg-white dark:bg-slate-900 rounded-lg border border-slate-100 dark:border-slate-800">
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="material-symbols-outlined text-[14px] text-slate-400">info</span>
                                        <span class="text-[9px] font-black uppercase tracking-wider text-slate-500">Baskı Tarifesi</span>
                                    </div>
                                    <p id="print-info-text" class="text-[10px] font-bold text-slate-600 dark:text-slate-400 leading-relaxed"></p>
                                </div>

                                <div class="flex justify-between items-center bg-white dark:bg-slate-900 p-3 rounded shadow-inner">
                                    <span class="text-[10px] font-bold text-slate-400">BASKI ÜCRETİ (+%<?= $print_settings['vat'] ?? 20 ?> KDV):</span>
                                    <span id="display-print-price" class="font-bold text-sky-600">0.00 TL</span>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Fiyat Özeti -->
                        <div class="mb-8 p-6 bg-sky-50/30 dark:bg-sky-900/10 rounded-[2rem] border border-sky-100 dark:border-sky-800 space-y-4">
                            <div class="flex justify-between items-center text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                                    <span class="font-bold text-slate-500 uppercase tracking-widest">Ürün Toplamı</span>
                                </div>
                                <span id="summary-product-total" class="font-black text-slate-700 dark:text-slate-200">0.00 ₺</span>
                            </div>
                            <div id="summary-print-row" class="flex justify-between items-center text-xs hidden">
                                <div class="flex items-center gap-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                                    <span class="font-bold text-slate-500 uppercase tracking-widest">Baskı Toplamı</span>
                                </div>
                                <span id="summary-print-total" class="font-black text-sky-600">0.00 ₺</span>
                            </div>
                            <div class="h-[1px] bg-sky-100 dark:bg-sky-800 w-full opacity-50"></div>
                            <div class="flex justify-between items-end">
                                <div>
                                    <p class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 mb-1">Genel Toplam</p>
                                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest">(+ %<?= $prod['tax_rate'] ?? 20 ?> KDV Hariç)</p>
                                </div>
                                <div class="text-right">
                                    <span id="grand-total-display" class="text-4xl font-black text-sky-600 tracking-tighter">0.00 ₺</span>
                                </div>
                            </div>
                        </div>

                        <!-- İşlem Butonları -->
                        <div class="flex items-center gap-4">
                            <div class="flex items-center border border-slate-200 dark:border-slate-800 rounded-lg overflow-hidden bg-white dark:bg-slate-900">
                                <button onclick="changeQty(-1)" class="px-4 py-3 text-slate-400 hover:text-sky-600"><span class="material-symbols-outlined text-sm">remove</span></button>
                                <input type="number" id="product-qty" value="<?= max(1, intval($prod['min_satis_adeti'] ?? 1)) ?>" class="w-12 text-center border-none bg-transparent font-bold text-lg p-0">
                                <button onclick="changeQty(1)" class="px-4 py-3 text-slate-400 hover:text-sky-600"><span class="material-symbols-outlined text-sm">add</span></button>
                            </div>

                            <?php if ($is_out_of_stock): ?>
                                <button onclick="askStock('<?= addslashes($prod['name']) ?>')" class="flex-1 bg-amber-600 text-white font-bold py-4 rounded-lg uppercase text-sm">Stok Sor</button>
                            <?php elseif ($is_quote_mode || !$isLoggedIn): ?>
                                <button onclick="handleAddToQuote()" class="flex-1 bg-slate-900 text-white font-bold py-4 rounded-lg uppercase text-sm">Fiyat Sorunuz</button>
                            <?php else: ?>
                                <button id="add-to-cart-btn" onclick="handleAddToCart()" class="flex-1 bg-sky-600 text-white font-bold py-4 rounded-lg uppercase text-sm shadow-lg shadow-sky-600/20 active:scale-[0.98] transition-all">Sepete Ekle</button>
                            <?php endif; ?>
                        </div>

                        <!-- Varyant Tablosu (Orijinal İstek) -->
                        <?php if(!empty($group_variants)): ?>
                        <div class="mt-12">
                            <h4 class="text-xs font-bold uppercase tracking-widest mb-4">Diğer Seçenekler</h4>
                            <table class="w-full text-xs border border-slate-100 dark:border-slate-800 rounded-lg overflow-hidden">
                                <thead class="bg-slate-50 dark:bg-slate-800 font-bold">
                                    <tr>
                                        <th class="p-3 text-left">Görsel</th>
                                        <th class="p-3 text-left">Renk / Ebat</th>
                                        <th class="p-3 text-center">Durum</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                                    <?php foreach($group_variants as $gv): ?>
                                    <tr onclick="location.href='urun-<?= $gv['url_slug'] ?>'" class="cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800">
                                        <td class="p-3"><img src="<?= $gv['img'] ?>" class="w-10 h-10 object-cover rounded-md"></td>
                                        <td class="p-3">
                                            <div class="flex items-center gap-2">
                                                <?php $gv_hex = getColorHex($gv['color']); if($gv_hex): ?>
                                                    <div class="w-3 h-3 rounded-full border border-slate-200 shadow-sm shrink-0" style="background-color: <?= $gv_hex ?>"></div>
                                                <?php endif; ?>
                                                <span class="font-bold"><?= htmlspecialchars($gv['color']) ?></span>
                                            </div>
                                        </td>
                                        <td class="p-3 text-center">
                                            <?= ($gv['stock_total'] > 0) ? '<span class="text-emerald-600 font-bold uppercase">Stokta</span>' : '<span class="text-red-500 font-bold uppercase">Yok</span>' ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Sayfa Altı Sekmeler -->
            <?php 
            $print_settings = json_decode($prod['printing_settings'] ?? '{}', true);
            $saved_types = $print_settings['types'] ?? [];
            
            // Eğer 'enabled' anahtarı varsa ona bak, yoksa (eski veri) true kabul et
            $is_print_enabled = isset($print_settings['enabled']) ? (bool)$print_settings['enabled'] : true;
            $has_any_print = false;
            
            if ($is_print_enabled) {
                foreach ($saved_types as $t_name => $t_data) {
                    if ($t_data['enabled'] ?? false) {
                        $has_any_print = true;
                        break;
                    }
                }
            }
            ?>
            <div class="mt-12">
                <div class="flex gap-1 border-b border-slate-200 dark:border-slate-800 mb-8">
                    <button onclick="switchTab('t1', this)" class="tab-btn active px-6 py-4 font-bold text-sm border-b-2 border-sky-600 text-sky-600">Ürün Açıklaması</button>
                    <?php if($prod['trase_enabled'] ?? true): ?>
                    <button onclick="switchTab('t2', this)" class="tab-btn px-6 py-4 font-bold text-sm text-slate-400 hover:text-slate-900 transition-all border-b-2 border-transparent">İndirme & Trase</button>
                    <?php endif; ?>
                    <?php if($has_any_print): ?>
                    <button onclick="switchTab('t3', this)" class="tab-btn px-6 py-4 font-bold text-sm text-slate-400 hover:text-slate-900 transition-all border-b-2 border-transparent">Baskı Tarifeleri</button>
                    <?php endif; ?>
                </div>
                
                <div id="t1" class="tab-content block prose dark:prose-invert max-w-none text-slate-600 dark:text-slate-400 leading-relaxed text-base">
                    <?= nl2br(htmlspecialchars($prod['description'] ?? '')) ?>
                </div>

                <?php if($prod['trase_enabled'] ?? true): ?>
                <div id="t2" class="tab-content hidden grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <a href="<?= $gallery[0] ?>" download class="p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl flex items-center gap-4 hover:border-sky-600 transition-all group">
                        <span class="material-symbols-outlined text-3xl text-slate-400 group-hover:text-sky-600">download</span>
                        <span class="font-bold">Resmi İndir</span>
                    </a>
                    <?php if($prod['trase_url']): ?>
                    <a href="<?= $prod['trase_url'] ?>" target="_blank" class="p-6 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl flex items-center gap-4 hover:border-sky-600 transition-all group">
                        <span class="material-symbols-outlined text-3xl text-slate-400 group-hover:text-sky-600">architecture</span>
                        <span class="font-bold">Trase İndir</span>
                    </a>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <?php if($has_any_print): ?>
                <div id="t3" class="tab-content hidden anim-slide">
                    <?php 
                    $saved_types = $print_settings['types'] ?? [];
                    ?>

                    <div class="flex flex-wrap gap-1 mb-6">
                        <?php 
                        $first_t = true;
                        foreach ($saved_types as $t_name => $t_data): 
                            if (!($t_data['enabled'] ?? false)) continue;
                            $t_safe = base64_encode($t_name);
                        ?>
                            <button onclick="switchBaskiTab('<?= $t_safe ?>', this)" 
                                    class="baski-tab-btn px-5 py-2 border border-slate-200 text-[11px] font-bold uppercase transition-all <?= $first_t ? 'bg-slate-100 text-slate-900 border-slate-300' : 'bg-white text-slate-400 hover:bg-slate-50' ?>">
                                <?= str_replace(' Baskı', '', $t_name) ?>
                            </button>
                        <?php $first_t = false; endforeach; ?>
                    </div>

                    <div id="baski-content">
                        <?php 
                        $first_p = true;
                        foreach ($saved_types as $t_name => $t_data): 
                            if (!($t_data['enabled'] ?? false)) continue;
                            $t_safe = base64_encode($t_name);
                            $tiers = $t_data['tiers'] ?? [];
                        ?>
                            <div id="baski-pane-<?= $t_safe ?>" class="baski-pane <?= $first_p ? '' : 'hidden' ?>">
                                <?php if (!empty($t_data['note'])): ?>
                                <div class="mb-4 p-4 bg-red-50 dark:bg-red-900/10 border border-red-100 dark:border-red-900/20 rounded-xl text-red-600 dark:text-red-400 text-xs font-bold text-center uppercase">
                                    <?= htmlspecialchars($t_data['note']) ?>
                                </div>
                                <?php endif; ?>
                                
                                <div class="border border-slate-200 dark:border-slate-800">
                                    <table class="w-full text-[11px] border-collapse">
                                        <thead class="bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-800">
                                            <tr>
                                                <th class="p-3 text-left font-bold text-slate-500 w-1/3"></th>
                                                <th class="p-3 text-left font-bold text-slate-500">Adetler</th>
                                                <th class="p-3 text-left font-bold text-slate-500">Fiyat</th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                                            <?php foreach ($tiers as $tier): ?>
                                            <tr>
                                                <td class="p-3 text-slate-600 dark:text-slate-400"><?= $tier['label'] ?></td>
                                                <td class="p-3 text-slate-500">
                                                    <?php if ($tier['max'] >= 9999): ?>
                                                        <?= $tier['min'] ?> ve üzeri
                                                    <?php else: ?>
                                                        <?= $tier['min'] ?>'den <?= $tier['max'] ?>'e kadar
                                                    <?php endif; ?>
                                                </td>
                                                <td class="p-3 font-bold text-slate-700 dark:text-slate-200">
                                                    <?= number_format($tier['price'], 2, ',', '.') ?> TL
                                                    <?php if ($tier['type'] === 'unit'): ?>
                                                        <span class="text-[9px] font-normal text-slate-400 ml-1">x Adet</span>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        <?php $first_p = false; endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <?php require_once "includes/footer.php"; ?>
    <?php require_once "includes/footer_scripts.php"; ?>

    <script>
        const galleryItems = <?= json_encode($gallery) ?>;
        let currentGalleryIndex = 0;

        function setGalleryImage(index) {
            currentGalleryIndex = index;
            const slider = document.getElementById('gallery-slider');
            if(slider) {
                slider.style.transform = `translateX(-${index * 100}%)`;
            }

            document.querySelectorAll('.thumb-btn').forEach((btn, idx) => {
                if (idx === index) {
                    btn.classList.add('border-sky-600');
                    btn.classList.remove('border-slate-200');
                } else {
                    btn.classList.remove('border-sky-600');
                    btn.classList.add('border-slate-200');
                }
            });
        }

        function navigateGallery(direction) {
            currentGalleryIndex += direction;
            if (currentGalleryIndex >= galleryItems.length) currentGalleryIndex = 0;
            if (currentGalleryIndex < 0) currentGalleryIndex = galleryItems.length - 1;
            setGalleryImage(currentGalleryIndex);
        }

        const minVal = <?= max(1, intval($prod['min_satis_adeti'] ?? 1)) ?>;
        const stepVal = <?= max(1, intval($prod['step'] ?? 1)) ?>;
        const printSettings = <?= json_encode($print_settings) ?>;
        
        const basePrice = <?= (float)$price_raw ?>;
        const usdRate = <?= (float)$usd_rate ?>;
        const csrfToken = '<?= get_csrf_token() ?>';
        const currency = '<?= $currency_sym ?>';
        
        let currentPrintingPrice = 0;

        function changeQty(n) {
            const i = document.getElementById('product-qty');
            let v = parseInt(i.value) + (n * stepVal);
            if (v < minVal) v = minVal;
            i.value = v;
            calcTotal();
        }

        function togglePrinting(s) {
            document.getElementById('printing-panel').classList.toggle('hidden', !s);
            calcTotal();
        }

        function switchBaskiTab(id, btn) {
            document.querySelectorAll('.baski-pane').forEach(p => p.classList.add('hidden'));
            const target = document.getElementById('baski-pane-' + id);
            if(target) target.classList.remove('hidden');
            
            document.querySelectorAll('.baski-tab-btn').forEach(b => {
                b.classList.remove('bg-slate-100', 'text-slate-900', 'border-slate-300');
                b.classList.add('bg-white', 'text-slate-400', 'border-slate-200');
            });
            
            btn.classList.add('bg-slate-100', 'text-slate-900', 'border-slate-300');
            btn.classList.remove('bg-white', 'text-slate-400', 'border-slate-200');
        }

        function updatePrintDetails() {
            const type = document.getElementById('print-type').value;
            const detailContainer = document.getElementById('print-detail-container');
            const detailSelect = document.getElementById('print-side');
            detailSelect.innerHTML = '';
            
            const typeData = printSettings.types ? printSettings.types[type] : null;
            if (typeData && typeData.tiers) {
                const labels = [...new Set(typeData.tiers.map(t => t.label))];
                labels.forEach((label, idx) => {
                    const opt = document.createElement('option');
                    opt.value = label;
                    opt.textContent = label;
                    detailSelect.appendChild(opt);
                });
                detailContainer.classList.remove('hidden');
            } else {
                // Fallback
                const fallbackLabels = ['Tek Yön', 'Çift Yön'];
                fallbackLabels.forEach((label, idx) => {
                    const opt = document.createElement('option');
                    opt.value = label;
                    opt.textContent = label;
                    detailSelect.appendChild(opt);
                });
                detailContainer.classList.remove('hidden');
            }
            calcTotal();
        }

        function calcTotal() {
            const q = parseInt(document.getElementById('product-qty').value);
            const printChecked = document.getElementById('wants-printing').checked;
            const type = document.getElementById('print-type').value;
            const detail = document.getElementById('print-side').value;
            let pr = 0;
            let info = "";

            if (printChecked) {
                let typeData = printSettings.types ? printSettings.types[type] : null;
                
                if (typeData && typeData.tiers) {
                    let bestTier = null;
                    for (let tier of typeData.tiers) {
                        if (q >= tier.min && q <= tier.max && tier.label === detail) {
                            bestTier = tier;
                            break;
                        }
                    }

                    if (bestTier) {
                        const price = parseFloat(bestTier.price);
                        if (bestTier.type === 'fixed') {
                            pr = price;
                            info = `${bestTier.label}: ${pr.toFixed(2)} TL (Sabit Paket Fiyatı)`;
                        } else {
                            pr = price * q;
                            info = `${bestTier.label}: ${price.toFixed(2)} TL x ${q} Adet = ${pr.toFixed(2)} TL`;
                        }
                    }
                } else {
                    // Geriye dönük uyumluluk ve varsayılanlar (2026 v8 Listesi)
                    const defaults = {
                        'UV Baskı': {setup: 800, unit: 20},
                        'Lazer Baskı': {setup: 600, unit: 15},
                        'Serigrafi Baskı': {setup: 2000, unit: 12},
                        'Tampon Baskı': {setup: 2000, unit: 5},
                        'Nakış': {setup: 750, unit: 50},
                        'DTF Baskı': {setup: 500, unit: 10},
                        'Sıcak Baskı': {setup: 500, unit: 20},
                        'Gofre Baskı': {setup: 500, unit: 20}
                    };
                    const cleanType = type.replace(' Baskı', '');
                    let typeDataFallback = null;
                    for (let k in defaults) { if (k.includes(cleanType)) { typeDataFallback = defaults[k]; break; } }

                    if (typeDataFallback) {
                        const setup = parseFloat(typeDataFallback.setup);
                        const unit = parseFloat(typeDataFallback.unit);
                        const mult = detail.includes('Çift') ? 2 : 1;
                        pr = (q <= 30) ? (setup * mult) : (unit * q * mult);
                        info = `Standart Liste Fiyatı: ${pr.toFixed(2)} TL`;
                    }
                }
                
                document.getElementById('print-info-box').classList.toggle('hidden', info === "");
            } else {
                document.getElementById('print-info-box').classList.add('hidden');
            }
            
            currentPrintingPrice = pr;
            document.getElementById('print-info-text').textContent = info;
            document.getElementById('display-print-price').textContent = pr.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' TL';

            // TOPLAM HESAPLAMA
            const productTotal = basePrice * q;
            const productTotalTL = (currency === '$') ? (productTotal * usdRate) : productTotal;
            const grandTotalTL = productTotalTL + pr;

            document.getElementById('summary-product-total').textContent = productTotalTL.toLocaleString('tr-TR', { minimumFractionDigits: 2 }) + ' ₺';
            if (printChecked && pr > 0) {
                document.getElementById('summary-print-row').classList.remove('hidden');
                document.getElementById('summary-print-total').textContent = pr.toLocaleString('tr-TR', { minimumFractionDigits: 2 }) + ' ₺';
            } else {
                document.getElementById('summary-print-row').classList.add('hidden');
            }
            document.getElementById('grand-total-display').textContent = grandTotalTL.toLocaleString('tr-TR', { minimumFractionDigits: 2 }) + ' ₺';
        }

        // Initialize print details on load
        window.addEventListener('DOMContentLoaded', () => {
            if (document.getElementById('print-type')) updatePrintDetails();
        });

        function updateFileName(input) {
            const container = document.getElementById('logo-preview-container');
            const img = document.getElementById('logo-preview-img');
            const btn = document.getElementById('logo-upload-btn');
            const nameEl = document.getElementById('logo-file-name');

            if (input.files && input.files[0]) {
                const file = input.files[0];
                nameEl.textContent = file.name;
                
                // Image Preview
                if (file.type.startsWith('image/')) {
                    const reader = new FileReader();
                    reader.onload = (e) => {
                        img.src = e.target.result;
                        container.classList.remove('hidden');
                        btn.classList.add('hidden');
                    };
                    reader.readAsDataURL(file);
                } else {
                    // Not an image, just show file name on btn
                    container.classList.add('hidden');
                    btn.classList.remove('hidden');
                }
            } else {
                removeLogo();
            }
        }

        function removeLogo() {
            const input = document.getElementById('print-logo');
            const container = document.getElementById('logo-preview-container');
            const btn = document.getElementById('logo-upload-btn');
            const nameEl = document.getElementById('logo-file-name');
            const img = document.getElementById('logo-preview-img');

            input.value = "";
            nameEl.textContent = "Logo / Görsel Yükle";
            img.src = "";
            container.classList.add('hidden');
            btn.classList.remove('hidden');
        }

        async function handleAddToCart() {
            const formData = new FormData();
            formData.append('product_id', <?= $prod['id'] ?>);
            formData.append('quantity', document.getElementById('product-qty').value);
            formData.append('csrf_token', csrfToken);
            
            if (document.getElementById('wants-printing').checked) {
                formData.append('printing_type', document.getElementById('print-type').value);
                formData.append('printing_side', document.getElementById('print-side').value);
                formData.append('printing_price', currentPrintingPrice);
                formData.append('printing_text', document.getElementById('print-text').value);
                
                const logoFile = document.getElementById('print-logo').files[0];
                if (logoFile) {
                    formData.append('printing_logo', logoFile);
                }
            }
            
            try {
                const res = await fetch('actions/cart_add.php', { method: 'POST', body: formData });
                const d = await res.json();
                if (d.success) { 
                    showToast('Başarılı', 'Sepete eklendi.', 'success'); 
                    setTimeout(() => location.href = 'sepet', 500); 
                }
                else showToast('Hata', d.message, 'error');
            } catch (e) {
                console.error(e);
                showToast('Hata', 'Bir sorun oluştu.', 'error');
            }
        }

        function handleAddToQuote() {
            let t = "<?= addslashes($prod['name']) ?>";
            if (document.getElementById('wants-printing').checked) t += " (" + document.getElementById('print-type').value + ")";
            addToQuote(<?= $prod['id'] ?>, t, "<?= $prod['price'] ?>", "<?= $prod['img'] ?>", "<?= $prod['url_slug'] ?>", minVal, stepVal, false);
        }

        function switchTab(id, btn) {
            document.querySelectorAll('.tab-content').forEach(e => e.classList.add('hidden'));
            document.getElementById(id).classList.remove('hidden');
            document.querySelectorAll('.tab-btn').forEach(e => {
                e.classList.remove('border-sky-600', 'text-sky-600', 'active');
                e.classList.add('text-slate-400', 'border-transparent');
            });
            btn.classList.add('border-sky-600', 'text-sky-600', 'active');

            // Baskı sekmesi açıldığında ilk baskı türünü otomatik seç
            if (id === 't3') {
                const firstBaskiBtn = document.querySelector('.baski-tab-btn');
                if (firstBaskiBtn) firstBaskiBtn.click();
            }
        }

        function askStock(n) {
            window.open("https://wa.me/905348516809?text=" + encodeURIComponent("Merhaba, " + n + " ürünü için stok sorum olacaktı."));
        }
    </script>
</body>
</html>
