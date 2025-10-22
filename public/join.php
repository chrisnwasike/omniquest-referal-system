<?php
require_once __DIR__ . '/../config/app.php';
session_start();

$pageTitle = 'Join Affiliate Program - OmniQuest';

ob_start();
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="text-center mb-5">
                <h1 class="display-5 fw-bold">Join Our Affiliate Program</h1>
                <p class="lead text-muted">Earn $OMNI-1 tokens for every successful referral</p>
            </div>

            <?php if (User::isAuthenticated()): ?>
                <?php
                    $affiliate = new Affiliate();
                    $affiliateData = $affiliate->getByUserId(User::getCurrentUserId());
                    if ($affiliateData):
                ?>
                    <!-- Already an affiliate -->
                    <div class="alert alert-success">
                        <h4 class="alert-heading">You're already an affiliate!</h4>
                        <p>Your referral code: <strong><?= htmlspecialchars($affiliateData['referral_code']) ?></strong></p>
                        <a href="/affiliate" class="btn btn-success">Go to Dashboard</a>
                    </div>
                <?php else: ?>
                    <!-- Become an affiliate -->
                    <div class="card shadow">
                        <div class="card-body p-4">
                            <h3 class="mb-4">Connect Your Wallet</h3>
                            <p class="text-muted mb-4">Connect your wallet to receive $OMNI-1 token payouts</p>

                            <div id="wallet-connect-section">
                                <button id="connect-wallet-btn" class="btn btn-primary btn-lg w-100">
                                    <i class="bi bi-wallet2"></i> Connect Wallet
                                </button>
                            </div>

                            <div id="wallet-connected-section" style="display: none;">
                                <div class="alert alert-success">
                                    <i class="bi bi-check-circle-fill"></i> Wallet Connected
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-bold">Wallet Address</label>
                                    <input type="text" class="form-control" id="wallet-address" readonly>
                                </div>
                                <button id="create-affiliate-btn" class="btn btn-success btn-lg w-100">
                                    Create Affiliate Account
                                </button>
                            </div>

                            <div id="loading-section" style="display: none;" class="text-center py-4">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-3">Creating your affiliate account...</p>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Not logged in -->
                <div class="card shadow">
                    <div class="card-body p-4">
                        <div class="row">
                            <div class="col-md-6">
                                <h3 class="mb-4">Register</h3>
                                <form id="register-form">
                                    <div class="mb-3">
                                        <label class="form-label">Full Name</label>
                                        <input type="text" class="form-control" id="reg-name" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" id="reg-email" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <input type="password" class="form-control" id="reg-password" required minlength="8">
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">Register</button>
                                </form>
                            </div>
                            <div class="col-md-6">
                                <h3 class="mb-4">Login</h3>
                                <form id="login-form">
                                    <div class="mb-3">
                                        <label class="form-label">Email</label>
                                        <input type="email" class="form-control" id="login-email" required>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Password</label>
                                        <input type="password" class="form-control" id="login-password" required>
                                    </div>
                                    <button type="submit" class="btn btn-primary w-100">Login</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Benefits -->
            <div class="mt-5">
                <h3 class="text-center mb-4">Affiliate Benefits</h3>
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="card h-100 border-0 bg-light">
                            <div class="card-body">
                                <h5><i class="bi bi-currency-dollar text-success"></i> High Commissions</h5>
                                <p class="text-muted mb-0">Earn up to 25% on setup fees and 15% recurring for 6 months</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100 border-0 bg-light">
                            <div class="card-body">
                                <h5><i class="bi bi-lightning-charge text-warning"></i> Instant Payouts</h5>
                                <p class="text-muted mb-0">Receive $OMNI-1 tokens automatically after each payment</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100 border-0 bg-light">
                            <div class="card-body">
                                <h5><i class="bi bi-graph-up text-primary"></i> Performance Bonuses</h5>
                                <p class="text-muted mb-0">Extra 5% commission after 10 paid signups</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100 border-0 bg-light">
                            <div class="card-body">
                                <h5><i class="bi bi-bar-chart text-info"></i> Detailed Analytics</h5>
                                <p class="text-muted mb-0">Track clicks, conversions, and earnings in real-time</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$additionalScripts = <<<'SCRIPT'
<script>
let provider;
let signer;
let walletAddress;

$(document).ready(function() {
    // Register form
    $('#register-form').submit(function(e) {
        e.preventDefault();

        const data = {
            name: $('#reg-name').val(),
            email: $('#reg-email').val(),
            password: $('#reg-password').val()
        };

        fetch('/api/auth.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    });

    // Login form
    $('#login-form').submit(function(e) {
        e.preventDefault();

        const data = {
            email: $('#login-email').val(),
            password: $('#login-password').val()
        };

        fetch('/api/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.reload();
            } else {
                alert('Error: ' + data.error);
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
        });
    });

    // Connect wallet
    $('#connect-wallet-btn').click(async function() {
        try {
            if (typeof window.ethereum === 'undefined') {
                alert('Please install MetaMask or another Web3 wallet');
                return;
            }

            provider = new ethers.BrowserProvider(window.ethereum);
            await provider.send("eth_requestAccounts", []);
            signer = await provider.getSigner();
            walletAddress = await signer.getAddress();

            $('#wallet-address').val(walletAddress);
            $('#wallet-connect-section').hide();
            $('#wallet-connected-section').show();
        } catch (error) {
            alert('Error connecting wallet: ' + error.message);
        }
    });

    // Create affiliate
    $('#create-affiliate-btn').click(function() {
        $('#wallet-connected-section').hide();
        $('#loading-section').show();

        fetch('/api/affiliate.php?action=create', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                wallet_address: walletAddress
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert('Affiliate account created! Your referral code: ' + data.data.referral_code);
                window.location.href = '/affiliate';
            } else {
                alert('Error: ' + data.error);
                $('#loading-section').hide();
                $('#wallet-connected-section').show();
            }
        })
        .catch(error => {
            alert('Error: ' + error.message);
            $('#loading-section').hide();
            $('#wallet-connected-section').show();
        });
    });
});
</script>
SCRIPT;

$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
?>
