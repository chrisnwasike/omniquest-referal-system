<?php
/**
 * Cryptomus Payment Gateway Configuration
 */

class Cryptomus {
    private $merchantId;
    private $apiKey;
    private $paymentKey;
    private $webhookSecret;
    private $apiUrl;

    public function __construct() {
        $this->merchantId = getenv('CRYPTOMUS_MERCHANT_ID');
        $this->apiKey = getenv('CRYPTOMUS_API_KEY');
        $this->paymentKey = getenv('CRYPTOMUS_PAYMENT_KEY');
        $this->webhookSecret = getenv('CRYPTOMUS_WEBHOOK_SECRET');
        $this->apiUrl = getenv('CRYPTOMUS_API_URL') ?: 'https://api.cryptomus.com/v1';
    }

    /**
     * Create a payment
     */
    public function createPayment($params) {
        $endpoint = '/payment';

        $data = [
            'amount' => $params['amount'],
            'currency' => $params['currency'] ?? 'USD',
            'order_id' => $params['order_id'],
            'url_callback' => $params['callback_url'],
            'url_success' => $params['success_url'],
            'url_return' => $params['return_url'],
            'is_payment_multiple' => false,
            'lifetime' => 3600, // 1 hour
            'additional_data' => json_encode($params['metadata'] ?? [])
        ];

        return $this->makeRequest('POST', $endpoint, $data);
    }

    /**
     * Get payment info
     */
    public function getPayment($paymentId) {
        $endpoint = '/payment/info';
        $data = ['uuid' => $paymentId];
        return $this->makeRequest('POST', $endpoint, $data);
    }

    /**
     * Verify webhook signature
     */
    public function verifyWebhook($payload, $signature) {
        $computedSignature = md5(base64_encode($payload) . $this->apiKey);
        return hash_equals($computedSignature, $signature);
    }

    /**
     * Make API request to Cryptomus
     */
    private function makeRequest($method, $endpoint, $data = []) {
        $url = $this->apiUrl . $endpoint;
        $jsonData = json_encode($data);

        // Generate signature
        $signature = md5(base64_encode($jsonData) . $this->apiKey);

        $headers = [
            'Content-Type: application/json',
            'merchant: ' . $this->merchantId,
            'sign: ' . $signature
        ];

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);

        if ($method === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);
        }

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($error) {
            error_log("Cryptomus API error: " . $error);
            throw new Exception("Payment gateway error");
        }

        $result = json_decode($response, true);

        if ($httpCode !== 200 || !isset($result['state']) || $result['state'] !== 0) {
            error_log("Cryptomus API error: " . $response);
            throw new Exception("Payment gateway error: " . ($result['message'] ?? 'Unknown error'));
        }

        return $result['result'] ?? [];
    }

    /**
     * Get supported currencies
     */
    public function getSupportedCurrencies() {
        return ['USDT', 'USDC', 'BTC', 'ETH', 'TRX', 'BNB'];
    }

    /**
     * Format amount for API (must be string with 2 decimal places)
     */
    public static function formatAmount($amount) {
        return number_format((float)$amount, 2, '.', '');
    }
}
