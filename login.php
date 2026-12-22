
<?php
$errors = $errors ?? [];
$old = $old ?? [];
$errorMessage = $error ?? $errors['general'] ?? $errors['login'] ?? '';
$workerIdValue = $old['workerId'] ?? '';

if (!function_exists('gabayLoginEscape')) {
    function gabayLoginEscape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | GABAY Postnatal Care</title>
    <link rel="stylesheet" href="/public/css/login.css?v=12">
    <style>
        .brand__mark {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            flex-shrink: 0;
            overflow: hidden;
            border-radius: 12px;
            background: #fce7f0;
        }

        .brand__logo {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
    </style>
</head>
<body>

<header class="topbar">
    <div class="topbar__inner">
        <a href="/" class="brand">
            <span class="brand__mark">
                <img
                    src="/public/images/gabay_logo.png"
                    alt="GABAY Logo"
                    class="brand__logo"
                >
            </span>

            <span class="brand__text">
                <span class="brand__name">GABAY</span>
                <span class="brand__sub">POSTNATAL CARE &amp; MCP</span>
            </span>
        </a>

        <div class="topbar__actions">
            <a href="/register" class="btn btn--register">REGISTER</a>
        </div>
    </div>
</header>

<main class="layout">

    <section class="intro">
        <div class="intro__content">
            <h1 class="intro__title">Welcome Back to GABAY</h1>

            <p class="intro__lead">
                Sign in to continue supporting safe and healthy
                mothers and newborns in every barangay.
            </p>

            <div class="feature-list">

                <div class="feature">
                    <div class="feature__icon">♥</div>
                    <div class="feature__copy">
                        <h2>Collaborate with Your Team</h2>
                        <p>
                            Work together with barangay health workers
                            for better maternal care.
                        </p>
                    </div>
                </div>

                <div class="feature">
                    <div class="feature__icon">✚</div>
                    <div class="feature__copy">
                        <h2>Access Important Tools</h2>
                        <p>
                            Use PhilHealth MCP compliant tools
                            for postnatal care tracking.
                        </p>
                    </div>
                </div>

                <div class="feature">
                    <div class="feature__icon">▥</div>
                    <div class="feature__copy">
                        <h2>Make a Bigger Impact</h2>
                        <p>
                            Help improve the health and well-being
                            of mothers and newborns in your community.
                        </p>
                    </div>
                </div>

            </div>
        </div>
    </section>

    <section class="form-panel">
        <div class="form-card">

            <h1 class="form-card__title">Welcome Back</h1>

            <p class="form-card__subtitle">
                Sign in to your GABAY healthcare worker account.
            </p>

            <?php if (!empty($flashSuccess)): ?>
                <div class="alert" role="status">
                    <?= gabayLoginEscape($flashSuccess) ?>
                </div>
            <?php endif; ?>

            <?php if (!empty($errorMessage)): ?>
                <div class="alert alert--error" role="alert">
                    <?= gabayLoginEscape($errorMessage) ?>
                </div>
            <?php endif; ?>

            <form action="/login" method="POST" id="loginForm">

                <div class="field">
                    <label for="workerId">Worker ID or Email Address</label>

                    <input
                        type="text"
                        id="workerId"
                        name="workerId"
                        placeholder="Enter your Worker ID or official email"
                        value="<?= gabayLoginEscape($workerIdValue) ?>"
                        autocomplete="username"
                        required
                    >

                    <?php if (!empty($errors['workerId'])): ?>
                        <span class="field__error" role="alert">
                            <?= gabayLoginEscape($errors['workerId']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="password">Password</label>

                    <div class="password-wrap">
                        <input
                            type="password"
                            id="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >

                        <button
                            type="button"
                            class="toggle-password"
                            id="togglePassword"
                            aria-label="Show password"
                        >
                            Show
                        </button>
                    </div>

                    <?php if (!empty($errors['password'])): ?>
                        <span class="field__error" role="alert">
                            <?= gabayLoginEscape($errors['password']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="form-options">
                    <label class="remember">
                        <input
                            type="checkbox"
                            name="remember"
                            value="1"
                        >
                        <span>Remember me</span>
                    </label>

                    <a href="/forgot-password" class="forgot-link">
                        Forgot password?
                    </a>
                </div>

                <button
                    type="submit"
                    class="btn btn--primary btn--block"
                    id="loginButton"
                >
                    Sign In
                </button>

                <div class="divider">
                    <span>OR</span>
                </div>

                <p class="form-card__footer">
                    Don't have an account?
                    <a href="/register">
                        Register as a Healthcare Worker
                    </a>
                </p>

            </form>
        </div>
    </section>

</main>

<footer class="sitefooter">
    <div class="sitefooter__inner">
        <span class="sitefooter__brand">GABAY SYSTEM</span>

        <span class="sitefooter__copyright">
            © <?= date('Y') ?> GABAY Postnatal Care Tracking.
            PhilHealth MCP Compliance.
        </span>
    </div>
</footer>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('togglePassword');
    const password = document.getElementById('password');

    if (toggle && password) {
        toggle.addEventListener('click', function () {
            const showing = password.type === 'text';

            password.type = showing ? 'password' : 'text';
            toggle.textContent = showing ? 'Show' : 'Hide';
            toggle.setAttribute(
                'aria-label',
                showing ? 'Show password' : 'Hide password'
            );
        });
    }
});
</script>

</body>
</html>
