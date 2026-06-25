<?php
/**
 * YNTech Centralized Logging System
 */

if (!function_exists('yn_log')) {
    function yn_log($message, $level = 'INFO') {
        global $conn;
        $log_dir = __DIR__ . '/../logs';
        if (!is_dir($log_dir)) {
            mkdir($log_dir, 0777, true);
        }
        
        $date = date('Y-m-d H:i:s');
        $log_file = $log_dir . '/' . date('Y-m-d') . '.log';
        $log_entry = "[{$date}] [{$level}] {$message}" . PHP_EOL;
        
        file_put_contents($log_file, $log_entry, FILE_APPEND);

        // Database Logging
        if (isset($conn) && $conn instanceof \mysqli) {
            try {
                $conn->query("CREATE TABLE IF NOT EXISTS system_errors (
                    id INT AUTO_INCREMENT PRIMARY KEY,
                    level VARCHAR(20) DEFAULT 'INFO',
                    message TEXT,
                    file VARCHAR(255) DEFAULT '',
                    line INT DEFAULT 0,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");

                // Parse message for file/line if it's a PHP error
                $file = '';
                $line = 0;
                if (preg_match('/in (.*) on line (\d+)/', $message, $matches)) {
                    $file = $matches[1];
                    $line = intval($matches[2]);
                }

                $stmt = $conn->prepare("INSERT INTO system_errors (level, message, file, line) VALUES (?, ?, ?, ?)");
                if ($stmt) {
                    $stmt->bind_param("sssi", $level, $message, $file, $line);
                    $stmt->execute();
                    $stmt->close();
                }
            } catch (\Exception $e) {
                // Fail silently to avoid infinite loops if DB fails
            }
        }
    }
}

if (!function_exists('yn_perf_log')) {
    /**
     * Log performance metrics (execution time)
     */
    function yn_perf_log($action, $startTime) {
        $duration = microtime(true) - $startTime;
        $memory = round(memory_get_peak_usage() / 1024 / 1024, 2);
        yn_log("PERF: {$action} took " . round($duration, 4) . "s (Peak Memory: {$memory}MB)", 'DEBUG');
    }
}

// Global Exception Handler
set_exception_handler(function ($exception) {
    yn_log("Uncaught Exception: " . $exception->getMessage() . " in " . $exception->getFile() . " on line " . $exception->getLine(), 'CRITICAL');
    
    if (env('APP_DEBUG', false)) {
        echo "<h1>Fatal Error</h1>";
        echo "<p>" . $exception->getMessage() . "</p>";
    } else {
        echo "<h1>Bir hata oluştu</h1>";
        echo "<p>Lütfen daha sonra tekrar deneyiniz.</p>";
    }
    exit;
});

// Global Error Handler
set_error_handler(function ($errno, $errstr, $errfile, $errline) {
    if (!(error_reporting() & $errno)) return false;
    
    $level = 'ERROR';
    switch ($errno) {
        case E_USER_ERROR: $level = 'ERROR'; break;
        case E_USER_WARNING: $level = 'WARNING'; break;
        case E_USER_NOTICE: $level = 'NOTICE'; break;
        default: $level = 'PHP_ERROR'; break;
    }
    
    yn_log("PHP Error: {$errstr} in {$errfile} on line {$errline}", $level);
    return true;
});
