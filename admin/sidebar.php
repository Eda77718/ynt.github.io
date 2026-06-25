<?php
if(!isset($page)) $page = 'dashboard';
require_once __DIR__ . '/../includes/admin_auth.php';
AdminAuth::check();

if(!isset($new_quotes)) {
    try {
        $new_quotes = $conn->query("SELECT COUNT(*) as count FROM quote_requests WHERE status='yeni'")->fetch_assoc()['count'];
    } catch (Exception $e) { $new_quotes = 0; }
}
if(!isset($new_orders)) {
    try {
        $new_orders = $conn->query("SELECT COUNT(*) as count FROM orders WHERE status='beklemede'")->fetch_assoc()['count'];
    } catch (Exception $e) { $new_orders = 0; }
}
if(!isset($unverified_users)) {
    try {
        $unverified_users = $conn->query("SELECT COUNT(*) as count FROM users WHERE is_verified=0")->fetch_assoc()['count'];
    } catch (Exception $e) { $unverified_users = 0; }
}
if(!isset($new_messages)) {
    try {
        $new_messages = $conn->query("SELECT COUNT(*) as count FROM contact_messages WHERE status='new'")->fetch_assoc()['count'];
    } catch (Exception $e) { $new_messages = 0; }
}

// Nav helper
function navItem($href, $icon, $label, $badge = 0, $badgeColor = 'bg-red-500', $currentPage = '') {
    $active = ($currentPage == $href);
    $base = "group flex items-center gap-3 px-3 py-2.5 rounded-xl transition-all duration-200 relative";
    $activeClass = $active
        ? "bg-gradient-to-r from-primary/10 to-sky-500/5 text-primary font-black border border-primary/20 shadow-sm shadow-primary/10"
        : "text-slate-500 hover:bg-slate-100/80 hover:text-slate-800";
    $iconActiveClass = $active ? "text-primary" : "text-slate-400 group-hover:text-slate-600";
    $labelActiveClass = $active ? "text-primary" : "";
    ?>
    <a href="<?= $href ?>" class="<?= $base ?> <?= $activeClass ?>">
        <?php if($active): ?>
        <span class="absolute left-0 top-1/2 -translate-y-1/2 w-0.5 h-6 bg-primary rounded-r-full"></span>
        <?php endif; ?>
        <span class="w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-all duration-200 <?= $active ? 'bg-primary/15' : 'bg-transparent group-hover:bg-slate-200/60' ?>">
            <span class="material-symbols-outlined notranslate text-[18px] <?= $iconActiveClass ?>" translate="no"><?= $icon ?></span>
        </span>
        <span class="font-bold text-sm flex-1 <?= $labelActiveClass ?>"><?= $label ?></span>
        <?php if($badge > 0): ?>
        <span class="<?= $badgeColor ?> text-white text-[9px] font-black min-w-[18px] h-[18px] px-1 flex items-center justify-center rounded-full shadow"><?= $badge ?></span>
        <?php endif; ?>
    </a>
    <?php
}
?>

<aside id="admin-sidebar" class="fixed lg:sticky top-0 left-0 h-screen w-64 flex flex-col z-[100] transition-transform duration-300 -translate-x-full lg:translate-x-0 shrink-0"
       style="background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%); border-right: 1px solid #e2e8f0;">
    
    <!-- Logo Area -->
    <div class="px-5 pt-6 pb-4">
        <div class="flex items-center justify-between mb-5">
            <div class="flex items-center gap-3">
                <div class="w-9 h-9 rounded-xl flex items-center justify-center shadow-lg shadow-primary/30" 
                     style="background: linear-gradient(135deg, #006492, #0099cc)">
                    <span class="material-symbols-outlined notranslate text-white text-[18px]" translate="no">bolt</span>
                </div>
                <div>
                    <h1 class="text-lg font-black tracking-tight text-slate-900 leading-none">YNTech</h1>
                    <p class="text-[9px] font-bold text-slate-400 uppercase tracking-widest mt-0.5">Admin Panel</p>
                </div>
            </div>
            <button onclick="toggleSidebar()" class="lg:hidden w-8 h-8 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400 hover:bg-slate-200 transition-colors">
                <span class="material-symbols-outlined notranslate text-sm" translate="no">close</span>
            </button>
        </div>
        
        <!-- Admin Profile Chip -->
        <div class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl bg-slate-100/80 border border-slate-200/60">
            <div class="w-7 h-7 rounded-lg bg-gradient-to-br from-primary to-sky-400 flex items-center justify-center shrink-0">
                <span class="text-white text-[10px] font-black"><?= strtoupper(substr($_SESSION['admin_name'] ?? 'A', 0, 1)) ?></span>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs font-black text-slate-700 truncate"><?= htmlspecialchars($_SESSION['admin_name'] ?? 'Yönetici') ?></p>
                <div class="flex items-center gap-1 mt-0.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <p class="text-[9px] font-bold text-emerald-600 uppercase tracking-widest">Aktif</p>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Divider -->
    <div class="mx-5 border-t border-slate-200/60 mb-3"></div>

    <!-- Navigation -->
    <nav class="flex-1 px-3 space-y-0.5 overflow-y-auto pb-4">
        
        <p class="text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 px-3 pb-2 pt-1">Genel</p>
        <?php navItem('dashboard', 'dashboard', 'Dashboard', 0, '', $page); ?>
        
        <p class="text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 px-3 pb-2 pt-4">Katalog</p>
        <?php if (AdminAuth::can('product_view')) navItem('products', 'inventory_2', 'Ürünler', 0, '', $page); ?>
        <?php if (AdminAuth::can('category_manage')) navItem('categories', 'category', 'Kategoriler', 0, '', $page); ?>
        <?php if (AdminAuth::can('settings_manage')) navItem('sliders', 'view_carousel', 'Slider Yönetimi', 0, '', $page); ?>
        
        <p class="text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 px-3 pb-2 pt-4">İşlemler</p>
        <?php if (AdminAuth::can('order_view')) navItem('quotes', 'request_quote', 'Teklifler', $new_quotes, 'bg-rose-500', $page); ?>
        <?php if (AdminAuth::can('order_view')) navItem('orders', 'shopping_basket', 'Siparişler', $new_orders, 'bg-blue-500', $page); ?>
        
        <p class="text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 px-3 pb-2 pt-4">Kullanıcılar</p>
        <?php 
        if (AdminAuth::can('user_manage')) {
            navItem('users', 'group', 'Müşteriler', $unverified_users > 0 ? $unverified_users : 0, 'bg-amber-500', $page); 
        }
        ?>
        <?php if (AdminAuth::can('order_view')) navItem('messages', 'mail', 'Mesajlar', $new_messages, 'bg-rose-500', $page); ?>
        <?php if (AdminAuth::can('user_manage')) navItem('newsletter', 'outgoing_mail', 'Bülten Aboneleri', 0, '', $page); ?>

        <?php if (AdminAuth::can('auth_manage')): ?>
        <p class="text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 px-3 pb-2 pt-4">Yetki Merkezi</p>
        <?php 
            navItem('admin_users', 'manage_accounts', 'Personeller', 0, '', $page); 
            navItem('roles', 'verified_user', 'Departman Yetkileri', 0, '', $page); 
        ?>
        <?php endif; ?>
        
        <p class="text-[9px] font-black uppercase tracking-[0.18em] text-slate-400 px-3 pb-2 pt-4">Sistem</p>
        <?php if (AdminAuth::can('settings_manage')) navItem('auto_sync', 'sync_saved_locally', 'Otomatik Senkron', 0, '', $page); ?>
        <?php if (AdminAuth::can('settings_manage')) navItem('trase_sync', 'architecture', 'Baskı & Trase', 0, '', $page); ?>
        <?php 
        if (AdminAuth::can('auth_manage')) {
            navItem('logs', 'history', 'Sistem Logları', 0, '', $page); 
            navItem('backups', 'cloud_download', 'Yedekleme', 0, '', $page); 
            navItem('about_settings', 'tune', 'Site Ayarları', 0, '', $page); 
        }
        ?>

        <div class="pt-4 px-3">
            <a href="index.php?action=update_site&csrf_token=<?= get_csrf_token() ?>" class="flex items-center gap-3 px-4 py-3 rounded-2xl bg-primary text-white shadow-lg shadow-primary/30 hover:scale-[1.02] active:scale-95 transition-all text-xs font-black uppercase tracking-widest">
                <span class="material-symbols-outlined notranslate text-sm" translate="no">sync</span>
                Siteyi Güncelle
            </a>
        </div>
    </nav>
    
    <!-- Footer -->
    <div class="px-3 pb-5 pt-3 border-t border-slate-200/60 space-y-1">
        <a href="<?= $site_url ?>" target="_blank" class="group flex items-center gap-3 px-3 py-2 rounded-xl text-slate-500 hover:bg-slate-100 hover:text-primary transition-all">
            <span class="w-7 h-7 rounded-lg bg-slate-100 group-hover:bg-primary/10 flex items-center justify-center transition-all">
                <span class="material-symbols-outlined notranslate text-[15px] group-hover:text-primary" translate="no">open_in_new</span>
            </span>
            <span class="text-xs font-bold">Siteyi Görüntüle</span>
        </a>
        <a href="logout?csrf_token=<?= get_csrf_token() ?>" class="group flex items-center gap-3 px-3 py-2 rounded-xl text-slate-500 hover:bg-red-50 hover:text-red-500 transition-all">
            <span class="w-7 h-7 rounded-lg bg-slate-100 group-hover:bg-red-100 flex items-center justify-center transition-all">
                <span class="material-symbols-outlined notranslate text-[15px] group-hover:text-red-500" translate="no">logout</span>
            </span>
            <span class="text-xs font-bold">Çıkış Yap</span>
        </a>
    </div>
</aside>
