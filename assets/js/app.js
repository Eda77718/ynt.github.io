/**
 * YNTech Global App Logic
 */

function normalizeQtyToRule(qty, minQty, stepQty) {
    const min = Math.max(1, parseInt(minQty || 1, 10));
    const step = Math.max(1, parseInt(stepQty || 1, 10));
    let q = parseInt(qty || min, 10);
    if (!Number.isFinite(q) || q < min) q = min;
    const offset = q - min;
    if (offset % step === 0) return q;
    return min + (Math.ceil(offset / step) * step);
}

function updateQuoteBadge() {
    const list = JSON.parse(localStorage.getItem('yntech_quote_list') || '[]');
    const count = list.length;

    const badgeById = document.getElementById('quote-badge');
    if (badgeById) {
        if (count > 0) {
            badgeById.textContent = count;
            badgeById.classList.remove('hidden');
            badgeById.style.display = 'flex';
        } else {
            badgeById.classList.add('hidden');
            badgeById.style.display = 'none';
        }
    }

    const badgesByClass = document.querySelectorAll('.quote-badge');
    badgesByClass.forEach(badge => {
        if (count > 0) {
            badge.textContent = count;
            badge.classList.remove('hidden');
            badge.style.display = 'flex';
        } else {
            badge.classList.add('hidden');
            badge.style.display = 'none';
        }
    });
}

async function addToQuote(productId, title, price, img, slug, min, step, redirect) {
    const quoteList = JSON.parse(localStorage.getItem('yntech_quote_list') || '[]');
    const minQty = Math.max(1, parseInt(min || 1, 10));
    const stepQty = Math.max(1, parseInt(step || 1, 10));

    // Database Sync if logged in
    if (window.isLoggedIn) {
        try {
            const fd = new FormData();
            fd.append('action', 'add');
            fd.append('product_id', productId);
            fd.append('quantity', minQty);
            fd.append('csrf_token', window.csrfToken);
            
            const res = await fetch('actions/quote_manage.php', { method: 'POST', body: fd });
            const data = await res.json();
            
            if (!data.success) {
                showToast('Hata', data.message || 'Teklif listesine eklenemedi.', 'error');
                return;
            }
        } catch (err) {
            console.error('Quote Sync Error:', err);
        }
    }

    const existingIndex = quoteList.findIndex(item => (productId && item.id == productId) || item.title === title || (slug && item.slug === slug));

    if (existingIndex > -1) {
        const item = quoteList[existingIndex];
        item.quantity = (item.quantity || minQty) + (item.step || stepQty);
    } else {
        quoteList.push({
            id: productId,
            title,
            price,
            img,
            slug,
            min: minQty,
            step: stepQty,
            quantity: minQty
        });
    }

    localStorage.setItem('yntech_quote_list', JSON.stringify(quoteList));
    updateQuoteBadge();

    if (redirect) {
        window.location.href = 'tekliflerim';
        return;
    }

    showToast('Başarılı', 'Ürün teklif listesine eklendi.', 'success');
}

function askStock(productName) {
    const phoneNumber = '905348516809';
    const message = encodeURIComponent(`Merhaba, "${productName}" ürünü stokta yok gözüküyor. Ne zaman geleceği hakkında bilgi alabilir miyim?`);
    const waUrl = `https://wa.me/${phoneNumber}?text=${message}`;
    window.open(waUrl, '_blank');
}

async function addToCart(productId, quantity = 1) {
    const btn = document.getElementById('add-to-cart-btn');
    if (btn) {
        btn.disabled = true;
        btn.originalContent = btn.innerHTML;
        btn.innerHTML = '<span class="material-symbols-outlined animate-spin text-sm">sync</span> Ekleniyor...';
    }

    try {
        const formData = new FormData();
        formData.append('product_id', productId);
        formData.append('quantity', quantity);

        const res = await fetch('cart_add.php', { method: 'POST', body: formData });
        const data = await res.json();

        if (data.success) {
            const badge = document.getElementById('cart-badge');
            if (badge) {
                badge.textContent = data.cart_count;
                badge.classList.remove('hidden');
                badge.style.display = 'flex';
            }

            showToast('Başarılı', 'Ürün sepete eklendi.', 'success');
        } else {
            showToast('Hata', data.message || 'Sepete eklenemedi.', 'error');
        }
    } catch (err) {
        showToast('Hata', 'Bağlantı hatası oluştu.', 'error');
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = btn.originalContent;
        }
    }
}

function openMobileDrawer() {
    const drawer = document.getElementById('mobile-drawer');
    const overlay = document.getElementById('drawer-overlay');
    const content = document.getElementById('drawer-content');
    if (!drawer) return;

    drawer.classList.remove('hidden');
    document.body.classList.add('drawer-open');

    setTimeout(() => {
        if (overlay) overlay.classList.replace('opacity-0', 'opacity-100');
        if (content) content.classList.replace('-translate-x-full', 'translate-x-0');
    }, 10);
}

function closeMobileDrawer() {
    const drawer = document.getElementById('mobile-drawer');
    const overlay = document.getElementById('drawer-overlay');
    const content = document.getElementById('drawer-content');
    if (!drawer) return;

    if (overlay) overlay.classList.replace('opacity-100', 'opacity-0');
    if (content) content.classList.replace('translate-x-0', '-translate-x-full');

    setTimeout(() => {
        drawer.classList.add('hidden');
        document.body.classList.remove('drawer-open');
    }, 500);
}

async function syncPriceConversion() {
    let rate = window.usdRate || 0;

    const updateUI = (r) => {
        document.querySelectorAll('.usd-rate-display').forEach(el => {
            el.textContent = r.toFixed(2) + ' TL';
        });

        const rateText = document.getElementById('current-usd-rate-text');
        if (rateText) {
            rateText.textContent = '1 USD = ' + r.toFixed(4) + ' TL';
        }

        document.querySelectorAll('.converted-price').forEach(el => {
            const usd = parseFloat(el.getAttribute('data-usd-price'));
            if (!isNaN(usd) && !isNaN(r) && r > 0) {
                el.textContent = 'TL Karşılığı: ' + (usd * r).toFixed(2) + ' TL';
            }
        });
    };

    if (rate > 0) {
        updateUI(rate);
    }

    // Still fetch in background to keep it fresh if it was stale or missing
    try {
        const r = await fetch('ajax/handler.php?action=get_currency');
        const d = await r.json();
        if (d.success) {
            const newRate = parseFloat(d.data.rate);
            if (newRate !== rate) {
                window.usdRate = newRate;
                updateUI(newRate);
            }
        }
    } catch (e) { }
}

function initSearch() {
    const searchInput = document.getElementById('global-search-input');
    const searchPopover = document.getElementById('search-popover');
    const searchResults = document.getElementById('search-results');
    if (!searchInput || !searchPopover || !searchResults) return;

    searchInput.addEventListener('focus', () => {
        if (searchInput.value.trim().length > 0) {
            searchPopover.classList.remove('hidden');
        }
    });

    searchInput.addEventListener('input', function (e) {
        const term = e.target.value.toLowerCase().trim();
        if (term.length < 1) {
            searchPopover.classList.add('hidden');
            searchResults.innerHTML = `
                <div class="p-16 flex flex-col items-center justify-center text-center text-slate-400">
                    <div class="w-16 h-16 rounded-3xl bg-slate-50 dark:bg-slate-800 flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-3xl opacity-20 notranslate" translate="no">search</span>
                    </div>
                    <p class="text-sm font-bold tracking-tight text-slate-500">Aramaya başlayın...</p>
                    <p class="text-[10px] uppercase font-bold tracking-tighter mt-1 opacity-50">Ürün adı veya kodu yazın</p>
                </div>`;
            return;
        }

        searchPopover.classList.remove('hidden');
        const filtered = (window.siteProducts || []).filter(p => {
            const name = String(p.name || '').toLowerCase();
            const sku = String(p.sku || '').toLowerCase();
            const desc = String(p.description || '').toLowerCase();
            return name.includes(term) || sku.includes(term) || desc.includes(term);
        }).slice(0, 6);

        if (filtered.length === 0) {
            searchResults.innerHTML = `
                <div class="p-16 flex flex-col items-center justify-center text-center text-slate-400">
                    <div class="w-16 h-16 rounded-3xl bg-red-50 dark:bg-red-950/20 text-red-500 flex items-center justify-center mb-4">
                        <span class="material-symbols-outlined text-3xl notranslate" translate="no">search_off</span>
                    </div>
                    <p class="text-sm font-bold tracking-tight text-slate-700 dark:text-slate-300">Ürün bulunamadı.</p>
                    <p class="text-[10px] uppercase font-bold tracking-tighter mt-1 opacity-50">Farklı bir anahtar kelime deneyin</p>
                </div>`;
            return;
        }

        searchResults.innerHTML = filtered.map(p => `
            <a href="urun-${p.url_slug}" class="flex items-center gap-4 p-4 rounded-[2rem] hover:bg-slate-50 dark:hover:bg-slate-800 transition-all group active:scale-[0.98]">
              <div class="w-14 h-14 rounded-2xl bg-slate-100 dark:bg-slate-950 overflow-hidden shrink-0 border border-slate-100 dark:border-slate-800 shadow-sm relative">
                    <img src="${p.img || 'assets/img/no-image.png'}" alt="${p.name}"
                        class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out opacity-90 group-hover:opacity-100"
                        onerror="this.onerror=null; this.src='assets/img/no-image.png'"/>
              </div>
              <div class="flex-1 min-w-0">
                <p class="text-sm font-black text-slate-800 dark:text-slate-100 truncate group-hover:text-primary transition-colors">${p.name}</p>
                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest mt-0.5">${p.sku || 'KOD YOK'}</p>
              </div>
              <div class="text-right shrink-0 bg-slate-50 dark:bg-slate-950 px-3 py-1.5 rounded-xl border border-slate-100 dark:border-slate-800">
                <p class="text-xs font-black text-primary tracking-tighter">${p.currency === 'USD' ? '$ ' : ''}${p.price}${p.currency !== 'USD' ? ' ₺' : ''}</p>
              </div>
            </a>
        `).join('');
    });

    document.addEventListener('click', (e) => {
        if (!searchPopover.contains(e.target) && !searchInput.contains(e.target)) {
            searchPopover.classList.add('hidden');
        }
    });
}

function initFancybox() {
    if (typeof Fancybox !== 'undefined') {
        Fancybox.bind('[data-fancybox]', {});
    }
}

function highlightActiveNavLink() {
    const currentPath = window.location.pathname.split('/').pop() || './';
    const navLinks = document.querySelectorAll('.nav-link');
    navLinks.forEach(link => {
        const href = link.getAttribute('href');
        if (href === currentPath || (currentPath === './' && href === './')) {
            link.classList.remove('text-slate-600', 'dark:text-slate-400', 'font-medium');
            link.classList.add('text-sky-600', 'dark:text-sky-400', 'font-bold', 'border-b-2', 'border-sky-600');
        }
    });
}

(function () {
    let initialVersion = null;
    async function checkVersion() {
        try {
            const r = await fetch('ajax/handler.php?action=get_sync_version&t=' + Date.now());
            const d = await r.json();
            const currentVersion = String(d.version || '0');
            if (initialVersion === null) {
                initialVersion = currentVersion;
            } else if (currentVersion !== initialVersion) {
                location.reload();
            }
        } catch (e) {
            // no-op
        }
    }
    setInterval(checkVersion, 15000);
})();

document.addEventListener('input', function (e) {
    if (!(e.target && e.target.name === 'phone')) return;

    let val = e.target.value.replace(/\D/g, '');
    if (val.startsWith('0')) val = val.substring(1);
    val = val.substring(0, 10);

    let res = '';
    if (val.length > 0) res += '0 (' + val.substring(0, 3);
    if (val.length >= 4) res += ') ' + val.substring(3, 6);
    if (val.length >= 7) res += ' ' + val.substring(6, 8);
    if (val.length >= 9) res += ' ' + val.substring(8, 10);

    e.target.value = val.length === 0 ? '' : res;
});

document.addEventListener('click', (event) => {
    const target = event.target;
    if (!(target instanceof Element)) return;
    if (target.closest('#mobile-drawer a')) {
        closeMobileDrawer();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const drawer = document.getElementById('mobile-drawer');
    if (!drawer || drawer.classList.contains('hidden')) return;
    closeMobileDrawer();
});

document.addEventListener('DOMContentLoaded', () => {
    updateQuoteBadge();
    syncPriceConversion();
    initSearch();
    initFancybox();
    highlightActiveNavLink();
});
