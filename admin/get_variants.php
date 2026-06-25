<?php
require_once "../core/config.php";

header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $variants = [];
    $res = $conn->query("SELECT id, variant_type, variant_value FROM product_variants WHERE product_id = $id ORDER BY sort_order ASC, id ASC");
    while ($row = $res->fetch_assoc()) {
        $variants[] = $row;
    }
    echo json_encode($variants);
} else {
    echo json_encode([]);
}
?>
