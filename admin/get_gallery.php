<?php
require_once "../core/config.php";

header('Content-Type: application/json');

if (isset($_GET['id'])) {
    $id = intval($_GET['id']);
    $images = [];
    $res = $conn->query("SELECT id, image_path FROM product_images WHERE product_id = $id ORDER BY sort_order ASC, id ASC");
    while ($row = $res->fetch_assoc()) {
        $images[] = $row;
    }
    echo json_encode($images);
} else {
    echo json_encode([]);
}
?>
