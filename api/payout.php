<?php
/**
 * Payout API
 * Endpoints: /api/payout.php?action={list|get|complete}
 */

require_once __DIR__ . '/../config/app.php';

// Start session
session_start();

// Require authentication
User::requireAuth();

// Get action
$action = $_GET['action'] ?? '';

// Handle request
try {
    switch ($action) {
        case 'list':
            handleList();
            break;

        case 'get':
            handleGet();
            break;

        case 'complete':
            handleComplete();
            break;

        default:
            errorResponse('Invalid action', 400);
    }
} catch (Exception $e) {
    errorResponse($e->getMessage());
}

/**
 * List payouts for current affiliate
 * GET
 */
function handleList() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    $userId = User::getCurrentUserId();
    $affiliate = new Affiliate();
    $affiliateData = $affiliate->getByUserId($userId);

    if (!$affiliateData) {
        errorResponse('Affiliate account not found', 404);
    }

    $payout = new Payout();
    $payouts = $payout->getByAffiliateId($affiliateData['id']);

    successResponse(['payouts' => $payouts]);
}

/**
 * Get payout by ID
 * GET: ?id=123
 */
function handleGet() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    $payoutId = (int)($_GET['id'] ?? 0);
    if ($payoutId <= 0) {
        errorResponse('Invalid payout ID');
    }

    $payout = new Payout();
    $payoutData = $payout->getById($payoutId);

    if (!$payoutData) {
        errorResponse('Payout not found', 404);
    }

    // Verify ownership
    $userId = User::getCurrentUserId();
    $affiliate = new Affiliate();
    $affiliateData = $affiliate->getByUserId($userId);

    if (!$affiliateData || $payoutData['affiliate_id'] != $affiliateData['id']) {
        errorResponse('Unauthorized', 403);
    }

    successResponse($payoutData);
}

/**
 * Complete payout with transaction hash
 * POST: payout_id, tx_hash
 */
function handleComplete() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        errorResponse('Method not allowed', 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $payoutId = (int)($data['payout_id'] ?? 0);
    $txHash = sanitizeInput($data['tx_hash'] ?? '');

    if ($payoutId <= 0 || empty($txHash)) {
        errorResponse('Payout ID and transaction hash are required');
    }

    $payout = new Payout();
    $payout->complete($payoutId, $txHash);

    successResponse(['tx_hash' => $txHash], 'Payout completed successfully');
}
