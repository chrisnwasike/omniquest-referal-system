<?php
require_once __DIR__ . '/../config/app.php';
session_start();

// Require authentication
if (!User::isAuthenticated()) {
    header('Location: /login?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$pageTitle = 'Checkout - OmniQuest';

// Get plan from URL
$plan = $_GET['plan'] ?? '';
$refCode = $_GET['ref'] ?? '';

if (!in_array($plan, ['standard', 'premium', 'whitelabel'])) {
    header('Location: /pricing');
    exit;
}

$order = new Order();
$pricing = $order->getPricing();
$planDetails = $pricing[$plan] ?? null;

if (!$planDetails) {
    header('Location: /pricing');
    exit;
}

ob_start();
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <h1 class="mb-4">Checkout</h1>

            <div class="card shadow mb-4">
                <div class="card-body">
                    <h3 class="mb-3">Order Summary</h3>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="fw-bold">Plan:</span>
                        <span class="text-capitalize"><?= htmlspecialchars($plan) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="fw-bold">Setup Fee:</span>
                        <span>$<?= number_format($planDetails['setup'], 2) ?></span>
                    </div>
                    <div class="d-flex justify-content-between mb-3">
                        <span class="fw-bold">Monthly:</span>
                        <span>$<?= number_format($planDetails['recurring'], 2) ?>/month</span>
                    </div>
                    <?php if ($refCode): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle-fill"></i> Referral code applied: <strong><?= htmlspecialchars($refCode) ?></strong>
                        </div>
                    <?php endif; ?>
                    <hr>
                    <div class="d-flex justify-content-between">
                        <span class="fw-bold h5">Total Due Today:</span>
                        <span class="h5 text-primary">$<?= number_format($planDetails['setup'], 2) ?></span>
                    </div>
                </div>
            </div>

            <div class="card shadow mb-4">
                <div class="card-body">
                    <h3 class="mb-3">Company Information</h3>
                    <form id="checkout-form">
                        <div class="mb-3">
                            <label class="form-label">Company Name (Optional)</label>
                            <input type="text" class="form-control" id="company-name">
                        </div>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle-fill"></i> You will be redirected to Cryptomus to complete payment securely
                        </div>
                        <button type="submit" class="btn btn-primary btn-lg w-100" id="checkout-btn">
                            <i class="bi bi-lock-fill"></i> Proceed to Payment
                        </button>
                    </form>
                </div>
            </div>

            <div class="text-center text-muted small">
                <p>
                    <i class="bi bi-shield-check"></i> Secure payment powered by Cryptomus<br>
                    All transactions are encrypted and secure
                </p>
            </div>
        </div>
    </div>
</div>

<?php
$additionalScripts = <<<SCRIPT
<script>
$(document).ready(function() {
    $('#checkout-form').submit(function(e) {
        e.preventDefault();

        const btn = $('#checkout-btn');
        btn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span>Processing...');

        // Create order
        fetch('/api/order.php?action=create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                plan_type: '$plan',
                order_type: 'setup',
                company_name: $('#company-name').val()
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const orderId = data.data.id;
                // Create payment
                return fetch('/api/order.php?action=create_payment', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ order_id: orderId })
                });
            } else {
                throw new Error(data.error);
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Redirect to payment
                window.location.href = data.data.payment_url;
            } else {
                throw new Error(data.error);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
            btn.prop('disabled', false).html('<i class="bi bi-lock-fill"></i> Proceed to Payment');
        });
    });
});
</script>
SCRIPT;

$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
?>
