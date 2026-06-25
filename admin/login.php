<?php
if (session_status() === PHP_SESSION_NONE) { session_name("YNTECH_ADMIN_SESSION"); session_start(); }
require_once "../core/config.php";

// Zaten giriş yapılmışsa panele yönlendir
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_once "../includes/rate_limit.php";
    validate_csrf();
    
    $_POST = clean_input($_POST);
    
    if (!check_rate_limit('admin_login', 5, 3600)) {
        $error = "Çok fazla deneme yaptınız. Güvenliğiniz için 1 saat beklemelisiniz.";
    } else {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        $stmt = $conn->prepare("
            SELECT a.id, a.name, a.password, a.role_id, r.slug as role_slug 
            FROM admins a 
            LEFT JOIN admin_roles r ON a.role_id = r.id 
            WHERE a.username = ?
        ");
        $stmt->bind_param("s", $username);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($row = $result->fetch_assoc()) {
            if (password_verify($password, $row['password'])) {
                session_regenerate_id(true);
                
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $row['id'];
                $_SESSION['admin_user'] = $username;
                $_SESSION['admin_name'] = $row['name'];
                $_SESSION['admin_role_id'] = $row['role_id'];
                $_SESSION['admin_role'] = $row['role_slug'] ?? 'editor';
                $_SESSION['last_activity'] = time();

                $ip = $_SERVER['REMOTE_ADDR'] ?? '';
                $conn->query("UPDATE admins SET last_login_ip = '$ip' WHERE id = " . $row['id']);
                add_activity_log($conn, 'Giriş Yaptı', 'IP: ' . $ip);

                header('Location: index.php');
                exit;
            }
        }
        $error = 'Kullanıcı adı veya şifre hatalı.';
    }
}
?>
<!DOCTYPE html>
<html lang="tr" translate="no">
<head>
    <meta name="google" content="notranslate">
    <meta name="notranslate" content="true">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>YNTech | Yönetim Girişi</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/admin_login.css">
</head>
<body class="min-h-screen bg-slate-950 flex items-center justify-center p-4 relative overflow-hidden">

    <!-- Decorative Background -->
    <div class="blob w-[500px] h-[500px] bg-sky-500 -top-32 -left-32"></div>
    <div class="blob w-[400px] h-[400px] bg-blue-600 -bottom-32 -right-32"></div>
    <div class="blob w-[300px] h-[300px] bg-cyan-400 top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2"></div>

    <!-- Floating icons (decorative) -->
    <div class="absolute top-10 right-10 text-slate-100 group">
        <span class="material-symbols-outlined notranslate text-5xl" translate="no">inventory_2</span>
    </div>
    <div class="absolute bottom-20 left-10 text-slate-100 group">
        <span class="material-symbols-outlined notranslate text-4xl" translate="no">dashboard</span>
    </div>
    <div class="absolute top-1/2 -right-12 text-slate-100 group">
        <span class="material-symbols-outlined notranslate text-3xl" translate="no">category</span>
    </div>
    <div class="absolute bottom-40 -left-12 text-slate-100 group">
        <span class="material-symbols-outlined notranslate text-3xl" translate="no">settings</span>
    </div>

    <!-- Login Card -->
    <div class="glass-card rounded-[2.5rem] w-full max-w-md shadow-2xl p-10 relative z-10">

        <!-- Logo & Title -->
        <div class="text-center mb-10 fade-in">
            <div class="w-20 h-20 rounded-3xl bg-slate-900 border-4 border-white shadow-2xl flex items-center justify-center mx-auto mb-6 group-hover:rotate-12 transition-transform duration-500">
                <span class="material-symbols-outlined notranslate text-white text-3xl" translate="no">lock</span>
            </div>
            <h1 class="text-4xl font-black tracking-tighter gradient-text mb-1">YNTech</h1>
            <p class="text-slate-500 text-sm font-medium tracking-widest uppercase">Yönetim Paneli</p>
        </div>

        <!-- Timeout Bildirimi -->
        <?php if (isset($_GET['reason']) && $_GET['reason'] === 'timeout'): ?>
        <div class="mb-6 px-5 py-4 bg-amber-50 border border-amber-200 rounded-2xl flex items-center gap-3 fade-in" style="animation-delay: 0.05s;">
            <span class="material-symbols-outlined notranslate text-amber-400 shrink-0" translate="no">timer_off</span>
            <p class="text-amber-700 text-sm font-semibold">Oturum hareketsizlik nedeniyle sonlandı. Lütfen tekrar giriş yapın.</p>
        </div>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if ($error): ?>
        <div class="mb-6 px-5 py-4 bg-red-50 border border-red-200 rounded-2xl flex items-center gap-3 fade-in" style="animation-delay: 0.05s;">
            <span class="material-symbols-outlined notranslate text-red-400 shrink-0" translate="no">error</span>
            <p class="text-red-600 text-sm font-semibold"><?= htmlspecialchars($error) ?></p>
        </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" class="space-y-5">
            <input type="hidden" name="csrf_token" value="<?= get_csrf_token() ?>">
            <!-- Username -->
            <div class="fade-in delay-100">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-widest pl-1">Yönetici Adı</label>
                <div class="relative group">
                    <span class="material-symbols-outlined notranslate absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 text-xl pointer-events-none" translate="no">person</span>
                    <input type="text" name="username" required autocomplete="username" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" class="w-full pl-12 pr-6 py-4 bg-slate-50 border border-slate-100 rounded-2xl outline-none focus:bg-white focus:border-slate-900 transition-all font-bold text-sm">
                </div>
            </div>

            <!-- Password -->
            <div class="fade-in delay-200">
                <label class="block text-[10px] font-black uppercase text-slate-400 mb-3 tracking-widest pl-1">Giriş Anahtarı</label>
                <div class="relative group">
                    <span class="material-symbols-outlined notranslate absolute left-4 top-1/2 -translate-y-1/2 text-slate-300 text-xl pointer-events-none" translate="no">key</span>
                    <input type="password" name="password" id="password-field" required autocomplete="current-password" class="w-full pl-12 pr-14 py-4 bg-slate-50 border border-slate-100 rounded-2xl outline-none focus:bg-white focus:border-slate-900 transition-all font-bold text-sm">
                    <button type="button" onclick="togglePassword()" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-300 hover:text-slate-900 transition-colors">
                        <span class="material-symbols-outlined notranslate text-xl" id="eye-icon" translate="no">visibility</span>
                    </button>
                </div>
            </div>

            <!-- Submit -->
            <div class="fade-in delay-300 pt-2">
                <button type="submit" class="btn-login w-full py-4 rounded-2xl text-white font-black text-base tracking-wide flex items-center justify-center gap-3 shadow-xl">
                    <span class="material-symbols-outlined notranslate" translate="no">login</span>
                    GİRİŞ YAP
                </button>
            </div>
        </form>

        <!-- Footer note -->
        <p class="text-center text-slate-400 text-xs mt-8 fade-in delay-300">
            &copy; <?= date('Y') ?> YNTech &mdash; Yönetim Sistemi
        </p>
    </div>

    <script>
        function togglePassword() {
            const field = document.getElementById('password-field');
            const icon  = document.getElementById('eye-icon');
            if (field.type === 'password') {
                field.type = 'text';
                icon.textContent = 'visibility_off';
            } else {
                field.type = 'password';
                icon.textContent = 'visibility';
            }
        }
    </script>
</body>
</html>

