<?php
/**
 * YNTech Security Helpers
 */

if (!function_exists('clean_input')) {
    /**
     * Deep sanitization for inputs
     */
    function clean_input($data) {
        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = clean_input($value);
            }
        } else {
            $data = trim((string)$data);
            $data = stripslashes($data);
            // Protect against XSS but keep some safety for non-HTML fields
            $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
        }
        return $data;
    }
}

if (!function_exists('validate_email')) {
    function validate_email($email) {
        return filter_var(trim($email), FILTER_VALIDATE_EMAIL);
    }
}

if (!function_exists('cast_int')) {
    function cast_int($val, $default = 0) {
        return (isset($val) && is_numeric($val)) ? intval($val) : $default;
    }
}

if (!function_exists('cast_float')) {
    function cast_float($val, $default = 0.0) {
        if (!isset($val)) return $default;
        $val = str_replace(',', '.', (string)$val);
        return is_numeric($val) ? floatval($val) : $default;
    }
}

if (!function_exists('sanitize_string')) {
    function sanitize_string($str, $length = null) {
        $str = strip_tags(trim((string)$str));
        if ($length !== null) {
            $str = mb_substr($str, 0, $length);
        }
        return $str;
    }
}

if (!function_exists('validate_csrf')) {
    /**
     * Strict CSRF validation with optional exit
     */
    function validate_csrf($token = null, $exit = true) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        if ($token === null) {
            $token = $_POST['csrf_token'] ?? $_GET['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        }
        
        $valid = !empty($token) && isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
        
        if (!$valid && $exit) {
            if (function_exists('yn_log')) {
                yn_log("CSRF Validation Failed - IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'Unknown'), 'WARNING');
            }
            if (isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
                header('Content-Type: application/json');
                http_response_code(403);
                echo json_encode(['success' => false, 'error' => 'Security Token Invalid (CSRF)']);
            } else {
                http_response_code(403);
                die("Güvenlik Hatası: Geçersiz CSRF Token.");
            }
            exit;
        }
        
        return $valid;
    }
}

if (!function_exists('verify_csrf_token')) {
    /**
     * Alias for validate_csrf (Legacy support)
     */
    function verify_csrf_token($token) {
        return validate_csrf($token, false);
    }
}

if (!function_exists('get_csrf_token')) {
    /**
     * Returns the current CSRF token, generating one if it doesn't exist
     */
    function get_csrf_token() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Echoes a hidden CSRF input field
     */
    function csrf_field() {
        echo '<input type="hidden" name="csrf_token" value="' . get_csrf_token() . '">';
    }
}

if (!function_exists('validate_upload')) {
    /**
     * Securely validates an uploaded file
     */
    function validate_upload($file_info, $allowed_types = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], $max_size = 5242880) {
        if (!isset($file_info['tmp_name']) || empty($file_info['tmp_name'])) {
            return ['valid' => false, 'error' => 'Dosya yüklenemedi.'];
        }

        if ($file_info['size'] > $max_size) {
            return ['valid' => false, 'error' => 'Dosya boyutu çok büyük.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime_type = $finfo->file($file_info['tmp_name']);

        if (!in_array($mime_type, $allowed_types)) {
            return ['valid' => false, 'error' => 'Geçersiz dosya tipi: ' . $mime_type];
        }

        // Sanitize filename
        $extension = pathinfo($file_info['name'], PATHINFO_EXTENSION);
        $new_name = bin2hex(random_bytes(16)) . '.' . $extension;

        return ['valid' => true, 'mime' => $mime_type, 'new_name' => $new_name];
    }
}

if (!function_exists('secure_session')) {
    /**
     * Enhanced session security
     */
    function secure_session() {
        if (session_status() === PHP_SESSION_NONE) {
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'domain' => '',
                'secure' => isset($_SERVER['HTTPS']),
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            session_start();
        }
        
        // Session Timeout (Inactivity) - 2 hours
        $timeout = 7200;
        if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity'] > $timeout)) {
            session_unset();
            session_destroy();
            return;
        }
        $_SESSION['last_activity'] = time();

        if (!isset($_SESSION['created_at'])) {
            $_SESSION['created_at'] = time();
            $_SESSION['ip_address'] = $_SERVER['REMOTE_ADDR'] ?? '';
            $_SESSION['user_agent'] = $_SERVER['HTTP_USER_AGENT'] ?? '';
        } else {
            if (time() - $_SESSION['created_at'] > 1800) {
                session_regenerate_id(true);
                $_SESSION['created_at'] = time();
            }
        }
    }
}

if (!function_exists('has_role')) {
    /**
     * Check if current admin has specific role
     */
    function has_role($role) {
        if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            return false;
        }
        $current_role = $_SESSION['admin_role'] ?? 'editor';
        if ($current_role === 'superadmin') return true; // Superadmin has all rights
        return $current_role === $role;
    }
}

if (!function_exists('is_admin')) {
    /**
     * Simple check for admin login
     */
    function is_admin() {
        return isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
    }
}
