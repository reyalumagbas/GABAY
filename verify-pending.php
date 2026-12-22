<?php
// Do NOT call session_start() here. index.php already starts the session.

$flashSuccess = $_SESSION['flash_success'] ?? null;
$error = $error ?? null;

unset($_SESSION['flash_success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Your Email | GABAY</title>
    <link rel="stylesheet" href="/public/css/verify-pending.css?v=1">
</head>
<body>
    <main class="verification-page">
        <section class="verification-hero" aria-label="GABAY information">
            <div class="hero-content">
                <div class="brand-mark" aria-hidden="true">♥</div>
                <h1>GABAY</h1>
                <p class="hero-subtitle">Postnatal &amp; Maternal Care Provider Portal</p>

                <div class="feature-box">
                    <div class="feature">
                        <span class="feature-icon" aria-hidden="true">♡</span>
                        <strong>Secure MCP Compliance Monitoring</strong>
                    </div>
                    <div class="feature">
                        <span class="feature-icon" aria-hidden="true">▣</span>
                        <strong>Efficient Postnatal Record Management</strong>
                    </div>
                    <div class="feature">
                        <span class="feature-icon" aria-hidden="true">⌁</span>
                        <strong>Real-Time Barangay Health Analytics</strong>
                    </div>
                </div>
            </div>
        </section>

        <section class="verification-panel" aria-labelledby="verification-title">
            <div class="verification-card">
                <div class="email-icon" aria-hidden="true">✉</div>
                <h2 id="verification-title">Check Your Email</h2>
                <p class="verification-description">We've sent a verification link to your email address.</p>

                <?php if ($flashSuccess): ?>
                    <div class="message message--success" role="status">
                        <?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="message message--error" role="alert">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>
                <?php endif; ?>

                <form action="/resend-verification" method="POST" class="resend-form">
                    <div class="form-group">
                        <label for="email">Didn't receive the email? Enter your email to resend:</label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            placeholder="your@email.com"
                            required
                            autocomplete="email"
                        >
                    </div>
                    <button type="submit" class="resend-button">Resend Verification Email</button>
                </form>

                <p class="signin-text">
                    Already verified?
                    <a href="/login">Sign in to Portal</a>
                </p>
            </div>
        </section>
    </main>

    <?php include 'footer.php'; ?>
</body>
</html>
