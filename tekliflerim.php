<?php 
require_once "core/config.php"; 
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");
$page_title = 'Teklif Listem | YNTech';

// Veritabanından güncel ürün bilgilerini çek (Fiyat senkronizasyonu için)
$all_prods_res = $conn->query("SELECT name, url_slug, price, currency FROM products WHERE is_active = 1");
$prod_info_map = [];
while($row = $all_prods_res->fetch_assoc()){
    $prod_info_map[$row['url_slug']] = [
        'name' => $row['name'],
        'price' => $row['price'],
        'currency' => $row['currency']
    ];
}

// Giriş yapmış kullanıcı için veritabanındaki teklifleri çek
$db_quotes = [];
if (isset($_SESSION['user_id'])) {
    $uid = intval($_SESSION['user_id']);
    $q_res = $conn->query("
        SELECT qi.*, p.name, p.url_slug, p.price, p.currency, p.img, p.min_satis_adeti, p.step 
        FROM quote_items qi
        JOIN products p ON qi.product_id = p.id
        WHERE qi.user_id = $uid
    ");
    while($q_row = $q_res->fetch_assoc()) {
        $db_quotes[] = [
            'id' => $q_row['product_id'],
            'title' => $q_row['name'],
            'price' => $q_row['price'],
            'img' => $q_row['img'],
            'slug' => $q_row['url_slug'],
            'min' => $q_row['min_satis_adeti'],
            'step' => $q_row['step'],
            'quantity' => $q_row['quantity']
        ];
    }
}
?>
<script>
    window.dbQuotes = <?= json_encode($db_quotes) ?>;
</script>
<?php
require_once "includes/head.php";
?>
<body class="bg-surface text-on-surface">
  <?php require_once 'navbar.php'; ?>

  <main class="pt-32 pb-20">
    <div class="max-w-7xl mx-auto px-4 md:px-6">
        <div class="flex items-center justify-between mb-10">
            <div>
                <h2 class="text-3xl md:text-4xl font-black tracking-tight flex items-center gap-3">
                    <span class="material-symbols-outlined text-primary text-3xl">list_alt</span>
                    Teklif Listem
                </h2>
                <p class="text-slate-400 font-medium text-sm mt-1">Seçtiğiniz ürünleri gözden geçirin ve teklif talebinizi iletin.</p>
            </div>
            <a href="kategoriler" class="text-sm font-bold text-sky-600 hover:underline flex items-center gap-1 group">
                <span class="material-symbols-outlined text-sm transition-transform group-hover:-translate-x-1">arrow_back</span>
                Alışverişe Devam Et
            </a>
        </div>

        <div class="flex flex-col lg:flex-row gap-8 xl:gap-12" id="quote-main-content">
            <!-- Ürün Listesi Tablosu -->
            <div class="flex-1 min-w-0">
                <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 rounded-[2rem] overflow-hidden shadow-sm">
                    <table class="w-full table-fixed">
                        <thead class="bg-slate-50 dark:bg-slate-800/50 border-b border-slate-200 dark:border-slate-800 text-[10px] text-slate-400 uppercase font-black tracking-widest">
                            <tr>
                                <th class="px-6 py-5 text-left w-[45%] md:w-auto">Ürün Detayı</th>
                                <th class="px-4 py-5 text-center w-24">Adet</th>
                                <th class="px-4 py-5 text-right hidden sm:table-cell w-28">Birim Fiyat</th>
                                <th class="px-4 py-5 text-right w-28">Toplam</th>
                                <th class="px-6 py-5 w-16"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800" id="quote-table-body">
                            <!-- JS ile doldurulacak -->
                            <tr>
                                <td colspan="5" class="py-24 text-center">
                                    <div class="flex flex-col items-center">
                                        <span class="animate-spin material-symbols-outlined text-primary text-3xl mb-4">sync</span>
                                        <p class="text-slate-400 font-black text-xs uppercase tracking-widest">Yükleniyor...</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Sağ Sidebar: Özet ve Form -->
            <div class="w-full lg:w-80 xl:w-96 shrink-0 sticky top-32">
                <div class="space-y-6">
                    <!-- Form Kartı -->
                    <div class="bg-white dark:bg-slate-900 border border-slate-100 dark:border-slate-800 p-8 rounded-[2.5rem] shadow-2xl relative overflow-hidden">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-primary/5 rounded-full -mr-16 -mt-16 blur-2xl"></div>
                        
                        <div class="flex items-center gap-4 mb-8">
                            <div class="w-12 h-12 rounded-2xl bg-primary flex items-center justify-center text-white shadow-lg shadow-primary/30">
                                <span class="material-symbols-outlined notranslate" translate="no">edit_note</span>
                            </div>
                            <div>
                                <h3 class="text-xl font-black">Teklif Formu</h3>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">Bilgilerinizi Doğrulayın</p>
                            </div>
                        </div>

                        <div id="quote-summary-container" class="mb-8"></div>

                        <form id="final-quote-form" onsubmit="prepareAndSubmit(event)" class="space-y-4">
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 ml-2">Ad Soyad</label>
                                <input type="text" name="full_name" required value="<?php echo $_SESSION['user_name'] ?? ''; ?>" class="w-full bg-slate-50 dark:bg-slate-950 border border-transparent focus:border-primary/20 rounded-2xl py-3.5 px-6 focus:ring-4 focus:ring-primary/5 transition-all text-sm font-bold" placeholder="Ad Soyad">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 ml-2">E-Posta</label>
                                <input type="email" name="email" required value="<?php echo $_SESSION['user_email'] ?? ''; ?>" class="w-full bg-slate-50 dark:bg-slate-950 border border-transparent focus:border-primary/20 rounded-2xl py-3.5 px-6 focus:ring-4 focus:ring-primary/5 transition-all text-sm font-bold" placeholder="E-Posta">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 ml-2">Telefon</label>
                                <input type="text" name="phone" required value="<?php echo $_SESSION['user_phone'] ?? ''; ?>" class="w-full bg-slate-50 dark:bg-slate-950 border border-transparent focus:border-primary/20 rounded-2xl py-3.5 px-6 focus:ring-4 focus:ring-primary/5 transition-all text-sm font-bold" placeholder="Telefon">
                            </div>
                            <div class="space-y-1.5">
                                <label class="text-[10px] font-black uppercase tracking-widest text-slate-400 ml-2">Notunuz</label>
                                <textarea name="note" class="w-full bg-slate-50 dark:bg-slate-950 border border-transparent focus:border-primary/20 rounded-2xl py-3.5 px-6 h-24 resize-none text-sm font-bold" placeholder="Eklemek istediğiniz not..."></textarea>
                            </div>
                            <button type="submit" class="w-full bg-primary text-white py-4.5 rounded-2xl font-black text-sm tracking-widest shadow-xl shadow-primary/20 hover:bg-sky-700 hover:scale-[1.02] active:scale-[0.98] transition-all flex items-center justify-center gap-3 mt-4">
                                TEKLİF TALEBİNİ GÖNDER
                                <span class="material-symbols-outlined text-xl notranslate" translate="no">send</span>
                            </button>
                        </form>
                    </div>

                    <button type="button" onclick="history.back()" class="w-full text-[10px] font-black text-slate-400 uppercase tracking-widest hover:text-primary transition-colors flex items-center justify-center gap-2 group">
                        <span class="material-symbols-outlined text-sm transition-transform group-hover:-translate-x-1">arrow_back</span>
                        Geri Dön
                    </button>
                </div>
            </div>
        </div>
    </div>
  </main>

  <?php require_once 'includes/footer.php'; ?>
  <?php require_once 'includes/footer_scripts.php'; ?>

  <script>
    window.USD_RATE = window.usdRate || 1;
    const prodInfoMap = <?= json_encode($prod_info_map) ?> || {};

    const parsePrice = (str) => {
        if (!str) return 0;
        let val = String(str).replace(/[₺$\s]/g, "");
        if (val.includes(',') && val.includes('.')) {
            val = val.replace(/\./g, "").replace(',', '.');
        } else if (val.includes(',')) {
            val = val.replace(',', '.');
        } else if (val.includes('.')) {
            const parts = val.split('.');
            if (parts[parts.length - 1].length === 3) {
                val = val.replace(/\./g, "");
            }
        }
        return parseFloat(val) || 0;
    };

    const formatPrice = (num, hasDollar = true) => {
        let formatted = new Intl.NumberFormat('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(num);
        return hasDollar ? "$ " + formatted : "₺ " + formatted;
    };

    function calculateTotals() {
        const rawList = (window.isLoggedIn && window.dbQuotes) ? JSON.stringify(window.dbQuotes) : localStorage.getItem("yntech_quote_list");
        let list = JSON.parse(rawList || "[]");
        let subUsd = 0, subTl = 0;
        const rate = window.USD_RATE || 1;

        list.forEach(item => {
            if (!item) return;
            const dbInfo = prodInfoMap[item.slug] || {};
            const priceStr = dbInfo.price || item.price || "0";
            const currency = dbInfo.currency || (String(priceStr).includes('$') ? 'USD' : 'TRY');
            
            const p = parsePrice(priceStr);
            const q = parseInt(item.quantity) || 1;
            
            if (currency === 'USD') subUsd += p * q;
            else subTl += p * q;
        });

        const totalFullTl = subTl + (subUsd * rate);
        const taxVal = totalFullTl * 0.20;
        const grandTotal = totalFullTl + taxVal;

        const summaryContainer = document.getElementById('quote-summary-container');
        if (summaryContainer && list.length > 0) {
            summaryContainer.innerHTML = `
                <div class="space-y-4 p-5 bg-slate-50 dark:bg-slate-950 rounded-3xl border border-slate-100 dark:border-slate-800">
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-400 font-bold uppercase tracking-widest text-[9px]">Ara Toplam (USD)</span>
                        <span class="font-black text-slate-700 dark:text-slate-200">${formatPrice(subUsd, true)}</span>
                    </div>
                    <div class="flex justify-between items-center text-xs">
                        <span class="text-slate-400 font-bold uppercase tracking-widest text-[9px]">Ara Toplam (TL)</span>
                        <span class="font-black text-slate-700 dark:text-slate-200">${formatPrice(subTl, false)}</span>
                    </div>
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex justify-between items-center text-xs">
                        <span class="text-slate-400 font-bold uppercase tracking-widest text-[9px]">KDV (%20)</span>
                        <span class="font-black text-primary">₺ ${taxVal.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                    </div>
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800">
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1">Tahmini Genel Toplam</p>
                        <div class="flex items-baseline gap-2">
                            <span class="text-2xl font-black text-emerald-600 tracking-tight">₺ ${grandTotal.toLocaleString('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</span>
                        </div>
                    </div>
                </div>
            `;
        } else if (summaryContainer) {
            summaryContainer.innerHTML = '';
        }
    }

    function renderQuoteList() {
        const tableBody = document.getElementById("quote-table-body");
        const mainContent = document.getElementById("quote-main-content");
        if (!tableBody) return;

        let list = [];
        if (window.isLoggedIn && window.dbQuotes) {
            list = window.dbQuotes;
        } else {
            const rawList = localStorage.getItem("yntech_quote_list");
            list = JSON.parse(rawList || "[]");
        }
        
        if (!Array.isArray(list)) list = [];

        if (list.length === 0) {
            mainContent.innerHTML = `<div class="w-full py-24 text-center bg-white dark:bg-slate-900 rounded-[3rem] border border-slate-100 dark:border-slate-800 shadow-sm flex flex-col items-center">
                <div class="w-24 h-24 bg-slate-50 dark:bg-slate-800 rounded-full flex items-center justify-center mb-6"><span class="material-symbols-outlined text-5xl text-slate-300">shopping_cart_off</span></div>
                <h3 class="text-2xl font-black mb-2 text-slate-800">Listeniz Boş</h3>
                <p class="text-slate-400 font-medium mb-8">Henüz teklif listesine ürün eklemediniz.</p>
                <a href="kategoriler" class="bg-primary text-white px-10 py-5 rounded-2xl font-black hover:bg-sky-700 shadow-xl shadow-primary/20 transition-all uppercase tracking-widest text-sm">Ürünlere Göz At</a>
            </div>`;
            return;
        }

        let html = "";
        list.forEach((item, index) => {
            if (!item) return;
            
            const dbInfo = prodInfoMap[item.slug] || {};
            const title = dbInfo.name || item.title || 'Ürün';
            const priceStr = dbInfo.price || item.price || "0";
            const currency = dbInfo.currency || (String(priceStr).includes('$') ? 'USD' : 'TRY');
            const hasDollar = (currency === 'USD');
            
            const unitPrice = parsePrice(priceStr);
            const qty = item.quantity || 1;
            const total = unitPrice * qty;

            html += `
            <tr class="hover:bg-slate-50/50 dark:hover:bg-slate-800/30 transition-colors">
                <td class="px-6 py-6">
                    <div class="flex items-center gap-4">
                        <img src="${item.img || 'assets/img/no-image.png'}" class="w-16 h-16 object-cover rounded-xl border border-slate-100 dark:border-slate-800 bg-white shadow-sm shrink-0">
                        <div class="min-w-0">
                            <a href="urun-${item.slug}" class="font-black text-sm text-slate-900 dark:text-white hover:text-primary transition-colors block truncate uppercase" title="${title}">${title}</a>
                            <p class="text-[10px] text-slate-400 font-bold mt-0.5">Kod: ${item.slug.toUpperCase()}</p>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-6">
                    <div class="flex items-center justify-center">
                        <div class="flex items-center border border-slate-100 dark:border-slate-800 rounded-xl bg-white dark:bg-slate-950 shadow-sm">
                            <button onclick="changeQty(${index}, -1)" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-primary transition-colors"><span class="material-symbols-outlined text-sm">remove</span></button>
                            <span class="font-black text-sm w-8 text-center text-slate-700 dark:text-slate-300">${qty}</span>
                            <button onclick="changeQty(${index}, 1)" class="w-9 h-9 flex items-center justify-center text-slate-400 hover:text-primary transition-colors"><span class="material-symbols-outlined text-sm">add</span></button>
                        </div>
                    </div>
                </td>
                <td class="px-4 py-6 text-right hidden sm:table-cell">
                    <span class="text-sm font-black text-slate-400">${formatPrice(unitPrice, hasDollar)}</span>
                </td>
                <td class="px-4 py-6 text-right">
                    <div class="flex flex-col items-end">
                        <span class="font-black text-slate-900 dark:text-white text-base">${formatPrice(total, hasDollar)}</span>
                        ${hasDollar ? `
                            <span class="text-[10px] font-black text-emerald-600 uppercase tracking-tighter mt-1 converted-price" data-usd-price="${total}">
                                ₺ ${(total * window.USD_RATE).toLocaleString('tr-TR', {minimumFractionDigits:2})}
                            </span>
                        ` : ''}
                    </div>
                </td>
                <td class="px-6 py-6 text-right">
                    <button onclick="removeItem(${index})" class="text-slate-200 hover:text-red-500 transition-colors">
                        <span class="material-symbols-outlined text-xl">delete</span>
                    </button>
                </td>
            </tr>`;
        });
        tableBody.innerHTML = html;
        calculateTotals();
    }

    window.removeItem = async (i) => {
        let list = (window.isLoggedIn && window.dbQuotes) ? window.dbQuotes : JSON.parse(localStorage.getItem("yntech_quote_list") || "[]");
        const item = list[i];

        if (window.isLoggedIn) {
            const fd = new FormData();
            fd.append('action', 'remove');
            fd.append('product_id', item.id);
            fd.append('csrf_token', window.csrfToken || '');
            await fetch('actions/quote_manage.php', { method: 'POST', body: fd });
            window.dbQuotes.splice(i, 1);
        } else {
            list.splice(i, 1);
            localStorage.setItem("yntech_quote_list", JSON.stringify(list));
        }
        
        renderQuoteList();
        if(typeof updateQuoteBadge === 'function') updateQuoteBadge();
    };

    window.changeQty = async (i, d) => {
        let list = (window.isLoggedIn && window.dbQuotes) ? window.dbQuotes : JSON.parse(localStorage.getItem("yntech_quote_list") || "[]");
        let item = list[i];
        let q = parseInt(item.quantity) || 1;
        let step = parseInt(item.step) || 1;
        let min = parseInt(item.min) || 1;
        
        const oldQty = q;
        q += (d * step);
        if (q < min) q = min;
        
        if (q === oldQty) return;
        item.quantity = q;

        if (window.isLoggedIn) {
            const fd = new FormData();
            fd.append('action', 'add'); 
            fd.append('product_id', item.id);
            fd.append('quantity', d * step);
            fd.append('csrf_token', window.csrfToken || '');
            await fetch('actions/quote_manage.php', { method: 'POST', body: fd });
        } else {
            localStorage.setItem("yntech_quote_list", JSON.stringify(list));
        }
        
        renderQuoteList();
    };

    window.prepareAndSubmit = async (e) => {
        e.preventDefault();
        const list = (window.isLoggedIn && window.dbQuotes) ? window.dbQuotes : JSON.parse(localStorage.getItem("yntech_quote_list") || "[]");
        if (list.length === 0) return;
        
        const btn = e.target.querySelector('button[type="submit"]');
        const icon = btn.querySelector('.material-symbols-outlined');
        const originalText = btn.innerHTML;

        btn.disabled = true;
        btn.innerHTML = '<span class="animate-spin material-symbols-outlined">sync</span> GÖNDERİLİYOR...';

        const fd = new FormData(e.target);
        fd.append('quote_data', JSON.stringify(list));
        
        try {
            const res = await fetch('actions/submit_teklif.php', { method: 'POST', body: fd });
            const data = await res.json();
            if (data.success) {
                Swal.fire({
                    title: 'Teklif Talebiniz Alındı!',
                    text: data.message,
                    icon: 'success',
                    confirmButtonText: 'Tamam',
                    confirmButtonColor: '#006492',
                    customClass: {
                        popup: 'rounded-[2rem]',
                        confirmButton: 'rounded-xl px-10 py-3 font-black uppercase text-xs tracking-widest'
                    }
                });
                
                localStorage.removeItem('yntech_quote_list');
                if (window.isLoggedIn) {
                    const fdClear = new FormData();
                    fdClear.append('action', 'clear');
                    fdClear.append('csrf_token', window.csrfToken || '');
                    fetch('actions/quote_manage.php', { method: 'POST', body: fdClear });
                    window.dbQuotes = [];
                }

                renderQuoteList();
                e.target.reset();
            } else {
                Swal.fire('Hata', data.message, 'error');
            }
        } catch(err) { 
            Swal.fire('Hata', 'İşlem başarısız.', 'error'); 
        } finally { 
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    };

    document.addEventListener("DOMContentLoaded", renderQuoteList);
  </script>
</body>
</html>
