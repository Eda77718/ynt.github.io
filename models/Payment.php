<?php
namespace YNTech\Models;

class Payment {
    private $db;
    private $config;

    public function __construct($db) {
        $this->db = $db;
        
        // Fetch from DB first, fallback to .env
        $res = $db->query("SELECT setting_key, setting_value FROM site_settings WHERE setting_key LIKE 'iyzico%' OR setting_key = 'payment_mode'");
        $settings = [];
        while($row = $res->fetch_assoc()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $this->config = [
            'iyzico_api_key'    => $settings['iyzico_api_key'] ?? env('IYZICO_API_KEY'),
            'iyzico_secret_key' => $settings['iyzico_secret_key'] ?? env('IYZICO_SECRET_KEY'),
            'iyzico_base_url'   => $settings['iyzico_base_url'] ?? env('IYZICO_BASE_URL', 'https://sandbox-api.iyzipay.com'),
            'payment_mode'      => $settings['payment_mode'] ?? env('PAYMENT_MODE', 'test')
        ];
    }

    /**
     * Process payment via Iyzico
     */
    public function processIyzico($orderData, $cardData) {
        if (!$this->config['iyzico_api_key']) {
            yn_log("Iyzico API Key missing!", 'ERROR');
            return ['success' => false, 'message' => 'Ödeme altyapısı yapılandırılmamış.'];
        }

        // TODO: Iyzico SDK Integration logic here
        // This is where we would call \Iyzipay\Request\CreatePaymentRequest
        
        return ['success' => false, 'message' => 'Iyzico entegrasyonu henüz tamamlanmadı.'];
    }

    /**
     * Simulation mode for testing (More secure than before)
     */
    public function processTestPayment($data) {
        if (env('APP_ENV') !== 'dev') {
            yn_log("Test payment attempted in production!", 'WARNING');
            return false;
        }
        
        $cardNumber = preg_replace('/\D/', '', $data['cc_number'] ?? '');
        if (strlen($cardNumber) < 16) return false;
        
        $last4 = substr($cardNumber, -4);
        yn_log("TEST PAYMENT: Amount: {$data['total']} | Card: ****{$last4}", 'INFO');
        
        return true;
    }
}
