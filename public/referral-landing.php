<?php
require_once __DIR__ . '/../config/app.php';
session_start();

// Get referral code
$referralCode = $_GET['code'] ?? '';

if (empty($referralCode)) {
    header('Location: /pricing');
    exit;
}

// Verify referral code
try {
    $affiliate = new Affiliate();
    $affiliateData = $affiliate->getByReferralCode($referralCode);

    if (!$affiliateData) {
        header('Location: /pricing');
        exit;
    }

    // Track click
    $tracking = new ReferralTracking();
    $result = $tracking->trackClick($referralCode, '/r/' . $referralCode);
    $tracking->setReferralCookie($result['session_token']);

} catch (Exception $e) {
    error_log("Referral tracking error: " . $e->getMessage());
    header('Location: /pricing');
    exit;
}

$pageTitle = 'Join OmniQuest - Referred by ' . htmlspecialchars($affiliateData['name']);

ob_start();
?>

<div class="bg-primary text-white py-5">
    <div class="container text-center py-5">
        <h1 class="display-4 fw-bold mb-3">Welcome to OmniQuest!</h1>
        <p class="lead mb-4">You've been referred by <strong><?= htmlspecialchars($affiliateData['name']) ?></strong></p>
        <div class="alert alert-light d-inline-block">
            <i class="bi bi-check-circle-fill text-success"></i> Referral code <strong><?= htmlspecialchars($referralCode) ?></strong> applied
        </div>
    </div>
</div>

<div class="container my-5">
    <div class="row align-items-center mb-5">
        <div class="col-md-6">
            <h2 class="display-6 fw-bold mb-4">Transform Your Business with AI</h2>
            <p class="lead mb-4">OmniQuest delivers cutting-edge AI solutions to automate and scale your operations.</p>
            <ul class="list-unstyled mb-4">
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> AI-powered automation</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Scale efficiently</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Enterprise ready</li>
                <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> 99.9% uptime SLA</li>
            </ul>
        </div>
        <div class="col-md-6 text-center">
            <div class="p-5">
                <i class="bi bi-robot text-primary" style="font-size: 10rem; opacity: 0.1;"></i>
            </div>
        </div>
    </div>

    <div class="text-center mb-5">
        <h3 class="mb-4">Ready to Get Started?</h3>
        <a href="/pricing?ref=<?= htmlspecialchars($referralCode) ?>" class="btn btn-primary btn-lg px-5">
            View Pricing & Plans <i class="bi bi-arrow-right"></i>
        </a>
        <p class="text-muted mt-3 small">Your referral code will be automatically applied</p>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm text-center">
                <div class="card-body p-4">
                    <div class="text-primary mb-3" style="font-size: 3rem;">
                        <i class="bi bi-lightning-charge"></i>
                    </div>
                    <h4 class="h5 mb-3">Quick Setup</h4>
                    <p class="text-muted">Get started in minutes with our easy onboarding process</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm text-center">
                <div class="card-body p-4">
                    <div class="text-primary mb-3" style="font-size: 3rem;">
                        <i class="bi bi-headset"></i>
                    </div>
                    <h4 class="h5 mb-3">24/7 Support</h4>
                    <p class="text-muted">Our team is always here to help you succeed</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm text-center">
                <div class="card-body p-4">
                    <div class="text-primary mb-3" style="font-size: 3rem;">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h4 class="h5 mb-3">Secure & Reliable</h4>
                    <p class="text-muted">Enterprise-grade security for your peace of mind</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
?>
