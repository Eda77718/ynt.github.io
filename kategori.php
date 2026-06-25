<?php
require_once "core/config.php";

use YNTech\Controllers\CategoryController;

$slug = $_GET['slug'] ?? '';
if (empty($slug)) {
    header('Location: ./');
    exit;
}

$controller = new CategoryController($conn);
$data = $controller->show($slug);

if (!$data) {
    header('Location: ./');
    exit;
}

$cat = $data['category'];
$products = $data['products'];
$all_cats = $data['allCategories'];
$all_products = $data['allProducts'];

// Sidebar HTML
$sidebar_html = '<div class="space-y-2">';
foreach ($all_cats as $c) {
    $is_active = ($c['url_slug'] === $slug) ? 'border-primary bg-primary/5' : 'border-slate-100 dark:border-slate-800';
    $sidebar_html .= '
    <a href="kategori-' . $c['url_slug'] . '" class="flex items-center justify-between p-4 rounded-2xl bg-white dark:bg-slate-900 border ' . $is_active . ' hover:border-primary/50 hover:shadow-md transition-all group">
        <div class="flex items-center gap-3">
            <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-colors notranslate" translate="no">' . $c['icon'] . '</span>
            <span class="font-bold text-sm text-slate-700 dark:text-slate-300 group-hover:text-slate-900 transition-colors">' . $c['title'] . '</span>
        </div>
        <span class="material-symbols-outlined text-slate-300 group-hover:translate-x-1 transition-transform text-sm notranslate" translate="no">chevron_right</span>
    </a>';
}
$sidebar_html .= '</div>';

// Mobil kategori şeridi
$mobile_cats_html = '';
foreach ($all_cats as $c) {
    $is_active_mobile = ($c['url_slug'] === $slug);
    $mobile_cats_html .= '
    <a href="kategori-' . $c['url_slug'] . '" class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border font-bold text-xs transition-all ' . ($is_active_mobile ? 'bg-primary text-white border-primary' : 'bg-white text-slate-600 border-slate-200 hover:border-primary/40') . '">
        <span class="material-symbols-outlined text-base notranslate" translate="no">' . $c['icon'] . '</span>
        <span>' . htmlspecialchars($c['title']) . '</span>
    </a>';
}

// Footer kategoriler
$footer_cats_html = '';
foreach ($all_cats as $c) {
    $footer_cats_html .= '<li><a class="text-slate-500 hover:text-sky-500 hover:translate-x-1 transition-all inline-block text-sm" href="kategori-' . $c['url_slug'] . '">' . $c['title'] . '</a></li>';
}

if (empty($products)) {
    $products_html = '<div class="col-span-2 lg:col-span-3 text-center py-24 text-slate-400"><span class="material-symbols-outlined text-6xl mb-4 block notranslate" translate="no">inventory_2</span><p class="font-bold text-lg">Bu kategoride henüz ürün bulunmuyor.</p></div>';
}
?>
<?php 
$page_title = $cat['title'] . ' | YNTech';
$meta_desc = !empty($cat['meta_description']) ? $cat['meta_description'] : $cat['title'] . ' kategorisindeki en yeni ürünleri keşfedin. YNTech kalitesiyle teknoloji kapınıza gelsin.';
$meta_keys = !empty($cat['meta_keywords']) ? $cat['meta_keywords'] : $cat['title'] . ', teknoloji, online alışveriş, YNTech';
require_once "includes/head.php"; 
?>
<body class="bg-surface text-on-surface selection:bg-primary-container selection:text-on-primary-container">

  <!-- Header -->
  <?php require_once "navbar.php"; ?>

  

  <main class="pt-24 pb-20">
    <section class="max-w-7xl mx-auto px-6 min-h-screen">
      <!-- Page Header with Breadcrumb-ish feel -->
      <div class="mb-10 lg:mb-16 bg-slate-50 dark:bg-slate-900/40 p-6 md:p-10 rounded-[2.5rem] border border-slate-100 dark:border-slate-800 flex flex-col md:flex-row md:items-center justify-between gap-6 relative overflow-hidden group">
          <div class="absolute -top-12 -right-12 w-48 h-48 bg-primary/5 rounded-full blur-3xl transition-transform duration-[2s] group-hover:scale-150"></div>
          
          <div class="relative z-10">
              <div class="flex items-center gap-2 text-[10px] font-black uppercase tracking-widest text-slate-400 mb-2">
                  <a href="./" class="hover:text-primary transition-colors">Mağaza</a>
                  <span class="material-symbols-outlined text-[10px] notranslate" translate="no">chevron_right</span>
                  <span class="text-primary"><?= htmlspecialchars($cat['title']) ?></span>
              </div>
              <h1 class="text-3xl md:text-5xl font-black tracking-tighter text-slate-900 dark:text-white"><?= htmlspecialchars($cat['title']) ?></h1>
          </div>
          
          <div class="flex items-center gap-4 relative z-10">
              <div class="text-right hidden sm:block">
                  <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mb-1">Kategori Envanteri</p>
                  <p class="text-xl font-black text-slate-900 dark:text-white"><?= count($products) ?> <span class="text-sm font-medium text-slate-500">Ürün</span></p>
              </div>
              <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center shadow-lg shadow-primary/10 border border-primary/20">
                  <span class="material-symbols-outlined notranslate" translate="no"><?= $cat['icon'] ?></span>
              </div>
          </div>
      </div>

      <div class="flex flex-col lg:flex-row gap-8 lg:gap-12">
        <!-- Modernized Sidebar -->
        <aside class="w-full lg:w-1/4">
          <div class="sticky top-28 space-y-8">
            <div>
              <h3 class="text-[11px] font-black uppercase tracking-[0.25em] text-slate-400 mb-6 flex items-center gap-2">
                  <span class="w-2 h-2 rounded-full bg-primary ring-4 ring-primary/10 animate-pulse"></span>
                  Göz Atın
              </h3>
              <div class="space-y-3">
                <?php foreach ($all_cats as $c): 
                  $is_this_active = ($c['url_slug'] === $slug);
                ?>
                  <a href="kategori-<?= $c['url_slug'] ?>" 
                     class="flex items-center justify-between p-4 rounded-[1.5rem] transition-all duration-500 group relative overflow-hidden <?= $is_this_active ? 'bg-primary text-white shadow-xl shadow-primary/20 scale-[1.02]' : 'bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 text-slate-600 dark:text-slate-400 hover:border-primary/50 hover:bg-slate-50 dark:hover:bg-slate-800' ?>">
                      <div class="flex items-center gap-4 relative z-10">
                          <div class="w-8 h-8 rounded-xl flex items-center justify-center transition-all <?= $is_this_active ? 'bg-white/20' : 'bg-slate-100 dark:bg-slate-800 group-hover:bg-primary/10 group-hover:text-primary' ?>">
                              <span class="material-symbols-outlined text-[18px] notranslate" translate="no"><?= $c['icon'] ?></span>
                          </div>
                          <span class="text-sm font-bold tracking-tight"><?= htmlspecialchars($c['title']) ?></span>
                      </div>
                      <span class="material-symbols-outlined text-sm opacity-50 group-hover:translate-x-1 transition-transform notranslate" translate="no">arrow_forward</span>
                  </a>
                <?php endforeach; ?>
              </div>
            </div>
            
            <!-- Sidebar Promo Card (Premium feel) -->
            <div class="p-6 rounded-[2rem] bg-gradient-to-br from-slate-900 to-slate-800 dark:from-slate-800 dark:to-slate-950 text-white relative overflow-hidden shadow-2xl">
                <div class="absolute -top-12 -right-12 w-32 h-32 bg-primary/20 rounded-full blur-2xl"></div>
                <h4 class="text-lg font-black tracking-tight mb-2 relative z-10">Özel Teklif Alın</h4>
                <p class="text-[11px] text-slate-400 leading-relaxed mb-6 relative z-10 font-medium">Büyük projeleriniz için toptan fiyatlandırma ve size özel çözümler sunuyoruz.</p>
                <a href="iletisim" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-primary text-white text-[11px] font-black uppercase tracking-widest hover:bg-sky-500 transition-all shadow-lg shadow-primary/20 relative z-10 group/btn">
                    İletişime Geç 
                    <span class="material-symbols-outlined text-[14px] group-hover:translate-x-1 transition-transform notranslate" translate="no">arrow_right_alt</span>
                </a>
            </div>
          </div>
        </aside>

        <!-- Product Grid Section -->
        <div class="w-full lg:w-3/4">
          <div class="grid grid-cols-2 md:grid-cols-2 lg:grid-cols-3 gap-4 md:gap-8">
            <?php if (empty($products)): ?>
              <div class="col-span-full py-24 text-center">
                  <div class="w-24 h-24 rounded-[3rem] bg-slate-50 dark:bg-slate-900 border-4 border-dashed border-slate-200 dark:border-slate-800 flex items-center justify-center mx-auto mb-6">
                      <span class="material-symbols-outlined text-4xl text-slate-400 animate-bounce notranslate" translate="no">sentiment_dissatisfied</span>
                  </div>
                  <h3 class="text-xl font-black text-slate-900 dark:text-white mb-2">Henüz ürün bulunmuyor</h3>
                  <p class="text-slate-400 text-sm max-w-xs mx-auto">Bu kategori için stok hazırlıklarımız devam ediyor. Lütfen daha sonra tekrar kontrol edin.</p>
                  <a href="./" class="inline-block mt-8 text-xs font-black text-primary uppercase tracking-[0.25em] border-b-2 border-primary/20 hover:border-primary transition-all pb-1">Anasayfaya Dön</a>
              </div>
            <?php else: ?>
              <?php foreach ($products as $prod): 
                $price_raw = parsePrice($prod['price']);
                $price_fmt = formatPrice($price_raw);
                $has_dollar_sign = (strpos($prod['price'], '$') !== false);
                $currency_sym = ($prod['currency'] == 'USD' || $has_dollar_sign) ? '$' : '₺';
                $product_img = !empty($prod['img']) ? $prod['img'] : 'assets/img/no-image.png';
                $is_q = ($prod['is_quote_only'] == 1 || empty(trim($prod['price'])) || trim($prod['price']) == '0' || trim($prod['price']) == '0.00');
                $is_out_of_stock = ((int)($prod['stock_total'] ?? 0) <= 0 || ($prod['is_out_of_stock'] ?? 0) == 1);
              ?>
                <a href="urun-<?= $prod['url_slug'] ?>" class="group relative bg-white dark:bg-slate-900/50 rounded-[2rem] p-3 border border-slate-100 dark:border-slate-800 transition-all duration-700 hover:shadow-2xl hover:shadow-primary/20 hover:-translate-y-2 flex flex-col h-full overflow-hidden">
                    <div class="relative aspect-square rounded-[1.5rem] overflow-hidden bg-slate-50 dark:bg-slate-950 mb-4 group-hover:shadow-inner">
                        <img alt="<?= htmlspecialchars($prod['name']) ?>" class="w-full h-full object-cover grayscale-[0.1] group-hover:grayscale-0 group-hover:scale-110 transition-all duration-1000" 
                             src="<?= $product_img ?>"
                             onerror="this.onerror=null; this.src='assets/img/no-image.png'"/>
                        <div class="absolute inset-0 bg-gradient-to-t from-slate-950/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-700 pointer-events-none"></div>
                    </div>
                    
                    <div class="flex-1 flex flex-col px-1">
                        <div class="flex items-start justify-between gap-4 mb-2">
                            <h4 class="font-black text-sm md:text-base leading-tight text-slate-800 dark:text-slate-200 line-clamp-2 min-h-[2.5rem] overflow-hidden group-hover:text-primary transition-colors duration-500" title="<?= htmlspecialchars($prod['name']) ?>">
                                <?= htmlspecialchars($prod['name']) ?>
                            </h4>
                        </div>

                        <!-- Color and Stock Badges -->
                        <div class="flex flex-wrap gap-2 mb-4">
                            <?php 
                                $invalid_colors = ['Yok', 'Standart', '-', 'None', 'none', ''];
                                if(!empty($prod['color']) && !in_array($prod['color'], $invalid_colors)): 
                            ?>
                            <div class="flex items-center gap-1.5 px-2 py-0.5 bg-slate-100 dark:bg-slate-800 rounded-lg border border-slate-200 dark:border-slate-700">
                                <?php $hex = getColorHex($prod['color']); if($hex): ?>
                                    <div class="w-2.5 h-2.5 rounded-full border border-slate-300 shadow-sm shrink-0" style="background-color: <?= $hex ?>"></div>
                                <?php endif; ?>
                                <span class="text-[9px] font-black text-slate-500 uppercase tracking-tighter"><?= htmlspecialchars($prod['color']) ?></span>
                            </div>
                            <?php endif; ?>
                            <span class="text-[9px] font-black px-2 py-0.5 <?= ($prod['stock_total'] > 0) ? 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-600' : 'bg-red-50 dark:bg-red-950/30 text-red-600' ?> rounded-md border <?= ($prod['stock_total'] > 0) ? 'border-emerald-100 dark:border-emerald-800' : 'border-red-100 dark:border-red-800' ?> uppercase tracking-tighter">
                                <?= ($prod['stock_total'] > 0) ? 'Stok: ' . $prod['stock_total'] . ' Adet' : 'Stok Yok' ?>
                            </span>
                        </div>
                        
                        <div class="mt-auto pt-4 border-t border-slate-100 dark:border-slate-800/50">
                            <div class="flex items-center justify-between">
                                <div class="flex flex-col">
                                    <span class="text-lg md:text-xl font-black text-slate-900 dark:text-white">
                                        <?php 
                                            if ($is_out_of_stock) {
                                                echo '<span class="text-sm">STOK SORUN</span>';
                                            } elseif ($is_q || !isset($_SESSION['user_id'])) {
                                                echo '<span class="text-sm">FİYAT SORUNUZ</span>';
                                            } else {
                                                $formatted = formatPrice($price_raw);
                                                if ($prod['currency'] == 'USD' || $has_dollar_sign) {
                                                    echo '$ ' . $formatted;
                                                } else {
                                                    echo $formatted . ' ₺';
                                                }
                                            }
                                        ?>
                                    </span>
                                    <?php if(!$is_q && !$is_out_of_stock && ($prod['currency'] == 'USD' || $has_dollar_sign)): ?>
                                    <span class="text-[11px] font-black text-emerald-600 uppercase tracking-tighter converted-price" data-usd-price="<?= number_format($price_raw, 2, '.', '') ?>">Hesaplanıyor...</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($is_out_of_stock): ?>
                                <button class="h-9 px-3 flex items-center justify-center bg-amber-600 text-white rounded-xl active:scale-90 transition-all shadow-lg hover:bg-amber-700 hover:shadow-amber-500/30 group/cart-btn text-[11px] font-bold gap-2"
                                        onclick="event.preventDefault(); event.stopPropagation(); askStock('<?= addslashes($prod['name']) ?>')" title="Stok Sorun">
                                    <span>Stok Sorun</span>
                                    <span class="material-symbols-outlined text-base group-hover:scale-110 transition-transform notranslate" translate="no">contact_support</span>
                                </button>
                                <?php elseif ($is_q || !isset($_SESSION['user_id'])): ?>
                                <button class="w-10 h-10 md:w-12 md:h-12 flex items-center justify-center bg-slate-900 dark:bg-slate-800 text-white rounded-xl active:scale-90 transition-all shadow-lg hover:bg-primary hover:shadow-primary/30 group/cart-btn"
                                        onclick="event.preventDefault(); event.stopPropagation(); addToQuote('<?= addslashes($prod['name']) ?>', 'Fiyat Sorulacak', '<?= $prod['img'] ?>', '<?= $prod['url_slug'] ?>', <?= max(1, intval($prod['min_satis_adeti'] ?? 1)) ?>, <?= max(1, intval($prod['step'] ?? 1)) ?>, false)">
                                    <span class="material-symbols-outlined text-lg md:text-xl group-hover:rotate-12 transition-transform notranslate" translate="no">description</span>
                                </button>
                                <?php else: ?>
                                <button class="w-10 h-10 md:w-12 md:h-12 flex items-center justify-center bg-slate-900 dark:bg-slate-800 text-white rounded-xl active:scale-90 transition-all shadow-lg hover:bg-primary hover:shadow-primary/30 group/cart-btn"
                                        onclick="event.preventDefault(); event.stopPropagation(); <?= (isset($_SESSION['user_id'])) ? "addToCart('{$prod['id']}', " . max(1, intval($prod['min_satis_adeti'] ?? 1)) . ")" : "addToQuote('" . addslashes($prod['name']) . "', '{$prod['price']}', '{$prod['img']}', '{$prod['url_slug']}', " . max(1, intval($prod['min_satis_adeti'] ?? 1)) . ", " . max(1, intval($prod['step'] ?? 1)) . ", false)" ?>">
                                    <span class="material-symbols-outlined text-lg md:text-xl group-hover:rotate-12 transition-transform notranslate" translate="no"><?= (isset($_SESSION['user_id'])) ? "shopping_basket" : "description" ?></span>
                                </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <?php require_once "includes/footer.php"; ?>
  </main>

  <?php require_once "includes/footer_scripts.php"; ?>
</body>
</html>
