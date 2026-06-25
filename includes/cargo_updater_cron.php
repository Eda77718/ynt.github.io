<?php
/**
 * cargo_updater_cron.php - Tüm aktif kargo takiplerini güncelleyen zamanlanmış görev betiği
 */
if (php_sapi_name() !== 'cli' && !isset($_GET['run_secret'])) {
    die("Sadece CLI üzerinden veya gizli anahtar ile çalıştırılabilir.");
}

require_once __DIR__ . "/../core/config.php";
require_once __DIR__ . "/CargoService.php";

$cargoService = new CargoService($conn);

// Son 15 gün içinde kargoya verilmiş ama henüz teslim edilmemiş siparişleri bul
$fifteenDaysAgo = date('Y-m-d H:i:s', strtotime('-15 days'));
$sql = "SELECT id, order_number FROM orders 
        WHERE status IN ('onaylandi', 'kargolandi') 
        AND kargo_takip_no IS NOT NULL 
        AND (kargo_durum NOT LIKE '%Teslim Edildi%' OR kargo_durum IS NULL)
        AND created_at > '$fifteenDaysAgo'";

$res = $conn->query($sql);
$updatedCount = 0;

echo "Cargo Sync Started: " . date('Y-m-d H:i:s') . "\n";

while ($order = $res->fetch_assoc()) {
    $result = $cargoService->updateOrderStatus($order['id']);
    if ($result['updated']) {
        echo "Updated Order #{$order['order_number']}: {$result['status']}\n";
        $updatedCount++;
    }
}

echo "Cargo Sync Finished. Updated: $updatedCount orders.\n";
?>
