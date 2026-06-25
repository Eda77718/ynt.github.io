<?php
if (!defined('ROOT_PATH')) {
    define('ROOT_PATH', dirname(__DIR__));
}

// 1. Load core utilities first
require_once ROOT_PATH . '/includes/logger.php';
require_once ROOT_PATH . '/includes/security.php';

// 2. Start Secure Session
secure_session();

require_once ROOT_PATH . '/vendor/autoload.php';
require_once ROOT_PATH . '/includes/logger.php';
require_once ROOT_PATH . '/includes/security.php';

// --- Environment Variable Helpers ---
if (!function_exists('env')) {
    function env($key, $default = null) {
        $value = $_ENV[$key] ?? getenv($key);
        if ($value === false) return $default;
        
        switch (strtolower($value)) {
            case 'true':  return true;
            case 'false': return false;
            case 'null':  return null;
        }
        return $value;
    }
}

if (!function_exists('loadEnv')) {
    function loadEnv($path) {
        if (!file_exists($path)) return;
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        foreach ($lines as $line) {
            if (strpos(trim($line), '#') === 0) continue;
            $parts = explode('=', $line, 2);
            if (count($parts) === 2) {
                list($name, $value) = $parts;
                $_ENV[trim($name)] = trim($value);
                putenv(trim($name) . "=" . trim($value));
            }
        }
    }
}
loadEnv(ROOT_PATH . '/core/.env');

// Error Reporting
if (env('APP_DEBUG', false)) {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}

// Database Connection
$db_host = env('DB_HOST', '127.0.0.1');
$db_name = env('DB_NAME', 'yntech_db');
$db_user = env('DB_USER', 'root');
$db_pass = env('DB_PASS', '');

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    yn_log("DB Connection Failed: " . $conn->connect_error, 'CRITICAL');
    die("Sistem şu anda meşgul, lütfen daha sonra tekrar deneyiniz.");
}
$conn->set_charset("utf8mb4");

// Register in Container
\YNTech\Core\Container::singleton('db', function() use ($conn) {
    return $conn;
});
\YNTech\Core\Container::singleton('cache', function() {
    return new \YNTech\Services\CacheService();
});

// App Constants
$site_url = env('SITE_URL', 'http://localhost/yntech/');

// Helper Functions
if (!function_exists('h')) {
    function h($str) {
        return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('apiResponse')) {
    function apiResponse($success, $data = null, $error = null, $code = 200) {
        http_response_code($code);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => $success,
            'data'    => $data,
            'message' => $error,
            'error'   => $error
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}

if (!function_exists('getUsdRate')) {
    function getUsdRate($db) {
        $cache_file = ROOT_PATH . '/core/currency_cache.json';
        $cache_time = 3600; // 1 saat
        
        if (file_exists($cache_file)) {
            $cache_data = json_decode(file_get_contents($cache_file), true);
            if ($cache_data && (time() - $cache_data['time'] < $cache_time)) {
                return (float)$cache_data['rate'];
            }
        }

        try {
            $xml_url = "https://www.tcmb.gov.tr/kurlar/today.xml";
            $ctx = stream_context_create(['http' => ['timeout' => 10]]);
            $xml_str = @file_get_contents($xml_url, false, $ctx);
            
            if ($xml_str) {
                $xml = simplexml_load_string($xml_str);
                if ($xml) {
                    foreach ($xml->Currency as $currency) {
                        if ($currency['CurrencyCode'] == 'USD') {
                            // TCMB Efektif Satış (BanknoteSelling) kurunu çekiyoruz (Örn: 45.1191 -> 45.12)
                            $selling = (string)$currency->BanknoteSelling;
                            if (empty($selling)) {
                                $selling = (string)$currency->ForexSelling;
                            }
                            
                            if (!empty($selling)) {
                                $raw_rate = (float)str_replace(',', '.', $selling);
                                $final_rate = $raw_rate; // %2 komisyon kaldırıldı, tam TCMB Efektif Satış kuru
                                
                                @file_put_contents($cache_file, json_encode([
                                    'rate' => $final_rate,
                                    'time' => time()
                                ]));

                                $db->query("INSERT INTO currency_rates (currency, rate, updated_at) VALUES ('USD', $final_rate, NOW()) ON DUPLICATE KEY UPDATE rate = $final_rate, updated_at = NOW()");
                                
                                return $final_rate;
                            }
                        }
                    }
                }
            }
        } catch (Exception $e) {
            if (function_exists('yn_log')) yn_log("TCMB Error: " . $e->getMessage(), 'WARNING');
        }

        $res = $db->query("SELECT rate FROM currency_rates WHERE currency = 'USD' LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            return (float)$row['rate'];
        }
        
        return 34.80; // Acil durum fallback
    }
}

if (!function_exists('parsePrice')) {
    function parsePrice($priceStr) {
        if (empty($priceStr)) return 0.0;
        // Clean currency symbols and spaces
        $clean = preg_replace('/[^\d,.]/', '', $priceStr);
        // Handle formats like 1.250,00 or 1,250.00
        if (strpos($clean, ',') !== false && strpos($clean, '.') !== false) {
            if (strpos($clean, ',') > strpos($clean, '.')) {
                // European/Turkish: 1.250,00
                $clean = str_replace('.', '', $clean);
                $clean = str_replace(',', '.', $clean);
            } else {
                // US: 1,250.00
                $clean = str_replace(',', '', $clean);
            }
        } elseif (strpos($clean, ',') !== false) {
            // Only comma: could be 1250,00
            $clean = str_replace(',', '.', $clean);
        }
        return (float)$clean;
    }
}

if (!function_exists('formatPrice')) {
    function formatPrice($price) {
        return number_format($price, 2, ',', '.');
    }
}

if (!function_exists('sendEmail')) {
    function sendEmail($to, $subject, $body) {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = env('SMTP_HOST');
            $mail->SMTPAuth   = true;
            $mail->Username   = env('SMTP_USER');
            $mail->Password   = env('SMTP_PASS');
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
            $mail->Port       = env('SMTP_PORT', 587);
            $mail->CharSet    = 'UTF-8';

            $mail->setFrom(env('SMTP_USER'), 'YNTech');
            $mail->addAddress($to);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body    = $body;

            return $mail->send();
        } catch (Exception $e) {
            yn_log("Email Error: " . $mail->ErrorInfo, 'ERROR');
            return false;
        }
    }
}

if (!function_exists('syncGuestQuotes')) {
    function syncGuestQuotes($db, $userId, $guestQuotesJson) {
        if (empty($guestQuotesJson)) return;
        $items = json_decode($guestQuotesJson, true);
        if (!is_array($items)) return;

        foreach ($items as $item) {
            $pid = intval($item['id'] ?? 0);
            $qty = intval($item['quantity'] ?? 1);
            if ($pid <= 0) continue;

            // Check if already exists in DB for this user
            $check = $db->prepare("SELECT id FROM quote_items WHERE user_id = ? AND product_id = ? LIMIT 1");
            $check->bind_param("ii", $userId, $pid);
            $check->execute();
            if (!$check->get_result()->fetch_assoc()) {
                $ins = $db->prepare("INSERT INTO quote_items (user_id, product_id, quantity) VALUES (?, ?, ?)");
                $ins->bind_param("iii", $userId, $pid, $qty);
                $ins->execute();
                $ins->close();
            }
            $check->close();
        }
    }
}

if (!function_exists('getColorHex')) {
    function getColorHex($colorName) {
        $colors = [
            'Siyah' => '#0f172a',
            'Beyaz' => '#ffffff',
            'Gri' => '#64748b',
            'Kırmızı' => '#ef4444',
            'Mavi' => '#3b82f6',
            'Lacivert' => '#1e3a8a',
            'Yeşil' => '#22c55e',
            'Sarı' => '#eab308',
            'Turuncu' => '#f97316',
            'Mor' => '#a855f7',
            'Pembe' => '#ec4899',
            'Kahverengi' => '#78350f',
            'Gümüş' => '#cbd5e1',
            'Altın' => '#fbbf24',
            'Rose Gold' => '#fda4af',
            'Bordo' => '#7f1d1d',
            'Turkuaz' => '#06b6d4',
            'Haki' => '#4d7c0f'
        ];
        $key = mb_convert_case(trim($colorName), MB_CASE_TITLE, "UTF-8");
        return $colors[$key] ?? null;
    }
}

if (!function_exists('tr_date')) {
    function tr_date($format, $datetime = 'now') {
        $z = date($format, strtotime($datetime));
        $gunler = [
            'Monday'    => 'Pazartesi', 'Tuesday'  => 'Salı', 'Wednesday' => 'Çarşamba',
            'Thursday'  => 'Perşembe', 'Friday'   => 'Cuma', 'Saturday'  => 'Cumartesi',
            'Sunday'    => 'Pazar',
            'Mon' => 'Pzt', 'Tue' => 'Sal', 'Wed' => 'Çar', 'Thu' => 'Per', 'Fri' => 'Cum', 'Sat' => 'Cmt', 'Sun' => 'Paz'
        ];
        $aylar = [
            'January'   => 'Ocak', 'February'  => 'Şubat', 'March'     => 'Mart',
            'April'     => 'Nisan', 'May'       => 'Mayıs', 'June'      => 'Haziran',
            'July'      => 'Temmuz', 'August'    => 'Ağustos', 'September' => 'Eylül',
            'October'   => 'Ekim', 'November'  => 'Kasım', 'December'  => 'Aralık'
        ];
        foreach($gunler as $en => $tr) $z = str_replace($en, $tr, $z);
        foreach($aylar as $en => $tr) $z = str_replace($en, $tr, $z);
        return $z;
    }
}

if (!function_exists('add_activity_log')) {
    function add_activity_log($db, $action, $detail = '') {
        if (empty($db)) return;
        $admin_id   = $_SESSION['admin_id'] ?? 0;
        $admin_user = $_SESSION['admin_user'] ?? 'system';
        $ip         = $_SERVER['REMOTE_ADDR'] ?? '';
        $action     = substr((string)$action, 0, 255);
        $detail     = substr((string)$detail, 0, 500);

        $db->query("CREATE TABLE IF NOT EXISTS activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_id INT DEFAULT 0,
            admin_user VARCHAR(100) DEFAULT '',
            action VARCHAR(255) DEFAULT '',
            detail VARCHAR(500) DEFAULT '',
            ip VARCHAR(45) DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $stmt = $db->prepare("INSERT INTO activity_logs (admin_id, admin_user, action, detail, ip, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
        if ($stmt) {
            $stmt->bind_param("issss", $admin_id, $admin_user, $action, $detail, $ip);
            $stmt->execute();
            $stmt->close();
        }
    }
}

if (!function_exists('log_user_activity')) {
    function log_user_activity($db, $action, $detail = '') {
        if (empty($db)) return;
        $user_id = $_SESSION['user_id'] ?? 0;
        $ip      = $_SERVER['REMOTE_ADDR'] ?? '';
        
        $db->query("CREATE TABLE IF NOT EXISTS user_activity_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT DEFAULT 0,
            action VARCHAR(255) DEFAULT '',
            detail VARCHAR(500) DEFAULT '',
            ip VARCHAR(45) DEFAULT '',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");

        $stmt = $db->prepare("INSERT INTO user_activity_logs (user_id, action, detail, ip) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param("isss", $user_id, $action, $detail, $ip);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// 4. Global Error & Exception Handling (Professional Grade)
set_error_handler(function($errno, $errstr, $errfile, $errline) use ($conn) {
    if (!(error_reporting() & $errno)) return;
    $msg = "[$errno] $errstr in $errfile on line $errline";
    yn_log($msg, 'PHP_ERROR');
    return false;
});

set_exception_handler(function($e) {
    $msg = "Exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine();
    yn_log($msg, 'CRITICAL');
    if (env('APP_DEBUG')) {
        echo "<div style='padding:20px; background:#fee2e2; border:2px solid #ef4444; border-radius:10px; font-family:monospace; margin:20px;'>
                <h3 style='color:#b91c1c; margin-top:0;'>Fatal System Exception</h3>
                <p><b>Message:</b> " . h($e->getMessage()) . "</p>
                <p><b>File:</b> " . h($e->getFile()) . " (Line: " . $e->getLine() . ")</p>
                <pre style='background:#fff; padding:10px; border-radius:5px;'>" . h($e->getTraceAsString()) . "</pre>
              </div>";
    } else {
        echo "<div style='text-align:center; padding:100px; font-family:sans-serif;'>
                <h1 style='color:#0f172a;'>Ups! Bir şeyler ters gitti.</h1>
                <p style='color:#64748b;'>Sistem şu anda teknik bir sorun yaşıyor. Lütfen daha sonra tekrar deneyiniz.</p>
              </div>";
    }
    exit;
});
