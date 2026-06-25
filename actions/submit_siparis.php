<?php
require_once __DIR__ . '/../core/config.php';

use YNTech\Models\User;
use YNTech\Models\Cart;
use YNTech\Models\Payment;
use YNTech\Services\OrderService;

if (!isset($_SESSION['user_id'])) {
    apiResponse(false, null, 'Oturum süresi dolmuş.', 401);
}

// Security Checks
validate_csrf();
$_POST = clean_input($_POST);

function is_qty_valid_for_rule(int $qty, int $minQty, int $stepQty): bool {
    if ($qty < $minQty) return false;
    return ($qty - $minQty) % $stepQty === 0;
}

$user_id = intval($_SESSION['user_id']);
$userModel = new User($conn);
$userData = $userModel->getById($user_id);

if (!$userData) {
    apiResponse(false, null, 'Kullanıcı bulunamadı.');
}

// Prepare Delivery Data
$address_id = $_POST['address_id'] ?? '';
$delivery = [
    'full_name' => '',
    'email'     => $userData['email'],
    'phone'     => '',
    'address'   => '',
    'city'      => '',
    'district'  => '',
    'neighborhood' => ''
];

if (!empty($address_id) && $address_id !== 'new') {
    $a_stmt = $conn->prepare("SELECT * FROM user_addresses WHERE id = ? AND user_id = ?");
    $a_stmt->bind_param("ii", $address_id, $user_id);
    $a_stmt->execute();
    $addr_data = $a_stmt->get_result()->fetch_assoc();
    
    if ($addr_data) {
        $delivery['full_name'] = $addr_data['first_name'] . ' ' . $addr_data['last_name'];
        $delivery['phone']     = preg_replace('/[^0-9]/', '', $addr_data['phone']);
        $delivery['address']   = $addr_data['neighborhood'] . ' Mah. ' . $addr_data['address'] . ' ' . $addr_data['district'] . '/' . $addr_data['city'];
        $delivery['city']      = $addr_data['city'];
        $delivery['district']  = $addr_data['district'];
        $delivery['neighborhood'] = $addr_data['neighborhood'];
    }
} else {
    $fn = trim($_POST['first_name'] ?? '');
    $ln = trim($_POST['last_name'] ?? '');
    $delivery['full_name'] = trim($fn . ' ' . $ln);
    $delivery['phone']     = preg_replace('/[^0-9]/', '', $_POST['phone_manual'] ?? '');
    $delivery['city']      = trim($_POST['city'] ?? '');
    $delivery['district']  = trim($_POST['district'] ?? '');
    $delivery['neighborhood'] = trim($_POST['neighborhood'] ?? '');
    $addr_text = trim($_POST['address_manual'] ?? '');
    $delivery['address']   = trim($addr_text . ' ' . ($delivery['neighborhood'] ? $delivery['neighborhood'] . ' Mah. ' : '') . $delivery['district'] . '/' . $delivery['city']);
    
    // Address saving logic remains here as it's part of the request handling
    if (isset($_POST['save_new_address']) && $_POST['save_new_address'] == '1') {
        $label = trim($_POST['label'] ?? 'Ev');
        $ins = $conn->prepare("INSERT INTO user_addresses (user_id, label, first_name, last_name, phone, city, district, neighborhood, address) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $ins->bind_param("issssssss", $user_id, $label, $fn, $ln, $delivery['phone'], $delivery['city'], $delivery['district'], $delivery['neighborhood'], $addr_text);
        $ins->execute();
    }
}

if (empty($delivery['full_name']) || empty($delivery['phone']) || empty($delivery['address'])) {
    apiResponse(false, null, 'Lütfen teslimat bilgilerini eksiksiz doldurun.');
}

// Payment Verification (Professional Flow)
$payment = new Payment($conn);
$paymentResult = ['success' => false];

if (env('APP_ENV') === 'dev' || env('FORCE_TEST_PAYMENT', false)) {
    // Dev ortamında veya zorunlu test modunda test ödemesini çalıştır
    $paymentResult['success'] = $payment->processTestPayment($_POST);
} else {
    // Prod ortamında gerçek Iyzico entegrasyonu (SDK kurulduğunda aktif olur)
    $paymentResult = $payment->processIyzico($delivery, $_POST);
}

if (!$paymentResult['success']) {
    $errorMsg = $paymentResult['message'] ?? 'Ödeme işlemi başarısız. Lütfen kart bilgilerinizi kontrol edin.';
    apiResponse(false, null, $errorMsg);
}

// Delegate to OrderService (Calculations & Validations are now centralized there)
$orderService = new OrderService($conn, $user_id);
$result = $orderService->processCheckout([
    'billing_type' => $_POST['billing_type'] ?? 'individual',
    'company_name' => $_POST['company_name'] ?? '',
    'tax_office'   => $_POST['tax_office'] ?? '',
    'tax_no'       => $_POST['tax_no'] ?? '',
    'full_name'    => $delivery['full_name'],
    'email'        => $delivery['email'],
    'phone'        => $delivery['phone'],
    'address'      => $delivery['address'],
    'city'         => $delivery['city'],
    'district'     => $delivery['district'],
    'neighborhood' => $delivery['neighborhood'],
    'note'         => $_POST['note'] ?? '',
    'kargo_firma'  => $_POST['kargo_firma'] ?? 'aras',
    'kargo_ucret_tipi' => $_POST['kargo_ucret_tipi'] ?? 'prepaid'
]);

if ($result['success']) {
    // Async Sync
    $sync_script = ROOT_PATH . '/actions/sync/generate_cats.php';
    @shell_exec('php ' . escapeshellarg($sync_script) . ' > /dev/null 2>&1 &');

    apiResponse(true, [
        'message' => "Siparişiniz başarıyla alındı. No: <b>{$result['order_number']}</b>.",
        'order_number' => $result['order_number']
    ]);
} else {
    apiResponse(false, null, $result['message'] ?? 'Sipariş kaydedilirken bir hata oluştu.');
}
