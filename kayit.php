<?php
require_once "core/config.php";

$error = '';
$success = '';

if (isset($_GET['cancel_google'])) {
    unset($_SESSION['google_data']);
    header("Location: actions/google_auth.php");
    exit;
}

$is_google = isset($_SESSION['google_data']) && isset($_GET['google']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once "includes/rate_limit.php";
    if (!check_rate_limit('registration', 5, 3600)) {
        $error = "Çok fazla kayıt denemesi yaptınız. Lütfen bir saat sonra tekrar deneyiniz.";
    } else {
        validate_csrf();
        $_POST = clean_input($_POST);

    $name     = $_POST['name'] ?? '';
    $email    = filter_var($_POST['email'] ?? '', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $phone    = preg_replace('/[^0-9]/', '', $_POST['phone'] ?? '');
    $name_parts = preg_split('/\s+/', trim($name), -1, PREG_SPLIT_NO_EMPTY);

    // Şifre artık tüm kayıtlar için zorunlu
    if (empty($name) || empty($email) || empty($password)) {
        $error = "Lütfen gerekli alanları doldurun.";
    } elseif (count($name_parts) < 2) {
        $error = "Lütfen ad ve soyad bilgilerinizi birlikte girin.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Geçerli bir e-posta adresi girin.";
    } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = "Şifreniz en az 8 karakter olmalı, büyük harf, küçük harf ve rakam içermelidir.";
    } else {
        $stmt_check = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $res_check = $stmt_check->get_result();

        if ($res_check->num_rows > 0) {
            $error = "Bu e-posta adresi zaten kullanılıyor. Lütfen giriş yapın.";
        } else {
            $hashed_password = password_hash($password, PASSWORD_BCRYPT);
            $token = sprintf("%06d", mt_rand(1, 999999));
            $google_id = $is_google ? $_SESSION['google_data']['google_id'] : null;
            $is_verified = $is_google ? 1 : 0;
            
            $stmt = $conn->prepare("INSERT INTO users (name, email, password, phone, verify_token, google_id, is_verified) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssi", $name, $email, $hashed_password, $phone, $token, $google_id, $is_verified);

            if ($stmt->execute()) {
                if ($is_google) {
                    // Google ile kayıt olduysa direkt giriş yap
                    session_regenerate_id(true);
                    $new_user_id = $conn->insert_id;
                    $_SESSION['user_id'] = $new_user_id;
                    $_SESSION['user_name'] = $name;
                    $_SESSION['user_email'] = $email;
                    
                    log_user_activity($conn, 'Kayıt Oldu (Google)', 'E-posta: ' . $email);

                    // Sync guest quotes
                    syncGuestQuotes($conn, $new_user_id, $_POST['guest_quotes'] ?? '');

                    unset($_SESSION['google_data']);
                    header("Location: hesabim.php");
                    exit;
                }

                // Store guest quotes in session to sync after verification
                $_SESSION['pending_sync_quotes'] = $_POST['guest_quotes'] ?? '';

                $subject = "YNTech - Doğrulama Kodunuz";
                $body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #e2e8f0; border-radius: 10px;'>
                    <h2 style='color: #006492;'>YNTech'e Hoş Geldiniz!</h2>
                    <p>Merhaba <b>{$name}</b>,</p>
                    <p>Hesabınızı doğrulamak için aşağıdaki 6 haneli kodu kullanabilirsiniz:</p>
                    <div style='text-align: center; margin: 30px 0;'>
                        <span style='background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 15px 30px; font-size: 32px; font-weight: bold; letter-spacing: 10px; color: #006492; display: inline-block;'>{$token}</span>
                    </div>
                </div>";

                // E-Posta gitse de gitmese de modali aç
                sendEmail($email, $subject, $body);
                $show_verify_modal = true;
                $verify_email = $email;
                $success = "Kayıt başarılı! Lütfen doğrulama kodunu girin.";

            } else {
                $error = "Kayıt sırasında bir hata oluştu: " . $conn->error;
            }
            $stmt->close();
        }
        $stmt_check->close();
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
            <img src="assets/img/auth_hero.png" class="absolute inset-0 w-full h-full object-cover opacity-40 contrast-125 scale-110 animate-pulse-slow">
            <div class="absolute inset-0 bg-gradient-to-tr from-slate-900 via-slate-900/40 to-transparent"></div>
            
            <!-- Animated Blobs -->
            <div class="absolute top-1/3 -right-20 w-96 h-96 bg-primary/20 rounded-full blur-[120px] animate-blob"></div>
            <div class="absolute bottom-1/3 -left-20 w-96 h-96 bg-emerald-500/10 rounded-full blur-[120px] animate-blob animation-delay-2000"></div>

            <div class="relative z-10 w-full flex flex-col justify-center p-20">
                <div class="max-w-md animate-fade-in-up">
                    <div class="w-20 h-1.5 bg-primary rounded-full mb-10"></div>
                    <h2 class="text-6xl font-black text-white tracking-tighter leading-none mb-8">
                        Geleceğe <br>
                        <span class="text-primary italic">İlk Adımı</span> Atın.
                    </h2>
                    <p class="text-slate-400 text-lg font-medium leading-relaxed mb-10">
                        YNTech ekosistemine katılarak projelerinizi hızlandırın, özel tekliflerden yararlanın ve teknoloji dünyasında fark yaratın.
                    </p>
                    
                    <div class="grid grid-cols-2 gap-6">
                        <div class="p-6 rounded-3xl bg-white/5 backdrop-blur-md border border-white/10 group hover:bg-white/10 transition-all cursor-default">
                            <span class="material-symbols-outlined text-primary mb-4 text-3xl notranslate" translate="no">verified_user</span>
                            <p class="text-xs font-black text-white uppercase tracking-widest mb-1">Güvenli</p>
                            <p class="text-[10px] text-slate-500 font-bold uppercase">Uçtan Uca Koruma</p>
                        </div>
                        <div class="p-6 rounded-3xl bg-white/5 backdrop-blur-md border border-white/10 group hover:bg-white/10 transition-all cursor-default">
                            <span class="material-symbols-outlined text-emerald-400 mb-4 text-3xl notranslate" translate="no">bolt</span>
                            <p class="text-xs font-black text-white uppercase tracking-widest mb-1">Hızlı</p>
                            <p class="text-[10px] text-slate-500 font-bold uppercase">Anında Aktivasyon</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Form Section -->
        <div class="w-full lg:w-1/2 flex items-center justify-center p-8 sm:p-16 bg-white dark:bg-slate-950 relative">
            <div class="w-full max-w-md relative z-10">
                <div class="mb-10 text-center lg:text-left animate-fade-in">
                    <h1 class="text-4xl font-black tracking-tight text-slate-900 dark:text-white mb-3 leading-none">Hesap Oluştur</h1>
                    <p class="text-slate-500 dark:text-slate-400 font-medium">B2B portalına katılmak için kayıt olun.</p>
                </div>

                <?php if ($is_google): ?>
                <!-- Google Account Card -->
                <div class="mb-8 p-6 bg-sky-50 dark:bg-sky-900/20 rounded-[2.5rem] border-2 border-sky-100 dark:border-sky-800/50 flex items-center gap-5 animate-fade-in shadow-sm">
                    <div class="relative">
                        <img src="<?= htmlspecialchars($_SESSION['google_data']['picture'] ?? 'assets/img/default_avatar.png') ?>" class="w-16 h-16 rounded-2xl object-cover ring-4 ring-white dark:ring-slate-900 shadow-md">
                        <div class="absolute -bottom-1 -right-1 w-6 h-6 bg-white dark:bg-slate-900 rounded-lg flex items-center justify-center shadow-sm">
                            <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" class="w-4 h-4">
                        </div>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-[10px] font-black text-sky-600 dark:text-sky-400 uppercase tracking-widest mb-1">Google ile devam ediliyor</p>
                        <h4 class="text-lg font-black text-slate-900 dark:text-white truncate"><?= htmlspecialchars($_SESSION['google_data']['name']) ?></h4>
                        <p class="text-xs font-bold text-slate-500 dark:text-slate-400 truncate"><?= htmlspecialchars($_SESSION['google_data']['email']) ?></p>
                    </div>
                    <a href="kayit.php?cancel_google=1" class="w-10 h-10 rounded-xl bg-white dark:bg-slate-900 flex items-center justify-center text-slate-400 hover:text-red-500 transition-colors shadow-sm" title="Farklı hesap seç">
                        <span class="material-symbols-outlined text-xl notranslate" translate="no">logout</span>
                    </a>
                </div>
                <?php endif; ?>

                <?php if ($error): ?>
                <div class="bg-red-50 dark:bg-red-900/20 text-red-600 dark:text-red-400 p-5 rounded-[2.5rem] border border-red-100 dark:border-red-800/50 flex items-center gap-4 mb-8 animate-shake shadow-sm shadow-red-500/5">
                    <div class="w-10 h-10 rounded-xl bg-red-100 dark:bg-red-900/40 flex items-center justify-center shrink-0">
                        <span class="material-symbols-outlined text-xl notranslate" translate="no">error</span>
                    </div>
                    <p class="text-xs font-bold leading-tight"><?= $error ?></p>
                </div>
                <?php endif; ?>

                <?php if ($success && !isset($show_verify_modal)): ?>
                <div class="bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 p-10 rounded-[3rem] border border-emerald-100 dark:border-emerald-800/50 text-center space-y-8 animate-fade-in">
                    <div class="w-20 h-20 bg-emerald-100 dark:bg-emerald-800/50 rounded-full flex items-center justify-center mx-auto text-emerald-600 dark:text-emerald-400">
                        <span class="material-symbols-outlined text-5xl notranslate" translate="no">check_circle</span>
                    </div>
                    <div>
                        <h3 class="text-2xl font-black mb-2">Başarılı!</h3>
                        <p class="text-lg font-medium leading-relaxed text-slate-600 dark:text-slate-400"><?= $success ?></p>
                    </div>
                    <a href="giris.php" class="inline-flex items-center justify-center px-12 py-5 bg-primary text-white font-black rounded-full hover:bg-sky-700 transition-all active:scale-95 shadow-2xl shadow-primary/20 tracking-tight">
                        Giriş Sayfasına Git
                        <span class="material-symbols-outlined ml-2 notranslate" translate="no">arrow_forward</span>
                    </a>
                </div>
                <?php else: ?>
                <form method="POST" action="" onsubmit="this.guest_quotes.value = localStorage.getItem('yntech_quote_list') || '';" class="space-y-5 relative animate-fade-in delay-100">
                    <?php csrf_field(); ?>
                    <input type="hidden" name="guest_quotes" value="">
                    <div class="space-y-5">
                        <div class="space-y-2">
                            <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4">Ad Soyad</label>
                            <input type="text" name="name" required value="<?= $is_google ? h($_SESSION['google_data']['name']) : '' ?>" pattern="^\S+\s+\S+.*$" title="Soyad zorunludur. Lütfen ad ve soyad girin." class="w-full px-6 py-4.5 bg-slate-50 dark:bg-slate-900/50 rounded-[2rem] border-2 border-transparent focus:border-primary/20 focus:bg-white dark:focus:bg-slate-900 focus:ring-4 focus:ring-primary/5 text-sm font-bold text-slate-800 dark:text-white transition-all shadow-inner outline-none" placeholder="Ad Soyad">
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4">E-Posta</label>
                            <input type="email" name="email" required value="<?= $is_google ? h($_SESSION['google_data']['email']) : '' ?>" <?= $is_google ? 'readonly' : '' ?> class="w-full px-6 py-4.5 bg-slate-50 dark:bg-slate-900/50 rounded-[2rem] border-2 border-transparent focus:border-primary/20 focus:bg-white dark:focus:bg-slate-900 focus:ring-4 focus:ring-primary/5 text-sm font-bold text-slate-800 dark:text-white transition-all shadow-inner outline-none <?= $is_google ? 'opacity-70 grayscale' : '' ?>" placeholder="email@adresi.com">
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4">Parola Seçin</label>
                            <div class="relative group">
                                <input type="password" name="password" id="password-field" required 
                                       pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" 
                                       title="En az 8 karakter, bir büyük harf, bir küçük harf ve bir rakam içermelidir."
                                       class="w-full px-6 py-4.5 pr-14 bg-slate-50 dark:bg-slate-900/50 rounded-[2rem] border-2 border-transparent focus:border-primary/20 focus:bg-white dark:focus:bg-slate-900 focus:ring-4 focus:ring-primary/5 text-sm font-bold text-slate-800 dark:text-white transition-all shadow-inner outline-none">
                                <button type="button" onclick="togglePassword('password-field', this)" class="absolute right-6 top-1/2 -translate-y-1/2 text-slate-400 hover:text-primary transition-colors">
                                    <span class="material-symbols-outlined text-xl notranslate" translate="no">visibility</span>
                                </button>
                            </div>
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest pl-4">Telefon Numarası</label>
                            <input type="text" name="phone" class="w-full px-6 py-4.5 bg-slate-50 dark:bg-slate-900/50 rounded-[2rem] border-2 border-transparent focus:border-primary/20 focus:bg-white dark:focus:bg-slate-900 focus:ring-4 focus:ring-primary/5 text-sm font-bold text-slate-800 dark:text-white transition-all shadow-inner outline-none" placeholder="05XX XXX XX XX">
                        </div>

                    </div>
                    
                    <button type="submit" class="w-full bg-primary text-white py-5 rounded-[2.5rem] font-black text-lg shadow-2xl shadow-primary/20 hover:bg-sky-700 hover:-translate-y-0.5 active:scale-95 transition-all mt-4 tracking-tight flex items-center justify-center gap-3 uppercase">
                        <?= $is_google ? 'Google ile Kayıt Ol' : 'Kayıt Ol ve Başla' ?>
                        <span class="material-symbols-outlined text-xl notranslate" translate="no">person_add</span>
                    </button>

                    <!-- New prominent Login link for Mobile -->
                    <p class="text-center text-sm text-slate-500 font-medium pt-4">
                        Zaten bir hesabınız var mı? <a href="giris.php" class="text-primary font-black hover:underline ml-1">Giriş Yap</a>
                    </p>
                    
                    <?php if (!$is_google): ?>
                    <div class="flex flex-col gap-4 mt-6">
                        <div class="relative flex items-center justify-center py-2">
                            <div class="flex-grow border-t border-slate-100 dark:border-slate-800"></div>
                            <span class="flex-shrink mx-4 text-[10px] font-black uppercase text-slate-400 tracking-widest">Hızlı Kayıt</span>
                            <div class="flex-grow border-t border-slate-100 dark:border-slate-800"></div>
                        </div>
                        
                        <a href="actions/google_auth.php" class="w-full flex items-center justify-center gap-3 bg-white dark:bg-slate-900 border border-[#dadce0] dark:border-slate-800 text-[#3c4043] dark:text-slate-300 py-3 rounded-lg font-medium text-sm hover:bg-slate-50 dark:hover:bg-slate-800 transition-all mb-10">
                            <img src="https://www.gstatic.com/firebasejs/ui/2.0.0/images/auth/google.svg" class="w-5 h-5">
                            Google ile devam et
                        </a>
                    </div>
                    <?php endif; ?>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- DOĞRULAMA MODALI -->
    <?php if (isset($show_verify_modal) && $show_verify_modal): ?>
    <div id="verify-modal" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm transition-opacity duration-300">
        <div class="bg-white dark:bg-slate-900 rounded-[3rem] w-full max-w-[500px] shadow-2xl relative p-12 transform transition-all duration-300 translate-y-0 opacity-100 border border-white/20 dark:border-slate-800">
            <!-- Close btn -->
            <button onclick="document.getElementById('verify-modal').style.display='none'" class="absolute right-8 top-8 text-slate-400 hover:text-slate-700 dark:hover:text-white transition-colors">
                <span class="material-symbols-outlined text-2xl notranslate" translate="no">close</span>
            </button>
            
            <div class="text-center">
                <h3 class="text-3xl font-black text-slate-900 dark:text-white mb-6 tracking-tight">E-posta Doğrulaması</h3>
                
                <div class="w-24 h-24 bg-orange-50 dark:bg-orange-900/20 rounded-full flex items-center justify-center mx-auto mb-8">
                    <span class="material-symbols-outlined notranslate text-orange-500 text-5xl" translate="no">mail</span>
                </div>
                
                <p class="text-slate-500 dark:text-slate-400 font-medium leading-relaxed mb-10 text-lg">
                    <b class="text-slate-900 dark:text-white"><?= htmlspecialchars($verify_email) ?></b> <br>adresine gönderilen 6 haneli kodu girin.
                </p>
                
                <div class="text-left mb-10">
                    <div class="flex justify-between items-center mb-4 px-2">
                        <label class="text-[10px] font-black uppercase text-slate-400 tracking-widest">Doğrulama Kodu</label>
                        <span id="timer-text" class="text-[10px] font-black text-orange-500 uppercase tracking-widest"></span>
                    </div>
                    
                    <div class="flex items-center justify-between gap-3 p-4 bg-slate-50 dark:bg-slate-950 border-2 border-slate-100 dark:border-slate-800 rounded-3xl" id="code-inputs">
                        <?php for($i=0; $i<6; $i++): ?>
                        <input type="text" maxlength="1" class="w-12 h-14 bg-transparent border-b-4 border-slate-200 dark:border-slate-800 text-center text-3xl font-black text-slate-900 dark:text-white focus:outline-none focus:border-primary transition-all duration-300" <?= $i === 0 ? 'autofocus' : '' ?>>
                        <?php endfor; ?>
                    </div>
                    <p id="verify-error" class="text-red-500 text-[10px] font-black uppercase tracking-widest mt-4 text-center hidden">Geçersiz veya hatalı kod girdiniz.</p>
                </div>
                
                <button id="verify-btn" class="w-full bg-slate-300 text-white rounded-full py-5 font-black uppercase tracking-widest transition-all mb-6 pointer-events-none shadow-xl" onclick="verifyCode()">
                    Kodun Doğrulanmasını Bekleyin
                </button>
                
                <button id="resend-btn" class="w-full text-slate-400 dark:text-slate-500 font-black text-[10px] uppercase tracking-widest hover:text-primary transition-colors pointer-events-none" onclick="resendCode()">
                    Kodu Tekrar Gönder
                </button>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <link rel="stylesheet" href="assets/css/auth.css">

    <script>
    function togglePassword(fieldId, btn) {
        const field = document.getElementById(fieldId);
        const icon = btn.querySelector('.material-symbols-outlined');
        if (field.type === 'password') {
            field.type = 'text';
            icon.textContent = 'visibility_off';
        } else {
            field.type = 'password';
            icon.textContent = 'visibility';
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        const modal = document.getElementById('verify-modal');
        if (!modal) return;

        const inputs = document.querySelectorAll('#code-inputs input');
        const verifyBtn = document.getElementById('verify-btn');
        const resendBtn = document.getElementById('resend-btn');
        const timerText = document.getElementById('timer-text');
        
        inputs.forEach((input, index) => {
            input.addEventListener('input', (e) => {
                e.target.value = e.target.value.replace(/[^0-9]/g, '');
                if(e.target.value !== '' && index < inputs.length - 1) {
                    inputs[index + 1].focus();
                }
                checkAllFilled();
            });
            input.addEventListener('keydown', (e) => {
                if(e.key === 'Backspace' && e.target.value === '' && index > 0) {
                    inputs[index - 1].focus();
                }
            });
            input.addEventListener('paste', (e) => {
                e.preventDefault();
                const pastedData = e.clipboardData.getData('text').replace(/[^0-9]/g, '').slice(0, 6);
                for(let i = 0; i < pastedData.length; i++) {
                    if(inputs[i]) inputs[i].value = pastedData[i];
                }
                if(pastedData.length > 0) inputs[Math.min(pastedData.length, 5)].focus();
                checkAllFilled();
            });
        });
        
        function checkAllFilled() {
            let code = '';
            inputs.forEach(input => code += input.value);
            if(code.length === 6) {
                verifyBtn.classList.remove('bg-slate-300', 'pointer-events-none');
                verifyBtn.classList.add('bg-primary', 'hover:bg-sky-700', 'shadow-primary/30');
                verifyBtn.textContent = 'Kodu Doğrula';
            } else {
                verifyBtn.classList.add('bg-slate-300', 'pointer-events-none');
                verifyBtn.classList.remove('bg-primary', 'hover:bg-sky-700', 'shadow-primary/30');
                verifyBtn.textContent = 'Eksik Kod';
            }
        }
        
        let timeLeft = 249;
        const timer = setInterval(() => {
            timeLeft--;
            if(timeLeft > 0) {
                timerText.textContent = `${timeLeft} Sn`;
            } else {
                clearInterval(timer);
                timerText.textContent = 'Süre Doldu';
                resendBtn.classList.remove('text-slate-400', 'dark:text-slate-500', 'pointer-events-none');
                resendBtn.classList.add('text-primary');
            }
        }, 1000);
    });
    
    function verifyCode() {
        const inputs = document.querySelectorAll('#code-inputs input');
        let code = '';
        inputs.forEach(i => code += i.value);
        
        const btn = document.getElementById('verify-btn');
        const err = document.getElementById('verify-error');
        btn.textContent = 'Doğrulanıyor...';
        btn.classList.add('opacity-75', 'pointer-events-none');
        err.classList.add('hidden');
        
        const formData = new FormData();
        formData.append('email', '<?= addslashes($verify_email ?? '') ?>');
        formData.append('code', code);
        
        fetch('actions/verify_code.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if(data.status === 'success') {
                window.location.href = 'hesabim.php';
            } else {
                err.textContent = data.message;
                err.classList.remove('hidden');
                btn.textContent = 'Tekrar Dene';
                btn.classList.remove('opacity-75', 'pointer-events-none');
            }
        })
        .catch(e => {
            err.textContent = 'Bir hata oluştu.';
            err.classList.remove('hidden');
            btn.textContent = 'Tekrar Dene';
            btn.classList.remove('opacity-75', 'pointer-events-none');
        });
    }
    
    function resendCode() {
        const resendBtn = document.getElementById('resend-btn');
        resendBtn.textContent = 'Kod Gönderiliyor...';
        resendBtn.classList.add('pointer-events-none');
        
        const formData = new FormData();
        formData.append('email', '<?= addslashes($verify_email ?? '') ?>');
        
        fetch('actions/resend_code.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            if(data.status === 'success') {
                Swal.fire({ icon: 'success', title: 'Kod Gönderildi', text: 'Yeni kod başarıyla e-postanıza iletildi.', confirmButtonColor: '#006492' })
                .then(() => { window.location.reload(); });
            } else {
                Swal.fire({ icon: 'error', title: 'Hata', text: data.message || 'Kod gönderilemedi.' });
                resendBtn.textContent = 'Kodu Tekrar Gönder';
                resendBtn.classList.remove('pointer-events-none');
            }
        })
        .catch(e => {
            Swal.fire({ icon: 'error', title: 'Hata', text: 'Bağlantı hatası!' });
            resendBtn.textContent = 'Kodu Tekrar Gönder';
            resendBtn.classList.remove('pointer-events-none');
        });
    }

    </script>
    
    <?php require_once 'includes/footer_scripts.php'; ?>
</body>
</html>
