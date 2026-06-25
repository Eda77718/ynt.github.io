<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once "../core/config.php";
$page = 'trase_sync';

// Get total local products with SKU
$total_res = $conn->query("SELECT COUNT(*) as count FROM products WHERE sku IS NOT NULL AND sku != ''");
$total_count = $total_res->fetch_assoc()['count'];
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gelişmiş Baskı & Trase Senkronu | YNTech Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#006492' } } } }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .progress-glow { box-shadow: 0 0 15px rgba(0, 100, 146, 0.3); }
        @keyframes scan { 0% { transform: translateY(-100%); } 100% { transform: translateY(100%); } }
        .scanning::after { content: ''; position: absolute; top: 0; left: 0; right: 0; height: 2px; background: #0099cc; animation: scan 2s linear infinite; opacity: 0.5; }
    </style>
</head>
<body class="bg-slate-50">

    <div class="flex min-h-screen">
        <?php include 'sidebar.php'; ?>

        <main class="flex-1 p-8">
            <div class="max-w-5xl mx-auto">
                
                <!-- Header -->
                <div class="flex items-center justify-between mb-8">
                    <div>
                        <h2 class="text-3xl font-black tracking-tight text-slate-900">Baskı & Trase Merkezi</h2>
                        <p class="text-slate-500 font-medium italic">Tedarikçi web sitesinden detaylı baskı tablolarını ve teknik çizimleri (trase) çeker.</p>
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
                        <p class="text-xs font-bold text-amber-700 mt-1 leading-relaxed">
                            Bu işlem tedarikçinin web sitesini taradığı için normal XML senkronizasyonuna göre çok daha fazla sistem kaynağı tüketir. 
                            Admin panelinin yavaşlamaması için işlemler **parçalı (batch)** olarak yürütülür. Lütfen işlem bitene kadar bu sayfayı kapatmayın.
                        </p>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    
                    <!-- Control Panel -->
                    <div class="lg:col-span-1 space-y-6">
                        <div class="bg-white rounded-[2.5rem] p-8 border border-slate-100 shadow-2xl shadow-slate-200/50">
                            <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 mb-6">Senkron Ayarları</h3>
                            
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

                            <button id="start-sync-btn" onclick="startSync()" class="w-full group relative flex items-center justify-center gap-3 px-8 py-5 rounded-2xl font-black text-white text-sm shadow-2xl transition-all duration-300 hover:scale-[1.02] active:scale-95 overflow-hidden" style="background: linear-gradient(135deg, #006492, #0099cc);">
                                <span class="material-symbols-outlined notranslate text-xl group-hover:rotate-180 transition-transform duration-500">rocket_launch</span>
                                <span>TARAMAYI BAŞLAT</span>
                            </button>

                            <button id="stop-sync-btn" onclick="stopSync()" class="hidden w-full mt-3 flex items-center justify-center gap-3 px-8 py-5 rounded-2xl font-black text-slate-500 bg-slate-100 hover:bg-red-50 hover:text-red-600 transition-all text-sm">
                                <span class="material-symbols-outlined text-xl">stop_circle</span>
                                <span>DURDUR</span>
                            </button>
                        </div>

                        <div class="bg-slate-900 rounded-[2.5rem] p-8 text-white relative overflow-hidden">
                            <div class="relative z-10">
                                <p class="text-[10px] font-black text-slate-500 uppercase tracking-widest mb-4">Senkron Durumu</p>
                                <div class="flex items-end gap-2 mb-2">
                                    <span id="processed-count" class="text-4xl font-black text-white">0</span>
                                    <span class="text-slate-500 font-bold mb-1">/ <?= $total_count ?> Ürün</span>
                                </div>
                                <div class="w-full h-2 bg-slate-800 rounded-full overflow-hidden mb-6">
                                    <div id="progress-bar" class="w-0 h-full bg-primary progress-glow transition-all duration-500"></div>
                                </div>
                                <div id="current-sku-box" class="flex items-center gap-3 p-3 bg-white/5 rounded-xl border border-white/10 hidden">
                                    <span class="w-2 h-2 rounded-full bg-primary animate-pulse"></span>
                                    <span id="current-sku" class="text-xs font-mono font-bold text-slate-300">İşleniyor...</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Log Panel -->
                    <div class="lg:col-span-2">
                        <div class="bg-white rounded-[2.5rem] border border-slate-100 shadow-sm overflow-hidden flex flex-col h-full min-h-[500px]">
                            <div class="p-6 border-b border-slate-50 bg-slate-50/50 flex items-center justify-between">
                                <h3 class="text-xs font-black uppercase tracking-widest text-slate-400 flex items-center gap-2">
                                    <span class="material-symbols-outlined text-sm">list_alt</span>
                                    İşlem Kayıtları
                                </h3>
                                <button onclick="clearLogs()" class="text-[10px] font-black text-slate-400 hover:text-primary uppercase tracking-widest transition-colors">Temizle</button>
                            </div>
                            <div id="sync-logs" class="flex-1 p-6 space-y-3 overflow-y-auto max-h-[600px] font-mono text-[11px]">
                                <div class="p-4 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-slate-400 text-center italic">
                                    Taramayı başlatmak için sol paneldeki butona tıklayın...
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </main>
    </div>

    <script>
        let isRunning = false;
        let processedCount = 0;
        const totalProducts = <?= $total_count ?>;

        async function startSync() {
            if (isRunning) return;
            isRunning = true;

            document.getElementById('start-sync-btn').classList.add('hidden');
            document.getElementById('stop-sync-btn').classList.remove('hidden');
            document.getElementById('current-sku-box').classList.remove('hidden');
            
            clearLogs();
            addLog('Sistem hazırlıkları yapılıyor...', 'info');
            addLog('Tedarikçi bağlantısı kontrol ediliyor...', 'info');

            processedCount = 0;
            updateProgress();
            
            // This is where we would normally fetch a list of SKUs and then loop
            // For now, let's call the specialized scraper in batches
            runBatch();
        }

        function stopSync() {
            isRunning = false;
            document.getElementById('start-sync-btn').classList.remove('hidden');
            document.getElementById('stop-sync-btn').classList.add('hidden');
            document.getElementById('current-sku-box').classList.add('hidden');
            addLog('İşlem kullanıcı tarafından durduruldu.', 'warning');
        }

        async function runBatch() {
            if (!isRunning) return;

            const batchSize = document.getElementById('batch-size').value;
            const skipExisting = document.getElementById('skip-existing').checked;

            try {
                // Here we call a specialized PHP script that processes a few SKUs
                // For demonstration/setup, we'll call sync_trases.php with a limit
                const response = await fetch(`ajax_sync_trases.php?limit=${batchSize}&skip=${skipExisting}&offset=${processedCount}`);
                const data = await response.json();

                if (data.results && data.results.length > 0) {
                    data.results.forEach(res => {
                        processedCount++;
                        addLog(`${res.sku} - ${res.status}: ${res.message}`, res.success ? 'success' : 'error');
                        document.getElementById('current-sku').textContent = res.sku;
                    });

                    updateProgress();

                    if (processedCount < totalProducts && isRunning) {
                        // Small delay to prevent server overload
                        setTimeout(runBatch, 500);
                    } else {
                        finishSync();
                    }
                } else {
                    addLog('İşlenecek ürün kalmadı veya bir hata oluştu.', 'warning');
                    finishSync();
                }

            } catch (error) {
                addLog('Kritik Hata: Sunucu cevabı alınamadı.', 'error');
                stopSync();
            }
        }

        function finishSync() {
            isRunning = false;
            addLog('Senkronizasyon tamamlandı!', 'success');
            document.getElementById('start-sync-btn').classList.remove('hidden');
            document.getElementById('stop-sync-btn').classList.add('hidden');
            document.getElementById('current-sku-box').classList.add('hidden');
        }

        function updateProgress() {
            const percent = (processedCount / totalProducts) * 100;
            document.getElementById('progress-bar').style.width = percent + '%';
            document.getElementById('processed-count').textContent = processedCount;
        }

        function addLog(msg, type = 'default') {
            const logs = document.getElementById('sync-logs');
            const div = document.createElement('div');
            
            let colorClass = 'text-slate-500';
            let icon = 'chevron_right';
            
            if (type === 'success') { colorClass = 'text-emerald-600 bg-emerald-50 p-2 rounded-lg border border-emerald-100'; icon = 'check_circle'; }
            if (type === 'error') { colorClass = 'text-red-600 bg-red-50 p-2 rounded-lg border border-red-100'; icon = 'error'; }
            if (type === 'warning') { colorClass = 'text-amber-600 bg-amber-50 p-2 rounded-lg border border-amber-100'; icon = 'warning'; }
            if (type === 'info') { colorClass = 'text-sky-600 font-bold'; }

            div.className = `flex items-start gap-2 ${colorClass}`;
            div.innerHTML = `<span class="material-symbols-outlined text-[14px] mt-0.5">${icon}</span> <span>${msg}</span>`;
            logs.prepend(div);
        }

        function clearLogs() {
            document.getElementById('sync-logs').innerHTML = '';
        }
    </script>

</body>
</html>
