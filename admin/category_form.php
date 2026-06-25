<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once "../core/config.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = $id > 0 ? "Güncelleme" : "Yeni Kategori";
$cat = null;

if ($id > 0) {
    $res = $conn->query("SELECT * FROM categories WHERE id = $id");
    $cat = $res->fetch_assoc();
}

$new_quotes = $conn->query("SELECT COUNT(*) as count FROM quote_requests WHERE status='yeni'")->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="tr" translate="no">
<head>
    <meta name="google" content="notranslate">
    <meta name="notranslate" content="true">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YNTech | Kategori <?= $action ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#006492',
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
        .yn-main { flex: 1; padding: 40px; }
        
        .glass-panel {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 1);
            border-radius: 40px;
            box-shadow: 0 40px 100px -20px rgba(0, 100, 146, 0.08);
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
            box-shadow: 0 10px 30px -10px rgba(0, 100, 146, 0.15);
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
        .input-group input::placeholder { color: #cbd5e1; }

        .image-zone {
            @apply flex flex-col md:flex-row items-center gap-8 p-10 rounded-[2.5rem] bg-slate-50 border border-slate-100 transition-all;
        }
        .image-zone:hover { @apply border-primary/20 bg-white; }

        .action-button {
            background: #006492;
            color: white;
            padding: 20px 40px;
            border-radius: 24px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 0.1em;
            display: flex;
            align-items: center;
            gap: 12px;
            transition: all 0.3s;
            box-shadow: 0 10px 30px rgba(0, 100, 146, 0.2);
        }
        .action-button:hover { background: #004e72; transform: translateY(-3px); box-shadow: 0 15px 40px rgba(0, 100, 146, 0.3); }

        .floating-save { position: fixed; bottom: 40px; right: 40px; z-index: 50; }
    </style>
</head>
<body>

<div class="yn-container">
    <?php $page = 'categories'; require 'sidebar.php'; ?>

    <main class="yn-main">
        <form action="crud.php?action=<?= $id > 0 ? 'edit_category' : 'add_category' ?>" method="POST" enctype="multipart/form-data">
        
        <?php if($id > 0): ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="current_img" value="<?= htmlspecialchars($cat['img']) ?>">
        <?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">

        <div class="max-w-5xl mx-auto space-y-12 pb-32">
            
            <!-- Header Section -->
            <header class="flex items-end justify-between px-6">
                <div>
                    <div class="flex items-center gap-3 text-primary mb-4 font-black text-xs uppercase tracking-widest">
                        <span class="w-8 h-[2px] bg-primary"></span> 
                        Kategori Mimarisi
                    </div>
                    <h1 class="text-4xl font-black text-slate-800 tracking-tighter">
                        <?= $cat ? mb_strtoupper(htmlspecialchars($cat['title'])) : 'YENİ KATEGORİ' ?>
                    </h1>
                </div>
            </header>

            <div class="space-y-10">
                
                <!-- Main Identity Panel -->
                <div class="glass-panel p-12">
                    <div class="mb-10 flex items-center justify-between">
                        <h2 class="text-2xl font-black text-slate-800">Kategori Kimliği</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="md:col-span-2">
                            <div class="input-group">
                                <label>Kategori Başlığı</label>
                                <input type="text" name="title" required value="<?= $cat ? htmlspecialchars($cat['title']) : '' ?>" placeholder="Örn: Akıllı Teknolojiler" <?= $id > 0 ? 'readonly' : '' ?> class="<?= $id > 0 ? 'bg-slate-100/50 cursor-not-allowed text-slate-400' : '' ?>">
                            </div>
                        </div>
                        <div>
                            <div class="input-group">
                                <label>İkon (Material Symbol)</label>
                                <div class="flex items-center gap-3">
                                    <span class="material-symbols-outlined text-slate-300 notranslate" translate="no">stars</span>
                                    <input type="text" name="icon" required value="<?= $cat ? htmlspecialchars($cat['icon']) : '' ?>" placeholder="Örn: memory" <?= $id > 0 ? 'readonly' : '' ?> class="<?= $id > 0 ? 'bg-slate-100/50 cursor-not-allowed text-slate-400' : '' ?>">
                                </div>
                            </div>
                        </div>
                        <div>
                            <div class="input-group">
                                <label>Bağlantı Adresi (Slug)</label>
                                <input type="text" name="url_slug" value="<?= $cat ? htmlspecialchars($cat['url_slug']) : '' ?>" placeholder="Boş bırakılırsa otomatik türetilir" <?= $id > 0 ? 'readonly' : '' ?> class="<?= $id > 0 ? 'bg-slate-100/50 cursor-not-allowed text-slate-400' : '' ?>">
                            </div>
                        </div>

                        <div class="md:col-span-2 mt-4">
                            <label class="text-[10px] font-black uppercase text-slate-400 mb-4 block tracking-widest">Kategori Görseli</label>
                            <!-- Integrated Image Box -->
                            <div class="bg-slate-50/50 rounded-[2.5rem] border border-slate-100 p-8 flex flex-col md:flex-row items-center gap-10">
                                <div class="relative group">
                                    <div class="w-32 h-32 rounded-3xl bg-white border border-slate-200 overflow-hidden shadow-sm p-1 relative shrink-0 transition-transform group-hover:scale-105">
                                        <img id="img-preview" src="<?= $cat && $cat['img'] ? '../'.$cat['img'] : 'https://placehold.co/200x200?text=YN' ?>" class="w-full h-full object-cover rounded-2xl">
                                    </div>
                                    <div class="absolute -top-2 -right-2 w-5 h-5 rounded-full bg-emerald-500 border-4 border-white shadow-lg"></div>
                                </div>
                                <div class="flex-1 space-y-5 text-center md:text-left">
                                    <div>
                                        <h4 class="text-sm font-black text-slate-800 mb-1">Kategori İkonu</h4>
                                        <p class="text-[10px] font-bold text-slate-400 uppercase tracking-widest leading-relaxed">Yeni bir PNG veya JPG dosya seçin</p>
                                    </div>
                                    <label class="inline-flex items-center gap-3 px-8 py-4 bg-primary text-white rounded-2xl font-black text-[10px] uppercase tracking-widest cursor-pointer hover:bg-sky-600 transition-all shadow-lg shadow-primary/20 group">
                                        <span class="material-symbols-outlined text-sm notranslate group-hover:rotate-12 transition-transform" translate="no">upload_file</span>
                                        DOSYA SEÇ
                                        <input type="file" name="img_file" class="hidden" onchange="document.getElementById('img-preview').src = window.URL.createObjectURL(this.files[0])">
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SEO Panel -->
                <div class="glass-panel p-12">
                    <div class="mb-10 flex items-center gap-4">
                        <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center">
                            <span class="material-symbols-outlined notranslate" translate="no">search</span>
                        </div>
                        <h2 class="text-2xl font-black text-slate-800">Arama Optimizasyonu</h2>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                        <div class="md:col-span-2">
                            <div class="input-group">
                                <label>SEO Açıklaması (Meta Description)</label>
                                <textarea name="meta_description" rows="3" placeholder="Arama sonuçlarında görünecek açıklama metni..."><?= $cat ? htmlspecialchars($cat['meta_description']) : '' ?></textarea>
                            </div>
                        </div>
                        <div class="md:col-span-2">
                            <div class="input-group">
                                <label>SEO Anahtar Kelimeler</label>
                                <input type="text" name="meta_keywords" value="<?= $cat ? htmlspecialchars($cat['meta_keywords']) : '' ?>" placeholder="teknoloji, mobil, aksesuar">
                            </div>
                        </div>
                    </div>
                </div>

            </div>

            <!-- Standard Action Bar -->
            <div class="flex items-center justify-end gap-6 pt-12 border-t border-slate-100">
                <a href="index.php?page=categories" class="px-10 py-5 rounded-2xl bg-white border border-slate-200 text-slate-400 font-black text-xs uppercase tracking-widest hover:text-red-500 transition-all">Vazgeç</a>
                <button type="submit" class="action-button">
                    <span class="material-symbols-outlined notranslate" translate="no">task_alt</span>
                    Kategoriyi Kaydet
                </button>
            </div>

        </div>
        </form>
    </main>
</div>

</body>
</html>

