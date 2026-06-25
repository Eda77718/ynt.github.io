<?php
require __DIR__ . '/../core/config.php';
echo "=== PRODUCTS ===\n";
$r = $conn->query('DESCRIBE products');
if ($r) {
    while($row=$r->fetch_assoc()) echo $row['Field'].' | '.$row['Type']."\n";
} else {
    echo "Error describing products: " . $conn->error . "\n";
}

echo "\n=== CATEGORIES ===\n";
$r2 = $conn->query('DESCRIBE categories');
if ($r2) {
    while($row=$r2->fetch_assoc()) echo $row['Field'].' | '.$row['Type']."\n";
} else {
    echo "Error describing categories: " . $conn->error . "\n";
}
