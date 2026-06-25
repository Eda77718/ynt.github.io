<?php 
require_once "core/config.php";
$page_title = 'Kategoriler | YNTech';
require_once "includes/head.php";

// Fetch categories for the grid
$categories = [];
$cat_res = $conn->query("SELECT * FROM categories ORDER BY title ASC");
while ($row = $cat_res->fetch_assoc()) {
    $categories[] = $row;
}
?>
<title>Kategoriler | YNTech</title>

<body class="bg-surface text-on-surface">
  <?php require_once 'navbar.php'; ?>

  <main class="pt-24 pb-20">
    <section class="mt-8 px-6 max-w-7xl mx-auto min-h-screen">
        <div class="mb-10 lg:mb-16">
            <h1 class="text-3xl md:text-5xl font-black tracking-tighter mb-4 text-slate-900 dark:text-white">Ürün Kategorileri</h1>
            <p class="text-slate-500 dark:text-slate-400 text-base md:text-lg max-w-2xl bg-slate-50 dark:bg-slate-950 p-4 border-l-4 border-primary rounded-r-2xl">
                Teknoloji dünyamızı keşfedin ve ihtiyacınız olan çözümü bulun.
            </p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 md:gap-6">
            <?php foreach ($categories as $cat): 
                $img_path = (strpos($cat['img'], 'http') === 0 || strpos($cat['img'], 'uploads/') === 0) ? $cat['img'] : 'uploads/'.$cat['img'];
                if(empty($cat['img'])) $img_path = 'assets/img/no-image.png';
            ?>
                <a href="kategori-<?= $cat['url_slug'] ?>" class="relative overflow-hidden rounded-[2rem] md:rounded-[3rem] aspect-[4/5] group border border-slate-100 dark:border-slate-800 bg-white dark:bg-slate-900 transition-all duration-500 hover:shadow-2xl hover:shadow-primary/20">
                    <img src="<?= htmlspecialchars($img_path) ?>" alt="<?= htmlspecialchars($cat['title']) ?>" 
                        class="absolute inset-0 w-full h-full object-cover group-hover:scale-110 transition-transform duration-[2s] ease-out opacity-90 group-hover:opacity-100"
                        onerror="this.onerror=null; this.src='assets/img/no-image.png'"/>
                    
                    <!-- Premium Gradient & Glass -->
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-950/20 to-transparent opacity-80 group-hover:opacity-90 transition-opacity"></div>
                    
                    <div class="absolute inset-x-0 bottom-0 p-4 sm:p-8 flex flex-col justify-end transform transition-all duration-700">
                        <!-- Icon Card -->
                        <div class="w-10 h-10 sm:w-14 sm:h-14 rounded-2xl bg-white/10 backdrop-blur-xl flex items-center justify-center text-white mb-4 border border-white/20 group-hover:bg-primary group-hover:border-primary transition-all duration-500">
                            <span class="material-symbols-outlined text-xl sm:text-2xl notranslate" translate="no"><?= $cat['icon'] ?></span>
                        </div>
                        
                        <div class="h-14 sm:h-20 flex items-center mb-2">
                            <h3 class="font-black text-white text-base sm:text-2xl tracking-tight leading-tight">
                                <?= htmlspecialchars($cat['title']) ?>
                            </h3>
                        </div>
                        
                        <div class="flex items-center gap-2 text-primary translate-y-4 opacity-0 group-hover:translate-y-0 group-hover:opacity-100 transition-all duration-500">
                            <span class="text-[10px] font-black uppercase tracking-widest">Kolleksiyonu Gör</span>
                            <span class="material-symbols-outlined text-sm notranslate" translate="no">arrow_right_alt</span>
                        </div>
                    </div>
                    
                    <!-- Glass Border Overlay on Hover -->
                    <div class="absolute inset-0 border-[8px] border-white/0 group-hover:border-white/5 transition-all duration-700 pointer-events-none rounded-[2rem] md:rounded-[3rem]"></div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>

    <?php require_once 'includes/footer.php'; ?>
  </main>

  <?php require_once 'includes/footer_scripts.php'; ?>
</body>
</html>
