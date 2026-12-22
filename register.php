
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Join the GABAY Care Network — Register</title>
    <link rel="stylesheet" href="/public/css/register.css?v=12">
</head>
<body>

<?php
$errors = $errors ?? [];
$old = $old ?? [];

function gabayEscape($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

$barangayOptions = [];

for ($i = 1; $i <= 41; $i++) {
    $barangayOptions[] = 'Barangay ' . $i;
}

$barangayOptions = array_merge($barangayOptions, [
    'Alangilan',
    'Alijis',
    'Banago',
    'Bata',
    'Cabug',
    'Estefania',
    'Felisa',
    'Granada',
    'Handumanan',
    'Mandalagan',
    'Mansilingan',
    'Montevista',
    'Pahanocoy',
    'Punta Taytay',
    'Singcang-Airport',
    'Sum-ag',
    'Taculing',
    'Tangub',
    'Villamonte',
    'Vista Alegre'
]);

$roleOptions = [
    'doctor' => 'Doctor',
    'nurse' => 'Nurse',
    'midwife' => 'Midwife',
    'bhw' => 'Barangay Health Worker'
];
?>


<header class="topbar">
    <div class="topbar__inner">
        <a href="/" class="brand">
            <span class="brand__mark">♥</span>
            <span class="brand__text">
                <span class="brand__name">GABAY</span>
                <span class="brand__sub">POSTNATAL CARE &amp; MCP</span>
            </span>
        </a>

        <div class="topbar__actions">
            <a href="/login" class="btn btn--login">LOGIN</a>
        </div>
    </div>
</header>


<main class="layout">

    <section class="intro">
    <div class="intro__content">
        <h1 class="intro__title">Join the GABAY Care Network</h1>

        <p class="intro__lead">
            Empowering healthcare workers with PhilHealth MCP compliant tools
            to provide quality postnatal care in every barangay.
        </p>

        <ul class="feature-list">
            <li class="feature">
                <span class="feature__icon" aria-hidden="true">♥</span>
                <div class="feature__copy">
                    <h2>Secure Healthcare Access</h2>
                    <p>
                        Secure role-based access for doctors, nurses,
                        midwives, and barangay health workers.
                    </p>
                </div>
            </li>

            <li class="feature">
                <span class="feature__icon" aria-hidden="true">✚</span>
                <div class="feature__copy">
                    <h2>MCP Compliance</h2>
                    <p>
                        Track postnatal services and PhilHealth Maternity
                        Care Package compliance.
                    </p>
                </div>
            </li>

            <li class="feature">
                <span class="feature__icon" aria-hidden="true">▥</span>
                <div class="feature__copy">
                    <h2>Make a Bigger Impact</h2>
                    <p>
                        Help improve the health and well-being of mothers
                        and newborns in your community.
                    </p>
                </div>
            </li>
        </ul>
    </div>
</section>

    <section class="form-panel">
        <div class="form-card">

            <h1 class="form-card__title">
                Create Your Account
            </h1>

            <p class="form-card__subtitle">
                Enter your professional details
                to register for the GABAY system.
            </p>

            <form
                action="/register"
                method="POST"
                id="registrationForm"
            >

                <?php if (!empty($errors['general'])): ?>
                    <div
                        class="field-error field-error--block"
                        role="alert"
                    >
                        <?= gabayEscape($errors['general']) ?>
                    </div>
                <?php endif; ?>

                <div class="field">
                    <label for="fullName">
                        Full Name
                    </label>

                    <input
                        type="text"
                        id="fullName"
                        name="fullName"
                        placeholder="Juan Dela Cruz"
                        autocomplete="name"
                        value="<?= gabayEscape($old['fullName'] ?? '') ?>"
                        required
                    >

                    <?php if (!empty($errors['fullName'])): ?>
                        <span class="field-error" role="alert">
                            <?= gabayEscape($errors['fullName']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="email">
                        Email Address
                    </label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="healthcare@email.com"
                        autocomplete="email"
                        value="<?= gabayEscape($old['email'] ?? '') ?>"
                        required
                    >

                    <?php if (!empty($errors['email'])): ?>
                        <span class="field-error" role="alert">
                            <?= gabayEscape($errors['email']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="role">
                        Professional Role
                    </label>

                    <select
                        id="role"
                        name="role"
                        required
                    >
                        <option value="">
                            Select professional role
                        </option>

                        <?php foreach ($roleOptions as $value => $label): ?>
                            <option
                                value="<?= gabayEscape($value) ?>"
                                <?= (($old['role'] ?? '') === $value)
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= gabayEscape($label) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <?php if (!empty($errors['role'])): ?>
                        <span class="field-error" role="alert">
                            <?= gabayEscape($errors['role']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="field">
                    <label for="area">
                        Assigned Barangay/Health Center
                    </label>

                    <select
                        id="area"
                        name="area"
                        required
                    >
                        <option value="">
                            Select assigned barangay
                        </option>

                        <?php foreach ($barangayOptions as $option): ?>
                            <option
                                value="<?= gabayEscape($option) ?>"
                                <?= (($old['area'] ?? '') === $option)
                                    ? 'selected'
                                    : '' ?>
                            >
                                <?= gabayEscape($option) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <?php if (!empty($errors['area'])): ?>
                        <span class="field-error" role="alert">
                            <?= gabayEscape($errors['area']) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div class="field-row">

                    <div class="field field--password">
                        <label for="password">
                            Password
                        </label>

                        <div class="password-wrap">
                            <input
                                type="password"
                                id="password"
                                name="password"
                                placeholder="Enter password"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-visibility"
                                data-target="password"
                                aria-label="Show password"
                            >
                                &#128065;
                            </button>
                        </div>

                        <?php if (!empty($errors['password'])): ?>
                            <span class="field-error" role="alert">
                                <?= gabayEscape($errors['password']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <div class="field field--password">
                        <label for="confirmPassword">
                            Confirm Password
                        </label>

                        <div class="password-wrap">
                            <input
                                type="password"
                                id="confirmPassword"
                                name="confirmPassword"
                                placeholder="Confirm password"
                                autocomplete="new-password"
                                minlength="8"
                                required
                            >

                            <button
                                type="button"
                                class="toggle-visibility"
                                data-target="confirmPassword"
                                aria-label="Show password"
                            >
                                &#128065;
                            </button>
                        </div>

                        <?php if (!empty($errors['confirmPassword'])): ?>
                            <span class="field-error" role="alert">
                                <?= gabayEscape($errors['confirmPassword']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                </div>

                <label class="checkbox-line">
                    <input
                        type="checkbox"
                        name="agree"
                        value="1"
                        <?= !empty($_POST['agree'])
                            ? 'checked'
                            : '' ?>
                        required
                    >

                    <span>
                        I agree to the
                        <a href="/terms">Terms of Service</a>
                        and
                        <a href="/privacy">Privacy Policy</a>
                        regarding healthcare data processing.
                    </span>
                </label>

                <?php if (!empty($errors['agree'])): ?>
                    <span
                        class="field-error field-error--block"
                        role="alert"
                    >
                        <?= gabayEscape($errors['agree']) ?>
                    </span>
                <?php endif; ?>

                <button
                    type="submit"
                    class="btn btn--primary btn--block"
                    id="registerButton"
                >
                    Register as Healthcare Worker
                </button>

                <p class="form-card__footer">
                    Already have an account?
                    <a href="/login">
                        Login here.
                    </a>
                </p>

            </form>
        </div>
    </section>

</main>

<script src="/public/js/toggle-password.js"></script>
<script src="/public/js/register.js"></script>

<?php include 'footer.php'; ?>

</body>
</html>
