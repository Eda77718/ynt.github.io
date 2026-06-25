<?php
require_once "core/config.php";

$error = '';

if (isset($_GET['error'])) {
    if ($_GET['error'] === 'google_failed') {
        $msg = isset($_GET['msg']) ? ': ' . htmlspecialchars($_GET['msg']) : '';
        $error = "Google ile giriş yapılırken bir sorun oluştu" . $msg . ". Lütfen tekrar deneyin.";
    } elseif ($_GET['error'] === 'google_no_email') {
        $error = "Google hesabınızdan e-posta adresi alınamadı.";
    } elseif ($_GET['error'] === 'google_denied') {
        $error = "Google girişi iptal edildi.";
    } elseif ($_GET['error'] === 'account_deleted') {
        $error = "Hesabınız silinmiş veya bulunamadı. Lütfen destek ile iletişime geçin.";
    }
}


// Zaten giriş yapmışsa yönlendir
if (isset($_SESSION['user_id'])) {
    header("Location: hesabim.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once "includes/rate_limit.php";
    if (!check_rate_limit('login', 15, 3600)) {
        $error = "Çok fazla giriş denemesi yaptınız. Lütfen bir saat sonra tekrar deneyiniz.";
    } elseif (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error = "Güvenlik hatası: Geçersiz CSRF token.";
    } else {
        $email    = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "E-posta ve şifre zorunludur.";
    } else {
        $stmt = $conn->prepare("SELECT id, name, password, is_verified FROM users WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res->num_rows === 1) {
            $user = $res->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                if ($user['is_verified'] == 1) {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['user_name'] = $user['name'];
                    $_SESSION['user_email'] = $email;
                    
                    log_user_activity($conn, 'Giriş Yaptı', 'IP: ' . ($_SERVER['REMOTE_ADDR'] ?? ''));

                    // Sync guest quotes from localStorage (passed via hidden input)
                    syncGuestQuotes($conn, $user['id'], $_POST['guest_quotes'] ?? '');

                    header("Location: hesabim.php");
                    exit;
                } else {
                    $error = "Hesabınız henüz doğrulanmamış. Lütfen e-postanızı kontrol edin.";
                }
            } else {
                $error = "E-posta veya şifre hatalı.";
            }
        } else {
            $error = "E-posta veya şifre hatalı.";
        }
        $stmt->close();
    }
}
}

require_once 'includes/head.php';
?>
<body class="bg-surface text-on-surface selection:bg-primary-container selection:text-on-primary-container overflow-x-hidden">
    <?php require_once 'navbar.php'; ?>

    <main class="min-h-screen flex items-stretch pt-20">
        <!-- Visual Sidebar (Hidden on Mobile) -->
        <div class="hidden lg:flex w-1/2 relative overflow-hidden bg-slate-900 border-r border-slate-800">
            <img src="assets/img/auth_hero.png" class="absolute inset-0 w-full h-full object-cover opacity-50 contrast-125 scale-105 animate-pulse-slow">
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900 via-slate-900/40 to-transparent"></div>
            
            <!-- Animated Blobs -->
            <div class="absolute top-1/4 -left-20 w-80 h-80 bg-primary/20 rounded-full blur-[100px] animate-blob"></div>
            <div class="absolute bottom-1/4 -right-20 w-80 h-80 bg-sky-500/10 rounded-full blur-[100px] animate-blob animation-delay-2000"></div>

            <div class="relative z-10 w-full flex flex-col justify-end p-20">
                <div class="max-w-md animate-fade-in-up">
                    <div class="w-16 h-1 w-20 bg-primary rounded-full mb-8"></div>
                    <h2 class="text-6xl font-black text-white tracking-tighter leading-none mb-6">
                        Teknoloji ile <br>
                        <span class="text-primary italic">Geleceği</span> Yönetin.
                    </h2>
                    <p class="text-slate-400 text-lg font-medium leading-relaxed">
                        YNTech B2B portalına hoş geldiniz. Kurumsal çözümlerimizi ve özel tekliflerimizi keşfetmek için oturum açın.
                    </p>
                    
                    <div class="mt-12 flex items-center gap-4 p-4 rounded-3xl bg-white/5 backdrop-blur-md border border-white/10">
                        <div class="w-12 h-12 rounded-2xl bg-primary/20 flex items-center justify-center text-primary">
                            <span class="material-symbols-outlined notranslate" translate="no">stars</span>
                        </div>
                        <div>
                            <p class="text-xs font-black text-white uppercase tracking-widest">Premium Partner</p>
                            <p class="text-[10px] text-slate-500 font-bold uppercase">Ayrıcalıklı Teklifler Sizi Bekliyor</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Section -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-8 sm:p-16 bg-white dark:bg-slate-950 relative">
            <div class="w-full max-w-md relative z-10">
                <div class="mb-10 text-center lg:text-left animate-fade-in">
                    <div class="inline-flex lg:hidden w-16 h-16 bg-sky-50 dark:bg-sky-900/30 rounded-2xl items-center justify-center mb-6 text-primary">
                        <span class="material-symbols-outlined text-3xl notranslate" translate="no">login</span>
                    </div>
                    <h1 class="text-4xl font-black tracking-tight text-slate-900 dark:text-white mb-3 leading-none">Hoş Geldiniz</h1>
                    <p class="text-slate-500 dark:text-slate-400 font-medium">B2B portalına erişmek için giriş yapın.</p>
                </div>

                <?php if (isset($_GET['status']) && $_GET['status'] === 'account_closed'): ?>
                <div class="bg-amber-50 dark:bg-amber-900/20 text-amber-600 dark:text-amber-400 p-5 rounded-[2rem] border border-amber-100 dark:border-amber-900/30 flex items-center gap-4 mb-8 animate-fade-in shadow-sm shadow-amber-500/5">
                    <div class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/40 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-xl notranslate" translate="no">info</span>
                    </div>
                    <p class="text-xs font-bold leading-tight">Hesabınız başarıyla kapatılmıştır. Tekrar görüşmek dileğiyle.</p>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 p-5 rounded-[2rem] border border-red-100 dark:border-red-800/50 flex items-center gap-4 mb-8 animate-shake shadow-sm shadow-red-500/5">
                    <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/40 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-xl notranslate" translate="no">error</span>
                    </div>
                    <p class="text-xs font-bold leading-tight"><?= $error ?></p>
                </div>
                <?php endif; ?>

                <form method="POST" action="" onsubmit="this.guest_quotes.value = localStorage.getItem('yntech_quote_list') || '';" class="space-y-5 animate-fade-in delay-100">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="guest_quotes" value="">
                    <div class="space-y-4">
                        <div class="space-y-2">
                            <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4">E-Posta Adresi</label>
                            <div class="relative group">
                                <span class="material-symbols-outlined absolute left-6 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-all duration-300 notranslate" translate="no">mail</span>
                                <input type="email" name="email" required 
                                       class="w-full pl-14 pr-6 py-4.5 bg-slate-50 dark:bg-slate-900/50 rounded-[2rem] border-2 border-transparent focus:border-primary/20 focus:bg-white dark:focus:bg-slate-900 focus:ring-4 focus:ring-primary/5 text-sm font-bold text-slate-800 dark:text-white transition-all shadow-inner outline-none" 
                                       placeholder="email@adresi.com">
                            </div>
                        </div>
                        <div class="space-y-2">
                            <div class="flex items-center justify-between pl-4">
                                <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest">Parola</label>
                                <a href="sifre-sifirla" class="text-[10px] font-black text-primary hover:text-sky-700 transition-colors uppercase tracking-widest">Şifremi Unuttum</a>
                            </div>
                            <div class="relative group">
                                <span class="material-symbols-outlined absolute left-6 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-primary transition-all duration-300 notranslate" translate="no">lock</span>
                                <input type="password" name="password" id="password-field" required 
                                       class="w-full pl-14 pr-14 py-4.5 bg-slate-50 dark:bg-slate-900/50 rounded-[2rem] border-2 border-transparent focus:border-primary/20 focus:bg-white dark:focus:bg-slate-900 focus:ring-4 focus:ring-primary/5 text-sm font-bold text-slate-800 dark:text-white transition-all shadow-inner outline-none">
                                <button type="button" onclick="togglePassword('password-field', this)" class="absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors">
                                    <span class="material-symbols-outlined text-xl notranslate" translate="no">visibility</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" class="w-full bg-primary text-white py-5 rounded-[2.5rem] font-black text-lg shadow-2xl shadow-primary/20 hover:bg-sky-700 hover:-translate-y-0.5 active:scale-95 transition-all mt-4 tracking-tight flex items-center justify-center gap-3">
                        GİRİŞ YAP
                        <span class="material-symbols-outlined text-xl notranslate" translate="no">arrow_forward</span>
                    </button>

                    <!-- New prominent Register link for Mobile -->
                    <p class="text-center text-sm text-slate-500 font-medium pt-4">
                        Henüz bir hesabınız yok mu? <a href="kayit" class="text-primary font-black hover:underline ml-1">Ücretsiz Kayıt Olun</a>
                    </p>

                    <div class="flex flex-col gap-4 mt-8">
                        <div class="relative flex items-center justify-center py-2">
                            <div class="flex-grow border-t border-slate-100 dark:border-slate-800"></div>
                            <span class="flex-shrink mx-4 text-[10px] font-black uppercase text-slate-400 tracking-widest">Veya Google ile devam et</span>
                            <div class="flex-grow border-t border-slate-100 dark:border-slate-800"></div>
                        </div>

                        <a href="actions/google_login.php" class="w-full flex items-center justify-center gap-3 bg-white dark:bg-slate-900 border border-[#dadce0] dark:border-slate-800 text-[#3c4043] dark:text-slate-300 py-3 rounded-lg font-medium text-sm hover:bg-slate-50 dark:hover:bg-slate-800 transition-all mb-10">
                            <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" class="w-5 h-5">
                            Google ile devam et
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <link rel="stylesheet" href="assets/css/auth.css">

    <script>
    function togglePassword(fieldId, btnEl) {
        const field = document.getElementById(fieldId);
        const icon = btnEl.querySelector('.material-symbols-outlined');
        if (field.type === 'password') {
            field.type = 'text';
            icon.textContent = 'visibility_off';
        } else {
            field.type = 'password';
            icon.textContent = 'visibility';
        }
    }
    </script>


    <?php require_once 'includes/footer_scripts.php'; ?>
</body>
</html>
