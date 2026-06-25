<?php
require_once __DIR__ . '/core/config.php';

$conn->query("UPDATE admin_roles SET name = 'Genel Yönetim' WHERE slug = 'super_admin'");
$conn->query("UPDATE admin_roles SET name = 'Editör Departmanı' WHERE slug = 'editor'");
$conn->query("UPDATE admin_roles SET name = 'Satış Departmanı' WHERE slug = 'sales'");

echo "Departman isimleri güncellendi.";
