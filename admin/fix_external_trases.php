<?php
require_once __DIR__ . '/../core/config.php';

$res = $conn->query("SELECT id, sku, trase_url FROM products WHERE trase_url LIKE 'http%'");
$updated = 0;

$trase_dir = __DIR__ . '/../uploads/products/trase/';
if (!is_dir($trase_dir)) @mkdir($trase_dir, 0777, true);

while ($row = $res->fetch_assoc()) {
    $id = $row['id'];
    $sku = $row['sku'];
    $external_url = $row['trase_url'];
    
    echo "Processing $sku: $external_url\n";
    
    $opts = [
        "http" => [
            "method" => "GET",
            "header" => "User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36\r\n"
        ]
    ];
    $context = stream_context_create($opts);
    $content = @file_get_contents($external_url, false, $context);
    
    if ($content) {
        $filename = basename(parse_url($external_url, PHP_URL_PATH));
        if (empty($filename)) $filename = $sku . '_trase.pdf';
        $filename = preg_replace('/[^a-zA-Z0-9_.-]/', '', $filename);
        
        $local_path = $trase_dir . $filename;
        file_put_contents($local_path, $content);
        
        $db_path = 'uploads/products/trase/' . $filename;
        $conn->query("UPDATE products SET trase_url = '$db_path' WHERE id = $id");
        echo " -> Saved locally: $db_path\n";
        $updated++;
    } else {
        echo " -> FAILED TO DOWNLOAD\n";
    }
}

echo "\nTotal updated: $updated\n";
