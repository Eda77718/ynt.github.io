<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once "../core/config.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = $id > 0 ? "Güncelleme" : "Yeni Ürün";
$prod = null;

if ($id > 0) {
    $res = $conn->query("SELECT * FROM products WHERE id = $id");
    $prod = $res->fetch_assoc();
}
$print_settings = json_decode($prod['printing_settings'] ?? '{}', true);

$cats = $conn->query("SELECT id, title FROM categories");
$new_quotes = $conn->query("SELECT COUNT(*) as count FROM quote_requests WHERE status='yeni'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="tr" translate="no">
<head>
    <meta name="google" content="notranslate">
    <meta name="notranslate" content="true">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YNTech | Ürün <?= $action ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#006492',
                        secondary: '#004e72',
                    }
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hanken Grotesk', sans-serif; background: #fdfdfe; color: #1e293b; overflow-x: hidden; }
        .yn-container { min-height: 100vh; display: flex; }
        .yn-main { flex: 1; padding: 40px; position: relative; }
        
        .glass-panel {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(0, 100, 146, 0.05);
            border-radius: 40px;
            box-shadow: 0 40px 100px -20px rgba(15, 23, 42, 0.04), 0 10px 30px -10px rgba(0, 100, 146, 0.03);
            transition: transform 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        }

        .input-group {
            position: relative;
            background: #f8fafc;
            border: 1px solid #f1f5f9;
            border-radius: 24px;
            padding: 12px 24px;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .input-group:focus-within {
            background: #fff;
            border-color: #006492;
            box-shadow: 0 15px 35px -10px rgba(0, 100, 146, 0.12);
            transform: translateY(-2px);
        }
        .input-group label {
            display: block;
            font-size: 11px;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            color: #64748b;
            margin-bottom: 4px;
        }
        .input-group input, .input-group select, .input-group textarea {
            width: 100%;
            background: transparent;
            border: none;
            outline: none;
            font-size: 16px;
            font-weight: 700;
            color: #0f172a;
        }
        .input-group input::placeholder { color: #cbd5e1; font-weight: 500; }

        .price-card {
            background: linear-gradient(135deg, #006492 0%, #004e72 100%);
            border-radius: 32px;
            padding: 32px;
            color: white;
            box-shadow: 0 25px 50px -12px rgba(0, 100, 146, 0.25);
            position: relative;
            overflow: hidden;
        }
        .price-card::before {
            content: '';
            position: absolute;
            top: -20%; right: -20%; width: 60%; height: 60%;
            background: radial-gradient(circle, rgba(255,255,255,0.1) 0%, transparent 70%);
            pointer-events: none;
        }

        .action-button {
            background: linear-gradient(to right, #006492, #0081bb);
            color: white;
            padding: 18px 45px;
            border-radius: 26px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.12em;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 12px 30px rgba(0, 100, 146, 0.25);
        }
        .action-button:hover { transform: translateY(-4px) scale(1.02); box-shadow: 0 20px 40px rgba(0, 100, 146, 0.3); brightness: 1.1; }

        .image-preview-slot {
            width: 125px; height: 125px;
            border-radius: 24px;
            border: 2px solid #f1f5f9;
            overflow: hidden;
            position: relative;
            background: #fff;
            transition: all 0.4s;
            box-shadow: 0 8px 20px -10px rgba(0,0,0,0.1);
        }
        .image-preview-slot:hover { transform: scale(1.08) rotate(2deg); border-color: #006492; box-shadow: 0 20px 40px -15px rgba(0,0,0,0.15); }

        .swatch-btn {
            @apply flex-1 p-5 rounded-[1.5rem] border-2 border-slate-50 bg-slate-50 text-center transition-all cursor-pointer relative overflow-hidden;
        }
        .swatch-btn:has(input:checked) {
            @apply border-primary bg-white ring-[12px] ring-primary/5 scale-105;
        }

        .floating-save {
            position: fixed;
            bottom: 40px;
            right: 40px;
            z-index: 50;
            display: flex;
            align-items: center;
            gap: 15px;
            background: rgba(255,255,255,0.6);
            backdrop-filter: blur(15px);
            padding: 12px;
            border-radius: 35px;
            border: 1px solid rgba(255,255,255,0.8);
            box-shadow: 0 30px 60px -15px rgba(0,0,0,0.1);
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(15px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .anim-slide { animation: fadeIn 0.6s cubic-bezier(0.2, 1, 0.3, 1) forwards; }
    </style>
</head>
<body>

<div class="yn-container">
    <?php $page = 'products'; require 'sidebar.php'; ?>

    <main class="yn-main">
        <form action="crud.php?action=<?= $id > 0 ? 'edit_product' : 'add_product' ?>" method="POST" enctype="multipart/form-data">
        
        <?php if($id > 0): ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="current_img" value="<?= h($prod['img']) ?>">
        <?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">

        <!-- Content Structure -->
        <div class="max-w-7xl mx-auto space-y-12 pb-32">
            
            <!-- Header Section -->
            <header class="flex items-end justify-between px-6 anim-slide">
                <div>
                    <div class="flex items-center gap-3 text-primary mb-5 font-black text-[10px] uppercase tracking-[0.3em]">
                        <span class="w-12 h-[3px] bg-primary rounded-full"></span> 
                        YNTech Global Control
                    </div>
                    <h1 class="text-4xl font-black text-slate-800 tracking-tighter leading-none">
                        <?= $prod ? mb_strtoupper(htmlspecialchars($prod['name'])) : 'YENİ ÜRÜN' ?>
                    </h1>
                </div>
                <div class="text-right hidden md:block">
                    <p class="text-[9px] font-black text-slate-400 uppercase tracking-widest mb-2">Sistem Durumu</p>
                    <div class="inline-flex items-center gap-3 px-5 py-2.5 bg-white border border-slate-100 rounded-full shadow-sm">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse ring-4 ring-emerald-500/10"></span>
                        <span class="font-black text-slate-700 text-[10px] uppercase tracking-tighter">Sync Active</span>
                    </div>
                </div>
            </header>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
                
                <!-- Left: Form Body -->
                <div class="lg:col-span-8 space-y-12 anim-slide" style="animation-delay: 0.1s;">
                    
                    <div class="glass-panel p-14 relative group">
                        <div class="absolute top-0 right-0 p-8 opacity-5">
                            <span class="material-symbols-outlined text-8xl notranslate" translate="no">inventory_2</span>
                        </div>
                        
                        <div class="mb-12 flex items-center gap-5">
                            <div class="w-12 h-12 rounded-2xl bg-primary/10 text-primary flex items-center justify-center">
                                <span class="material-symbols-outlined notranslate" translate="no">api</span>
                            </div>
                            <h2 class="text-3xl font-black text-slate-800 tracking-tight">Ürün Matrixi</h2>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                            <div class="md:col-span-2">
                                <div class="input-group">
                                    <label>Global Ürün Tanımı</label>
                                    <input type="text" name="name" required value="<?= $prod ? h($prod['name']) : '' ?>" placeholder="Ürün başlığını buraya girin..." <?= $id > 0 ? 'readonly' : '' ?> class="<?= $id > 0 ? 'bg-slate-100/50 cursor-not-allowed text-slate-400' : '' ?>">
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <div class="input-group">
                                    <label>Departman / Kategori</label>
                                    <select name="category_id" required class="cursor-pointer">
                                        <?php while($c = $cats->fetch_assoc()): ?>
                                            <option value="<?= $c['id'] ?>" <?= $prod && $prod['category_id'] == $c['id'] ? 'selected' : '' ?>><?= h($c['title']) ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <div class="input-group">
                                    <label>Kodgrup (Bağlayıcı)</label>
                                    <input type="text" name="group_code" required value="<?= $prod ? h($prod['group_code']) : '' ?>" placeholder="CODE-123" <?= $id > 0 ? 'readonly' : '' ?> class="<?= $id > 0 ? 'bg-slate-100/50 cursor-not-allowed text-slate-400' : '' ?>">
                                </div>
                            </div>
                            <div>
                                <div class="input-group">
                                    <label>Ürün Kimliği (SKU)</label>
                                    <input type="text" name="sku" required value="<?= $prod ? h($prod['sku']) : 'YN-'.rand(100000,999999) ?>" <?= $id > 0 ? 'readonly' : '' ?> class="<?= $id > 0 ? 'bg-slate-100/50 cursor-not-allowed text-slate-400' : '' ?>">
                                </div>
                            </div>
                        </div>

                        <div class="mt-16 space-y-8">
                            <div class="flex items-center gap-6">
                                <h3 class="text-[10px] font-black uppercase text-slate-400 tracking-[0.3em] shrink-0">Style & Variant</h3>
                                <div class="h-[1px] bg-slate-100 w-full opacity-50"></div>
                            </div>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                <div class="input-group">
                                    <label>Renk / Kaplama</label>
                                    <input type="text" name="color" required value="<?= $prod ? htmlspecialchars($prod['color']) : '' ?>" placeholder="Örn: Titanium Grey">
                                </div>
                                <div class="input-group">
                                    <label>Şasi / Boyut Karakteri</label>
                                    <input type="text" name="dimensions" value="<?= $prod ? htmlspecialchars($prod['dimensions']) : '' ?>">
                                </div>
                            </div>

                            <input type="hidden" name="color_type" value="<?= $prod && $prod['color_type'] ? $prod['color_type'] : 'hex' ?>">

                            <div id="hex-container" class="input-group flex items-center gap-8 bg-white border-slate-200">
                                <input type="color" name="color_hex" id="color-hex-picker" value="<?= $prod && $prod['color_hex'] ? $prod['color_hex'] : '#006492' ?>" class="w-14 h-14 rounded-2xl cursor-pointer shadow-lg">
                                <div class="flex-1">
                                    <label>HEX Code</label>
                                    <input type="text" id="color-hex-text" value="<?= $prod && $prod['color_hex'] ? $prod['color_hex'] : '#006492' ?>" class="font-mono text-xl tracking-tight text-primary">
                                </div>
                            </div>

                        </div>
                    </div>
                    
                    <!-- Baskı Yönetimi -->
                    <div class="card p-8 bg-white/80 backdrop-blur-xl border border-slate-200/60 rounded-[2.5rem] shadow-sm relative overflow-hidden group mb-8 anim-slide" style="animation-delay: 0.15s;">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 mb-10">
                            <div>
                                <h3 class="text-xl font-black text-slate-800 flex items-center gap-3">
                                    <span class="material-symbols-outlined text-primary p-2 bg-primary/10 rounded-xl">print</span>
                                    Baskı Yönetimi
                                </h3>
                                <p class="text-[10px] font-bold text-slate-400 uppercase tracking-[0.2em] mt-1 ml-12">Tiered Price Architecture</p>
                            </div>
                            
                            <div class="flex items-center gap-4">
                                <div class="flex items-center gap-2 px-4 py-2 bg-amber-50 rounded-xl border border-amber-100">
                                    <span class="text-[9px] font-black text-amber-600 uppercase tracking-widest">Hızlı Profiller</span>
                                    <select onchange="applyPreset(this.value)" class="bg-transparent text-[10px] font-bold text-slate-700 outline-none cursor-pointer">
                                        <option value="">Profil Seçiniz...</option>
                                        <option value="teknolojik">Teknolojik Ürünler (v8)</option>
                                        <option value="kalem">Metal Kalemler (v8)</option>
                                        <option value="ajanda">Ajanda / Defter (v8)</option>
                                    </select>
                                </div>

                                <label class="flex items-center cursor-pointer group/toggle">
                                    <input type="checkbox" name="print_enabled_global" class="sr-only peer" <?= ($print_settings['enabled'] ?? true) ? 'checked' : '' ?>>
                                    <div class="relative w-14 h-7 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[4px] after:left-[4px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary shadow-inner"></div>
                                    <span class="ml-4 text-[11px] font-black text-slate-400 uppercase tracking-widest group-hover/toggle:text-primary transition-colors">Sistem Aktif</span>
                                </label>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-12 gap-8 mb-12">
                            <div class="md:col-span-3">
                                <div class="input-group">
                                    <label>Baskı KDV (%)</label>
                                    <input type="number" name="print_vat" value="<?= $print_settings['vat'] ?? 20 ?>" class="text-xl">
                                </div>
                            </div>
                            <div class="md:col-span-3">
                                <div class="input-group">
                                    <label>Min. Baskı Adeti</label>
                                    <input type="number" name="print_min_qty" value="<?= $print_settings['min_qty'] ?? 0 ?>" class="text-xl">
                                </div>
                            </div>
                            <div class="md:col-span-6">
                                <div class="input-group">
                                    <label>Genel Baskı Notu (Tüm Türler İçin)</label>
                                    <input type="text" name="print_global_note" value="<?= h($print_settings['global_note'] ?? '') ?>" placeholder="Örn: Baskı fiyatları 10x10cm alan için geçerlidir.">
                                </div>
                            </div>
                            <div class="md:col-span-12 flex items-end">
                                <button type="button" onclick="addPrintType()" class="w-full py-4 rounded-2xl bg-slate-100 text-slate-600 font-black text-[10px] uppercase tracking-widest hover:bg-primary hover:text-white transition-all flex items-center justify-center gap-2">
                                    <span class="material-symbols-outlined text-sm">add_circle</span>
                                    YENİ BASKI TÜRÜ EKLE
                                </button>
                            </div>
                        </div>

                        <div id="print-types-container" class="space-y-8">
                            <!-- JS ile dolacak -->
                        </div>
                    </div>

                    <!-- Media Section -->
                    <div class="glass-panel p-14 anim-slide" style="animation-delay: 0.2s;">
                        <div class="mb-12 flex items-center gap-5">
                            <div class="w-12 h-12 rounded-2xl bg-emerald-500/10 text-emerald-600 flex items-center justify-center">
                                <span class="material-symbols-outlined notranslate" translate="no">gallery_thumbnail</span>
                            </div>
                            <h2 class="text-3xl font-black text-slate-800 tracking-tight">Medya Galerisi</h2>
                        </div>
                        
                        <div class="flex flex-wrap gap-7 mb-12">
                            <?php if($id > 0): ?>
                                <?php $gal = $conn->query("SELECT * FROM product_images WHERE product_id = $id ORDER BY sort_order ASC, id ASC");
                                while($g = $gal->fetch_assoc()): ?>
                                    <div class="image-preview-slot group ring-offset-2 hover:ring-2 ring-primary transition-all relative">
                                        <?php 
                                            $g_src = $g['image_path'];
                                            if (strpos($g_src, 'http') !== 0) {
                                                $g_src = '../' . $g_src;
                                            }
                                        ?>
                                        <img src="<?= $g_src ?>" class="w-full h-full object-cover">
                                        
                                        <!-- Delete & Set Cover Overlay -->
                                        <div class="absolute inset-0 bg-slate-900/60 opacity-0 group-hover:opacity-100 transition-all backdrop-blur-[2px] flex flex-col items-center justify-center gap-3">
                                            <a href="crud.php?action=delete_product_image&image_id=<?= $g['id'] ?>&redirect_id=<?= $id ?>" class="w-10 h-10 rounded-full bg-red-600 text-white flex items-center justify-center hover:bg-red-700 transition-colors shadow-xl" title="Resmi Sil">
                                                <span class="material-symbols-outlined text-sm notranslate" translate="no">delete_forever</span>
                                            </a>
                                            <?php if($prod['img'] != $g['image_path']): ?>
                                                <a href="crud.php?action=set_cover_image&image_id=<?= $g['id'] ?>&product_id=<?= $id ?>" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[10px] font-black uppercase tracking-widest hover:bg-emerald-700 transition-colors shadow-xl" title="Kapak Yap">
                                                    Kapak Yap
                                                </a>
                                            <?php endif; ?>
                                        </div>

                                        <?php if($prod['img'] == $g['image_path']): ?>
                                            <div class="absolute top-0 right-0 bg-primary/90 backdrop-blur-md text-white text-[8px] font-black px-2.5 py-1 uppercase rounded-bl-xl shadow-lg z-20">Kapak</div>
                                            <div class="absolute inset-0 ring-4 ring-primary ring-inset pointer-events-none"></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endwhile; ?>
                            <?php endif; ?>

                            <div id="new-preview" class="flex flex-wrap gap-7"></div>

                            <label class="image-preview-slot flex flex-col items-center justify-center border-dashed border-slate-200 bg-slate-50/50 cursor-pointer hover:border-primary/50 hover:bg-white transition-all group">
                                <span class="material-symbols-outlined text-slate-300 group-hover:text-primary transition-all scale-125 notranslate" translate="no">add_a_photo</span>
                                <input type="file" name="img_files[]" multiple class="hidden" onchange="previewImages(this)">
                            </label>
                        </div>
                        
                        <div class="input-group shadow-inner">
                            <label>Ürün Hikayesi (Description)</label>
                            <textarea name="description" rows="6" placeholder="Ürün detaylarını profesyonelce vurgulayın..."><?= $prod ? htmlspecialchars($prod['description']) : '' ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Right Pillars -->
                <div class="lg:col-span-4 flex flex-col gap-12 anim-slide" style="animation-delay: 0.2s;">
                    
                    <!-- Financial Engine -->
                    <div class="price-card p-10 group">
                        <div class="mb-10 flex items-center justify-between">
                            <div>
                                <h3 class="text-[10px] font-black uppercase tracking-[0.3em] text-white/50 mb-1">Financial</h3>
                                <p class="text-xl font-black">Maliyet & Fiyat</p>
                            </div>
                            <div class="w-12 h-12 rounded-2xl bg-white/10 flex items-center justify-center border border-white/5 backdrop-blur-md">
                                <span class="material-symbols-outlined text-sky-300 notranslate" translate="no">account_balance_wallet</span>
                            </div>
                        </div>

                        <div class="space-y-8">
                            <!-- Toggle: Is Quote Only -->
                            <div class="flex items-center justify-between px-6 py-4 bg-white/10 rounded-2xl border border-white/5 hover:border-white/20 transition-all cursor-pointer select-none" onclick="document.getElementById('is-quote-only').click()">
                                <div class="flex flex-col">
                                    <span class="text-[9px] font-black uppercase tracking-widest text-white/40">Görünüm Durumu</span>
                                    <span class="text-xs font-black text-white">TEKLİF AL MODU</span>
                                </div>
                                <div class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="is_quote_only" id="is-quote-only" value="1" class="sr-only peer" <?= $prod && $prod['is_quote_only'] ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-white/10 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                                </div>
                            </div>

                            <!-- Toggle: Is Out of Stock -->
                            <div class="flex items-center justify-between px-6 py-4 bg-white/10 rounded-2xl border border-white/5 hover:border-white/20 transition-all cursor-pointer select-none" onclick="document.getElementById('is-out-of-stock').click()">
                                <div class="flex flex-col">
                                    <span class="text-[9px] font-black uppercase tracking-widest text-white/40">Envanter Durumu</span>
                                    <span class="text-xs font-black text-white">STOK YOK MODU</span>
                                </div>
                                <div class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="is_out_of_stock" id="is-out-of-stock" value="1" class="sr-only peer" <?= $prod && $prod['is_out_of_stock'] ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-white/10 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-500"></div>
                                </div>
                            </div>

                            <div class="bg-black/20 rounded-[1.5rem] p-7 border border-white/5 group-hover:border-white/10 transition-all">
                                <label class="text-[9px] font-black uppercase text-white/30 mb-4 block tracking-[0.2em]">Currency</label>
                                <select name="currency" id="currency-select" class="w-full bg-transparent font-black text-2xl outline-none cursor-pointer text-white">
                                    <option value="TL" <?= $prod && $prod['currency'] == 'TL' ? 'selected' : '' ?> class="text-slate-900">₺ TRY</option>
                                    <option value="USD" <?= $prod && $prod['currency'] == 'USD' ? 'selected' : ($id == 0 ? 'selected' : '') ?> class="text-slate-900">$ USD</option>
                                </select>
                            </div>

                            <div id="price-container" class="bg-black/20 rounded-[1.5rem] p-7 border border-white/5 group-hover:border-white/10 transition-all relative">
                                <label class="text-[9px] font-black uppercase text-white/30 mb-4 block tracking-[0.2em]">Live Price Index</label>
                                <div class="flex items-center gap-5">
                                    <span id="price-symbol" class="text-4xl font-black text-sky-400">$</span>
                                    <input type="text" name="price" id="price-input" value="<?= $prod ? str_replace('.', ',', $prod['price']) : '' ?>" class="w-full bg-transparent font-black text-5xl outline-none text-white tracking-tighter placeholder:text-white/10 transition-all" placeholder="0,00" required="">
                                </div>
                                <div id="price-lock-overlay" class="absolute inset-0 bg-black/60 backdrop-blur-sm rounded-[1.5rem] flex items-center justify-center opacity-0 pointer-events-none transition-all z-10">
                                    <div class="flex items-center gap-3 text-white/80">
                                        <span class="material-symbols-outlined text-sm">lock</span>
                                        <span class="text-[10px] font-bold uppercase tracking-widest" id="lock-text">Stok Yok - Fiyat Kapalı</span>
                                    </div>
                                </div>
                            </div>
                            <p id="tl-info" class="text-[10px] font-black text-emerald-400 bg-emerald-500/10 py-2 px-4 rounded-full inline-block opacity-0 transition-all uppercase tracking-widest"></p>

                            <!-- Ürün KDV Oranı -->
                            <div class="bg-black/20 rounded-[1.5rem] p-7 border border-white/5 group-hover:border-white/10 transition-all relative">
                                <label class="text-[9px] font-black uppercase text-white/30 mb-4 block tracking-[0.2em]">Taxation</label>
                                <div class="flex items-center gap-5">
                                    <span class="text-2xl font-black text-sky-400">%</span>
                                    <input type="number" name="tax_rate" value="<?= $prod ? ($prod['tax_rate'] ?? 20) : 20 ?>" class="w-full bg-transparent font-black text-4xl outline-none text-white tracking-tighter placeholder:text-white/10 transition-all" placeholder="20">
                                </div>
                                <p class="text-[10px] font-bold text-white/40 mt-2 uppercase tracking-widest">Ürün KDV Oranı</p>
                            </div>
                        </div>
                    </div>

                    <!-- Warehouse & Logistics -->
                    <div class="glass-panel p-10 space-y-12">
                        <div class="flex items-center gap-4 border-b border-slate-50 pb-6">
                            <div class="w-10 h-10 rounded-xl bg-slate-900 text-white flex items-center justify-center">
                                <span class="material-symbols-outlined text-sm notranslate" translate="no">inventory_2</span>
                            </div>
                            <h3 class="text-[10px] font-black uppercase tracking-[0.3em] text-slate-400">Stok Yönetimi</h3>
                        </div>

                        <div class="space-y-8">
                            <div class="input-group">
                                <label>Net Stok Miktarı</label>
                                <input type="number" name="stock_total" id="stock-input" required value="<?= $prod ? $prod['stock_total'] : '0' ?>" class="text-2xl">
                            </div>
                            <div class="grid grid-cols-2 gap-5">
                                <div class="input-group">
                                    <label>Min. Sipariş</label>
                                    <input type="number" name="min_satis_adeti" min="1" value="<?= $prod ? $prod['min_satis_adeti'] : 1 ?>" class="text-center">
                                </div>
                                <div class="input-group">
                                    <label>Artış Kademesi</label>
                                    <input type="number" name="step" min="1" value="<?= $prod ? $prod['step'] : 1 ?>" class="text-center">
                                </div>
                            </div>
                            <div class="input-group">
                                <label>Yayın Durumu</label>
                                <select name="is_active" class="font-black text-primary">
                                    <option value="1" <?= $prod && $prod['is_active'] == 1 ? 'selected' : '' ?>>YAYINDA / AKTİF</option>
                                    <option value="0" <?= $prod && $prod['is_active'] == 0 ? 'selected' : '' ?>>TASLAK / GİZLİ</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- SEO Strategy -->
                    <div class="glass-panel p-10 space-y-10 border-slate-50 relative overflow-hidden">
                        <div class="absolute -bottom-10 -right-10 opacity-5">
                            <span class="material-symbols-outlined text-[10rem] notranslate" translate="no">language</span>
                        </div>
                        
                        <div class="flex items-center gap-4 text-slate-400 uppercase font-black text-[9px] tracking-widest">
                            <span class="material-symbols-outlined notranslate" translate="no">track_changes</span>
                            Google Arama Endeksi (SEO)
                        </div>
                        <div class="space-y-8">
                            <div class="input-group">
                                <label>Meta Açıklama (Description)</label>
                                <textarea name="meta_description" rows="3" class="text-xs font-semibold text-slate-500 leading-relaxed"><?= $prod ? htmlspecialchars($prod['meta_description']) : '' ?></textarea>
                            </div>
                            <div class="input-group">
                                <label>Anahtar Kelimeler (Keywords)</label>
                                <input type="text" name="meta_keywords" value="<?= $prod ? htmlspecialchars($prod['meta_keywords']) : '' ?>" class="text-xs font-semibold text-slate-500">
                            </div>
                        </div>
                    </div>

                    <!-- Dökümanlar & İndirmeler -->
                    <div class="glass-panel p-10 space-y-10 border-slate-50 relative overflow-hidden">
                        <div class="absolute -bottom-10 -right-10 opacity-5">
                            <span class="material-symbols-outlined text-[10rem] notranslate" translate="no">description</span>
                        </div>
                        
                        <div class="flex items-center justify-between border-b border-slate-50 pb-6">
                            <div class="flex items-center gap-4 text-slate-400 uppercase font-black text-[9px] tracking-widest">
                                <span class="material-symbols-outlined notranslate" translate="no">cloud_download</span>
                                Dökümanlar & İndirmeler
                            </div>
                            <label class="flex items-center cursor-pointer group">
                                <span class="mr-3 text-[10px] font-black uppercase text-slate-400 group-hover:text-primary transition-colors">Sekmeyi Aktif Et</span>
                                <div class="relative">
                                    <input type="checkbox" name="trase_enabled" value="1" class="sr-only peer" <?= (!$prod || $prod['trase_enabled']) ? 'checked' : '' ?>>
                                    <div class="w-11 h-6 bg-slate-200 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                                </div>
                            </label>
                        </div>

                        <div class="space-y-8">
                            <div class="input-group">
                                <label>Trase / Şablon Dosyası Yükle</label>
                                <input type="file" name="trase_file" class="text-xs font-semibold text-slate-500">
                                <?php if($prod && $prod['trase_url']): ?>
                                    <div class="mt-2 flex items-center gap-2">
                                        <span class="text-[9px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-100 uppercase tracking-widest">Mevcut Dosya:</span>
                                        <a href="<?= $prod['trase_url'] ?>" target="_blank" class="text-[9px] text-sky-600 font-bold hover:underline truncate max-w-[200px]"><?= basename($prod['trase_url']) ?></a>
                                    </div>
                                <?php endif; ?>
                                <p class="text-[9px] text-slate-400 font-bold mt-2 italic uppercase">* Yüklediğiniz dosya ürün sayfasında 'İndirme & Trase' sekmesinde görünür.</p>
                            </div>
                            <div class="input-group">
                                <label>Veya Trase URL (Dış Bağlantı)</label>
                                <input type="text" name="trase_url_manual" value="<?= $prod ? h($prod['trase_url']) : '' ?>" placeholder="https://..." class="text-xs font-semibold text-slate-500">
                                <p class="text-[9px] text-slate-400 font-bold mt-2 italic uppercase">* Dosya yüklemezseniz buradaki bağlantı kullanılır.</p>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

            <!-- Standard Action Bar -->
            <div class="flex items-center justify-end gap-6 pt-12 border-t border-slate-100">
                <a href="index.php?page=products" class="px-10 py-5 rounded-2xl bg-white border border-slate-200 text-slate-400 font-black text-xs uppercase tracking-widest hover:text-red-500 transition-all">Vazgeç</a>
                <button type="submit" class="action-button">
                    <span class="material-symbols-outlined notranslate" translate="no">check_circle</span>
                    Kaydet
                </button>
            </div>

        </div>
        </form>
    </main>
</div>

<script>
let activeUSDQuote = null;

function parseLocaleNumber(raw) {
    if (raw === null || raw === undefined) return NaN;
    let s = String(raw).trim().replace(/[^\d,.\-]/g, '');
    if (!s) return NaN;
    if (s.includes('.') && !s.includes(',') && /^\d{1,3}(\.\d{3})+$/.test(s)) { s = s.replace(/\./g, ''); return parseFloat(s); }
    if (s.includes(',') && s.includes('.')) {
        if (s.lastIndexOf(',') > s.lastIndexOf('.')) { s = s.replace(/\./g, '').replace(',', '.'); }
        else { s = s.replace(/,/g, ''); }
    } else if (s.includes(',')) { s = s.replace(',', '.'); }
    return parseFloat(s);
}

async function fetchCurrency() {
    try {
        const r = await fetch('../get_currency.php');
        const d = await r.json();
        if(d.status === 'success') {
            activeUSDQuote = parseLocaleNumber(d.rate);
            document.getElementById('tl-info').style.opacity = "1";
        }
        updateTLInfo();
    } catch(e) {}
}

const priceInput = document.getElementById('price-input');
const currencySelect = document.getElementById('currency-select');

function updateTLInfo() {
    const symbol = currencySelect.value === 'USD' ? '$' : '₺';
    document.getElementById('price-symbol').textContent = symbol;
    if(currencySelect.value === 'USD' && activeUSDQuote) {
        const usd = parseLocaleNumber(priceInput.value);
        if(!isNaN(usd)) {
            document.getElementById('tl-info').textContent = `≃ ₺${(usd * activeUSDQuote).toLocaleString('tr-TR', {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
            return;
        }
    }
    document.getElementById('tl-info').textContent = "";
}

priceInput.addEventListener('input', updateTLInfo);
currencySelect.addEventListener('change', updateTLInfo);
fetchCurrency();

// Global file accumulator
const fileQueue = new DataTransfer();

function previewImages(input) {
    const preview = document.getElementById('new-preview');
    
    if (input.files) {
        [...input.files].forEach(file => {
            fileQueue.items.add(file);
            
            const reader = new FileReader();
            reader.onload = (e) => {
                const div = document.createElement('div');
                div.className = 'image-preview-slot border-primary shadow-2xl ring-4 ring-primary/5 animate-fade-in relative';
                div.innerHTML = `
                    <img src="${e.target.result}" class="w-full h-full object-cover">
                    <div class="absolute inset-0 bg-emerald-600/20 pointer-events-none border-4 border-emerald-500 rounded-[24px]"></div>
                `;
                preview.appendChild(div);
            };
            reader.readAsDataURL(file);
        });
        
        // Sync the internal input files with our cumulative queue
        input.files = fileQueue.files;
    }
}

// Renk Yönetimi Başlatılıyor
const hexPicker = document.getElementById('color-hex-picker');
const hexText = document.getElementById('color-hex-text');
const colorNameInput = document.querySelector('input[name="color"]');

const colorNameMap = {
    'siyah': '#000000', 'beyaz': '#FFFFFF', 'gri': '#808080', 'mavi': '#0000FF',
    'kırmızı': '#FF0000', 'yeşil': '#008000', 'sarı': '#FFFF00', 'turuncu': '#FFA500',
    'mor': '#800080', 'pembe': '#FFC0CB', 'altın': '#FFD700', 'gümüş': '#C0C0C0',
    'naturel': '#E3D9C6', 'antrasit': '#2F2F2F', 'titanyum': '#878681', 'bronz': '#CD7F32',
    'lacivert': '#000080', 'turkuaz': '#40E0D0', 'bej': '#F5F5DC', 'haki': '#BDB76B',
    'bordo': '#800000', 'lila': '#C8A2C8', 'kahverengi': '#A52A2A', 'fildişi': '#FFFFF0',
    'safir': '#0F52BA', 'zümrüt': '#50C878', 'yakut': '#E0115F', 'kehribar': '#FFBF00',
    'lavanta': '#E6E6FA', 'mercan': '#FF7F50', 'somon': '#FA8072', 'fuşya': '#FF00FF',
    'mürdüm': '#4E0E2E', 'vizon': '#A28F85', 'hardal': '#FFDB58', 'petrol': '#005F6B'
};

// HEX to RGB dönüştürücü
function hexToRgb(hex) {
    if(!hex.startsWith('#')) hex = '#' + hex;
    if(hex.length === 4) {
        hex = '#' + hex[1] + hex[1] + hex[2] + hex[2] + hex[3] + hex[3];
    }
    return {
        r: parseInt(hex.slice(1, 3), 16),
        g: parseInt(hex.slice(3, 5), 16),
        b: parseInt(hex.slice(5, 7), 16)
    };
}

// İki renk arasındaki mesafeyi hesapla (Euclidean distance)
function colorDistance(r1, g1, b1, r2, g2, b2) {
    return Math.sqrt(
        Math.pow(r1 - r2, 2) +
        Math.pow(g1 - g2, 2) +
        Math.pow(b1 - b2, 2)
    );
}

function hexToColorName(hex) {
    const targetRgb = hexToRgb(hex);
    let closestName = "";
    let minDistance = Infinity;

    // 1. Önce tam eşleşme var mı bak
    for (const [name, hval] of Object.entries(colorNameMap)) {
        if (hval.toUpperCase() === hex.toUpperCase()) return name.charAt(0).toUpperCase() + name.slice(1);
    }

    // 2. Haritadaki renklerden en yakını bul
    for (const [name, hval] of Object.entries(colorNameMap)) {
        const rgb = hexToRgb(hval);
        const dist = colorDistance(targetRgb.r, targetRgb.g, targetRgb.b, rgb.r, rgb.g, rgb.b);
        if (dist < minDistance) {
            minDistance = dist;
            closestName = name;
        }
    }

    // Mesafe çok uzak değilse ismi döndür (Örn: 100 birimlik mesafe toleransı)
    if (minDistance < 80) {
        let prefix = "";
        // Parlaklık analizi ile detaylandır
        const luminance = (0.299 * targetRgb.r + 0.587 * targetRgb.g + 0.114 * targetRgb.b) / 255;
        if (luminance < 0.3) prefix = "Koyu ";
        else if (luminance > 0.7) prefix = "Açık ";
        
        return prefix + closestName.charAt(0).toUpperCase() + closestName.slice(1);
    }

    // Çok farklı bir renkse HSL analizi yap
    return genericHexToName(targetRgb.r, targetRgb.g, targetRgb.b);
}

function genericHexToName(r, g, b) {
    const rf = r / 255, gf = g / 255, bf = b / 255;
    const max = Math.max(rf, gf, bf), min = Math.min(rf, gf, bf);
    let h, s, l = (max + min) / 2;
    if (max === min) h = s = 0; else {
        const d = max - min;
        s = l > 0.5 ? d / (2 - max - min) : d / (max + min);
        switch (max) {
            case rf: h = ((gf - bf) / d + (gf < bf ? 6 : 0)) / 6; break;
            case gf: h = ((bf - rf) / d + 2) / 6; break;
            case bf: h = ((rf - gf) / d + 4) / 6; break;
        }
    }
    h = Math.round(h * 360);
    s = Math.round(s * 100);
    l = Math.round(l * 100);

    if (s < 12) { 
        if (l < 15) return 'Siyah'; 
        if (l > 85) return 'Beyaz'; 
        return 'Gri'; 
    }
    
    let name = 'Bilinmeyen';
    if (h < 20 || h > 340) name = 'Kırmızı';
    else if (h < 50) name = 'Turuncu';
    else if (h < 75) name = 'Sarı';
    else if (h < 155) name = 'Yeşil';
    else if (h < 200) name = 'Turkuaz';
    else if (h < 270) name = 'Mavi';
    else if (h < 300) name = 'Mor';
    else name = 'Pembe';
    
    let prefix = '';
    if (l < 35) prefix = 'Koyu ';
    else if (l > 75) prefix = 'Açık ';
    
    return prefix + name;
}

// 1. PICKER -> İSİM & TEXT
if(hexPicker) {
    hexPicker.addEventListener('input', (e) => {
        const hex = e.target.value.toUpperCase();
        if(hexText) hexText.value = hex;
        if(colorNameInput) colorNameInput.value = hexToColorName(hex);
    });
}

// 2. İSİM -> PICKER & TEXT
if(colorNameInput) {
    colorNameInput.addEventListener('input', (e) => {
        let val = e.target.value.toLowerCase().trim();
        if(val.startsWith('#') && (val.length === 4 || val.length === 7)) {
            if(hexPicker) hexPicker.value = val;
            if(hexText) hexText.value = val.toUpperCase();
        } 
        else if (colorNameMap[val]) {
            const mHex = colorNameMap[val];
            if(hexPicker) hexPicker.value = mHex;
            if(hexText) hexText.value = mHex.toUpperCase();
        }
    });
}

// 3. HEX KODU -> PICKER & İSİM
if(hexText) {
    hexText.addEventListener('input', (e) => {
        let val = e.target.value;
        if(!val.startsWith('#')) val = '#' + val;
        if(val.length === 7 || val.length === 4) {
            try {
                if(hexPicker) hexPicker.value = val;
                if(colorNameInput) colorNameInput.value = hexToColorName(val);
            } catch(err) {}
        }
    });
}

// 4. STOK DURUMUNA GÖRE FİYAT KONTROLÜ
const stockInput = document.getElementById('stock-input');
const priceLockOverlay = document.getElementById('price-lock-overlay');
const isQuoteOnly = document.getElementById('is-quote-only');
const isOutOfStockManual = document.getElementById('is-out-of-stock');
const lockText = document.getElementById('lock-text');

function updatePriceFieldState() {
    const stock = parseInt(stockInput.value) || 0;
    const forceQuote = isQuoteOnly.checked;
    const forceOutOfStock = isOutOfStockManual.checked;

    if (forceQuote || forceOutOfStock || stock <= 0) {
        priceInput.readOnly = true;
        priceInput.classList.add('opacity-10');
        priceLockOverlay.classList.remove('opacity-0', 'pointer-events-none');
        
        if (forceQuote) {
            lockText.textContent = "TEKLİF MODU - FİYAT GEREKMEZ";
            priceInput.required = false;
        } else {
            lockText.textContent = "STOK YOK - TEKLİF AL MODU";
            priceInput.required = false;
        }
    } else {
        priceInput.readOnly = false;
        priceInput.classList.remove('opacity-10');
        priceLockOverlay.classList.add('opacity-0', 'pointer-events-none');
        priceInput.required = true;
    }
    updateTLInfo();
}

    if(stockInput && priceInput && isQuoteOnly && isOutOfStockManual) {
        stockInput.addEventListener('input', updatePriceFieldState);
        isQuoteOnly.addEventListener('change', updatePriceFieldState);
        isOutOfStockManual.addEventListener('change', updatePriceFieldState);
        // İlk yüklemede çalıştır
        updatePriceFieldState();
    }

    // BASKI YÖNETİMİ JS
    const initialPrintSettings = <?= json_encode($print_settings) ?>;
    let typeCount = 0;

    const printingPresets = {
        "teknolojik": {
            "UV Baskı": {
                "note": "Powerbank/VIP Set için UV Baskı",
                "tiers": [
                    { "label": "Tek Yön (LOGO)", "min": 1, "max": 30, "price": 1000, "type": "fixed" },
                    { "label": "Tek Yön (LOGO)", "min": 31, "max": 9999, "price": 35, "type": "unit" },
                    { "label": "Çift Yön (LOGO)", "min": 1, "max": 30, "price": 2000, "type": "fixed" },
                    { "label": "Çift Yön (LOGO)", "min": 31, "max": 9999, "price": 70, "type": "unit" }
                ]
            },
            "Lazer Baskı": {
                "note": "Powerbank için Lazer Baskı",
                "tiers": [
                    { "label": "Tek Yön (LOGO)", "min": 1, "max": 50, "price": 750, "type": "fixed" },
                    { "label": "Tek Yön (LOGO)", "min": 51, "max": 9999, "price": 10, "type": "unit" }
                ]
            }
        },
        "kalem": {
            "Lazer Baskı": {
                "note": "Metal Kalem için Lazer Baskı",
                "tiers": [
                    { "label": "Tek Yön (LOGO)", "min": 1, "max": 100, "price": 600, "type": "fixed" },
                    { "label": "Tek Yön (LOGO)", "min": 101, "max": 9999, "price": 4, "type": "unit" }
                ]
            }
        },
        "ajanda": {
            "UV Baskı": {
                "note": "Ajanda/Defter Kapak UV Baskı",
                "tiers": [
                    { "label": "Tek Yön (LOGO)", "min": 1, "max": 30, "price": 1000, "type": "fixed" },
                    { "label": "Tek Yön (LOGO)", "min": 31, "max": 9999, "price": 40, "type": "unit" }
                ]
            },
            "Sıcak Baskı": {
                "note": "Gofre/Sıcak Baskı Uygulama",
                "tiers": [
                    { "label": "Tek Yön (LOGO)", "min": 1, "max": 100, "price": 1500, "type": "fixed" },
                    { "label": "Tek Yön (LOGO)", "min": 101, "max": 9999, "price": 10, "type": "unit" }
                ]
            }
        }
    };

    function applyPreset(key) {
        if (!key) return;
        if (!confirm('Mevcut baskı ayarlarınız silinecek ve seçilen profil uygulanacak. Onaylıyor musunuz?')) return;
        
        const preset = printingPresets[key];
        document.getElementById('print-types-container').innerHTML = '';
        
        Object.entries(preset).forEach(([name, config]) => {
            addPrintType({
                name: name,
                enabled: true,
                note: config.note,
                tiers: config.tiers
            });
        });
    }

    function addPrintType(data = null) {
        const container = document.getElementById('print-types-container');
        const id = typeCount++;
        const typeName = data ? data.name : '';
        const enabled = data ? data.enabled : true;
        const note = data ? data.note : '';

        const div = document.createElement('div');
        div.className = 'p-8 bg-slate-50/50 border border-slate-100 rounded-[2rem] space-y-6 relative group/type anim-slide';
        div.id = `print-type-${id}`;
        div.innerHTML = `
            <button type="button" onclick="removePrintType(${id})" class="absolute top-8 right-8 text-slate-300 hover:text-red-500 transition-colors">
                <span class="material-symbols-outlined">delete</span>
            </button>
            
            <div class="flex flex-col md:flex-row gap-6 items-center">
                <div class="input-group flex-1 bg-white">
                    <label>Baskı Türü Adı</label>
                    <select name="print_type_name[${id}]" required class="w-full bg-transparent outline-none font-bold text-slate-700">
                        <option value="">Seçiniz...</option>
                        ${["UV Baskı", "Lazer Baskı", "Tampon Baskı", "Serigrafi Baskı", "Nakış", "DTF Baskı", "Sıcak Baskı", "Gofre Baskı", "Süblimasyon Baskı", "Transfer Baskı"].map(t => `<option value="${t}" ${t === typeName ? 'selected' : ''}>${t}</option>`).join('')}
                        ${typeName && !["UV Baskı", "Lazer Baskı", "Tampon Baskı", "Serigrafi Baskı", "Nakış", "DTF Baskı", "Sıcak Baskı", "Gofre Baskı", "Süblimasyon Baskı", "Transfer Baskı"].includes(typeName) ? `<option value="${typeName}" selected>${typeName}</option>` : ''}
                        <option value="custom">-- ÖZEL (YAZINIZ) --</option>
                    </select>
                </div>
                <div class="input-group flex-[2] bg-white">
                    <label>Baskı Türü Notu (Opsiyonel)</label>
                    <input type="text" name="print_type_note[${id}]" value="${note}" placeholder="Bu türe özel notlar...">
                </div>
                <label class="flex items-center cursor-pointer px-6 py-4 bg-white rounded-2xl border border-slate-100">
                    <input type="checkbox" name="print_type_enabled[${id}]" value="1" class="sr-only peer" ${enabled ? 'checked' : ''}>
                    <div class="relative w-10 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-primary"></div>
                    <span class="ml-3 text-[10px] font-black text-slate-400 uppercase tracking-widest">AKTİF</span>
                </label>
            </div>

            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <h4 class="text-[10px] font-black uppercase text-slate-400 tracking-[0.2em]">Fiyatlandırma Kademeleri (Tiers)</h4>
                    <button type="button" onclick="addTier(${id})" class="text-[10px] font-black text-primary flex items-center gap-1 hover:underline">
                        <span class="material-symbols-outlined text-xs">add</span> KADEME EKLE
                    </button>
                </div>
                
                <div id="tiers-container-${id}" class="space-y-3">
                    <!-- Tiers JS ile dolacak -->
                </div>
            </div>
        `;
        container.appendChild(div);

        if (data && data.tiers) {
            data.tiers.forEach(tier => addTier(id, tier));
        } else if (!data) {
            addTier(id);
        }
    }

    function addTier(typeId, data = null) {
        const container = document.getElementById(`tiers-container-${typeId}`);
        const label = data ? data.label : 'Tek Yön (LOGO)';
        const min = data ? data.min : 1;
        const max = data ? data.max : 999999;
        const price = data ? data.price : 0;
        const type = data ? data.type : 'fixed';

        const div = document.createElement('div');
        div.className = 'grid grid-cols-1 md:grid-cols-12 gap-4 items-end bg-white p-4 rounded-xl border border-slate-100 shadow-sm relative group/tier';
        div.innerHTML = `
            <div class="md:col-span-3">
                <label class="text-[9px] font-black text-slate-400 uppercase mb-1 block">Uygulama (Etiket)</label>
                <select name="tier_label[${typeId}][]" class="w-full text-xs font-bold border-b border-slate-100 outline-none focus:border-primary bg-transparent">
                    <option value="">Seçiniz...</option>
                    ${["Tek Yön (LOGO)", "Çift Yön (LOGO)", "Özel İsim", "Logo + İsim", "Tek Yön Tek Renk", "Çift Yön Tek Renk"].map(l => `<option value="${l}" ${l === label ? 'selected' : ''}>${l}</option>`).join('')}
                    ${label && !["Tek Yön (LOGO)", "Çift Yön (LOGO)", "Özel İsim", "Logo + İsim", "Tek Yön Tek Renk", "Çift Yön Tek Renk"].includes(label) ? `<option value="${label}" selected>${label}</option>` : ''}
                </select>
            </div>
            <div class="md:col-span-2">
                <label class="text-[9px] font-black text-slate-400 uppercase mb-1 block">Min Adet</label>
                <input type="number" name="tier_min[${typeId}][]" value="${min}" class="w-full text-xs font-bold border-b border-slate-100 outline-none focus:border-primary">
            </div>
            <div class="md:col-span-2">
                <label class="text-[9px] font-black text-slate-400 uppercase mb-1 block">Max Adet</label>
                <input type="number" name="tier_max[${typeId}][]" value="${max}" class="w-full text-xs font-bold border-b border-slate-100 outline-none focus:border-primary">
            </div>
            <div class="md:col-span-2">
                <label class="text-[9px] font-black text-slate-400 uppercase mb-1 block">Fiyat</label>
                <input type="number" step="0.01" name="tier_price[${typeId}][]" value="${price}" class="w-full text-xs font-bold border-b border-slate-100 outline-none focus:border-primary">
            </div>
            <div class="md:col-span-2">
                <label class="text-[9px] font-black text-slate-400 uppercase mb-1 block">Tür</label>
                <select name="tier_type[${typeId}][]" class="w-full text-xs font-bold border-b border-slate-100 outline-none focus:border-primary bg-transparent">
                    <option value="fixed" ${type === 'fixed' ? 'selected' : ''}>SABİT (TOPLAM)</option>
                    <option value="unit" ${type === 'unit' ? 'selected' : ''}>BİRİM (ADET)</option>
                </select>
            </div>
            <div class="md:col-span-1 flex justify-center">
                <button type="button" onclick="this.parentElement.parentElement.remove()" class="text-slate-300 hover:text-red-500 transition-colors">
                    <span class="material-symbols-outlined text-sm">close</span>
                </button>
            </div>
        `;
        container.appendChild(div);
    }

    function removePrintType(id) {
        document.getElementById(`print-type-${id}`).remove();
    }

    window.addEventListener('DOMContentLoaded', () => {
        if (initialPrintSettings && initialPrintSettings.types) {
            Object.entries(initialPrintSettings.types).forEach(([name, config]) => {
                addPrintType({
                    name: name,
                    enabled: config.enabled,
                    note: config.note || '',
                    tiers: config.tiers
                });
            });
        }
    });
</script>
</body>
</html>
