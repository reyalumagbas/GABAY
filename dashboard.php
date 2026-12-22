<?php

$adminSuccess = $_SESSION['admin_success'] ?? null;
$adminError = $_SESSION['admin_error'] ?? null;

unset($_SESSION['admin_success'], $_SESSION['admin_error']);

$adminName = $_SESSION['user_name'] ?? 'Administrator';
$adminInitial = strtoupper(substr($adminName, 0, 1));

$profilePhoto = $profilePhoto ?? null;
$hasProfilePhoto = is_string($profilePhoto) && $profilePhoto !== '';

$pendingAccounts = $pendingAccounts ?? [];
$rejectedAccounts = $rejectedAccounts ?? [];
$recentUsers = $recentUsers ?? [];
$healthcareWorkers = $healthcareWorkers ?? [];
$recentMothers = $recentMothers ?? [];
$recentNewborns = $recentNewborns ?? [];
$recentConsultations = $recentConsultations ?? [];
$recentAppointments = $recentAppointments ?? [];
$todayAppointmentList = $todayAppointmentList ?? [];
$recentAuditLogs = $recentAuditLogs ?? [];
$barangayPatientStats = $barangayPatientStats ?? [];
$workerRoleBreakdown = $workerRoleBreakdown ?? [];
$mcpSummary = $mcpSummary ?? [];

$totalUsers = $totalUsers ?? 0;
$pendingUsers = $pendingUsers ?? 0;
$activeUsers = $activeUsers ?? 0;
$rejectedUsers = $rejectedUsers ?? 0;
$totalMothers = $totalMothers ?? 0;
$totalNewborns = $totalNewborns ?? 0;
$totalConsultations = $totalConsultations ?? 0;
$totalAppointments = $totalAppointments ?? 0;
$todayAppointments = $todayAppointments ?? 0;
$upcomingAppointments = $upcomingAppointments ?? 0;
$mcpComplianceRate = $mcpComplianceRate ?? 0;

$roleLabels = [
    'administrator' => 'Administrator',
    'doctor' => 'Doctor',
    'nurse' => 'Nurse',
    'midwife' => 'Midwife',
    'bhw' => 'Barangay Health Worker'
];

function gabayRoleLabel(string $role, array $roleLabels): string
{
    return $roleLabels[$role] ?? 'Not Assigned';
}

function gabayName(array $row): string
{
    return trim(
        ($row['fname'] ?? '') . ' ' .
        ($row['mname'] ?? '') . ' ' .
        ($row['lname'] ?? '')
    );
}

function gabayDate(?string $date): string
{
    if (!$date) {
        return '—';
    }

    $time = strtotime($date);

    return $time
        ? date('M d, Y', $time)
        : '—';
}

function gabayDateTime(?string $date): string
{
    if (!$date) {
        return '—';
    }

    $time = strtotime($date);

    return $time
        ? date('M d, Y h:i A', $time)
        : '—';
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GABAY | Administration</title>
    <link rel="stylesheet" href="/public/css/admin.css?v=6">
</head>
<body>

<div class="admin-layout">

    <aside class="sidebar">

        <div class="brand">
            <div class="brand-logo">
                <img
                    src="/public/images/gabay-logo.png"
                    alt="GABAY Logo"
                >
            </div>

            <div>
                <h2>GABAY</h2>
                <span>Administration</span>
            </div>
        </div>

        <div class="sidebar-scroll">

            <div class="sidebar-label">OVERVIEW</div>

            <nav class="sidebar-nav">
                <a href="#overview" class="nav-link active">
                    <span class="nav-icon">▦</span>
                    <span>Dashboard</span>
                </a>
            </nav>

            <div class="sidebar-label">PATIENT MANAGEMENT</div>

            <nav class="sidebar-nav">
                <a href="#patients" class="nav-link">
                    <span class="nav-icon">♙</span>
                    <span>Patients / Mothers</span>
                </a>

                <a href="#newborns" class="nav-link">
                    <span class="nav-icon">◉</span>
                    <span>Newborns</span>
                </a>

                <a href="#consultations" class="nav-link">
                    <span class="nav-icon">✚</span>
                    <span>Consultations</span>
                </a>

                <a href="#mcp" class="nav-link">
                    <span class="nav-icon">✓</span>
                    <span>MCP Compliance</span>
                </a>

                <a href="#appointments" class="nav-link">
                    <span class="nav-icon">◷</span>
                    <span>Appointments</span>
                </a>
            </nav>

            <div class="sidebar-label">USER MANAGEMENT</div>

            <nav class="sidebar-nav">

                <a href="#workers" class="nav-link">
                    <span class="nav-icon">♟</span>
                    <span>Healthcare Workers</span>
                </a>

                <a href="#pending" class="nav-link">
                    <span class="nav-icon">◷</span>
                    <span>Pending Accounts</span>

                    <?php if (count($pendingAccounts) > 0): ?>
                        <span class="nav-count">
                            <?= count($pendingAccounts) ?>
                        </span>
                    <?php endif; ?>
                </a>

                <a href="#rejected" class="nav-link">
                    <span class="nav-icon">×</span>
                    <span>Rejected Accounts</span>

                    <?php if (count($rejectedAccounts) > 0): ?>
                        <span class="nav-count">
                            <?= count($rejectedAccounts) ?>
                        </span>
                    <?php endif; ?>
                </a>

            </nav>

            <div class="sidebar-label">MONITORING</div>

            <nav class="sidebar-nav">
                <a href="#analytics" class="nav-link">
                    <span class="nav-icon">▥</span>
                    <span>Analytics</span>
                </a>

               
<a href="#audit" class="nav-link">
    <span class="nav-icon">≡</span>
    <span>Audit Logs</span>
</a>

<a href="/admin/login-logs" class="nav-link">
    <span class="nav-icon">◷</span>
    <span>Login Activity Logs</span>
</a>

            </nav>

        </div>

        <div class="sidebar-bottom">

            <div class="sidebar-user">

                <div class="avatar">
                    <?php if ($hasProfilePhoto): ?>
                        <img
                            src="<?= htmlspecialchars($profilePhoto, ENT_QUOTES, 'UTF-8') ?>"
                            alt="Administrator"
                        >
                    <?php else: ?>
                        <?= htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </div>

                <div class="sidebar-user-info">
                    <strong>
                        <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?>
                    </strong>

                    <span>Administrator</span>
                </div>

            </div>

            <a href="/logout" class="logout">
                <span>↪</span>
                <span>Logout</span>
            </a>

        </div>

    </aside>

    <main class="main-content">

        <header class="topbar">

            <div class="page-heading">
                <p class="eyebrow">GABAY ADMINISTRATION</p>
                <h1>System Dashboard</h1>
                <p class="subtitle">
                    Central overview of GABAY patients, healthcare workers,
                    consultations, appointments, newborns and MCP compliance.
                </p>
            </div>

            <div class="topbar-profile">

                <div class="avatar">
                    <?php if ($hasProfilePhoto): ?>
                        <img
                            src="<?= htmlspecialchars($profilePhoto, ENT_QUOTES, 'UTF-8') ?>"
                            alt="Administrator"
                        >
                    <?php else: ?>
                        <?= htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8') ?>
                    <?php endif; ?>
                </div>

                <div class="profile-details">
                    <strong>
                        <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?>
                    </strong>

                    <span>Administrator</span>

                    <button
                        type="button"
                        class="btn-change-photo"
                        id="openPhotoUpload"
                    >
                        Change Photo
                    </button>
                </div>

            </div>

        </header>

        <section
            class="profile-photo-panel"
            id="profilePhotoPanel"
            hidden
        >
            <div class="profile-photo-heading">
                <div>
                    <h2>Update Profile Photo</h2>
                    <p>Choose a JPG, PNG, or WebP image up to 5 MB.</p>
                </div>

                <button
                    type="button"
                    class="btn-close-photo"
                    id="closePhotoUpload"
                >
                    ×
                </button>
            </div>

            <form
                action="/admin/profile-photo"
                method="POST"
                enctype="multipart/form-data"
                class="profile-photo-form"
                id="profilePhotoForm"
            >
                <div class="photo-preview">

                    <img
                        id="photoPreview"
                        src="<?= $hasProfilePhoto
                            ? htmlspecialchars($profilePhoto, ENT_QUOTES, 'UTF-8')
                            : '' ?>"
                        alt="Profile photo preview"
                        <?= $hasProfilePhoto ? '' : 'hidden' ?>
                    >

                    <span
                        id="photoInitial"
                        <?= $hasProfilePhoto ? 'hidden' : '' ?>
                    >
                        <?= htmlspecialchars($adminInitial, ENT_QUOTES, 'UTF-8') ?>
                    </span>

                </div>

                <div class="photo-upload-controls">

                    <label
                        for="profilePhotoInput"
                        class="btn-select-photo"
                    >
                        Choose Image
                    </label>

                    <input
                        type="file"
                        name="profile_photo"
                        id="profilePhotoInput"
                        accept="image/jpeg,image/png,image/webp"
                        required
                    >

                    <span id="photoFileName">
                        No image selected
                    </span>

                    <button
                        type="submit"
                        class="btn-save-photo"
                    >
                        Save Photo
                    </button>

                </div>

            </form>
        </section>

        <?php if ($adminSuccess): ?>
            <div class="alert success">
                <span>✓</span>
                <?= htmlspecialchars($adminSuccess, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <?php if ($adminError): ?>
            <div class="alert error">
                <span>!</span>
                <?= htmlspecialchars($adminError, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <section class="welcome-panel" id="overview">

            <div>
                <span class="welcome-tag">GABAY SYSTEM MANAGEMENT</span>

                <h2>
                    Welcome back,
                    <?= htmlspecialchars($adminName, ENT_QUOTES, 'UTF-8') ?>!
                </h2>

                <p>
                    Monitor system activity and manage GABAY healthcare operations
                    from one administrative workspace.
                </p>
            </div>

            <a href="#pending" class="welcome-action">
                Review Requests
                <span>→</span>
            </a>

        </section>

        <section class="stats-grid system-stats">

            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Registered Mothers</span>
                    <span class="stat-icon">♙</span>
                </div>
                <strong class="stat-value"><?= (int) $totalMothers ?></strong>
                <small>Total patient records</small>
            </article>

            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Newborns</span>
                    <span class="stat-icon">◉</span>
                </div>
                <strong class="stat-value"><?= (int) $totalNewborns ?></strong>
                <small>Registered newborn records</small>
            </article>

            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Healthcare Workers</span>
                    <span class="stat-icon">♟</span>
                </div>
                <strong class="stat-value"><?= (int) $totalUsers ?></strong>
                <small>Non-administrator accounts</small>
            </article>

            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Consultations</span>
                    <span class="stat-icon">✚</span>
                </div>
                <strong class="stat-value"><?= (int) $totalConsultations ?></strong>
                <small>Recorded postnatal visits</small>
            </article>

            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Appointments</span>
                    <span class="stat-icon">▣</span>
                </div>
                <strong class="stat-value"><?= (int) $totalAppointments ?></strong>
                <small>Total appointment records</small>
            </article>

            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">Appointments Today</span>
                    <span class="stat-icon">◷</span>
                </div>
                <strong class="stat-value"><?= (int) $todayAppointments ?></strong>
                <small>Scheduled for today</small>
            </article>

            <article class="stat-card">
                <div class="stat-top">
                    <span class="stat-label">MCP Compliance</span>
                    <span class="stat-icon">✓</span>
                </div>
                <strong class="stat-value">
                    <?= htmlspecialchars((string) $mcpComplianceRate) ?>%
                </strong>
                <small>Current tracked compliance</small>
            </article>

            <article class="stat-card pending">
                <div class="stat-top">
                    <span class="stat-label">Pending Accounts</span>
                    <span class="stat-icon">◷</span>
                </div>
                <strong class="stat-value"><?= (int) $pendingUsers ?></strong>
                <small>Awaiting administrator approval</small>
            </article>

        </section>

        <div class="dashboard-grid">

            <section class="panel" id="appointments">

                <div class="panel-header">
                    <div>
                        <span class="section-kicker">SCHEDULE</span>
                        <h2>Today's Appointments</h2>
                        <p>Appointments scheduled for today.</p>
                    </div>

                    <span class="count-badge">
                        <?= (int) $todayAppointments ?> today
                    </span>
                </div>

                <div class="table-wrapper">
                    <table>
                        <thead>
                        <tr>
                            <th>Time</th>
                            <th>Patient ID</th>
                            <th>Patient</th>
                            <th>Barangay</th>
                            <th>Type</th>
                            <th>Status</th>
                        </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($todayAppointmentList)): ?>

                            <tr>
                                <td colspan="6" class="table-empty">
                                    No appointments scheduled for today.
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($todayAppointmentList as $appointment): ?>

                                <tr>
                                    <td>
                                        <?= !empty($appointment['appointment_time'])
                                            ? htmlspecialchars(
                                                date(
                                                    'h:i A',
                                                    strtotime($appointment['appointment_time'])
                                                ),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            )
                                            : '—' ?>
                                    </td>

                                    <td>
                                        <strong>
                                            <?= htmlspecialchars(
                                                $appointment['patient_id'] ?? '—',
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </strong>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            gabayName($appointment),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $appointment['barangay'] ?? '—',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $appointment['reason']
                                                ?: ($appointment['appointment_type'] ?? '—'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </td>

                                    <td>
                                        <span class="status <?= htmlspecialchars(
                                            $appointment['status'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>">
                                            <?= htmlspecialchars(
                                                ucfirst($appointment['status'] ?? 'Unknown'),
                                                ENT_QUOTES,
                                                'UTF-8'
                                            ) ?>
                                        </span>
                                    </td>
                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>
                    </table>
                </div>

            </section>

            <section class="panel" id="mcp">

                <div class="panel-header">
                    <div>
                        <span class="section-kicker">MCP MONITORING</span>
                        <h2>MCP Compliance</h2>
                        <p>Current compliance based on recorded postnatal visits.</p>
                    </div>
                </div>

                <div class="mcp-overview">

                    <div class="mcp-ring">
                        <strong>
                            <?= htmlspecialchars((string) ($mcpSummary['rate'] ?? 0)) ?>%
                        </strong>
                        <span>Compliance</span>
                    </div>

                    <div class="mcp-details">

                        <div>
                            <span>Registered Mothers</span>
                            <strong><?= (int) ($mcpSummary['total'] ?? 0) ?></strong>
                        </div>

                        <div>
                            <span>Compliant</span>
                            <strong><?= (int) ($mcpSummary['compliant'] ?? 0) ?></strong>
                        </div>

                        <div>
                            <span>Pending</span>
                            <strong><?= (int) ($mcpSummary['pending'] ?? 0) ?></strong>
                        </div>

                    </div>

                </div>

            </section>

        </div>

        <section class="panel" id="patients">

            <div class="panel-header">
                <div>
                    <span class="section-kicker">PATIENT MANAGEMENT</span>
                    <h2>Recent Patient Registrations</h2>
                    <p>Latest postpartum mothers registered in GABAY.</p>
                </div>

                <span class="count-badge">
                    <?= (int) $totalMothers ?> total
                </span>
            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                    <tr>
                        <th>Patient ID</th>
                        <th>Mother</th>
                        <th>Date of Birth</th>
                        <th>Contact</th>
                        <th>Barangay</th>
                        <th>Status</th>
                        <th>Registered</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($recentMothers)): ?>

                        <tr>
                            <td colspan="7" class="table-empty">
                                No patient records found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($recentMothers as $mother): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $mother['patient_id'] ?? '—',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        gabayName($mother),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        gabayDate($mother['birth_date'] ?? null),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $mother['contact_number'] ?? '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $mother['barangay'] ?? '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <span class="status <?= htmlspecialchars(
                                        $mother['status'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">
                                        <?= htmlspecialchars(
                                            ucfirst($mother['status'] ?? 'Unknown'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        gabayDate($mother['created_at'] ?? null),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="panel" id="newborns">

            <div class="panel-header">
                <div>
                    <span class="section-kicker">NEWBORN CARE</span>
                    <h2>Recent Newborn Records</h2>
                    <p>Newborns linked to registered GABAY mothers.</p>
                </div>

                <span class="count-badge">
                    <?= (int) $totalNewborns ?> total
                </span>
            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                    <tr>
                        <th>Mother Patient ID</th>
                        <th>Mother</th>
                        <th>Newborn</th>
                        <th>Sex</th>
                        <th>Birth Date</th>
                        <th>Weight</th>
                        <th>Care Status</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($recentNewborns)): ?>

                        <tr>
                            <td colspan="7" class="table-empty">
                                No newborn records found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($recentNewborns as $newborn): ?>

                            <tr>
                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $newborn['patient_id'] ?? '—',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        trim(
                                            ($newborn['mother_fname'] ?? '') . ' ' .
                                            ($newborn['mother_mname'] ?? '') . ' ' .
                                            ($newborn['mother_lname'] ?? '')
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $newborn['fname'] ?? 'Not yet named',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ucfirst($newborn['sex'] ?? 'Unknown'),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        gabayDate($newborn['birth_date'] ?? null),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= !empty($newborn['birth_weight'])
                                        ? htmlspecialchars(
                                            $newborn['birth_weight'] . ' kg',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        )
                                        : '—' ?>
                                </td>

                                <td>
                                    <span class="status <?= htmlspecialchars(
                                        $newborn['care_status'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">
                                        <?= htmlspecialchars(
                                            ucwords(
                                                str_replace(
                                                    '_',
                                                    ' ',
                                                    $newborn['care_status'] ?? 'Unknown'
                                                )
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="panel" id="consultations">

            <div class="panel-header">
                <div>
                    <span class="section-kicker">CLINICAL ACTIVITY</span>
                    <h2>Recent Consultations</h2>
                    <p>Latest recorded postnatal consultations.</p>
                </div>

                <span class="count-badge">
                    <?= (int) $totalConsultations ?> total
                </span>
            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Patient ID</th>
                        <th>Patient</th>
                        <th>Visit Type</th>
                        <th>Provider</th>
                        <th>Assessment</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($recentConsultations)): ?>

                        <tr>
                            <td colspan="6" class="table-empty">
                                No consultation records found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($recentConsultations as $consultation): ?>

                            <?php
                            $provider = trim(
                                ($consultation['provider_fname'] ?? '') . ' ' .
                                ($consultation['provider_lname'] ?? '')
                            );
                            ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars(
                                        gabayDate($consultation['visit_date'] ?? null),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $consultation['patient_id'] ?? '—',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        gabayName($consultation),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ucwords(
                                            str_replace(
                                                '_',
                                                ' ',
                                                $consultation['visit_type'] ?? 'Other'
                                            )
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $provider !== '' ? $provider : 'Not Assigned',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td class="text-wrap">
                                    <?= htmlspecialchars(
                                        $consultation['assessment']
                                            ?: ($consultation['notes'] ?? '—'),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="panel">

            <div class="panel-header">
                <div>
                    <span class="section-kicker">APPOINTMENT HISTORY</span>
                    <h2>Recent Appointments</h2>
                    <p>Latest appointment records across GABAY.</p>
                </div>

                <span class="count-badge">
                    <?= (int) $upcomingAppointments ?> upcoming
                </span>
            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Patient ID</th>
                        <th>Patient</th>
                        <th>Barangay</th>
                        <th>Type</th>
                        <th>Provider</th>
                        <th>Status</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($recentAppointments)): ?>

                        <tr>
                            <td colspan="7" class="table-empty">
                                No appointment records found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($recentAppointments as $appointment): ?>

                            <?php
                            $provider = trim(
                                ($appointment['provider_fname'] ?? '') . ' ' .
                                ($appointment['provider_lname'] ?? '')
                            );
                            ?>

                            <tr>
                                <td>
                                    <?= htmlspecialchars(
                                        gabayDate($appointment['appointment_date'] ?? null),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $appointment['patient_id'] ?? '—',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        gabayName($appointment),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $appointment['barangay'] ?? '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $appointment['reason']
                                            ?: ($appointment['appointment_type'] ?? '—'),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $provider !== '' ? $provider : 'Not Assigned',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <span class="status <?= htmlspecialchars(
                                        $appointment['status'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>">
                                        <?= htmlspecialchars(
                                            ucfirst($appointment['status'] ?? 'Unknown'),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </span>
                                </td>
                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <section class="panel" id="pending">

            <div class="panel-header">

                <div>
                    <span class="section-kicker">ACCOUNT MANAGEMENT</span>
                    <h2>Pending Account Approval</h2>
                    <p>Review healthcare worker registration requests.</p>
                </div>

                <span class="count-badge">
                    <?= count($pendingAccounts) ?> pending
                </span>

            </div>

            <?php if (empty($pendingAccounts)): ?>

                <div class="empty-state">
                    <div class="empty-icon">✓</div>
                    <h3>All caught up!</h3>
                    <p>There are no accounts waiting for approval.</p>
                </div>

            <?php else: ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                        <tr>
                            <th>Worker ID</th>
                            <th>Applicant</th>
                            <th>Email</th>
                            <th>Area</th>
                            <th>Email Verification</th>
                            <th>Requested Role</th>
                            <th>Approve As</th>
                            <th>Reject</th>
                        </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($pendingAccounts as $account): ?>

                            <?php
                            $requestedRole = $account['role'] ?? '';
                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $account['worker_id'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        trim(
                                            ($account['fname'] ?? '') . ' ' .
                                            ($account['lname'] ?? '')
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $account['email'] ?? '',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $account['area'] ?? '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?php if (!empty($account['email_verified'])): ?>
                                        <span class="status active">
                                            Verified
                                        </span>
                                    <?php else: ?>
                                        <span class="status pending">
                                            Not Verified
                                        </span>
                                    <?php endif; ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            gabayRoleLabel(
                                                $requestedRole,
                                                $roleLabels
                                            ),
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </td>

                                <td>

                                    <form
                                        action="/admin/approve"
                                        method="POST"
                                        class="approval-form"
                                        onsubmit="return confirm('Approve this healthcare worker account?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int) $account['user_id'] ?>"
                                        >

                                        <select name="role" required>

                                            <option value="">
                                                Select Role
                                            </option>

                                            <option
                                                value="doctor"
                                                <?= $requestedRole === 'doctor' ? 'selected' : '' ?>
                                            >
                                                Doctor
                                            </option>

                                            <option
                                                value="nurse"
                                                <?= $requestedRole === 'nurse' ? 'selected' : '' ?>
                                            >
                                                Nurse
                                            </option>

                                            <option
                                                value="midwife"
                                                <?= $requestedRole === 'midwife' ? 'selected' : '' ?>
                                            >
                                                Midwife
                                            </option>

                                            <option
                                                value="bhw"
                                                <?= $requestedRole === 'bhw' ? 'selected' : '' ?>
                                            >
                                                Barangay Health Worker
                                            </option>

                                        </select>

                                        <button
                                            type="submit"
                                            class="btn-approve"
                                        >
                                            Approve
                                        </button>

                                    </form>

                                </td>

                                <td>

                                    <form
                                        action="/admin/reject"
                                        method="POST"
                                        class="reject-form"
                                        onsubmit="return confirm('Reject this account?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int) $account['user_id'] ?>"
                                        >

                                        <input
                                            type="text"
                                            name="rejection_reason"
                                            maxlength="500"
                                            placeholder="Reason"
                                            required
                                        >

                                        <button
                                            type="submit"
                                            class="btn-reject"
                                        >
                                            Reject
                                        </button>

                                    </form>

                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

        <section class="panel" id="rejected">

            <div class="panel-header">

                <div>
                    <span class="section-kicker">ACCOUNT MANAGEMENT</span>
                    <h2>Rejected Accounts</h2>
                    <p>Review and reinstate rejected registrations.</p>
                </div>

                <span class="count-badge">
                    <?= count($rejectedAccounts) ?> rejected
                </span>

            </div>

            <?php if (empty($rejectedAccounts)): ?>

                <div class="empty-state">
                    <div class="empty-icon">✓</div>
                    <h3>No rejected accounts</h3>
                    <p>No healthcare worker registrations are currently rejected.</p>
                </div>

            <?php else: ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                        <tr>
                            <th>Worker ID</th>
                            <th>Name</th>
                            <th>Role</th>
                            <th>Area</th>
                            <th>Reason</th>
                            <th>Rejected By</th>
                            <th>Date</th>
                            <th>Action</th>
                        </tr>
                        </thead>

                        <tbody>

                        <?php foreach ($rejectedAccounts as $account): ?>

                            <?php
                            $rejectedBy = trim(
                                ($account['rejected_by_fname'] ?? '') . ' ' .
                                ($account['rejected_by_lname'] ?? '')
                            );

                            if ($rejectedBy === '') {
                                $rejectedBy = 'Administrator';
                            }
                            ?>

                            <tr>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $account['worker_id'] ?? '',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        trim(
                                            ($account['fname'] ?? '') . ' ' .
                                            ($account['lname'] ?? '')
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        gabayRoleLabel(
                                            $account['role'] ?? '',
                                            $roleLabels
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $account['area'] ?? '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $account['rejection_reason'] ?? '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $rejectedBy,
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        gabayDateTime($account['rejected_at'] ?? null),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <form
                                        action="/admin/reinstate"
                                        method="POST"
                                        onsubmit="return confirm('Reinstate this account and return it to pending approval?');"
                                    >
                                        <input
                                            type="hidden"
                                            name="user_id"
                                            value="<?= (int) $account['user_id'] ?>"
                                        >

                                        <button
                                            type="submit"
                                            class="btn-approve"
                                        >
                                            Reinstate
                                        </button>
                                    </form>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php endif; ?>

        </section>

        <section class="panel" id="workers">
            <div class="panel-header">
                <div>
                    <span class="section-kicker">WORKER MANAGEMENT</span>
                    <h2>Healthcare Workers</h2>
                    <p>Assign roles, update assigned areas, and manage account access.</p>
                </div>
                <span class="count-badge"><?= count($healthcareWorkers) ?> workers</span>
            </div>

            <div class="role-summary">
                <div><span>Doctors</span><strong><?= (int) ($workerRoleBreakdown['doctor'] ?? 0) ?></strong></div>
                <div><span>Nurses</span><strong><?= (int) ($workerRoleBreakdown['nurse'] ?? 0) ?></strong></div>
                <div><span>Midwives</span><strong><?= (int) ($workerRoleBreakdown['midwife'] ?? 0) ?></strong></div>
                <div><span>BHW</span><strong><?= (int) ($workerRoleBreakdown['bhw'] ?? 0) ?></strong></div>
            </div>

            <div class="worker-toolbar">
                <input type="search" id="workerSearch" class="worker-search" placeholder="Search worker, email, ID, or area" autocomplete="off">
                <select id="workerRoleFilter" class="worker-filter">
                    <option value="">All Roles</option>
                    <option value="doctor">Doctor</option>
                    <option value="nurse">Nurse</option>
                    <option value="midwife">Midwife</option>
                    <option value="bhw">Barangay Health Worker</option>
                </select>
                <select id="workerStatusFilter" class="worker-filter">
                    <option value="">All Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                </select>
            </div>

            <div class="table-wrapper">
                <table class="worker-table">
                    <thead>
                        <tr>
                            <th>Worker</th><th>Email</th><th>Assigned Area</th><th>Role</th><th>Status</th><th>Account Access</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($healthcareWorkers)): ?>
                        <tr><td colspan="6" class="table-empty">No healthcare worker accounts found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($healthcareWorkers as $worker): ?>
                            <?php
                            $workerRole = strtolower(trim((string) ($worker['role'] ?? '')));
                            $workerStatus = strtolower(trim((string) ($worker['status'] ?? '')));
                            $workerName = trim(($worker['fname'] ?? '') . ' ' . ($worker['lname'] ?? ''));
                            $workerArea = trim((string) ($worker['area'] ?? ''));
                            $workerSearchText = strtolower(($worker['worker_id'] ?? '') . ' ' . $workerName . ' ' . ($worker['email'] ?? '') . ' ' . $workerArea);
                            ?>
                            <tr class="worker-row" data-role="<?= htmlspecialchars($workerRole, ENT_QUOTES, 'UTF-8') ?>" data-status="<?= htmlspecialchars($workerStatus, ENT_QUOTES, 'UTF-8') ?>" data-search="<?= htmlspecialchars($workerSearchText, ENT_QUOTES, 'UTF-8') ?>">
                                <td>
                                    <div class="worker-identity">
                                        <div class="worker-avatar"><?= htmlspecialchars(strtoupper(substr($worker['fname'] ?? 'W', 0, 1)), ENT_QUOTES, 'UTF-8') ?></div>
                                        <div><strong><?= htmlspecialchars($workerName ?: 'Unnamed Worker', ENT_QUOTES, 'UTF-8') ?></strong><span><?= htmlspecialchars($worker['worker_id'] ?? 'No Worker ID', ENT_QUOTES, 'UTF-8') ?></span></div>
                                    </div>
                                </td>
                                <td>
                                    <div class="worker-contact">
                                        <span><?= htmlspecialchars($worker['email'] ?? '—', ENT_QUOTES, 'UTF-8') ?></span>
                                        <small class="<?= !empty($worker['email_verified']) ? 'worker-verified' : 'worker-unverified' ?>"><?= !empty($worker['email_verified']) ? 'Verified' : 'Not Verified' ?></small>
                                    </div>
                                </td>
                                <td>
                                    <form action="/admin/update-area" method="POST" class="worker-edit-form">
                                        <input type="hidden" name="user_id" value="<?= (int) $worker['user_id'] ?>">
                                        <input type="text" name="area" class="worker-input" value="<?= htmlspecialchars($workerArea, ENT_QUOTES, 'UTF-8') ?>" placeholder="Assigned area" maxlength="150" required>
                                        <button type="submit" class="worker-save-btn">Save</button>
                                    </form>
                                </td>
                                <td>
                                    <form action="/admin/update-role" method="POST" class="worker-edit-form" onsubmit="return confirm('Save this healthcare worker role?');">
                                        <input type="hidden" name="user_id" value="<?= (int) $worker['user_id'] ?>">
                                        <select name="role" class="worker-select" required>
                                            <option value="doctor" <?= $workerRole === 'doctor' ? 'selected' : '' ?>>Doctor</option>
                                            <option value="nurse" <?= $workerRole === 'nurse' ? 'selected' : '' ?>>Nurse</option>
                                            <option value="midwife" <?= $workerRole === 'midwife' ? 'selected' : '' ?>>Midwife</option>
                                            <option value="bhw" <?= $workerRole === 'bhw' ? 'selected' : '' ?>>Barangay Health Worker</option>
                                        </select>
                                        <button type="submit" class="worker-save-btn">Save Role</button>
                                    </form>
                                </td>
                                <td><span class="status <?= htmlspecialchars($workerStatus, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(ucfirst($workerStatus ?: 'Unknown'), ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <form action="/admin/update-status" method="POST" onsubmit="return confirm('Change this account status?');">
                                        <input type="hidden" name="user_id" value="<?= (int) $worker['user_id'] ?>">
                                        <input type="hidden" name="status" value="<?= $workerStatus === 'active' ? 'inactive' : 'active' ?>">
                                        <button type="submit" class="worker-access-btn <?= $workerStatus === 'active' ? 'deactivate' : 'activate' ?>"><?= $workerStatus === 'active' ? 'Deactivate' : 'Activate' ?></button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="workerNoResults" style="display:none"><td colspan="6" class="table-empty">No healthcare workers match your search.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="panel" id="analytics">

            <div class="panel-header">
                <div>
                    <span class="section-kicker">SYSTEM ANALYTICS</span>
                    <h2>Patients by Barangay</h2>
                    <p>Distribution of registered mothers by barangay.</p>
                </div>
            </div>

            <div class="barangay-grid">

                <?php if (empty($barangayPatientStats)): ?>

                    <div class="empty-state">
                        <p>No barangay statistics available.</p>
                    </div>

                <?php else: ?>

                    <?php foreach ($barangayPatientStats as $barangay): ?>

                        <div class="barangay-card">
                            <span>
                                <?= htmlspecialchars(
                                    $barangay['barangay'] ?? 'Not Specified',
                                    ENT_QUOTES,
                                    'UTF-8'
                                ) ?>
                            </span>

                            <strong>
                                <?= (int) ($barangay['total'] ?? 0) ?>
                            </strong>

                            <small>registered patients</small>
                        </div>

                    <?php endforeach; ?>

                <?php endif; ?>

            </div>

        </section>

        <section class="panel" id="audit">

            <div class="panel-header">
                <div>
                    <span class="section-kicker">SYSTEM MONITORING</span>
                    <h2>Recent Audit Activity</h2>
                    <p>Recent actions recorded by the GABAY system.</p>
                </div>
            </div>

            <div class="table-wrapper">

                <table>

                    <thead>
                    <tr>
                        <th>Date & Time</th>
                        <th>User</th>
                        <th>Role</th>
                        <th>Action</th>
                        <th>Record</th>
                        <th>Description</th>
                        <th>IP Address</th>
                    </tr>
                    </thead>

                    <tbody>

                    <?php if (empty($recentAuditLogs)): ?>

                        <tr>
                            <td colspan="7" class="table-empty">
                                No audit activity found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($recentAuditLogs as $log): ?>

                            <?php
                            $logUser = trim(
                                ($log['fname'] ?? '') . ' ' .
                                ($log['lname'] ?? '')
                            );
                            ?>

                            <tr>

                                <td>
                                    <?= htmlspecialchars(
                                        gabayDateTime($log['created_at'] ?? null),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $logUser !== ''
                                            ? $logUser
                                            : 'System',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        gabayRoleLabel(
                                            $log['role'] ?? '',
                                            $roleLabels
                                        ),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <strong>
                                        <?= htmlspecialchars(
                                            $log['action'] ?? '—',
                                            ENT_QUOTES,
                                            'UTF-8'
                                        ) ?>
                                    </strong>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        ($log['table_name'] ?? '—') .
                                        (!empty($log['record_id'])
                                            ? ' #' . $log['record_id']
                                            : ''),
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td class="text-wrap">
                                    <?= htmlspecialchars(
                                        $log['description'] ?? '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $log['ip_address'] ?? '—',
                                        ENT_QUOTES,
                                        'UTF-8'
                                    ) ?>
                                </td>

                            </tr>

                        <?php endforeach; ?>

                    <?php endif; ?>

                    </tbody>

                </table>

            </div>

        </section>

        <footer class="dashboard-footer">
            <span>
                GABAY Postnatal Care &amp; MCP Compliance Tracking System
            </span>

            <span>
                Administration
            </span>
        </footer>

    </main>

</div>

<script>
const openPhotoUpload = document.getElementById('openPhotoUpload');
const closePhotoUpload = document.getElementById('closePhotoUpload');
const photoPanel = document.getElementById('profilePhotoPanel');
const photoInput = document.getElementById('profilePhotoInput');
const photoPreview = document.getElementById('photoPreview');
const photoInitial = document.getElementById('photoInitial');
const photoFileName = document.getElementById('photoFileName');
const photoForm = document.getElementById('profilePhotoForm');

const MAX_FILE_SIZE = 5 * 1024 * 1024;

const ALLOWED_TYPES = [
    'image/jpeg',
    'image/png',
    'image/webp'
];

if (openPhotoUpload && photoPanel) {
    openPhotoUpload.addEventListener('click', () => {
        photoPanel.hidden = !photoPanel.hidden;
    });
}

if (closePhotoUpload && photoPanel) {
    closePhotoUpload.addEventListener('click', () => {
        photoPanel.hidden = true;
    });
}

if (
    photoInput &&
    photoPreview &&
    photoInitial &&
    photoFileName
) {
    photoInput.addEventListener('change', () => {
        const file = photoInput.files[0];

        if (!file) {
            photoFileName.textContent = 'No image selected';
            return;
        }

        if (!ALLOWED_TYPES.includes(file.type)) {
            photoInput.value = '';

            photoFileName.textContent =
                'Only JPG, PNG, and WebP images are allowed';

            photoPreview.removeAttribute('src');
            photoPreview.hidden = true;
            photoInitial.hidden = false;

            return;
        }

        if (file.size > MAX_FILE_SIZE) {
            photoInput.value = '';

            photoFileName.textContent =
                'Choose an image no larger than 5 MB';

            photoPreview.removeAttribute('src');
            photoPreview.hidden = true;
            photoInitial.hidden = false;

            return;
        }

        photoFileName.textContent = file.name;
        photoPreview.src = URL.createObjectURL(file);
        photoPreview.hidden = false;
        photoInitial.hidden = true;
    });
}

if (photoForm && photoInput && photoFileName) {
    photoForm.addEventListener('submit', event => {
        const file = photoInput.files[0];

        if (!file) {
            event.preventDefault();

            photoFileName.textContent =
                'Please choose an image first';

            return;
        }

        if (
            !ALLOWED_TYPES.includes(file.type) ||
            file.size > MAX_FILE_SIZE
        ) {
            event.preventDefault();

            photoFileName.textContent =
                'Choose a valid JPG, PNG, or WebP image up to 5 MB';
        }
    });
}

document.querySelectorAll('.sidebar-nav a[href^="#"]').forEach(link => {
    link.addEventListener('click', () => {
        document.querySelectorAll('.sidebar-nav .nav-link').forEach(item => {
            item.classList.remove('active');
        });

        link.classList.add('active');
    });
});

const workerSearch = document.getElementById('workerSearch');
const workerRoleFilter = document.getElementById('workerRoleFilter');
const workerStatusFilter = document.getElementById('workerStatusFilter');
const workerRows = Array.from(document.querySelectorAll('.worker-row'));
const workerNoResults = document.getElementById('workerNoResults');

function filterHealthcareWorkers() {
    if (!workerSearch || !workerRoleFilter || !workerStatusFilter) return;
    const search = workerSearch.value.trim().toLowerCase();
    const role = workerRoleFilter.value;
    const status = workerStatusFilter.value;
    let visible = 0;
    workerRows.forEach(row => {
        const show = (search === '' || (row.dataset.search || '').includes(search)) && (role === '' || row.dataset.role === role) && (status === '' || row.dataset.status === status);
        row.style.display = show ? '' : 'none';
        if (show) visible++;
    });
    if (workerNoResults) workerNoResults.style.display = visible === 0 && workerRows.length ? '' : 'none';
}

if (workerSearch) workerSearch.addEventListener('input', filterHealthcareWorkers);
if (workerRoleFilter) workerRoleFilter.addEventListener('change', filterHealthcareWorkers);
if (workerStatusFilter) workerStatusFilter.addEventListener('change', filterHealthcareWorkers);

</script>

</body>
</html>