<?php
require_once 'core/config.php';

function migrate($conn, $id, $sql, $description) {
    // Check if migration already run
    $check = $conn->query("SELECT id FROM migrations WHERE id = '$id'");
    if ($check && $check->num_rows > 0) {
        return; // Already run
    }

    echo "Migrating [$id]: $description... ";
    if ($conn->query($sql)) {
        $conn->query("INSERT INTO migrations (id, description) VALUES ('$id', '$description')");
        echo "SUCCESS\n";
    } else {
        echo "FAILED (" . $conn->error . ")\n";
    }
}

// Ensure migrations table exists
$conn->query("CREATE TABLE IF NOT EXISTS migrations (
    id VARCHAR(100) PRIMARY KEY,
    description TEXT,
    executed_at DATETIME DEFAULT CURRENT_TIMESTAMP
)");

// MIGRATIONS
migrate($conn, '2024_04_29_001', "ALTER TABLE admins ADD COLUMN role VARCHAR(20) DEFAULT 'editor' AFTER password", "Add role to admins");
migrate($conn, '2024_04_29_002', "UPDATE admins SET role='superadmin' WHERE id=1", "Set superadmin");
migrate($conn, '2024_04_29_003', "ALTER TABLE users ADD COLUMN last_activity DATETIME DEFAULT CURRENT_TIMESTAMP", "Add activity tracking to users");

echo "Migration process finished.\n";
