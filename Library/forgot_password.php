<?php
session_start();

$success = false;
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Mocking success for the reset link
    $success = true;
}

$pageTitle = "Reset Password - KBÜ BookHub";
include 'header.php';
?>

<div class="auth-wrap">
    <div class="auth-card slide-up">
        <h2>Reset Password</h2>
        <p class="auth-subtitle">Enter your email to receive a reset link</p>

        <?php if ($success): ?>
            <div class="alert alert-success" style="margin-bottom: 2rem;">
                <span class="alert-icon">✅</span>
                Reset link sent successfully! Please check your inbox.
            </div>
        <?php else: ?>
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="name@example.com" required>
                </div>
                <button class="btn btn-primary btn-block mb-sm">Send Reset Link</button>
            </form>
        <?php endif; ?>

        <div class="auth-footer">
            Remember your password? <a href="login.php" style="color: var(--primary); font-weight: 700;">Back to Login</a>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>
