<?php
require_once __DIR__ . '/../config/app.php';
session_start();

// Require authentication
if (!User::isAuthenticated()) {
    header('Location: /login?redirect=/affiliate');
    exit;
}

$pageTitle = 'Affiliate Dashboard - OmniQuest';

// Get affiliate data
$affiliate = new Affiliate();
$affiliateData = $affiliate->getByUserId(User::getCurrentUserId());

if (!$affiliateData) {
    header('Location: /refer/join');
    exit;
}

$stats = $affiliate->getStats($affiliateData['id']);

ob_start();
?>

<div class="container my-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Affiliate Dashboard</h1>
        <div>
            <span class="badge bg-success p-2">Active</span>
        </div>
    </div>

    <!-- Referral Link -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <h5 class="card-title">Your Referral Link</h5>
            <div class="input-group">
                <input type="text" class="form-control" id="referral-link" readonly
                    value="<?= APP_URL ?>/r/<?= htmlspecialchars($affiliateData['referral_code']) ?>">
                <button class="btn btn-primary" onclick="copyReferralLink()">
                    <i class="bi bi-clipboard"></i> Copy
                </button>
            </div>
            <p class="text-muted small mt-2 mb-0">
                Share this link to earn commissions on every successful referral
            </p>
        </div>
    </div>

    <!-- Stats Overview -->
    <div class="row g-4 mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="bi bi-cursor-fill text-primary" style="font-size: 2rem;"></i>
                    <h3 class="mt-2"><?= number_format($affiliateData['total_clicks']) ?></h3>
                    <p class="text-muted mb-0">Total Clicks</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="bi bi-people-fill text-info" style="font-size: 2rem;"></i>
                    <h3 class="mt-2"><?= number_format($affiliateData['total_signups']) ?></h3>
                    <p class="text-muted mb-0">Total Signups</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body text-center">
                    <i class="bi bi-check-circle-fill text-success" style="font-size: 2rem;"></i>
                    <h3 class="mt-2"><?= number_format($affiliateData['total_paid_signups']) ?></h3>
                    <p class="text-muted mb-0">Paid Signups</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm h-100 border-success">
                <div class="card-body text-center">
                    <i class="bi bi-currency-dollar text-success" style="font-size: 2rem;"></i>
                    <h3 class="mt-2 text-success">$<?= number_format($affiliateData['total_earned_usd'], 2) ?></h3>
                    <p class="text-muted mb-0">Total Earned</p>
                </div>
            </div>
        </div>
    </div>

    <?php if ($affiliateData['performance_bonus_eligible']): ?>
        <div class="alert alert-success mb-4">
            <i class="bi bi-trophy-fill"></i> <strong>Performance Bonus Unlocked!</strong>
            You're now earning an extra 5% commission on all sales.
        </div>
    <?php endif; ?>

    <!-- Recent Orders -->
    <div class="card shadow mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Recent Referrals</h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($stats['recent_orders'])): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox" style="font-size: 3rem;"></i>
                    <p class="mt-2">No referrals yet. Start sharing your link!</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Email</th>
                                <th>Plan</th>
                                <th>Type</th>
                                <th>Amount</th>
                                <th>Commission</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stats['recent_orders'] as $order): ?>
                                <tr>
                                    <td><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
                                    <td><?= htmlspecialchars($order['email']) ?></td>
                                    <td class="text-capitalize"><?= htmlspecialchars($order['plan_type']) ?></td>
                                    <td class="text-capitalize"><?= htmlspecialchars($order['order_type']) ?></td>
                                    <td>$<?= number_format($order['amount_usd'], 2) ?></td>
                                    <td class="text-success">$<?= number_format($order['commission_usd'], 2) ?></td>
                                    <td>
                                        <?php
                                            $statusBadge = [
                                                'pending' => 'secondary',
                                                'processing' => 'warning',
                                                'completed' => 'success',
                                                'failed' => 'danger'
                                            ];
                                            $badge = $statusBadge[$order['payment_status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?= $badge ?>">
                                            <?= ucfirst($order['payment_status']) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Pending Payouts -->
    <div class="card shadow mb-4">
        <div class="card-header bg-white">
            <h5 class="mb-0">Pending Payouts</h5>
        </div>
        <div class="card-body p-0">
            <?php if (empty($stats['pending_payouts'])): ?>
                <div class="text-center py-4 text-muted">
                    <p class="mb-0">No pending payouts</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Amount (USD)</th>
                                <th>Amount (OMNI)</th>
                                <th>Wallet</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($stats['pending_payouts'] as $payout): ?>
                                <tr>
                                    <td><?= date('M d, Y', strtotime($payout['created_at'])) ?></td>
                                    <td>$<?= number_format($payout['amount_usd'], 2) ?></td>
                                    <td><?= number_format($payout['amount_omni'], 6) ?> OMNI</td>
                                    <td class="font-monospace small"><?= substr($payout['wallet_address'], 0, 10) ?>...</td>
                                    <td>
                                        <span class="badge bg-warning">Pending</span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Wallet Info -->
    <div class="card shadow">
        <div class="card-body">
            <h5 class="card-title">Wallet Information</h5>
            <div class="mb-3">
                <label class="form-label fw-bold">Payout Wallet Address</label>
                <input type="text" class="form-control font-monospace" id="wallet-address"
                    value="<?= htmlspecialchars($affiliateData['wallet_address']) ?>" readonly>
            </div>
            <button class="btn btn-outline-primary" onclick="updateWallet()">
                <i class="bi bi-pencil"></i> Update Wallet
            </button>
        </div>
    </div>
</div>

<?php
$additionalScripts = <<<'SCRIPT'
<script>
function copyReferralLink() {
    const input = document.getElementById('referral-link');
    input.select();
    document.execCommand('copy');

    alert('Referral link copied to clipboard!');
}

async function updateWallet() {
    try {
        if (typeof window.ethereum === 'undefined') {
            alert('Please install MetaMask or another Web3 wallet');
            return;
        }

        const provider = new ethers.BrowserProvider(window.ethereum);
        await provider.send("eth_requestAccounts", []);
        const signer = await provider.getSigner();
        const walletAddress = await signer.getAddress();

        const response = await fetch('/api/affiliate.php?action=update_wallet', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ wallet_address: walletAddress })
        });

        const data = await response.json();
        if (data.success) {
            alert('Wallet updated successfully!');
            location.reload();
        } else {
            alert('Error: ' + data.error);
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}
</script>
SCRIPT;

$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
?>
