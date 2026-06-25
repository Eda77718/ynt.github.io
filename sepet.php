<?php
require_once 'core/config.php';

$user_id = $_SESSION['user_id'] ?? null;
if (!$user_id) {
    header("Location: giris");
    exit;
}

// Güncel dolar kurunu çek
$usd_rate = getUsdRate($conn);

// Sepet ürünlerini çek
$stmt = $conn->prepare("
    SELECT c.id as cart_id, c.*, p.name, p.sku, p.price, p.currency, p.img, p.url_slug, p.stock_total, p.min_satis_adeti, p.step, p.description, p.printing_settings, p.tax_rate
    FROM cart_items c 
    JOIN products p ON c.product_id = p.id 
    WHERE c.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$res = $stmt->get_result();
$cart_items = [];
while ($row = $res->fetch_assoc()) {
    $cart_items[] = $row;
}

// Toplam hesaplama
$subtotal_tl = 0;
$subtotal_usd = 0;
$total_printing_tl = 0;
$total_tax_tl = 0;

foreach ($cart_items as $item) {
    $raw_p = parsePrice($item['price']);
    $item_total = $raw_p * $item['quantity'];
    $prod_vat = intval($item['tax_rate'] ?? 20); // Ürünün kendi KDV oranı
    
    if ($item['currency'] == 'USD') {
        $subtotal_usd += $item_total;
        $total_tax_tl += ($item_total * $usd_rate) * ($prod_vat / 100); 
    } else {
        $subtotal_tl += $item_total;
        $total_tax_tl += $item_total * ($prod_vat / 100);
    }
    
    $p_price = floatval($item['printing_price'] ?? 0);
    $total_printing_tl += $p_price;

    if ($p_price > 0) {
        $p_settings = json_decode($item['printing_settings'] ?? '{}', true);
        $p_vat = intval($p_settings['vat'] ?? 20); // Baskı hizmetinin KDV oranı
        $total_tax_tl += $p_price * ($p_vat / 100);
    }
}

$subtotal_tl_full = $subtotal_tl + ($subtotal_usd * $usd_rate);
$tax_tl = $total_tax_tl;
$grand_total_tl = $subtotal_tl_full + $total_printing_tl + $tax_tl;
$grand_total_usd_equivalent = $grand_total_tl / $usd_rate;

require_once 'includes/head.php';
?>
<body class="bg-slate-50 dark:bg-slate-950">
    <?php require_once 'navbar.php'; ?>

    <main class="pt-32 pb-20">
        <div class="max-w-7xl mx-auto px-4 md:px-6">
            <div class="flex items-center justify-between mb-8">
                <h2 class="text-2xl font-bold flex items-center gap-2">
                    <span class="material-symbols-outlined">shopping_cart</span>
                    Alışveriş Sepetim
                </h2>
                <a href="kategoriler" class="text-sm font-bold text-sky-600 hover:underline flex items-center gap-1">
                    <span class="material-symbols-outlined text-sm">arrow_back</span>
                    Alışverişe Devam Et
                </a>
            </div>

            <?php if (empty($cart_items)): ?>
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-20 text-center rounded-xl">
                    <p class="text-slate-500 font-bold">Sepetinizde ürün bulunmamaktadır.</p>
                </div>
            <?php else: ?>
                <div class="flex flex-col lg:flex-row gap-4 xl:gap-8">
                    <!-- Ürün Listesi Tablosu -->
                    <div class="flex-1 min-w-0">
                        <table class="w-full table-fixed bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden">
                            <thead class="bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-800 text-xs text-slate-500 uppercase font-bold">
                                <tr>
                                    <th class="px-2 md:px-3 py-4 text-left w-[40%] md:w-auto">Ürün Detayı</th>
                                    <th class="px-2 md:px-3 py-4 text-center w-[25%] md:w-24">Adet</th>
                                    <th class="px-2 md:px-3 py-4 text-right hidden sm:table-cell w-[15%] md:w-28">Birim Fiyat</th>
                                    <th class="px-2 md:px-3 py-4 text-right w-[20%] md:w-28">Toplam</th>
                                    <th class="px-2 md:px-3 py-4 w-12"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                                <?php foreach ($cart_items as $item): ?>
                                <tr id="cart-row-<?= $item['cart_id'] ?>" class="hover:bg-slate-50/50 dark:hover:bg-slate-800/50 transition-colors">
                                    <td class="px-2 md:px-3 py-6 text-left">
                                        <div class="flex items-center gap-2 md:gap-4">
                                            <img src="<?= htmlspecialchars($item['img']) ?>" class="w-12 h-12 md:w-16 md:h-16 object-cover rounded-lg border border-slate-200 dark:border-slate-700 shrink-0">
                                            <div class="min-w-0">
                                                <a href="urun-<?= $item['url_slug'] ?>" class="font-bold text-xs md:text-sm text-slate-900 dark:text-white hover:text-sky-600 line-clamp-1 truncate block" title="<?= htmlspecialchars($item['name']) ?>"><?= htmlspecialchars($item['name']) ?></a>
                                                <p class="text-[9px] md:text-[10px] text-slate-500 font-bold mt-1">Kod: <?= $item['sku'] ?></p>
                                                <div id="print-info-<?= $item['cart_id'] ?>">
                                                    <?php if($item['printing_type']): ?>
                                                    <div class="flex flex-col gap-1 mt-2">
                                                        <div class="flex items-center gap-1 text-[9px] md:text-[10px] font-black text-sky-600 bg-sky-50 dark:bg-sky-900/30 px-2 py-0.5 rounded border border-sky-100 dark:border-sky-800 w-max uppercase break-all">
                                                            <span class="material-symbols-outlined text-[10px] md:text-xs">palette</span>
                                                            <span class="truncate"><?= $item['printing_type'] ?> (<?= $item['printing_side'] ?>)</span>
                                                        </div>
                                                        <?php if(!empty($item['printing_logo'])): ?>
                                                            <div class="flex items-center gap-1 text-[9px] text-slate-400 font-bold ml-1">
                                                                <span class="material-symbols-outlined text-xs">image</span>
                                                                Logo Yüklendi
                                                            </div>
                                                        <?php endif; ?>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>

                                                <?php 
                                                    $p_settings = json_decode($item['printing_settings'] ?? '{}', true);
                                                    $enabled_types = array_filter($p_settings['types'] ?? [], fn($t) => $t['enabled'] ?? false);
                                                    $has_print_config = count($enabled_types) > 0;
                                                    
                                                    $btn_text = 'Baskı Eklemek İster Misiniz?';
                                                    if ($has_print_config) {
                                                        $first_type = array_key_first($enabled_types);
                                                        $btn_text = $first_type . ' Eklemek İster Misiniz?';
                                                    }
                                                ?>
                                                <button id="edit-btn-<?= $item['cart_id'] ?>" 
                                                        onclick='openEditModal(<?= htmlspecialchars(json_encode($item), ENT_QUOTES, "UTF-8") ?>)' 
                                                        class="flex items-center gap-1 mt-3 text-[10px] font-black <?= $item['printing_type'] ? 'text-slate-400 hover:text-sky-600' : 'text-amber-600 bg-amber-50 dark:bg-amber-900/20 px-2 py-1 rounded border border-amber-100 dark:border-amber-800 hover:bg-amber-100 transition-all' ?> transition-colors uppercase">
                                                    <span class="material-symbols-outlined text-xs"><?= $item['printing_type'] ? 'edit' : 'add_circle' ?></span>
                                                    <span><?= $item['printing_type'] ? 'Baskıyı Düzenle' : $btn_text ?></span>
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-2 md:px-3 py-6 text-center">
                                        <div class="flex items-center justify-center">
                                            <div class="flex items-center border border-slate-200 dark:border-slate-700 rounded-lg bg-white dark:bg-slate-800 scale-[0.85] md:scale-100">
                                                <button onclick="updateQty(<?= $item['cart_id'] ?>, -1)" class="px-2 md:px-3 py-1 md:py-2 text-slate-400 hover:text-sky-600 transition-colors"><span class="material-symbols-outlined text-xs md:text-sm">remove</span></button>
                                                <input type="number" id="qty-<?= $item['cart_id'] ?>" value="<?= $item['quantity'] ?>" 
                                                       data-min="<?= max(1, intval($item['min_satis_adeti'] ?? 1)) ?>"
                                                       data-step="<?= max(1, intval($item['step'] ?? 1)) ?>"
                                                       onchange="updateQty(<?= $item['cart_id'] ?>, 0)"
                                                       class="w-8 md:w-12 text-center border-none bg-transparent font-bold text-xs md:text-sm p-0 focus:ring-0">
                                                <button onclick="updateQty(<?= $item['cart_id'] ?>, 1)" class="px-2 md:px-3 py-1 md:py-2 text-slate-400 hover:text-sky-600 transition-colors"><span class="material-symbols-outlined text-xs md:text-sm">add</span></button>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-2 md:px-4 py-6 text-right hidden sm:table-cell">
                                        <span class="text-sm font-bold text-slate-600 dark:text-slate-400">
                                            <?= ($item['currency'] == 'USD' ? '$' : '') . formatPrice(parsePrice($item['price'])) . ($item['currency'] != 'USD' ? ' ₺' : '') ?>
                                        </span>
                                    </td>
                                    <td class="px-2 md:px-4 py-6 text-right">
                                        <?php 
                                            $raw_p = parsePrice($item['price']);
                                            $row_total = $raw_p * $item['quantity'];
                                            $p_total_tl = $row_total;
                                            if($item['currency'] == 'USD') $p_total_tl *= $usd_rate;
                                            $p_total_tl += floatval($item['printing_price'] ?? 0);
                                        ?>
                                        <div class="flex flex-col items-end">
                                            <span class="font-bold text-slate-900 dark:text-white row-price"
                                                  data-unit-price="<?= $raw_p ?>" 
                                                  data-quantity="<?= $item['quantity'] ?>"
                                                  data-print-price="<?= $item['printing_price'] ?>" 
                                                  data-currency="<?= $item['currency'] ?>"
                                                  id="row-price-<?= $item['cart_id'] ?>">
                                                <?= ($item['currency'] == 'USD' ? '$ ' : '') . formatPrice($row_total) . ($item['currency'] != 'USD' ? ' ₺' : '') ?>
                                            </span>
                                            <span class="text-[10px] font-bold text-slate-400 row-tl-eq" id="row-tl-eq-<?= $item['cart_id'] ?>">
                                                <?php 
                                                    $row_tl_only = ($item['currency'] == 'USD') ? ($row_total * $usd_rate) : $row_total;
                                                ?>
                                                (≈ ₺ <?= formatPrice($row_tl_only) ?>)
                                            </span>
                                        </div>
                                    </td>
                                    <td class="px-2 md:px-4 py-6 text-right">
                                        <button onclick="confirmRemove(<?= $item['cart_id'] ?>)" class="text-slate-300 hover:text-red-500 transition-colors">
                                            <span class="material-symbols-outlined text-lg">delete</span>
                                        </button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Sipariş Özeti (Sağ Taraf) -->
                    <div class="w-full lg:w-72 xl:w-80 shrink-0 sticky top-28">
                        <div class="bg-white dark:bg-slate-900 border-2 border-slate-100 dark:border-slate-800 p-6 rounded-xl shadow-sm">
                            <h3 class="text-lg font-black mb-6 pb-4 border-b-2 border-sky-600 uppercase tracking-tighter">Sipariş Özeti</h3>
                            
                            <!-- Mini Liste -->
                            <div class="space-y-3 mb-6 max-h-48 overflow-y-auto no-scrollbar">
                                <?php foreach ($cart_items as $mi): ?>
                                <div class="flex items-center gap-3 p-2 bg-slate-50 dark:bg-slate-800 rounded-lg border border-slate-100 dark:border-slate-700">
                                    <img src="<?= htmlspecialchars($mi['img']) ?>" class="w-10 h-10 object-cover rounded shadow-sm">
                                    <div class="flex-1 min-w-0">
                                        <p class="text-[10px] font-bold text-slate-900 dark:text-white truncate uppercase"><?= htmlspecialchars($mi['name']) ?></p>
                                        <p class="text-[9px] font-bold text-slate-400"><?= $mi['quantity'] ?> Adet</p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>

                            <div class="space-y-3 mb-6">
                                    <span class="text-slate-500 font-bold uppercase text-[9px]">Ürünler (USD)</span>
                                    <span class="font-bold text-slate-700 dark:text-slate-300" id="subtotal-usd-text">$ <?= formatPrice($subtotal_usd) ?></span>
                                </div>
                                <div class="flex justify-between text-xs">
                                    <span class="text-slate-500 font-bold uppercase text-[9px]">Ürünler (TL Karşılığı)</span>
                                    <span class="font-bold text-slate-700 dark:text-slate-300" id="subtotal-tl-text">₺ <?= formatPrice($subtotal_tl_full) ?></span>
                                </div>

                                <div class="flex justify-between items-center text-xs p-3 bg-emerald-50 dark:bg-emerald-950/20 rounded-lg border border-emerald-100 dark:border-emerald-800">
                                    <span class="text-emerald-700 dark:text-emerald-400 font-bold uppercase text-[9px]">Toplam Baskı Ücreti</span>
                                    <span class="font-bold text-emerald-700 dark:text-emerald-400" id="total-printing-val">₺ <?= formatPrice($total_printing_tl) ?></span>
                                </div>

                                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-between text-xs">
                                    <span class="text-slate-500 font-bold uppercase text-[9px]">KDV Toplamı</span>
                                    <span class="font-bold text-slate-400" id="tax-total-text">₺ <?= formatPrice($tax_tl) ?></span>
                                </div>

                                <div class="pt-5 border-t-2 border-slate-100 dark:border-slate-800">
                                    <div class="rounded-3xl border border-sky-600/10 bg-sky-600/[0.03] p-5 space-y-4">
                                        <div class="flex items-center justify-between">
                                            <div class="space-y-1">
                                                <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Net Ödenen Tutar</p>
                                                <p class="text-2xl font-black text-sky-600 leading-none" id="grand-total-tl-text">₺ <?= formatPrice($grand_total_tl) ?></p>
                                                <p class="text-[10px] font-bold text-slate-400 mt-1" id="grand-total-usd-text">≈ $ <?= formatPrice($grand_total_usd_equivalent) ?></p>
                                            </div>
                                            <div class="w-12 h-12 rounded-2xl bg-sky-600 text-white flex items-center justify-center shadow-lg shadow-sky-600/20 shrink-0">
                                                <span class="material-symbols-outlined notranslate" translate="no">wallet</span>
                                            </div>
                                        </div>
                                        
                                        <div class="pt-4 border-t border-sky-600/5 flex flex-col sm:items-center justify-between gap-3">
                                            <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-white dark:bg-slate-900 rounded-xl border border-slate-100 dark:border-slate-800 shadow-sm self-start sm:self-auto">
                                                <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest leading-none">Kur:</span>
                                                <span class="text-[10px] font-black text-sky-600 leading-none" id="current-usd-rate-text">1 USD = ₺ <?= number_format($usd_rate, 4, ',', '.') ?></span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <a href="odeme" class="block w-full bg-sky-600 text-white text-center py-4 rounded-xl font-bold hover:bg-sky-700 transition-all shadow-lg shadow-sky-600/20 active:scale-[0.98]">
                                ÖDEMEYE GEÇ
                            </a>
                            
                            <button type="button" onclick="history.back()" class="w-full mt-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors flex items-center justify-center gap-1">
                                <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                                <span>Sepete Dön</span>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <?php require_once 'includes/footer.php'; ?>

    <!-- Quick Edit Modal -->
    <div id="edit-options-modal" class="hidden fixed inset-0 z-[9999] bg-slate-900/50 backdrop-blur-md items-center justify-center p-6">
        <div class="bg-white dark:bg-slate-900 w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden border border-slate-200 dark:border-slate-800 animate-fade-in-up">
            <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800 border-b border-slate-100 dark:border-slate-700 flex items-center justify-between">
                <h4 class="text-sm font-black uppercase tracking-widest text-slate-900 dark:text-white">Seçenekleri Düzenle</h4>
                <button onclick="closeEditModal()" class="text-slate-400 hover:text-slate-900 dark:hover:text-white transition-colors">
                    <span class="material-symbols-outlined">close</span>
                </button>
            </div>
            <div class="p-6">
                <div id="edit-modal-product-info" class="flex items-center gap-4 mb-6 pb-6 border-b border-slate-100 dark:border-slate-800">
                    <img id="m-prod-img" src="" class="w-14 h-14 object-cover rounded-lg">
                    <div>
                        <p id="m-prod-name" class="text-sm font-bold"></p>
                        <p id="m-prod-sku" class="text-[10px] text-slate-400 font-bold uppercase"></p>
                    </div>
                </div>

                <form id="edit-options-form" class="space-y-6">
                    <input type="hidden" id="m-cart-id">
                    <input type="hidden" id="m-prod-id">
                    
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-bold uppercase tracking-widest text-slate-500">Baskı Hizmeti</label>
                        <label class="flex items-center cursor-pointer">
                            <input type="checkbox" id="m-wants-printing" class="sr-only peer" onchange="toggleModalPrinting(this.checked)">
                            <div class="relative w-12 h-6 bg-slate-200 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-6 peer-checked:after:border-white after:content-[''] after:absolute after:top-[3px] after:left-[3px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-[18px] after:w-[18px] after:transition-all after:duration-300 after:shadow-sm peer-checked:bg-sky-600"></div>
                        </label>
                    </div>

                    <div id="m-printing-panel" class="space-y-4 pt-2 hidden">
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Baskı Türü</label>
                                <select id="m-print-type" onchange="calcModalPrice()" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2.5 rounded-xl text-xs font-bold focus:border-sky-600 outline-none transition-all">
                                    <!-- Dinamik dolacak -->
                                </select>
                            </div>
                            <div>
                                <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Yön Seçimi</label>
                                <select id="m-print-side" onchange="calcModalPrice()" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-3 py-2.5 rounded-xl text-xs font-bold focus:border-sky-600 outline-none transition-all">
                                    <!-- Dinamik dolacak -->
                                </select>
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Baskı Metni</label>
                            <input type="text" id="m-print-text" placeholder="Baskı metni..." class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-4 py-3 rounded-xl text-xs font-medium focus:border-sky-600 outline-none transition-all">
                        </div>

                        <div id="m-print-info-box" class="hidden p-3 bg-slate-50 dark:bg-slate-800/50 rounded-xl border border-slate-100 dark:border-slate-800">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="material-symbols-outlined text-[14px] text-slate-400">info</span>
                                <span class="text-[9px] font-black uppercase tracking-wider text-slate-500">Baskı Tarifesi</span>
                            </div>
                            <p id="m-print-info-text" class="text-[10px] font-bold text-slate-600 dark:text-slate-400 leading-relaxed"></p>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1.5 ml-1">Baskı Logosu</label>
                            <div class="relative group">
                                <input type="file" id="m-print-logo" accept="image/*" class="hidden" onchange="updateFileName(this)">
                                <label for="m-print-logo" class="flex items-center justify-between w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 px-4 py-3 rounded-xl text-xs font-medium cursor-pointer hover:border-sky-600 transition-all">
                                    <span id="m-logo-name" class="text-slate-400 italic">Logo seçilmedi...</span>
                                    <span class="material-symbols-outlined text-sm text-sky-600">upload_file</span>
                                </label>
                                <button type="button" id="m-remove-logo-btn" onclick="clearLogo()" class="hidden absolute -right-2 -top-2 w-5 h-5 bg-red-500 text-white rounded-full flex items-center justify-center shadow-lg hover:scale-110 transition-transform">
                                    <span class="material-symbols-outlined text-[12px]">close</span>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center justify-between p-4 bg-sky-50 dark:bg-sky-900/20 rounded-2xl border border-sky-100 dark:border-sky-800 mt-4">
                            <div class="flex items-center gap-2 text-sky-600 dark:text-sky-400">
                                <span class="material-symbols-outlined text-sm">payments</span>
                                <span class="text-[10px] font-black uppercase tracking-widest">Ek Baskı Ücreti</span>
                            </div>
                            <span id="m-display-print-price" class="text-sm font-black text-sky-600">0.00 TL</span>
                        </div>
                    </div>

                    <button type="button" onclick="saveOptions()" class="w-full bg-sky-600 text-white font-black py-4 rounded-xl uppercase text-xs tracking-widest shadow-xl shadow-sky-600/30 hover:bg-sky-700 transition-all active:scale-[0.98]">
                        DEĞİŞİKLİKLERİ KAYDET
                    </button>
                </form>
            </div>
        </div>
    </div>

    <?php require_once 'includes/footer_scripts.php'; ?>

    <script>
        const usdRate = <?= $usd_rate ?>;
        const csrfToken = '<?= get_csrf_token() ?>';

        async function updateQty(cartId, delta) {
            const input = document.getElementById('qty-' + cartId);
            const min = parseInt(input.dataset.min);
            const step = parseInt(input.dataset.step);
            let newVal = parseInt(input.value) + delta;
            if (newVal < min) newVal = min;
            
            const formData = new FormData();
            formData.append('action', 'update');
            formData.append('item_id', cartId);
            formData.append('quantity', newVal);
            formData.append('csrf_token', csrfToken);

            try {
                const res = await fetch('actions/cart_update.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    input.value = data.normalized_qty;
                    const rowPriceEl = document.getElementById('row-price-' + cartId);
                    const unitP = parseFloat(rowPriceEl.dataset.unitPrice);
                    const curr = rowPriceEl.dataset.currency;
                    
                    const newRowTotal = unitP * data.normalized_qty;
                    rowPriceEl.textContent = (curr === 'USD' ? '$ ' : '') + formatP(newRowTotal) + (curr !== 'USD' ? ' ₺' : '');
                    rowPriceEl.dataset.printPrice = data.new_printing_price;
                    rowPriceEl.dataset.quantity = data.normalized_qty;
                    
                    let tlOnly = newRowTotal;
                    if(curr === 'USD') tlOnly *= usdRate;
                    document.getElementById('row-tl-eq-' + cartId).textContent = '(≈ ₺ ' + formatP(tlOnly) + ')';
                    
                    recalculateGrandTotal();
                } else {
                    showToast('Hata', data.message, 'error');
                    input.value = input.defaultValue;
                }
            } catch (e) {
                showToast('Hata', 'Bir sorun oluştu.', 'error');
            }
        }

        function recalculateGrandTotal() {
            let totalTl = 0;
            let totalUsd = 0;
            let totalPrinting = 0;

            document.querySelectorAll('.row-price').forEach(el => {
                const unitP = parseFloat(el.dataset.unitPrice) || 0;
                const qty = parseInt(el.dataset.quantity) || 0;
                const curr = el.dataset.currency;
                const printP = parseFloat(el.dataset.printPrice || 0);
                
                const rowTotal = unitP * qty;
                if (curr === 'USD') totalUsd += rowTotal;
                else totalTl += rowTotal;
                
                totalPrinting += printP;
            });

            const subTLFull = totalTl + (totalUsd * usdRate);
            const tax = (subTLFull + totalPrinting) * 0.20;
            const grandTl = subTLFull + totalPrinting + tax;
            const grandUsd = grandTl / usdRate;

            if (document.getElementById('subtotal-usd-text')) document.getElementById('subtotal-usd-text').textContent = '$ ' + formatP(totalUsd);
            if (document.getElementById('subtotal-tl-text')) document.getElementById('subtotal-tl-text').textContent = '₺ ' + formatP(subTLFull);
            if (document.getElementById('total-printing-val')) document.getElementById('total-printing-val').textContent = '₺ ' + formatP(totalPrinting);
            if (document.getElementById('tax-total-text')) document.getElementById('tax-total-text').textContent = '₺ ' + formatP(tax);
            if (document.getElementById('grand-total-tl-text')) document.getElementById('grand-total-tl-text').textContent = '₺ ' + formatP(grandTl);
            if (document.getElementById('grand-total-usd-text')) document.getElementById('grand-total-usd-text').textContent = '$ ' + formatP(grandUsd);
        }

        function formatP(v) { return new Intl.NumberFormat('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(v); }

        function confirmRemove(cartId) {
            Swal.fire({
                title: 'Emin misiniz?',
                text: "Ürün sepetten çıkarılacak.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Evet, Sil',
                cancelButtonText: 'Vazgeç'
            }).then((r) => { if (r.isConfirmed) removeFromCart(cartId); });
        }

        async function removeFromCart(cartId) {
            const fd = new FormData();
            fd.append('action', 'remove');
            fd.append('item_id', cartId);
            fd.append('csrf_token', csrfToken);
            try {
                const res = await fetch('actions/cart_update.php', { method: 'POST', body: fd });
                const data = await res.json();
                if (data.success) {
                    document.getElementById('cart-row-' + cartId).remove();
                    recalculateGrandTotal();
                    if (data.cart_count === 0) location.reload();
                }
            } catch (e) {}
        }

        // Edit Modal Logic
        let modalCurrentItem = null;

        function openEditModal(item) {
            modalCurrentItem = item;
            // Formu ve logoyu temizle
            document.getElementById('m-print-logo').value = '';
            document.getElementById('m-remove-logo-btn').classList.add('hidden');
            document.getElementById('m-remove-logo-btn').classList.remove('flex');

            document.getElementById('m-cart-id').value = item.cart_id;
            document.getElementById('m-prod-id').value = item.product_id;
            document.getElementById('m-prod-img').src = item.img;
            document.getElementById('m-prod-name').textContent = item.name;
            document.getElementById('m-prod-sku').textContent = 'Kod: ' + item.sku;
            
            const printTypeSelect = document.getElementById('m-print-type');
            printTypeSelect.innerHTML = '';
            
            const pSettings = typeof item.printing_settings === 'string' ? JSON.parse(item.printing_settings || '{}') : (item.printing_settings || {});
            const types = pSettings.types || {};
            let hasAny = false;

            for (const [tName, tData] of Object.entries(types)) {
                if (tData.enabled) {
                    hasAny = true;
                    const opt = document.createElement('option');
                    opt.value = tName;
                    opt.textContent = tName;
                    if (item.printing_type === tName) opt.selected = true;
                    printTypeSelect.appendChild(opt);
                }
            }
            
            if (!hasAny) {
                const defaults = ['Lazer Baskı', 'UV Baskı', 'Serigrafi Baskı', 'Tampon Baskı', 'Nakış', 'DTF Baskı', 'Sıcak Baskı', 'Gofre Baskı'];
                defaults.forEach(t => {
                    const opt = document.createElement('option');
                    opt.value = t;
                    opt.textContent = t;
                    if (item.printing_type === t) opt.selected = true;
                    printTypeSelect.appendChild(opt);
                });
            }

            // Baskı türü değiştikçe yönleri güncellemek için onchange ekle
            printTypeSelect.onchange = () => {
                updateModalPrintSides();
                calcModalPrice();
            };

            document.getElementById('m-wants-printing').checked = !!item.printing_type;
            document.getElementById('m-print-text').value = item.printing_text || '';
            
            // Logo kontrolü
            if (item.printing_logo) {
                const logoName = item.printing_logo.split('/').pop();
                document.getElementById('m-logo-name').textContent = logoName;
                document.getElementById('m-logo-name').classList.remove('text-slate-400', 'italic');
                document.getElementById('m-logo-name').classList.add('text-sky-600', 'font-bold');
                document.getElementById('m-remove-logo-btn').classList.remove('hidden');
                document.getElementById('m-remove-logo-btn').classList.add('flex');
            } else {
                document.getElementById('m-logo-name').textContent = 'Logo seçilmedi...';
                document.getElementById('m-logo-name').classList.add('text-slate-400', 'italic');
                document.getElementById('m-logo-name').classList.remove('text-sky-600', 'font-bold');
                document.getElementById('m-remove-logo-btn').classList.add('hidden');
            }

            toggleModalPrinting(!!item.printing_type);
            updateModalPrintSides(item.printing_side);
            calcModalPrice();
            
            const modal = document.getElementById('edit-options-modal');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function updateModalPrintSides(selectedSide = null) {
            if(!modalCurrentItem) return;
            const type = document.getElementById('m-print-type').value;
            const sideSelect = document.getElementById('m-print-side');
            sideSelect.innerHTML = '';

            const pSettings = typeof modalCurrentItem.printing_settings === 'string' ? JSON.parse(modalCurrentItem.printing_settings || '{}') : (modalCurrentItem.printing_settings || {});
            const tData = (pSettings.types || {})[type];

            if (tData && tData.tiers) {
                const labels = [...new Set(tData.tiers.map(t => t.label))];
                labels.forEach(l => {
                    const opt = document.createElement('option');
                    opt.value = l;
                    opt.textContent = l;
                    if (selectedSide === l) opt.selected = true;
                    sideSelect.appendChild(opt);
                });
            } else {
                ['Tek Yön', 'Çift Yön'].forEach(l => {
                    const opt = document.createElement('option');
                    opt.value = l;
                    opt.textContent = l;
                    if (selectedSide === l) opt.selected = true;
                    sideSelect.appendChild(opt);
                });
            }
        }

        function closeEditModal() {
            const modal = document.getElementById('edit-options-modal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
            // Reset input values
            document.getElementById('m-print-logo').value = '';
            document.getElementById('m-logo-name').textContent = 'Logo seçilmedi...';
            document.getElementById('m-logo-name').classList.add('text-slate-400', 'italic');
            document.getElementById('m-logo-name').classList.remove('text-sky-600', 'font-bold');
            document.getElementById('m-remove-logo-btn').classList.add('hidden');
        }

        function toggleModalPrinting(s) {
            document.getElementById('m-printing-panel').classList.toggle('hidden', !s);
            calcModalPrice();
        }

        function updateFileName(input) {
            const nameEl = document.getElementById('m-logo-name');
            if (input.files && input.files[0]) {
                nameEl.textContent = input.files[0].name;
                nameEl.classList.remove('text-slate-400', 'italic');
                nameEl.classList.add('text-sky-600', 'font-bold');
                document.getElementById('m-remove-logo-btn').classList.remove('hidden');
                document.getElementById('m-remove-logo-btn').classList.add('flex');
            } else {
                nameEl.textContent = 'Logo seçilmedi...';
                nameEl.classList.add('text-slate-400', 'italic');
                nameEl.classList.remove('text-sky-600', 'font-bold');
                document.getElementById('m-remove-logo-btn').classList.add('hidden');
            }
        }

        function clearLogo() {
            const input = document.getElementById('m-print-logo');
            input.value = '';
            updateFileName(input);
        }

        function calcModalPrice() {
            if(!modalCurrentItem) return;
            const q = parseInt(document.getElementById('qty-' + modalCurrentItem.cart_id).value) || 0;
            const wants = document.getElementById('m-wants-printing').checked;
            const type = document.getElementById('m-print-type').value;
            const side = document.getElementById('m-print-side').value;
            let pr = 0;
            let info = "";

            if(wants) {
                document.getElementById('m-print-info-box').classList.remove('hidden');
                const pSettings = typeof modalCurrentItem.printing_settings === 'string' ? JSON.parse(modalCurrentItem.printing_settings || '{}') : (modalCurrentItem.printing_settings || {});
                const tData = (pSettings.types || {})[type];
                
                if (tData && tData.tiers) {
                    let bestTier = null;
                    for (let tier of tData.tiers) {
                        if (q >= tier.min && q <= tier.max && tier.label === side) {
                            bestTier = tier;
                            break;
                        }
                    }
                    if (bestTier) {
                        pr = (bestTier.type === 'fixed') ? parseFloat(bestTier.price) : (parseFloat(bestTier.price) * q);
                        info = `Seçilen Tarife: ${bestTier.label} (${bestTier.min}-${bestTier.max} Adet) - ${formatP(bestTier.price)} TL ${bestTier.type === 'unit' ? 'x Adet' : '(Sabit)'}`;
                    } else {
                        // Eğer adet aralığına girmeyen bir durum varsa (örneğin min altında)
                        pr = 0;
                        info = "Bu adet için tarife bulunamadı.";
                    }
                } else {
                    // Fallback (Basit Hesaplama)
                    const defaults = {'Lazer Baskı':750,'UV Baskı':750,'Serigrafi Baskı':750,'Tampon Baskı':750,'Nakış':750,'DTF Baskı':750,'Sıcak Baskı':750,'Gofre Baskı':750};
                    let setup = defaults[type] || 750;
                    let unit = (type.includes('Nakış') || type.includes('DTF')) ? 35 : 20;

                    if (side.includes('Tek Yön')) {
                        pr = (q <= 30) ? setup : (unit * q);
                        info = `1-30 Adet: ${formatP(setup)} TL (Sabit) / 31+ Adet: ${formatP(unit)} TL x Adet`;
                    } else {
                        pr = (q <= 30) ? (setup * 2) : (unit * 2 * q);
                        info = `1-30 Adet: ${formatP(setup * 2)} TL (Sabit) / 31+ Adet: ${formatP(unit * 2)} TL x Adet`;
                    }
                }
            } else {
                document.getElementById('m-print-info-box').classList.add('hidden');
            }

            document.getElementById('m-print-info-text').textContent = info;
            document.getElementById('m-display-print-price').textContent = formatP(pr) + ' TL';
        }

        async function saveOptions() {
            const btn = document.querySelector('#edit-options-form button[onclick="saveOptions()"]');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = 'KAYDEDİLİYOR...';
            }

            const formData = new FormData();
            formData.append('action', 'update_options');
            formData.append('csrf_token', csrfToken);
            formData.append('item_id', document.getElementById('m-cart-id').value);
            
            if (document.getElementById('m-wants-printing').checked) {
                formData.append('printing_type', document.getElementById('m-print-type').value);
                formData.append('printing_side', document.getElementById('m-print-side').value);
                formData.append('printing_text', document.getElementById('m-print-text').value);
                
                const logoFile = document.getElementById('m-print-logo').files[0];
                if (logoFile) {
                    formData.append('printing_logo', logoFile);
                }
            } else {
                formData.append('printing_type', '');
                formData.append('printing_side', '');
                formData.append('printing_text', '');
            }

            try {
                const res = await fetch('actions/cart_update.php', { method: 'POST', body: formData });
                const d = await res.json();
                if (d.success) {
                    closeEditModal();
                    showToast('Başarılı', 'Seçenekler güncellendi.', 'success');
                    
                    // DOM güncelleme
                    const cartId = document.getElementById('m-cart-id').value;
                    const rowPriceEl = document.getElementById('row-price-' + cartId);
                    if (rowPriceEl) {
                        rowPriceEl.dataset.printPrice = d.new_printing_price;
                        recalculateGrandTotal();
                    }

                    const infoContainer = document.getElementById('print-info-' + cartId);
                    if (infoContainer) {
                        const wants = document.getElementById('m-wants-printing').checked;
                        const type = document.getElementById('m-print-type').value;
                        const side = document.getElementById('m-print-side').value;
                        const hasLogo = document.getElementById('m-print-logo').files.length > 0 || (modalCurrentItem && modalCurrentItem.printing_logo);

                        if (wants && type) {
                            infoContainer.innerHTML = `
                                <div class="flex flex-col gap-1 mt-2">
                                    <div class="flex items-center gap-1 text-[9px] md:text-[10px] font-black text-sky-600 bg-sky-50 dark:bg-sky-900/30 px-2 py-0.5 rounded border border-sky-100 dark:border-sky-800 w-max uppercase break-all">
                                        <span class="material-symbols-outlined text-[10px] md:text-xs">palette</span>
                                        <span class="truncate">${type} (${side})</span>
                                    </div>
                                    ${hasLogo ? `
                                        <div class="flex items-center gap-1 text-[9px] text-slate-400 font-bold ml-1">
                                            <span class="material-symbols-outlined text-xs">image</span>
                                            Logo Yüklendi
                                        </div>
                                    ` : ''}
                                </div>
                            `;
                    const editBtn = document.getElementById('edit-btn-' + cartId);
                    if (editBtn) {
                        const wants = document.getElementById('m-wants-printing').checked;
                        const icon = editBtn.querySelector('.material-symbols-outlined');
                        const label = editBtn.querySelector('span:not(.material-symbols-outlined)');
                        
                        if (wants) {
                            editBtn.classList.remove('text-amber-600', 'bg-amber-50', 'dark:bg-amber-900/20', 'px-2', 'py-1', 'border', 'border-amber-100', 'dark:border-amber-800', 'hover:bg-amber-100');
                            editBtn.classList.add('text-slate-400', 'hover:text-sky-600');
                            if (icon) icon.textContent = 'edit';
                            if (label) label.textContent = 'Baskıyı Düzenle';
                        } else {
                            editBtn.classList.add('text-amber-600', 'bg-amber-50', 'dark:bg-amber-900/20', 'px-2', 'py-1', 'border', 'border-amber-100', 'dark:border-amber-800', 'hover:bg-amber-100');
                            editBtn.classList.remove('text-slate-400', 'hover:text-sky-600');
                            if (icon) icon.textContent = 'add_circle';
                            if (label) label.textContent = 'Baskı Eklemek İster Misiniz?';
                        }
                    }
                    
                    // Sayfa yenilemeye gerek kalmadı
                } else {
                    showToast('Hata', d.message, 'error');
                }
            } catch (e) {
                showToast('Hata', 'Bir sorun oluştu.', 'error');
            } finally {
                btn.disabled = false;
                btn.innerHTML = 'DEĞİŞİKLİKLERİ KAYDET';
            }
        }
    </script>
</body>
</html>
