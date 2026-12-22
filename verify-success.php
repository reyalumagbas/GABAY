<?php

$user = $user ?? [];
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Email Verified | GABAY</title>

    <link rel="stylesheet" href="/public/css/login.css">
</head>

<body>

<main class="page">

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

    <section class="login-panel">

        <div class="login-content" style="text-align: center;">

            <div style="width: 80px; height: 80px; border-radius: 50%; background: #e6f4ea; display: flex; align-items: center; justify-content: center; margin: 0 auto 24px; font-size: 36px; color: #1e7b34;">
                ✓
            </div>

            <h2>Email Verified!</h2>

            <p style="color: #647080; margin-bottom: 24px;">
                Your email address has been successfully verified.
            </p>

            <p style="color: #647080; margin-bottom: 32px; font-size: 14px;">
                Your account is now pending administrator approval. You will receive another notification once your account is activated.
            </p>

            <a href="/login" class="sign-in-btn" style="display: inline-block; width: auto; min-width: 200px; text-decoration: none;">
                Proceed to Login
            </a>

        </div>

    </section>


</main>

<?php include 'footer.php'; ?>

</body>

</html>