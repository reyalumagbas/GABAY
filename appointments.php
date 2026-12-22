<?php

$doctor = $doctor ?? [];
$patients = $patients ?? [];
$appointments = $appointments ?? [];
$pendingRequests = $pendingRequests ?? [];
$appointmentCsrfToken = $appointmentCsrfToken ?? '';
$requestConfirmed = $requestConfirmed ?? false;
$requestError = $requestError ?? '';
$statusUpdated = $statusUpdated ?? '';
$statusError = $statusError ?? '';
$rescheduled = $rescheduled ?? false;
$rescheduleError = $rescheduleError ?? '';
$todayAppointments = $todayAppointments ?? [];
$upcomingAppointments = $upcomingAppointments ?? [];
$errors = $errors ?? [];
$old = $old ?? [];
$saved = $saved ?? false;
$showNew = $showNew ?? false;
$calYear = (int) ($calYear ?? date('Y'));
$calMonth = (int) ($calMonth ?? date('n'));

function appointmentE($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

function appointmentFullName(array $row): string
{
    if (!empty($row['full_name'])) {
        return trim((string) $row['full_name']);
    }

    $parts = [];

    if (!empty($row['lname'])) {
        $parts[] = $row['lname'] . ',';
    }

    if (!empty($row['fname'])) {
        $parts[] = $row['fname'];
    }

    if (!empty($row['mname'])) {
        $parts[] = $row['mname'];
    }

    return trim(implode(' ', $parts));
}

function appointmentInitials(array $row): string
{
    $first = trim((string) ($row['fname'] ?? ''));
    $last = trim((string) ($row['lname'] ?? ''));

    $initials = '';

    if ($first !== '') {
        $initials .= strtoupper(
            substr($first, 0, 1)
        );
    }

    if ($last !== '') {
        $initials .= strtoupper(
            substr($last, 0, 1)
        );
    }

    return $initials !== '' ? $initials : 'PT';
}

function appointmentType(array $row): string
{
    $reason = trim(
        (string) ($row['reason'] ?? '')
    );

    if ($reason !== '') {
        return $reason;
    }

    $label = trim(
        (string) (
            $row['appointment_type_label']
            ?? ''
        )
    );

    if ($label !== '') {
        return $label;
    }

    return match (
        (string) ($row['appointment_type'] ?? '')
    ) {
        'postnatal_visit' => 'Postnatal Visit',
        'follow_up' => 'Follow-up',
        'consultation' => 'Consultation',
        default => 'Other'
    };
}

function appointmentStatusLabel(string $status): string
{
    return match (strtolower(trim($status))) {
        'scheduled' => 'Scheduled',
        'confirmed' => 'Confirmed',
        'completed' => 'Completed',
        'cancelled' => 'Cancelled',
        'missed' => 'Missed',
        'rescheduled' => 'Rescheduled',
        default => ucfirst(trim($status))
    };
}

function appointmentStatusClass(string $status): string
{
    return match (strtolower(trim($status))) {
        'scheduled' => 'scheduled',
        'confirmed' => 'confirmed',
        'completed' => 'completed',
        'cancelled' => 'cancelled',
        'missed' => 'missed',
        'rescheduled' => 'neutral',
        default => 'neutral'
    };
}

$doctorName = trim(
    (string) ($doctor['fname'] ?? '') .
    ' ' .
    (string) ($doctor['lname'] ?? '')
);

if ($doctorName === '') {
    $doctorName = 'Doctor';
}

$doctorArea = trim(
    (string) ($doctor['area'] ?? '')
);

if ($doctorArea === '') {
    $doctorArea = 'GABAY Healthcare';
}

$doctorInitials = '';

if (!empty($doctor['fname'])) {
    $doctorInitials .= strtoupper(
        substr((string) $doctor['fname'], 0, 1)
    );
}

if (!empty($doctor['lname'])) {
    $doctorInitials .= strtoupper(
        substr((string) $doctor['lname'], 0, 1)
    );
}

if ($doctorInitials === '') {
    $doctorInitials = 'DR';
}

$monthTimestamp = mktime(
    0,
    0,
    0,
    $calMonth,
    1,
    $calYear
);

$monthLabel = date(
    'F Y',
    $monthTimestamp
);

$previousTimestamp = strtotime(
    '-1 month',
    $monthTimestamp
);

$nextTimestamp = strtotime(
    '+1 month',
    $monthTimestamp
);

$previousUrl =
    '/doctor/appointments?y=' .
    date('Y', $previousTimestamp) .
    '&m=' .
    date('n', $previousTimestamp);

$nextUrl =
    '/doctor/appointments?y=' .
    date('Y', $nextTimestamp) .
    '&m=' .
    date('n', $nextTimestamp);

$confirmedCount = 0;
$completedCount = 0;

foreach ($appointments as $appointment) {
    $status = strtolower(
        trim(
            (string) ($appointment['status'] ?? '')
        )
    );

    if ($status === 'confirmed') {
        $confirmedCount++;
    }

    if ($status === 'completed') {
        $completedCount++;
    }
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
    <title>Appointments | GABAY</title>
<link rel="stylesheet" href="/public/css/doctor.css?v=20261107-2">
<link rel="stylesheet" href="/public/css/doctor-appointments.css">
</head>
<body>

<div class="doctor-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="doctor-main">

        <section class="appointments-page-heading">

            <div>
                <p class="doctor-eyebrow">
                    SCHEDULE MANAGEMENT
                </p>

                <h1>Appointments</h1>

                <p>
                    Schedule and manage your patients'
                    postnatal appointments.
                </p>
            </div>

            <a
                href="/doctor/appointments?new=1&y=<?= $calYear ?>&m=<?= $calMonth ?>"
                class="appointments-primary-button"
            >
                + New Appointment
            </a>

        </section>

        <?php if ($saved): ?>

            <div class="appointments-alert success">
                Appointment saved successfully.
            </div>

        <?php endif; ?>

        <?php if ($errors): ?>

            <div class="appointments-alert error">

                <strong>
                    Please correct the following:
                </strong>

                <ul>
                    <?php foreach ($errors as $error): ?>
                        <li>
                            <?= appointmentE($error) ?>
                        </li>
                    <?php endforeach; ?>
                </ul>

            </div>

        <?php endif; ?>

        <?php if ($requestConfirmed): ?>
            <div class="appointments-alert success">Appointment confirmed and assigned to you.</div>
        <?php endif; ?>
        <?php if ($requestError !== ''): ?>
            <div class="appointments-alert error">
                <?= appointmentE(match ($requestError) {
                    'invalid' => 'Invalid appointment request.',
                    'unavailable' => 'This appointment has already been handled or is unavailable.',
                    default => 'Unable to confirm this appointment. Please try again.'
                }) ?>
            </div>
        <?php endif; ?>
        <?php if ($statusUpdated !== ''): ?>
            <div class="appointments-alert success">
                <?= $statusUpdated === 'completed' ? 'Appointment marked as done.' : 'Appointment marked as missed.' ?>
            </div>
        <?php endif; ?>
        <?php if ($statusError !== ''): ?>
            <div class="appointments-alert error">Unable to update that appointment. Please refresh and try again.</div>
        <?php endif; ?>
        <?php if ($rescheduled): ?>
            <div class="appointments-alert success">Appointment rescheduled. The original appointment remains in the history.</div>
        <?php endif; ?>
        <?php if ($rescheduleError !== ''): ?>
            <div class="appointments-alert error">Unable to reschedule that appointment. It may already have been handled. Please refresh and try again.</div>
        <?php endif; ?>

        <section class="appointments-card">
            <div class="appointments-card-header">
                <div>
                    <span class="appointments-card-label">MOTHER APPOINTMENT REQUESTS</span>
                    <h2>Pending Appointment Requests</h2>
                    <p>Requests submitted through the GABAY mobile app.</p>
                </div>
                <span class="appointments-count"><?= count($pendingRequests) ?></span>
            </div>
            <?php if ($pendingRequests): ?>
                <div class="appointments-table-wrap">
                    <table class="appointments-table">
                        <thead><tr><th>Patient</th><th>Patient ID</th><th>Date &amp; Time</th><th>MCP Service</th><th>Status</th><th>Action</th></tr></thead>
                        <tbody>
                        <?php foreach ($pendingRequests as $request): ?>
                            <tr>
                                <td><div class="appointments-patient-cell"><div class="appointments-patient-avatar"><?= appointmentE(appointmentInitials($request)) ?></div><div><strong><?= appointmentE(appointmentFullName($request)) ?></strong><span><?= appointmentE($request['barangay'] ?? '') ?></span></div></div></td>
                                <td><span class="appointments-patient-id"><?= appointmentE($request['patient_id'] ?? '') ?></span></td>
                                <td><strong class="appointments-date"><?= appointmentE(date('M d, Y', strtotime($request['appointment_date']))) ?></strong><span class="appointments-time"><?= appointmentE(date('h:i A', strtotime($request['appointment_time']))) ?></span></td>
                                <td><span class="appointments-type"><?= appointmentE($request['reason'] ?: ucwords(str_replace('_', ' ', (string) ($request['service_code'] ?? '')))) ?></span></td>
                                <td><span class="appointments-status neutral">Requested</span></td>
                                <td>
                                    <form method="POST" action="/doctor/appointments">
                                        <input type="hidden" name="action" value="confirm_request">
                                        <input type="hidden" name="appointment_id" value="<?= (int) $request['appointment_id'] ?>">
                                        <input type="hidden" name="csrf_token" value="<?= appointmentE($appointmentCsrfToken) ?>">
                                        <button type="submit" class="appointments-save-button">Confirm</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="appointments-empty"><h3>No pending appointment requests</h3><p>New mobile requests will appear here after you refresh this page.</p></div>
            <?php endif; ?>
        </section>

        <section class="appointments-summary-grid">

            <article class="appointments-summary-card">

                <div class="appointments-summary-icon">
                    ▣
                </div>

                <div>
                    <span>THIS MONTH</span>

                    <strong>
                        <?= count($appointments) ?>
                    </strong>

                    <small>
                        <?= appointmentE($monthLabel) ?>
                    </small>
                </div>

            </article>

            <article class="appointments-summary-card">

                <div class="appointments-summary-icon">
                    ◷
                </div>

                <div>
                    <span>TODAY</span>

                    <strong>
                        <?= count($todayAppointments) ?>
                    </strong>

                    <small>
                        <?= date('M d, Y') ?>
                    </small>
                </div>

            </article>

            <article class="appointments-summary-card">

                <div class="appointments-summary-icon">
                    ✓
                </div>

                <div>
                    <span>CONFIRMED</span>

                    <strong>
                        <?= $confirmedCount ?>
                    </strong>

                    <small>
                        This month
                    </small>
                </div>

            </article>

            <article class="appointments-summary-card">

                <div class="appointments-summary-icon">
                    ✔
                </div>

                <div>
                    <span>COMPLETED</span>

                    <strong>
                        <?= $completedCount ?>
                    </strong>

                    <small>
                        This month
                    </small>
                </div>

            </article>

        </section>

        <?php if ($showNew): ?>

            <section class="appointments-card">

                <div class="appointments-card-header">

                    <div>
                        <span class="appointments-card-label">
                            NEW APPOINTMENT
                        </span>

                        <h2>
                            Schedule Patient Visit
                        </h2>

                        <p>
                            Select a patient and enter the
                            appointment information.
                        </p>
                    </div>

                    <a
                        href="/doctor/appointments?y=<?= $calYear ?>&m=<?= $calMonth ?>"
                        class="appointments-close-button"
                    >
                        Close
                    </a>

                </div>

                <form
                    method="POST"
                    action="/doctor/appointments?y=<?= $calYear ?>&m=<?= $calMonth ?>"
                    class="appointments-form"
                >
                    <input type="hidden" name="csrf_token" value="<?= appointmentE($appointmentCsrfToken) ?>">

                    <div class="appointments-form-grid">

                        <div class="appointments-field full">

                            <label for="patientSearch">
                                Find Patient
                            </label>

                            <input
                                type="text"
                                id="patientSearch"
                                placeholder="Search by name, Patient ID or barangay"
                                autocomplete="off"
                            >

                        </div>

                        <div class="appointments-field full">

                            <label for="mother_id">
                                Patient
                            </label>

                            <select
                                name="mother_id"
                                id="mother_id"
                                required
                            >

                                <option value="">
                                    Select patient
                                </option>

                                <?php foreach ($patients as $patient): ?>

                                    <?php
                                    $motherId = (string) (
                                        $patient['mother_id'] ?? ''
                                    );

                                    $patientName =
                                        appointmentFullName(
                                            $patient
                                        );

                                    $patientId = trim(
                                        (string) (
                                            $patient['patient_id']
                                            ?? ''
                                        )
                                    );

                                    $barangay = trim(
                                        (string) (
                                            $patient['barangay']
                                            ?? ''
                                        )
                                    );

                                    $searchText = strtolower(
                                        trim(
                                            $patientName .
                                            ' ' .
                                            $patientId .
                                            ' ' .
                                            $barangay
                                        )
                                    );
                                    ?>

                                    <option
                                        value="<?= appointmentE($motherId) ?>"
                                        data-search="<?= appointmentE($searchText) ?>"
                                        <?= (string) ($old['mother_id'] ?? '') === $motherId ? 'selected' : '' ?>
                                    >
                                        <?= appointmentE($patientName) ?>

                                        <?php if ($patientId !== ''): ?>
                                            — <?= appointmentE($patientId) ?>
                                        <?php endif; ?>

                                        <?php if ($barangay !== ''): ?>
                                            — <?= appointmentE($barangay) ?>
                                        <?php endif; ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="appointments-field">
                            <label for="appointment_source">Appointment Source</label>
                            <select name="appointment_source" id="appointment_source" required>
                                <option value="scheduled" <?= ($old['appointment_source'] ?? 'scheduled') === 'scheduled' ? 'selected' : '' ?>>Scheduled Appointment</option>
                                <option value="walk_in" <?= ($old['appointment_source'] ?? '') === 'walk_in' ? 'selected' : '' ?>>Walk-in Patient</option>
                            </select>
                        </div>

                        <div class="appointments-field">

                            <label for="appointment_date">
                                Appointment Date &amp; Time
                            </label>

                            <input
                                type="datetime-local"
                                name="appointment_date"
                                id="appointment_date"
                                value="<?= appointmentE(
                                    $old['appointment_date']
                                    ?? ''
                                ) ?>"
                                required
                            >

                        </div>

                        <div class="appointments-field">

                            <label for="visit_type">
                                Appointment Type
                            </label>

                            <select
                                name="visit_type"
                                id="visit_type"
                                required
                            >

                                <?php
                                $types = [
                                    '72-Hour Check',
                                    '7-Day Follow-up',
                                    '6-Week Milestone',
                                    'Home Visit',
                                    'Follow-up',
                                    'Consultation',
                                    'Postnatal Visit',
                                    'Other'
                                ];
                                ?>

                                <?php foreach ($types as $type): ?>

                                    <option
                                        value="<?= appointmentE($type) ?>"
                                        <?= (string) ($old['visit_type'] ?? '') === $type ? 'selected' : '' ?>
                                    >
                                        <?= appointmentE($type) ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                        <div class="appointments-field">
                            <label for="status">Initial Status</label>
                            <select name="status" id="status" required>
                                <option value="scheduled" <?= ($old['status'] ?? 'scheduled') === 'scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                <option value="confirmed" <?= ($old['status'] ?? '') === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                            </select>
                            <small class="appointments-help-text">Walk-in patients are automatically recorded as confirmed.</small>
                        </div>

                        <div class="appointments-field full">

                            <label for="notes">
                                Notes
                            </label>

                            <textarea
                                name="notes"
                                id="notes"
                                rows="5"
                                placeholder="Enter instructions, reminders or other appointment notes"
                            ><?= appointmentE(
                                $old['notes'] ?? ''
                            ) ?></textarea>

                        </div>

                    </div>

                    <div class="appointments-form-actions">

                        <a
                            href="/doctor/appointments?y=<?= $calYear ?>&m=<?= $calMonth ?>"
                            class="appointments-secondary-button"
                        >
                            Cancel
                        </a>

                        <button
                            type="submit"
                            class="appointments-save-button"
                        >
                            Save Appointment
                        </button>

                    </div>

                </form>

            </section>

        <?php endif; ?>

        <section class="appointments-card">

            <div class="appointments-card-header">

                <div>
                    <span class="appointments-card-label">
                        TODAY
                    </span>

                    <h2>
                        Today's Appointments
                    </h2>

                    <p>
                        <?= date('l, F d, Y') ?>
                    </p>
                </div>

                <span class="appointments-count">
                    <?= count($todayAppointments) ?>
                </span>

            </div>

            <?php if ($todayAppointments): ?>

                <div class="appointments-today-list">

                    <?php foreach ($todayAppointments as $appointment): ?>

                        <?php
                        $patientName =
                            appointmentFullName(
                                $appointment
                            );

                        $patientId = trim(
                            (string) (
                                $appointment['patient_id']
                                ?? ''
                            )
                        );

                        $status = strtolower(
                            trim(
                                (string) (
                                    $appointment['status']
                                    ?? ''
                                )
                            )
                        );
                        ?>

                        <article class="appointments-today-item">

                            <div class="appointments-time-box">

                                <strong>
                                    <?= !empty($appointment['appointment_time'])
                                        ? date(
                                            'h:i',
                                            strtotime(
                                                $appointment['appointment_time']
                                            )
                                        )
                                        : '--:--' ?>
                                </strong>

                                <span>
                                    <?= !empty($appointment['appointment_time'])
                                        ? date(
                                            'A',
                                            strtotime(
                                                $appointment['appointment_time']
                                            )
                                        )
                                        : '' ?>
                                </span>

                            </div>

                            <div class="appointments-patient-avatar">
                                <?= appointmentE(
                                    appointmentInitials(
                                        $appointment
                                    )
                                ) ?>
                            </div>

                            <div class="appointments-today-info">

                                <strong>
                                    <?= appointmentE($patientName) ?>
                                </strong>

                                <span>
                                    <?= appointmentE($patientId) ?>

                                    <?php if (!empty($appointment['barangay'])): ?>
                                        ·
                                        <?= appointmentE(
                                            $appointment['barangay']
                                        ) ?>
                                    <?php endif; ?>
                                </span>

                            </div>

                            <div class="appointments-today-type">
                                <?= appointmentE(
                                    appointmentType(
                                        $appointment
                                    )
                                ) ?>
                            </div>

                            <span
                                class="appointments-status <?= appointmentE(
                                    appointmentStatusClass(
                                        $status
                                    )
                                ) ?>"
                            >
                                <?= appointmentE(
                                    appointmentStatusLabel(
                                        $status
                                    )
                                ) ?>
                            </span>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="appointments-empty">

                    <div class="appointments-empty-icon">
                        ▣
                    </div>

                    <h3>
                        No appointments today
                    </h3>

                    <p>
                        There are no appointments assigned
                        to you for today.
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <section class="appointments-card">

            <div class="appointments-month-header">

                <div>
                    <span class="appointments-card-label">
                        MONTHLY SCHEDULE
                    </span>

                    <h2>
                        <?= appointmentE($monthLabel) ?>
                    </h2>

                    <p>
                        Review appointments assigned to your
                        account.
                    </p>
                </div>

                <div class="appointments-month-controls">

                    <a
                        href="<?= appointmentE($previousUrl) ?>"
                        class="appointments-month-button"
                    >
                        ‹
                    </a>

                    <a
                        href="/doctor/appointments"
                        class="appointments-today-button"
                    >
                        Today
                    </a>

                    <a
                        href="<?= appointmentE($nextUrl) ?>"
                        class="appointments-month-button"
                    >
                        ›
                    </a>

                </div>

            </div>

            <div class="appointments-search-wrap">

                <div class="appointments-search">

                    <span>⌕</span>

                    <input
                        type="text"
                        id="appointmentSearch"
                        placeholder="Search patient, ID, type or status"
                        autocomplete="off"
                    >

                </div>

            </div>

            <?php if ($appointments): ?>

                <div class="appointments-table-wrap">

                    <table class="appointments-table">

                        <thead>
                            <tr>
                                <th>Patient</th>
                                <th>Patient ID</th>
                                <th>Date &amp; Time</th>
                                <th>Type</th>
                                <th>Status</th>
                                <th>Notes</th>
                                <th>Action</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($appointments as $appointment): ?>

                                <?php
                                $patientName =
                                    appointmentFullName(
                                        $appointment
                                    );

                                $patientId = trim(
                                    (string) (
                                        $appointment['patient_id']
                                        ?? ''
                                    )
                                );

                                $status = strtolower(
                                    trim(
                                        (string) (
                                            $appointment['status']
                                            ?? ''
                                        )
                                    )
                                );

                                $type =
                                    appointmentType(
                                        $appointment
                                    );

                                $notes = trim(
                                    (string) (
                                        $appointment['notes']
                                        ?? ''
                                    )
                                );

                                $searchText = strtolower(
                                    trim(
                                        $patientName .
                                        ' ' .
                                        $patientId .
                                        ' ' .
                                        $type .
                                        ' ' .
                                        $status .
                                        ' ' .
                                        $notes
                                    )
                                );
                                ?>

                                <tr
                                    class="appointment-row"
                                    data-search="<?= appointmentE($searchText) ?>"
                                >

                                    <td>

                                        <div class="appointments-patient-cell">

                                            <div class="appointments-patient-avatar">
                                                <?= appointmentE(
                                                    appointmentInitials(
                                                        $appointment
                                                    )
                                                ) ?>
                                            </div>

                                            <div>
                                                <strong>
                                                    <?= appointmentE(
                                                        $patientName
                                                    ) ?>
                                                </strong>

                                                <span>
                                                    <?= appointmentE(
                                                        $appointment['barangay']
                                                        ?? 'Barangay not provided'
                                                    ) ?>
                                                </span>
                                            </div>

                                        </div>

                                    </td>

                                    <td>
                                        <span class="appointments-patient-id">
                                            <?= appointmentE($patientId) ?>
                                        </span>
                                    </td>

                                    <td>

                                        <strong class="appointments-date">
                                            <?= !empty($appointment['appointment_date'])
                                                ? date(
                                                    'M d, Y',
                                                    strtotime(
                                                        $appointment['appointment_date']
                                                    )
                                                )
                                                : '—' ?>
                                        </strong>

                                        <span class="appointments-time">
                                            <?= !empty($appointment['appointment_time'])
                                                ? date(
                                                    'h:i A',
                                                    strtotime(
                                                        $appointment['appointment_time']
                                                    )
                                                )
                                                : '—' ?>
                                        </span>

                                    </td>

                                    <td>
                                        <span class="appointments-type">
                                            <?= appointmentE($type) ?>
                                        </span>
                                        <?php if (($appointment['appointment_source'] ?? 'scheduled') === 'walk_in'): ?>
                                            <small class="appointment-source-label">Walk-in</small>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <span
                                            class="appointments-status <?= appointmentE(
                                                appointmentStatusClass(
                                                    $status
                                                )
                                            ) ?>"
                                        >
                                            <?= appointmentE(
                                                appointmentStatusLabel(
                                                    $status
                                                )
                                            ) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <div class="appointments-notes">
                                            <?= appointmentE(
                                                $notes !== ''
                                                    ? $notes
                                                    : 'No notes'
                                            ) ?>
                                        </div>
                                    </td>

                                    <td>
                                        <div class="appointment-row-actions">
                                            <?php if ($patientId !== ''): ?>
                                                <a href="/doctor/patient?patient_id=<?= rawurlencode($patientId) ?>" class="appointments-view-button">View Patient</a>
                                            <?php endif; ?>

                                            <?php if (in_array($status, ['scheduled', 'confirmed'], true)): ?>
                                                <form method="POST" action="/doctor/appointments" class="appointment-action-form">
                                                    <input type="hidden" name="csrf_token" value="<?= appointmentE($appointmentCsrfToken) ?>">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>">
                                                    <input type="hidden" name="status" value="completed">
                                                    <button type="submit" class="appointment-action-button">Done</button>
                                                </form>
                                                <form method="POST" action="/doctor/appointments" class="appointment-action-form">
                                                    <input type="hidden" name="csrf_token" value="<?= appointmentE($appointmentCsrfToken) ?>">
                                                    <input type="hidden" name="action" value="update_status">
                                                    <input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>">
                                                    <input type="hidden" name="status" value="missed">
                                                    <button type="submit" class="appointment-action-button missed">Missed</button>
                                                </form>
                                                <form method="POST" action="/doctor/appointments" class="appointment-reschedule-form">
                                                    <input type="hidden" name="csrf_token" value="<?= appointmentE($appointmentCsrfToken) ?>">
                                                    <input type="hidden" name="action" value="reschedule">
                                                    <input type="hidden" name="appointment_id" value="<?= (int) $appointment['appointment_id'] ?>">
                                                    <label class="sr-only" for="reschedule-<?= (int) $appointment['appointment_id'] ?>">New date and time</label>
                                                    <input type="datetime-local" id="reschedule-<?= (int) $appointment['appointment_id'] ?>" name="new_appointment_date" required>
                                                    <button type="submit" class="appointment-action-button reschedule">Reschedule</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <div
                    class="appointments-no-results"
                    id="appointmentNoResults"
                >
                    No appointments match your search.
                </div>

            <?php else: ?>

                <div class="appointments-empty">

                    <div class="appointments-empty-icon">
                        ▣
                    </div>

                    <h3>
                        No appointments this month
                    </h3>

                    <p>
                        Create a new appointment to start
                        scheduling patient follow-ups.
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <section class="appointments-card">

            <div class="appointments-card-header">

                <div>
                    <span class="appointments-card-label">
                        NEXT VISITS
                    </span>

                    <h2>
                        Upcoming Appointments
                    </h2>

                    <p>
                        Your next scheduled and confirmed
                        patient visits.
                    </p>
                </div>

                <span class="appointments-count">
                    <?= count($upcomingAppointments) ?>
                </span>

            </div>

            <?php if ($upcomingAppointments): ?>

                <div class="appointments-upcoming-grid">

                    <?php foreach (
                        array_slice(
                            $upcomingAppointments,
                            0,
                            6
                        ) as $appointment
                    ): ?>

                        <?php
                        $patientName =
                            appointmentFullName(
                                $appointment
                            );

                        $patientId = trim(
                            (string) (
                                $appointment['patient_id']
                                ?? ''
                            )
                        );

                        $date = (string) (
                            $appointment['appointment_date']
                            ?? ''
                        );

                        $time = (string) (
                            $appointment['appointment_time']
                            ?? ''
                        );

                        $status = strtolower(
                            trim(
                                (string) (
                                    $appointment['status']
                                    ?? ''
                                )
                            )
                        );
                        ?>

                        <article class="appointments-upcoming-item">

                            <div class="appointments-upcoming-date">

                                <span>
                                    <?= $date !== ''
                                        ? date(
                                            'M',
                                            strtotime($date)
                                        )
                                        : '---' ?>
                                </span>

                                <strong>
                                    <?= $date !== ''
                                        ? date(
                                            'd',
                                            strtotime($date)
                                        )
                                        : '--' ?>
                                </strong>

                            </div>

                            <div class="appointments-upcoming-info">

                                <strong>
                                    <?= appointmentE($patientName) ?>
                                </strong>

                                <span>
                                    <?= appointmentE(
                                        appointmentType(
                                            $appointment
                                        )
                                    ) ?>
                                </span>

                                <small>
                                    <?= $time !== ''
                                        ? date(
                                            'h:i A',
                                            strtotime($time)
                                        )
                                        : 'Time not set' ?>
                                </small>

                            </div>

                            <span
                                class="appointments-status <?= appointmentE(
                                    appointmentStatusClass(
                                        $status
                                    )
                                ) ?>"
                            >
                                <?= appointmentE(
                                    appointmentStatusLabel(
                                        $status
                                    )
                                ) ?>
                            </span>

                            <?php if ($patientId !== ''): ?>

                                <a
                                    href="/doctor/patient?patient_id=<?= rawurlencode($patientId) ?>"
                                    class="appointments-upcoming-link"
                                >
                                    View
                                </a>

                            <?php endif; ?>

                        </article>

                    <?php endforeach; ?>

                </div>

            <?php else: ?>

                <div class="appointments-empty">

                    <div class="appointments-empty-icon">
                        ◷
                    </div>

                    <h3>
                        No upcoming appointments
                    </h3>

                    <p>
                        You currently have no upcoming
                        scheduled appointments.
                    </p>

                </div>

            <?php endif; ?>

        </section>

        <footer class="doctor-footer">

            <span>
                GABAY Postnatal Care &amp; MCP Management System
            </span>

            <span>
                Doctor Portal
            </span>

        </footer>

    </main>

</div>

<script>
const patientSearch =
    document.getElementById('patientSearch');

const patientSelect =
    document.getElementById('mother_id');

if (patientSearch && patientSelect) {
    const options = Array.from(
        patientSelect.querySelectorAll('option')
    );

    patientSearch.addEventListener(
        'input',
        function () {
            const query =
                this.value.trim().toLowerCase();

            options.forEach(
                function (option, index) {
                    if (index === 0) {
                        option.hidden = false;
                        return;
                    }

                    const search =
                        option.dataset.search || '';

                    option.hidden =
                        query !== '' &&
                        !search.includes(query);
                }
            );
        }
    );
}

const appointmentSearch =
    document.getElementById('appointmentSearch');

const appointmentRows =
    Array.from(
        document.querySelectorAll(
            '.appointment-row'
        )
    );

const noResults =
    document.getElementById(
        'appointmentNoResults'
    );

if (appointmentSearch) {
    appointmentSearch.addEventListener(
        'input',
        function () {
            const query =
                this.value.trim().toLowerCase();

            let visible = 0;

            appointmentRows.forEach(
                function (row) {
                    const search =
                        row.dataset.search || '';

                    const show =
                        query === '' ||
                        search.includes(query);

                    row.style.display =
                        show ? '' : 'none';

                    if (show) {
                        visible++;
                    }
                }
            );

            if (noResults) {
                noResults.style.display =
                    visible === 0
                        ? 'block'
                        : 'none';
            }
        }
    );
}
</script>


<style>
.appointment-row-actions{display:flex;flex-direction:column;gap:6px;min-width:150px}
.appointment-action-form,.appointment-reschedule-form{display:flex;flex-direction:column;gap:5px;margin:0}
.appointment-action-button{border:0;border-radius:7px;padding:7px 10px;font-size:12px;font-weight:600;cursor:pointer;background:#e8f5ed;color:#267348}
.appointment-action-button.missed{background:#fff0ed;color:#b84b3d}
.appointment-action-button.reschedule{background:#f3eaf7;color:#75448c}
.appointment-reschedule-form input{width:100%;min-width:0;padding:7px;border:1px solid #ded6da;border-radius:7px;font-size:11px}
.appointment-source-label{display:block;margin-top:4px;color:#8a5870;font-size:11px;font-weight:600}
.appointments-help-text{display:block;margin-top:5px;color:#777;font-size:11px}
.sr-only{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
</style>

</body>
</html>