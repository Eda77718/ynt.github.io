<?php

class AdminAuth {
    private static $permissions = null;

    /**
     * Kullanıcının giriş yapıp yapmadığını kontrol eder.
     */
    public static function check() {
        if (session_status() === PHP_SESSION_NONE) {
            session_name("YNTECH_ADMIN_SESSION");
            session_start();
        }
        return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    }

    /**
     * Mevcut yöneticinin belirli bir yetkisi olup olmadığını kontrol eder.
     */
    public static function can($permission_slug) {
        if (!self::check()) return false;

        // Süper yönetici her şeye yetkilidir
        if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'super_admin') {
            return true;
        }

        if (self::$permissions === null) {
            self::loadPermissions();
        }

        return in_array($permission_slug, self::$permissions);
    }

    /**
     * Sayfa başında yetki kontrolü yapar, yetki yoksa durdurur.
     */
    public static function require($permission_slug) {
        if (!self::can($permission_slug)) {
            header('HTTP/1.1 403 Forbidden');
            echo "<h1>403 - Yetkisiz Erişim</h1>";
            echo "<p>Bu sayfayı görüntülemek için gerekli yetkiye sahip değilsiniz.</p>";
            echo "<a href='index.php'>Panele Dön</a>";
            exit;
        }
    }

    /**
     * Kullanıcının izinlerini veritabanından çeker ve session/cache'e atar.
     */
    private static function loadPermissions() {
        global $conn;
        if (!isset($conn)) {
            require_once __DIR__ . '/../core/config.php';
        }

        $admin_id = $_SESSION['admin_id'];
        
        // Kullanıcının rolüne göre izinleri getir
        $query = "
            SELECT p.slug 
            FROM admin_permissions p
            JOIN admin_role_permissions rp ON p.id = rp.permission_id
            JOIN admins a ON rp.role_id = a.role_id
            WHERE a.id = ?
        ";
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $admin_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        self::$permissions = [];
        while ($row = $result->fetch_assoc()) {
            self::$permissions[] = $row['slug'];
        }
    }
}
