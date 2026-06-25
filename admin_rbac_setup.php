<?php
require_once __DIR__ . '/core/config.php';

// Veritabanı tablolarını oluştur
$queries = [
    // İzinler tablosu
    "CREATE TABLE IF NOT EXISTS `admin_permissions` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(100) NOT NULL,
        `slug` varchar(100) NOT NULL,
        `group_name` varchar(100) NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    // Roller tablosu
    "CREATE TABLE IF NOT EXISTS `admin_roles` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `name` varchar(100) NOT NULL,
        `slug` varchar(100) NOT NULL,
        PRIMARY KEY (`id`),
        UNIQUE KEY `slug` (`slug`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

    // Rol-İzin eşleşme tablosu
    "CREATE TABLE IF NOT EXISTS `admin_role_permissions` (
        `role_id` int(11) NOT NULL,
        `permission_id` int(11) NOT NULL,
        PRIMARY KEY (`role_id`,`permission_id`),
        FOREIGN KEY (`role_id`) REFERENCES `admin_roles` (`id`) ON DELETE CASCADE,
        FOREIGN KEY (`permission_id`) REFERENCES `admin_permissions` (`id`) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
];

echo "Tablolar oluşturuluyor...\n";
foreach ($queries as $q) {
    if ($conn->query($q)) {
        echo "Başarılı: " . substr($q, 0, 50) . "...\n";
    } else {
        echo "Hata: " . $conn->error . "\n";
    }
}

// Varsayılan Rolleri Ekle
$conn->query("INSERT IGNORE INTO `admin_roles` (`name`, `slug`) VALUES ('Süper Yönetici', 'super_admin'), ('Editör', 'editor'), ('Satış Temsilcisi', 'sales')");

// Varsayılan İzinleri Ekle
$permissions = [
    ['Ürün Listeleme', 'product_view', 'Ürünler'],
    ['Ürün Ekleme/Düzenleme', 'product_edit', 'Ürünler'],
    ['Ürün Silme', 'product_delete', 'Ürünler'],
    ['Kategori Yönetimi', 'category_manage', 'Kategoriler'],
    ['Sipariş Listeleme', 'order_view', 'Siparişler'],
    ['Sipariş Düzenleme', 'order_edit', 'Siparişler'],
    ['Sipariş Silme', 'order_delete', 'Siparişler'],
    ['Kullanıcı Yönetimi', 'user_manage', 'Kullanıcılar'],
    ['Site Ayarları', 'settings_manage', 'Ayarlar'],
    ['Yetkilendirme Yönetimi', 'auth_manage', 'Ayarlar']
];

echo "İzinler tanımlanıyor...\n";
foreach ($permissions as $p) {
    $stmt = $conn->prepare("INSERT IGNORE INTO `admin_permissions` (`name`, `slug`, `group_name`) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $p[0], $p[1], $p[2]);
    $stmt->execute();
}

// Süper Yöneticiye tüm izinleri ata
$super_admin_id = $conn->query("SELECT id FROM admin_roles WHERE slug = 'super_admin'")->fetch_assoc()['id'];
$all_perms = $conn->query("SELECT id FROM admin_permissions");
while($perm = $all_perms->fetch_assoc()) {
    $conn->query("INSERT IGNORE INTO admin_role_permissions (role_id, permission_id) VALUES ($super_admin_id, {$perm['id']})");
}

echo "İşlem tamamlandı.";
