<?php
/**
 * Affiliate API
 * Endpoints: /api/affiliate.php?action={create|get|stats|update_wallet}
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
        case 'create':
            handleCreate();
            break;

        case 'get':
            handleGet();
            break;

        case 'stats':
            handleStats();
            break;

        case 'update_wallet':
            handleUpdateWallet();
            break;

        case 'analytics':
            handleAnalytics();
            break;

        default:
            errorResponse('Invalid action', 400);
    }
} catch (Exception $e) {
    errorResponse($e->getMessage());
}

/**
 * Create affiliate account
 * POST: wallet_address
 */
function handleCreate() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        errorResponse('Method not allowed', 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $walletAddress = sanitizeInput($data['wallet_address'] ?? '');

    if (empty($walletAddress)) {
        errorResponse('Wallet address is required');
    }

    $userId = User::getCurrentUserId();
    $affiliate = new Affiliate();
    $result = $affiliate->create($userId, $walletAddress);

    successResponse($result, 'Affiliate account created successfully');
}

/**
 * Get affiliate account
 * GET
 */
function handleGet() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    $userId = User::getCurrentUserId();
    $affiliate = new Affiliate();
    $data = $affiliate->getByUserId($userId);

    if (!$data) {
        errorResponse('Affiliate account not found', 404);
    }

    successResponse($data);
}

/**
 * Get affiliate stats
 * GET
 */
function handleStats() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    $userId = User::getCurrentUserId();
    $affiliate = new Affiliate();
    $affiliateData = $affiliate->getByUserId($userId);

    if (!$affiliateData) {
        errorResponse('Affiliate account not found', 404);
    }

    $stats = $affiliate->getStats($affiliateData['id']);

    successResponse($stats);
}

/**
 * Update wallet address
 * POST: wallet_address
 */
function handleUpdateWallet() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        errorResponse('Method not allowed', 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $walletAddress = sanitizeInput($data['wallet_address'] ?? '');

    if (empty($walletAddress)) {
        errorResponse('Wallet address is required');
    }

    $userId = User::getCurrentUserId();
    $affiliate = new Affiliate();
    $affiliateData = $affiliate->getByUserId($userId);

    if (!$affiliateData) {
        errorResponse('Affiliate account not found', 404);
    }

    $affiliate->updateWallet($affiliateData['id'], $walletAddress);

    successResponse(['wallet_address' => $walletAddress], 'Wallet address updated successfully');
}

/**
 * Get affiliate analytics
 * GET: ?days=30
 */
function handleAnalytics() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    $days = (int)($_GET['days'] ?? 30);
    if ($days < 1 || $days > 365) {
        $days = 30;
    }

    $userId = User::getCurrentUserId();
    $affiliate = new Affiliate();
    $affiliateData = $affiliate->getByUserId($userId);

    if (!$affiliateData) {
        errorResponse('Affiliate account not found', 404);
    }

    $tracking = new ReferralTracking();
    $analytics = $tracking->getAnalytics($affiliateData['id'], $days);

    successResponse($analytics);
}
