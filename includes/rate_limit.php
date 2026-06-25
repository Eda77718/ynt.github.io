<?php
/**
 * YNTech Rate Limiting Utility
 * Prevents bot spam by limiting actions based on IP address.
 */

function check_rate_limit($action, $limit = 5, $window_seconds = 3600) {
    global $conn;

    // Garanti olsun diye tabloyu oluştur (id, ip, action, created_at)
    $conn->query("CREATE TABLE IF NOT EXISTS rate_limits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ip_address VARCHAR(45) NOT NULL,
        action_key VARCHAR(50) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX (ip_address),
        INDEX (action_key),
        INDEX (created_at)
    ) ENGINE=InnoDB");

    // Temizlik: Pencere dışındaki eski kayıtları sil (opsiyonel ama iyi olur)
    // $conn->query("DELETE FROM rate_limits WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)");

    $ip = $_SERVER['REMOTE_ADDR'];
    
    // Mevcut penceredeki deneme sayısını bul
    $stmt = $conn->prepare("SELECT COUNT(*) as total FROM rate_limits WHERE ip_address = ? AND action_key = ? AND created_at > DATE_SUB(NOW(), INTERVAL ? SECOND)");
    $stmt->bind_param("ssi", $ip, $action, $window_seconds);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    
    if ($res['total'] >= $limit) {
        return false; // Limit aşıldı
    }

    // Yeni denemeyi kaydet
    $stmt_ins = $conn->prepare("INSERT INTO rate_limits (ip_address, action_key) VALUES (?, ?)");
    $stmt_ins->bind_param("ss", $ip, $action);
    $stmt_ins->execute();

    return true;
}
