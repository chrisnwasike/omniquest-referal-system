<?php
/**
 * Referral Tracking API
 * Endpoints: /api/referral.php?action={track|verify}
 */

require_once __DIR__ . '/../config/app.php';

// Start session
session_start();

// Get action
$action = $_GET['action'] ?? '';

// Handle request
try {
    switch ($action) {
        case 'track':
            handleTrack();
            break;

        case 'verify':
            handleVerify();
            break;

        default:
            errorResponse('Invalid action', 400);
    }
} catch (Exception $e) {
    errorResponse($e->getMessage());
}

/**
 * Track referral click
 * POST: referral_code, landing_page
 */
function handleTrack() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        errorResponse('Method not allowed', 405);
    }

    $data = json_decode(file_get_contents('php://input'), true);
    $referralCode = strtoupper(sanitizeInput($data['referral_code'] ?? ''));
    $landingPage = sanitizeInput($data['landing_page'] ?? '');

    if (empty($referralCode)) {
        errorResponse('Referral code is required');
    }

    $tracking = new ReferralTracking();
    $result = $tracking->trackClick($referralCode, $landingPage);

    // Set referral cookie
    $tracking->setReferralCookie($result['session_token']);

    successResponse([
        'tracked' => true,
        'referral_code' => $referralCode
    ]);
}

/**
 * Verify active referral session
 * GET
 */
function handleVerify() {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        errorResponse('Method not allowed', 405);
    }

    $tracking = new ReferralTracking();
    $session = $tracking->getActiveSession();

    if ($session) {
        successResponse([
            'active' => true,
            'referral_code' => $session['referral_code'],
            'affiliate_id' => $session['affiliate_id']
        ]);
    } else {
        successResponse([
            'active' => false
        ]);
    }
}
