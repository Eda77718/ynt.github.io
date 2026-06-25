<?php
/**
 * CargoService - YNTech E-Ticaret Kargo Takip Motoru
 * Aras, Yurtiçi, MNG gibi firmaların API entegrasyonlarını yönetir.
 */

class CargoService {
    private $db;
    
    public function __construct($dbConnection) {
        $this->db = $dbConnection;
    }

    /**
     * Kargo Durum Sorgula
     */
    public function track($provider, $trackingNo) {
        if (empty($trackingNo)) return ['status' => 'error', 'message' => 'Takip numarası boş.'];

        switch (strtolower($provider)) {
            case 'aras':
                return $this->trackAras($trackingNo);
            case 'yurtici':
                return $this->trackYurtici($trackingNo);
            case 'mng':
                return $this->trackMNG($trackingNo);
            default:
                return ['status' => 'error', 'message' => 'Desteklenmeyen kargo firması.'];
        }
    }

    /**
     * Aras Kargo API Entegrasyonu (Simülasyon/Taslak)
     */
    private function trackAras($no) {
        // GERÇEK API CALL ÖRNEĞİ (Yorum Satırı):
        /*
        $url = "https://api.araskargo.com.tr/tracking/v1/" . $no;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Authorization: Bearer YOUR_API_KEY']);
        $response = curl_exec($ch);
        curl_close($ch);
        return json_decode($response, true);
        */

        // MOCK DATA (Geliştirme Amaçlı)
        $statuses = ['Kargoya Verildi', 'Yolda', 'Dağıtımda', 'Teslim Edildi'];
        $randomStatus = $statuses[array_rand($statuses)];
        
        return [
            'status' => 'success',
            'vendor_status' => $randomStatus,
            'last_update' => date('Y-m-d H:i:s'),
            'location' => 'İstanbul Aktarma Merkezi',
            'detail' => 'Gönderiniz transfer sürecindedir.'
        ];
    }

    /**
     * Yurtiçi Kargo API Entegrasyonu
     */
    private function trackYurtici($no) {
        // Yurtiçi Kargo SOAP veya REST API entegrasyonu buraya gelecek
        return [
            'status' => 'success',
            'vendor_status' => 'Dağıtıma Çıkarıldı',
            'last_update' => date('Y-m-d H:i:s'),
            'location' => 'Beşiktaş Şube',
            'detail' => 'Kurye tarafından dağıtıma çıkarılmıştır.'
        ];
    }

    private function trackMNG($no) {
        return [
            'status' => 'success',
            'vendor_status' => 'Transfer Merkezinde',
            'last_update' => date('Y-m-d H:i:s'),
            'location' => 'Gebze Transfer',
            'detail' => 'Gönderi bir sonraki varış noktasına sevk ediliyor.'
        ];
    }

    /**
     * Veritabanındaki Kargo Durumunu Güncelle
     */
    public function updateOrderStatus($orderId) {
        $res = $this->db->query("SELECT kargo_firma, kargo_takip_no FROM orders WHERE id = $orderId");
        $order = $res->fetch_assoc();

        if ($order && !empty($order['kargo_takip_no'])) {
            $tracking = $this->track($order['kargo_firma'], $order['kargo_takip_no']);
            
            if ($tracking['status'] == 'success') {
                $status = $tracking['vendor_status'];
                $time = date('Y-m-d H:i:s');
                
                $stmt = $this->db->prepare("UPDATE orders SET kargo_durum = ?, kargo_son_guncelleme = ? WHERE id = ?");
                $stmt->bind_param("ssi", $status, $time, $orderId);
                $stmt->execute();
                
                return [
                    'updated' => true,
                    'status' => $status,
                    'last_update' => $time,
                    'location' => $tracking['location'] ?? '',
                    'detail' => $tracking['detail'] ?? ''
                ];
            }
        }
        return ['updated' => false, 'message' => 'Takip no bulunamadı veya API hatası.'];
    }
}
