<?php
require_once __DIR__ . '/../config/app.php';
session_start();

$pageTitle = 'OmniQuest - AI-Powered Business Solutions';

ob_start();
?>

<div class="hero bg-primary text-white py-5">
    <div class="container text-center py-5">
        <h1 class="display-3 fw-bold mb-4">Transform Your Business with AI</h1>
        <p class="lead mb-4">OmniQuest delivers cutting-edge AI solutions to automate and scale your operations</p>
        <div class="d-flex gap-3 justify-content-center">
            <a href="/pricing" class="btn btn-light btn-lg px-4">
                Get Started
            </a>
            <a href="/refer/join" class="btn btn-outline-light btn-lg px-4">
                <i class="bi bi-cash-coin"></i> Become an Affiliate
            </a>
        </div>
    </div>
</div>

<div class="container my-5">
    <div class="row">
        <div class="col-md-4 mb-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body text-center p-4">
                    <div class="text-primary mb-3" style="font-size: 3rem;">
                        <i class="bi bi-robot"></i>
                    </div>
                    <h3 class="h5 mb-3">AI Automation</h3>
                    <p class="text-muted">Automate repetitive tasks and focus on what matters most</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body text-center p-4">
                    <div class="text-primary mb-3" style="font-size: 3rem;">
                        <i class="bi bi-graph-up-arrow"></i>
                    </div>
                    <h3 class="h5 mb-3">Scale Efficiently</h3>
                    <p class="text-muted">Grow your business without proportionally increasing costs</p>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body text-center p-4">
                    <div class="text-primary mb-3" style="font-size: 3rem;">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h3 class="h5 mb-3">Enterprise Ready</h3>
                    <p class="text-muted">Secure, reliable, and built for scale</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="bg-light py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h2 class="display-6 fw-bold mb-4">Earn with Our Affiliate Program</h2>
                <p class="lead mb-4">Join our referral program and earn $OMNI-1 tokens for every successful referral.</p>
                <ul class="list-unstyled mb-4">
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Up to 25% commission on setup fees</li>
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Up to 15% recurring for 6 months</li>
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Performance bonuses for top affiliates</li>
                    <li class="mb-2"><i class="bi bi-check-circle-fill text-success me-2"></i> Instant payouts in $OMNI-1 tokens</li>
                </ul>
                <a href="/refer/join" class="btn btn-primary btn-lg">
                    Join Affiliate Program <i class="bi bi-arrow-right"></i>
                </a>
            </div>
            <div class="col-md-6 text-center">
                <div class="p-5">
                    <i class="bi bi-currency-dollar text-primary" style="font-size: 10rem; opacity: 0.1;"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="container my-5">
    <div class="text-center mb-5">
        <h2 class="display-6 fw-bold">Ready to Get Started?</h2>
        <p class="lead text-muted">Choose the plan that fits your needs</p>
    </div>
    <div class="text-center">
        <a href="/pricing" class="btn btn-primary btn-lg px-5">
            View Pricing Plans
        </a>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
?>
