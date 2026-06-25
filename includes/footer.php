<?php
$footer_settings = [];
if(isset($conn)){
    $res = $conn->query("SELECT * FROM site_settings WHERE setting_key LIKE 'footer_%'");
    if($res) {
        while($r = $res->fetch_assoc()){
            $footer_settings[$r['setting_key']] = $r['setting_value'];
        }
    }
}
$f_brand = $footer_settings['footer_brand'] ?? 'YNTech';
$f_copy  = $footer_settings['footer_copy'] ?? '© ' . date('Y') . ' YNTech. Günlük Yaşam İçin Yenilikçi Teknoloji. Tüm hakları saklıdır.';
$f_web   = $footer_settings['footer_social_web'] ?? '#';
$f_email = $footer_settings['footer_social_email'] ?? '#';
$f_share = $footer_settings['footer_social_share'] ?? '#';
?>
<footer class="relative w-full py-16 px-6 bg-slate-50 dark:bg-slate-950 border-t border-slate-200 dark:border-slate-800">
    <div class="grid grid-cols-1 md:grid-cols-4 gap-12 max-w-7xl mx-auto">
        <div class="space-y-6">
            <img src="<?= ($site_url ?? '') ?>assets/img/logo.png" alt="YNTech Logo" class="h-16 w-auto object-contain mb-6">
            <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400"><?= htmlspecialchars($f_copy) ?></p>
            <div class="flex gap-4">
                <a href="<?= htmlspecialchars($f_web) ?>" class="w-10 h-10 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-400 hover:text-primary hover:border-primary transition-all shadow-sm">
                    <span class="material-symbols-outlined notranslate text-sm" translate="no">public</span>
                </a>
                <a href="<?= htmlspecialchars($f_email) ?>" class="w-10 h-10 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-400 hover:text-primary hover:border-primary transition-all shadow-sm">
                    <span class="material-symbols-outlined notranslate text-sm" translate="no">alternate_email</span>
                </a>
                <a href="<?= htmlspecialchars($f_share) ?>" class="w-10 h-10 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 flex items-center justify-center text-slate-400 hover:text-primary hover:border-primary transition-all shadow-sm">
                    <span class="material-symbols-outlined notranslate text-sm" translate="no">share</span>
                </a>
            </div>
        </div>
        
        <div>
            <h5 class="font-black mb-6 uppercase text-[10px] tracking-[0.2em] text-slate-400">Kategoriler</h5>
            <ul class="space-y-3">
                <?php
                if (isset($conn)) {
                    $f_res = $conn->query("SELECT title, url_slug FROM categories ORDER BY title ASC LIMIT 12");
                    while ($f_cat = $f_res->fetch_assoc()):
                ?>
                <li><a class="text-slate-500 dark:text-slate-400 hover:text-primary hover:translate-x-1 transition-all inline-block text-sm font-bold" href="kategori-<?= $f_cat['url_slug'] ?>"><?= $f_cat['title'] ?></a></li>
                <?php endwhile; } ?>
            </ul>
        </div>
        
        <div>
            <h5 class="font-black mb-6 uppercase text-[10px] tracking-[0.2em] text-slate-400">Kurumsal</h5>
            <ul class="space-y-3">
                <li><a class="text-slate-500 dark:text-slate-400 hover:text-primary hover:translate-x-1 transition-all inline-block text-sm font-bold" href="hakkimizda">Hakkımızda</a></li>
                <li><a class="text-slate-500 dark:text-slate-400 hover:text-primary hover:translate-x-1 transition-all inline-block text-sm font-bold" href="#">Gizlilik Politikası</a></li>
                <li><a class="text-slate-500 dark:text-slate-400 hover:text-primary hover:translate-x-1 transition-all inline-block text-sm font-bold" href="iletisim">İletişim</a></li>
            </ul>
        </div>
        
        <div>
            <h5 class="font-black mb-6 uppercase text-[10px] tracking-[0.2em] text-slate-400">Bülten</h5>
            <p class="text-xs text-slate-500 dark:text-slate-400 mb-6 leading-relaxed">En yeni teknoloji duyurularından ve özel fırsatlardan haberdar olun.</p>
            <form id="newsletter-form" class="flex p-1 bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-inner group transition-all focus-within:ring-2 focus-within:ring-primary/20">
                <input name="email" class="bg-transparent border-none px-4 py-2 w-full outline-none text-sm dark:text-white" placeholder="E-posta Adresiniz" type="email" required>
                <button type="submit" class="bg-primary hover:bg-primary/90 text-white w-10 h-10 rounded-xl flex items-center justify-center transition-all shadow-lg shadow-primary/20 active:scale-95 group-submit">
                    <span class="material-symbols-outlined notranslate text-sm group-submit-icon" translate="no">send</span>
                </button>
            </form>
            <div id="newsletter-status" class="mt-3 text-[10px] font-bold hidden animate-fade-in"></div>
        </div>
    </div>
</footer>

<script>
document.getElementById('newsletter-form')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const form = this;
    const input = form.querySelector('input');
    const btn = form.querySelector('button');
    const icon = btn.querySelector('.group-submit-icon');
    const status = document.getElementById('newsletter-status');
    const email = input.value;

    btn.disabled = true;
    btn.style.opacity = '0.5';
    icon.innerText = 'sync';
    icon.classList.add('animate-spin');

    const formData = new FormData();
    formData.append('email', email);
    formData.append('action', 'newsletter_subscribe');

    fetch('<?= $site_url ?? '' ?>ajax/handler.php', {
        method: 'POST',
        body: formData
    })
    .then(async r => {
        const text = await r.text();
        try {
            return JSON.parse(text);
        } catch(e) {
            console.error("Invalid JSON:", text);
            throw new Error("Sunucudan geçersiz yanıt geldi.");
        }
    })
    .then(data => {
        status.innerText = data.message;
        status.classList.remove('hidden');
        if(data.status === 'success') {
            status.className = 'mt-3 text-[10px] font-bold text-emerald-500 animate-fade-in';
            form.reset();
        } else if(data.status === 'info') {
            status.className = 'mt-3 text-[10px] font-bold text-amber-500 animate-fade-in';
        } else {
            status.className = 'mt-3 text-[10px] font-bold text-red-500 animate-fade-in';
        }
        
        setTimeout(() => {
            status.classList.add('hidden');
        }, 5000);
    })
    .catch(err => {
        console.error(err);
        status.innerText = 'Bir hata oluştu, lütfen tekrar deneyin.';
        status.className = 'mt-3 text-[10px] font-bold text-red-500 animate-fade-in';
        status.classList.remove('hidden');
    })
    .finally(() => {
        btn.disabled = false;
        btn.style.opacity = '1';
        icon.innerText = 'send';
        icon.classList.remove('animate-spin');
    });
});
</script>

<style>
@keyframes toast-in { 
    from { transform: translateX(120px) scale(0.95); opacity: 0; } 
    to { transform: translateX(0) scale(1); opacity: 1; } 
}

.animate-toast-in { 
    animation: toast-in 0.55s cubic-bezier(0.34, 1.56, 0.64, 1) forwards; 
}
</style>

<!-- System Toast -->
<div id="system-toast" class="fixed bottom-6 right-6 z-[1000] p-4 min-w-[320px] max-w-sm bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-3xl flex items-start gap-4 shadow-[0_20px_50px_rgba(0,0,0,0.1)] backdrop-blur-md animate-toast-in hidden">
    <div class="flex-shrink-0 w-10 h-10 rounded-2xl bg-white shadow-sm flex items-center justify-center">
        <span id="toast-icon" class="material-symbols-outlined notranslate text-emerald-500 text-xl" translate="no">check_circle</span>
    </div>
    <div class="flex-1 pr-6">
        <p id="toast-title" class="font-black text-sm tracking-tight leading-none mb-1 text-slate-800">İşlem Başarılı</p>
        <p id="toast-message" class="text-[11px] font-medium opacity-70 leading-relaxed">Sistem güncellenmiştir.</p>
    </div>
    <button onclick="dismissToast()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 transition-colors">
        <span class="material-symbols-outlined notranslate text-sm" translate="no">close</span>
    </button>
    <!-- Progress bar -->
    <div class="absolute bottom-0 left-0 h-1 bg-emerald-500 opacity-30 rounded-full transition-all ease-linear" id="toast-progress" style="width: 0%;"></div>
</div>

<script>
function showToast(title, message, type = 'success') {
    const toast = document.getElementById('system-toast');
    const toastTitle = document.getElementById('toast-title');
    const toastMsg = document.getElementById('toast-message');
    const toastIcon = document.getElementById('toast-icon');
    const progressBar = document.getElementById('toast-progress');

    if (!toast) return;

    toastTitle.textContent = title;
    toastMsg.textContent = message;

    // Reset Styles
    toast.classList.remove('hidden');
    progressBar.style.transition = 'none';
    progressBar.style.width = '0%';

    if (type === 'success') {
        toast.className = "fixed bottom-6 right-6 z-[1000] p-4 min-w-[320px] max-w-sm bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-3xl flex items-start gap-4 shadow-[0_20px_50px_rgba(0,0,0,0.1)] backdrop-blur-md animate-toast-in";
        toastIcon.textContent = 'check_circle';
        toastIcon.className = "material-symbols-outlined notranslate text-emerald-500 text-xl";
        progressBar.className = "absolute bottom-0 left-0 h-1 bg-emerald-500 opacity-30 rounded-full transition-all ease-linear";
    } else {
        toast.className = "fixed bottom-6 right-6 z-[1000] p-4 min-w-[320px] max-w-sm bg-red-50 border border-red-100 text-red-700 rounded-3xl flex items-start gap-4 shadow-[0_20px_50px_rgba(0,0,0,0.1)] backdrop-blur-md animate-toast-in";
        toastIcon.textContent = 'error';
        toastIcon.className = "material-symbols-outlined notranslate text-red-500 text-xl";
        progressBar.className = "absolute bottom-0 left-0 h-1 bg-red-500 opacity-30 rounded-full transition-all ease-linear";
    }

    setTimeout(() => {
        progressBar.style.transition = 'width 3000ms linear';
        progressBar.style.width = '100%';
    }, 50);

    clearTimeout(window.toastTimer);
    window.toastTimer = setTimeout(dismissToast, 3000);
}

function dismissToast() {
    const toast = document.getElementById('system-toast');
    if (toast) toast.classList.add('hidden');
}
</script>

