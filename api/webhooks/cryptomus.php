<?php
/**
 * Cryptomus Webhook Handler
 * Processes payment notifications from Cryptomus
 */

require_once __DIR__ . '/../../config/app.php';

// Log webhook receive
file_put_contents(__DIR__ . '/../../logs/webhook.log', date('Y-m-d H:i:s') . " - Webhook received\n", FILE_APPEND);

// Get raw POST data
$rawData = file_get_contents('php://input');

// Log raw data
file_put_contents(__DIR__ . '/../../logs/webhook.log', "Raw data: " . $rawData . "\n", FILE_APPEND);

// Get signature from header
$signature = $_SERVER['HTTP_SIGN'] ?? '';

// Parse JSON
$data = json_decode($rawData, true);

if (!$data) {
    file_put_contents(__DIR__ . '/../../logs/webhook.log', "Invalid JSON\n", FILE_APPEND);
    http_response_code(400);
    echo json_encode(['error' => 'Invalid JSON']);
    exit;
}

try {
    // Initialize Cryptomus
    $cryptomus = new Cryptomus();

    // Verify signature
    if (!$cryptomus->verifyWebhook($rawData, $signature)) {
        file_put_contents(__DIR__ . '/../../logs/webhook.log', "Invalid signature\n", FILE_APPEND);
        http_response_code(401);
        echo json_encode(['error' => 'Invalid signature']);
        exit;
    }

    // Extract data
    $paymentId = $data['uuid'] ?? '';
    $status = $data['status'] ?? '';
    $orderId = $data['order_id'] ?? '';
    $amount = $data['amount'] ?? 0;

    file_put_contents(__DIR__ . '/../../logs/webhook.log', "Payment ID: $paymentId, Status: $status, Order: $orderId\n", FILE_APPEND);

    if (!$orderId) {
        file_put_contents(__DIR__ . '/../../logs/webhook.log', "Missing order ID\n", FILE_APPEND);
        http_response_code(400);
        echo json_encode(['error' => 'Missing order ID']);
        exit;
    }

    // Get order
    $order = new Order();
    $orderData = $order->getById($orderId);

    if (!$orderData) {
        file_put_contents(__DIR__ . '/../../logs/webhook.log', "Order not found: $orderId\n", FILE_APPEND);
        http_response_code(404);
        echo json_encode(['error' => 'Order not found']);
        exit;
    }

    // Map Cryptomus status to our status
    $statusMap = [
        'paid' => 'completed',
        'paid_over' => 'completed',
        'process' => 'processing',
        'confirm_check' => 'processing',
        'wrong_amount' => 'failed',
        'cancel' => 'failed',
        'system_fail' => 'failed',
        'refund_process' => 'refunded',
        'refund_fail' => 'failed',
        'refund_paid' => 'refunded'
    ];

    $newStatus = $statusMap[$status] ?? 'pending';

    file_put_contents(__DIR__ . '/../../logs/webhook.log', "Updating order $orderId to status: $newStatus\n", FILE_APPEND);

    // Update order status
    $order->updatePaymentStatus($orderId, $newStatus, $paymentId);

    file_put_contents(__DIR__ . '/../../logs/webhook.log', "Order updated successfully\n", FILE_APPEND);

    // Return success
    http_response_code(200);
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    file_put_contents(__DIR__ . '/../../logs/webhook.log', "Error: " . $e->getMessage() . "\n", FILE_APPEND);
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
