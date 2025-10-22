<?php
require_once __DIR__ . '/../config/app.php';
session_start();

// Require authentication
if (!User::isAuthenticated()) {
    header('Location: /login?redirect=' . urlencode($_SERVER['REQUEST_URI']));
    exit;
}

$pageTitle = 'Invoice - OmniQuest';

// Get order ID from URL
$orderId = (int)($_GET['order'] ?? 0);
$status = $_GET['status'] ?? '';

if ($orderId <= 0) {
    header('Location: /pricing');
    exit;
}

// Get order
$order = new Order();
$orderData = $order->getById($orderId);

if (!$orderData) {
    header('Location: /pricing');
    exit;
}

// Verify ownership
$userId = User::getCurrentUserId();
$db = Database::getInstance();
$account = $db->fetchOne(
    "SELECT user_id FROM accounts WHERE id = ?",
    [$orderData['account_id']]
);

if ($account['user_id'] != $userId) {
    header('Location: /pricing');
    exit;
}

ob_start();
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <?php if ($status === 'success'): ?>
                <div class="alert alert-success mb-4">
                    <h4 class="alert-heading"><i class="bi bi-check-circle-fill"></i> Payment Processing!</h4>
                    <p>Your payment is being processed. You will receive a confirmation email shortly.</p>
                </div>
            <?php endif; ?>

            <div class="card shadow">
                <div class="card-header bg-primary text-white">
                    <div class="d-flex justify-content-between align-items-center">
                        <h3 class="mb-0">Invoice #<?= $orderId ?></h3>
                        <span class="badge bg-<?php
                            echo match($orderData['payment_status']) {
                                'completed' => 'success',
                                'processing' => 'warning',
                                'failed' => 'danger',
                                default => 'secondary'
                            };
                        ?>">
                            <?= ucfirst($orderData['payment_status']) ?>
                        </span>
                    </div>
                </div>
                <div class="card-body p-4">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5 class="mb-3">Bill To:</h5>
                            <?php
                                $user = new User();
                                $userData = $user->getById($userId);
                            ?>
                            <p class="mb-1"><strong><?= htmlspecialchars($userData['name']) ?></strong></p>
                            <p class="mb-0 text-muted"><?= htmlspecialchars($userData['email']) ?></p>
                        </div>
                        <div class="col-md-6 text-md-end">
                            <h5 class="mb-3">Invoice Details:</h5>
                            <p class="mb-1"><strong>Date:</strong> <?= date('M d, Y', strtotime($orderData['created_at'])) ?></p>
                            <p class="mb-1"><strong>Order Type:</strong> <?= ucfirst($orderData['order_type']) ?></p>
                            <?php if ($orderData['payment_id']): ?>
                                <p class="mb-0"><strong>Payment ID:</strong> <span class="font-monospace small"><?= htmlspecialchars($orderData['payment_id']) ?></span></p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <table class="table">
                        <thead class="table-light">
                            <tr>
                                <th>Description</th>
                                <th class="text-end">Amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>
                                    <strong><?= ucfirst($orderData['plan_type']) ?> Plan - <?= ucfirst($orderData['order_type']) ?> Fee</strong>
                                </td>
                                <td class="text-end">$<?= number_format($orderData['amount_usd'], 2) ?></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th class="text-end">Total:</th>
                                <th class="text-end h5 text-primary">$<?= number_format($orderData['amount_usd'], 2) ?></th>
                            </tr>
                        </tfoot>
                    </table>

                    <?php if ($orderData['payment_status'] === 'pending' || $orderData['payment_status'] === 'processing'): ?>
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle-fill"></i>
                            <?php if ($orderData['payment_url']): ?>
                                Payment is pending. <a href="<?= htmlspecialchars($orderData['payment_url']) ?>" class="alert-link">Click here to complete payment</a>.
                            <?php else: ?>
                                Your payment is being processed. Please wait for confirmation.
                            <?php endif; ?>
                        </div>

                        <?php if ($orderData['payment_url']): ?>
                            <div class="text-center mt-4">
                                <a href="<?= htmlspecialchars($orderData['payment_url']) ?>" class="btn btn-primary btn-lg">
                                    <i class="bi bi-credit-card"></i> Complete Payment
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php elseif ($orderData['payment_status'] === 'completed'): ?>
                        <div class="alert alert-success">
                            <i class="bi bi-check-circle-fill"></i> Payment completed successfully! Thank you for your purchase.
                        </div>

                        <?php if ($orderData['affiliate_id'] && $orderData['commission_usd'] > 0): ?>
                            <div class="alert alert-info">
                                <i class="bi bi-gift-fill"></i> A commission of $<?= number_format($orderData['commission_usd'], 2) ?> has been credited to your referrer.
                            </div>
                        <?php endif; ?>

                        <div class="text-center mt-4">
                            <a href="/affiliate" class="btn btn-primary">
                                Go to Dashboard
                            </a>
                        </div>
                    <?php elseif ($orderData['payment_status'] === 'failed'): ?>
                        <div class="alert alert-danger">
                            <i class="bi bi-exclamation-triangle-fill"></i> Payment failed. Please try again or contact support.
                        </div>

                        <div class="text-center mt-4">
                            <a href="/pricing" class="btn btn-primary">
                                Try Again
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="text-center mt-4">
                <button onclick="window.print()" class="btn btn-outline-primary">
                    <i class="bi bi-printer"></i> Print Invoice
                </button>
            </div>
        </div>
    </div>
</div>

<?php
$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
?>
