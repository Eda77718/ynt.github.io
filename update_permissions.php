<?php
require_once __DIR__ . '/core/config.php';

$updates = [
    'product_view' => ['Ürünleri Görüntüleme', 'Ürün Yönetimi'],
    'product_manage' => ['Ürün Ekleme/Düzenleme/Silme', 'Ürün Yönetimi'],
    'category_manage' => ['Kategori Yönetimi', 'Katalog'],
    'order_view' => ['Sipariş ve Teklif Yönetimi', 'Satış'],
    'user_manage' => ['Müşteri Yönetimi', 'Kullanıcılar'],
    'auth_manage' => ['Sistem ve Yetki Yönetimi', 'Güvenlik'],
    'settings_manage' => ['Site Ayarları', 'Ayarlar']
];

foreach ($updates as $slug => $data) {
    $stmt = $conn->prepare("UPDATE admin_permissions SET name = ?, group_name = ? WHERE slug = ?");
    $stmt->bind_param("sss", $data[0], $data[1], $slug);
    $stmt->execute();
}

echo "Yetki isimleri Türkçeleştirildi ve sadeleştirildi.";
