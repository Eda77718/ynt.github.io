<?php
require_once __DIR__ . '/../core/config.php';

class SelfTest {
    public function run() {
        echo "=== YNTech System Self-Test ===\n\n";

        $this->testDatabase();
        $this->testPermissions();
        $this->testSecurityFiles();
        $this->testConstants();

        echo "\nTest Completed.\n";
    }

    private function testDatabase() {
        global $conn;
        echo "[DB] Checking connection... ";
        if ($conn && !$conn->connect_error) {
            echo "OK\n";
        } else {
            echo "FAILED\n";
        }
    }

    private function testPermissions() {
        $paths = [
            ROOT_PATH . '/uploads',
            ROOT_PATH . '/logs',
            ROOT_PATH . '/core/cache'
        ];
        echo "[FS] Checking write permissions...\n";
        foreach ($paths as $path) {
            if (!is_dir($path)) {
                echo "  ! $path does not exist (creating...)\n";
                mkdir($path, 0755, true);
            }
            if (is_writable($path)) {
                echo "  √ $path is writable\n";
            } else {
                echo "  X $path is NOT writable\n";
            }
        }
    }

    private function testSecurityFiles() {
        echo "[SEC] Checking security files...\n";
        $files = [
            ROOT_PATH . '/.htaccess',
            ROOT_PATH . '/uploads/.htaccess',
            ROOT_PATH . '/robots.txt'
        ];
        foreach ($files as $file) {
            if (file_exists($file)) {
                echo "  √ $file exists\n";
            } else {
                echo "  X $file MISSING\n";
            }
        }
    }

    private function testConstants() {
        echo "[CFG] Checking essential constants... ";
        $consts = ['ROOT_PATH'];
        foreach ($consts as $c) {
            if (!defined($c)) {
                echo "FAILED ($c undefined)\n";
                return;
            }
        }
        echo "OK\n";
    }
}

$test = new SelfTest();
$test->run();
