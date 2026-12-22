
<?php
$doctor = $doctor ?? [];
$user = $user ?? [];

$doctorName = trim(
    (string) ($doctor['fname'] ?? '') . ' ' .
    (string) ($doctor['lname'] ?? '')
);

if ($doctorName === '') {
    $doctorName = trim((string) ($user['name'] ?? 'Doctor'));
}

$initials = '';

if (!empty($doctor['fname'])) {
    $initials .= strtoupper(substr((string) $doctor['fname'], 0, 1));
}

if (!empty($doctor['lname'])) {
    $initials .= strtoupper(substr((string) $doctor['lname'], 0, 1));
}

if ($initials === '') {
    $initials = 'DR';
}

$profilePhoto = trim((string) ($doctor['profile_photo'] ?? ''));

$doctorPath = parse_url($_SERVER['REQUEST_URI'] ?? '/doctor', PHP_URL_PATH);
$doctorPath = rtrim((string) $doctorPath, '/') ?: '/';

$doctorLinks = [
    [
        'path' => '/doctor',
        'label' => 'Dashboard',
        'icon' => '⌂'
    ],
    [
        'path' => '/doctor/patients',
        'label' => 'My Patients',
        'icon' => '♙'
    ],
    [
        'path' => '/doctor/consultations',
        'label' => 'Consultations',
        'icon' => '✚'
    ],
    [
        'path' => '/doctor/appointments',
        'label' => 'Appointments',
        'icon' => '▣'
    ],
    [
        'path' => '/doctor/mcp',
        'label' => 'MCP Tracker',
        'icon' => '✓'
    ],
    [
        'path' => '/doctor/newborns',
        'label' => 'Newborn Records',
        'icon' => '♡'
    ],
    [
        'path' => '/doctor/reports',
        'label' => 'Reports',
        'icon' => '▤'
    ]
];

$activeDoctorPath = $doctorPath;

if ($doctorPath === '/doctor/patient') {
    $activeDoctorPath = '/doctor/patients';
}

if (str_starts_with($doctorPath, '/doctor/patients/')) {
    $activeDoctorPath = '/doctor/patients';
}

$doctorEscape = static function ($value): string {
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
};
?>

<aside class="doctor-sidebar">

    <div class="doctor-brand">

        <div class="doctor-brand-logo">
            <img
                src="/public/images/gabay_logo.png"
                alt="GABAY Logo"
                class="doctor-logo-img"
            >
        </div>

        <div class="doctor-brand-text">
            <strong>GABAY</strong>
            <span>Postnatal Care &amp; MCP</span>
        </div>

    </div>

    <div class="doctor-sidebar-scroll">

        <p class="doctor-menu-label">
            CLINICAL WORKSPACE
        </p>

        <nav class="doctor-nav" aria-label="Doctor navigation">

            <?php foreach ($doctorLinks as $link): ?>

                <?php
                $isActive = $activeDoctorPath === $link['path'];
                ?>

                <a
                    href="<?= $doctorEscape($link['path']) ?>"
                    class="doctor-nav-link<?= $isActive ? ' active' : '' ?>"
                    <?= $isActive ? 'aria-current="page"' : '' ?>
                >
                    <span class="doctor-nav-icon">
                        <?= $doctorEscape($link['icon']) ?>
                    </span>

                    <span>
                        <?= $doctorEscape($link['label']) ?>
                    </span>
                </a>

            <?php endforeach; ?>

        </nav>

        <p class="doctor-menu-label">
            QUICK ACTIONS
        </p>

        <nav class="doctor-nav doctor-quick-nav" aria-label="Quick actions">

            <a
                href="/doctor/consultations?new=1"
                class="doctor-nav-link"
            >
                <span class="doctor-nav-icon">＋</span>
                <span>New Consultation</span>
            </a>

            <a
                href="/doctor/appointments?new=1"
                class="doctor-nav-link"
            >
                <span class="doctor-nav-icon">＋</span>
                <span>New Appointment</span>
            </a>

        </nav>

    </div>

    <div class="doctor-sidebar-bottom">

        <div class="doctor-user">

            <div class="doctor-avatar">

                <?php if ($profilePhoto !== ''): ?>

                    <img
                        src="<?= $doctorEscape($profilePhoto) ?>"
                        alt="Doctor Profile"
                    >

                <?php else: ?>

                    <?= $doctorEscape($initials) ?>

                <?php endif; ?>

            </div>

            <div class="doctor-user-info">

                <strong>
                    <?= $doctorEscape($doctorName) ?>
                </strong>

                <span>Doctor</span>

            </div>

        </div>

        <a href="/logout" class="doctor-logout">
            <span>↪</span>
            <span>Log Out</span>
        </a>

    </div>

</aside>
