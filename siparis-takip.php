<?php
if(!session_id()) session_start();
require_once "core/config.php";

$order = null;
$error = '';

$onum = htmlspecialchars(trim($_POST['order_number'] ?? $_GET['order_number'] ?? ''));
$emailAuth = htmlspecialchars(trim($_GET['email'] ?? ''));

if ($onum) {
    $stmt = $conn->prepare("SELECT * FROM orders WHERE order_number = ? LIMIT 1");
    $stmt->bind_param("s", $onum);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();
    
    if (!$order) {
        $error = "Sipariş bulunamadı. Lütfen sipariş numaranızı kontrol edin.";
    }
}

require_once "includes/head.php";
?>
<title>Sipariş Takibi | YNTech</title>
<body class="bg-surface text-on-surface overflow-x-hidden">
  <?php require_once 'navbar.php'; ?>

  <main class="relative pt-32 pb-20 px-6 min-h-screen">
    <!-- Background Glows -->
    <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-primary/5 rounded-full blur-[100px] translate-x-1/2 -translate-y-1/2 pointer-events-none"></div>
    <div class="absolute bottom-0 left-0 w-[400px] h-[400px] bg-emerald-500/5 rounded-full blur-[100px] -translate-x-1/2 translate-y-1/2 pointer-events-none"></div>

    <div class="max-w-4xl mx-auto relative">
      <div class="text-center mb-12">
        <h1 class="text-5xl font-black tracking-tighter mb-4">Sipariş Takibi</h1>
        <p class="text-slate-500 max-w-lg mx-auto">Siparişinizin ne durumda olduğunu öğrenmek için sipariş numaranızı giriniz.</p>
      </div>

      <div class="bg-white/60 backdrop-blur-3xl rounded-[3rem] p-8 md:p-12 border border-white shadow-2xl relative overflow-hidden">
        
        <form method="POST" action="" class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-10">
            <input type="hidden" name="track_order" value="1">
            <div class="md:col-span-3">
                <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4 mb-1 block">Sipariş No</label>
                <input type="text" name="order_number" placeholder="YN-10001" value="<?= htmlspecialchars($_POST['order_number'] ?? '') ?>" required
                       class="w-full px-6 py-4 bg-white border border-slate-100 rounded-2xl focus:ring-4 focus:ring-primary/10 outline-none transition-all font-bold text-sm">
            </div>
            <div class="md:col-span-1 flex items-end">
                <button type="submit" class="w-full bg-slate-900 text-white h-[58px] rounded-2xl font-black text-sm hover:bg-slate-800 transition-all shadow-xl shadow-slate-900/20 active:scale-95 flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined notranslate" translate="no">search</span>
                    SORGU YAP
                </button>
            </div>
        </form>

        <?php if ($error): ?>
          <div class="bg-red-50 text-red-600 p-6 rounded-2xl border border-red-100 text-sm font-bold animate-pulse text-center">
            <?= $error ?>
          </div>
        <?php endif; ?>

        <?php if ($order): ?>
          <div class="mt-8 pt-8 border-t border-slate-100">
            <div class="flex flex-col md:flex-row items-center justify-between gap-6 mb-12">
                <div>
                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest block mb-1">Sipariş Durumu</span>
                    <h2 class="text-3xl font-black text-slate-900">
                        <?php
                        $status_map = [
                            'beklemede' => 'Siparişiniz Alındı',
                            'onaylandi' => 'Sipariş Onaylandı',
                            'kargolandi' => 'Kargoya Verildi',
                            'tamamlandi' => 'Teslim Edildi'
                        ];
                        echo $status_map[$order['status']] ?? $order['status'];
                        ?>
                    </h2>
                </div>
                <div class="flex items-center gap-3">
                    <div class="bg-primary/5 px-6 py-3 rounded-2xl border border-primary/10">
                        <span class="text-[10px] font-black text-primary uppercase tracking-widest block mb-1">Sipariş No</span>
                        <span class="text-lg font-black text-primary"><?= $order['order_number'] ?></span>
                    </div>
                </div>
            </div>

            <!-- Cargo Tracking Timeline (Integrated) -->
            <?php if (!empty($order['kargo_takip_no'])): ?>
                <div class="mt-8 mb-16 p-8 rounded-[2.5rem] bg-slate-900 text-white shadow-2xl shadow-slate-900/20 relative overflow-hidden group">
                    <div class="absolute top-0 right-0 w-64 h-64 bg-primary/10 rounded-full blur-[80px] -mr-32 -mt-32 pointer-events-none"></div>
                    
                    <div class="flex flex-col md:flex-row items-center justify-between gap-6 mb-10 relative z-10">
                        <div>
                            <p class="text-[10px] font-black uppercase tracking-[0.2em] text-slate-400 mb-2">Kargo Takip Bilgileri</p>
                            <h3 class="text-2xl font-black text-white"><?= strtoupper($order['kargo_firma']) ?> • <?= $order['kargo_takip_no'] ?></h3>
                        </div>
                        <div class="flex flex-col items-end gap-2">
                            <div id="cargo-status-badge" class="px-6 py-2.5 bg-primary rounded-xl text-white text-xs font-black uppercase tracking-widest shadow-lg shadow-primary/20">
                                <?= $order['kargo_durum'] ?: 'Bağlanıyor...' ?>
                            </div>
                            <span id="cargo-last-update" class="text-[10px] font-bold text-slate-500 italic">Son Senkron: <?= $order['kargo_son_guncelleme'] ? date('d.m.Y H:i', strtotime($order['kargo_son_guncelleme'])) : '-' ?></span>
                        </div>
                    </div>

                    <div class="relative px-4 pb-4">
                        <div class="absolute top-6 left-0 w-full h-1 bg-white/10 -translate-y-1/2 rounded-full"></div>
                        <div id="cargo-progress-bar" class="absolute top-6 left-0 h-1 bg-primary -translate-y-1/2 rounded-full transition-all duration-1000" style="width: 0%"></div>
                        
                        <div class="relative flex justify-between">
                            <?php 
                            $steps = [
                                ['id' => 'hazirlaniyor', 'label' => 'Hazırlanıyor', 'icon' => 'inventory_2'],
                                ['id' => 'kargoda', 'label' => 'Kargoda', 'icon' => 'local_shipping'],
                                ['id' => 'dagitimda', 'label' => 'Dağıtımda', 'icon' => 'delivery_dining'],
                                ['id' => 'teslim', 'label' => 'Teslim Edildi', 'icon' => 'task_alt']
                            ];
                            foreach ($steps as $idx => $step): ?>
                            <div class="flex flex-col items-center gap-4 step-item" data-step-id="<?= $step['id'] ?>" data-index="<?= $idx ?>">
                                <div class="step-icon w-12 h-12 rounded-full flex items-center justify-center z-10 transition-all duration-500 bg-slate-800 text-slate-500 border border-white/5">
                                    <span class="material-symbols-outlined text-xl notranslate" translate="no"><?= $step['icon'] ?></span>
                                </div>
                                <span class="step-label text-[10px] font-black uppercase tracking-widest text-center whitespace-nowrap text-slate-500"><?= $step['label'] ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    
                    <!-- Dinamik Bilgi Paneli -->
                    <div id="cargo-detail-panel" class="mt-10 pt-8 border-t border-white/5 hidden animate-fade-in">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center text-primary shrink-0">
                                    <span class="material-symbols-outlined text-lg notranslate" translate="no">location_on</span>
                                </div>
                                <div>
                                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-500 mb-1">Mevcut Lokasyon</p>
                                    <p id="cargo-location" class="text-sm font-bold text-white">-</p>
                                </div>
                            </div>
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 rounded-xl bg-white/5 flex items-center justify-center text-emerald-400 shrink-0">
                                    <span class="material-symbols-outlined text-lg notranslate" translate="no">info</span>
                                </div>
                                <div>
                                    <p class="text-[9px] font-black uppercase tracking-widest text-slate-500 mb-1">Gönderi Detayı</p>
                                    <p id="cargo-detail" class="text-sm font-bold text-white">-</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <script>
                document.addEventListener('DOMContentLoaded', function() {
                    const orderId = <?= json_encode($order['id']) ?>;
                    const statusBadge = document.getElementById('cargo-status-badge');
                    const lastUpdate = document.getElementById('cargo-last-update');
                    const progressBar = document.getElementById('cargo-progress-bar');
                    const detailPanel = document.getElementById('cargo-detail-panel');
                    const locText = document.getElementById('cargo-location');
                    const detailText = document.getElementById('cargo-detail');
                    const stepItems = document.querySelectorAll('.step-item');

                    function updateTimeline(status) {
                        const s = status.toLowerCase();
                        let activeIdx = 0;
                        if (s.includes('kargo') || s.includes('yol') || s.includes('merkez')) activeIdx = 1;
                        if (s.includes('dağıtım')) activeIdx = 2;
                        if (s.includes('teslim')) activeIdx = 3;

                        progressBar.style.width = (activeIdx / 3 * 100) + '%';
                        
                        stepItems.forEach((item, idx) => {
                            const icon = item.querySelector('.step-icon');
                            const label = item.querySelector('.step-label');
                            if (idx <= activeIdx) {
                                icon.classList.remove('bg-slate-800', 'text-slate-500');
                                icon.classList.add('bg-primary', 'text-white', 'shadow-xl', 'shadow-primary/40', 'scale-110');
                                label.classList.remove('text-slate-500');
                                label.classList.add('text-white');
                            } else {
                                icon.classList.add('bg-slate-800', 'text-slate-500');
                                icon.classList.remove('bg-primary', 'text-white', 'shadow-xl', 'shadow-primary/40', 'scale-110');
                                label.classList.add('text-slate-500');
                                label.classList.remove('text-white');
                            }
                        });
                    }

                                detailPanel.classList.remove('hidden');
                                updateTimeline(data.kargo_durum);
                            } else {
                                statusBadge.textContent = 'Hata: ' + (data.message || 'API Hatası');
                                statusBadge.classList.replace('bg-primary', 'bg-red-500');
                            }
                        })
                        .catch(err => {
                            console.error(err);
                            statusBadge.textContent = 'Bağlantı Hatası';
                        });
                });
                </script>
            <?php else: ?>
                <!-- Standart Sipariş Durum Çizelgesi -->
                <div class="relative mb-16 px-4">
                    <div class="absolute top-1/2 left-0 w-full h-1 bg-slate-100 -translate-y-1/2 rounded-full"></div>
                    <?php
                    $status_level = ['beklemede' => 1, 'onaylandi' => 2, 'kargolandi' => 3, 'tamamlandi' => 4];
                    $current_level = $status_level[$order['status']] ?? 1;
                    $progress_width = (($current_level - 1) / 3) * 100;
                    ?>
                    <div class="absolute top-1/2 left-0 h-1 bg-primary -translate-y-1/2 rounded-full transition-all duration-1000" style="width: <?= $progress_width ?>%"></div>
                    
                    <div class="relative flex justify-between">
                        <?php 
                        $steps = [
                            ['id' => 1, 'icon' => 'shopping_cart', 'label' => 'Alındı'],
                            ['id' => 2, 'icon' => 'verified', 'label' => 'Onaylandı'],
                            ['id' => 3, 'icon' => 'local_shipping', 'label' => 'Kargoda'],
                            ['id' => 4, 'icon' => 'task_alt', 'label' => 'Tamamlandı']
                        ];
                        foreach ($steps as $step):
                            $is_active = $current_level >= $step['id'];
                            $bg = $is_active ? 'bg-primary text-white shadow-lg shadow-primary/30' : 'bg-white text-slate-300 border border-slate-100';
                        ?>
                        <div class="flex flex-col items-center gap-3">
                            <div class="w-12 h-12 rounded-full flex items-center justify-center z-10 transition-all duration-500 <?= $bg ?>">
                                <span class="material-symbols-outlined text-xl notranslate" translate="no"><?= $step['icon'] ?></span>
                            </div>
                            <span class="text-[10px] font-black uppercase tracking-widest transition-colors <?= $is_active ? 'text-primary' : 'text-slate-400' ?>"><?= $step['label'] ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <div class="bg-slate-50/50 rounded-3xl p-6 border border-slate-100">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-sm notranslate" translate="no">inventory_2</span> Ürün Detayları
                    </h3>
                    <div class="space-y-4">
                        <?php
                        $products = json_decode($order['products'], true);
                        if (is_array($products)):
                            foreach ($products as $p):
                        ?>
                        <div class="flex items-start gap-4 p-3 rounded-2xl bg-white border border-slate-50 shadow-sm transition-all hover:shadow-md">
                            <img src="<?= htmlspecialchars($p['img']) ?>" class="w-14 h-14 rounded-xl object-cover bg-white p-1 border border-slate-100 shadow-inner">
                            <div class="flex-1">
                                <p class="text-sm font-bold text-slate-800 leading-tight mb-0.5"><?= htmlspecialchars($p['name']) ?></p>
                                <div class="flex items-center gap-2 mb-1.5">
                                    <p class="text-[10px] text-slate-400 font-black bg-slate-50 px-2 py-0.5 rounded-full border border-slate-100 uppercase"><?= $p['quantity'] ?> ADET</p>
                                    <?php if(!empty($p['sku'])): ?>
                                    <p class="text-[9px] text-slate-400 font-bold uppercase tracking-tighter">SKU: <?= htmlspecialchars($p['sku']) ?></p>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($p['printing_type']) && $p['printing_type'] !== 'none'): ?>
                                <div class="flex flex-wrap gap-1.5 mt-2">
                                    <div class="flex items-center gap-1 px-2 py-0.5 bg-sky-50 text-sky-600 text-[8px] font-black rounded-lg border border-sky-100 uppercase tracking-tighter">
                                        <span class="material-symbols-outlined text-[10px] notranslate" translate="no">print</span>
                                        <?= htmlspecialchars($p['printing_type']) ?>
                                    </div>
                                    <div class="flex items-center gap-1 px-2 py-0.5 bg-emerald-50 text-emerald-600 text-[8px] font-black rounded-lg border border-emerald-100 uppercase tracking-tighter">
                                        <span class="material-symbols-outlined text-[10px] notranslate" translate="no">aspect_ratio</span>
                                        <?= htmlspecialchars($p['printing_side']) ?>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>

                <div class="bg-slate-50/50 rounded-3xl p-6 border border-slate-100">
                    <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-4 flex items-center gap-2">
                        <span class="material-symbols-outlined text-sm notranslate" translate="no">person</span> Teslimat Bilgileri
                    </h3>
                    <div class="space-y-4">
                        <div>
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest block">Müşteri</span>
                            <p class="text-sm font-bold"><?= htmlspecialchars($order['full_name']) ?></p>
                        </div>
                        <div>
                            <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest block">Adres</span>
                            <p class="text-sm font-medium text-slate-600 leading-relaxed"><?= nl2br(htmlspecialchars($order['address'])) ?></p>
                        </div>
                    </div>
                </div>
            </div>
          </div>
        <?php endif; ?>

      </div>
      
      <div class="mt-12 text-center">
          <p class="text-slate-400 text-sm font-medium">Başka bir sorunuz mu var? <a href="iletisim" class="text-primary font-bold hover:underline">Bizimle iletişime geçin.</a></p>
      </div>
    </div>
  </main>

  <?php require_once 'includes/footer.php'; ?>
  <?php require_once 'includes/footer_scripts.php'; ?>
</body>
</html>
