
<?php

$doctor = $doctor ?? [];
$patients = $patients ?? [];
$search = trim((string) ($search ?? ''));
$patientStatus = $patientStatus ?? 'all';
$mcpStatus = $mcpStatus ?? 'all';
$registrationDate = $registrationDate ?? 'all';

function doctorPatientsName(array $patient): string
{
    if (!empty($patient['full_name'])) {
        return trim((string) $patient['full_name']);
    }

    $name = trim(
        ($patient['lname'] ?? '') . ', ' .
        ($patient['fname'] ?? '') . ' ' .
        ($patient['mname'] ?? '')
    );

    return $name !== '' ? $name : 'Unnamed Patient';
}

function doctorPatientsInitials(array $patient): string
{
    $initials = '';

    if (!empty($patient['fname'])) {
        $initials .= strtoupper(substr((string) $patient['fname'], 0, 1));
    }

    if (!empty($patient['lname'])) {
        $initials .= strtoupper(substr((string) $patient['lname'], 0, 1));
    }

    return $initials !== '' ? $initials : 'P';
}

function doctorPatientsDate(?string $date): string
{
    if (!$date) {
        return '—';
    }

    $timestamp = strtotime($date);

    return $timestamp ? date('M d, Y', $timestamp) : $date;
}

function doctorPatientsAge(?string $birthDate): string
{
    if (!$birthDate) {
        return '—';
    }

    try {
        $birth = new DateTime($birthDate);
        $today = new DateTime();

        return (string) $birth->diff($today)->y;
    } catch (Throwable $e) {
        return '—';
    }
}

function doctorPatientsLabel(mixed $value): string
{
    $value = trim((string) $value);

    if ($value === '') {
        return '—';
    }

    return ucwords(str_replace(['_', '-'], ' ', $value));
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
    <title>My Patients | GABAY</title>
    <link rel="stylesheet" href="/public/css/doctor.css?v=20261107">
    <link rel="stylesheet" href="/public/css/doctor-patients.css?v=20261107">
</head>

<body>

<div class="doctor-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="doctor-main">

        <div class="patients-page-heading">

            <div>

                <p class="doctor-eyebrow">
                    PATIENT MANAGEMENT
                </p>

                <h1>My Patients</h1>

                <p>
                    View postpartum patients under your clinical care.
                </p>

            </div>

            <a
                href="/doctor/consultations?new=1"
                class="patient-primary-action"
            >
                + New Consultation
            </a>

        </div>

        <section class="patients-toolbar patients-toolbar-filtered">
            <form action="/doctor/patients" method="GET" class="patients-search-form patients-filter-form">
                <div class="patients-search-box">
                    <span class="patients-search-icon">⌕</span>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Search patient name or Patient ID..." autocomplete="off">
                </div>
                <div class="patients-filter-field">
                    <label for="doctor-patient-status">Patient Status</label>
                    <select id="doctor-patient-status" name="patient_status">
                        <option value="all" <?= $patientStatus === 'all' ? 'selected' : '' ?>>All statuses</option>
                        <option value="active" <?= $patientStatus === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $patientStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="transferred" <?= $patientStatus === 'transferred' ? 'selected' : '' ?>>Transferred</option>
                    </select>
                </div>
                <div class="patients-filter-field">
                    <label for="doctor-mcp-status">MCP Status</label>
                    <select id="doctor-mcp-status" name="mcp_status">
                        <option value="all" <?= $mcpStatus === 'all' ? 'selected' : '' ?>>All MCP statuses</option>
                        <option value="completed" <?= $mcpStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="in_progress" <?= $mcpStatus === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="pending" <?= $mcpStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                    </select>
                </div>
                <div class="patients-filter-field">
                    <label for="doctor-registration-date">Registration Date</label>
                    <select id="doctor-registration-date" name="registration_date">
                        <option value="all" <?= $registrationDate === 'all' ? 'selected' : '' ?>>All time</option>
                        <option value="today" <?= $registrationDate === 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="this_week" <?= $registrationDate === 'this_week' ? 'selected' : '' ?>>This week</option>
                        <option value="this_month" <?= $registrationDate === 'this_month' ? 'selected' : '' ?>>This month</option>
                        <option value="this_year" <?= $registrationDate === 'this_year' ? 'selected' : '' ?>>This year</option>
                    </select>
                </div>
                <button type="submit" class="patients-search-button">Apply Filters</button>
                <a href="/doctor/patients" class="patients-reset-filters">Reset</a>
            </form>
            <div class="patients-count"><span>PATIENTS</span><strong><?= number_format(count($patients)) ?></strong></div>
        </section>

        <?php if (!$patients): ?>

            <section class="patients-empty">

                <div class="patients-empty-icon">
                    ♙
                </div>

                <?php if ($search !== '' || $patientStatus !== 'all' || $mcpStatus !== 'all' || $registrationDate !== 'all'): ?>

                    <h2>No patients found</h2>

                    <p>
                        No patients matched the current search and filter selections.
                    </p>

                    <a
                        href="/doctor/patients"
                        class="patient-secondary-action"
                    >
                        Reset Filters
                    </a>

                <?php else: ?>

                    <h2>No patients assigned yet</h2>

                    <p>
                        Patients you have handled through a
                        postnatal consultation will appear here.
                    </p>

                <?php endif; ?>

            </section>

        <?php else: ?>

            <section class="patients-table-card">

                <div class="patients-table-header">

                    <div>

                        <p class="patient-section-label">
                            PATIENT DIRECTORY
                        </p>

                        <h2>
                            Postpartum Patients
                        </h2>

                        <p>
                            Select a patient to review their clinical record.
                        </p>

                    </div>

                </div>

                <div class="patients-table-scroll">

                    <table class="patients-table">

                        <thead>

                            <tr>
                                <th>Patient</th>
                                <th>Patient ID</th>
                                <th>Age</th>
                                <th>Barangay</th>
                                <th>Health Center</th>
                                <th>Last Visit</th>
                                <th>Patient Status</th>
                                <th>MCP Status</th>
                                <th>Action</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach ($patients as $patient): ?>

                                <?php

                                $patientId = trim(
                                    (string) (
                                        $patient['patient_id']
                                        ?? ''
                                    )
                                );

                                $patientName =
                                    doctorPatientsName($patient);

                                ?>

                                <tr>

                                    <td>

                                        <div class="patients-person">

                                            <div class="patients-avatar">
                                                <?= htmlspecialchars(
                                                    doctorPatientsInitials(
                                                        $patient
                                                    )
                                                ) ?>
                                            </div>

                                            <div class="patients-person-info">

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $patientName
                                                    ) ?>
                                                </strong>

                                                <span>
                                                    <?= htmlspecialchars(
                                                        $patient[
                                                            'contact_number'
                                                        ] ?? 'No contact number'
                                                    ) ?>
                                                </span>

                                            </div>

                                        </div>

                                    </td>

                                    <td>

                                        <span class="patients-id-badge">
                                            <?= htmlspecialchars(
                                                $patientId !== ''
                                                    ? $patientId
                                                    : '—'
                                            ) ?>
                                        </span>

                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            doctorPatientsAge(
                                                $patient[
                                                    'birth_date'
                                                ] ?? null
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $patient['barangay']
                                            ?? '—'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            $patient[
                                                'health_center_name'
                                            ] ?? '—'
                                        ) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars(
                                            doctorPatientsDate(
                                                $patient[
                                                    'last_visit_date'
                                                ]
                                                ?? $patient[
                                                    'visit_date'
                                                ]
                                                ?? null
                                            )
                                        ) ?>
                                    </td>

                                    <td>
                                        <?php
                                        $patientStatusValue = strtolower((string) ($patient['status'] ?? 'active'));
                                        $patientStatusClass = $patientStatusValue === 'active' ? 'success' : ($patientStatusValue === 'inactive' ? 'warning' : 'danger');
                                        ?>
                                        <span class="patient-status <?= $patientStatusClass ?>">
                                            <?= htmlspecialchars(doctorPatientsLabel($patientStatusValue)) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php
                                        $mcpStatusLabel = (string) ($patient['mcp_overall_status'] ?? 'Pending');
                                        $mcpStatusValue = strtolower(str_replace(' ', '_', $mcpStatusLabel));
                                        $mcpStatusClass = $mcpStatusValue === 'completed' ? 'success' : ($mcpStatusValue === 'in_progress' ? 'warning' : 'danger');
                                        ?>
                                        <span class="patient-status <?= $mcpStatusClass ?>">
                                            <?= htmlspecialchars($mcpStatusLabel) ?>
                                        </span>
                                    </td>

                                    <td>

                                        <div class="patients-actions">

                                            <a
                                                href="/doctor/patient?patient_id=<?= rawurlencode($patientId) ?>"
                                                class="patients-view-button"
                                            >
                                                View Record
                                            </a>

                                            <a
                                                href="/doctor/consultations?new=1&patient_id=<?= rawurlencode($patientId) ?>"
                                                class="patients-consult-button"
                                            >
                                                Consult
                                            </a>

                                        </div>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        <?php endif; ?>

        <footer class="doctor-footer">

            <span>
                GABAY Postnatal Care &amp; MCP
            </span>

            <span>
                Doctor Clinical Portal
            </span>

        </footer>

    </main>

</div>

</body>
</html>
