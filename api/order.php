<?php
/**
 * Order API
 * Endpoints: /api/order.php?action={create|get|create_payment|pricing}
 */

require_once __DIR__ . '/../config/app.php';

// Start session
session_start();

// Get action
$action = $_GET['action'] ?? '';

// Handle request
try {
    switch ($action) {
        case 'create':
            handleCreate();
            break;

        case 'get':
            handleGet();
            break;

        case 'create_payment':
            handleCreatePayment();
            break;

        case 'pricing':
            handlePricing();
            break;

        case 'list':
            handleList();
            break;

        default:
            errorResponse('Invalid action', 400);
    }
} catch (Exception $e) {
    errorResponse($e->getMessage());
}

/**
 * Create order
 * POST: plan_type, order_type
 */
function handleCreate() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        errorResponse('Method not allowed', 405);
    }

    User::requireAuth();

    $data = json_decode(file_get_contents('php://input'), true);
    $planType = sanitizeInput($data['plan_type'] ?? '');
    $orderType = sanitizeInput($data['order_type'] ?? 'setup');
    $companyName = sanitizeInput($data['company_name'] ?? '');

    if (empty($planType) || !in_array($planType, ['standard', 'premium', 'whitelabel'])) {
        errorResponse('Invalid plan type');
    }

    if (!in_array($orderType, ['setup', 'recurring'])) {
        errorResponse('Invalid order type');
    }

    $userId = User::getCurrentUserId();
    $db = Database::getInstance();

    // Get or create account
    $account = $db->fetchOne(
        "SELECT id, referred_by_affiliate_id FROM accounts WHERE user_id = ?",
        [$userId]
    );

    if (!$account) {
        // Check for active referral
        $tracking = new ReferralTracking();
        $session = $tracking->getActiveSession();
        $affiliateId = $session ? $session['affiliate_id'] : null;

        // Create account
        $accountId = $db->insert(
            "INSERT INTO accounts (user_id, referred_by_affiliate_id, company_name, plan_type, status)
             VALUES (?, ?, ?, ?, 'trial')",
            [$userId, $affiliateId, $companyName, $planType]
        );

        // Attribute conversion if referral exists
        if ($affiliateId) {
            $tracking->attributeConversion($userId, $accountId);
        }
    } else {
        $accountId = $account['id'];
        $affiliateId = $account['referred_by_affiliate_id'];
    }

    // Create order
    $order = new Order();
    $result = $order->create($accountId, $orderType, $planType, $affiliateId);

    successResponse($result, 'Order created successfully');
}

/**
 * Get order by ID
 * GET: ?id=123
 */
function handleGet() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    User::requireAuth();

    $orderId = (int)($_GET['id'] ?? 0);
    if ($orderId <= 0) {
        errorResponse('Invalid order ID');
    }

    $order = new Order();
    $orderData = $order->getById($orderId);

    if (!$orderData) {
        errorResponse('Order not found', 404);
    }

    // Verify ownership
    $userId = User::getCurrentUserId();
    $db = Database::getInstance();
    $account = $db->fetchOne(
        "SELECT user_id FROM accounts WHERE id = ?",
        [$orderData['account_id']]
    );

    if ($account['user_id'] != $userId) {
        errorResponse('Unauthorized', 403);
    }

    successResponse($orderData);
}

/**
 * Create payment for order
 * POST: order_id
 */
function handleCreatePayment() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        errorResponse('Method not allowed', 405);
    }

    User::requireAuth();

    $data = json_decode(file_get_contents('php://input'), true);
    $orderId = (int)($data['order_id'] ?? 0);

    if ($orderId <= 0) {
        errorResponse('Invalid order ID');
    }

    $order = new Order();
    $orderData = $order->getById($orderId);

    if (!$orderData) {
        errorResponse('Order not found', 404);
    }

    // Verify ownership
    $userId = User::getCurrentUserId();
    $db = Database::getInstance();
    $account = $db->fetchOne(
        "SELECT user_id FROM accounts WHERE id = ?",
        [$orderData['account_id']]
    );

    if ($account['user_id'] != $userId) {
        errorResponse('Unauthorized', 403);
    }

    // Create payment
    $payment = $order->createPayment($orderId);

    successResponse($payment, 'Payment created successfully');
}

/**
 * Get pricing
 * GET
 */
function handlePricing() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    $order = new Order();
    $pricing = $order->getPricing();

    successResponse($pricing);
}

/**
 * List orders for current user
 * GET
 */
function handleList() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    User::requireAuth();

    $userId = User::getCurrentUserId();
    $db = Database::getInstance();

    // Get user's account
    $account = $db->fetchOne(
        "SELECT id FROM accounts WHERE user_id = ?",
        [$userId]
    );

    if (!$account) {
        successResponse(['orders' => []]);
        return;
    }

    $order = new Order();
    $orders = $order->getByAccountId($account['id']);

    successResponse(['orders' => $orders]);
}
