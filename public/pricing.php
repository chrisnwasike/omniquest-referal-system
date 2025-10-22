<?php
require_once __DIR__ . '/../config/app.php';
session_start();

$pageTitle = 'Pricing - OmniQuest';

// Get referral code from URL
$referralCode = $_GET['ref'] ?? '';

ob_start();
?>

<div class="bg-light py-5">
    <div class="container">
        <div class="text-center mb-5">
            <h1 class="display-4 fw-bold">Choose Your Plan</h1>
            <p class="lead text-muted">Select the perfect plan for your business needs</p>
            <?php if ($referralCode): ?>
                <div class="alert alert-success d-inline-block">
                    <i class="bi bi-check-circle-fill"></i> Applied referral code: <strong><?= htmlspecialchars($referralCode) ?></strong>
                </div>
            <?php endif; ?>
        </div>

        <div class="row g-4 mb-5">
            <!-- Standard Plan -->
            <div class="col-md-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-header bg-primary text-white text-center py-3">
                        <h3 class="h4 mb-0">Standard</h3>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div class="text-center mb-4">
                            <div class="display-4 fw-bold">$297</div>
                            <div class="text-muted">Setup Fee</div>
                            <div class="h3 mt-3">$49<small class="text-muted">/month</small></div>
                        </div>
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> AI-powered automation</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Up to 10,000 requests/month</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Email support</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Basic analytics</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> 99.9% uptime SLA</li>
                        </ul>
                        <button class="btn btn-primary btn-lg w-100 select-plan" data-plan="standard">
                            Get Started
                        </button>
                    </div>
                </div>
            </div>

            <!-- Premium Plan -->
            <div class="col-md-4">
                <div class="card h-100 shadow border-primary" style="border-width: 2px;">
                    <div class="card-header bg-success text-white text-center py-3">
                        <h3 class="h4 mb-0">Premium</h3>
                        <small>Most Popular</small>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div class="text-center mb-4">
                            <div class="display-4 fw-bold">$697</div>
                            <div class="text-muted">Setup Fee</div>
                            <div class="h3 mt-3">$97<small class="text-muted">/month</small></div>
                        </div>
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Everything in Standard</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Up to 50,000 requests/month</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Priority support</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Advanced analytics</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Custom integrations</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> API access</li>
                        </ul>
                        <button class="btn btn-success btn-lg w-100 select-plan" data-plan="premium">
                            Get Started
                        </button>
                    </div>
                </div>
            </div>

            <!-- White Label Plan -->
            <div class="col-md-4">
                <div class="card h-100 shadow-sm">
                    <div class="card-header bg-dark text-white text-center py-3">
                        <h3 class="h4 mb-0">White Label</h3>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <div class="text-center mb-4">
                            <div class="display-4 fw-bold">$1,997</div>
                            <div class="text-muted">Setup Fee</div>
                            <div class="h3 mt-3">$247<small class="text-muted">/month</small></div>
                        </div>
                        <ul class="list-unstyled mb-4 flex-grow-1">
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Everything in Premium</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Unlimited requests</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> White-label branding</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Dedicated account manager</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Custom development</li>
                            <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> 24/7 phone support</li>
                        </ul>
                        <button class="btn btn-dark btn-lg w-100 select-plan" data-plan="whitelabel">
                            Get Started
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="text-center">
            <p class="text-muted">All plans include a 30-day money-back guarantee</p>
            <p class="small text-muted">Payments processed securely via Cryptomus</p>
        </div>
    </div>
</div>

<?php
$additionalScripts = <<<'SCRIPT'
<script>
$(document).ready(function() {
    // Track referral if present
    const urlParams = new URLSearchParams(window.location.search);
    const refCode = urlParams.get('ref');

    if (refCode) {
        fetch('/api/referral.php?action=track', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({
                referral_code: refCode,
                landing_page: window.location.pathname
            })
        })
        .then(response => response.json())
        .then(data => {
            console.log('Referral tracked:', data);
        })
        .catch(error => {
            console.error('Error tracking referral:', error);
        });
    }

    // Handle plan selection
    $('.select-plan').click(function() {
        const plan = $(this).data('plan');
        window.location.href = '/checkout?plan=' + plan + (refCode ? '&ref=' + refCode : '');
    });
});
</script>
SCRIPT;

$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
?>
