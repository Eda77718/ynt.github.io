<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}
require_once "../core/config.php";
$page = 'auto_sync';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Otomatik Stok Senkronizasyonu | YNTech Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = { theme: { extend: { colors: { primary: '#006492' } } } }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; background-color: #f8fafc; }
        .sync-pulse { animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: .5; } }
        .countdown-circle { transition: stroke-dashoffset 1s linear; }
    </style>
</head>
<body class="bg-slate-50">

    <div class="flex min-h-screen">
        <?php include 'sidebar.php'; ?>

        <main class="flex-1 p-8">
            <div class="max-w-4xl mx-auto">
                
                <!-- Header -->
                <div class="flex items-center justify-between mb-10">
                    <div>
                        <h2 class="text-3xl font-black tracking-tight text-slate-900">Otomatik Senkronizasyon</h2>
                        <p class="text-slate-500 font-medium">Stok ve fiyat farkı oluşmaması için bu sayfayı açık bırakın.</p>
                    </div>
                    <div class="flex items-center gap-3">
                        <div id="sync-status-badge" class="px-4 py-2 rounded-full bg-emerald-50 text-emerald-600 text-xs font-black uppercase tracking-widest border border-emerald-100 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            Sistem Aktif
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    
                    <!-- Countdown Card -->
                    <div class="bg-white rounded-[2.5rem] p-10 border border-slate-100 shadow-2xl shadow-slate-200/50 flex flex-col items-center justify-center relative overflow-hidden group">
                        <div class="absolute top-0 right-0 w-32 h-32 bg-primary/5 rounded-full -mr-16 -mt-16 blur-2xl"></div>
                        
                        <div class="relative w-48 h-48 mb-8">
                            <svg class="w-full h-full transform -rotate-90">
                                <circle cx="96" cy="96" r="88" stroke="currentColor" stroke-width="8" fill="transparent" class="text-slate-100" />
                                <circle id="progress-circle" cx="96" cy="96" r="88" stroke="currentColor" stroke-width="8" fill="transparent" stroke-dasharray="552.92" stroke-dashoffset="0" class="text-primary countdown-circle" />
                            </svg>
                            <div class="absolute inset-0 flex flex-col items-center justify-center">
                                <span id="timer-text" class="text-5xl font-black text-slate-900 tracking-tighter">05:00</span>
                                <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest mt-1">Sıradaki Güncelleme</span>
                            </div>
                        </div>

                        <button id="sync-now-btn" onclick="triggerSync()" class="group relative flex items-center gap-3 px-8 py-4 rounded-2xl font-black text-white text-sm shadow-2xl transition-all duration-300 hover:scale-105 active:scale-95 overflow-hidden" style="background: linear-gradient(135deg, #006492, #0099cc); box-shadow: 0 8px 32px rgba(0, 100, 146, 0.45);">
                            <span class="material-symbols-outlined notranslate text-xl group-hover:rotate-180 transition-transform duration-500">sync</span>
                            <span>ŞİMDİ GÜNCELLE</span>
                        </button>
                    </div>

                    <!-- Info & Logs -->
                    <div class="space-y-6">
                        <div class="bg-white rounded-[2rem] p-6 border border-slate-100 shadow-sm">
                            <h3 class="text-sm font-black uppercase tracking-widest text-slate-400 mb-4 flex items-center gap-2">
                                <span class="material-symbols-outlined text-sm">analytics</span>
                                Son İşlem Raporu
                            </h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100">
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Güncellenen</p>
                                    <p id="stat-updated" class="text-2xl font-black text-slate-900">-</p>
                                </div>
                                <div class="p-4 bg-slate-50 rounded-2xl border border-slate-100">
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest mb-1">Yeni Ürün</p>
                                    <p id="stat-inserted" class="text-2xl font-black text-slate-900">-</p>
                                </div>
                            </div>
                            <div class="mt-4 p-4 bg-sky-50 rounded-2xl border border-sky-100 flex items-center justify-between">
                                <span class="text-xs font-bold text-sky-700">Son Güncelleme Zamanı:</span>
                                <span id="stat-time" class="text-sm font-black text-sky-800">Henüz Yapılmadı</span>
                            </div>
                        </div>

                        <div class="bg-slate-900 rounded-[2rem] p-6 text-white overflow-hidden relative">
                            <div class="absolute top-0 right-0 p-4 opacity-10">
                                <span class="material-symbols-outlined text-6xl">terminal</span>
                            </div>
                            <h3 class="text-[10px] font-black uppercase tracking-widest text-slate-500 mb-4 flex items-center gap-2">
                                <span class="w-1.5 h-1.5 rounded-full bg-primary"></span>
                                Canlı İşlem Günlüğü
                            </h3>
                            <div id="sync-logs" class="space-y-2 h-32 overflow-y-auto text-[11px] font-mono scrollbar-thin scrollbar-thumb-slate-800 pr-2">
                                <div class="text-slate-500">> Otomatik sistem başlatıldı...</div>
                                <div class="text-slate-500">> Bekleme moduna geçildi (5dk)...</div>
                            </div>
                        </div>
                    </div>

                </div>

                <!-- Settings Footer -->
                <div class="mt-8 p-6 bg-white rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between">
                    <div class="flex items-center gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-slate-50 flex items-center justify-center text-slate-400">
                            <span class="material-symbols-outlined">notifications_active</span>
                        </div>
                        <div>
                            <p class="text-sm font-black text-slate-900">Otomatik Bildirimler</p>
                            <p class="text-[10px] font-bold text-slate-400">İşlem bittiğinde sesli uyarı ver.</p>
                        </div>
                    </div>
                    <label class="relative inline-flex items-center cursor-pointer">
                        <input type="checkbox" id="sound-toggle" class="sr-only peer">
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-primary"></div>
                    </label>
                </div>

            </div>
        </main>
    </div>

    <script>
        const SYNC_INTERVAL = 5 * 60; // 5 Dakika
        let timeLeft = SYNC_INTERVAL;
        let isSyncing = false;

        function updateTimer() {
            if (isSyncing) return;

            const mins = Math.floor(timeLeft / 60);
            const secs = timeLeft % 60;
            const timerText = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
            document.getElementById('timer-text').textContent = timerText;

            // Update Circle
            const circle = document.getElementById('progress-circle');
            const circumference = 2 * Math.PI * 88;
            const offset = circumference - (timeLeft / SYNC_INTERVAL) * circumference;
            circle.style.strokeDashoffset = offset;

            if (timeLeft <= 0) {
                triggerSync();
            } else {
                timeLeft--;
            }
        }

        async function triggerSync() {
            if (isSyncing) return;
            isSyncing = true;

            const btn = document.getElementById('sync-now-btn');
            const logs = document.getElementById('sync-logs');
            const statusBadge = document.getElementById('sync-status-badge');

            btn.disabled = true;
            btn.innerHTML = '<span class="material-symbols-outlined animate-spin">sync</span> GÜNCELLENİYOR...';
            statusBadge.classList.replace('bg-emerald-50', 'bg-sky-50');
            statusBadge.classList.replace('text-emerald-600', 'text-sky-600');
            statusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-sky-500 animate-ping"></span> Senkronize Ediliyor...';

            addLog('Senkronizasyon başlatıldı, XML verileri indiriliyor...');

            try {
                const response = await fetch('../actions/sync/xml_sync.php?format=json');
                const data = await response.json();

                if (data.status === 'success') {
                    document.getElementById('stat-updated').textContent = data.updated;
                    document.getElementById('stat-inserted').textContent = data.inserted;
                    document.getElementById('stat-time').textContent = data.time;
                    
                    addLog(`Başarılı: ${data.updated} ürün güncellendi, ${data.inserted} yeni ürün eklendi.`, 'text-emerald-400');
                    
                    if (document.getElementById('sound-toggle').checked) {
                        const audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
                        audio.play();
                    }
                } else {
                    addLog('Hata: Senkronizasyon tamamlanamadı.', 'text-red-400');
                }
            } catch (error) {
                addLog('Hata: Sunucu bağlantısı kesildi.', 'text-red-400');
            } finally {
                isSyncing = false;
                timeLeft = SYNC_INTERVAL;
                btn.disabled = false;
                btn.innerHTML = '<span class="material-symbols-outlined">sync</span> ŞİMDİ GÜNCELLE';
                statusBadge.classList.replace('bg-sky-50', 'bg-emerald-50');
                statusBadge.classList.replace('text-sky-600', 'text-emerald-600');
                statusBadge.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span> Sistem Aktif';
                addLog('Sistem bekleme moduna alındı (5dk).');
            }
        }

        function addLog(msg, colorClass = 'text-slate-400') {
            const logs = document.getElementById('sync-logs');
            const div = document.createElement('div');
            div.className = colorClass;
            div.textContent = `> [${new Date().toLocaleTimeString()}] ${msg}`;
            logs.prepend(div);
        }

        setInterval(updateTimer, 1000);
    </script>

</body>
</html>
