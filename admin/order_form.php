<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once "../core/config.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: index.php?page=orders');
    exit;
}

$o_res = $conn->query("SELECT * FROM orders WHERE id = $id");
if($o_res->num_rows == 0) {
    header('Location: index.php?page=orders');
    exit;
}
$o = $o_res->fetch_assoc();
$items = json_decode($o['products'], true) ?: [];

function parseOrderItemPrice($raw): float {
    if (is_numeric($raw)) return (float)$raw;
    $val = preg_replace('/[^\d,.\-]/u', '', (string)$raw);
    if ($val === '' || $val === null) return 0.0;

    if (strpos($val, ',') !== false && strpos($val, '.') !== false) {
        $val = str_replace('.', '', $val);
        $val = str_replace(',', '.', $val);
    } elseif (strpos($val, ',') !== false) {
        $val = str_replace(',', '.', $val);
    } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $val)) {
        $val = str_replace('.', '', $val);
    }

    return is_numeric($val) ? (float)$val : 0.0;
}

$new_quotes = $conn->query("SELECT COUNT(*) as count FROM quote_requests WHERE status='yeni'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YNTech | Sipariş Düzenle</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: { primary: '#006492' }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="mesh-bg text-slate-900 min-h-screen flex">

    <?php $page = 'orders'; require 'sidebar.php'; ?>

    <main class="flex-1 p-10 max-h-screen overflow-y-auto w-full">
        <form action="crud.php?action=edit_order" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="order_id" value="<?= $id ?>">
        
        <header class="flex flex-wrap md:flex-nowrap items-center justify-between gap-6 mb-12 animate-fade-in-up">
            <div class="flex items-center gap-6">
                <a href="index.php?page=orders" class="w-14 h-14 rounded-2xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 hover:text-primary hover:border-primary transition-all shadow-sm group">
                    <span class="material-symbols-outlined notranslate group-hover:-translate-x-1 transition-transform" translate="no">arrow_back</span>
                </a>
                <div>
                    <h2 class="text-4xl font-black tracking-tight text-slate-800">Sipariş: #<?= htmlspecialchars($o['order_number']) ?></h2>
                    <p class="text-slate-500 mt-1 font-medium"><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?> tarihinde oluşturuldu.</p>
                </div>
            </div>
            <button type="submit" class="px-8 py-4 bg-primary text-white rounded-[2rem] font-black tracking-widest text-sm hover:scale-105 active:scale-95 transition-all shadow-xl shadow-primary/20 uppercase shrink-0">
                SİPARİŞİ GÜNCELLE
            </button>
        </header>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-10">
            
            <div class="xl:col-span-2 space-y-10 min-w-0">
                <div class="bg-white/70 backdrop-blur-2xl rounded-[3rem] border border-white shadow-[0_32px_64px_-16px_rgba(0,0,0,0.06)] p-12 space-y-10 animate-fade-in-up delay-100">
                    <h3 class="text-xl font-black text-slate-800 border-b border-slate-100 pb-5">İletişim & Teslimat</h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Müşteri Ad-Soyad</label>
                            <input type="text" name="full_name" required value="<?= htmlspecialchars($o['full_name']) ?>" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">E-Posta</label>
                            <input type="email" name="email" required value="<?= htmlspecialchars($o['email']) ?>" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Telefon</label>
                            <input type="text" name="phone" value="<?= htmlspecialchars($o['phone'] ?? '') ?>" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold">
                        </div>
                    </div>

                    <div class="flex items-center gap-3 pt-2 pb-1">
                        <span class="material-symbols-outlined notranslate text-[16px] text-primary" translate="no">account_circle</span>
                        <a href="user_form.php?id=<?= $o['user_id'] ?>" class="text-xs font-black uppercase tracking-widest text-primary hover:underline">Bu müşterinin asıl profiline git</a>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8 border-t border-slate-100 pt-8 mt-5">
                        <div class="relative group/select">
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">İl *</label>
                            <div class="relative cursor-pointer">
                                <input type="text" name="city" id="city-input" autocomplete="off" value="<?= htmlspecialchars($o['city'] ?? '') ?>" placeholder="Seçiniz" class="w-full px-8 py-5 rounded-2xl border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold pr-14 cursor-pointer">
                                <span class="material-symbols-outlined absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                            </div>
                            <div id="city-dropdown" class="hidden absolute left-0 right-0 top-[calc(100%+8px)] bg-white rounded-2xl border border-slate-100 shadow-[0_20px_50px_rgba(0,0,0,0.15)] z-[100] max-h-60 overflow-y-auto custom-scrollbar border-t-4 border-t-primary"></div>
                        </div>
                        
                        <div class="relative group/select">
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">İlçe *</label>
                            <div class="relative cursor-pointer">
                                <input type="text" name="district" id="district-input" autocomplete="off" value="<?= htmlspecialchars($o['district'] ?? '') ?>" placeholder="Seçiniz" class="w-full px-8 py-5 rounded-2xl border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold pr-14 cursor-pointer">
                                <span class="material-symbols-outlined absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                            </div>
                            <div id="district-dropdown" class="hidden absolute left-0 right-0 top-[calc(100%+8px)] bg-white rounded-2xl border border-slate-100 shadow-[0_20px_50px_rgba(0,0,0,0.15)] z-[100] max-h-60 overflow-y-auto custom-scrollbar border-t-4 border-t-primary"></div>
                        </div>

                        <div class="relative group/select">
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Mahalle *</label>
                            <div class="relative cursor-pointer">
                                <input type="text" name="neighborhood" id="neighborhood-input" autocomplete="off" value="<?= htmlspecialchars($o['neighborhood'] ?? '') ?>" placeholder="Seçiniz" class="w-full px-8 py-5 rounded-2xl border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold pr-14 cursor-pointer">
                                <span class="material-symbols-outlined absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                            </div>
                            <div id="neighborhood-dropdown" class="hidden absolute left-0 right-0 top-[calc(100%+8px)] bg-white rounded-2xl border border-slate-100 shadow-[0_20px_50px_rgba(0,0,0,0.15)] z-[100] max-h-60 overflow-y-auto custom-scrollbar border-t-4 border-t-primary"></div>
                        </div>
                    </div>

                    <div class="border-t border-slate-100 pt-8 mt-5">
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Teslimat Adresi (Cadde, Sokak, No...)</label>
                        <textarea name="address" rows="4" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold leading-relaxed resize-y min-h-[120px]"><?= htmlspecialchars($o['address'] ?? '') ?></textarea>
                    </div>

                    <div class="border-t border-slate-100 pt-8 mt-5">
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Sipariş Notu</label>
                        <textarea name="note" rows="3" class="w-full px-8 py-5 rounded-[2rem] border border-amber-100 bg-amber-50/50 focus:bg-white focus:border-amber-400 focus:ring-4 focus:ring-amber-400/10 outline-none transition-all font-medium leading-relaxed resize-y text-amber-900"><?= htmlspecialchars($o['note'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="bg-white/70 backdrop-blur-2xl rounded-[3rem] border border-white shadow-[0_24px_48px_-18px_rgba(0,0,0,0.08)] overflow-hidden animate-fade-in-up delay-200">
                    <div class="px-8 py-7 border-b border-slate-100">
                        <h3 class="text-xl font-black text-slate-800">Sipariş Edilen Ürünler</h3>
                        <p class="text-xs text-slate-500 font-medium mt-1">Bu alandaki ürünler sadece bilgi amaçlı listelenir. Tutarı sağ panelden güncelleyebilirsiniz.</p>
                    </div>
                    <div class="p-8 space-y-4">
                        <?php foreach($items as $item): ?>
                        <?php
                            $qty = max(1, (int)($item['quantity'] ?? 1));
                            $unitPrice = parseOrderItemPrice($item['price'] ?? 0);
                            $lineTotal = $unitPrice * $qty;
                            $currencySymbol = ($o['currency'] == 'USD') ? '$' : '₺';
                            $imagePath = $item['img'] ?? ($item['image'] ?? 'assets/img/placeholder.png');
                        ?>
                        <div class="flex items-center gap-4 p-5 rounded-2xl bg-white border border-slate-100 transition-colors hover:border-slate-200">
                            <div class="w-16 h-16 shrink-0 bg-slate-50 rounded-xl border border-slate-100 overflow-hidden flex items-center justify-center p-2">
                                <img src="../<?= htmlspecialchars($imagePath) ?>" alt="" class="w-full h-full object-contain">
                            </div>
                            <div class="flex-1 min-w-0">
                                <h4 class="font-extrabold text-slate-800 pr-4 text-[15px]"><?= htmlspecialchars($item['name'] ?? 'Ürün') ?></h4>
                                <div class="flex items-center gap-2 mt-2 flex-wrap">
                                    <?php if(isset($item['sku']) && $item['sku']): ?>
                                    <span class="text-[10px] font-bold px-2 py-1 rounded-md bg-slate-100 text-slate-500 uppercase tracking-wide break-all">SKU: <?= htmlspecialchars($item['sku']) ?></span>
                                    <?php endif; ?>
                                    
                                    <?php if(!empty($item['printing_type']) && $item['printing_type'] !== 'none'): ?>
                                    <div class="flex items-center gap-2">
                                        <div class="flex items-center gap-1.5 px-2.5 py-1 bg-sky-50 text-sky-600 text-[9px] font-black rounded-lg border border-sky-100 uppercase tracking-tighter">
                                            <span class="material-symbols-outlined text-[12px] notranslate" translate="no">print</span>
                                            <?= htmlspecialchars($item['printing_type']) ?>
                                        </div>
                                        <div class="flex items-center gap-1.5 px-2.5 py-1 bg-emerald-50 text-emerald-600 text-[9px] font-black rounded-lg border border-emerald-100 uppercase tracking-tighter">
                                            <span class="material-symbols-outlined text-[12px] notranslate" translate="no">aspect_ratio</span>
                                            <?= htmlspecialchars($item['printing_side']) ?>
                                        </div>
                                        <span class="text-[9px] font-bold text-slate-400 ml-1">Baskı: ₺ <?= number_format($item['printing_price'] ?? 0, 2, ',', '.') ?></span>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-[11px] font-bold text-slate-500 mb-1"><?= $qty ?> Adet × <?= $currencySymbol ?> <?= number_format($unitPrice, 2, ',', '.') ?></p>
                                <p class="text-base font-extrabold text-slate-800"><?= $currencySymbol ?> <?= number_format($lineTotal, 2, ',', '.') ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </div>

            <!-- Sağ Kolon: Security & Params -->
            <div class="space-y-10">
                <div class="bg-slate-900 rounded-[3rem] shadow-[0_32px_64px_-16px_rgba(0,100,146,0.3)] p-12 space-y-10 animate-fade-in-up delay-100">
                    
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-4 tracking-[0.2em] px-1">Sipariş Durumu</label>
                        <div class="relative">
                                <select name="status" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-sky-500 focus:ring-4 focus:ring-sky-500/10 outline-none transition-all font-bold appearance-none cursor-pointer">
                                    <option value="beklemede" <?= $o['status']=='beklemede'?'selected':'' ?>>BEKLEMEDE (Yeni Sipariş)</option>
                                    <option value="onaylandi" <?= $o['status']=='onaylandi'?'selected':'' ?>>ONAYLANDI (Hazırlanıyor)</option>
                                    <option value="kargolandi" <?= $o['status']=='kargolandi'?'selected':'' ?>>KARGOLANDI</option>
                                    <option value="tamamlandi" <?= $o['status']=='tamamlandi'?'selected':'' ?>>TAMAMLANDI</option>
                                </select>
                                <span class="material-symbols-outlined notranslate absolute right-6 top-1/2 -translate-y-1/2 text-sky-400 pointer-events-none" translate="no">expand_more</span>
                            </div>
                    </div>

                    <div class="pt-8 border-t border-white/10 space-y-5">
                        <label class="block text-[10px] font-black uppercase text-slate-400 tracking-[0.2em] px-1">Görünür Toplam Tutar</label>
                        <div class="relative">
                            <span class="absolute left-8 top-1/2 -translate-y-1/2 font-black text-sky-400 text-2xl"><?= $o['currency'] == 'USD' ? '$' : '₺' ?></span>
                            <input type="number" step="0.01" name="total_amount" required value="<?= $o['total_amount'] ?>" class="w-full pl-16 pr-8 py-5 rounded-[2rem] border border-white/10 bg-white/5 focus:bg-white/10 focus:border-sky-400 outline-none transition-all font-black text-2xl text-white">
                        </div>
                    </div>

                    <div class="pt-8 border-t border-white/10 space-y-10">
                        <h4 class="text-xs font-black text-sky-400 tracking-widest uppercase">Kargo Bilgileri</h4>
                        
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Kargo Ücreti Tipi</label>
                            <div class="px-6 py-4 rounded-2xl border border-white/10 bg-white/5 flex items-center gap-3">
                                <?php if(($o['kargo_ucret_tipi'] ?? 'prepaid') == 'counter_paid'): ?>
                                    <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                    <span class="text-xs font-black text-amber-400 uppercase tracking-widest">ALICI (KARŞI) ÖDEMELİ</span>
                                <?php else: ?>
                                    <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
                                    <span class="text-xs font-black text-emerald-400 uppercase tracking-widest">GÖNDERİCİ ÖDEMELİ</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Kargo Firması</label>
                            <div class="relative">
                                <select name="kargo_firma" class="w-full px-8 py-5 rounded-[2rem] border border-white/10 bg-white/5 focus:bg-white/10 focus:border-sky-400 outline-none transition-all font-bold text-white appearance-none cursor-pointer">
                                    <option value="" class="text-slate-900">Seçiniz</option>
                                    <option value="aras" <?= $o['kargo_firma']=='aras'?'selected':'' ?> class="text-slate-900">Aras Kargo</option>
                                    <option value="yurtici" <?= $o['kargo_firma']=='yurtici'?'selected':'' ?> class="text-slate-900">Yurtiçi Kargo</option>
                                    <option value="mng" <?= $o['kargo_firma']=='mng'?'selected':'' ?> class="text-slate-900">MNG Kargo</option>
                                </select>
                                <span class="material-symbols-outlined notranslate absolute right-6 top-1/2 -translate-y-1/2 text-sky-400 pointer-events-none" translate="no">local_shipping</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Takip Numarası</label>
                            <input type="text" name="kargo_takip_no" value="<?= htmlspecialchars($o['kargo_takip_no'] ?? '') ?>" placeholder="Örn: 1234567890" class="w-full px-8 py-5 rounded-[2rem] border border-white/10 bg-white/5 focus:bg-white/10 focus:border-sky-400 outline-none transition-all font-bold text-white">
                        </div>

                        <?php if($o['kargo_durum']): ?>
                        <div class="p-6 rounded-3xl bg-sky-500/10 border border-sky-500/20">
                            <p class="text-[10px] font-black uppercase text-sky-400 tracking-widest mb-1">Güncel Durum (API)</p>
                            <p class="text-lg font-black text-white"><?= h($o['kargo_durum']) ?></p>
                            <p class="text-[10px] font-bold text-slate-500 mt-2 italic">Son Senkron: <?= $o['kargo_son_guncelleme'] ? date('d.m.Y H:i', strtotime($o['kargo_son_guncelleme'])) : '-' ?></p>
                        </div>
                        <?php endif; ?>
                    </div>

                </div>
            </div>

        </div>
        </form>
    </main>

    <script>
    // City & District Autocomplete Logic
    const cityInput = document.getElementById('city-input');
    const cityDropdown = document.getElementById('city-dropdown');
    const districtInput = document.getElementById('district-input');
    const districtDropdown = document.getElementById('district-dropdown');
    const neighInput = document.getElementById('neighborhood-input');
    const neighDropdown = document.getElementById('neighborhood-dropdown');

    if (cityInput && districtInput && cityDropdown && districtDropdown) {
        let locationData = {};
        let districtItems = [];
        let neighItems = [];

        async function loadLocationData() {
            try {
                // Not: Admin panelinde olduğumuz için tr-loc-full.json yolu bir üst dizinde olabilir
                const response = await fetch('../includes/tr-loc-full.json');
                locationData = await response.json();
                
                // Başlangıçta mevcut şehre göre ilçeleri doldur
                if (cityInput.value) setDistrictItems(cityInput.value);
                if (districtInput.value) setNeighItems(cityInput.value, districtInput.value);
            } catch (error) {
                console.error('Location data could not be loaded:', error);
            }
        }

        function renderDropdown(dropdown, items, inputEl, onSelect) {
            const val = inputEl.value.toLocaleLowerCase('tr-TR');
            dropdown.innerHTML = '';
            
            const filtered = val 
                ? items.filter(i => i.toLocaleLowerCase('tr-TR').includes(val)).slice(0, 20)
                : items.slice(0, 20);

            if (filtered.length === 0 || items.length === 0) {
                dropdown.classList.add('hidden');
                return;
            }
            
            filtered.forEach(item => {
                const div = document.createElement('div');
                div.className = 'px-6 py-3 cursor-pointer font-bold text-sm text-slate-700 transition-colors first:rounded-t-2xl last:rounded-b-2xl hover:bg-slate-50';
                div.textContent = item;
                div.addEventListener('mousedown', (e) => {
                    e.preventDefault();
                    inputEl.value = item;
                    dropdown.classList.add('hidden');
                    if (onSelect) onSelect(item);
                });
                dropdown.appendChild(div);
            });
            dropdown.classList.remove('hidden');
        }

        function setDistrictItems(city) {
            districtItems = Object.keys(locationData[city] || {});
        }

        function setNeighItems(city, dist) {
            neighItems = (locationData[city] && locationData[city][dist]) ? locationData[city][dist] : [];
        }

        [cityInput, districtInput, neighInput].forEach(input => {
            if(!input) return;
            const handler = () => {
                if (input === cityInput) {
                    renderDropdown(cityDropdown, Object.keys(locationData), cityInput, (selectedCity) => {
                        districtInput.disabled = false;
                        districtInput.value = '';
                        setDistrictItems(selectedCity);
                        neighInput.disabled = true;
                        neighInput.value = '';
                    });
                } else if (input === districtInput && !districtInput.disabled) {
                    setDistrictItems(cityInput.value);
                    renderDropdown(districtDropdown, districtItems, districtInput, (selectedDist) => {
                        neighInput.disabled = false;
                        neighInput.value = '';
                        setNeighItems(cityInput.value, selectedDist);
                    });
                } else if (input === neighInput && !neighInput.disabled) {
                    setNeighItems(cityInput.value, districtInput.value);
                    renderDropdown(neighDropdown, neighItems, neighInput, null);
                }
            };
            input.addEventListener('focus', handler);
            input.addEventListener('click', handler);
            input.addEventListener('input', handler);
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
    </script>
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: #cbd5e1; }
    </style>
</body>
</html>
