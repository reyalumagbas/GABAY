<?php
// Do NOT call session_start() here.
// index.php already starts the session.

$message = $message ?? 'An error occurred during verification.';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Verification Error | GABAY</title>

    <link rel="stylesheet" href="/public/css/login.css">
</head>

<body>

<main class="page">

    <!-- HERO PANEL -->
    <section class="hero-panel">

        <div class="hero-content">

            <h1>GABAY</h1>

            <p>
                Postnatal & Maternal Care Provider Portal
            </p>

            <div class="feature-box">

                <div class="feature">
                    <span class="feature-icon">♢</span>
                    <strong>
                        Secure MCP Compliance Monitoring
                    </strong>
                </div>

                <div class="feature">
                    <span class="feature-icon">▣</span>
                    <strong>
                        Efficient Postnatal Record Management
                    </strong>
                </div>

                <div class="feature">
                    <span class="feature-icon">⌁</span>
                    <strong>
                        Real-Time Barangay Health Analytics
                    </strong>
                </div>

            </div>

        </div>

    </section>


    <!-- ERROR PANEL -->
    <section class="login-panel">

        <div class="login-content" style="text-align: center;">

            <div style="width: 80px; height: 80px; border-radius: 50%; background: #fdecec; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px; font-size: 36px; color: #b3261e;">
                ✕
            </div>

            <h2>Verification Failed</h2>

            <p style="color: #647080; margin-bottom: 24px; max-width: 400px; margin-left: auto; margin-right: auto;">
                <?= htmlspecialchars($message) ?>
            </p>

            <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                <a href="/verify-pending" class="sign-in-btn" style="display: inline-block; width: auto; min-width: 180px; text-decoration: none; background: #2f6fc3;">
                    Resend Verification Email
                </a>

                <a href="/register" class="sign-in-btn" style="display: inline-block; width: auto; min-width: 180px; text-decoration: none; background: #6c757d;">
                    Register Again
                </a>
            </div>

        </div>

    </section>


</main>

<!-- =========================================================
        FOOTER
    ========================================================= -->

<?php include 'footer.php'; ?>

</body>

</html>