<?php
require_once __DIR__ . '/core/config.php';

// admins tablosuna role_id ekle
$conn->query("ALTER TABLE admins ADD COLUMN role_id INT DEFAULT NULL AFTER role");

// Mevcut metin rollerini role_id ile eşle
$conn->query("UPDATE admins a JOIN admin_roles r ON a.role = r.slug SET a.role_id = r.id");

// Role_id'si boş kalanları (eşleşmeyenleri) editor yapalım
$editor_role = $conn->query("SELECT id FROM admin_roles WHERE slug = 'editor'")->fetch_assoc()['id'];
$conn->query("UPDATE admins SET role_id = $editor_role WHERE role_id IS NULL");

echo "admins tablosu role_id sütunu ile güncellendi.";
