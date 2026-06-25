<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once "../core/config.php";

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$action = $id > 0 ? "Güncelleme" : "Yeni Slider";
$slider = null;

if ($id > 0) {
    $res = $conn->query("SELECT * FROM slider_items WHERE id = $id");
    $slider = $res->fetch_assoc();
}
?>
<!DOCTYPE html>
<html lang="tr" translate="no">
<head>
    <meta name="google" content="notranslate">
    <meta name="notranslate" content="true">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YNTech | Slider <?= $action ?></title>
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
        
        .type-selector label {
            @apply flex-1 p-4 rounded-2xl border-2 border-slate-50 bg-slate-50 text-center transition-all cursor-pointer;
        }
        .type-selector label:has(input:checked) {
            @apply border-primary bg-white ring-8 ring-primary/5 scale-105;
        }
        .type-selector label input:checked + span {
            background: #006492;
            color: white;
            border-color: #006492;
            box-shadow: 0 4px 12px rgba(0,100,146,0.3);
        }
        .type-selector span {
            display: inline-block;
            padding: 10px 20px;
            border-radius: 12px;
            border: 2px solid #e2e8f0;
            color: #94a3b8;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }
    </style>
</head>
<body>

<div class="yn-container">
    <?php $page = 'sliders'; require 'sidebar.php'; ?>

    <main class="yn-main">
        <form action="crud.php?action=<?= $id > 0 ? 'edit_slider' : 'add_slider' ?>" method="POST" enctype="multipart/form-data">
        
        <?php if($id > 0): ?>
            <input type="hidden" name="id" value="<?= $id ?>">
            <input type="hidden" name="current_img" value="<?= htmlspecialchars($slider['image_path']) ?>">
        <?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">

        <div class="max-w-6xl mx-auto space-y-12 pb-32">
            
            <!-- Header Section -->
            <header class="flex items-end justify-between px-6">
                <div>
                    <div class="flex items-center gap-3 text-primary mb-4 font-black text-xs uppercase tracking-widest">
                        <span class="w-8 h-[2px] bg-primary"></span> 
                        Görsel İletişim & Pazarlama
                    </div>
                    <h1 class="text-4xl font-black text-slate-800 tracking-tighter">
                        <?= $slider ? 'SLIDER DÜZENLEME' : 'YENİ SLIDER OLUŞTUR' ?>
                    </h1>
                </div>
            </header>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10">
                <div class="lg:col-span-8">
                    <!-- Content Panel -->
                    <div class="glass-panel p-12">
                        <div class="mb-10 flex items-center justify-between">
                            <h2 class="text-2xl font-black text-slate-800">Slider İçerik Yönetimi</h2>
                            <div class="flex gap-4 type-selector">
                                <label class="cursor-pointer">
                                    <input type="radio" name="slider_type" value="main" class="hidden" <?= (!$slider || $slider['slider_type'] == 'main') ? 'checked' : '' ?>>
                                    <span class="text-[10px] font-black uppercase tracking-widest">Ana Slider</span>
                                </label>
                                <label class="cursor-pointer">
                                    <input type="radio" name="slider_type" value="side" class="hidden" <?= ($slider && $slider['slider_type'] == 'side') ? 'checked' : '' ?>>
                                    <span class="text-[10px] font-black uppercase tracking-widest">İkili / Kampanya</span>
                                </label>
                            </div>
                        </div>

                        <div class="space-y-10">
                            <!-- Form Fields -->
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                                <div class="md:col-span-2">
                                    <div class="input-group">
                                        <label>Ürün / Kampanya Başlığı</label>
                                        <input type="text" name="title" id="inp-title" required value="<?= $slider ? htmlspecialchars($slider['title']) : '' ?>" placeholder="Örn: Titan Charge" oninput="updatePreview()">
                                    </div>
                                </div>
                                <div class="md:col-span-2">
                                    <div class="input-group">
                                        <label>Alt Bilgi / Açıklama (Hover)</label>
                                        <input type="text" name="subtitle" id="inp-subtitle" value="<?= $slider ? htmlspecialchars($slider['subtitle']) : '' ?>" placeholder="Örn: 20.000mAh Ultra hızlı..." oninput="updatePreview()">
                                    </div>
                                </div>
                                <div>
                                    <div class="input-group">
                                        <label>Buton Metni</label>
                                        <input type="text" name="button_text" id="inp-btn-text" value="<?= $slider ? htmlspecialchars($slider['button_text']) : '' ?>" placeholder="ÜRÜNÜ GÖR" oninput="updatePreview()">
                                    </div>
                                </div>
                                <div>
                                    <div class="input-group">
                                        <label>Buton Linki</label>
                                        <input type="text" name="button_link" value="<?= $slider ? htmlspecialchars($slider['button_link']) : '' ?>" placeholder="urun-slug">
                                    </div>
                                </div>
                            </div>

                            <div class="pt-10 space-y-10 border-t border-slate-100">
                                <h3 class="text-xs font-black uppercase text-slate-400 tracking-widest">Slider Ana Görseli</h3>
                                
                                <div class="bg-slate-50/50 rounded-[3rem] border border-slate-100 p-10 flex flex-col md:flex-row items-center gap-12">
                                    <div class="relative group">
                                        <div class="w-40 h-52 rounded-[2rem] bg-white border border-slate-200 overflow-hidden shadow-lg p-1.5 shrink-0 transition-transform group-hover:scale-105">
                                            <img id="img-preview" src="<?= $slider && $slider['image_path'] ? '../'.$slider['image_path'] : 'https://placehold.co/400x500?text=Dosya Seçin' ?>" class="w-full h-full object-cover rounded-[1.5rem]" onload="document.getElementById('prev-img').src = this.src">
                                        </div>
                                    </div>
                                    <div class="flex-1 space-y-6">
                                        <div class="space-y-2">
                                            <h4 class="text-xl font-black text-slate-800">Görsel Seçimi</h4>
                                            <p class="text-[11px] font-bold text-slate-400 uppercase tracking-[0.1em] leading-relaxed">Yüksek çözünürlüklü bir PNG veya JPG yükleyiniz.</p>
                                        </div>
                                        <label class="inline-flex items-center gap-4 px-10 py-5 bg-slate-900 text-white rounded-2xl font-black text-[11px] uppercase tracking-widest cursor-pointer hover:bg-slate-800 transition-all shadow-2xl group">
                                            <span class="material-symbols-outlined text-sm notranslate group-hover:-translate-y-1 transition-transform" translate="no">add_photo_alternate</span>
                                            DOSYAYI DEĞİŞTİR
                                            <input type="file" name="img_file" class="hidden" onchange="const f = this.files[0]; if(f){ const url=window.URL.createObjectURL(f); document.getElementById('img-preview').src = url; document.getElementById('prev-img').src = url; }">
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="lg:col-span-4">
                    <div class="sticky top-24 space-y-10">
                        <!-- Live Preview Card -->
                        <div class="glass-panel p-8 relative overflow-hidden bg-slate-50 border-2 border-dashed border-slate-200">
                             <p class="text-[10px] font-black text-slate-300 uppercase tracking-widest mb-6 px-2">Anlık Önizleme (Canlı)</p>
                             
                             <div class="flex items-center justify-center p-4">
                                <div id="preview-card" class="w-full max-w-[320px] aspect-[4/5] rounded-[2.5rem] bg-slate-900 relative overflow-hidden shadow-2xl transition-all duration-700 ease-in-out border border-white/10 group/prev-inner">
                                    <img id="prev-img" src="<?= $slider && $slider['image_path'] ? '../'.$slider['image_path'] : 'https://placehold.co/400x500?text=Görsel' ?>" class="absolute inset-0 w-full h-full object-cover opacity-50 transition-transform duration-1000 group-hover/prev-inner:scale-110">
                                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/20 to-transparent p-10 flex flex-col justify-end transition-all duration-500 group-hover/prev-inner:pb-12">
                                        <span id="prev-badge" class="inline-block px-3 py-1 rounded-full text-[9px] font-black text-white uppercase tracking-[0.2em] mb-4 self-start backdrop-blur-md border border-white/10 shadow-xl">ROZET</span>
                                        <h3 id="prev-title" class="text-2xl font-black text-white mb-2 leading-[1.1] tracking-tighter">Başlık Buraya</h3>
                                        <p id="prev-subtitle" class="text-slate-400 text-[11px] font-bold uppercase tracking-wider mb-5 opacity-0 translate-y-4 group-hover/prev-inner:opacity-100 group-hover/prev-inner:translate-y-0 transition-all duration-500">Hover ile görünür.</p>
                                        <div id="prev-btn" class="inline-flex items-center gap-3 text-white font-black text-[10px] uppercase tracking-[0.2em] opacity-80">
                                            <span class="border-b-2 border-primary/40 pb-1">BUTON</span>
                                            <span class="material-symbols-outlined text-sm text-primary transition-transform group-hover/prev-inner:translate-x-2">arrow_right_alt</span>
                                        </div>
                                    </div>
                                </div>
                             </div>

                             <div id="prev-hero-info" class="mt-6 p-4 rounded-2xl bg-white border border-slate-100 text-[10px] font-bold text-slate-400 uppercase hidden">
                                <span class="text-primary block mb-1">Not:</span>
                                Ana slider modunda başlıklar devasa (Hero H1) boyutlarda sergilenir.
                             </div>
                        </div>

                        <!-- Settings Panel -->
                        <div id="badge-section" class="glass-panel p-10 space-y-10 bg-slate-900 border-slate-900 text-white shadow-2xl">
                             <div class="flex items-center gap-4 text-sky-400">
                                <span class="material-symbols-outlined notranslate" translate="no">label_important</span>
                                <h3 class="text-[10px] font-black uppercase tracking-[0.2em]">Etiket & Sticker</h3>
                            </div>
                            <div class="space-y-8">
                                <div class="bg-white/5 rounded-2xl p-6 border border-white/10">
                                    <label class="text-[9px] font-black uppercase text-white/40 mb-3 block tracking-widest">Etiket Metni</label>
                                    <input type="text" name="badge_text" value="<?= $slider ? htmlspecialchars($slider['badge_text']) : '' ?>" 
                                           class="w-full bg-transparent font-black text-xl outline-none" placeholder="%20 İndirim">
                                </div>
                                <div class="bg-white/5 rounded-2xl p-6 border border-white/10">
                                    <label class="text-[9px] font-black uppercase text-white/40 mb-3 block tracking-widest">Renk</label>
                                    <select name="badge_class" class="w-full bg-transparent font-bold text-sm outline-none cursor-pointer">
                                        <option value="" <?= ($slider && $slider['badge_class'] == '') ? 'selected' : '' ?> class="text-slate-900">Varsayılan (Siyah)</option>
                                        <option value="bg-sky-500" <?= ($slider && $slider['badge_class'] == 'bg-sky-500') ? 'selected' : '' ?> class="text-slate-900">Okyanus Mavisi</option>
                                        <option value="bg-orange-500" <?= ($slider && $slider['badge_class'] == 'bg-orange-500') ? 'selected' : '' ?> class="text-slate-900">Enerjik Turuncu</option>
                                        <option value="bg-purple-500" <?= ($slider && $slider['badge_class'] == 'bg-purple-500') ? 'selected' : '' ?> class="text-slate-900">Asil Mor</option>
                                        <option value="bg-emerald-500" <?= ($slider && $slider['badge_class'] == 'bg-emerald-500') ? 'selected' : '' ?> class="text-slate-900">Doğa Yeşili</option>
                                        <option value="bg-red-500" <?= ($slider && $slider['badge_class'] == 'bg-red-500') ? 'selected' : '' ?> class="text-slate-900">Dikkat Kırmızısı</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Management Panel -->
                        <div class="glass-panel p-10 space-y-6">
                            <div class="input-group">
                                <label>Durum & Sıra</label>
                                <div class="flex gap-4">
                                    <select name="is_active" class="flex-1">
                                        <option value="1" <?= (!$slider || $slider['is_active'] == 1) ? 'selected' : '' ?>>Yayında</option>
                                        <option value="0" <?= ($slider && $slider['is_active'] == 0) ? 'selected' : '' ?>>Gizli</option>
                                    </select>
                                    <input type="number" name="sort_order" class="w-24" value="<?= $slider ? intval($slider['sort_order']) : 0 ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Standard Action Bar -->
            <div class="flex items-center justify-end gap-6 pt-12 border-t border-slate-100">
                <a href="index.php?page=sliders" class="px-10 py-5 rounded-2xl bg-white border border-slate-200 text-slate-400 font-black text-xs uppercase tracking-widest hover:text-red-500 transition-all">Vazgeç</a>
                <button type="submit" class="action-button">
                    <span class="material-symbols-outlined notranslate" translate="no">publish</span>
                    Slider'ı Kaydet
                </button>
            </div>

        </div>
        </form>
    </main>
</div>

<script>
    function updatePreview() {
        // Inputs
        const type = document.querySelector('input[name="slider_type"]:checked').value;
        const titleVal = document.getElementById('inp-title').value.trim() || 'Slider Başlığı';
        const subtitleVal = document.getElementById('inp-subtitle').value.trim() || 'Açıklama buraya gelir...';
        const badgeInput = document.getElementsByName('badge_text')[0];
        const badgeClassSelect = document.getElementsByName('badge_class')[0];
        const btnTextInput = document.getElementById('inp-btn-text');
        
        const badgeVal = badgeInput ? badgeInput.value : 'ROZET';
        const colorVal = badgeClassSelect ? badgeClassSelect.value : 'bg-sky-500';
        const btnVal = btnTextInput ? btnTextInput.value : 'BUTON';

        // Elements
        const pTitle = document.getElementById('prev-title');
        const pSubtitle = document.getElementById('prev-subtitle');
        const pBadge = document.getElementById('prev-badge');
        const pBtn = document.getElementById('prev-btn');
        const card = document.getElementById('preview-card');
        const heroInfo = document.getElementById('prev-hero-info');

        // Sync Text
        pTitle.innerText = titleVal;
        pSubtitle.innerText = subtitleVal;
        if(pBadge) pBadge.innerText = badgeVal;
        if(pBtn) pBtn.querySelector('span:first-child').innerText = btnVal;

        // Visual Logic
        if(type === 'main') {
            // Main Slider Mock
            card.className = "w-full rounded-[2.5rem] bg-slate-900 relative overflow-hidden shadow-2xl transition-all duration-700 border border-white/10 group/prev-inner aspect-[16/7]";
            if(pBadge) pBadge.style.display = 'none';
            if(heroInfo) heroInfo.classList.remove('hidden');
            pTitle.className = "text-xl md:text-3xl font-black text-white mb-1 leading-tight tracking-tighter";
            pSubtitle.className = "text-slate-400 text-[9px] font-medium mb-3 line-clamp-1 opacity-80";
        } else {
            // Side Card Mock
            card.className = "w-full max-w-[320px] aspect-[4/5] rounded-[2.5rem] bg-slate-900 relative overflow-hidden shadow-2xl transition-all duration-700 border border-white/10 group/prev-inner";
            if(pBadge) {
                pBadge.style.display = 'inline-block';
                pBadge.className = `inline-block px-3 py-1 rounded-full text-[9px] font-black text-white uppercase tracking-[0.2em] mb-4 self-start backdrop-blur-md border border-white/10 shadow-xl ${colorVal || 'bg-slate-800'}`;
            }
            if(heroInfo) heroInfo.classList.add('hidden');
            pTitle.className = "text-2xl font-black text-white mb-2 leading-[1.1] tracking-tighter";
            pSubtitle.className = "text-slate-400 text-[11px] font-bold uppercase tracking-wider mb-5 opacity-0 translate-y-4 group-hover/prev-inner:opacity-100 group-hover/prev-inner:translate-y-0 transition-all duration-500";
        }
    }

    // Slider tipine göre bölümleri göster/gizle
    function toggleSliderFields() {
        const typeEl = document.querySelector('input[name="slider_type"]:checked');
        if(!typeEl) return;
        
        const type = typeEl.value;
        const badgeSection = document.getElementById('badge-section');
        
        if(type === 'main') {
            if(badgeSection) badgeSection.style.display = 'none';
        } else {
            if(badgeSection) badgeSection.style.display = 'block';
        }
        updatePreview();
    }

    // İlk yüklemede ve değişikliklerde çalıştır
    document.addEventListener('DOMContentLoaded', () => {
        toggleSliderFields();
        
        // Listeners for Slider Type
        document.querySelectorAll('input[name="slider_type"]').forEach(radio => {
            radio.addEventListener('change', toggleSliderFields);
        });

        // Listeners for Inputs
        ['inp-title', 'inp-subtitle', 'inp-btn-text'].forEach(id => {
            const el = document.getElementById(id);
            if(el) el.addEventListener('input', updatePreview);
        });

        const bText = document.getElementsByName('badge_text')[0];
        if(bText) bText.addEventListener('input', updatePreview);

        const bClass = document.getElementsByName('badge_class')[0];
        if(bClass) bClass.addEventListener('change', updatePreview);

        // Initial preview call
        setTimeout(updatePreview, 100);
    });
</script>

</body>
</html>

