<?php
/**
 * YNTech - Central AJAX Handler
 */
require_once "../core/config.php";
header('Content-Type: application/json; charset=utf-8');

$_GET = clean_input($_GET);
$_POST = clean_input($_POST);

$action = $_GET['action'] ?? $_POST['action'] ?? '';

if (empty($action)) {
    apiResponse(false, null, 'Eylem belirtilmedi.', 400);
}

// Security: Enforce CSRF for state-changing operations (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validate_csrf();
}

switch ($action) {
    case 'cargo_track':
        require_once "../includes/CargoService.php";
        $order_id = intval($_GET['order_id'] ?? 0);
        if ($order_id <= 0) apiResponse(false, null, 'Geçersiz sipariş ID.');
        
        $cargoService = new CargoService($conn);
        $result = $cargoService->updateOrderStatus($order_id);
        
        if ($result['updated']) {
            apiResponse(true, [
                'kargo_durum' => $result['status'],
                'son_guncelleme' => date('d.m.Y H:i', strtotime($result['last_update'])),
                'location' => $result['location'],
                'detail' => $result['detail']
            ]);
        } else {
            apiResponse(false, null, $result['message']);
        }
        break;

    case 'update_address':
        if (!isset($_SESSION['user_id'])) apiResponse(false, null, 'Oturum kapalı.');
        $uid = intval($_SESSION['user_id']);
        $aid = intval($_POST['address_id'] ?? 0);
        $label = $_POST['label'] ?? 'Adres';
        $fname = $_POST['first_name'] ?? '';
        $lname = $_POST['last_name'] ?? '';
        $phone = $_POST['phone'] ?? '';
        $city  = $_POST['city'] ?? '';
        $dist  = $_POST['district'] ?? '';
        $neigh = $_POST['neighborhood'] ?? '';
        $addr  = $_POST['address'] ?? '';

        if ($aid > 0) {
            $stmt = $conn->prepare("UPDATE user_addresses SET label=?, first_name=?, last_name=?, phone=?, city=?, district=?, neighborhood=?, address=? WHERE id=? AND user_id=?");
            $stmt->bind_param("ssssssssii", $label, $fname, $lname, $phone, $city, $dist, $neigh, $addr, $aid, $uid);
        } else {
            $stmt = $conn->prepare("INSERT INTO user_addresses (user_id, label, first_name, last_name, phone, city, district, neighborhood, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("issssssss", $uid, $label, $fname, $lname, $phone, $city, $dist, $neigh, $addr);
        }
        
        if ($stmt->execute()) apiResponse(true, ['message' => 'Adres kaydedildi.']);
        else apiResponse(false, null, 'Hata oluştu.');
        break;

    case 'get_currency':
        $rate = getUsdRate($conn);
        apiResponse(true, ['rate' => $rate]);
        break;

    case 'check_session':
        apiResponse(isset($_SESSION['user_id']), ['user_id' => $_SESSION['user_id'] ?? null]);
        break;

    case 'newsletter_subscribe':
        $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
        if (!$email) apiResponse(false, null, 'Geçersiz e-posta.');
        
        $stmt = $conn->prepare("INSERT IGNORE INTO newsletter (email) VALUES (?)");
        $stmt->bind_param("s", $email);
        if ($stmt->execute()) apiResponse(true, ['message' => 'Kaydınız alındı.']);
        else apiResponse(false, null, 'Hata oluştu.');
        break;

    case 'get_sync_version':
        if (file_exists(ROOT_PATH . '/core/sync_version.json')) {
            echo file_get_contents(ROOT_PATH . '/core/sync_version.json');
        } else {
            apiResponse(true, ['version' => '1.0.0']);
        }
        exit;

    default:
        apiResponse(false, null, 'Geçersiz eylem.');
        break;
}
