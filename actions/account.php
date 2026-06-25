<?php
session_start();
require_once "../core/config.php";

$action = $_GET['action'] ?? '';

if (!isset($_SESSION['user_id'])) {
    header("Location: giris.php");
    exit();
}

$user_id = $_SESSION['user_id'];

if ($action === 'close_account') {
    if (!isset($_GET['csrf_token']) || !verify_csrf_token($_GET['csrf_token'])) {
        header("Location: ../hesabim.php?view=profile&error=security_token_invalid");
        exit();
    }

    $email = '';
    $stmt_email = $conn->prepare("SELECT email FROM users WHERE id = ?");
    $stmt_email->bind_param("i", $user_id);
    $stmt_email->execute();
    $res_email = $stmt_email->get_result()->fetch_assoc();
    if ($res_email) $email = $res_email['email'];
    $stmt_email->close();

    // Start transaction
    $conn->begin_transaction();

    try {
        // Delete cart items
        $stmt_cart = $conn->prepare("DELETE FROM cart_items WHERE user_id = ?");
        $stmt_cart->bind_param("i", $user_id);
        $stmt_cart->execute();

        // Delete quote items
        $stmt_qi = $conn->prepare("DELETE FROM quote_items WHERE user_id = ?");
        $stmt_qi->bind_param("i", $user_id);
        $stmt_qi->execute();

        // Delete user addresses
        $stmt_addr = $conn->prepare("DELETE FROM user_addresses WHERE user_id = ?");
        $stmt_addr->bind_param("i", $user_id);
        $stmt_addr->execute();

        // Delete orders
        $stmt_orders = $conn->prepare("DELETE FROM orders WHERE user_id = ?");
        $stmt_orders->bind_param("i", $user_id);
        $stmt_orders->execute();

        // Delete quote requests by email
        if (!empty($email)) {
            $stmt_quotes = $conn->prepare("DELETE FROM quote_requests WHERE email = ?");
            $stmt_quotes->bind_param("s", $email);
            $stmt_quotes->execute();
        }

        // Delete user
        $stmt_user = $conn->prepare("DELETE FROM users WHERE id = ?");
        $stmt_user->bind_param("i", $user_id);
        $stmt_user->execute();

        $conn->commit();

        // Success: Logout and redirect
        session_destroy();
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Hesap Kapatılıyor...</title>
</head>
<body>
    <script>
        localStorage.removeItem('yntech_quote_list');
        window.location.href = '../giris.php?status=account_closed';
    </script>
</body>
</html>
<?php
        exit();
    } catch (Exception $e) {
        $conn->rollback();
        header("Location: hesabim.php?view=profile&status=account_closure_failed");
        exit();
    }
} else {
    header("Location: hesabim.php");
    exit();
}
?>
