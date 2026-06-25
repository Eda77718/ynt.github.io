<?php
require_once __DIR__ . '/../core/config.php';
// CSRF Koruması (Forced logout engellemek için)
if (!isset($_GET['csrf_token']) || !validate_csrf($_GET['csrf_token'], false)) {
    header('Location: ' . $site_url . '?error=csrf');
    exit;
}

// session_start() is already called in core/config.php via secure_session()
session_unset();
session_destroy();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Çıkış Yapılıyor...</title>
</head>
<body>
    <script>
        // Clear cart or other local data if needed
        localStorage.removeItem('yntech_quote_list');
        window.location.href = '<?= $site_url ?>';
    </script>
</body>
</html>
