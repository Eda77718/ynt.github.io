<?php
require_once "core/config.php";
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

if (!isset($_SESSION['user_id'])) {
    header("Location: giris.php");
    exit;
}

$user_id = intval($_SESSION['user_id']);
$user_stmt = $conn->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
$user_stmt->bind_param("i", $user_id);
$user_stmt->execute();
$user = $user_stmt->get_result()->fetch_assoc();

// Sepet ürünlerini çek (Baskı detaylarıyla birlikte)
$cart_res = $conn->query("
    SELECT ci.id as cart_id, ci.quantity, ci.printing_type, ci.printing_side, ci.printing_price,
           p.id as product_id, p.name, p.img, p.price, p.currency, p.sku, p.url_slug
    FROM cart_items ci
    JOIN products p ON ci.product_id = p.id
    WHERE ci.user_id = $user_id
    ORDER BY ci.added_at DESC
");
$cart_items = [];
$total_printing_tl = 0;
while ($row = $cart_res->fetch_assoc()) {
    $cart_items[] = $row;
    $total_printing_tl += floatval($row['printing_price'] ?? 0);
}

if (empty($cart_items)) {
    header("Location: sepet");
    exit;
}

// Döviz kuru (TCMB Entegre)
$usd_rate = getUsdRate($conn);

$subtotal_usd = 0; $subtotal_tl = 0;
foreach ($cart_items as $item) {
    $p = parsePrice($item['price']);
    if ($item['currency'] === 'USD') $subtotal_usd += $p * $item['quantity'];
    else                              $subtotal_tl  += $p * $item['quantity'];
}

$subtotal_tl_net = $subtotal_tl;
$subtotal_usd_net = $subtotal_usd;
$subtotal_tl_full = $subtotal_tl_net + ($subtotal_usd_net * $usd_rate);
$tax_tl = ($subtotal_tl_full + $total_printing_tl) * 0.20;
$grand_total_tl = $subtotal_tl_full + $total_printing_tl + $tax_tl;
$grand_total_usd_equivalent = $grand_total_tl / $usd_rate;

// Adresler
$addr_res = $conn->query("SELECT * FROM user_addresses WHERE user_id = $user_id ORDER BY id DESC");
$user_addresses = [];
while ($row = $addr_res->fetch_assoc()) $user_addresses[] = $row;

require_once "includes/head.php";
?>
<body class="bg-slate-50 dark:bg-slate-950">
    <?php require_once 'navbar.php'; ?>

    <main class="pt-32 pb-20">
        <div class="max-w-7xl mx-auto px-6">
            <div class="flex flex-col md:flex-row md:items-center justify-between mb-10 gap-6">
                <div>
                    <h2 id="page-title" class="text-2xl font-bold text-slate-900 dark:text-white uppercase">Teslimat Bilgileri</h2>
                    <p id="page-subtitle" class="text-sm text-slate-500 font-medium">Lütfen teslimat ve fatura bilgilerinizi kontrol edin.</p>
                </div>
                <!-- Basit Stepper -->
                <div class="flex items-center gap-4 bg-white dark:bg-slate-900 px-6 py-3 rounded-xl border border-slate-200 dark:border-slate-800 shadow-sm">
                    <div class="flex items-center gap-2">
                        <span id="step-dot-1" class="w-8 h-8 rounded-full bg-sky-600 text-white flex items-center justify-center font-bold text-sm">1</span>
                        <span class="text-xs font-bold text-sky-600 uppercase">Bilgiler</span>
                    </div>
                    <div class="w-8 h-px bg-slate-200"></div>
                    <div class="flex items-center gap-2 opacity-30" id="step-indicator-2">
                        <span id="step-dot-2" class="w-8 h-8 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center font-bold text-sm">2</span>
                        <span class="text-xs font-bold text-slate-400 uppercase">Ödeme</span>
                    </div>
                </div>
            </div>

            <div class="flex flex-col lg:flex-row gap-8 items-start">
                <!-- Sol: Form Alanı -->
                <div class="flex-1 space-y-6 w-full">
                    <form id="odeme-form" onsubmit="submitOrder(event)" novalidate>
                        <?php csrf_field(); ?>
                        
                        <!-- ADIM 1: ADRES VE FATURA -->
                        <div id="step-1-content" class="space-y-6">
                            <!-- Fatura Tipi -->
                            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-8 rounded-xl shadow-sm">
                                <h3 class="text-sm font-black mb-6 uppercase tracking-widest border-b border-slate-100 dark:border-slate-800 pb-4">Fatura Tipi</h3>
                                <div class="grid grid-cols-2 gap-4">
                                    <label class="cursor-pointer group">
                                        <input type="radio" name="billing_type" value="individual" class="sr-only peer" checked onchange="toggleBillingType('individual')">
                                        <div class="p-4 border-2 border-slate-100 dark:border-slate-800 rounded-lg text-center peer-checked:border-sky-600 peer-checked:bg-sky-50 transition-all">
                                            <span class="font-bold text-sm uppercase">Bireysel</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer group">
                                        <input type="radio" name="billing_type" value="corporate" class="sr-only peer" onchange="toggleBillingType('corporate')">
                                        <div class="p-4 border-2 border-slate-100 dark:border-slate-800 rounded-lg text-center peer-checked:border-sky-600 peer-checked:bg-sky-50 transition-all">
                                            <span class="font-bold text-sm uppercase">Kurumsal</span>
                                        </div>
                                    </label>
                                </div>
                                <div id="corporate-fields" class="hidden mt-6 space-y-4 pt-6 border-t border-slate-100 dark:border-slate-800">
                                    <input type="text" name="company_name" placeholder="Firma Ünvanı" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold">
                                    <div class="grid grid-cols-2 gap-4">
                                        <input type="text" name="tax_office" placeholder="Vergi Dairesi" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold">
                                        <input type="text" name="tax_no" placeholder="Vergi No" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold">
                                    </div>
                                </div>
                            </div>

                            <!-- Teslimat Adresi -->
                            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-8 rounded-xl shadow-sm">
                                <h3 class="text-sm font-black mb-6 uppercase tracking-widest border-b border-slate-100 dark:border-slate-800 pb-4">Teslimat Adresi</h3>
                                
                                <?php if(!empty($user_addresses)): ?>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                                    <?php foreach($user_addresses as $addr): ?>
                                    <label class="cursor-pointer relative group">
                                        <input type="radio" name="address_id" value="<?= $addr['id'] ?>" class="sr-only peer" onchange="toggleNewAddressForm(false)">
                                        <div class="p-4 border-2 border-slate-100 dark:border-slate-800 rounded-lg min-h-[100px] peer-checked:border-sky-600 peer-checked:bg-sky-50 transition-all">
                                            <div class="flex justify-between items-start mb-1">
                                                <span class="text-[9px] font-black uppercase text-slate-400"><?= htmlspecialchars($addr['label']) ?></span>
                                                <span class="material-symbols-outlined text-sky-600 opacity-0 peer-checked:opacity-100">check_circle</span>
                                            </div>
                                            <p class="text-sm font-bold text-slate-800 dark:text-slate-200"><?= htmlspecialchars($addr['first_name'] . ' ' . $addr['last_name']) ?></p>
                                            <p class="text-[11px] text-slate-500 mt-1 line-clamp-2"><?= htmlspecialchars($addr['address']) ?>, <?= $addr['district'] ?>/<?= $addr['city'] ?></p>
                                        </div>
                                    </label>
                                    <?php endforeach; ?>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="address_id" value="new" class="sr-only peer" onchange="toggleNewAddressForm(true)">
                                        <div class="p-4 border-2 border-dashed border-slate-300 rounded-lg flex flex-col items-center justify-center text-center space-y-2 hover:border-sky-600 transition-all peer-checked:border-sky-600 peer-checked:bg-sky-50">
                                            <span class="material-symbols-outlined text-slate-400">add_location</span>
                                            <span class="text-[10px] font-black uppercase text-slate-500">Yeni Adres Ekle</span>
                                        </div>
                                    </label>
                                </div>
                                <?php endif; ?>

                                <div id="new-address-fields" class="<?= !empty($user_addresses) ? 'hidden' : '' ?> space-y-4">
                                    <div class="grid grid-cols-2 gap-4">
                                        <input type="text" name="first_name" placeholder="Ad" value="<?= htmlspecialchars($user['first_name'] ?? '') ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold">
                                        <input type="text" name="last_name" placeholder="Soyad" value="<?= htmlspecialchars($user['last_name'] ?? '') ?>" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold">
                                    </div>
                                    <input type="text" name="phone_manual" placeholder="Telefon (05XX...)" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold">
                                    
                                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                        <div class="relative group/select">
                                            <label class="block text-[9px] font-black uppercase text-slate-400 mb-1.5 px-1 tracking-widest">İl *</label>
                                            <div class="relative">
                                                <input type="text" name="city" id="city-input" autocomplete="off" placeholder="Seçiniz" class="w-full px-5 py-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold text-sm pr-12 cursor-pointer">
                                                <span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                                            </div>
                                            <div id="city-dropdown" class="hidden absolute left-0 right-0 top-[calc(100%+4px)] bg-white rounded-xl border border-slate-200 shadow-[0_15px_40px_rgba(0,0,0,0.1)] z-[100] max-h-48 overflow-y-auto custom-scrollbar border-t-2 border-t-primary"></div>
                                        </div>
                                        
                                        <div class="relative group/select">
                                            <label class="block text-[9px] font-black uppercase text-slate-400 mb-1.5 px-1 tracking-widest">İlçe *</label>
                                            <div class="relative">
                                                <input type="text" name="district" id="district-input" autocomplete="off" disabled placeholder="Seçiniz" class="w-full px-5 py-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold text-sm pr-12 cursor-pointer disabled:opacity-50">
                                                <span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                                            </div>
                                            <div id="district-dropdown" class="hidden absolute left-0 right-0 top-[calc(100%+4px)] bg-white rounded-xl border border-slate-200 shadow-[0_15px_40px_rgba(0,0,0,0.1)] z-[100] max-h-48 overflow-y-auto custom-scrollbar border-t-2 border-t-primary"></div>
                                        </div>
                                    </div>

                                    <div class="relative group/select">
                                        <label class="block text-[9px] font-black uppercase text-slate-400 mb-1.5 px-1 tracking-widest">Mahalle *</label>
                                        <div class="relative">
                                            <input type="text" name="neighborhood" id="neighborhood-input" autocomplete="off" disabled placeholder="Seçiniz" class="w-full px-5 py-3 rounded-xl border border-slate-200 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold text-sm pr-12 cursor-pointer disabled:opacity-50">
                                            <span class="material-symbols-outlined absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                                        </div>
                                        <div id="neighborhood-dropdown" class="hidden absolute left-0 right-0 top-[calc(100%+4px)] bg-white rounded-xl border border-slate-200 shadow-[0_15px_40px_rgba(0,0,0,0.1)] z-[100] max-h-48 overflow-y-auto custom-scrollbar border-t-2 border-t-primary"></div>
                                    </div>

                                    <textarea name="address_manual" rows="3" placeholder="Açık Adres" class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold resize-none mb-4"></textarea>

                                    <!-- Adres Başlığı Seçimi -->
                                    <div class="space-y-2">
                                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-1">Adres Başlığı</label>
                                        <div class="flex gap-3">
                                            <?php foreach (['Ev', 'İş', 'Diğer'] as $lbl): ?>
                                            <label class="flex-1 cursor-pointer">
                                                <input type="radio" name="label" value="<?= $lbl ?>" class="sr-only peer" <?= $lbl === 'Ev' ? 'checked' : '' ?> onchange="toggleCustomLabel_Odeme(this.value)">
                                                <div class="py-3 border-2 border-slate-100 dark:border-slate-800 rounded-lg text-center font-bold text-xs text-slate-400 peer-checked:border-sky-600 peer-checked:text-sky-600 peer-checked:bg-sky-50 transition-all">
                                                    <?= $lbl ?>
                                                </div>
                                            </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <!-- Custom Label Input -->
                                        <div id="custom-label-container-odeme" class="hidden mt-3">
                                            <input type="text" name="label_custom" placeholder="Örn: Yazlık, Annem vb." class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold focus:border-sky-600 outline-none transition-all">
                                        </div>
                                    </div>

                                    <!-- Adres Defterine Kaydet -->
                                    <div class="flex items-center gap-2 mt-4 select-none px-1">
                                        <input type="checkbox" name="save_new_address" id="save-new-address" value="1" class="w-4 h-4 text-sky-600 border-slate-300 rounded focus:ring-sky-500 cursor-pointer" checked>
                                        <label for="save-new-address" class="text-[10px] font-black uppercase text-slate-500 tracking-widest cursor-pointer">Bu adresi adres defterime kaydet</label>
                                    </div>
                                </div>
                            </div>

                            <!-- Kargo Seçimi -->
                            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-8 rounded-xl shadow-sm">
                                <h3 class="text-sm font-black mb-6 uppercase tracking-widest border-b border-slate-100 dark:border-slate-800 pb-4">Kargo Seçimi</h3>
                                
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                                    <?php 
                                    $carriers = [
                                        ['id' => 'aras', 'name' => 'Aras Kargo', 'icon' => 'local_shipping'],
                                        ['id' => 'yurtici', 'name' => 'Yurtiçi Kargo', 'icon' => 'local_shipping'],
                                        ['id' => 'mng', 'name' => 'MNG Kargo', 'icon' => 'local_shipping']
                                    ];
                                    foreach($carriers as $idx => $c): ?>
                                    <label class="cursor-pointer group">
                                        <input type="radio" name="kargo_firma" value="<?= $c['id'] ?>" class="sr-only peer" <?= $idx === 0 ? 'checked' : '' ?>>
                                        <div class="p-4 border-2 border-slate-100 dark:border-slate-800 rounded-lg text-center peer-checked:border-sky-600 peer-checked:bg-sky-50 transition-all flex flex-col items-center gap-2">
                                            <span class="material-symbols-outlined text-slate-400 peer-checked:text-sky-600">local_shipping</span>
                                            <span class="font-bold text-xs uppercase"><?= $c['name'] ?></span>
                                        </div>
                                    </label>
                                    <?php endforeach; ?>
                                </div>

                                <div class="space-y-3">
                                    <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-1">Kargo Ücreti Ödeme Tipi</label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <label class="cursor-pointer group">
                                            <input type="radio" name="kargo_ucret_tipi" value="prepaid" class="sr-only peer" checked>
                                            <div class="p-4 border-2 border-slate-100 dark:border-slate-800 rounded-lg peer-checked:border-sky-600 peer-checked:bg-sky-50 transition-all">
                                                <p class="font-bold text-sm text-slate-800 dark:text-slate-200">Gönderici Ödemeli</p>
                                                <p class="text-[10px] text-slate-400 font-bold mt-1">Kargo ücreti tarafımızdan karşılanacaktır.</p>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer group">
                                            <input type="radio" name="kargo_ucret_tipi" value="counter_paid" class="sr-only peer">
                                            <div class="p-4 border-2 border-slate-100 dark:border-slate-800 rounded-lg peer-checked:border-sky-600 peer-checked:bg-sky-50 transition-all">
                                                <p class="font-bold text-sm text-slate-800 dark:text-slate-200">Alıcı (Karşı) Ödemeli</p>
                                                <p class="text-[10px] text-slate-400 font-bold mt-1">Kargo ücreti teslimat sırasında ödenecektir.</p>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- ADIM 2: ÖDEME -->
                        <div id="step-2-content" class="hidden space-y-6">
                            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-8 rounded-xl shadow-sm">
                                <h3 class="text-sm font-black mb-6 uppercase tracking-widest border-b border-slate-100 dark:border-slate-800 pb-4">Kart Bilgileri</h3>
                                <div class="max-w-sm mx-auto mb-8 bg-slate-900 rounded-xl p-6 text-white shadow-xl aspect-[1.58/1] flex flex-col justify-between relative overflow-hidden">
                                     <div class="absolute top-0 right-0 w-32 h-32 bg-sky-500/10 rounded-full -mr-16 -mt-16"></div>
                                     <div class="w-12 h-8 bg-amber-400 rounded-md"></div>
                                     <p id="prev-card-num" class="font-mono text-xl tracking-widest">**** **** **** ****</p>
                                     <div class="flex justify-between items-end">
                                         <span id="prev-card-name" class="text-sm font-bold uppercase">AD SOYAD</span>
                                         <span id="prev-card-date" class="text-sm font-bold">00/00</span>
                                     </div>
                                </div>
                                <div class="space-y-4">
                                    <input type="text" name="cc_name" placeholder="Kart Üzerindeki İsim" 
                                           oninput="this.value = this.value.replace(/[^a-zA-ZğüşıöçĞÜŞİÖÇ\s]/g, ''); document.getElementById('prev-card-name').textContent = this.value.toUpperCase() || 'AD SOYAD'" 
                                           class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold">
                                    
                                    <input type="text" name="cc_number" placeholder="Kart Numarası" maxlength="19"
                                           oninput="this.value = this.value.replace(/\D/g, '').replace(/(\d{4})(?=\d)/g, '$1 '); document.getElementById('prev-card-num').textContent = this.value || '**** **** **** ****'" 
                                           class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold">
                                    <div class="grid grid-cols-2 gap-4">
                                        <input type="text" name="cc_expiry" placeholder="AA/YY" maxlength="5"
                                               oninput="this.value = this.value.replace(/\D/g, '').replace(/(\d{2})(?=\d)/g, '$1/'); document.getElementById('prev-card-date').textContent = this.value || '00/00'"
                                               class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold">
                                        <input type="text" name="cc_cvv" placeholder="CVV" maxlength="4"
                                               oninput="this.value = this.value.replace(/\D/g, '')"
                                               class="w-full bg-slate-50 border border-slate-200 rounded-lg px-4 py-3 text-sm font-bold">
                                    </div>
                                </div>
                            </div>
                        </div>

                    </form>
                </div>

                <!-- Sağ: Özet (Sepetle Aynı Stil) -->
                <div class="w-full lg:w-80 shrink-0 sticky top-28">
                    <div class="bg-white dark:bg-slate-900 border-2 border-slate-100 dark:border-slate-800 p-6 rounded-xl shadow-sm">
                        <h3 class="text-lg font-black mb-6 pb-4 border-b-2 border-sky-600 uppercase tracking-tighter">Sipariş Özeti</h3>
                        
                        <!-- Mini Liste -->
                        <div class="space-y-3 mb-6 max-h-48 overflow-y-auto no-scrollbar">
                            <?php foreach($cart_items as $item): ?>
                            <div class="flex items-center gap-3 p-2 bg-slate-50 dark:bg-slate-800 rounded-lg border border-slate-100 dark:border-slate-700">
                                <img src="<?= $item['img'] ?>" class="w-10 h-10 object-cover rounded shadow-sm">
                                <div class="flex-1 min-w-0">
                                    <p class="text-[10px] font-bold text-slate-900 dark:text-white truncate uppercase"><?= htmlspecialchars($item['name']) ?></p>
                                    <p class="text-[9px] font-bold text-slate-400"><?= $item['quantity'] ?> Adet</p>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <div class="space-y-3 mb-6">
                            <div class="flex justify-between text-xs">
                                <span class="text-slate-500 font-bold uppercase text-[9px]">Ürünler (USD)</span>
                                <span class="font-bold text-slate-700 dark:text-slate-300">$ <?= formatPrice($subtotal_usd_net) ?></span>
                            </div>
                            <div class="flex justify-between text-xs">
                                <span class="text-slate-500 font-bold uppercase text-[9px]">Ürünler (TL Karşılığı)</span>
                                <span class="font-bold text-slate-700 dark:text-slate-300">₺ <?= formatPrice($subtotal_tl_full) ?></span>
                            </div>

                            <div class="flex justify-between items-center text-xs p-3 bg-emerald-50 dark:bg-emerald-950/20 rounded-lg border border-emerald-100 dark:border-emerald-800">
                                <span class="text-emerald-700 dark:text-emerald-400 font-bold uppercase text-[9px]">Toplam Baskı Ücreti</span>
                                <span class="font-bold text-emerald-700 dark:text-emerald-400">₺ <?= formatPrice($total_printing_tl) ?></span>
                            </div>

                            <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex justify-between text-xs">
                                <span class="text-slate-500 font-bold uppercase text-[9px]">KDV (%20)</span>
                                <span class="font-bold text-slate-400">₺ <?= formatPrice($tax_tl) ?></span>
                            </div>

                            <div class="pt-5 border-t-2 border-slate-100 dark:border-slate-800">
                                <div class="rounded-3xl border border-sky-600/10 bg-sky-600/[0.03] p-5 space-y-4">
                                    <div class="flex items-center justify-between">
                                        <div class="space-y-1">
                                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Net Ödenen Tutar</p>
                                            <p class="text-2xl font-black text-sky-600 leading-none">₺ <?= formatPrice($grand_total_tl) ?></p>
                                        </div>
                                        <div class="w-12 h-12 rounded-2xl bg-sky-600 text-white flex items-center justify-center shadow-lg shadow-sky-600/20 shrink-0">
                                            <span class="material-symbols-outlined notranslate" translate="no">wallet</span>
                                        </div>
                                    </div>
                                    
                                    <div class="pt-4 border-t border-sky-600/5 flex flex-col sm:items-center justify-between gap-3">
                                        <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-white dark:bg-slate-900 rounded-xl border border-slate-100 dark:border-slate-800 shadow-sm self-start sm:self-auto">
                                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest leading-none">Kur:</span>
                                            <span class="text-[10px] font-black text-sky-600 leading-none">1 USD = ₺ <?= number_format($usd_rate, 4, ',', '.') ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <button type="submit" form="odeme-form" id="main-submit-btn" class="w-full bg-sky-600 text-white py-4 rounded-xl font-bold hover:bg-sky-700 transition-all shadow-lg shadow-sky-600/20 active:scale-[0.98]">
                            ÖDEMEYE GEÇ
                        </button>
                        
                        <button type="button" onclick="handleBack()" class="w-full mt-3 text-[10px] font-bold text-slate-400 uppercase tracking-widest hover:text-slate-900 transition-colors flex items-center justify-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">arrow_back</span>
                            <span id="back-text">Sepete Dön</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <?php require_once 'includes/footer.php'; ?>
    <?php require_once 'includes/footer_scripts.php'; ?>

    <script>
        let curStep = 1;

        function handleBack() {
            if (curStep === 2) { 
                curStep = 1;
                document.getElementById('step-1-content').classList.remove('hidden');
                document.getElementById('step-2-content').classList.add('hidden');
                document.getElementById('page-title').textContent = "Teslimat Bilgileri";
                document.getElementById('main-submit-btn').textContent = "ÖDEMEYE GEÇ";
                document.getElementById('back-text').textContent = "Sepete Dön";
                document.getElementById('step-dot-1').classList.add('bg-sky-600', 'text-white');
                document.getElementById('step-dot-2').classList.replace('bg-sky-600', 'bg-slate-200');
                document.getElementById('step-indicator-2').classList.add('opacity-30');
            } else {
                location.href = "sepet";
            }
        }

        function toggleBillingType(t) {
            document.getElementById('corporate-fields').classList.toggle('hidden', t === 'individual');
        }

        function toggleNewAddressForm(v) {
            document.getElementById('new-address-fields').classList.toggle('hidden', !v);
        }

        function toggleCustomLabel_Odeme(val) {
            const container = document.getElementById('custom-label-container-odeme');
            if (val === 'Diğer') {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
            }
        }

        // ── Location Autocomplete Logic ──────────────────────────────────────────
        const cityInput = document.getElementById('city-input');
        const cityDropdown = document.getElementById('city-dropdown');
        const districtInput = document.getElementById('district-input');
        const districtDropdown = document.getElementById('district-dropdown');
        const neighInput = document.getElementById('neighborhood-input');
        const neighDropdown = document.getElementById('neighborhood-dropdown');

        if (cityInput && districtInput && neighInput) {
            let locationData = {};
            let activeIdx = -1;

            async function loadLocationData() {
                try {
                    const response = await fetch('includes/tr-loc-full.json?v=' + Date.now());
                    locationData = await response.json();
                } catch (error) {
                    console.error('Location data could not be loaded:', error);
                }
            }

            function renderDropdown(dropdown, items, inputEl, onSelect) {
                const val = inputEl.value.toLocaleLowerCase('tr-TR');
                dropdown.innerHTML = '';
                activeIdx = -1;
                
                const filtered = val 
                    ? items.filter(i => i.toLocaleLowerCase('tr-TR').includes(val)).slice(0, 50)
                    : items.slice(0, 50);

                if (filtered.length === 0 || items.length === 0) {
                    dropdown.classList.add('hidden');
                    return;
                }
                
                filtered.forEach((item, index) => {
                    const div = document.createElement('div');
                    div.className = 'px-5 py-2.5 cursor-pointer font-bold text-xs text-slate-700 dark:text-slate-200 transition-colors first:rounded-t-xl last:rounded-b-xl hover:bg-slate-50 dark:hover:bg-slate-800 dropdown-item';
                    div.textContent = item;
                    div.dataset.index = index;
                    div.addEventListener('mousedown', (e) => {
                        e.preventDefault();
                        selectItem(item, dropdown, inputEl, onSelect);
                    });
                    dropdown.appendChild(div);
                });
                dropdown.classList.remove('hidden');
            }

            function selectItem(item, dropdown, inputEl, onSelect) {
                inputEl.value = item;
                dropdown.classList.add('hidden');
                activeIdx = -1;
                if (onSelect) onSelect(item);
                // Move focus to next input if applicable
                if (inputEl === cityInput) districtInput.focus();
                else if (inputEl === districtInput) neighInput.focus();
            }

            function handleKeyDown(e, dropdown, inputEl, onSelect) {
                const items = dropdown.querySelectorAll('.dropdown-item');
                if (dropdown.classList.contains('hidden')) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    activeIdx = (activeIdx + 1) % items.length;
                    updateActiveItem(items);
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    activeIdx = (activeIdx - 1 + items.length) % items.length;
                    updateActiveItem(items);
                } else if (e.key === 'Enter') {
                    e.preventDefault();
                    if (activeIdx > -1 && items[activeIdx]) {
                        selectItem(items[activeIdx].textContent, dropdown, inputEl, onSelect);
                    }
                } else if (e.key === 'Escape') {
                    dropdown.classList.add('hidden');
                }
            }

            function updateActiveItem(items) {
                items.forEach((item, idx) => {
                    if (idx === activeIdx) {
                        item.classList.add('bg-slate-100', 'dark:bg-slate-800', 'text-primary');
                        item.scrollIntoView({ block: 'nearest' });
                    } else {
                        item.classList.remove('bg-slate-100', 'dark:bg-slate-800', 'text-primary');
                    }
                });
            }

            function setDistrictItems(city) {
                return Object.keys(locationData[city] || {});
            }

            function setNeighItems(city, dist) {
                return (locationData[city] && locationData[city][dist]) ? locationData[city][dist] : [];
            }

            [cityInput, districtInput, neighInput].forEach(input => {
                if(!input) return;
                
                const dropdown = input === cityInput ? cityDropdown : (input === districtInput ? districtDropdown : neighDropdown);
                
                const getOnSelect = () => {
                    if (input === cityInput) return (selectedCity) => {
                        districtInput.disabled = false;
                        districtInput.value = '';
                        neighInput.disabled = true;
                        neighInput.value = '';
                    };
                    if (input === districtInput) return (selectedDist) => {
                        neighInput.disabled = false;
                        neighInput.value = '';
                    };
                    return null;
                };

                const handler = () => {
                    const onSelect = getOnSelect();
                    if (input === cityInput) {
                        renderDropdown(cityDropdown, Object.keys(locationData), cityInput, onSelect);
                    } else if (input === districtInput && !districtInput.disabled) {
                        renderDropdown(districtDropdown, setDistrictItems(cityInput.value), districtInput, onSelect);
                    } else if (input === neighInput && !neighInput.disabled) {
                        renderDropdown(neighDropdown, setNeighItems(cityInput.value, districtInput.value), neighInput, onSelect);
                    }
                };

                input.addEventListener('focus', handler);
                input.addEventListener('click', handler);
                input.addEventListener('input', handler);
                input.addEventListener('keydown', (e) => handleKeyDown(e, dropdown, input, getOnSelect()));
            });

            document.addEventListener('click', (e) => {
                [cityDropdown, districtDropdown, neighDropdown].forEach(d => {
                    if (d && !d.contains(e.target) && ![cityInput, districtInput, neighInput].includes(e.target)) {
                        d.classList.add('hidden');
                    }
                });
            });

            loadLocationData();
        }

        function submitOrder(e) {
            e.preventDefault();
            if (curStep === 1) {
                const addressRadios = document.querySelectorAll('input[name="address_id"]');
                const selectedAddr = document.querySelector('input[name="address_id"]:checked');
                
                // Kayıtlı adresler varsa ama hiçbiri seçilmemişse uyar
                if (addressRadios.length > 0 && !selectedAddr) {
                    Swal.fire('Uyarı', 'Lütfen bir teslimat adresi seçin veya yeni bir adres ekleyin.', 'warning');
                    return;
                }

                // Yeni adres formu görünürse veya hiç kayıtlı adres yoksa alanları kontrol et
                const isNew = !selectedAddr || selectedAddr.value === 'new';
                if (isNew) {
                    const fields = ['first_name', 'last_name', 'phone_manual', 'city', 'district', 'neighborhood', 'address_manual'];
                    let missing = false;
                    fields.forEach(f => {
                        const el = document.querySelector(`[name="${f}"]`);
                        if (el && !el.value.trim()) missing = true;
                    });
                    if (missing) {
                        Swal.fire('Eksik Bilgi', 'Lütfen yeni adres bilgilerini eksiksiz doldurun.', 'warning');
                        return;
                    }
                }
                curStep = 2;
                document.getElementById('step-1-content').classList.add('hidden');
                document.getElementById('step-2-content').classList.remove('hidden');
                document.getElementById('page-title').textContent = "Ödeme Bilgileri";
                document.getElementById('main-submit-btn').textContent = "SİPARİŞİ TAMAMLA";
                document.getElementById('back-text').textContent = "Bilgilere Dön";
                document.getElementById('step-dot-1').classList.remove('bg-sky-600', 'text-white');
                document.getElementById('step-dot-2').classList.replace('bg-slate-200', 'bg-sky-600');
                document.getElementById('step-dot-2').classList.add('text-white');
                document.getElementById('step-indicator-2').classList.remove('opacity-30');
                window.scrollTo(0,0);
            } else {
                const cc = document.querySelector('[name="cc_number"]').value;
                const expiry = document.querySelector('[name="cc_expiry"]').value;
                
                if(!cc || cc.replace(/\s/g, '').length < 16) {
                    Swal.fire('Hata', 'Lütfen 16 haneli kart numaranızı girin.', 'error');
                    return;
                }

                // Geçmiş Tarih Kontrolü
                if (expiry.length === 5) {
                    const [month, year] = expiry.split('/').map(n => parseInt(n));
                    const now = new Date();
                    const curMonth = now.getMonth() + 1;
                    const curYear = parseInt(now.getFullYear().toString().slice(-2));

                    if (month < 1 || month > 12) {
                        Swal.fire('Hata', 'Geçersiz ay girdiniz.', 'error');
                        return;
                    }
                    if (year < curYear || (year === curYear && month < curMonth)) {
                        Swal.fire('Hata', 'Kartınızın son kullanma tarihi geçmiş.', 'error');
                        return;
                    }
                } else {
                    Swal.fire('Hata', 'Lütfen son kullanma tarihini (AA/YY) girin.', 'error');
                    return;
                }

                // GERÇEK SİPARİŞ GÖNDERİMİ (AJAX)
                Swal.fire({
                    title: 'Siparişiniz Alınıyor...',
                    text: 'Lütfen bekleyin, işleminiz tamamlanıyor.',
                    allowOutsideClick: false,
                    showConfirmButton: false,
                    willOpen: () => { Swal.showLoading(); }
                });

                const formData = new FormData(document.getElementById('odeme-form'));
                
                fetch('actions/submit_siparis.php', {
                    method: 'POST',
                    body: formData
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        Swal.fire({
                            title: 'Başarılı!',
                            html: data.message,
                            icon: 'success',
                            confirmButtonText: 'TAMAM'
                        }).then(() => {
                            location.href = 'hesabim.php?view=orders';
                        });
                    } else {
                        Swal.fire('Hata', data.message || 'Sipariş oluşturulamadı.', 'error');
                    }
                })
                .catch(err => {
                    console.error(err);
                    Swal.fire('Bağlantı Hatası', 'Sunucuya bağlanılamadı. Lütfen tekrar deneyin.', 'error');
                });
            }
        }
    </script>
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    </style>
</body>
</html>
