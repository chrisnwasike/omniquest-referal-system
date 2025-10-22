<?php
require_once __DIR__ . '/../config/app.php';
session_start();

// Redirect if already logged in
if (User::isAuthenticated()) {
    header('Location: /affiliate');
    exit;
}

$pageTitle = 'Login - OmniQuest';
$redirect = $_GET['redirect'] ?? '/';

ob_start();
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-md-5">
            <div class="card shadow">
                <div class="card-body p-5">
                    <h2 class="text-center mb-4">Login</h2>

                    <form id="login-form">
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" class="form-control" id="email" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control" id="password" required>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 mb-3">Login</button>
                    </form>

                    <hr>

                    <div class="text-center">
                        <p class="mb-2">Don't have an account?</p>
                        <a href="/refer/join" class="btn btn-outline-primary">
                            Join Affiliate Program
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
$additionalScripts = <<<SCRIPT
<script>
$(document).ready(function() {
    $('#login-form').submit(function(e) {
        e.preventDefault();

        const btn = $('button[type="submit"]');
        const originalText = btn.html();
        showLoading(btn, 'Logging in...');

        const data = {
            email: $('#email').val(),
            password: $('#password').val()
        };

        fetch('/api/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                window.location.href = '$redirect';
            } else {
                showAlert('danger', data.error);
                hideLoading(btn, originalText);
            }
        })
        .catch(error => {
            showAlert('danger', 'An error occurred. Please try again.');
            hideLoading(btn, originalText);
        });
    });
});
</script>
SCRIPT;

$content = ob_get_clean();
include __DIR__ . '/../templates/layout.php';
?>
