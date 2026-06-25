<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }

// Giriş kontrolü
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

// --- BİR SAAT AKTİFLİK ZAMAN AŞIMI ---
$TIMEOUT = 3600; // 1 saat (saniye)

if (isset($_SESSION['last_activity'])) {
    if ((time() - $_SESSION['last_activity']) > $TIMEOUT) {
        // Süre doldu → çıkış yap
        $_SESSION = [];
        session_destroy();
        header('Location: login.php?reason=timeout');
        exit;
    }
}
// Her sayfa yüklemesinde aktiviteyi sıfırla
$_SESSION['last_activity'] = time();
// JS tarafı için ne kadar süre kaldığını hesapla
$remaining = $TIMEOUT - (time() - ($_SESSION['last_activity'] ?? time()));
$JS_TIMEOUT = $TIMEOUT; // JS'e aktar

require_once "../core/config.php";
require_once __DIR__ . '/../includes/admin_auth.php';

// Döviz kuru çek
$usd_rate_res = $conn->query("SELECT rate FROM currency_rates WHERE currency = 'USD' LIMIT 1");
$usd_row = $usd_rate_res ? $usd_rate_res->fetch_assoc() : null;
$usd_rate = $usd_row ? (float)$usd_row['rate'] : 33.00;

// Jeneratörü çalıştır (Sistemi Güncelle)
if (isset($_GET['action']) && $_GET['action'] == 'update_site') {
    if (!isset($_GET['csrf_token']) || !verify_csrf_token($_GET['csrf_token'])) {
        $status = "error";
        $message = "Güvenlik hatası: Geçersiz CSRF token.";
    } else {
        require_once "crud.php"; // regenerate_site'a ulasmak icin
        $output = regenerate_site();
        $status = (strpos($output, 'generated successfully') !== false) ? "success" : "error";
        $message = ($status == "success") ? "Sistem güncellenmiştir." : "Sistem güncellenirken hata oluştu: " . htmlspecialchars($output);
    }
}

// Güvenli Sayım Fonksiyonu (Tablo yoksa çökmemesi için)
function getSafeCount($conn, $table, $where = "1") {
    try {
        $res = $conn->query("SELECT COUNT(*) as count FROM $table WHERE $where");
        return $res ? (int)$res->fetch_assoc()['count'] : 0;
    } catch (Exception $e) { return 0; }
}

// İstatistikleri Çek
$total_prods      = getSafeCount($conn, "products");
$total_cats       = getSafeCount($conn, "categories");
$total_quotes     = getSafeCount($conn, "quote_requests");
$new_quotes       = getSafeCount($conn, "quote_requests", "status='yeni'");
$total_users      = getSafeCount($conn, "users");
$unverified_users = getSafeCount($conn, "users", "is_verified=0");
$total_messages   = getSafeCount($conn, "contact_messages");
$new_messages     = getSafeCount($conn, "contact_messages", "status='new'");

// Tabloyu oluştur (Eğer yoksa)
$conn->query("CREATE TABLE IF NOT EXISTS newsletter_emails (id INT AUTO_INCREMENT PRIMARY KEY, email VARCHAR(255) NOT NULL UNIQUE, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$total_orders     = getSafeCount($conn, "orders");
$new_orders       = getSafeCount($conn, "orders", "status='beklemede'");
$total_newsletter = getSafeCount($conn, "newsletter_emails");

// Finansal İstatistikler (Yeni)
$total_revenue = 0;
$monthly_revenue = 0;
try {
    $rev_res = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status='tamamlandi'");
    $total_revenue = $rev_res ? (float)$rev_res->fetch_assoc()['total'] : 0;
    
    $m_rev_res = $conn->query("SELECT SUM(total_amount) as total FROM orders WHERE status='tamamlandi' AND MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    $monthly_revenue = $m_rev_res ? (float)$m_rev_res->fetch_assoc()['total'] : 0;
} catch (Exception $e) {}
// Döviz Tablosunu Kontrol Et / Oluştur
$conn->query("CREATE TABLE IF NOT EXISTS currency_rates (id INT AUTO_INCREMENT PRIMARY KEY, currency VARCHAR(10) NOT NULL UNIQUE, rate DECIMAL(15,8) NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP) ENGINE=InnoDB");

$usd_rate = 44.7844; // Varsayılan kur
try {
    $usd_rate_res = $conn->query("SELECT rate FROM currency_rates WHERE currency = 'USD' LIMIT 1");
    if ($usd_rate_res && $row = $usd_rate_res->fetch_assoc()) {
        $usd_rate = (float)$row['rate'];
    }
} catch (Exception $e) {
    // Tablo henüz boş veya bir sorun varsa varsayılandan devam et
}

$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';

// RBAC Enforcement
$page_permissions = [
    'users'          => 'user_manage',
    'admin_users'    => 'auth_manage',
    'roles'          => 'auth_manage',
    'logs'           => 'auth_manage',
    'backups'        => 'auth_manage',
    'about_settings' => 'auth_manage'
];

if (isset($page_permissions[$page]) && !AdminAuth::can($page_permissions[$page])) {
    header('Location: index.php?status=unauthorized');
    exit;
}
?>
<!DOCTYPE html>
<html lang="tr" translate="no">
<head>
    <meta name="google" content="notranslate">
    <meta name="notranslate" content="true">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YNTech | Yonetim Paneli</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#006492' } } } }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin.css">
    <style>
        /* Animated Toggle Switch */
        .status-toggle-wrapper {
            display: inline-flex;
            align-items: center;
            cursor: pointer;
            user-select: none;
        }
        .status-toggle {
            width: 48px;
            height: 24px;
            background: #cbd5e1;
            border-radius: 99px;
            position: relative;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            border: 2px solid transparent;
        }
        .status-toggle.active {
            background: #10b981;
            box-shadow: 0 0 15px rgba(16, 185, 129, 0.2);
        }
        .status-toggle::after {
            content: '';
            position: absolute;
            top: 2px;
            left: 2px;
            width: 16px;
            height: 16px;
            background: white;
            border-radius: 50%;
            transition: all 0.3s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .status-toggle.active::after {
            left: calc(100% - 18px);
            transform: scale(1.1);
        }
        .status-toggle:active::after {
            width: 22px;
            border-radius: 10px;
        }

        /* Modern SweetAlert2 Customization */
        .swal2-popup {
            border-radius: 2.5rem !important;
            padding: 2.5rem !important;
            font-family: 'Inter', sans-serif !important;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25) !important;
            border: 1px solid rgba(255,255,255,0.1) !important;
            background: #ffffff !important;
        }
        .swal2-title {
            font-weight: 900 !important;
            letter-spacing: -0.025em !important;
            color: #0f172a !important;
            font-size: 1.5rem !important;
            margin-bottom: 0.5rem !important;
        }
        .swal2-html-container {
            font-weight: 600 !important;
            color: #64748b !important;
            line-height: 1.6 !important;
            font-size: 0.95rem !important;
        }
        .swal2-confirm {
            background-color: #006492 !important;
            border-radius: 1.25rem !important;
            padding: 1rem 2rem !important;
            font-weight: 900 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.1em !important;
            font-size: 0.75rem !important;
            box-shadow: 0 10px 20px -5px rgba(0, 100, 146, 0.4) !important;
            transition: all 0.3s !important;
        }
        .swal2-confirm:hover {
            transform: scale(1.05) !important;
        }
        .swal2-cancel {
            border-radius: 1.25rem !important;
            padding: 1rem 2rem !important;
            font-weight: 800 !important;
            text-transform: uppercase !important;
            letter-spacing: 0.1em !important;
            font-size: 0.75rem !important;
            background: #f1f5f9 !important;
            color: #64748b !important;
        }
        .swal2-backdrop-show {
            backdrop-filter: blur(12px) !important;
            background: rgba(15, 23, 42, 0.7) !important;
        }
        .swal2-icon {
            border-width: 2px !important;
            transform: scale(0.9) !important;
        }

        /* Modern Action Buttons */
        .action-btn {
            width: 38px;
            height: 38px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            color: #94a3b8;
            background: #f8fafc;
            border: 1px solid #f1f5f9;
        }
        .action-btn:hover {
            transform: translateY(-2px) scale(1.05);
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
        }
        .action-btn-edit:hover {
            background: #ecf9ff !important;
            color: #006492 !important;
            border-color: #d0eefb !important;
        }
        .action-btn-delete:hover {
            background: #fff1f2 !important;
            color: #e11d48 !important;
            border-color: #fee2e2 !important;
        }
        .action-btn-view:hover {
            background: #f0fdf4 !important;
            color: #16a34a !important;
            border-color: #dcfce7 !important;
        }
        .action-btn-move:hover {
            background: #f5f3ff !important;
            color: #7c3aed !important;
            border-color: #ede9fe !important;
        }
        .action-btn span { font-size: 18px !important; }
    </style>
</head>
<body class="bg-[#f0f4f8] text-slate-900 flex min-h-screen">
    <?php require 'sidebar.php'; ?>
    <div id="sidebar-overlay" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-[90] hidden lg:hidden"></div>
    <main class="flex-1 min-w-0 overflow-hidden min-h-screen">
        <div class="lg:hidden flex items-center justify-between p-4 bg-white border-b border-slate-200 sticky top-0 z-[80]">
            <h1 class="text-xl font-black tracking-tighter text-primary">YNTech</h1>
            <button onclick="toggleSidebar()" class="w-10 h-10 rounded-xl bg-slate-50 flex items-center justify-center text-slate-800"><span class="material-symbols-outlined notranslate" translate="no">menu</span></button>
        </div>
        <div class="p-4 md:p-8">
            <header class="flex flex-col md:flex-row md:items-center justify-between mb-8 md:mb-10 gap-6">
            <div>
                <h2 class="text-2xl font-black tracking-tight text-slate-800">
                    <?php
                    if($page=='dashboard')      echo "Hoş Geldiniz!";
                    if($page=='products')       echo "Ürün Yönetimi";
                    if($page=='categories')     echo "Kategoriler";
                    if($page=='quotes')         echo "Teklif Talepleri";
                    if($page=='orders')         echo "Siparişler";
                    if($page=='users')          echo "Müşteri Yönetimi";
                    if($page=='messages')       echo "İletişim Mesajları";
                    if($page=='sliders')        echo "Slider Yönetimi";
                    if($page=='about_settings') echo "Site Ayarları";
                    if($page=='newsletter')     echo "Bülten Aboneleri";
                    if($page=='auto_sync')      echo "Otomatik Senkron";
                    if($page=='trase_sync')     echo "Baskı & Trase";
                    ?>
                </h2>
                <p class="text-slate-400 font-medium text-sm mt-1"><?= tr_date('d F Y') ?> &mdash; <?= htmlspecialchars($_SESSION['admin_name'] ?? 'Yönetici') ?></p>
            </div>
            <a href="?action=update_site&csrf_token=<?= get_csrf_token() ?>" id="update-btn" class="group relative flex items-center gap-3 px-8 py-4 rounded-2xl font-black text-white text-sm shadow-2xl transition-all duration-300 hover:scale-105 active:scale-95 overflow-hidden" style="background:linear-gradient(135deg,#006492 0%,#0099cc 50%,#006492 100%);box-shadow:0 8px 32px rgba(0,100,146,0.45);">
                <span class="absolute inset-0 -translate-x-full group-hover:translate-x-full transition-transform duration-700 ease-in-out" style="background:linear-gradient(90deg,transparent,rgba(255,255,255,0.18),transparent)"></span>
                <span class="material-symbols-outlined notranslate text-xl relative z-10 group-hover:rotate-180 transition-transform duration-500" translate="no">sync</span>
                <span class="relative z-10 tracking-wide uppercase">Güncelle &amp; Yayınla</span>
                <span class="relative z-10 flex h-2.5 w-2.5"><span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-sky-300 opacity-75"></span><span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-white/80"></span></span>
            </a>
        </header>

        <?php 
        $toast_title = "";
        $toast_msg = "";
        $toast_type = "success"; // success, error

        if(isset($_GET['status'])) {
            $status = $_GET['status'];
            $is_delete = ($status == 'deleted');
            $toast_type = $is_delete ? 'error' : 'success';
            $toast_title = $is_delete ? 'Kayıt Silindi' : 'İşlem Başarılı';
            
            if($status == 'added') $toast_msg = "Kayıt başarıyla oluşturuldu.";
            else if($status == 'deleted') $toast_msg = "Seçilen öğe sistemden kalıcı olarak silindi.";
            else if($status == 'updated') {
                if($page == 'products') $toast_msg = "Ürün başarıyla güncellendi.";
                else if($page == 'categories') $toast_msg = "Kategori başarıyla güncellendi.";
                else $toast_msg = "Kayıt başarıyla güncellendi.";
            }
            else if($status == 'unauthorized') {
                $toast_type = 'error';
                $toast_title = 'Yetkisiz Erişim';
                $toast_msg = "Bu işlemi yapmak veya bu sayfayı görüntülemek için yetkiniz yok.";
            }
        } else if(isset($message)) {
            $toast_title = "İşlem Başarılı";
            $toast_msg = $message;
        }

        if($toast_title !== ""):
            $bg = $toast_type == 'error' ? 'bg-red-50' : 'bg-emerald-50';
            $border = $toast_type == 'error' ? 'border-red-100' : 'border-emerald-100';
            $text = $toast_type == 'error' ? 'text-red-700' : 'text-emerald-700';
            $icon = $toast_type == 'error' ? 'delete_forever' : 'check_circle';
            $icon_color = $toast_type == 'error' ? 'text-red-500' : 'text-emerald-500';
        ?>
            <div id="system-toast" class="fixed bottom-6 right-6 z-[1000] p-4 min-w-[320px] max-w-sm <?= $bg ?> border <?= $border ?> <?= $text ?> rounded-3xl flex items-start gap-4 shadow-[0_20px_50px_rgba(0,0,0,0.1)] backdrop-blur-md animate-toast-in">
                <div class="flex-shrink-0 w-10 h-10 rounded-2xl bg-white shadow-sm flex items-center justify-center">
                    <span class="material-symbols-outlined notranslate <?= $icon_color ?> text-xl" translate="no"><?= $icon ?></span>
                </div>
                <div class="flex-1 pr-6">
                    <p class="font-black text-sm tracking-tight leading-none mb-1 text-slate-800"><?= $toast_title ?></p>
                    <p class="text-[11px] font-medium opacity-70 leading-relaxed"><?= $toast_msg ?></p>
                </div>
                <button onclick="dismissToast()" class="absolute top-4 right-4 text-slate-400 hover:text-slate-600 transition-colors">
                    <span class="material-symbols-outlined notranslate text-sm" translate="no">close</span>
                </button>
                <!-- Progress bar -->
                <div class="absolute bottom-0 left-0 h-1 <?= $toast_type == 'error' ? 'bg-red-500' : 'bg-emerald-500' ?> opacity-30 rounded-full transition-all duration-[3000ms] ease-linear" 
                     id="toast-progress" style="width: 0%;"></div>
            </div>
        <?php endif; ?>

        <!-- Page Content -->
        <?php if($page == 'dashboard'): ?>
            <!-- Finansal Özet Kartları -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 mb-8">
                <div class="bg-gradient-to-br from-emerald-600 to-teal-700 p-10 rounded-[2.5rem] shadow-2xl shadow-emerald-500/20 text-white relative overflow-hidden group">
                    <div class="relative z-10">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-md flex items-center justify-center">
                                <span class="material-symbols-outlined notranslate" translate="no">payments</span>
                            </div>
                            <p class="text-xs font-black uppercase tracking-[0.2em] opacity-80">Toplam Ciro (Tamamlanan)</p>
                        </div>
                        <h3 class="text-5xl font-black tracking-tighter mb-2">₺ <?= number_format($total_revenue, 2, ',', '.') ?></h3>
                        <p class="text-xs font-bold opacity-60 uppercase tracking-widest italic">Sistem Geneli Net Kazanç</p>
                    </div>
                    <span class="material-symbols-outlined notranslate absolute -right-8 -bottom-8 text-[12rem] text-white opacity-[0.08] group-hover:scale-110 group-hover:-rotate-12 transition-transform duration-700" translate="no">account_balance_wallet</span>
                </div>

                <div class="bg-gradient-to-br from-sky-600 to-blue-700 p-10 rounded-[2.5rem] shadow-2xl shadow-sky-500/20 text-white relative overflow-hidden group">
                    <div class="relative z-10">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 rounded-xl bg-white/20 backdrop-blur-md flex items-center justify-center">
                                <span class="material-symbols-outlined notranslate" translate="no">trending_up</span>
                            </div>
                            <p class="text-xs font-black uppercase tracking-[0.2em] opacity-80">Bu Ayki Ciro</p>
                        </div>
                        <h3 class="text-5xl font-black tracking-tighter mb-2">₺ <?= number_format($monthly_revenue, 2, ',', '.') ?></h3>
                        <p class="text-xs font-bold opacity-60 uppercase tracking-widest italic"><?= tr_date('F') ?> Ayı Performansı</p>
                    </div>
                    <span class="material-symbols-outlined notranslate absolute -right-8 -bottom-8 text-[12rem] text-white opacity-[0.08] group-hover:scale-110 group-hover:-rotate-12 transition-transform duration-700" translate="no">insights</span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-8">
                <a href="?page=products" class="bg-white p-8 rounded-[2rem] border border-slate-200 shadow-sm relative overflow-hidden group hover:border-primary/30 transition-all">
                    <div class="relative z-10">
                        <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Toplam Ürün</p>
                        <h3 class="text-5xl font-black text-slate-800"><?= $total_prods ?></h3>
                    </div>
                    <span class="material-symbols-outlined notranslate absolute -right-4 -bottom-4 text-9xl text-slate-50 opacity-[0.05] group-hover:scale-110 transition-transform" translate="no">inventory_2</span>
                </a>
                
                <a href="?page=categories" class="bg-white p-8 rounded-[2rem] border border-slate-200 shadow-sm relative overflow-hidden group hover:border-primary/30 transition-all">
                    <div class="relative z-10">
                        <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Toplam Kategori</p>
                        <h3 class="text-5xl font-black text-slate-800"><?= $total_cats ?></h3>
                    </div>
                    <span class="material-symbols-outlined notranslate absolute -right-4 -bottom-4 text-9xl text-slate-50 opacity-[0.05] group-hover:scale-110 transition-transform" translate="no">category</span>
                </a>

                <a href="?page=quotes" class="bg-white p-8 rounded-[2rem] border border-slate-200 shadow-sm relative overflow-hidden group hover:border-amber-300 transition-all cursor-pointer">
                    <div class="relative z-10">
                        <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Teklif Talepleri</p>
                        <h3 class="text-5xl font-black text-slate-800"><?= $total_quotes ?></h3>
                        <?php if($new_quotes > 0): ?>
                        <span class="inline-flex items-center gap-1 mt-2 bg-amber-50 text-amber-600 text-[10px] font-black px-2 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 bg-amber-500 rounded-full animate-pulse"></span>
                            <?= $new_quotes ?> yeni
                        </span>
                        <?php endif; ?>
                    </div>
                    <span class="material-symbols-outlined notranslate absolute -right-4 -bottom-4 text-9xl text-slate-50 opacity-[0.05] group-hover:scale-110 transition-transform" translate="no">request_quote</span>
                </a>

                <a href="?page=orders" class="bg-white p-8 rounded-[2rem] border border-slate-200 shadow-sm relative overflow-hidden group hover:border-blue-300 transition-all cursor-pointer">
                    <div class="relative z-10">
                        <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Toplam Sipariş</p>
                        <h3 class="text-5xl font-black text-slate-800"><?= $total_orders ?></h3>
                        <?php if($new_orders > 0): ?>
                        <span class="inline-flex items-center gap-1 mt-2 bg-blue-50 text-blue-600 text-[10px] font-black px-2 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 bg-blue-500 rounded-full animate-pulse"></span>
                            <?= $new_orders ?> beklemede
                        </span>
                        <?php endif; ?>
                    </div>
                    <span class="material-symbols-outlined notranslate absolute -right-4 -bottom-4 text-9xl text-slate-50 opacity-[0.05] group-hover:scale-110 transition-transform" translate="no">shopping_basket</span>
                </a>

                <a href="?page=users" class="bg-white p-8 rounded-[2rem] border border-slate-200 shadow-sm relative overflow-hidden group hover:border-slate-300 transition-all cursor-pointer">
                    <div class="relative z-10">
                        <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Toplam Müşteri</p>
                        <h3 class="text-5xl font-black text-slate-800"><?= $total_users ?></h3>
                        <?php if($unverified_users > 0): ?>
                        <span class="inline-flex items-center gap-1 mt-2 bg-slate-100 text-slate-600 text-[10px] font-black px-2 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 bg-slate-500 rounded-full animate-pulse"></span>
                            <?= $unverified_users ?> onay bekleyen
                        </span>
                        <?php endif; ?>
                    </div>
                    <span class="material-symbols-outlined notranslate absolute -right-4 -bottom-4 text-9xl text-slate-50 opacity-[0.05] group-hover:scale-110 transition-transform" translate="no">group</span>
                </a>

                <a href="?page=messages" class="bg-white p-8 rounded-[2rem] border border-slate-200 shadow-sm relative overflow-hidden group hover:border-red-300 transition-all cursor-pointer">
                    <div class="relative z-10">
                        <p class="text-xs font-black text-slate-400 uppercase tracking-widest mb-2">Toplam Mesaj</p>
                        <h3 class="text-5xl font-black text-slate-800"><?= $total_messages ?></h3>
                        <?php if($new_messages > 0): ?>
                        <span class="inline-flex items-center gap-1 mt-2 bg-red-50 text-red-600 text-[10px] font-black px-2 py-1 rounded-full">
                            <span class="w-1.5 h-1.5 bg-red-500 rounded-full animate-pulse"></span>
                            <?= $new_messages ?> yeni
                        </span>
                        <?php endif; ?>
                    </div>
                    <span class="material-symbols-outlined notranslate absolute -right-4 -bottom-4 text-9xl text-slate-50 opacity-[0.05] group-hover:scale-110 transition-transform" translate="no">mail</span>
                </a>
            </div>

            <!-- PERFORMANS VE GRAFIKLER -->
            <div class="grid grid-cols-1 xl:grid-cols-3 gap-8 mt-12">
                <div class="xl:col-span-2 bg-white rounded-[2.5rem] border border-slate-200 p-8 shadow-sm relative overflow-hidden group">
                    <div class="flex items-center justify-between mb-8">
                        <div>
                            <h3 class="font-black text-xl flex items-center gap-3 text-slate-800">
                                <span class="material-symbols-outlined text-primary">show_chart</span>
                                Satis Performansi
                            </h3>
                            <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest mt-1">Son 7 Gunluk Siparis Grafigi</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-primary/20 border border-primary/40"></span>
                            <span class="text-[10px] font-black text-slate-400 uppercase">Tamamlanan</span>
                        </div>
                    </div>

                    <!-- CSS Chart Simulation -->
                    <div class="h-48 flex items-end justify-between gap-2 px-2">
                        <?php 
                        for($i=6; $i>=0; $i--) {
                            $d = date('Y-m-d', strtotime("-$i days"));
                            $label = tr_date('D', $d);
                            $count = 0;
                            try {
                                $res = $conn->query("SELECT COUNT(*) as c FROM orders WHERE DATE(created_at) = '$d' AND status != 'iptal'");
                                if ($res) {
                                    $row = $res->fetch_assoc();
                                    $count = $row['c'] ?? 0;
                                }
                            } catch(Exception $e) {}
                            $h = min(100, max(10, $count * 20)); // Scale for visual
                        ?>
                        <div class="flex-1 flex flex-col items-center gap-3 group/bar">
                            <div class="w-full bg-slate-50 rounded-2xl relative flex items-end h-32 overflow-hidden border border-slate-100">
                                <div class="w-full bg-gradient-to-t from-primary to-sky-400 transition-all duration-700 delay-<?= $i*100 ?>" style="height: <?= $h ?>%">
                                    <div class="absolute top-2 left-0 right-0 text-center opacity-0 group-hover/bar:opacity-100 transition-opacity">
                                        <span class="text-[10px] font-black text-white drop-shadow-md"><?= $count ?></span>
                                    </div>
                                </div>
                            </div>
                            <span class="text-[10px] font-black text-slate-400 uppercase"><?= $label ?></span>
                        </div>
                        <?php } ?>
                    </div>
                </div>

                <div class="bg-white rounded-[2.5rem] border border-slate-200 p-8 shadow-sm">
                    <h3 class="font-black text-xl flex items-center gap-3 text-slate-800 mb-8">
                        <span class="material-symbols-outlined text-red-500">security</span>
                        Güvenlik Sağlığı
                    </h3>
                    <div class="space-y-6">
                        <div class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-red-100 text-red-600 flex items-center justify-center">
                                    <span class="material-symbols-outlined text-lg">dangerous</span>
                                </div>
                                <div>
                                    <p class="text-[10px] font-black text-slate-400 uppercase mb-0.5">Hatalı Girişler</p>
                                    <p class="text-sm font-black text-slate-800">
                                        <?php 
                                        $failed = 0;
                                        try { 
                                            // Count IPs that have more than 5 attempts in the last hour
                                            $res = $conn->query("SELECT COUNT(DISTINCT ip_address) as c FROM rate_limits WHERE created_at > DATE_SUB(NOW(), INTERVAL 1 HOUR) GROUP BY ip_address HAVING COUNT(*) >= 5");
                                            if ($res) {
                                                $failed = $res->num_rows;
                                            }
                                        } catch(Exception $e) {}
                                        echo $failed;
                                        ?> Bloklanan IP
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between p-4 rounded-2xl bg-slate-50 border border-slate-100">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                                    <span class="material-symbols-outlined text-lg">verified</span>
                                </div>
                                <div>
                                    <p class="text-[10px] font-black text-slate-400 uppercase mb-0.5">SSL Durumu</p>
                                    <p class="text-sm font-black text-slate-800"><?= ($_SERVER['HTTPS'] ?? '') == 'on' ? 'Aktif / Güvenli' : 'Aktif' ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="p-4 rounded-2xl border-2 border-dashed border-slate-100 text-center">
                            <p class="text-[10px] font-black text-slate-400 uppercase mb-2">Hızlı Kontrol</p>
                            <a href="?page=logs" class="text-[10px] font-black text-primary hover:underline">TÜM GÜVENLİK LOGLARINI İNCELE</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- İki Kolonlu Alt Bölüm -->
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8 mt-12">
                <!-- Son Teklifler -->
                <div class="bg-white rounded-[2rem] border border-slate-200 p-8 shadow-sm">
                    <div class="flex items-center justify-between mb-8">
                        <h3 class="font-black text-xl flex items-center gap-3">
                            <span class="material-symbols-outlined text-amber-500">request_quote</span>
                            Son Teklif Talepleri
                        </h3>
                        <a href="?page=quotes" class="text-[10px] font-black uppercase tracking-widest text-primary hover:underline">Tümünü Gör →</a>
                    </div>
                    <?php 
                    $recent = false;
                    try { $recent = $conn->query("SELECT * FROM quote_requests ORDER BY created_at DESC LIMIT 5"); } catch (Exception $e) {}

                    if($recent && $recent->num_rows > 0): ?>
                    <div class="space-y-4">
                        <?php while($q = $recent->fetch_assoc()): ?>
                        <div class="flex items-center justify-between p-5 rounded-2xl bg-slate-50 border border-slate-100 hover:border-amber-200 transition-colors">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center">
                                    <span class="material-symbols-outlined notranslate text-xl" translate="no">person</span>
                                </div>
                                <div>
                                    <p class="font-bold text-sm text-slate-800"><?= htmlspecialchars($q['full_name']) ?></p>
                                    <p class="text-[10px] text-slate-400 font-medium uppercase"><?= tr_date('d.m.Y H:i', $q['created_at']) ?></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="text-xs font-black text-slate-700 mb-1"><?= $q['total_items'] ?> Ürün</p>
                                <?php 
                                $badge_class = $q['status'] == 'yeni' ? 'bg-amber-100 text-amber-700' : ($q['status'] == 'okundu' ? 'bg-sky-100 text-sky-700' : 'bg-emerald-100 text-emerald-700');
                                $status_text = $q['status'] == 'yeni' ? 'YENİ' : ($q['status'] == 'okundu' ? 'OKUNDU' : 'CEVAPLANDI');
                                ?>
                                <span class="text-[9px] font-black tracking-widest px-2.5 py-1 rounded-lg <?= $badge_class ?>"><?= $status_text ?></span>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-10"><p class="text-slate-400 text-sm font-medium italic">Henüz teklif talebi yok.</p></div>
                    <?php endif; ?>
                </div>

                <!-- Sistem Hareketleri (Activity Log) -->
                <div class="bg-white rounded-[2rem] border border-slate-200 p-8 shadow-sm">
                    <div class="flex items-center justify-between mb-8">
                        <h3 class="font-black text-xl flex items-center gap-3">
                            <span class="material-symbols-outlined text-primary">history</span>
                            Sistem Hareketleri
                        </h3>
                        <a href="?page=logs" class="text-[10px] font-black uppercase tracking-widest text-primary hover:underline">Tümünü Gör →</a>
                    </div>
                    <?php 
                    $logs = false;
                    try { $logs = $conn->query("SELECT * FROM activity_logs ORDER BY created_at DESC LIMIT 5"); } catch (Exception $e) {}

                    if($logs && $logs->num_rows > 0): ?>
                    <div class="space-y-4">
                        <?php while($l = $logs->fetch_assoc()): ?>
                        <div class="flex items-start gap-4 p-5 rounded-2xl bg-slate-50 border border-slate-100">
                            <div class="w-10 h-10 rounded-xl bg-slate-200 flex items-center justify-center shrink-0">
                                <span class="material-symbols-outlined notranslate text-slate-500 text-xl" translate="no">history_edu</span>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between mb-1">
                                    <p class="font-black text-xs text-slate-800"><?= htmlspecialchars($l['admin_user']) ?></p>
                                    <p class="text-[9px] text-slate-400 font-bold uppercase"><?= tr_date('H:i', $l['created_at']) ?></p>
                                </div>
                                <p class="text-xs text-slate-600 font-bold leading-snug"><?= htmlspecialchars($l['action']) ?></p>
                                <p class="text-[10px] text-slate-400 font-medium truncate mt-1"><?= htmlspecialchars($l['detail']) ?></p>
                            </div>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                    <div class="text-center py-10"><p class="text-slate-400 text-sm font-medium italic">Henüz hareket kaydı yok.</p></div>
                    <?php endif; ?>
                </div>
            </div>
        


        <?php endif; ?>

        <?php if($page == 'sliders'): ?>
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h3 class="font-black text-xl text-slate-800">Slider ve Kampanya Yönetimi</h3>
                    <p class="text-xs text-slate-400 font-medium mt-1">Ana sayfa vitrin sliderlarını ve ikili kampanya kartlarını buradan yönetebilirsiniz.</p>
                </div>
                <a href="slider_form.php" class="flex items-center gap-2 bg-slate-900 text-white px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-widest hover:bg-slate-800 hover:scale-105 active:scale-95 transition-all shadow-xl shadow-slate-200">
                    <span class="material-symbols-outlined notranslate text-sm" translate="no">add</span> Yeni Ekle
                </a>
            </div>

            <!-- ANA SLIDERLAR GRUBU -->
            <div class="mb-12">
                <div class="flex items-center gap-3 mb-6 px-2">
                    <span class="material-symbols-outlined text-sky-500">view_carousel</span>
                    <h4 class="font-black text-sm uppercase tracking-widest text-slate-400">Ana Vitrin Sliderları</h4>
                </div>
                <div class="bg-white rounded-[2rem] border border-slate-200 overflow-hidden shadow-sm">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400">Görsel & İçerik</th>
                                <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400 text-center">Sıra</th>
                                <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400">Durum</th>
                                <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400 text-right">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $main_sliders = $conn->query("SELECT * FROM slider_items WHERE slider_type = 'main' ORDER BY sort_order ASC, id DESC");
                            if ($main_sliders->num_rows > 0): 
                                while($row = $main_sliders->fetch_assoc()): ?>
                            <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                                <td class="px-8 py-4 flex items-center gap-4">
                                    <div class="w-24 h-12 rounded-xl bg-slate-100 overflow-hidden shadow-sm border border-slate-200 shrink-0">
                                        <img src="../<?= $row['image_path'] ?>" class="w-full h-full object-cover">
                                    </div>
                                    <div class="min-w-0">
                                        <p class="font-black text-slate-700 text-sm truncate"><?= htmlspecialchars($row['title']) ?></p>
                                        <p class="text-[10px] text-slate-400 font-bold uppercase tracking-tight"><?= htmlspecialchars($row['button_text'] ?: 'Buton Yok') ?></p>
                                    </div>
                                </td>
                                <td class="px-8 py-4 text-center font-black text-slate-400">#<?= $row['sort_order'] ?></td>
                                <td class="px-8 py-4">
                                    <?php if($row['is_active']): ?>
                                    <span class="px-3 py-1 bg-emerald-50 text-emerald-600 rounded-lg text-[9px] font-black uppercase tracking-widest border border-emerald-100 shadow-sm">Aktif</span>
                                    <?php else: ?>
                                    <span class="px-3 py-1 bg-red-50 text-red-600 rounded-lg text-[9px] font-black uppercase tracking-widest border border-red-100 shadow-sm">Pasif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-8 py-4 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="crud.php?action=toggle_slider_status&id=<?= $row['id'] ?>&csrf_token=<?= get_csrf_token() ?>" class="p-2 transition-all hover:scale-110" title="Durum Değiştir">
                                            <div class="status-toggle <?= $row['is_active'] ? 'active' : '' ?>" style="transform:scale(0.8)"></div>
                                        </a>
                                        <a href="slider_form.php?id=<?= $row['id'] ?>" class="p-2 text-slate-400 hover:text-primary transition-all"><span class="material-symbols-outlined text-[20px]">edit</span></a>
                                        <a href="javascript:void(0)" onclick="showConfirm('crud.php?action=delete_slider&id=<?= $row['id'] ?>&csrf_token=<?= get_csrf_token() ?>', 'Silinsin mi?', 'Bu slider kalıcı olarak silinecektir.')" class="p-2 text-slate-400 hover:text-red-500 transition-all"><span class="material-symbols-outlined text-[20px]">delete</span></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="4" class="px-8 py-10 text-center text-slate-400 text-xs font-bold italic">Henüz ana slider eklenmemiş.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- İKİLİ / KAMPANYA KARTLARI GRUBU -->
            <div>
                <div class="flex items-center gap-3 mb-6 px-2">
                    <span class="material-symbols-outlined text-amber-500">grid_view</span>
                    <h4 class="font-black text-sm uppercase tracking-widest text-slate-400">İkili / Kampanya Kartları</h4>
                </div>
                <div class="bg-white rounded-[2rem] border border-slate-200 overflow-hidden shadow-sm">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 border-b border-slate-100">
                            <tr>
                                <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400">Kart Önizleme</th>
                                <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400">Etiket & Renk</th>
                                <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400">Durum</th>
                                <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400 text-right">İşlemler</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            $side_sliders = $conn->query("SELECT * FROM slider_items WHERE slider_type = 'side' ORDER BY sort_order ASC, id DESC");
                            if ($side_sliders->num_rows > 0): 
                                while($row = $side_sliders->fetch_assoc()): ?>
                            <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                                <td class="px-8 py-4">
                                    <div class="flex items-center gap-4">
                                        <div class="w-16 h-16 rounded-xl bg-slate-900 overflow-hidden shadow-lg border border-slate-200 relative shrink-0">
                                            <img src="../<?= $row['image_path'] ?>" class="w-full h-full object-cover opacity-50">
                                            <?php if($row['badge_text']): ?>
                                            <div class="absolute top-1 left-1 px-1.5 py-0.5 rounded-full <?= $row['badge_class'] ?: 'bg-primary' ?> text-[6px] font-black text-white uppercase tracking-tighter"><?= $row['badge_text'] ?></div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-black text-slate-800 text-sm truncate leading-tight"><?= htmlspecialchars($row['title']) ?></p>
                                            <p class="text-[9px] text-slate-400 font-bold uppercase truncate max-w-[150px] italic"><?= htmlspecialchars($row['subtitle'] ?: 'Açıklama Yok') ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-8 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-3 h-3 rounded-full <?= $row['badge_class'] ?: 'bg-slate-300' ?> shadow-sm"></div>
                                        <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest"><?= $row['badge_text'] ?: '-' ?></span>
                                    </div>
                                </td>
                                <td class="px-8 py-4">
                                    <?php if($row['is_active']): ?>
                                    <span class="px-3 py-1 bg-emerald-50 text-emerald-600 rounded-lg text-[9px] font-black uppercase tracking-widest border border-emerald-100 shadow-sm">Aktif</span>
                                    <?php else: ?>
                                    <span class="px-3 py-1 bg-red-50 text-red-600 rounded-lg text-[9px] font-black uppercase tracking-widest border border-red-100 shadow-sm">Pasif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="px-8 py-4 text-right">
                                    <div class="flex items-center justify-end gap-1">
                                        <a href="crud.php?action=toggle_slider_status&id=<?= $row['id'] ?>&csrf_token=<?= get_csrf_token() ?>" class="p-2 transition-all hover:scale-110" title="Durum Değiştir">
                                            <div class="status-toggle <?= $row['is_active'] ? 'active' : '' ?>" style="transform:scale(0.8)"></div>
                                        </a>
                                        <a href="slider_form.php?id=<?= $row['id'] ?>" class="p-2 text-slate-400 hover:text-primary transition-all"><span class="material-symbols-outlined text-[20px]">edit</span></a>
                                        <a href="javascript:void(0)" onclick="showConfirm('crud.php?action=delete_slider&id=<?= $row['id'] ?>&csrf_token=<?= get_csrf_token() ?>', 'Silinsin mi?', 'Bu kampanya kartı kalıcı olarak silinecektir.')" class="p-2 text-slate-400 hover:text-red-500 transition-all"><span class="material-symbols-outlined text-[20px]">delete</span></a>
                                    </div>
                                </td>
                            </tr>
                            <?php endwhile; else: ?>
                                <tr><td colspan="4" class="px-8 py-10 text-center text-slate-400 text-xs font-bold italic">Henüz kampanya kartı eklenmemiş.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>


        <?php endif; ?>
        <?php if($page == 'about_settings'): 
            $settings = [];
            $res = $conn->query("SELECT * FROM site_settings");
            if($res){ while($r = $res->fetch_assoc()){ $settings[$r['setting_key']] = $r['setting_value']; } }
        ?>

        <!-- Sayfa Basligi -->
        <div class="flex items-center gap-4 mb-6">
            <div class="w-12 h-12 rounded-2xl flex items-center justify-center shadow-lg" style="background:linear-gradient(135deg,#006492,#0099cc)">
                <span class="material-symbols-outlined notranslate text-white text-xl" translate="no">tune</span>
            </div>
            <div>
                <h3 class="font-black text-xl text-slate-800">Site İçerik Ayarları</h3>
                <p class="text-xs text-slate-400 font-medium mt-0.5">Sayfaları ayrı sekmelerden düzenleyin.</p>
            </div>
        </div>

        <!-- Tab Navigasyonu -->
        <div class="flex items-center gap-2 mb-6 bg-white rounded-2xl border border-slate-200 p-1.5 max-w-5xl shadow-sm">
            <button type="button" onclick="switchSettingsTab('stab-about')" id="btn-stab-about"
                    class="stab-btn flex items-center gap-2.5 px-5 py-2.5 rounded-xl font-bold text-sm transition-all duration-200 flex-1 justify-center stab-active">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-all stab-icon-box">
                    <span class="material-symbols-outlined notranslate text-[17px]" translate="no">info</span>
                </span>
                <span>Hakkımızda</span>
            </button>
            <button type="button" onclick="switchSettingsTab('stab-contact')" id="btn-stab-contact"
                    class="stab-btn flex items-center gap-2.5 px-5 py-2.5 rounded-xl font-bold text-sm transition-all duration-200 flex-1 justify-center stab-inactive">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-all stab-icon-box">
                    <span class="material-symbols-outlined notranslate text-[17px]" translate="no">contact_mail</span>
                </span>
                <span>İletişim</span>
            </button>
            <button type="button" onclick="switchSettingsTab('stab-footer')" id="btn-stab-footer"
                    class="stab-btn flex items-center gap-2.5 px-5 py-2.5 rounded-xl font-bold text-sm transition-all duration-200 flex-1 justify-center stab-inactive">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-all stab-icon-box">
                    <span class="material-symbols-outlined notranslate text-[17px]" translate="no">view_agenda</span>
                </span>
                <span>Footer</span>
            </button>
            <button type="button" onclick="switchSettingsTab('stab-payment')" id="btn-stab-payment"
                    class="stab-btn flex items-center gap-2.5 px-5 py-2.5 rounded-xl font-bold text-sm transition-all duration-200 flex-1 justify-center stab-inactive">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-all stab-icon-box">
                    <span class="material-symbols-outlined notranslate text-[17px]" translate="no">payments</span>
                </span>
                <span>Ödeme</span>
            </button>
            <button type="button" onclick="switchSettingsTab('stab-system')" id="btn-stab-system"
                    class="stab-btn flex items-center gap-2.5 px-5 py-2.5 rounded-xl font-bold text-sm transition-all duration-200 flex-1 justify-center stab-inactive">
                <span class="w-7 h-7 rounded-lg flex items-center justify-center shrink-0 transition-all stab-icon-box">
                    <span class="material-symbols-outlined notranslate text-[17px]" translate="no">settings_system_daydream</span>
                </span>
                <span>Sistem</span>
            </button>
        </div>

        <style>
            .stab-active { background:linear-gradient(135deg,#006492,#0099cc); color:white; box-shadow:0 4px 16px rgba(0,100,146,0.3); }
            .stab-active .stab-icon-box { background:rgba(255,255,255,0.2); }
            .stab-inactive { color:#94a3b8; background:transparent; }
            .stab-inactive:hover { background:#f8fafc; color:#475569; }
            .stab-inactive .stab-icon-box { background:#f1f5f9; }
            .stab-panel { display:none; }
            .stab-panel.stab-shown { display:block; animation:stabFade 0.25s ease; }
            @keyframes stabFade { from{opacity:0;transform:translateY(8px)} to{opacity:1;transform:translateY(0)} }
            .s-input { width:100%; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:10px 16px; font-size:14px; font-weight:600; color:#334155; transition:all 0.2s; }
            .s-input:hover { border-color:#cbd5e1; }
            .s-input:focus { border-color:#006492; background:#fff; box-shadow:0 0 0 3px rgba(0,100,146,0.10); outline:none; }
            .s-label { display:flex; align-items:center; gap:6px; font-size:10px; font-weight:900; text-transform:uppercase; letter-spacing:0.18em; color:#94a3b8; margin-bottom:6px; }
        </style>

        <form action="crud.php?action=update_about_settings" method="POST" enctype="multipart/form-data" class="max-w-5xl">
            <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">

            <!-- SEKME 1: HAKKIMIZDA -->
            <div id="stab-about" class="stab-panel stab-shown space-y-5">
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="flex items-center gap-3 px-7 py-4 border-b border-slate-100" style="background:linear-gradient(to right,rgba(0,100,146,0.04),transparent)">
                        <div class="w-8 h-8 rounded-xl bg-sky-100 text-sky-600 flex items-center justify-center">
                            <span class="material-symbols-outlined notranslate text-[18px]" translate="no">article</span>
                        </div>
                        <div>
                            <p class="font-black text-sm text-slate-800">Hakkımızda · Metin &amp; Görsel</p>
                            <p class="text-[10px] text-slate-400">hakkimizda.php &mdash; sol panel içeriği</p>
                        </div>
                    </div>
                    <div class="p-7 grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <div class="space-y-5">
                            <div>
                                <label class="s-label">Kapsül Etiket (Badge)</label>
                                <input type="text" name="about_badge" value="<?= htmlspecialchars($settings['about_badge'] ?? 'Hikayemiz') ?>" class="s-input" placeholder="Hikayemiz">
                            </div>
                            <div>
                                <label class="s-label">Ana Başlık <span class="normal-case font-normal tracking-normal text-primary/60">(HTML destekler)</span></label>
                                <input type="text" name="about_title" value="<?= htmlspecialchars($settings['about_title'] ?? '') ?>" class="s-input" placeholder="Başlık...">
                                <p class="text-[10px] text-slate-400 mt-1.5 pl-1">Örnek: <code class="bg-slate-100 px-1 rounded">&lt;span class="text-primary"&gt;Kelime&lt;/span&gt;</code></p>
                            </div>
                            <div>
                                <label class="s-label">Açıklama Metni</label>
                                <textarea name="about_description" rows="5" class="s-input resize-none leading-relaxed" placeholder="Şirket hikayesi..."><?= htmlspecialchars($settings['about_description'] ?? '') ?></textarea>
                            </div>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-3">
                                <p class="s-label mb-0">İstatistik Kartları</p>
                                <div class="grid grid-cols-2 gap-3 mt-2">
                                    <input type="text" name="about_stat1_value" value="<?= htmlspecialchars($settings['about_stat1_value'] ?? '500k+') ?>" class="s-input !bg-white" placeholder="500k+">
                                    <input type="text" name="about_stat1_label" value="<?= htmlspecialchars($settings['about_stat1_label'] ?? 'Mutlu Kullanıcı') ?>" class="s-input !bg-white !text-xs" placeholder="Mutlu Kullanıcı">
                                    <input type="text" name="about_stat2_value" value="<?= htmlspecialchars($settings['about_stat2_value'] ?? '100+') ?>" class="s-input !bg-white" placeholder="100+">
                                    <input type="text" name="about_stat2_label" value="<?= htmlspecialchars($settings['about_stat2_label'] ?? 'İnovatif Ürün') ?>" class="s-input !bg-white !text-xs" placeholder="İnovatif Ürün">
                                </div>
                            </div>
                        </div>
                        <div class="space-y-4">
                            <label class="s-label">Yan Görsel</label>
                            <div class="relative rounded-2xl overflow-hidden bg-slate-100 border border-slate-200" style="height:200px">
                                <img id="about-img-preview" src="<?= htmlspecialchars($settings['about_image_path'] ?? 'https://images.unsplash.com/photo-1497366216548-37526070297c?auto=format&fit=crop&q=80&w=1200') ?>" class="w-full h-full object-cover" alt="Önizleme" onerror="this.src='https://placehold.co/400x200?text=Gorsel'">
                                <div class="absolute inset-0 bg-gradient-to-t from-slate-900/40 to-transparent pointer-events-none"></div>
                                <span class="absolute bottom-3 left-3 text-white text-[10px] font-black bg-black/40 backdrop-blur-sm px-2 py-1 rounded-lg">Canlı Önizleme</span>
                            </div>
                            <div>
                                <label class="s-label">Görsel URL</label>
                                <input type="text" name="about_image_path" id="about-img-url" value="<?= htmlspecialchars($settings['about_image_path'] ?? '') ?>" oninput="document.getElementById('about-img-preview').src=this.value||''" class="s-input" placeholder="https://... veya uploads/foto.jpg">
                            </div>
                            <label class="cursor-pointer flex items-center gap-3 p-4 border-2 border-dashed border-slate-200 rounded-2xl hover:border-primary hover:bg-primary/5 transition-all group" id="about-upload-label">
                                <div class="w-10 h-10 rounded-xl bg-slate-100 group-hover:bg-primary/10 flex items-center justify-center shrink-0 transition-all">
                                    <span class="material-symbols-outlined text-[20px] text-slate-400 group-hover:text-primary transition-colors" translate="no">cloud_upload</span>
                                </div>
                                <div>
                                    <p class="text-xs font-black text-slate-600 group-hover:text-primary transition-colors">Bilgisayardan Yükle</p>
                                    <p class="text-[10px] text-slate-400 mt-0.5">JPG, PNG, WEBP &middot; Max 5MB</p>
                                </div>
                                <input type="file" name="about_image_file" class="hidden" accept="image/*" onchange="previewImgFile(this,'about-img-preview','about-img-url','about-upload-label')">
                            </label>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between p-5 bg-white rounded-2xl border border-slate-200 shadow-sm">
                    <div>
                        <p class="text-sm font-black text-slate-700">Hakkımızda sayfası ayarları</p>
                        <p class="text-xs text-slate-400 mt-0.5">Değişiklikler hakkimizda.php sayfasına anlık yansır.</p>
                    </div>
                    <button type="submit" class="flex items-center gap-2 px-8 py-3 rounded-xl font-black text-white text-sm hover:scale-105 active:scale-95 transition-all shadow-lg" style="background:linear-gradient(135deg,#006492,#0099cc);box-shadow:0 6px 20px rgba(0,100,146,0.35)">
                        <span class="material-symbols-outlined notranslate text-lg" translate="no">save</span> KAYDET
                    </button>
                </div>
            </div>

            <!-- SEKME 2: ILETISIM -->
            <div id="stab-contact" class="stab-panel space-y-5">
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="flex items-center gap-3 px-7 py-4 border-b border-slate-100" style="background:linear-gradient(to right,rgba(16,185,129,0.05),transparent)">
                        <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center">
                            <span class="material-symbols-outlined notranslate text-[18px]" translate="no">contact_mail</span>
                        </div>
                        <div>
                            <p class="font-black text-sm text-slate-800">İletişim · Bilgi Kartları</p>
                            <p class="text-[10px] text-slate-400">iletisim.php &mdash; sol panel bilgileri</p>
                        </div>
                    </div>
                    <div class="p-7 grid grid-cols-1 gap-8">
                        <div class="space-y-5">
                            <div>
                                <label class="s-label"><span class="material-symbols-outlined text-[14px] text-emerald-500">location_on</span> Firma Adresi</label>
                                <input type="text" name="contact_address" value="<?= htmlspecialchars($settings['contact_address'] ?? '') ?>" class="s-input">
                            </div>
                            <div>
                                <label class="s-label"><span class="material-symbols-outlined text-[14px] text-emerald-500">call</span> Telefon Numaraları <span class="normal-case font-normal tracking-normal text-slate-400">(Virgül ile ayırarak birden fazla ekleyebilirsiniz)</span></label>
                                <input type="text" name="contact_phone" value="<?= htmlspecialchars($settings['contact_phone'] ?? '') ?>" class="s-input" placeholder="0312 xxx xx xx, 0530 xxx xx xx">
                            </div>
                            <div>
                                <label class="s-label"><span class="material-symbols-outlined text-[14px] text-emerald-400">chat</span> WhatsApp Numarası</label>
                                <input type="text" name="contact_whatsapp" value="<?= htmlspecialchars($settings['contact_whatsapp'] ?? '') ?>" class="s-input" placeholder="0530 xxx xx xx">
                            </div>
                            <div>
                                <label class="s-label"><span class="material-symbols-outlined text-[14px] text-indigo-500">mail</span> Kurumsal E-Posta</label>
                                <input type="email" name="contact_email" value="<?= htmlspecialchars($settings['contact_email'] ?? 'bilgi@yntech.com') ?>" class="s-input" placeholder="bilgi@yntech.com">
                            </div>
                            <div>
                                <label class="s-label"><span class="material-symbols-outlined text-[14px] text-sky-500">business</span> Genel Merkez Resim Yazisi</label>
                                <input type="text" name="contact_hq_title" value="<?= htmlspecialchars($settings['contact_hq_title'] ?? 'YNTech Headquarters') ?>" class="s-input" placeholder="YNTech Headquarters">
                            </div>
                            <div>
                                <label class="s-label"><span class="material-symbols-outlined text-[14px] text-red-500">map</span> Google Harita iFrame URL (src)</label>
                                <input type="text" name="contact_map_url" value="<?= htmlspecialchars($settings['contact_map_url'] ?? 'https://www.google.com/maps/embed?pb=...') ?>" class="s-input" placeholder="https://www.google.com/maps/embed?pb=...">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between p-5 bg-white rounded-2xl border border-slate-200 shadow-sm">
                    <div>
                        <p class="text-sm font-black text-slate-700">İletişim sayfası bilgileri</p>
                        <p class="text-xs text-slate-400 mt-0.5">Değişiklikler iletisim.php sayfasına anlık yansır.</p>
                    </div>
                    <button type="submit" class="flex items-center gap-2 px-8 py-3 rounded-xl font-black text-white text-sm hover:scale-105 active:scale-95 transition-all shadow-lg" style="background:linear-gradient(135deg,#059669,#10b981);box-shadow:0 6px 20px rgba(16,185,129,0.35)">
                        <span class="material-symbols-outlined notranslate text-lg" translate="no">save</span> KAYDET
                    </button>
                </div>
            </div>

            <!-- SEKME 3: FOOTER -->
            <div id="stab-footer" class="stab-panel space-y-5">
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="flex items-center gap-3 px-7 py-4 border-b border-slate-100" style="background:linear-gradient(to right,rgba(0,100,146,0.04),transparent)">
                        <div class="w-8 h-8 rounded-xl bg-slate-900 text-white flex items-center justify-center">
                            <span class="material-symbols-outlined notranslate text-[18px]" translate="no">view_agenda</span>
                        </div>
                        <div>
                            <p class="font-black text-sm text-slate-800">Footer · Marka &amp; Sosyal Medya</p>
                            <p class="text-[10px] text-slate-400">Sayfa altindaki marka vbg. bilgileri</p>
                        </div>
                    </div>
                    <div class="p-7 grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <div class="space-y-5">
                            <div>
                                <label class="s-label">Footer Marka Ismi</label>
                                <input type="text" name="footer_brand" value="<?= htmlspecialchars($settings['footer_brand'] ?? 'YNTech') ?>" class="s-input">
                            </div>
                            <div>
                                <label class="s-label">Copyright &amp; Slogan</label>
                                <input type="text" name="footer_copy" value="<?= htmlspecialchars($settings['footer_copy'] ?? '© 2024 YNTech. Günlük Yaşam İçin Yenilikçi Teknoloji.') ?>" class="s-input">
                            </div>
                        </div>
                        <div class="space-y-4">
                            <p class="s-label">Sosyal Medya / Linkler</p>
                            <div class="space-y-3 p-4 rounded-3xl bg-slate-50 border border-slate-100">
                                <div>
                                    <label class="s-label !text-[8px] opacity-70">Web / Public (Link)</label>
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined notranslate text-slate-400" translate="no">public</span>
                                        <input type="text" name="footer_social_web" value="<?= htmlspecialchars($settings['footer_social_web'] ?? '#') ?>" class="s-input !bg-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="s-label !text-[8px] opacity-70">E-Posta (Link/Email)</label>
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined notranslate text-slate-400" translate="no">alternate_email</span>
                                        <input type="text" name="footer_social_email" value="<?= htmlspecialchars($settings['footer_social_email'] ?? 'mailto:bilgi@yntech.com') ?>" class="s-input !bg-white">
                                    </div>
                                </div>
                                <div>
                                    <label class="s-label !text-[8px] opacity-70">Paylasma (Link)</label>
                                    <div class="flex items-center gap-2">
                                        <span class="material-symbols-outlined notranslate text-slate-400" translate="no">share</span>
                                        <input type="text" name="footer_social_share" value="<?= htmlspecialchars($settings['footer_social_share'] ?? '#') ?>" class="s-input !bg-white">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- SEKME 4: ODEME -->
            <div id="stab-payment" class="stab-panel space-y-5">
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="flex items-center gap-3 px-7 py-4 border-b border-slate-100" style="background:linear-gradient(to right,rgba(0,100,146,0.04),transparent)">
                        <div class="w-8 h-8 rounded-xl bg-blue-500 text-white flex items-center justify-center">
                            <span class="material-symbols-outlined notranslate text-[18px]" translate="no">payments</span>
                        </div>
                        <div>
                            <p class="font-black text-sm text-slate-800">Odeme Alt Yapisi & Gateway</p>
                            <p class="text-[10px] text-slate-400">Iyzico / Stripe Entegrasyon Bilgileri</p>
                        </div>
                    </div>
                    <div class="p-7 grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <div class="space-y-5">
                            <div>
                                <label class="s-label">Iyzico API Key</label>
                                <input type="text" name="iyzico_api_key" value="<?= htmlspecialchars($settings['iyzico_api_key'] ?? '') ?>" class="s-input" placeholder="api-key-...">
                            </div>
                            <div>
                                <label class="s-label">Iyzico Secret Key</label>
                                <input type="password" name="iyzico_secret_key" value="<?= htmlspecialchars($settings['iyzico_secret_key'] ?? '') ?>" class="s-input" placeholder="••••••••••••">
                            </div>
                            <div>
                                <label class="s-label">Iyzico Base URL</label>
                                <select name="iyzico_base_url" class="s-input">
                                    <option value="https://sandbox-api.iyzipay.com" <?= ($settings['iyzico_base_url'] ?? '') == 'https://sandbox-api.iyzipay.com' ? 'selected' : '' ?>>Sandbox (Test)</option>
                                    <option value="https://api.iyzipay.com" <?= ($settings['iyzico_base_url'] ?? '') == 'https://api.iyzipay.com' ? 'selected' : '' ?>>Production (Canlı)</option>
                                </select>
                            </div>
                        </div>
                        <div class="space-y-5">
                            <div class="p-6 rounded-3xl bg-slate-50 border border-slate-100">
                                <h4 class="text-xs font-black text-slate-700 uppercase mb-4">Ödeme Modu</h4>
                                <div class="space-y-4">
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <input type="radio" name="payment_mode" value="test" <?= ($settings['payment_mode'] ?? 'test') == 'test' ? 'checked' : '' ?> class="w-4 h-4 text-primary focus:ring-primary border-slate-300">
                                        <div>
                                            <p class="text-xs font-bold text-slate-700">Simülasyon / Test Modu</p>
                                            <p class="text-[10px] text-slate-400 font-medium">Gerçek para çekilmez, sadece işlem simüle edilir.</p>
                                        </div>
                                    </label>
                                    <label class="flex items-center gap-3 cursor-pointer">
                                        <input type="radio" name="payment_mode" value="live" <?= ($settings['payment_mode'] ?? '') == 'live' ? 'checked' : '' ?> class="w-4 h-4 text-emerald-600 focus:ring-emerald-500 border-slate-300">
                                        <div>
                                            <p class="text-xs font-bold text-slate-700">Canlı Mod (Production)</p>
                                            <p class="text-[10px] text-slate-400 font-medium">Iyzico API üzerinden gerçek ödeme alınır.</p>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="flex items-center justify-between p-5 bg-white rounded-2xl border border-slate-200 shadow-sm">
                    <div>
                        <p class="text-sm font-black text-slate-700">Ödeme ayarları</p>
                        <p class="text-xs text-slate-400 mt-0.5">Değişiklikler ödeme sayfasına anlık yansır.</p>
                    </div>
                    <button type="submit" class="flex items-center gap-2 px-8 py-3 rounded-xl font-black text-white text-sm hover:scale-105 active:scale-95 transition-all shadow-lg" style="background:linear-gradient(135deg,#3b82f6,#2563eb);box-shadow:0 6px 20px rgba(37,99,235,0.35)">
                        <span class="material-symbols-outlined notranslate text-lg" translate="no">save</span> KAYDET
                    </button>
                </div>
            </div>

            <!-- SEKME 5: SISTEM -->

            <div id="stab-system" class="stab-panel space-y-5">
                <div class="bg-white rounded-3xl border border-slate-200/80 shadow-sm overflow-hidden">
                    <div class="flex items-center gap-3 px-7 py-4 border-b border-slate-100" style="background:linear-gradient(to right,rgba(0,100,146,0.04),transparent)">
                        <div class="w-8 h-8 rounded-xl bg-amber-500 text-white flex items-center justify-center">
                            <span class="material-symbols-outlined notranslate text-[18px]" translate="no">settings_system_daydream</span>
                        </div>
                        <div>
                            <p class="font-black text-sm text-slate-800">Sistem & Bakım Ayarları</p>
                            <p class="text-[10px] text-slate-400">Site erişim ve sistem politikaları</p>
                        </div>
                    </div>
                    <div class="p-7 grid grid-cols-1 lg:grid-cols-2 gap-8">
                        <!-- Bakım & Erişim -->
                        <div class="space-y-6">
                            <div>
                                <label class="s-label">Bakım Modu (Maintenance Mode)</label>
                                <select name="is_maintenance_mode" class="s-input">
                                    <option value="0" <?= ($settings['is_maintenance_mode'] ?? '0') == '0' ? 'selected' : '' ?>>Pasif (Site Herkese Açık)</option>
                                    <option value="1" <?= ($settings['is_maintenance_mode'] ?? '0') == '1' ? 'selected' : '' ?>>Aktif (Site Bakım Sayfasına Yönlendirilir)</option>
                                </select>
                                <p class="text-[10px] text-slate-400 mt-2 font-medium italic">* Aktif edildiğinde yöneticiler hariç tüm ziyaretçiler bakım sayfasıyla karşılaşır.</p>
                            </div>
                            
                            <div class="pt-6 border-t border-slate-100">
                                <label class="s-label flex items-center justify-between">
                                    <span>Önbellek Yönetimi (Cache)</span>
                                    <span class="text-[8px] bg-sky-100 text-sky-600 px-1.5 py-0.5 rounded">Sistem Performansı</span>
                                </label>
                                <div class="grid grid-cols-1 gap-3">
                                    <a href="crud.php?action=clear_currency_cache&csrf_token=<?= get_csrf_token() ?>" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200 hover:border-primary/30 group transition-all">
                                        <div class="flex items-center gap-3">
                                            <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-colors text-lg">currency_exchange</span>
                                            <span class="text-xs font-bold text-slate-600">Döviz Kuru Önbelleği</span>
                                        </div>
                                        <span class="text-[10px] font-black text-primary uppercase">Sıfırla</span>
                                    </a>
                                    <a href="crud.php?action=clear_rate_limit_logs&csrf_token=<?= get_csrf_token() ?>" class="flex items-center justify-between p-3 rounded-xl bg-slate-50 border border-slate-200 hover:border-primary/30 group transition-all">
                                        <div class="flex items-center gap-3">
                                            <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-colors text-lg">security</span>
                                            <span class="text-xs font-bold text-slate-600">Hatalı Giriş Logları</span>
                                        </div>
                                        <span class="text-[10px] font-black text-primary uppercase">Temizle</span>
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Sunucu Bilgileri -->
                        <div class="bg-slate-50 rounded-3xl p-6 border border-slate-100">
                            <h4 class="s-label mb-4">Sunucu & Çevre Bilgileri</h4>
                            <div class="space-y-3">
                                <div class="flex justify-between items-center py-2 border-b border-white">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase">PHP Versiyonu</span>
                                    <span class="text-xs font-black text-slate-700"><?= phpversion() ?></span>
                                </div>
                                <div class="flex justify-between items-center py-2 border-b border-white">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase">Memory Limit</span>
                                    <span class="text-xs font-black text-slate-700"><?= ini_get('memory_limit') ?></span>
                                </div>
                                <div class="flex justify-between items-center py-2 border-b border-white">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase">Max Upload Size</span>
                                    <span class="text-xs font-black text-slate-700"><?= ini_get('upload_max_filesize') ?></span>
                                </div>
                                <div class="flex justify-between items-center py-2">
                                    <span class="text-[10px] font-bold text-slate-400 uppercase">Sunucu Zamanı</span>
                                    <span class="text-xs font-black text-slate-700"><?= date('H:i:s') ?></span>
                                </div>
                                <div class="mt-4 pt-4 border-t border-slate-200">
                                    <div class="flex items-center gap-2 mb-2">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                        <span class="text-[10px] font-black text-slate-400 uppercase">Veritabanı Durumu</span>
                                    </div>
                                    <p class="text-[10px] font-bold text-emerald-600 bg-emerald-50 px-3 py-2 rounded-xl border border-emerald-100">Sistem veritabanı ile sağlıklı iletişim kuruyor.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
                <div class="flex items-center justify-between p-5 bg-white rounded-2xl border border-slate-200 shadow-sm">
                    <div>
                        <p class="text-sm font-black text-slate-700">Footer ayarlari</p>
                        <p class="text-xs text-slate-400 mt-0.5">Degisiklikler tum sayfalara yansir.</p>
                    </div>
                    <button type="submit" class="flex items-center gap-2 px-8 py-3 rounded-xl font-black text-white text-sm hover:scale-105 active:scale-95 transition-all shadow-lg" style="background:linear-gradient(135deg,#0f172a,#334155);box-shadow:0 6px 20px rgba(15,23,42,0.35)">
                        <span class="material-symbols-outlined notranslate text-lg" translate="no">save</span> KAYDET
                    </button>
                </div>
            </div>

        </form>

        <script>
        function switchSettingsTab(tabId) {
            document.querySelectorAll('.stab-panel').forEach(p => p.classList.remove('stab-shown'));
            document.getElementById(tabId).classList.add('stab-shown');
            const map = {
                'stab-about':'btn-stab-about',
                'stab-contact':'btn-stab-contact',
                'stab-footer':'btn-stab-footer',
                'stab-payment':'btn-stab-payment',
                'stab-system':'btn-stab-system'
            };
            document.querySelectorAll('.stab-btn').forEach(b => { 
                b.classList.remove('stab-active'); 
                b.classList.add('stab-inactive'); 
            });
            const ab = document.getElementById(map[tabId]);
            if(ab){ 
                ab.classList.add('stab-active'); 
                ab.classList.remove('stab-inactive'); 
            }
        }
        function previewImgFile(input, imgId, urlId, labelId) {
            if(input.files && input.files[0]) {
                const r = new FileReader();
                r.onload = e => {
                    document.getElementById(imgId).src = e.target.result;
                    if(urlId) document.getElementById(urlId).value = '';
                    const l = document.getElementById(labelId);
                    if(l){ l.style.borderColor='#006492'; l.style.background='rgba(0,100,146,0.04)'; }
                };
                r.readAsDataURL(input.files[0]);
            }
        }
        </script>

        <?php endif; ?>

        <?php if($page == 'categories'): ?>
            <div class="flex items-center justify-between mb-6">
                <h3 class="font-black text-xl">Mevcut Kategoriler</h3>
                <a href="category_form.php" class="flex items-center gap-2 bg-slate-900 text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-slate-800 transition-all">
                    <span class="material-symbols-outlined notranslate text-sm" translate="no">add</span> Yeni Kategori
                </a>
            </div>
            <div class="bg-white rounded-[2rem] border border-slate-200 overflow-hidden shadow-sm">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-8 py-4 text-xs font-black uppercase text-slate-400">Kategori</th>
                            <th class="px-8 py-4 text-xs font-black uppercase text-slate-400">İkon</th>
                            <th class="px-8 py-4 text-xs font-black uppercase text-slate-400">Slug</th>
                            <th class="px-8 py-4 text-xs font-black uppercase text-slate-400 text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $cats = $conn->query("SELECT * FROM categories");
                        while($row = $cats->fetch_assoc()): ?>
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="px-8 py-4 font-bold text-slate-700"><?= $row['title'] ?></td>
                            <td class="px-8 py-4">
                                <span class="material-symbols-outlined notranslate text-slate-400" translate="no"><?= $row['icon'] ?></span>
                            </td>
                            <td class="px-8 py-4 text-xs font-mono text-slate-400"><?= $row['url_slug'] ?></td>
                            <td class="px-8 py-4 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="category_form.php?id=<?= $row['id'] ?>" class="action-btn action-btn-edit" title="Düzenle">
                                        <span class="material-symbols-outlined notranslate" translate="no">edit</span>
                                    </a>
                                    <a href="javascript:void(0)" onclick="showConfirm('crud.php?action=delete_category&id=<?= $row['id'] ?>&csrf_token=<?= get_csrf_token() ?>', 'Kategoriyi Sil?', 'Bu kategoriye ait ürünler etkilenmez ancak kategori sistemden kalkar.')" class="action-btn action-btn-delete" title="Sil">
                                        <span class="material-symbols-outlined notranslate" translate="no">delete</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if($page == 'products'): ?>
            <div class="flex items-center justify-between mb-6">
                <h3 class="font-black text-xl">Mevcut Ürünler</h3>
                <div class="flex items-center gap-3">
                    <!-- Ürün Arama Çubuğu -->
                    <div class="relative group">
                        <span class="material-symbols-outlined notranslate absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 text-sm group-focus-within:text-primary transition-colors" translate="no">search</span>
                        <input type="text" id="product-search" placeholder="Ürün veya SKU ara..." oninput="applyFilters()"
                               class="pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-xl text-xs font-bold outline-none focus:border-primary focus:ring-4 focus:ring-primary/5 transition-all w-64 shadow-sm">
                    </div>
                    
                    <a href="product_form.php" class="flex items-center gap-2 bg-slate-900 text-white px-4 py-2 rounded-xl text-xs font-bold hover:bg-slate-800 transition-all shadow-lg shadow-slate-200">
                        <span class="material-symbols-outlined notranslate text-sm" translate="no">add</span> Yeni Ürün Ekle
                    </a>
                </div>
            </div>
            
            <!-- Kategori Tabları -->
            <div class="flex flex-wrap items-center gap-4 mb-8 px-2" id="category-tabs">
                <button onclick="filterCategory('all')" 
                        class="cat-tab active px-6 py-3 rounded-2xl font-black text-xs transition-all duration-300 bg-slate-900 text-white shadow-2xl shadow-slate-900/30 scale-105 ring-4 ring-slate-900/10 z-10" 
                        data-cat="all">Tümü</button>
                <?php 
                $cats = $conn->query("SELECT * FROM categories ORDER BY title ASC");
                while($c = $cats->fetch_assoc()): ?>
                <button onclick="filterCategory(<?= $c['id'] ?>)" 
                        class="cat-tab px-6 py-3 rounded-2xl font-bold text-xs text-slate-500 bg-white border border-slate-200 hover:border-slate-400 hover:text-slate-700 transition-all duration-300 shadow-sm hover:shadow-md" 
                        data-cat="<?= $c['id'] ?>">
                    <?= $c['title'] ?>
                </button>
                <?php endwhile; ?>
            </div>

            <div class="bg-white rounded-[2rem] border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left table-auto">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-4 py-4 text-[10px] font-black uppercase text-slate-400">Ürün</th>
                            <th class="px-4 py-4 text-[10px] font-black uppercase text-slate-400">Renk</th>
                            <th class="px-4 py-4 text-[10px] font-black uppercase text-slate-400 hidden lg:table-cell">Kategori</th>
                            <th class="px-4 py-4 text-[10px] font-black uppercase text-slate-400 hidden xl:table-cell">Kodgrup</th>
                            <th class="px-4 py-4 text-[10px] font-black uppercase text-slate-400">Fiyat</th>
                            <th class="px-4 py-4 text-[10px] font-black uppercase text-slate-400 hidden md:table-cell">Durum</th>
                            <th class="px-4 py-4 text-[10px] font-black uppercase text-slate-400 text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $prods = $conn->query("SELECT p.*, c.title as cat_title FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
                        while($row = $prods->fetch_assoc()): ?>
                        <tr class="product-row border-b border-slate-50 hover:bg-slate-50/50 transition-colors" data-category-id="<?= $row['category_id'] ?>">
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-lg bg-slate-100 overflow-hidden shadow-sm border border-slate-200 shrink-0">
                                        <?php 
                                            $img_src = $row['img'];
                                            if (strpos($img_src, 'http') !== 0) {
                                                $img_src = '../' . $img_src;
                                            }
                                        ?>
                                        <img src="<?= $img_src ?>" class="w-full h-full object-cover">
                                    </div>
                                    <div class="min-w-0 max-w-[120px] sm:max-w-[200px]">
                                        <p class="font-bold text-slate-700 text-xs leading-tight truncate" title="<?= $row['name'] ?>"><?= $row['name'] ?></p>
                                        <span class="text-[9px] font-bold text-slate-400 uppercase tracking-tighter">SKU: <?= $row['sku'] ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <?php 
                                    $sw = "";
                                    if ($row['color_type'] == 'hex') $sw = '<div class="w-full h-full" style="background-color: '.$row['color_hex'].'"></div>';
                                    elseif ($row['color_type'] == 'image') {
                                        $sw_src = $row['color_swatch'];
                                        if (strpos($sw_src, 'http') !== 0) {
                                            $sw_src = '../' . $sw_src;
                                        }
                                        $sw = '<img src="'.$sw_src.'" class="w-full h-full object-cover">';
                                    }
                                    else $sw = '<div class="w-full h-full bg-slate-100 flex items-center justify-center"><span class="material-symbols-outlined text-[10px] text-slate-300">palette</span></div>';
                                ?>
                                <div class="flex items-center gap-2">
                                    <div class="w-4 h-4 rounded-full border border-slate-200 overflow-hidden shadow-sm shrink-0"><?= $sw ?></div>
                                    <span class="text-[9px] font-bold text-slate-500 uppercase truncate max-w-[50px]"><?= $row['color'] ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-4 hidden lg:table-cell font-bold text-[11px] text-slate-400"><?= $row['cat_title'] ?></td>
                            <td class="px-4 py-4 hidden xl:table-cell">
                                <span class="px-2 py-0.5 bg-slate-50 text-slate-400 rounded-md text-[9px] font-bold uppercase border border-slate-100 italic">
                                    <?= $row['group_code'] ?: '-' ?>
                                </span>
                            </td>
                            <td class="px-4 py-4">
                                <div class="flex flex-col">
                                    <div class="flex items-center gap-1">
                                        <span class="text-[8px] font-black <?= $row['currency'] == 'USD' ? 'text-emerald-600 bg-emerald-50' : 'text-primary bg-primary/5' ?> px-1 py-0.5 rounded uppercase tracking-tighter shrink-0"><?= $row['currency'] ?></span>
                                        <p class="font-black text-primary text-xs whitespace-nowrap">
                                            <?php 
                                            $p_cl = preg_replace('/[^0-9,.]/', '', $row['price']);
                                            if (preg_match('/[.,](\d{1,2})$/', $p_cl, $m_cl)) {
                                                $sep_cl = $p_cl[strlen($p_cl)-strlen($m_cl[0])];
                                                $p_num_cl = ($sep_cl == '.') ? (float)str_replace(',', '', $p_cl) : (float)str_replace(['.', ','], ['', '.'], $p_cl);
                                            } else { $p_num_cl = (float)str_replace(['.', ','], ['', ''], $p_cl); }
                                            echo ($row['currency'] == 'USD' ? '$' : '₺') . ' ' . number_format($p_num_cl, 2, ',', '.');
                                            ?>
                                        </p>
                                    </div>
                                    <?php if($row['currency'] == 'USD'): ?>
                                        <p class="text-[8px] font-bold text-slate-400 uppercase tracking-tighter whitespace-nowrap mt-0.5" id="row-tl-<?= $row['id'] ?>" data-usd-price="<?= $p_num_cl ?>">₺ Hesaplanıyor...</p>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-4 py-4 hidden md:table-cell" id="status-cell-<?= $row['id'] ?>">
                                <?php if($row['is_active']): ?>
                                <span class="px-2 py-0.5 bg-emerald-50 text-emerald-600 rounded text-[9px] font-black uppercase tracking-widest border border-emerald-100 shadow-sm">Aktif</span>
                                <?php else: ?>
                                <span class="px-2 py-0.5 bg-red-50 text-red-600 rounded text-[9px] font-black uppercase tracking-widest border border-red-100 shadow-sm">Pasif</span>
                                <?php endif; ?>
                            </td>
                            <td class="px-4 py-4 text-right">
                                <div class="flex items-center justify-end">
                                    <button onclick="toggleProductStatus(<?= $row['id'] ?>, this)" class="p-1.5 transition-all hover:scale-110" title="<?= $row['is_active'] ? 'Pasife Al' : 'Aktife Al' ?>" data-csrf="<?= get_csrf_token() ?>">
                                        <div class="status-toggle <?= $row['is_active'] ? 'active' : '' ?>" style="transform: scale(0.8);"></div>
                                    </button>
                                    <a href="product_form.php?id=<?= $row['id'] ?>" class="p-1.5 text-slate-400 hover:text-primary transition-all mr-1" title="Düzenle">
                                        <span class="material-symbols-outlined text-[18px]" translate="no">edit</span>
                                    </a>
                                    <a href="javascript:void(0)" onclick="showConfirm('crud.php?action=delete_product&id=<?= $row['id'] ?>&csrf_token=<?= get_csrf_token() ?>', 'Ürünü Sil?', 'Kalıcı olarak silinecektir.')" class="p-1.5 text-slate-400 hover:text-red-500 transition-all" title="Sil">
                                        <span class="material-symbols-outlined text-[18px]" translate="no">delete</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if($page == 'quotes'): ?>
            <div class="flex items-center justify-between mb-6">
                <h3 class="font-black text-xl">Tüm Teklif Talepleri</h3>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-bold text-slate-400"><?= $total_quotes ?> toplam talep</span>
                </div>
            </div>

            <?php
            // Durum güncelleme
            if(isset($_GET['mark']) && isset($_GET['qid'])) {
                $new_status = $_GET['mark'];
                $qid = intval($_GET['qid']);
                if(in_array($new_status, ['yeni','okundu','cevaplandi'])) {
                    $stmt = $conn->prepare("UPDATE quote_requests SET status=? WHERE id=?");
                    $stmt->bind_param("si", $new_status, $qid);
                    $stmt->execute();
                }
                echo "<script>window.location.href='?page=quotes';</script>";
            }
            // Silme
            if(isset($_GET['delete_quote'])) {
                $did = intval($_GET['delete_quote']);
                if (isset($_GET['csrf_token']) && verify_csrf_token($_GET['csrf_token'])) {
                    $stmt_dq = $conn->prepare("DELETE FROM quote_requests WHERE id = ?");
                    $stmt_dq->bind_param("i", $did);
                    $stmt_dq->execute();
                    echo "<script>window.location.href='?page=quotes&status=deleted';</script>";
                } else {
                    die("Güvenlik hatası: Geçersiz CSRF token.");
                }
            }
            ?>

            <div class="bg-white rounded-[2rem] border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left table-auto">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Müşteri</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 hidden sm:table-cell">İletişim</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Ürünler</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 hidden md:table-cell">Tarih</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Durum</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $quotes = $conn->query("SELECT * FROM quote_requests ORDER BY created_at DESC");
                        if($quotes->num_rows == 0): ?>
                        <tr><td colspan="6" class="px-6 py-12 text-center text-slate-400">Henüz teklif talebi yok.</td></tr>
                        <?php else: ?>
                        <?php while($q = $quotes->fetch_assoc()): 
                            $products = json_decode($q['products'], true) ?: [];
                            $badge_class = $q['status'] == 'yeni' ? 'bg-amber-50 text-amber-600 border-amber-200' : ($q['status'] == 'okundu' ? 'bg-blue-50 text-blue-600 border-blue-200' : 'bg-emerald-50 text-emerald-600 border-emerald-200');
                            $status_text = $q['status'] == 'yeni' ? 'YENİ' : ($q['status'] == 'okundu' ? 'OKUNDU' : 'CEVAPLANDI');
                        ?>
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4">
                                <div>
                                    <p class="font-bold text-sm text-slate-700"><?= htmlspecialchars($q['full_name']) ?></p>
                                    <?php if($q['company']): ?>
                                    <p class="text-[10px] text-slate-400 font-bold"><?= htmlspecialchars($q['company']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell">
                                <p class="text-xs text-slate-600"><?= htmlspecialchars($q['email']) ?></p>
                                <p class="text-[10px] text-slate-400 font-mono"><?= htmlspecialchars($q['phone']) ?></p>
                            </td>
                            <td class="px-6 py-4">
                                <span class="font-black text-primary"><?= $q['total_items'] ?></span>
                                <span class="text-xs text-slate-400">ürün</span>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-500 hidden md:table-cell"><?= date('d.m.Y', strtotime($q['created_at'])) ?><br><span class="text-slate-400"><?= date('H:i', strtotime($q['created_at'])) ?></span></td>
                            <td class="px-6 py-4">
                                <span class="text-[10px] font-black tracking-widest px-3 py-1 rounded-full border <?= $badge_class ?>"><?= $status_text ?></span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button onclick='showQuoteDetail(<?= json_encode($q, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)' class="action-btn action-btn-view" title="Detay">
                                        <span class="material-symbols-outlined notranslate" translate="no">visibility</span>
                                    </button>
                                    <?php if($q['status'] == 'yeni'): ?>
                                    <a href="?page=quotes&mark=okundu&qid=<?= $q['id'] ?>" class="action-btn action-btn-move" title="Okundu">
                                        <span class="material-symbols-outlined notranslate" translate="no">mark_email_read</span>
                                    </a>
                                    <?php endif; ?>
                                    <?php if($q['status'] != 'cevaplandi'): ?>
                                    <a href="?page=quotes&mark=cevaplandi&qid=<?= $q['id'] ?>" class="action-btn action-btn-view" title="Cevaplandı">
                                        <span class="material-symbols-outlined notranslate" translate="no">check_circle</span>
                                    </a>
                                    <?php endif; ?>
                                    <a href="javascript:void(0)" onclick="showConfirm('?page=quotes&delete_quote=<?= $q['id'] ?>&csrf_token=<?= get_csrf_token() ?>', 'Talebi Sil?', 'Müşteriye ait bu teklif talebi kalıcı olarak silinecektir.')" class="action-btn action-btn-delete" title="Sil">
                                        <span class="material-symbols-outlined notranslate" translate="no">delete</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Quote Detail Modal -->
            <?php
            $slug_map = [];
            $res_slugs = $conn->query("SELECT name, url_slug FROM products");
            if($res_slugs) {
                while($rs = $res_slugs->fetch_assoc()) {
                    $slug_map[$rs['name']] = $rs['url_slug'];
                }
            }
            ?>
            <div id="quote-detail-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-6 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
                <div class="bg-white rounded-[2.5rem] w-full max-w-2xl shadow-2xl relative my-auto">
                    <div class="p-8 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-xl font-black">Teklif Detayı</h3>
                        <button onclick="document.getElementById('quote-detail-modal').classList.add('hidden')" class="w-10 h-10 rounded-full hover:bg-slate-50 flex items-center justify-center text-slate-400 transition-colors"><span class="material-symbols-outlined notranslate" translate="no">close</span></button>
                    </div>
                    <div class="p-8" id="quote-detail-content"></div>
                </div>
            </div>

            <script>
            const dbSlugs = <?= json_encode($slug_map) ?>;
            function showQuoteDetail(q) {
                const products = typeof q.products === 'string' ? JSON.parse(q.products) : q.products;
                let prodRows = '';
                if(products && products.length) {
                    products.forEach(p => {
                        const guessSlug = p.title.toLowerCase().replace(/[^a-z0-9\-]+/gi, '-').replace(/(^-|-$)/g, '');
                        const exactSlug = dbSlugs[p.title] || p.slug || guessSlug;
                        const productUrl = '../urun-' + exactSlug;
                        // Baskı Bilgileri
                        const hasPrinting = p.printing_type && p.printing_type !== 'none';
                        const pText = escapeHtml(p.printing_text || '');
                        const pLogo = p.printing_logo || '';
                        const pPrice = parseFloat(p.printing_price || 0);

                        let printingHtml = hasPrinting ? `
                            <div class="mt-2 space-y-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="px-1.5 py-0.5 bg-sky-50 text-sky-600 text-[8px] font-black rounded border border-sky-100 uppercase">${escapeHtml(p.printing_type)}</span>
                                    <span class="px-1.5 py-0.5 bg-emerald-50 text-emerald-600 text-[8px] font-black rounded border border-emerald-100 uppercase">${escapeHtml(p.printing_side)}</span>
                                    ${pPrice > 0 ? `<span class="text-[9px] font-black text-slate-400">₺ ${formatTry(pPrice)}</span>` : ''}
                                </div>
                                ${pText ? `<p class="text-[9px] font-bold text-slate-500 italic leading-tight">"${pText}"</p>` : ''}
                                ${pLogo ? `<a href="../${pLogo}" target="_blank" class="inline-flex items-center gap-1 text-[9px] font-black text-sky-600 hover:underline uppercase tracking-tighter"><span class="material-symbols-outlined text-[12px]">image</span> Logo Dosyası</a>` : ''}
                            </div>
                        ` : '';

                        prodRows += `
                        <tr class="border-b border-slate-50 hover:bg-slate-100 cursor-pointer transition-colors" onclick="window.open('${productUrl}', '_blank')" title="Ürünü Sitede Görüntüle">
                            <td class="py-3 pr-4">
                                <div class="flex items-center gap-3">
                                    <img src="../${p.img}" class="w-10 h-10 rounded-lg object-cover border border-slate-200" onerror="this.onerror=null; this.src='../assets/img/no-image.png';">
                                    <div class="min-w-0">
                                        <span class="font-bold text-sm hover:text-primary transition-colors block truncate">${p.title} <span class="material-symbols-outlined notranslate text-[10px] ml-1 opacity-50" translate="no">open_in_new</span></span>
                                        ${printingHtml}
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 text-center font-bold">×${p.quantity || 1}</td>
                            <td class="py-3 pl-4 font-black text-primary">${p.price}</td>
                        </tr>`;
                    });
                }

                const statusBadge = q.status === 'yeni' ? 'bg-amber-50 text-amber-600' : (q.status === 'okundu' ? 'bg-blue-50 text-blue-600' : 'bg-emerald-50 text-emerald-600');
                const statusText = q.status === 'yeni' ? 'YENİ' : (q.status === 'okundu' ? 'OKUNDU' : 'CEVAPLANDI');
                const date = new Date(q.created_at).toLocaleString('tr-TR');

                document.getElementById('quote-detail-content').innerHTML = `
                    <div class="grid grid-cols-2 gap-4 mb-8">
                        <div class="bg-slate-50 rounded-2xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Ad Soyad</p>
                            <p class="font-bold">${q.full_name}</p>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">E-Posta</p>
                            <p class="font-bold">${q.email}</p>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Telefon</p>
                            <p class="font-bold">${q.phone}</p>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Firma</p>
                            <p class="font-bold">${q.company || '-'}</p>
                        </div>
                    </div>
                    <div class="flex items-center justify-between mb-4">
                        <h4 class="text-xs font-black uppercase tracking-widest text-slate-400">Talep Edilen Ürünler</h4>
                        <span class="text-[10px] font-black tracking-widest px-2 py-1 rounded-full ${statusBadge}">${statusText}</span>
                    </div>
                    <table class="w-full mb-6">
                        <thead>
                            <tr class="border-b border-slate-100">
                                <th class="text-left text-[10px] font-black uppercase text-slate-400 pb-2">Ürün</th>
                                <th class="text-center text-[10px] font-black uppercase text-slate-400 pb-2">Adet</th>
                                <th class="text-left text-[10px] font-black uppercase text-slate-400 pb-2">Fiyat</th>
                            </tr>
                        </thead>
                        <tbody>${prodRows}</tbody>
                    </table>
                    ${q.note ? `<div class="bg-amber-50 border border-amber-200 rounded-2xl p-4 mb-4"><p class="text-[10px] font-black text-amber-600 uppercase tracking-widest mb-1">Müşteri Notu</p><p class="text-sm text-amber-800">${q.note}</p></div>` : ''}
                    <p class="text-[10px] text-slate-400 text-right">Gönderilme: ${date}</p>
                `;
                document.getElementById('quote-detail-modal').classList.remove('hidden');
            }
            </script>
        <?php endif; ?>

        <?php if($page == 'orders'): ?>
            <div class="flex items-center justify-between mb-6">
                <h3 class="font-black text-xl">Sipariş Yönetimi</h3>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-bold text-slate-400"><?= $total_orders ?> toplam sipariş</span>
                </div>
            </div>

            <?php
            if(isset($_GET['delete_order'])) {
                $did = intval($_GET['delete_order']);
                if (isset($_GET['csrf_token']) && verify_csrf_token($_GET['csrf_token'])) {
                    $stmt_do = $conn->prepare("DELETE FROM orders WHERE id = ?");
                    $stmt_do->bind_param("i", $did);
                    $stmt_do->execute();
                    echo "<script>window.location.href='?page=orders&status=deleted';</script>";
                } else {
                    die("Güvenlik hatası: Geçersiz CSRF token.");
                }
            }
            ?>

            <div class="bg-white rounded-[2rem] border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left table-auto">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Sipariş No</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Müşteri</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Tutar</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 hidden md:table-cell">Tarih</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Durum</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $orders = $conn->query("SELECT * FROM orders ORDER BY created_at DESC");
                        if($orders->num_rows == 0): ?>
                        <tr><td colspan="6" class="px-6 py-12 text-center text-slate-400">Henüz sipariş yok.</td></tr>
                        <?php else: ?>
                        <?php while($o = $orders->fetch_assoc()): 
                            $badge_class = 'bg-slate-100 text-slate-600';
                            if($o['status'] == 'beklemede') $badge_class = 'bg-amber-50 text-amber-600 border-amber-200';
                            if($o['status'] == 'onaylandi') $badge_class = 'bg-blue-50 text-blue-600 border-blue-200';
                            if($o['status'] == 'kargolandi') $badge_class = 'bg-purple-50 text-purple-600 border-purple-200';
                            if($o['status'] == 'tamamlandi') $badge_class = 'bg-emerald-50 text-emerald-600 border-emerald-200';
                            $is_usd_order = ($o['currency'] == 'USD');
                            $order_total_tl = $is_usd_order ? ((float)$o['total_amount'] * $usd_rate) : (float)$o['total_amount'];
                        ?>
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4 font-black">#<?= str_pad($o['id'], 5, '0', STR_PAD_LEFT) ?></td>
                            <td class="px-6 py-4">
                                <p class="font-bold text-sm text-slate-700 leading-tight"><?= htmlspecialchars($o['full_name']) ?></p>
                                <p class="text-[10px] text-slate-400 mt-0.5"><?= htmlspecialchars($o['email']) ?></p>
                            </td>
                            <td class="px-6 py-4 font-black text-primary whitespace-nowrap">
                                ₺ <?= number_format($order_total_tl, 2, ',', '.') ?>
                                <?php if($is_usd_order): ?>
                                <p class="text-[10px] font-bold text-slate-400 mt-0.5">$ <?= number_format((float)$o['total_amount'], 2, ',', '.') ?></p>
                                <?php endif; ?>
                            </td>
                            <td class="px-6 py-4 text-xs text-slate-500 hidden md:table-cell whitespace-nowrap"><?= date('d.m.Y H:i', strtotime($o['created_at'])) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap">
                                <select onchange="updateOrderStatus(<?= $o['id'] ?>, this.value, this)" class="text-[10px] font-black tracking-widest px-2 py-1 rounded-full border <?= $badge_class ?> outline-none cursor-pointer hover:border-primary transition-colors">
                                    <option value="beklemede" <?= $o['status']=='beklemede'?'selected':'' ?>>SİPARİŞ ALINDI</option>
                                    <option value="onaylandi" <?= $o['status']=='onaylandi'?'selected':'' ?>>ONAYLANDI</option>
                                    <option value="kargolandi" <?= $o['status']=='kargolandi'?'selected':'' ?>>KARGOLANDI</option>
                                    <option value="tamamlandi" <?= $o['status']=='tamamlandi'?'selected':'' ?>>TAMAMLANDI</option>
                                </select>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button onclick='showOrderDetail(<?= json_encode($o, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)' class="action-btn action-btn-view" title="Detay">
                                        <span class="material-symbols-outlined notranslate" translate="no">visibility</span>
                                    </button>
                                    <a href="order_form.php?id=<?= $o['id'] ?>" class="action-btn action-btn-edit" title="Siparişi Düzenle">
                                        <span class="material-symbols-outlined notranslate" translate="no">edit</span>
                                    </a>
                                    <a href="javascript:void(0)" onclick="showConfirm('?page=orders&delete_order=<?= $o['id'] ?>&csrf_token=<?= get_csrf_token() ?>', 'Siparişi Sil?', 'Bu sipariş kalıcı olarak silinecektir.')" class="action-btn action-btn-delete" title="Sil">
                                        <span class="material-symbols-outlined notranslate" translate="no">delete</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Order Detail Modal -->
            <div id="order-detail-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-6 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
                <div class="bg-white rounded-[2.5rem] w-full max-w-2xl shadow-2xl relative my-auto">
                    <div class="p-8 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-xl font-black" id="modal-order-title">Sipariş Detayı</h3>
                        <button onclick="document.getElementById('order-detail-modal').classList.add('hidden')" class="w-10 h-10 rounded-full hover:bg-slate-50 flex items-center justify-center text-slate-400 transition-colors"><span class="material-symbols-outlined notranslate" translate="no">close</span></button>
                    </div>
                    <div class="p-8" id="order-detail-content"></div>
                </div>
            </div>

            <script>
            function updateOrderStatus(oid, status, select) {
                const originalValue = select.getAttribute('data-original') || originalStatus(status);
                select.style.opacity = '0.5';
                select.disabled = true;

                const ordCsrf = '<?= get_csrf_token() ?>';
                fetch(`crud.php?action=update_order_status&oid=${oid}&status=${status}&csrf_token=${ordCsrf}`)
                    .then(res => res.json())
                    .then(data => {
                        if(data.success) {
                            // Basit bir sayfa yenileme yerine görsel geri bildirim daha iyi ama
                            // şu an badge sınıfları PHP ile hesaplanıyor. En temiz yol sessizce 
                            // ama hızlıca sayfayı yenilemek veya görseli değiştirmek.
                            window.location.reload(); 
                        } else {
                            alert('Güncelleme başarısız oldu.');
                            select.value = originalValue;
                        }
                    })
                    .catch(err => {
                        console.error(err);
                        select.disabled = false;
                        select.style.opacity = '1';
                    });
            }

            function originalStatus(s) { return s; }

            const usdRateAdmin = <?= json_encode((float)$usd_rate) ?>;

            function formatTry(value) {
                return new Intl.NumberFormat('tr-TR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(value || 0);
            }

            function escapeHtml(str) {
                return String(str ?? '')
                    .replaceAll('&', '&amp;')
                    .replaceAll('<', '&lt;')
                    .replaceAll('>', '&gt;')
                    .replaceAll('"', '&quot;')
                    .replaceAll("'", '&#39;');
            }

            function getStatusText(status) {
                const map = {
                    beklemede: 'Sipariş Alındı',
                    onaylandi: 'Onaylandı',
                    kargolandi: 'Kargoda',
                    tamamlandi: 'Tamamlandı'
                };
                return map[status] || status;
            }

            function showOrderDetail(o) {
                document.getElementById('modal-order-title').innerText = 'Sipariş Detayı';
                const content = document.getElementById('order-detail-content');
                if (!content || !o) return;

                const products = typeof o.products === 'string' ? JSON.parse(o.products) : o.products;
                const totalAmount = parseFloat(o.total_amount || 0);
                const isUsd = o.currency === 'USD';
                const totalTl = isUsd ? (totalAmount * usdRateAdmin) : totalAmount;
                const orderDate = o.created_at ? new Date(o.created_at).toLocaleDateString('tr-TR') : '-';
                const statusText = getStatusText(o.status);

                let productCards = '';
                if(products && products.length) {
                    products.forEach(p => {
                        const name = escapeHtml(p.name || 'Ürün');
                        const qty = parseInt(p.quantity || 1, 10);
                        const price = escapeHtml(p.price || '-');
                        const img = escapeHtml(p.img || '');
                        const sku = escapeHtml(p.sku || '');

                        // Baskı Bilgileri
                        const hasPrinting = p.printing_type && p.printing_type !== 'none';
                        const pText = escapeHtml(p.printing_text || '');
                        const pLogo = p.printing_logo || '';
                        
                        const printingHtml = hasPrinting ? `
                            <div class="mt-3 pt-3 border-t border-slate-100 space-y-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <div class="flex items-center gap-1.5 px-2 py-1 bg-sky-50 text-sky-600 text-[9px] font-black rounded-lg border border-sky-100 uppercase tracking-tighter">
                                        <span class="material-symbols-outlined text-[12px] notranslate" translate="no">print</span>
                                        ${escapeHtml(p.printing_type)}
                                    </div>
                                    <div class="flex items-center gap-1.5 px-2 py-1 bg-emerald-50 text-emerald-600 text-[9px] font-black rounded-lg border border-emerald-100 uppercase tracking-tighter">
                                        <span class="material-symbols-outlined text-[12px] notranslate" translate="no">aspect_ratio</span>
                                        ${escapeHtml(p.printing_side)}
                                    </div>
                                    <div class="ml-auto flex items-center gap-1 text-[10px] font-black text-slate-400">
                                        <span class="material-symbols-outlined text-[12px] notranslate" translate="no">payments</span>
                                        ₺ ${formatTry(p.printing_price)}
                                    </div>
                                </div>
                                ${pText ? `
                                    <div class="flex items-start gap-2 bg-slate-100/50 p-2 rounded-xl border border-slate-200/50">
                                        <span class="material-symbols-outlined text-[14px] text-slate-400 mt-0.5">format_quote</span>
                                        <p class="text-[10px] font-bold text-slate-600 italic">"${pText}"</p>
                                    </div>
                                ` : ''}
                                ${pLogo ? `
                                    <div class="flex items-center gap-3 bg-white p-2 rounded-xl border border-slate-200 shadow-sm">
                                        <div class="w-8 h-8 rounded-lg bg-slate-50 flex items-center justify-center shrink-0 border border-slate-100">
                                            <span class="material-symbols-outlined text-sm text-slate-400">image</span>
                                        </div>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-[9px] font-black uppercase text-slate-400 leading-tight">Yüklenen Logo</p>
                                            <a href="../${pLogo}" target="_blank" class="text-[10px] font-bold text-sky-600 hover:underline truncate block">Dosyayı Görüntüle</a>
                                        </div>
                                        <a href="../${pLogo}" target="_blank" class="w-8 h-8 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center hover:bg-sky-100 transition-colors">
                                            <span class="material-symbols-outlined text-sm">open_in_new</span>
                                        </a>
                                    </div>
                                ` : ''}
                            </div>
                        ` : '';

                        productCards += `
                            <div class="flex flex-col gap-1 p-3.5 rounded-2xl border border-slate-100 bg-slate-50/50">
                                <div class="flex items-center justify-between gap-4">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <img src="../${img}" class="w-12 h-12 rounded-xl object-cover border border-slate-200 bg-white" alt="${name}">
                                        <div class="min-w-0">
                                            <p class="text-sm font-black text-slate-800 truncate leading-tight mb-0.5">${name}</p>
                                            <div class="flex items-center gap-2">
                                                <p class="text-[10px] font-bold text-slate-400 bg-white px-2 py-0.5 rounded-full border border-slate-100">${qty} Adet</p>
                                                ${sku ? `<p class="text-[9px] font-bold text-slate-400">SKU: ${sku}</p>` : ''}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-xs font-black text-primary whitespace-nowrap">${price}</span>
                                    </div>
                                </div>
                                ${printingHtml}
                            </div>
                        `;
                    });
                }

                const billingHTML = o.billing_type === 'corporate' 
                    ? `<div class="bg-blue-50/50 rounded-2xl p-4 border border-blue-100">
                        <p class="text-[9px] font-black text-blue-400 uppercase tracking-widest mb-1.5">Kurumsal Fatura</p>
                        <p class="font-black text-sm text-slate-800 leading-tight">${escapeHtml(o.company_name)}</p>
                        <p class="text-[11px] font-bold text-slate-500 mt-1">${escapeHtml(o.tax_office)} / ${escapeHtml(o.tax_no)}</p>
                      </div>`
                    : `<div class="bg-slate-50 rounded-2xl p-4 border border-slate-100">
                        <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Bireysel Fatura</p>
                        <p class="font-black text-sm text-slate-800">${escapeHtml(o.full_name)}</p>
                      </div>`;

                const kargoFirmaMap = { 'aras': 'Aras Kargo', 'yurtici': 'Yurtiçi Kargo', 'mng': 'MNG Kargo' };
                const kargoUcretMap = { 'prepaid': 'Gönderici Ödemeli', 'counter_paid': 'Alıcı (Karşı) Ödemeli' };

                content.innerHTML = `
                    <div class="space-y-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-4 flex items-center gap-4">
                                <div class="w-11 h-11 rounded-xl bg-white flex items-center justify-center text-slate-400 shrink-0 shadow-sm border border-slate-100">
                                    <span class="material-symbols-outlined text-xl notranslate" translate="no">tag</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 leading-none mb-1.5">Sipariş No</p>
                                    <p class="text-sm font-black text-slate-800 leading-none truncate">${escapeHtml(o.order_number)}</p>
                                </div>
                            </div>
                            <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-4 flex items-center gap-4">
                                <div class="w-11 h-11 rounded-xl bg-white flex items-center justify-center text-slate-400 shrink-0 shadow-sm border border-slate-100">
                                    <span class="material-symbols-outlined text-xl notranslate" translate="no">event_note</span>
                                </div>
                                <div class="min-w-0">
                                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-400 leading-none mb-1.5">Durum / Tarih</p>
                                    <p class="text-sm font-black text-slate-800 leading-none truncate">${escapeHtml(statusText)} • ${escapeHtml(orderDate)}</p>
                                </div>
                            </div>
                        </div>

                        <div class="rounded-3xl border border-primary/10 bg-primary/[0.03] p-5 md:p-6 space-y-4">
                            <div class="flex items-center justify-between">
                                <div class="space-y-1">
                                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Net Ödenen Tutar</p>
                                    <p class="text-2xl font-black text-primary leading-none">₺ ${formatTry(totalTl)}</p>
                                </div>
                                <div class="w-12 h-12 rounded-2xl bg-primary text-white flex items-center justify-center shadow-lg shadow-primary/20 shrink-0">
                                    <span class="material-symbols-outlined notranslate" translate="no">wallet</span>
                                </div>
                            </div>
                            
                            ${isUsd ? `
                            <div class="pt-4 border-t border-primary/5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Orijinal:</span>
                                    <span class="text-sm font-black text-slate-700">$ ${formatTry(totalAmount)}</span>
                                </div>
                                <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-white rounded-xl border border-slate-100 shadow-sm self-start sm:self-auto">
                                    <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest leading-none">Kur:</span>
                                    <span class="text-[10px] font-black text-primary leading-none">1 USD = ₺ ${formatTry(usdRateAdmin)}</span>
                                </div>
                            </div>
                            ` : ''}
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                             <div class="bg-slate-50/50 rounded-2xl p-4 border border-slate-100">
                                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2">Teslimat & İletişim</p>
                                <p class="font-black text-sm text-slate-800">${escapeHtml(o.full_name)}</p>
                                <p class="text-[11px] font-bold text-slate-500 mt-1">${escapeHtml(o.phone)}</p>
                                <p class="text-xs text-slate-600 mt-2 leading-relaxed italic">${escapeHtml(o.address)}</p>
                            </div>
                            <div class="space-y-4">
                                ${billingHTML}
                                <div class="bg-amber-50/50 rounded-2xl p-4 border border-amber-100">
                                    <p class="text-[9px] font-black text-amber-600 uppercase tracking-widest mb-1.5">Lojistik</p>
                                    <div class="flex items-center gap-2">
                                        <span class="text-[11px] font-black text-amber-900">${kargoFirmaMap[o.kargo_firma] || 'Belirlenmedi'}</span>
                                        <span class="text-[9px] font-bold text-amber-600 border border-amber-200 px-1.5 py-0.5 rounded-md">${kargoUcretMap[o.kargo_ucret_tipi] || '-'}</span>
                                    </div>
                                    ${o.kargo_takip_no ? `<p class="text-[10px] font-bold text-slate-500 mt-1.5">Takip: ${escapeHtml(o.kargo_takip_no)}</p>` : ''}
                                </div>
                            </div>
                        </div>

                        <div>
                            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-3">Sipariş Ürünleri</p>
                            <div class="space-y-2">${productCards || '<p class="text-sm text-slate-400 font-bold">Ürün bilgisi bulunamadı.</p>'}</div>
                        </div>

                        ${o.note ? `<div class="rounded-2xl border border-amber-200 bg-amber-100/50 p-4"><p class="text-[9px] font-black uppercase tracking-widest text-amber-700 mb-1">Müşteri Notu</p><p class="text-sm font-bold text-amber-900">${escapeHtml(o.note)}</p></div>` : ''}
                    </div>
                `;
                document.getElementById('order-detail-modal').classList.remove('hidden');
            }
            </script>
        <?php endif; ?>

        <?php if($page == 'users'): ?>
            <div class="flex items-center justify-between mb-6">
                <h3 class="font-black text-xl">Müşteri Listesi</h3>
                <div class="flex items-center gap-3">
                    <span class="text-[10px] font-black uppercase text-slate-400 bg-slate-100 px-3 py-1 rounded-full border border-slate-200"><?= $total_users ?> Toplam</span>
                </div>
            </div>

            <div class="bg-white rounded-[2rem] border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left table-auto">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Müşteri</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 hidden sm:table-cell">İletişim</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 text-center">Durum</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $users_list = $conn->query("SELECT * FROM users ORDER BY created_at DESC");
                        if($users_list->num_rows == 0): ?>
                        <tr><td colspan="4" class="px-6 py-12 text-center text-slate-400">Henüz kayıtlı müşteri yok.</td></tr>
                        <?php else: ?>
                        <?php while($u = $users_list->fetch_assoc()): 
                            $v_bg = $u['is_verified'] ? 'bg-emerald-50 text-emerald-600 border-emerald-100' : 'bg-amber-50 text-amber-600 border-amber-100';
                            $v_text = $u['is_verified'] ? 'ONAYLI' : 'BEKLEYEN';
                        ?>
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="px-6 py-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 font-black">
                                        <?= mb_substr($u['name'] ?? '', 0, 1) ?>
                                    </div>
                                    <div>
                                        <p class="font-bold text-sm text-slate-700"><?= htmlspecialchars($u['name'] ?? '') ?></p>
                                        <p class="text-[10px] text-slate-400">Kayıt: <?= date('d.m.Y H:i', strtotime($u['created_at'])) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-4 hidden sm:table-cell">
                                <p class="text-xs text-slate-600 font-medium"><?= htmlspecialchars($u['email'] ?? '') ?></p>
                                <p class="text-[10px] text-slate-400 font-mono"><?= htmlspecialchars($u['phone'] ?? '') ?: '-' ?></p>
                            </td>
                            <td class="px-6 py-4 text-center">
                                <div class="flex flex-col items-center gap-1.5">
                                    <span id="v-badge-<?= $u['id'] ?>" class="text-[9px] font-black tracking-widest px-2.5 py-0.5 rounded-full border <?= $v_bg ?> transition-all duration-300"><?= $v_text ?></span>
                                    <button onclick="toggleUserVerify(<?= $u['id'] ?>, this)" class="group p-1 transition-all hover:scale-105 inline-flex items-center justify-center" title="Durumu Değiştir">
                                        <div class="status-toggle <?= $u['is_verified'] ? 'active' : '' ?>"></div>
                                    </button>
                                </div>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="user_form.php?id=<?= $u['id'] ?>" class="action-btn action-btn-edit" title="Profili Düzenle">
                                        <span class="material-symbols-outlined notranslate" translate="no">edit</span>
                                    </a>
                                    <a href="javascript:void(0)" onclick="showConfirm('crud.php?action=delete_user&id=<?= $u['id'] ?>&csrf_token=<?= get_csrf_token() ?>', 'Kullanıcıyı Sil?', 'Bu müşteri hesabı kalıcı olarak silinecektir.')" class="action-btn action-btn-delete" title="Sil">
                                        <span class="material-symbols-outlined notranslate" translate="no">delete</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if($page == 'messages'): ?>
            <div class="flex items-center justify-between mb-6">
                <h3 class="font-black text-xl">Gelen Mesajlar</h3>
                <div class="flex items-center gap-3">
                    <span class="text-[10px] font-black uppercase text-slate-400 bg-slate-100 px-3 py-1 rounded-full border border-slate-200"><?= $total_messages ?> Toplam</span>
                    <?php if($new_messages > 0): ?>
                    <span class="text-[10px] font-black uppercase text-primary bg-primary/5 px-3 py-1 rounded-full border border-primary/20"><?= $new_messages ?> Yeni</span>
                    <?php endif; ?>
                </div>
            </div>

            <div class="bg-white rounded-[2rem] border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left table-auto">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Kimden / Firma</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Konu</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 hidden sm:table-cell text-center">İletişim</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 text-center">Durum</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Sütunların varlığından emin ol (Hata almamak için sessizce ekle)
                        $conn->query("ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS company VARCHAR(255) NULL AFTER name");
                        $conn->query("ALTER TABLE contact_messages ADD COLUMN IF NOT EXISTS phone VARCHAR(50) NULL AFTER company");

                        $msg_list = $conn->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
                        if($msg_list->num_rows == 0): ?>
                        <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400">Henüz gelen mesaj yok.</td></tr>
                        <?php else: ?>
                        <?php while($m = $msg_list->fetch_assoc()): 
                            $is_new = ($m['status'] == 'new');
                            $row_class = $is_new ? 'bg-primary/[0.02]' : '';
                            $status_bg = $is_new ? 'bg-primary text-white' : 'bg-slate-100 text-slate-400';
                            $status_text = $is_new ? 'YENİ' : 'OKUNDU';
                        ?>
                        <tr id="msg-row-<?= $m['id'] ?>" class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors <?= $row_class ?>">
                            <td class="px-6 py-4">
                                <div>
                                    <p class="font-bold text-sm text-slate-700 leading-tight"><?= htmlspecialchars($m['name'] ?? '') ?></p>
                                    <?php if(!empty($m['company'])): ?>
                                    <p class="text-[10px] text-slate-400 font-bold mt-0.5"><?= htmlspecialchars($m['company']) ?></p>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="px-6 py-4">
                                <p class="text-xs font-bold text-slate-600 truncate max-w-[150px] md:max-w-[200px]"><?= htmlspecialchars($m['subject'] ?? '') ?></p>
                            </td>
                            <td class="px-6 py-4 text-center hidden sm:table-cell">
                                <p class="text-xs font-bold text-slate-700"><?= htmlspecialchars($m['phone'] ?: '-') ?></p>
                                <p class="text-[10px] text-slate-400 mt-0.5"><?= htmlspecialchars($m['email'] ?? '') ?></p>
                            </td>
                            <td class="px-6 py-4 text-center whitespace-nowrap">
                                <span class="msg-badge text-[9px] font-black tracking-widest px-2 py-1 rounded-md <?= $status_bg ?>"><?= $status_text ?></span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <div class="flex items-center justify-end gap-1">
                                    <button onclick='showMessageDetail(<?= json_encode($m, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>)' class="action-btn action-btn-view" title="Mesajı Oku">
                                        <span class="material-symbols-outlined notranslate" translate="no">visibility</span>
                                    </button>
                                    <a href="javascript:void(0)" onclick="showConfirm('crud.php?action=delete_message&id=<?= $m['id'] ?>&csrf_token=<?= get_csrf_token() ?>', 'Mesajı Sil?', 'Bu mesaj kalıcı olarak silinecektir.')" class="action-btn action-btn-delete" title="Sil">
                                        <span class="material-symbols-outlined notranslate" translate="no">delete</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Message Detail Modal -->
            <div id="message-detail-modal" class="hidden fixed inset-0 z-[100] flex items-center justify-center p-6 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
                <div class="bg-white rounded-[2.5rem] w-full max-w-xl shadow-2xl relative my-auto">
                    <div class="p-8 border-b border-slate-100 flex items-center justify-between">
                        <h3 class="text-xl font-black">Mesaj Detayı</h3>
                        <button onclick="closeMessageModal()" class="w-10 h-10 rounded-full hover:bg-slate-50 flex items-center justify-center text-slate-400 transition-colors"><span class="material-symbols-outlined notranslate" translate="no">close</span></button>
                    </div>
                    <div class="p-8" id="message-detail-content"></div>
                </div>
            </div>

            <script>
            function showMessageDetail(m) {
                document.getElementById('message-detail-content').innerHTML = `
                    <div class="grid grid-cols-2 gap-4 mb-6">
                        <div class="bg-slate-50 rounded-2xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Ad Soyad</p>
                            <p class="font-bold text-sm">${m.name}</p>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Firma</p>
                            <p class="font-bold text-sm">${m.company || '-'}</p>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Telefon</p>
                            <p class="font-bold text-sm">${m.phone || '-'}</p>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">E-Posta</p>
                            <p class="font-bold text-sm">${m.email}</p>
                        </div>
                        <div class="bg-slate-50 rounded-2xl p-4 col-span-2">
                            <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Konu</p>
                            <p class="font-bold text-sm">${m.subject}</p>
                        </div>
                    </div>
                    <div class="bg-slate-900 text-slate-200 rounded-3xl p-6 mb-2">
                        <p class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-3 border-b border-white/10 pb-2">Mesaj İçeriği</p>
                        <p class="text-sm leading-relaxed">${m.message.replace(/\\n/g, '<br>')}</p>
                    </div>
                `;
                document.getElementById('message-detail-modal').classList.remove('hidden');
                
                // Status'ü okundu yap
                if(m.status === 'new') {
                    const msgCsrf = '<?= get_csrf_token() ?>';
                    fetch(`crud.php?action=mark_message_read&id=${m.id}&csrf_token=${msgCsrf}`, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(res => res.json())
                    .then(data => {
                        if (data.status === 'success') {
                            const row = document.getElementById('msg-row-' + m.id);
                            if (row) {
                                row.classList.remove('bg-primary/[0.02]');
                                const badge = row.querySelector('.msg-badge');
                                if (badge) {
                                    badge.className = 'msg-badge text-[9px] font-black tracking-widest px-2 py-1 rounded-md bg-slate-100 text-slate-400';
                                    badge.innerText = 'OKUNDU';
                                }
                            }
                            m.status = 'read'; // set to prevent double fetch
                            
                            // Optional: adjust the red badge in the header if needed
                            const badgeMain = document.querySelector('a[href="messages"] span.bg-red-500');
                            if (badgeMain) {
                                let c = parseInt(badgeMain.innerText);
                                if (!isNaN(c) && c > 1) badgeMain.innerText = c - 1;
                                else badgeMain.remove();
                            }
                        }
                    }).catch(err => console.error(err));
                }
            }
            function closeMessageModal() {
                document.getElementById('message-detail-modal').classList.add('hidden');
            }
            </script>
        <?php endif; ?>

        <?php if($page == 'newsletter'): ?>
            <div class="flex items-center justify-between mb-6">
                <h3 class="font-black text-xl">Bülten Kayıtları</h3>
                <div class="flex items-center gap-3">
                    <span class="text-[10px] font-black uppercase text-slate-400 bg-slate-100 px-3 py-1 rounded-full border border-slate-200"><?= $total_newsletter ?> Toplam Abone</span>
                </div>
            </div>

            <div class="bg-white rounded-[2rem] border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-8 py-4 text-xs font-black uppercase text-slate-400"># ID</th>
                            <th class="px-8 py-4 text-xs font-black uppercase text-slate-400">E-Posta Adresi</th>
                            <th class="px-8 py-4 text-xs font-black uppercase text-slate-400 text-center">Tarih</th>
                            <th class="px-8 py-4 text-xs font-black uppercase text-slate-400 text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        // Tabloyu oluştur
                        $conn->query("CREATE TABLE IF NOT EXISTS newsletter_emails (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            email VARCHAR(255) NOT NULL UNIQUE,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

                        $subs = $conn->query("SELECT * FROM newsletter_emails ORDER BY created_at DESC");
                        if(!$subs || $subs->num_rows == 0): ?>
                        <tr><td colspan="4" class="px-8 py-12 text-center text-slate-400">Henüz kayıtlı abone yok.</td></tr>
                        <?php else: ?>
                        <?php while($s = $subs->fetch_assoc()): ?>
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="px-8 py-4 text-xs font-black text-slate-300">#<?= $s['id'] ?></td>
                            <td class="px-8 py-4">
                                <span class="font-bold text-slate-700 underline decoration-primary/20 hover:text-primary transition-colors cursor-pointer"><?= htmlspecialchars($s['email']) ?></span>
                            </td>
                            <td class="px-8 py-4 text-center">
                                <p class="text-[10px] text-slate-500 whitespace-nowrap"><?= date('d.m.Y H:i', strtotime($s['created_at'])) ?></p>
                            </td>
                            <td class="px-8 py-4 text-right">
                                <a href="javascript:void(0)" onclick="showConfirm('crud.php?action=delete_subscriber&id=<?= $s['id'] ?>&csrf_token=<?= get_csrf_token() ?>', 'Aboneyi Sil?', 'Bu e-posta adresi bülten listesinden kalıcı olarak silinecektir.')" class="action-btn action-btn-delete" title="Sil">
                                    <span class="material-symbols-outlined notranslate" translate="no">delete</span>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        
        <?php if($page == 'logs'): ?>
            <div class="flex items-center justify-between mb-6">
                <h3 class="font-black text-xl">Sistem Aktivite Logları</h3>
                <div class="flex items-center gap-3">
                    <span class="text-[10px] font-black uppercase text-slate-400 bg-slate-100 px-3 py-1 rounded-full border border-slate-200">Son İşlemler</span>
                </div>
            </div>

            <div class="bg-white rounded-[2rem] border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Yönetici</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">İşlem</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">Detaylar</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400">IP Adresi</th>
                            <th class="px-6 py-4 text-xs font-black uppercase text-slate-400 text-right">Tarih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php 
                        $logs = $conn->query("SELECT l.*, a.username as admin_name FROM activity_logs l LEFT JOIN admins a ON l.admin_id = a.id ORDER BY l.id DESC LIMIT 100");
                        if($logs && $logs->num_rows > 0): 
                            while($l = $logs->fetch_assoc()): ?>
                            <tr class="hover:bg-slate-50/50 transition-colors">
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-2">
                                        <div class="w-7 h-7 rounded-lg bg-primary/10 text-primary flex items-center justify-center text-[10px] font-black uppercase">
                                            <?= substr($l['admin_name'] ?? 'S', 0, 1) ?>
                                        </div>
                                        <span class="text-xs font-bold text-slate-700"><?= htmlspecialchars($l['admin_name'] ?? 'Sistem') ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-[10px] font-black uppercase px-2.5 py-1 rounded-md bg-slate-100 text-slate-600 border border-slate-200"><?= htmlspecialchars($l['action']) ?></span>
                                </td>
                                <td class="px-6 py-4">
                                    <p class="text-xs text-slate-500 line-clamp-1 max-w-[300px]" title="<?= htmlspecialchars($l['details']) ?>"><?= htmlspecialchars($l['details']) ?></p>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="text-[10px] font-mono text-slate-400"><?= htmlspecialchars($l['ip_address']) ?></span>
                                </td>
                                <td class="px-6 py-4 text-right">
                                    <p class="text-[10px] font-bold text-slate-400"><?= date('d.m.Y H:i', strtotime($l['created_at'])) ?></p>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr><td colspan="5" class="px-6 py-12 text-center text-slate-400 font-bold">Henüz kaydedilmiş bir aktivite bulunmuyor.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <?php if($page == 'backups'): ?>
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h3 class="font-black text-2xl text-slate-800">Sistem Yedekleri</h3>
                    <p class="text-xs font-bold text-slate-400 mt-1 uppercase tracking-widest">Veritabanı Güvenlik Arşivi</p>
                </div>
                <a href="crud.php?action=create_backup&csrf_token=<?= get_csrf_token() ?>" class="flex items-center gap-3 px-8 py-4 bg-primary text-white rounded-2xl font-black text-xs uppercase tracking-[0.15em] hover:bg-sky-600 transition-all shadow-lg shadow-primary/20">
                    <span class="material-symbols-outlined text-sm">backup</span>
                    YENİ YEDEK OLUŞTUR
                </a>
            </div>

            <div class="bg-white rounded-[2.5rem] border border-slate-200 shadow-sm overflow-hidden">
                <table class="w-full text-left">
                    <thead class="bg-slate-50/50 border-b border-slate-100">
                        <tr>
                            <th class="px-10 py-5 text-[10px] font-black uppercase text-slate-400 tracking-widest">Dosya Adı</th>
                            <th class="px-10 py-5 text-[10px] font-black uppercase text-slate-400 tracking-widest text-center">Boyut</th>
                            <th class="px-10 py-5 text-[10px] font-black uppercase text-slate-400 tracking-widest text-center">Tarih</th>
                            <th class="px-10 py-5 text-[10px] font-black uppercase text-slate-400 tracking-widest text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php 
                        $backup_dir = '../backups/';
                        $files = is_dir($backup_dir) ? array_diff(scandir($backup_dir, SCANDIR_SORT_DESCENDING), array('.', '..')) : [];
                        
                        if(empty($files)): ?>
                        <tr><td colspan="4" class="px-10 py-20 text-center text-slate-400 font-bold uppercase tracking-widest text-xs">Henüz oluşturulmuş bir yedek bulunmuyor.</td></tr>
                        <?php else: ?>
                        <?php foreach($files as $f): 
                            $f_path = $backup_dir . $f;
                            if(!is_file($f_path)) continue;
                            $size = filesize($f_path);
                            $date = filemtime($f_path);
                            ?>
                        <tr class="hover:bg-slate-50/30 transition-colors group">
                            <td class="px-10 py-6">
                                <div class="flex items-center gap-4">
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-400 flex items-center justify-center group-hover:bg-primary/10 group-hover:text-primary transition-colors">
                                        <span class="material-symbols-outlined text-xl">database</span>
                                    </div>
                                    <span class="text-sm font-black text-slate-700"><?= htmlspecialchars($f) ?></span>
                                </div>
                            </td>
                            <td class="px-10 py-6 text-center">
                                <span class="text-[10px] font-black text-slate-500 bg-slate-100 px-3 py-1 rounded-lg border border-slate-200"><?= round($size / 1024 / 1024, 2) ?> MB</span>
                            </td>
                            <td class="px-10 py-6 text-center">
                                <p class="text-xs font-bold text-slate-400"><?= date('d.m.Y H:i', $date) ?></p>
                            </td>
                            <td class="px-10 py-6 text-right">
                                <div class="flex items-center justify-end gap-3">
                                    <a href="<?= $f_path ?>" download class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center hover:bg-emerald-600 hover:text-white transition-all shadow-sm" title="İndir">
                                        <span class="material-symbols-outlined text-sm">download</span>
                                    </a>
                                    <a href="javascript:void(0)" onclick="showConfirm('crud.php?action=delete_backup&file=<?= $f ?>&csrf_token=<?= get_csrf_token() ?>', 'Yedeği Sil?', 'Bu işlem geri alınamaz ve yedek dosyası kalıcı olarak silinir.')" class="w-10 h-10 rounded-xl bg-red-50 text-red-600 flex items-center justify-center hover:bg-red-600 hover:text-white transition-all shadow-sm" title="Sil">
                                        <span class="material-symbols-outlined text-sm">delete</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="mt-8 p-8 bg-amber-50 border border-amber-100 rounded-[2rem]">
                <div class="flex gap-5">
                    <span class="material-symbols-outlined text-amber-600 text-3xl">info</span>
                    <div>
                        <h4 class="font-black text-amber-900 text-sm uppercase tracking-widest mb-2">Güvenlik Notu</h4>
                        <p class="text-xs text-amber-800 leading-relaxed font-medium">Yedekleme işlemi veritabanındaki tüm tabloları kapsar. Kritik güncellemelerden önce mutlaka yedek almanız önerilir. Oluşturulan yedekleri yerel bilgisayarınıza indirip sunucudan silmeniz güvenlik açısından daha sağlıklıdır.</p>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if($page == 'auto_sync'): ?>
            <div class="flex items-center justify-between mb-10">
                <div>
                    <h3 class="font-black text-xl text-slate-800">Otomatik Senkronizasyon</h3>
                    <p class="text-slate-500 font-medium text-xs mt-1">Stok ve fiyat farkı oluşmaması için bu sayfayı açık bırakın.</p>
                </div>
                <div class="flex items-center gap-3">
                    <div id="sync-status-badge" class="px-4 py-2 rounded-full bg-emerald-50 text-emerald-600 text-[10px] font-black uppercase tracking-widest border border-emerald-100 flex items-center gap-2">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        Sistem Aktif
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                
                <!-- Countdown Card -->
                <div class="bg-white rounded-[2.5rem] p-10 border border-slate-200 shadow-sm flex flex-col items-center justify-center relative overflow-hidden group">
                    <div class="absolute top-0 right-0 w-32 h-32 bg-primary/5 rounded-full -mr-16 -mt-16 blur-2xl transition-all group-hover:scale-150"></div>
                    
                    <div class="relative w-48 h-48 mb-8">
                        <svg class="w-full h-full transform -rotate-90">
                            <circle cx="96" cy="96" r="88" stroke="currentColor" stroke-width="6" fill="transparent" class="text-slate-100" />
                            <circle id="progress-circle" cx="96" cy="96" r="88" stroke="currentColor" stroke-width="6" fill="transparent" stroke-dasharray="552.92" stroke-dashoffset="0" class="text-primary countdown-circle transition-all duration-1000 linear" />
                        </svg>
                        <div class="absolute inset-0 flex flex-col items-center justify-center">
                            <span id="timer-text" class="text-5xl font-black text-slate-900 tracking-tighter">05:00</span>
                            <span class="text-[9px] font-black text-slate-400 uppercase tracking-widest mt-1">Sıradaki Güncelleme</span>
                        </div>
                    </div>

                    <button id="sync-now-btn" onclick="triggerSync()" class="group relative flex items-center gap-3 px-10 py-4 rounded-2xl font-black text-white text-sm shadow-xl transition-all duration-300 hover:scale-105 active:scale-95 overflow-hidden" style="background: linear-gradient(135deg, #006492, #0099cc); box-shadow: 0 8px 32px rgba(0, 100, 146, 0.3);">
                        <span class="material-symbols-outlined notranslate text-xl group-hover:rotate-180 transition-transform duration-700" translate="no">sync</span>
                        <span class="tracking-widest uppercase">ŞİMDİ GÜNCELLE</span>
                    </button>
                </div>

                <!-- Info & Logs -->
                <div class="space-y-6">
                    <div class="bg-white rounded-[2rem] p-8 border border-slate-200 shadow-sm">
                        <div class="flex items-center justify-between mb-6">
                            <h3 class="text-[10px] font-black uppercase tracking-widest text-slate-400 flex items-center gap-2">
                                <span class="material-symbols-outlined text-sm">analytics</span>
                                Son İşlem Raporu
                            </h3>
                            <div id="last-sync-time-badge" class="px-3 py-1 bg-sky-50 text-sky-600 rounded-lg text-[9px] font-black uppercase border border-sky-100">
                                <span id="stat-time">Henüz Yapılmadı</span>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div class="p-5 bg-slate-50 rounded-2xl border border-slate-100 group hover:border-primary/20 transition-colors">
                                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Güncellenen</p>
                                <p id="stat-updated" class="text-3xl font-black text-slate-900">-</p>
                            </div>
                            <div class="p-5 bg-slate-50 rounded-2xl border border-slate-100 group hover:border-primary/20 transition-colors">
                                <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-1.5">Yeni Ürün</p>
                                <p id="stat-inserted" class="text-3xl font-black text-slate-900">-</p>
                            </div>
                        </div>
                        
                        <div class="mt-6 flex items-center justify-between p-4 bg-slate-900 rounded-2xl">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-xl bg-white/10 flex items-center justify-center text-white/40">
                                    <span class="material-symbols-outlined text-sm">notifications</span>
                                </div>
                                <div>
                                    <p class="text-[10px] font-black text-white uppercase">Sesli Bildirim</p>
                                    <p class="text-[9px] text-slate-500 font-bold">İşlem bittiğinde uyar.</p>
                                </div>
                            </div>
                            <label class="status-toggle-wrapper">
                                <input type="checkbox" id="sound-toggle" class="hidden">
                                <div class="status-toggle" id="sound-toggle-visual" onclick="this.classList.toggle('active'); document.getElementById('sound-toggle').checked = this.classList.contains('active');"></div>
                            </label>
                        </div>
                    </div>

                    <div class="bg-slate-900 rounded-[2rem] p-8 text-white overflow-hidden relative shadow-2xl">
                        <div class="absolute top-0 right-0 p-6 opacity-5">
                            <span class="material-symbols-outlined text-8xl">terminal</span>
                        </div>
                        <h3 class="text-[10px] font-black uppercase tracking-widest text-slate-500 mb-6 flex items-center gap-2 relative z-10">
                            <span class="w-1.5 h-1.5 rounded-full bg-primary animate-pulse"></span>
                            Canlı İşlem Günlüğü
                        </h3>
                        <div id="sync-logs" class="space-y-3 h-40 overflow-y-auto text-[10px] font-mono scrollbar-thin scrollbar-thumb-white/10 pr-4 relative z-10">
                            <div class="text-slate-500 flex items-center gap-2"><span class="text-primary">●</span> Otomatik sistem başlatıldı...</div>
                            <div class="text-slate-500 flex items-center gap-2"><span class="text-primary">●</span> Bekleme moduna geçildi (5dk)...</div>
                        </div>
                    </div>
                </div>

            </div>

            <script>
                (function() {
                    const SYNC_INTERVAL = 5 * 60; 
                    let timeLeft = SYNC_INTERVAL;
                    let isSyncing = false;

                    function updateSyncTimer() {
                        const timerEl = document.getElementById('timer-text');
                        if (isSyncing || !timerEl) return;

                        const mins = Math.floor(timeLeft / 60);
                        const secs = timeLeft % 60;
                        const timerText = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
                        timerEl.textContent = timerText;

                        const circle = document.getElementById('progress-circle');
                        if(circle) {
                            const circumference = 2 * Math.PI * 88;
                            const offset = circumference - (timeLeft / SYNC_INTERVAL) * circumference;
                            circle.style.strokeDashoffset = offset;
                        }

                        if (timeLeft <= 0) {
                            triggerSync();
                        } else {
                            timeLeft--;
                        }
                    }

                    window.triggerSync = async function() {
                        if (isSyncing) return;
                        isSyncing = true;

                        const btn = document.getElementById('sync-now-btn');
                        const logs = document.getElementById('sync-logs');
                        const statusBadge = document.getElementById('sync-status-badge');

                        if(btn) {
                            btn.disabled = true;
                            btn.innerHTML = '<span class="material-symbols-outlined animate-spin" translate="no">sync</span> GÜNCELLENİYOR...';
                        }
                        
                        if(statusBadge) {
                            statusBadge.classList.remove('bg-emerald-50', 'text-emerald-600', 'border-emerald-100');
                            statusBadge.classList.add('bg-sky-50', 'text-sky-600', 'border-sky-100');
                            statusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-sky-500 animate-ping"></span> Senkronize Ediliyor...';
                        }

                        addSyncLog('Senkronizasyon başlatıldı, XML verileri indiriliyor...');

                        try {
                            const response = await fetch('../actions/sync/xml_sync.php?format=json');
                            const data = await response.json();

                            if (data.status === 'success') {
                                document.getElementById('stat-updated').textContent = data.updated;
                                document.getElementById('stat-inserted').textContent = data.inserted;
                                document.getElementById('stat-time').textContent = data.time;
                                
                                addSyncLog(`Başarılı: ${data.updated} ürün güncellendi, ${data.inserted} yeni ürün eklendi.`, 'text-emerald-400');
                                
                                if (document.getElementById('sound-toggle').checked) {
                                    const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
                                    audio.play();
                                }
                            } else {
                                addSyncLog('Hata: Senkronizasyon tamamlanamadı.', 'text-red-400');
                            }
                        } catch (error) {
                            addSyncLog('Hata: Sunucu bağlantısı kesildi.', 'text-red-400');
                        } finally {
                            isSyncing = false;
                            timeLeft = SYNC_INTERVAL;
                            if(btn) {
                                btn.disabled = false;
                                btn.innerHTML = '<span class="material-symbols-outlined group-hover:rotate-180 transition-transform duration-700" translate="no">sync</span> <span class="tracking-widest uppercase">ŞİMDİ GÜNCELLE</span>';
                            }
                            if(statusBadge) {
                                statusBadge.classList.remove('bg-sky-50', 'text-sky-600', 'border-sky-100');
                                statusBadge.classList.add('bg-emerald-50', 'text-emerald-600', 'border-emerald-100');
                                statusBadge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span> Sistem Aktif';
                            }
                            addSyncLog('Sistem bekleme moduna alındı (5dk).');
                        }
                    };

                    function addSyncLog(msg, colorClass = 'text-slate-500') {
                        const logs = document.getElementById('sync-logs');
                        if(!logs) return;
                        const div = document.createElement('div');
                        div.className = colorClass + ' flex items-center gap-2';
                        div.innerHTML = `<span class="text-primary">●</span> [${new Date().toLocaleTimeString()}] ${msg}`;
                        logs.prepend(div);
                    }

                    // Sadece bu sayfa aktifse çalıştır
                    const syncTimerInterval = setInterval(() => {
                        if(document.getElementById('timer-text')) {
                            updateSyncTimer();
                        }
                    }, 1000);
                })();
            </script>
        <?php endif; ?>

        <?php if($page == 'trase_sync'): 
            $total_res = $conn->query("SELECT COUNT(*) as count FROM products WHERE sku IS NOT NULL AND sku != ''");
            $total_count = $total_res ? $total_res->fetch_assoc()['count'] : 0;
        ?>
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h3 class="font-black text-xl text-slate-800">Baskı & Trase Merkezi</h3>
                    <p class="text-slate-500 font-medium text-xs mt-1 italic">Tedarikçi web sitesinden detaylı baskı tablolarını ve teknik çizimleri (trase) çeker.</p>
                </div>
                <div class="flex items-center gap-3">
                    <div class="px-4 py-2 rounded-2xl bg-white border border-slate-200 shadow-sm flex items-center gap-2">
                        <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Kayıtlı Ürün:</span>
                        <span class="text-sm font-black text-primary"><?= $total_count ?></span>
                    </div>
                </div>
            </div>

            <!-- Warning Box -->
            <div class="mb-8 p-6 bg-amber-50 border border-amber-100 rounded-3xl flex items-start gap-4">
                <div class="w-12 h-12 rounded-2xl bg-amber-100 flex items-center justify-center text-amber-600 shrink-0">
                    <span class="material-symbols-outlined">warning</span>
                </div>
                <div>
                    <h4 class="text-sm font-black text-amber-900">Sistem Kaynak Kullanımı Uyarısı</h4>
                    <p class="text-[11px] font-bold text-amber-700 mt-1 leading-relaxed">
                        Bu işlem tedarikçinin web sitesini taradığı için normal XML senkronizasyonuna göre çok daha fazla sistem kaynağı tüketir. 
                        Admin panelinin yavaşlamaması için işlemler **parçalı (batch)** olarak yürütülür. Lütfen işlem bitene kadar bu sayfayı kapatmayın.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <!-- Control Panel -->
                <div class="lg:col-span-1 space-y-6">
                    <div class="bg-white rounded-[2.5rem] p-8 border border-slate-200 shadow-sm">
                        <h3 class="text-[10px] font-black uppercase tracking-widest text-slate-400 mb-6">Senkron Ayarları</h3>
                        
                        <div class="space-y-4 mb-8">
                            <label class="block">
                                <span class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2 block">İşlem Hızı (Batch Size)</span>
                                <select id="batch-size" class="w-full bg-slate-50 border border-slate-200 rounded-2xl px-4 py-3 text-sm font-bold focus:border-primary outline-none transition-all">
                                    <option value="1">1 Ürün / İstek (En Güvenli)</option>
                                    <option value="3" selected>3 Ürün / İstek (Önerilen)</option>
                                    <option value="5">5 Ürün / İstek (Hızlı)</option>
                                    <option value="10">10 Ürün / İstek (Riskli)</option>
                                </select>
                            </label>

                            <label class="flex items-center gap-3 p-3 rounded-2xl hover:bg-slate-50 transition-colors cursor-pointer border border-transparent hover:border-slate-100">
                                <input type="checkbox" id="skip-existing" class="w-5 h-5 rounded-lg text-primary focus:ring-primary border-slate-300">
                                <div>
                                    <p class="text-xs font-black text-slate-800">Sadece Eksikleri Tamamla</p>
                                    <p class="text-[9px] font-bold text-slate-400">Trase dosyası olmayanları tara.</p>
                                </div>
                            </label>
                        </div>

                        <button id="start-sync-btn" onclick="startTraseSync()" class="w-full group relative flex items-center justify-center gap-3 px-8 py-5 rounded-2xl font-black text-white text-sm shadow-xl transition-all duration-300 hover:scale-[1.02] active:scale-95 overflow-hidden" style="background: linear-gradient(135deg, #006492, #0099cc);">
                            <span class="material-symbols-outlined notranslate text-xl group-hover:rotate-180 transition-transform duration-500" translate="no">rocket_launch</span>
                            <span class="tracking-widest">TARAMAYI BAŞLAT</span>
                        </button>

                        <button id="stop-sync-btn" onclick="stopTraseSync()" class="hidden w-full mt-3 flex items-center justify-center gap-3 px-8 py-5 rounded-2xl font-black text-slate-500 bg-slate-100 hover:bg-red-50 hover:text-red-600 transition-all text-sm">
                            <span class="material-symbols-outlined text-xl">stop_circle</span>
                            <span>DURDUR</span>
                        </button>
                    </div>

                    <div class="bg-slate-900 rounded-[2.5rem] p-8 text-white relative overflow-hidden shadow-2xl">
                        <div class="relative z-10">
                            <p class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-4">Senkron Durumu</p>
                            <div class="flex items-end gap-2 mb-2">
                                <span id="processed-count" class="text-4xl font-black text-white">0</span>
                                <span class="text-slate-500 font-bold mb-1">/ <?= $total_count ?> Ürün</span>
                            </div>
                            <div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden mb-6">
                                <div id="progress-bar" class="w-0 h-full bg-primary transition-all duration-500"></div>
                            </div>
                            <div id="current-sku-box" class="flex items-center gap-3 p-3 bg-white/5 rounded-xl border border-white/10 hidden">
                                <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                                <span id="current-sku" class="text-[10px] font-mono font-bold text-slate-300">İşleniyor...</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Log Panel -->
                <div class="lg:col-span-2 mt-8">
                    <div class="bg-white rounded-[2.5rem] border border-slate-200 shadow-sm overflow-hidden flex flex-col h-full min-h-[500px]">
                        <div class="p-6 border-b border-slate-100 bg-slate-50/50 flex items-center justify-between">
                            <h3 class="text-[10px] font-black uppercase tracking-widest text-slate-400 flex items-center gap-2">
                                <span class="material-symbols-outlined text-sm">list_alt</span>
                                İşlem Kayıtları
                            </h3>
                            <button onclick="clearTraseLogs()" class="text-[10px] font-black text-slate-400 hover:text-primary uppercase tracking-widest transition-colors">Temizle</button>
                        </div>
                        <div id="sync-logs" class="flex-1 p-6 space-y-3 overflow-y-auto max-h-[600px] font-mono text-[10px]">
                            <div class="p-4 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-slate-400 text-center italic">
                                Taramayı başlatmak için sol paneldeki butona tıklayın...
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <script>
                (function() {
                    let isRunning = false;
                    let processedCount = 0;
                    const totalProducts = <?= $total_count ?>;

                    window.startTraseSync = async function() {
                        if (isRunning) return;
                        isRunning = true;

                        const startBtn = document.getElementById('start-sync-btn');
                        const stopBtn = document.getElementById('stop-sync-btn');
                        const skuBox = document.getElementById('current-sku-box');

                        if(startBtn) startBtn.classList.add('hidden');
                        if(stopBtn) stopBtn.classList.remove('hidden');
                        if(skuBox) skuBox.classList.remove('hidden');
                        
                        clearTraseLogs();
                        addTraseLog('Sistem hazırlıkları yapılıyor...', 'info');
                        addTraseLog('Tedarikçi bağlantısı kontrol ediliyor...', 'info');

                        processedCount = 0;
                        updateTraseProgress();
                        runTraseBatch();
                    }

                    window.stopTraseSync = function() {
                        isRunning = false;
                        const startBtn = document.getElementById('start-sync-btn');
                        const stopBtn = document.getElementById('stop-sync-btn');
                        const skuBox = document.getElementById('current-sku-box');

                        if(startBtn) startBtn.classList.remove('hidden');
                        if(stopBtn) stopBtn.classList.add('hidden');
                        if(skuBox) skuBox.classList.add('hidden');
                        addTraseLog('İşlem kullanıcı tarafından durduruldu.', 'warning');
                    }

                    async function runTraseBatch() {
                        if (!isRunning) return;

                        const batchSize = document.getElementById('batch-size').value;
                        const skipExisting = document.getElementById('skip-existing').checked;

                        try {
                            const response = await fetch(`ajax_sync_trases.php?limit=${batchSize}&skip=${skipExisting}&offset=${processedCount}`);
                            const data = await response.json();

                            if (data.results && data.results.length > 0) {
                                data.results.forEach(res => {
                                    processedCount++;
                                    addTraseLog(`${res.sku} - ${res.status}: ${res.message}`, res.success ? 'success' : 'error');
                                    const skuEl = document.getElementById('current-sku');
                                    if(skuEl) skuEl.textContent = res.sku;
                                });

                                updateTraseProgress();

                                if (processedCount < totalProducts && isRunning) {
                                    setTimeout(runTraseBatch, 500);
                                } else {
                                    finishTraseSync();
                                }
                            } else {
                                addTraseLog('İşlenecek ürün kalmadı veya bir hata oluştu.', 'warning');
                                finishTraseSync();
                            }

                        } catch (error) {
                            addTraseLog('Kritik Hata: Sunucu cevabı alınamadı.', 'error');
                            stopTraseSync();
                        }
                    }

                    function finishTraseSync() {
                        isRunning = false;
                        addTraseLog('Senkronizasyon tamamlandı!', 'success');
                        const startBtn = document.getElementById('start-sync-btn');
                        const stopBtn = document.getElementById('stop-sync-btn');
                        const skuBox = document.getElementById('current-sku-box');

                        if(startBtn) startBtn.classList.remove('hidden');
                        if(stopBtn) stopBtn.classList.add('hidden');
                        if(skuBox) skuBox.classList.add('hidden');
                    }

                    function updateTraseProgress() {
                        const percent = (processedCount / totalProducts) * 100;
                        const bar = document.getElementById('progress-bar');
                        const count = document.getElementById('processed-count');
                        if(bar) bar.style.width = percent + '%';
                        if(count) count.textContent = processedCount;
                    }

                    function addTraseLog(msg, type = 'default') {
                        const logs = document.getElementById('sync-logs');
                        if(!logs) return;
                        const div = document.createElement('div');
                        
                        let colorClass = 'text-slate-500';
                        let icon = 'chevron_right';
                        
                        if (type === 'success') { colorClass = 'text-emerald-600 bg-emerald-50 p-2 rounded-lg border border-emerald-100'; icon = 'check_circle'; }
                        if (type === 'error') { colorClass = 'text-red-600 bg-red-50 p-2 rounded-lg border border-red-100'; icon = 'error'; }
                        if (type === 'warning') { colorClass = 'text-amber-600 bg-amber-50 p-2 rounded-lg border border-amber-100'; icon = 'warning'; }
                        if (type === 'info') { colorClass = 'text-sky-600 font-bold'; }

                        div.className = `flex items-start gap-2 ${colorClass}`;
                        div.innerHTML = `<span class="material-symbols-outlined text-[14px] mt-0.5">${icon}</span> <span>[${new Date().toLocaleTimeString()}] ${msg}</span>`;
                        logs.prepend(div);
                    }

                    window.clearTraseLogs = function() {
                        const logs = document.getElementById('sync-logs');
                        if(logs) logs.innerHTML = '';
                    }
                })();
            </script>
        <?php endif; ?>
        
        <?php if($page == 'admin_users'): ?>
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h3 class="font-black text-xl text-slate-800">Panel Personelleri</h3>
                    <p class="text-xs text-slate-400 font-medium mt-1">Panel erişimi olan personelleri ve bağlı oldukları departmanları yönetin.</p>
                </div>
                <button onclick="document.getElementById('add-admin-modal').classList.remove('hidden')" class="flex items-center gap-2 bg-slate-900 text-white px-6 py-3 rounded-2xl text-xs font-black uppercase tracking-widest hover:bg-slate-800 hover:scale-105 active:scale-95 transition-all shadow-xl shadow-slate-200">
                    <span class="material-symbols-outlined notranslate text-sm" translate="no">person_add</span> Yeni Personel Ekle
                </button>
            </div>

            <div class="bg-white rounded-[2rem] border border-slate-200 overflow-hidden shadow-sm">
                <table class="w-full text-left">
                    <thead class="bg-slate-50 border-b border-slate-100">
                        <tr>
                            <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400">Personel Adı</th>
                            <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400">Bağlı Olduğu Departman</th>
                            <th class="px-8 py-4 text-[10px] font-black uppercase text-slate-400 text-right">İşlemler</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $admins = $conn->query("SELECT a.*, r.name as role_name FROM admins a LEFT JOIN admin_roles r ON a.role_id = r.id ORDER BY a.id ASC");
                        while($row = $admins->fetch_assoc()): ?>
                        <tr class="border-b border-slate-50 hover:bg-slate-50/50 transition-colors">
                            <td class="px-8 py-4">
                                <div class="flex items-center gap-4">
                                    <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center font-black text-xs uppercase">
                                        <?= substr($row['name'], 0, 1) ?>
                                    </div>
                                    <div>
                                        <p class="font-black text-slate-700 text-sm"><?= htmlspecialchars($row['name']) ?></p>
                                        <p class="text-[10px] text-slate-400 font-bold">@<?= htmlspecialchars($row['username']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="px-8 py-4">
                                <span class="px-3 py-1 bg-slate-100 text-slate-600 rounded-lg text-[9px] font-black uppercase tracking-widest border border-slate-200"><?= $row['role_name'] ?: 'Departman Seçilmemiş' ?></span>
                            </td>
                            <td class="px-8 py-4 text-right">
                                <?php if($row['username'] !== $_SESSION['admin_user']): ?>
                                <a href="javascript:void(0)" onclick="showConfirm('crud.php?action=delete_admin&id=<?= $row['id'] ?>&csrf_token=<?= get_csrf_token() ?>', 'Personeli Sil?', 'Bu personelin panele erişimi tamamen kesilecektir.')" class="p-2 text-slate-400 hover:text-red-500 transition-all">
                                    <span class="material-symbols-outlined text-[20px]">person_remove</span>
                                </a>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <!-- Add Admin Modal -->
            <div id="add-admin-modal" class="hidden fixed inset-0 z-[200] flex items-center justify-center p-6 bg-slate-900/60 backdrop-blur-sm">
                <div class="bg-white rounded-[2.5rem] w-full max-w-md shadow-2xl relative p-8">
                    <div class="flex items-center justify-between mb-8">
                        <h3 class="font-black text-xl text-slate-800">Yeni Personel Tanımla</h3>
                        <button onclick="document.getElementById('add-admin-modal').classList.add('hidden')" class="text-slate-400 hover:text-slate-600"><span class="material-symbols-outlined">close</span></button>
                    </div>
                    <form action="crud.php?action=add_admin" method="POST" class="space-y-4">
                        <?= csrf_field() ?>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-2 pl-1">Ad Soyad</label>
                            <input type="text" name="name" required class="w-full px-5 py-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:border-primary font-bold text-sm">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-2 pl-1">Kullanıcı Adı</label>
                            <input type="text" name="username" required class="w-full px-5 py-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:border-primary font-bold text-sm">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-2 pl-1">Şifre</label>
                            <input type="password" name="password" required class="w-full px-5 py-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:border-primary font-bold text-sm">
                        </div>
                        <div>
                            <label class="block text-[10px] font-black uppercase text-slate-400 mb-2 pl-1">Departman</label>
                            <select name="role_id" required class="w-full px-5 py-3 bg-slate-50 border border-slate-200 rounded-2xl outline-none focus:border-primary font-bold text-sm">
                                <?php 
                                $roles = $conn->query("SELECT * FROM admin_roles");
                                while($r = $roles->fetch_assoc()) echo "<option value='{$r['id']}'>{$r['name']}</option>";
                                ?>
                            </select>
                        </div>
                        <div class="pt-4">
                            <button type="submit" class="w-full py-4 bg-primary text-white rounded-2xl font-black uppercase tracking-widest shadow-lg shadow-primary/20 hover:scale-[1.02] active:scale-95 transition-all">Personeli Kaydet</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if($page == 'roles'): ?>
            <div class="flex items-center justify-between mb-8">
                <div>
                    <h3 class="font-black text-xl text-slate-800">Departman Yetki Matrisi</h3>
                    <p class="text-xs text-slate-400 font-medium mt-1">Hangi departmanın panelde neler yapabileceğini buradan yönetin.</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <?php 
                $roles = $conn->query("SELECT * FROM admin_roles");
                while($role = $roles->fetch_assoc()): 
                    $role_id = $role['id'];
                    $current_perms = [];
                    $perms_res = $conn->query("SELECT permission_id FROM admin_role_permissions WHERE role_id = $role_id");
                    while($pr = $perms_res->fetch_assoc()) $current_perms[] = $pr['permission_id'];
                ?>
                <div class="bg-white rounded-[2rem] border border-slate-200 p-8 shadow-sm">
                    <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-sm">business_center</span>
                            </div>
                            <h4 class="font-black text-slate-800"><?= $role['name'] ?> Departmanı</h4>
                        </div>
                    </div>

                    <form action="crud.php?action=update_role_permissions" method="POST">
                        <?= csrf_field() ?>
                        <input type="hidden" name="role_id" value="<?= $role_id ?>">
                        <div class="space-y-2">
                            <?php 
                            $all_perms = $conn->query("SELECT * FROM admin_permissions ORDER BY group_name, name");
                            $last_group = '';
                            while($p = $all_perms->fetch_assoc()): 
                                if($last_group !== $p['group_name']): $last_group = $p['group_name'];
                            ?>
                                <p class="text-[10px] font-black text-primary uppercase tracking-widest mt-6 mb-2 border-l-2 border-primary pl-2"><?= $last_group ?></p>
                            <?php endif; ?>
                            <label class="flex items-center justify-between p-3 rounded-xl hover:bg-slate-50 transition-colors cursor-pointer group border border-transparent hover:border-slate-100">
                                <span class="text-xs font-bold text-slate-600 group-hover:text-slate-900 transition-colors"><?= $p['name'] ?></span>
                                <div class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="permissions[]" value="<?= $p['id'] ?>" <?= in_array($p['id'], $current_perms) ? 'checked' : '' ?> class="sr-only peer">
                                    <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                                </div>
                            </label>
                            <?php endwhile; ?>
                        </div>
                        <div class="mt-8">
                            <button type="submit" class="w-full py-4 bg-slate-900 text-white rounded-2xl font-black text-[10px] uppercase tracking-widest hover:scale-[1.02] active:scale-95 transition-all shadow-lg">Yetkileri Güncelle</button>
                        </div>
                    </form>
                </div>
                <?php endwhile; ?>
            </div>
        <?php endif; ?>

    </main>


<!-- ========== Oturum Zaman Aşımı Sistemi ========== -->

<!-- Countdown Widget -->
<div id="session-timer"
     class="fixed bottom-6 right-6 z-50 flex items-center gap-3 px-4 py-3 rounded-2xl bg-white border border-slate-100 shadow-xl transition-all duration-500"
     style="opacity: 0; pointer-events: none;">
    <div id="timer-ring-wrap" class="relative w-10 h-10 shrink-0">
        <svg class="w-full h-full -rotate-90" viewBox="0 0 36 36">
            <circle cx="18" cy="18" r="15.91" fill="none" stroke="#e2e8f0" stroke-width="3"/>
            <circle id="timer-ring" cx="18" cy="18" r="15.91" fill="none"
                    stroke="#006492" stroke-width="3"
                    stroke-dasharray="100 100" stroke-linecap="round"
                    style="transition: stroke-dasharray 1s linear, stroke 0.5s;"/>
        </svg>
        <span id="timer-num" class="absolute inset-0 flex items-center justify-center text-[10px] font-black text-slate-700">2:00</span>
    </div>
    <div>
        <p class="text-[11px] font-black text-slate-500 uppercase tracking-widest leading-none mb-0.5" id="timer-label">Oturum</p>
        <p class="text-[10px] text-slate-400" id="timer-sub">Aktif</p>
    </div>
</div>

<!-- Timeout Uyarı Baneri (30 sn kala görünür) -->
<div id="timeout-warning"
     class="hidden fixed top-6 left-1/2 -translate-x-1/2 z-[200] flex items-center gap-4 px-6 py-4 rounded-2xl bg-amber-50 border-2 border-amber-300 shadow-2xl">
    <span class="material-symbols-outlined notranslate text-amber-500 text-2xl" translate="no">timer</span>
    <div>
        <p class="font-black text-amber-700 text-sm">Oturum zaman aşımı yaklaşıyor!</p>
        <p class="text-amber-600 text-xs" id="warning-text">30 saniye içinde çıkış yapılacak.</p>
    </div>
    <button onclick="resetTimer()" class="ml-4 px-4 py-2 bg-amber-500 text-white text-xs font-black rounded-xl hover:bg-amber-600 active:scale-95 transition-all">
        Devam Et
    </button>
</div>

<script>
    const TIMEOUT_SEC = <?= $JS_TIMEOUT ?>; // PHP'den al
    let remaining = TIMEOUT_SEC;
    let warningShown = false;
    let keepaliveThrottle = null;

    const widget   = document.getElementById('session-timer');
    const ring     = document.getElementById('timer-ring');
    const numEl    = document.getElementById('timer-num');
    const subEl    = document.getElementById('timer-sub');
    const labelEl  = document.getElementById('timer-label');
    const warnBanner = document.getElementById('timeout-warning');
    const warnText   = document.getElementById('warning-text');

    // --- GÜNCELLE UI ---
    function updateUI() {
        const mins = Math.floor(remaining / 60);
        const secs = remaining % 60;
        numEl.textContent = `${mins}:${secs.toString().padStart(2, '0')}`;

        // Halka doldurma
        const pct = (remaining / TIMEOUT_SEC) * 100;
        ring.style.strokeDasharray = `${pct} 100`;

        // Renk: yeşil > sarı > kırmızı
        if (remaining > 60)       ring.style.stroke = '#006492';
        else if (remaining > 30)  ring.style.stroke = '#f59e0b';
        else                      ring.style.stroke = '#ef4444';

        // Widget görünmesi — son 60 sn kala visible ol
        if (remaining <= 60) {
            widget.style.opacity = '1';
            widget.style.pointerEvents = 'auto';
        } else {
            widget.style.opacity = '0';
            widget.style.pointerEvents = 'none';
        }

        // 30 sn uyarı
        if (remaining <= 30 && !warningShown) {
            warningShown = true;
            warnBanner.classList.remove('hidden');
        }
        if (warningShown) {
            warnText.textContent = `${remaining} saniye içinde çıkış yapılacak.`;
        }

        // Süre doldu
        if (remaining <= 0) {
            window.location.href = 'login.php?reason=timeout';
        }
    }

    // --- GERİ SAYIM ---
    const countdown = setInterval(() => {
        remaining--;
        updateUI();
    }, 1000);

    // --- AKTİVİTE SIFIRLA ---
    function resetTimer() {
        remaining = TIMEOUT_SEC;
        warningShown = false;
        warnBanner.classList.add('hidden');
        updateUI();
        pingKeepalive();
    }

    // --- SUNUCUYA PING AT ---
    function pingKeepalive() {
        fetch('keepalive.php', { method: 'GET', cache: 'no-cache' })
            .then(r => r.json())
            .then(data => {
                if (data.status === 'unauthorized') {
                    window.location.href = 'login.php?reason=timeout';
                }
            })
            .catch(() => {}); // çıkış durumunda sessizce geç
    }

    // --- KULLANICI AKTİVİTE ALGILAMA ---
    // Herhangi bir hareket olursa timer sıfırlanır (throttle: en fazla 10sn'de 1 ping)
    const ACTIVITY_EVENTS = ['mousemove', 'mousedown', 'keydown', 'touchstart', 'scroll', 'click'];
    ACTIVITY_EVENTS.forEach(evt => {
        document.addEventListener(evt, () => {
            if (remaining < TIMEOUT_SEC) {
                remaining = TIMEOUT_SEC;
                warningShown = false;
                warnBanner.classList.add('hidden');
                updateUI();
            }
            // Throttled ping: 10 saniyede 1 kez sunucuya ping at
            if (!keepaliveThrottle) {
                keepaliveThrottle = setTimeout(() => {
                    pingKeepalive();
                    keepaliveThrottle = null;
                }, 10000);
            }
        }, { passive: true });
    });

    // Başlangıç ping
    pingKeepalive();
    updateUI();
</script>

<script>
let activeUSDQuote = null;
let confirmModal, confirmBox, confirmBtn;

// --- DÖVİZ VE TABLO İŞLEMLERİ ---
function parseLocaleNumber(raw) {
    if (raw === null || raw === undefined) return NaN;
    let s = String(raw).trim().replace(/[^\d,.\-]/g, '');
    if (!s) return NaN;

    if (s.includes(',') && s.includes('.')) {
        if (s.lastIndexOf(',') > s.lastIndexOf('.')) {
            s = s.replace(/\./g, '').replace(',', '.');
        } else {
            s = s.replace(/,/g, '');
        }
    } else if (s.includes(',')) {
        s = s.replace(',', '.');
    }

    return parseFloat(s);
}

async function syncCurrency() {
    try {
        const r = await fetch('../ajax/handler.php?action=get_currency');
        const d = await r.json();
        if (d.success) {
            activeUSDQuote = parseFloat(d.data.rate);
            // Tablodaki USD fiyatların TL karşılığını güncelle
            document.querySelectorAll('[id^="row-tl-"]').forEach(el => {
                const price = parseLocaleNumber(el.dataset.usdPrice || '');
                
                if (!isNaN(price) && activeUSDQuote) {
                    el.textContent = `TL Karşılığı: ₺${(price * activeUSDQuote).toLocaleString('tr-TR', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
                }
            });
        }
    } catch(e) { console.error("Kur senkronizasyon hatası:", e); }
}

// --- ÜRÜN AKTİFLİK DURUMU (AJAX) ---
async function toggleProductStatus(id, btn) {
    try {
        const cell = document.getElementById('status-cell-' + id);
        btn.style.opacity = '0.5';
        btn.style.pointerEvents = 'none';

        const csrf = btn.dataset.csrf || '';
        const response = await fetch(`crud.php?action=toggle_product_status&id=${id}&csrf_token=${csrf}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await response.json();
        
        if(data.status === 'success') {
            const toggle = btn.querySelector('.status-toggle');
            if (data.is_active) {
                cell.innerHTML = '<span class="px-3 py-1 bg-emerald-50 text-emerald-600 rounded-lg text-[10px] font-black uppercase tracking-widest border border-emerald-100 shadow-sm">Aktif</span>';
                btn.title = 'Pasife Al';
                toggle.classList.add('active');
            } else {
                cell.innerHTML = '<span class="px-3 py-1 bg-red-50 text-red-600 rounded-lg text-[10px] font-black uppercase tracking-widest border border-red-100 shadow-sm">Pasif</span>';
                btn.title = 'Aktife Al';
                toggle.classList.remove('active');
            }
        }
    } catch(e) {
        console.error("AJAX Hatası: ", e);
    } finally {
        btn.style.opacity = '1';
        btn.style.pointerEvents = 'auto';
    }
}

// --- ARAMA VE FİLTRELEME ---
let activeCategory = 'all';

function filterCategory(catId) {
    activeCategory = catId;
    document.querySelectorAll('.cat-tab').forEach(tab => {
        if(tab.getAttribute('data-cat') == catId) {
            tab.className = 'cat-tab active px-6 py-3 rounded-2xl font-black text-xs transition-all duration-300 whitespace-nowrap bg-slate-900 text-white shadow-2xl shadow-slate-900/30 scale-105 ring-4 ring-slate-900/10 z-10';
        } else {
            tab.className = 'cat-tab px-6 py-3 rounded-2xl font-bold text-xs text-slate-500 bg-white border border-slate-200 hover:border-slate-400 hover:text-slate-700 transition-all duration-300 whitespace-nowrap shadow-sm hover:shadow-md';
        }
    });
    applyFilters();
}

function applyFilters() {
    const term = (document.getElementById('product-search')?.value || '').toLowerCase();
    const rows = document.querySelectorAll('tbody .product-row');
    
    rows.forEach(row => {
        const text = row.innerText.toLowerCase();
        const rowCat = row.getAttribute('data-category-id');
        const matchesSearch = text.includes(term);
        const matchesCat = (activeCategory === 'all' || activeCategory == rowCat);
        row.style.display = (matchesSearch && matchesCat) ? '' : 'none';
    });
}

// --- ONAY MODALI (SİLME İŞLEMLERİ) ---
function showConfirm(url, title = 'Emin misiniz?', text = 'Bu işlem kalıcıdır ve geri alınamaz.') {
    document.getElementById('confirm-title').textContent = title;
    document.getElementById('confirm-text').textContent = text;
    confirmBtn.href = url;
    confirmModal.classList.remove('hidden');
    setTimeout(() => {
        confirmBox.classList.remove('scale-95', 'opacity-0');
        confirmBox.classList.add('scale-100', 'opacity-100');
    }, 10);
}

function closeConfirm() {
    confirmBox.classList.add('scale-95', 'opacity-0');
    confirmBox.classList.remove('scale-100', 'opacity-100');
    setTimeout(() => confirmModal.classList.add('hidden'), 300);
}

// --- TOAST VE URL TEMİZLEME ---
function dismissToast() {
    const toast = document.getElementById('system-toast');
    if (toast) {
        toast.classList.add('hidden');
    }
}

// --- INITIALIZE ---
document.addEventListener('DOMContentLoaded', () => {
    confirmModal = document.getElementById('confirm-modal');
    confirmBox = document.getElementById('confirm-modal-box');
    confirmBtn = document.getElementById('confirm-btn');

    if (document.querySelector('[id^="row-tl-"]')) {
        syncCurrency();
    }

    // URL Temizleme
    if (window.history.replaceState) {
        const url = new URL(window.location);
        if (url.searchParams.has('status') || url.searchParams.has('action')) {
            setTimeout(() => {
                const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
                window.history.replaceState({path: cleanUrl}, '', cleanUrl);
            }, 800);
        }
    }

    // Toast Auto-dismiss
    const toast = document.getElementById('system-toast');
    const progress = document.getElementById('toast-progress');
    if (toast) {
        // Start progress bar animation
        setTimeout(() => {
            if (progress) progress.style.width = '100%';
        }, 50);

        // Auto dismiss after 3 seconds
        setTimeout(() => {
            dismissToast();
        }, 3000);
    }
});
</script>

<!-- Modal: Confirm Action -->
<div id="confirm-modal" class="hidden fixed inset-0 z-[200] flex items-center justify-center p-6 bg-slate-900/60 backdrop-blur-sm">
    <div id="confirm-modal-box" class="bg-white rounded-[2.5rem] w-full max-w-sm shadow-2xl relative p-8 text-center transform transition-all scale-95 opacity-0 duration-300 border border-slate-100">
        <div class="w-20 h-20 rounded-full bg-red-50 flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined notranslate text-red-500 text-4xl" translate="no">warning</span>
        </div>
        <h3 id="confirm-title" class="text-xl font-black mb-2 text-slate-800">Emin misiniz?</h3>
        <p id="confirm-text" class="text-slate-500 text-sm mb-8 leading-relaxed">Bu işlem kalıcıdır ve geri alınamaz.</p>
        <div class="flex gap-3">
            <button onclick="closeConfirm()" class="flex-1 px-6 py-4 rounded-2xl font-bold text-slate-400 hover:bg-slate-50 transition-all text-sm">Vazgeç</button>
            <a id="confirm-btn" href="#" class="flex-1 bg-red-500 text-white px-6 py-4 rounded-2xl font-black shadow-lg shadow-red-200 hover:bg-red-600 active:scale-95 transition-all text-sm text-center flex items-center justify-center">Evet, Sil</a>
        </div>
    </div>
</div>

    <script>
    function toggleSidebar() {
        const sidebar = document.getElementById('admin-sidebar');
        const overlay = document.getElementById('sidebar-overlay');
        const isHidden = sidebar.classList.contains('-translate-x-full');

        if (isHidden) {
            sidebar.classList.remove('-translate-x-full');
            overlay.classList.remove('hidden');
            setTimeout(() => overlay.classList.add('opacity-100'), 10);
            document.body.style.overflow = 'hidden';
        } else {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.remove('opacity-100');
            setTimeout(() => {
                if(sidebar.classList.contains('-translate-x-full')) overlay.classList.add('hidden');
            }, 300);
            document.body.style.overflow = '';
        }
    }
    </script>
<script>
function toggleUserVerify(uid, btn) {
    const toggle = btn.querySelector('.status-toggle');
    const badge = document.getElementById('v-badge-' + uid);
    
    // Görsel geri bildirim için opaklığı azalt
    btn.style.opacity = '0.5';
    btn.style.pointerEvents = 'none';

    const csrf = '<?= get_csrf_token() ?>';
    fetch(`crud.php?action=toggle_user_verification&id=${uid}&csrf_token=${csrf}`, {
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
    .then(res => res.json())
    .then(data => {
        if(data.status === 'success') {
            const isVerified = data.is_verified;
            
            // Toggle durumunu güncelle
            if(isVerified) toggle.classList.add('active');
            else toggle.classList.remove('active');
            
            // Rozet (Badge) güncelle
            if(isVerified) {
                badge.innerText = 'ONAYLI';
                badge.className = 'text-[9px] font-black tracking-widest px-2.5 py-0.5 rounded-full border bg-emerald-50 text-emerald-600 border-emerald-100 transition-all duration-300';
            } else {
                badge.innerText = 'BEKLEYEN';
                badge.className = 'text-[9px] font-black tracking-widest px-2.5 py-0.5 rounded-full border bg-amber-50 text-amber-600 border-amber-100 transition-all duration-300';
            }
        }
    })
    .catch(err => console.error(err))
    .finally(() => {
        btn.style.opacity = '1';
        btn.style.pointerEvents = 'auto';
    });
}
</script>
</body>
</html>

