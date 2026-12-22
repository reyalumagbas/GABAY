<?php

$doctor = $doctor ?? [];
$stats = $stats ?? [];
$todayAppointments = $todayAppointments ?? [];
$upcomingAppointments = $upcomingAppointments ?? [];
$recentConsultations = $recentConsultations ?? [];
$chartData = $chartData ?? [];

$doctorName = trim(
    ($doctor['fname'] ?? '') . ' ' .
    ($doctor['lname'] ?? '')
);

if ($doctorName === '') {
    $doctorName = $user['name'] ?? 'Doctor';
}

$initials = '';

if (!empty($doctor['fname'])) {
    $initials .= strtoupper(
        substr((string) $doctor['fname'], 0, 1)
    );
}

if (!empty($doctor['lname'])) {
    $initials .= strtoupper(
        substr((string) $doctor['lname'], 0, 1)
    );
}

if ($initials === '') {
    $initials = 'DR';
}

$profilePhoto = trim(
    (string) ($doctor['profile_photo'] ?? '')
);

$totalPatients =
    (int) ($stats['total_patients'] ?? 0);

$totalConsultations =
    (int) ($stats['total_consultations'] ?? 0);

$todayCount =
    (int) ($stats['today_appointments'] ?? 0);

$upcomingCount =
    (int) ($stats['upcoming_appointments'] ?? 0);

$followUpsNeeded =
    (int) ($stats['follow_ups_needed'] ?? 0);

$mcpCompliance =
    (float) ($stats['mcp_compliance'] ?? 0);

$maxChartValue = 1;

foreach ($chartData as $chartItem) {
    $value = (int) ($chartItem['value'] ?? 0);

    if ($value > $maxChartValue) {
        $maxChartValue = $value;
    }
}

function doctorStatusClass(string $status): string
{
    $status = strtolower(trim($status));

    return match ($status) {
        'scheduled' => 'scheduled',
        'confirmed' => 'confirmed',
        'completed' => 'completed',
        'cancelled' => 'cancelled',
        'missed' => 'missed',
        default => 'default'
    };
}

function doctorStatusLabel(string $status): string
{
    return ucwords(
        str_replace('_', ' ', trim($status))
    );
}

function doctorTime(?string $time): string
{
    if (!$time) {
        return '—';
    }

    $timestamp = strtotime($time);

    return $timestamp
        ? date('g:i A', $timestamp)
        : $time;
}

function doctorDate(?string $date): string
{
    if (!$date) {
        return '—';
    }

    $timestamp = strtotime($date);

    return $timestamp
        ? date('M d, Y', $timestamp)
        : $date;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >
    <title>Doctor Dashboard | GABAY</title>

    <link
    rel="stylesheet"
    href="/public/css/doctor.css?v=20261107-2"
>
</head>

<body>

<div class="doctor-layout">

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
                <span>Postnatal Care & MCP</span>
            </div>
        </div>

        <div class="doctor-sidebar-scroll">

            <p class="doctor-menu-label">
                CLINICAL WORKSPACE
            </p>

            <nav class="doctor-nav">

                <a
                    href="/doctor"
                    class="doctor-nav-link active"
                >
                    <span class="doctor-nav-icon">⌂</span>
                    <span>Dashboard</span>
                </a>

                <a
                    href="/doctor/patients"
                    class="doctor-nav-link"
                >
                    <span class="doctor-nav-icon">♙</span>
                    <span>My Patients</span>

                    <span class="doctor-nav-count">
                        <?= $totalPatients ?>
                    </span>
                </a>

                <a
                    href="/doctor/consultations"
                    class="doctor-nav-link"
                >
                    <span class="doctor-nav-icon">✚</span>
                    <span>Consultations</span>
                </a>

                <a
                    href="/doctor/appointments"
                    class="doctor-nav-link"
                >
                    <span class="doctor-nav-icon">▣</span>
                    <span>Appointments</span>

                    <?php if ($todayCount > 0): ?>
                        <span class="doctor-nav-count">
                            <?= $todayCount ?>
                        </span>
                    <?php endif; ?>
                </a>

                <a
                    href="/doctor/mcp"
                    class="doctor-nav-link"
                >
                    <span class="doctor-nav-icon">✓</span>
                    <span>MCP Tracker</span>
                </a>

                <a
                    href="/doctor/newborns"
                    class="doctor-nav-link"
                >
                    <span class="doctor-nav-icon">♡</span>
                    <span>Newborn Records</span>
                </a>

            </nav>

            <p class="doctor-menu-label">
                QUICK ACTIONS
            </p>

            <nav class="doctor-nav">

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
                            src="<?= htmlspecialchars($profilePhoto) ?>"
                            alt="Doctor"
                        >

                    <?php else: ?>

                        <?= htmlspecialchars($initials) ?>

                    <?php endif; ?>

                </div>

                <div class="doctor-user-info">
                    <strong>
                        <?= htmlspecialchars($doctorName) ?>
                    </strong>

                    <span>
                        Doctor
                    </span>
                </div>

            </div>

            <a
                href="/logout"
                class="doctor-logout"
            >
                <span>↪</span>
                <span>Log Out</span>
            </a>

        </div>

    </aside>

    <main class="doctor-main">

        <header class="doctor-topbar">

            <div>

                <p class="doctor-eyebrow">
                    DOCTOR PORTAL
                </p>

                <h1>
                    Clinical Dashboard
                </h1>

                <p class="doctor-subtitle">
                    Monitor postpartum patients, consultations,
                    follow-ups and MCP progress.
                </p>

            </div>

            <div class="doctor-top-profile">

                <div class="doctor-top-avatar">

                    <?php if ($profilePhoto !== ''): ?>

                        <img
                            src="<?= htmlspecialchars($profilePhoto) ?>"
                            alt="Doctor"
                        >

                    <?php else: ?>

                        <?= htmlspecialchars($initials) ?>

                    <?php endif; ?>

                </div>

                <div>
                    <strong>
                        <?= htmlspecialchars($doctorName) ?>
                    </strong>

                    <span>
                        <?= htmlspecialchars(
                            $doctor['area'] ?? 'Healthcare Provider'
                        ) ?>
                    </span>
                </div>

            </div>

        </header>

        <section class="doctor-welcome">

            <div>

                <span class="doctor-welcome-label">
                    WELCOME BACK
                </span>

                <h2>
                    Good day,
                    Dr.
                    <?= htmlspecialchars(
                        $doctor['lname'] ?? $doctorName
                    ) ?>
                </h2>

                <p>
                    Review today's clinical schedule and
                    keep your postpartum patients'
                    follow-up care on track.
                </p>

            </div>

            <div class="doctor-welcome-actions">

                <a
                    href="/doctor/consultations?new=1"
                    class="doctor-primary-action"
                >
                    New Consultation
                </a>

                <a
                    href="/doctor/patients"
                    class="doctor-secondary-action"
                >
                    View Patients
                </a>

            </div>

        </section>

        <section class="doctor-stats">

            <article class="doctor-stat-card">

                <div class="doctor-stat-heading">
                    <span>My Patients</span>
                    <div class="doctor-stat-icon">
                        ♙
                    </div>
                </div>

                <strong>
                    <?= number_format($totalPatients) ?>
                </strong>

                <small>
                    Patients under your clinical records
                </small>

            </article>

            <article class="doctor-stat-card">

                <div class="doctor-stat-heading">
                    <span>Today's Appointments</span>
                    <div class="doctor-stat-icon">
                        ▣
                    </div>
                </div>

                <strong>
                    <?= number_format($todayCount) ?>
                </strong>

                <small>
                    Scheduled and confirmed today
                </small>

            </article>

            <article class="doctor-stat-card">

                <div class="doctor-stat-heading">
                    <span>Consultations</span>
                    <div class="doctor-stat-icon">
                        ✚
                    </div>
                </div>

                <strong>
                    <?= number_format($totalConsultations) ?>
                </strong>

                <small>
                    Total consultations recorded
                </small>

            </article>

            <article class="doctor-stat-card">

                <div class="doctor-stat-heading">
                    <span>MCP Compliance</span>
                    <div class="doctor-stat-icon">
                        ✓
                    </div>
                </div>

                <strong>
                    <?= number_format($mcpCompliance, 1) ?>%
                </strong>

                <small>
                    Patients with required follow-up visits
                </small>

            </article>

        </section>

        <section class="doctor-alert-grid">

            <a
                href="/doctor/appointments"
                class="doctor-mini-card"
            >
                <div class="doctor-mini-icon upcoming">
                    ▣
                </div>

                <div>
                    <strong>
                        <?= number_format($upcomingCount) ?>
                    </strong>

                    <span>
                        Upcoming Appointments
                    </span>
                </div>
            </a>

            <a
                href="/doctor/appointments"
                class="doctor-mini-card"
            >
                <div class="doctor-mini-icon followup">
                    !
                </div>

                <div>
                    <strong>
                        <?= number_format($followUpsNeeded) ?>
                    </strong>

                    <span>
                        Follow-ups Need Attention
                    </span>
                </div>
            </a>

        </section>

        <div class="doctor-dashboard-grid">

            <div>

                <section class="doctor-panel">

                    <div class="doctor-panel-header">

                        <div>
                            <p class="doctor-section-label">
                                TODAY
                            </p>

                            <h2>
                                Today's Appointments
                            </h2>

                            <p>
                                Your scheduled patient visits
                                for today.
                            </p>
                        </div>

                        <a
                            href="/doctor/appointments"
                            class="doctor-panel-link"
                        >
                            View All
                        </a>

                    </div>

                    <?php if (!$todayAppointments): ?>

                        <div class="doctor-empty">

                            <div class="doctor-empty-icon">
                                ✓
                            </div>

                            <h3>
                                No appointments today
                            </h3>

                            <p>
                                There are currently no appointments
                                assigned to you for today.
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="doctor-table-wrapper">

                            <table class="doctor-table">

                                <thead>
                                <tr>
                                    <th>Patient</th>
                                    <th>Time</th>
                                    <th>Visit Type</th>
                                    <th>Status</th>
                                    <th></th>
                                </tr>
                                </thead>

                                <tbody>

                                <?php foreach (
                                    $todayAppointments as $appointment
                                ): ?>

                                    <tr>

                                        <td>

                                            <div class="doctor-patient-cell">

                                                <div class="doctor-patient-avatar">
                                                    <?= htmlspecialchars(
                                                        strtoupper(
                                                            substr(
                                                                (string) (
                                                                    $appointment['fname']
                                                                    ?? 'P'
                                                                ),
                                                                0,
                                                                1
                                                            )
                                                        )
                                                    ) ?>
                                                </div>

                                                <div>

                                                    <strong>
                                                        <?= htmlspecialchars(
                                                            $appointment['full_name']
                                                            ?? 'Patient'
                                                        ) ?>
                                                    </strong>

                                                    <span>
                                                        <?= htmlspecialchars(
                                                            $appointment['patient_id']
                                                            ?? ''
                                                        ) ?>
                                                    </span>

                                                </div>

                                            </div>

                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                doctorTime(
                                                    $appointment[
                                                        'appointment_time'
                                                    ] ?? null
                                                )
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= htmlspecialchars(
                                                $appointment[
                                                    'reason'
                                                ]
                                                ?: (
                                                    $appointment[
                                                        'appointment_type_label'
                                                    ]
                                                    ?? 'Appointment'
                                                )
                                            ) ?>
                                        </td>

                                        <td>

                                            <span
                                                class="doctor-status <?= htmlspecialchars(
                                                    doctorStatusClass(
                                                        (string) (
                                                            $appointment['status']
                                                            ?? ''
                                                        )
                                                    )
                                                ) ?>"
                                            >
                                                <?= htmlspecialchars(
                                                    doctorStatusLabel(
                                                        (string) (
                                                            $appointment['status']
                                                            ?? ''
                                                        )
                                                    )
                                                ) ?>
                                            </span>

                                        </td>

                                        <td>

                                            <a
                                                href="/doctor/patient?patient_id=<?= rawurlencode(
                                                    (string) (
                                                        $appointment['patient_id']
                                                        ?? ''
                                                    )
                                                ) ?>"
                                                class="doctor-view-btn"
                                            >
                                                Open
                                            </a>

                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                                </tbody>

                            </table>

                        </div>

                    <?php endif; ?>

                </section>

                <section class="doctor-panel">

                    <div class="doctor-panel-header">

                        <div>

                            <p class="doctor-section-label">
                                CLINICAL ACTIVITY
                            </p>

                            <h2>
                                Recent Consultations
                            </h2>

                            <p>
                                Your latest recorded postpartum
                                consultations.
                            </p>

                        </div>

                        <a
                            href="/doctor/consultations"
                            class="doctor-panel-link"
                        >
                            View All
                        </a>

                    </div>

                    <?php if (!$recentConsultations): ?>

                        <div class="doctor-empty">

                            <div class="doctor-empty-icon">
                                ✚
                            </div>

                            <h3>
                                No consultations yet
                            </h3>

                            <p>
                                Your recorded consultations will
                                appear here.
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="doctor-consultation-list">

                            <?php foreach (
                                $recentConsultations as $consultation
                            ): ?>

                                <article class="doctor-consultation-item">

                                    <div class="doctor-consultation-avatar">
                                        <?= htmlspecialchars(
                                            strtoupper(
                                                substr(
                                                    (string) (
                                                        $consultation['fname']
                                                        ?? 'P'
                                                    ),
                                                    0,
                                                    1
                                                )
                                            )
                                        ) ?>
                                    </div>

                                    <div class="doctor-consultation-content">

                                        <div class="doctor-consultation-top">

                                            <div>

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $consultation[
                                                            'full_name'
                                                        ] ?? 'Patient'
                                                    ) ?>
                                                </strong>

                                                <span>
                                                    <?= htmlspecialchars(
                                                        $consultation[
                                                            'patient_id'
                                                        ] ?? ''
                                                    ) ?>
                                                </span>

                                            </div>

                                            <time>
                                                <?= htmlspecialchars(
                                                    doctorDate(
                                                        $consultation[
                                                            'visit_date'
                                                        ] ?? null
                                                    )
                                                ) ?>
                                            </time>

                                        </div>

                                        <p class="doctor-consultation-type">
                                            <?= htmlspecialchars(
                                                $consultation[
                                                    'visit_type_label'
                                                ] ?? 'Postnatal Consultation'
                                            ) ?>
                                        </p>

                                        <?php
                                        $finding = trim(
                                            (string) (
                                                $consultation['assessment']
                                                ?: (
                                                    $consultation['notes']
                                                    ?? ''
                                                )
                                            )
                                        );
                                        ?>

                                        <?php if ($finding !== ''): ?>

                                            <p class="doctor-consultation-note">
                                                <?= htmlspecialchars(
                                                    $finding
                                                ) ?>
                                            </p>

                                        <?php endif; ?>

                                    </div>

                                </article>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </section>

            </div>

            <div>

                <section class="doctor-panel">

                    <div class="doctor-panel-header">

                        <div>

                            <p class="doctor-section-label">
                                MCP
                            </p>

                            <h2>
                                Compliance Progress
                            </h2>

                            <p>
                                Follow-up completion across
                                your patients.
                            </p>

                        </div>

                    </div>

                    <div class="doctor-compliance">

                        <div
                            class="doctor-compliance-ring"
                            style="--progress: <?= max(
                                0,
                                min(100, $mcpCompliance)
                            ) ?>;"
                        >

                            <div class="doctor-compliance-center">

                                <strong>
                                    <?= number_format(
                                        $mcpCompliance,
                                        1
                                    ) ?>%
                                </strong>

                                <span>
                                    Compliant
                                </span>

                            </div>

                        </div>

                        <a
                            href="/doctor/mcp"
                            class="doctor-wide-button"
                        >
                            Open MCP Tracker
                        </a>

                    </div>

                </section>

                <section class="doctor-panel">

                    <div class="doctor-panel-header">

                        <div>

                            <p class="doctor-section-label">
                                NEXT
                            </p>

                            <h2>
                                Upcoming Visits
                            </h2>

                            <p>
                                Your next scheduled appointments.
                            </p>

                        </div>

                    </div>

                    <?php if (!$upcomingAppointments): ?>

                        <div class="doctor-empty compact">

                            <div class="doctor-empty-icon">
                                ▣
                            </div>

                            <h3>
                                No upcoming visits
                            </h3>

                            <p>
                                Future appointments will
                                appear here.
                            </p>

                        </div>

                    <?php else: ?>

                        <div class="doctor-upcoming-list">

                            <?php foreach (
                                $upcomingAppointments as $appointment
                            ): ?>

                                <a
                                    href="/doctor/patient?patient_id=<?= rawurlencode(
                                        (string) (
                                            $appointment['patient_id']
                                            ?? ''
                                        )
                                    ) ?>"
                                    class="doctor-upcoming-item"
                                >

                                    <div class="doctor-upcoming-date">

                                        <strong>
                                            <?= htmlspecialchars(
                                                date(
                                                    'd',
                                                    strtotime(
                                                        $appointment[
                                                            'appointment_date'
                                                        ]
                                                    )
                                                )
                                            ) ?>
                                        </strong>

                                        <span>
                                            <?= htmlspecialchars(
                                                strtoupper(
                                                    date(
                                                        'M',
                                                        strtotime(
                                                            $appointment[
                                                                'appointment_date'
                                                            ]
                                                        )
                                                    )
                                                )
                                            ) ?>
                                        </span>

                                    </div>

                                    <div class="doctor-upcoming-info">

                                        <strong>
                                            <?= htmlspecialchars(
                                                $appointment['full_name']
                                                ?? 'Patient'
                                            ) ?>
                                        </strong>

                                        <span>
                                            <?= htmlspecialchars(
                                                doctorTime(
                                                    $appointment[
                                                        'appointment_time'
                                                    ] ?? null
                                                )
                                            ) ?>
                                            ·
                                            <?= htmlspecialchars(
                                                $appointment[
                                                    'reason'
                                                ]
                                                ?: (
                                                    $appointment[
                                                        'appointment_type_label'
                                                    ]
                                                    ?? 'Visit'
                                                )
                                            ) ?>
                                        </span>

                                    </div>

                                    <span class="doctor-arrow">
                                        ›
                                    </span>

                                </a>

                            <?php endforeach; ?>

                        </div>

                    <?php endif; ?>

                </section>

                <section class="doctor-panel">

                    <div class="doctor-panel-header">

                        <div>

                            <p class="doctor-section-label">
                                6-MONTH TREND
                            </p>

                            <h2>
                                Consultations
                            </h2>

                        </div>

                    </div>

                    <div class="doctor-chart">

                        <?php foreach ($chartData as $item): ?>

                            <?php
                            $value =
                                (int) ($item['value'] ?? 0);

                            $height =
                                $maxChartValue > 0
                                    ? max(
                                        8,
                                        ($value / $maxChartValue) * 100
                                    )
                                    : 8;
                            ?>

                            <div class="doctor-chart-column">

                                <div class="doctor-chart-value">
                                    <?= $value ?>
                                </div>

                                <div class="doctor-chart-track">

                                    <div
                                        class="doctor-chart-bar"
                                        style="height: <?= $height ?>%;"
                                    ></div>

                                </div>

                                <span>
                                    <?= htmlspecialchars(
                                        $item['month'] ?? ''
                                    ) ?>
                                </span>

                            </div>

                        <?php endforeach; ?>

                    </div>

                </section>

            </div>

        </div>

        <footer class="doctor-footer">

            <span>
                GABAY Postnatal Care & MCP
            </span>

            <span>
                Doctor Clinical Portal
            </span>

        </footer>

    </main>

</div>

</body>
</html>