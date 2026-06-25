<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once "../core/config.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header('Location: index.php?page=users');
    exit;
}

$u_res = $conn->query("SELECT * FROM users WHERE id = $id");
if($u_res->num_rows == 0) {
    header('Location: index.php?page=users');
    exit;
}
$u = $u_res->fetch_assoc();

// İstatistikleri hesapla
$stats = $conn->query("SELECT COUNT(*) as count, SUM(total_amount) as spent FROM orders WHERE user_id = $id")->fetch_assoc();
$total_orders = $stats['count'] ?? 0;
$total_spent = $stats['spent'] ?? 0;

$new_quotes = $conn->query("SELECT COUNT(*) as count FROM quote_requests WHERE status='yeni'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YNTech | Müşteri Düzenle</title>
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

    <?php $page = 'users'; require 'sidebar.php'; ?>

    <main class="flex-1 p-10 max-h-screen overflow-y-auto w-full">
        <form action="crud.php?action=edit_user" method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="user_id" value="<?= $id ?>">
        <header class="flex items-center justify-between mb-12 animate-fade-in-up">
            <div class="flex items-center gap-6">
                <a href="index.php?page=users" class="w-14 h-14 rounded-2xl bg-white border border-slate-200 flex items-center justify-center text-slate-400 hover:text-primary hover:border-primary transition-all shadow-sm group">
                    <span class="material-symbols-outlined notranslate group-hover:-translate-x-1 transition-transform" translate="no">arrow_back</span>
                </a>
                <div>
                    <h2 class="text-4xl font-black tracking-tight text-slate-800">Müşteri Profili</h2>
                    <p class="text-slate-400 font-medium mt-1">Müşteri detaylarını güncelleyin ve geçmiş işlemlerini izleyin.</p>
                </div>
            </div>
            <button type="submit" class="px-8 py-4 bg-primary text-white rounded-[2rem] font-black tracking-widest text-sm hover:scale-105 active:scale-95 transition-all shadow-xl shadow-primary/20 uppercase">
                DEĞİŞİKLİKLERİ KAYDET
            </button>
        </header>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-10">
            <!-- Sol 2 Kolon: Profil -->
            <div class="xl:col-span-2 space-y-10 min-w-0">
                <div class="bg-white/70 backdrop-blur-2xl rounded-[3rem] border border-white shadow-[0_32px_64px_-16px_rgba(0,0,0,0.06)] p-12 space-y-10 animate-fade-in-up delay-100">
                    <div class="flex items-center gap-6 pb-6 border-b border-slate-100">
                        <div class="w-20 h-20 rounded-full bg-primary/10 text-primary font-black text-3xl flex items-center justify-center shrink-0">
                            <?= mb_substr($u['name'], 0, 1) ?>
                        </div>
                        <div>
                            <h3 class="text-2xl font-black text-slate-800 truncate"><?= htmlspecialchars($u['name']) ?></h3>
                            <p class="text-slate-500">Kayıt: <?= date('d.m.Y H:i', strtotime($u['created_at'])) ?></p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Görünür İsim (Tam İsim)</label>
                            <input type="text" name="name" value="<?= htmlspecialchars($u['name']) ?>" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">E-Posta Adresi</label>
                            <input type="email" name="email" value="<?= htmlspecialchars($u['email']) ?>" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold text-slate-600">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Telefon</label>
                            <input type="text" name="phone" value="<?= htmlspecialchars($u['phone'] ?? '') ?>" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Firma / Şirket Adı</label>
                            <input type="text" name="company" value="<?= htmlspecialchars($u['company'] ?? '') ?>" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold">
                        </div>
                        <div class="md:col-span-2 space-y-8 pt-8 border-t border-slate-100">
                            <div class="flex items-center gap-3 px-2">
                                <span class="w-1.5 h-6 bg-primary rounded-full"></span>
                                <h3 class="text-sm font-black uppercase tracking-widest text-slate-800">Adres Bilgileri</h3>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                <div class="relative group/select">
                                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Şehir *</label>
                                    <div class="relative">
                                        <input type="text" name="city" id="city-input" value="<?= htmlspecialchars($u['city'] ?? '') ?>" autocomplete="off" placeholder="Seçiniz" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold pr-14 cursor-pointer">
                                        <span class="material-symbols-outlined absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                                    </div>
                                    <div id="city-dropdown" class="hidden absolute left-0 right-0 top-[calc(100%+8px)] bg-white rounded-2xl border border-slate-100 shadow-[0_20px_50px_rgba(0,0,0,0.15)] z-[100] max-h-60 overflow-y-auto custom-scrollbar border-t-4 border-t-primary"></div>
                                </div>
                                <div class="relative group/select">
                                    <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">İlçe *</label>
                                    <div class="relative">
                                        <input type="text" name="district" id="district-input" value="<?= htmlspecialchars($u['district'] ?? '') ?>" autocomplete="off" <?= empty($u['city']) ? 'disabled' : '' ?> placeholder="Seçiniz" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold pr-14 cursor-pointer disabled:opacity-50">
                                        <span class="material-symbols-outlined absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                                    </div>
                                    <div id="district-dropdown" class="hidden absolute left-0 right-0 top-[calc(100%+8px)] bg-white rounded-2xl border border-slate-100 shadow-[0_20px_50px_rgba(0,0,0,0.15)] z-[100] max-h-60 overflow-y-auto custom-scrollbar border-t-4 border-t-primary"></div>
                                </div>
                            </div>
                            
                            <div class="relative group/select">
                                <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1">Mahalle *</label>
                                <div class="relative">
                                    <input type="text" name="neighborhood" id="neighborhood-input" value="<?= htmlspecialchars($u['neighborhood'] ?? '') ?>" autocomplete="off" <?= empty($u['district']) ? 'disabled' : '' ?> placeholder="Seçiniz" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold pr-14 cursor-pointer disabled:opacity-50">
                                    <span class="material-symbols-outlined absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none transition-transform group-focus-within/select:rotate-180 notranslate" translate="no">expand_more</span>
                                </div>
                                <div id="neighborhood-dropdown" class="hidden absolute left-0 right-0 top-[calc(100%+8px)] bg-white rounded-2xl border border-slate-100 shadow-[0_20px_50px_rgba(0,0,0,0.15)] z-[100] max-h-60 overflow-y-auto custom-scrollbar border-t-4 border-t-primary"></div>
                            </div>
                            
                            <div>
                                <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-[0.2em] px-1 uppercase">Açık Adres (Detay)</label>
                                <textarea name="address" rows="3" class="w-full px-8 py-5 rounded-[2rem] border border-slate-100 bg-slate-50/50 focus:bg-white focus:border-primary focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold"><?= htmlspecialchars($u['address'] ?? '') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Siparişler tablosu -->
                <div class="bg-white/70 backdrop-blur-2xl rounded-[3rem] border border-white shadow-[0_32px_64px_-16px_rgba(0,0,0,0.06)] overflow-hidden animate-fade-in-up delay-200">
                    <div class="p-8 border-b border-slate-100">
                        <h3 class="text-xl font-black text-slate-800">Sipariş Geçmişi</h3>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left min-w-[600px]">
                            <thead class="bg-slate-50/50">
                                <tr>
                                    <th class="px-8 py-5 text-xs font-black uppercase text-slate-400">Sipariş No</th>
                                    <th class="px-8 py-5 text-xs font-black uppercase text-slate-400">Tarih</th>
                                    <th class="px-8 py-5 text-xs font-black uppercase text-slate-400 text-right">Tutar</th>
                                    <th class="px-8 py-5 text-xs font-black uppercase text-slate-400 text-center">Durum</th>
                                    <th class="px-8 py-5 text-xs font-black uppercase text-slate-400 text-right">İşlem</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $uid = $u['id'];
                                $uemail = $conn->real_escape_string($u['email']);
                                $orders = $conn->query("SELECT * FROM orders WHERE user_id=$uid OR email='$uemail' ORDER BY created_at DESC");
                                if($orders->num_rows == 0): ?>
                                <tr><td colspan="5" class="px-8 py-10 text-center text-slate-400">Müşteriye ait sipariş bulunmuyor.</td></tr>
                                <?php else: while($o = $orders->fetch_assoc()): 
                                    $bg = 'bg-slate-100 text-slate-500';
                                    if($o['status'] == 'onaylandi') $bg = 'bg-blue-100 text-blue-600';
                                    if($o['status'] == 'kargolandi') $bg = 'bg-amber-100 text-amber-600';
                                    if($o['status'] == 'tamamlandi') $bg = 'bg-emerald-100 text-emerald-600';
                                ?>
                                <tr class="border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                    <td class="px-8 py-5 font-black text-slate-700">#<?= htmlspecialchars($o['order_number']) ?></td>
                                    <td class="px-8 py-5 text-sm text-slate-500"><?= date('d.m.Y', strtotime($o['created_at'])) ?></td>
                                    <td class="px-8 py-5 font-black text-emerald-600 text-right whitespace-nowrap">
                                        <?= number_format($o['total_amount'],2,',','.') ?> <?= $o['currency'] == 'USD' ? '$' : '₺' ?>
                                    </td>
                                    <td class="px-8 py-5 text-center">
                                        <span class="text-[10px] font-black uppercase tracking-widest px-3 py-1.5 rounded-xl <?= $bg ?> whitespace-nowrap"><?= $o['status'] ?></span>
                                    </td>
                                    <td class="px-8 py-5 text-right">
                                        <a href="order_form.php?id=<?= $o['id'] ?>" class="text-xs font-black text-primary bg-primary/5 hover:bg-primary/10 px-4 py-2 rounded-xl transition-colors uppercase tracking-widest inline-block">YÖNET</a>
                                    </td>
                                </tr>
                                <?php endwhile; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>

            <!-- Sağ Kolon: İstatistikler & Güvenlik -->
            <div class="space-y-8">
                <!-- Özet İstatistikler -->
                <div class="bg-white/70 backdrop-blur-2xl rounded-[2.5rem] border border-white shadow-[0_32px_64px_-16px_rgba(0,0,0,0.06)] p-8 animate-fade-in-up delay-100">
                    <h4 class="text-[10px] font-black uppercase text-slate-400 mb-6 tracking-[0.2em] px-1">Müşteri Özeti</h4>
                    <div class="grid grid-cols-1 gap-4">
                        <div class="p-6 rounded-3xl bg-slate-50 border border-slate-100 flex items-center gap-5 group hover:border-primary transition-all">
                            <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined notranslate" translate="no">shopping_bag</span>
                            </div>
                            <div>
                                <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest leading-none mb-1">Toplam Sipariş</p>
                                <p class="text-xl font-black text-slate-800"><?= $total_orders ?> Adet</p>
                            </div>
                        </div>
                        <div class="p-6 rounded-3xl bg-emerald-50 border border-emerald-100 flex items-center gap-5 group hover:border-emerald-500 transition-all">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined notranslate" translate="no">payments</span>
                            </div>
                            <div>
                                <p class="text-[10px] font-black text-emerald-600/60 uppercase tracking-widest leading-none mb-1">Toplam Harcama</p>
                                <p class="text-xl font-black text-emerald-600">₺ <?= number_format($total_spent, 2, ',', '.') ?></p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Güvenlik & Onay -->
                <div class="bg-slate-900 rounded-[2.5rem] shadow-[0_32px_64px_-16px_rgba(0,100,146,0.3)] p-8 space-y-8 animate-fade-in-up delay-200">
                    <div>
                        <label class="block text-[10px] font-black uppercase text-slate-400 mb-4 tracking-[0.2em] px-1">Hesap Onay Durumu</label>
                        <div class="relative group">
                             <select name="is_verified" class="w-full px-8 py-5 rounded-3xl border border-white/10 bg-white/5 focus:bg-white/10 focus:border-sky-500 outline-none transition-all font-bold appearance-none cursor-pointer text-white">
                                <option value="1" <?= $u && $u['is_verified'] == 1 ? 'selected' : '' ?> class="text-slate-900">✅ ONAYLI (Aktif)</option>
                                <option value="0" <?= $u && $u['is_verified'] == 0 ? 'selected' : '' ?> class="text-slate-900">⏳ ONAY BEKLEYEN (Pasif)</option>
                            </select>
                            <span class="material-symbols-outlined notranslate absolute right-6 top-1/2 -translate-y-1/2 text-sky-400 pointer-events-none group-hover:translate-y-[-40%] transition-transform" translate="no">unfold_more</span>
                        </div>
                    </div>

                    <div class="pt-8 border-t border-white/10 space-y-4">
                        <label class="block text-[10px] font-black uppercase text-slate-400 tracking-[0.2em] px-1">Şifre Sıfırlama</label>
                        <div class="relative group">
                            <input type="text" name="new_password" placeholder="Yeni Şifre Belirleyin" class="w-full px-8 py-5 rounded-3xl border border-white/10 bg-white/5 focus:bg-white/10 focus:border-sky-400 outline-none transition-all font-bold text-white placeholder:text-slate-600">
                            <span class="material-symbols-outlined notranslate absolute right-6 top-1/2 -translate-y-1/2 text-slate-600 group-focus-within:text-sky-400 transition-colors" translate="no">key</span>
                        </div>
                        <p class="text-[9px] text-slate-500 font-medium pl-1 italic">Boş bırakılırsa mevcut şifre değişmez.</p>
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
                const response = await fetch('../includes/tr-loc-full.json');
                locationData = await response.json();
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
                div.className = 'px-8 py-4 cursor-pointer font-bold text-sm text-slate-700 transition-colors first:rounded-t-2xl last:rounded-b-2xl hover:bg-slate-50';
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

        loadLocationData().then(() => {
            if (cityInput.value) setDistrictItems(cityInput.value);
            if (cityInput.value && districtInput.value) setNeighItems(cityInput.value, districtInput.value);
        });
    }
    </script>
    <style>
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    </style>
</body>
</html>

