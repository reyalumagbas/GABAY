
<?php
$active_page = 'patients';
$page_title = 'Patient Records';
$page_subtitle = 'View and filter postpartum maternal records assigned to your barangay.';
$search = trim((string) ($search ?? ''));
$patients = $patients ?? [];
$patientStatus = $patientStatus ?? 'all';
$mcpStatus = $mcpStatus ?? 'all';
$registrationDate = $registrationDate ?? 'all';

function workerPatientsUrl(string $path): string {
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
    if ($base === '/' || $base === '.') $base = '';
    return $base . '/' . ltrim($path, '/');
}

function workerPatientsName(array $patient): string {
    $parts = array_filter([
        trim((string) ($patient['fname'] ?? '')),
        trim((string) ($patient['mname'] ?? '')),
        trim((string) ($patient['lname'] ?? ''))
    ], static fn($part) => $part !== '');
    return $parts ? implode(' ', $parts) : 'Unnamed Patient';
}

function workerPatientsDate(?string $date): string {
    if (!$date) return '—';
    $time = strtotime($date);
    return $time ? date('M d, Y', $time) : $date;
}

function workerPatientsStatusClass(string $status): string {
    return match (strtolower($status)) {
        'active', 'completed' => 'success',
        'inactive', 'in_progress' => 'warning',
        'transferred', 'pending' => 'danger',
        default => 'neutral'
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> · GABAY</title>
<link rel="stylesheet" href="/public/css/dashboard.css">
<link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">
<link rel="stylesheet" href="/public/css/patients-directory.css?v=1">
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="content">
        <?php require __DIR__ . '/topbar.php'; ?>

        <section class="patient-directory-heading">
            <div>
                <p class="patient-directory-eyebrow">PATIENT MANAGEMENT</p>
                <p>View and filter mothers registered under your assigned barangay.</p>
            </div>
            <div class="patient-directory-count">
                <span>RECORDS FOUND</span>
                <strong><?= number_format(count($patients)) ?></strong>
            </div>
        </section>

        <section class="patient-directory-filter-card">
            <div class="patient-directory-card-heading">
                <div>
                    <h2>Search and Filter Patients</h2>
                    <p>Combine the search field and dropdowns to narrow the patient list.</p>
                </div>
                <a class="patient-directory-reset" href="<?= htmlspecialchars(workerPatientsUrl('/patients')) ?>">Reset filters</a>
            </div>

            <form method="get" action="<?= htmlspecialchars(workerPatientsUrl('/patients')) ?>" class="patient-directory-form">
                <div class="patient-directory-field patient-directory-search-field">
                    <label for="patient-search">Search patient</label>
                    <input type="text" id="patient-search" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="Patient ID, first name, middle name, or last name">
                </div>
                <div class="patient-directory-field">
                    <label for="patient-status">Patient status</label>
                    <select id="patient-status" name="patient_status">
                        <option value="all" <?= $patientStatus === 'all' ? 'selected' : '' ?>>All statuses</option>
                        <option value="active" <?= $patientStatus === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="inactive" <?= $patientStatus === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        <option value="transferred" <?= $patientStatus === 'transferred' ? 'selected' : '' ?>>Transferred</option>
                    </select>
                </div>
                <div class="patient-directory-field">
                    <label for="mcp-status">MCP status</label>
                    <select id="mcp-status" name="mcp_status">
                        <option value="all" <?= $mcpStatus === 'all' ? 'selected' : '' ?>>All MCP statuses</option>
                        <option value="completed" <?= $mcpStatus === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="in_progress" <?= $mcpStatus === 'in_progress' ? 'selected' : '' ?>>In Progress</option>
                        <option value="pending" <?= $mcpStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                    </select>
                </div>
                <div class="patient-directory-field">
                    <label for="registration-date">Registration date</label>
                    <select id="registration-date" name="registration_date">
                        <option value="all" <?= $registrationDate === 'all' ? 'selected' : '' ?>>All time</option>
                        <option value="today" <?= $registrationDate === 'today' ? 'selected' : '' ?>>Today</option>
                        <option value="this_week" <?= $registrationDate === 'this_week' ? 'selected' : '' ?>>This week</option>
                        <option value="this_month" <?= $registrationDate === 'this_month' ? 'selected' : '' ?>>This month</option>
                        <option value="this_year" <?= $registrationDate === 'this_year' ? 'selected' : '' ?>>This year</option>
                    </select>
                </div>
                <div class="patient-directory-actions">
                    <button type="submit" class="patient-directory-submit">Apply Filters</button>
                </div>
            </form>
        </section>

        <section class="patient-directory-table-card">
            <div class="patient-directory-table-heading">
                <div>
                    <span>POSTPARTUM PATIENT DIRECTORY</span>
                    <h2>Patient List</h2>
                </div>
                <p><?= number_format(count($patients)) ?> matching record(s)</p>
            </div>
            <div class="patient-directory-table-scroll">
                <table class="patient-directory-table">
                    <thead>
                        <tr>
                            <th>Patient ID</th>
                            <th>Mother</th>
                            <th>Barangay</th>
                            <th>Patient Status</th>
                            <th>MCP Status</th>
                            <th>Registered</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$patients): ?>
                        <tr><td colspan="7" class="patient-directory-empty">No patient records matched the selected search and filters.</td></tr>
                    <?php else: foreach ($patients as $mother): ?>
                        <?php
                        $patientId = (string) ($mother['patient_id'] ?? '');
                        $status = (string) ($mother['status'] ?? '');
                        $mcpLabel = (string) ($mother['mcp_overall_status'] ?? 'Pending');
                        $mcpClass = strtolower(str_replace(' ', '_', $mcpLabel));
                        ?>
                        <tr>
                            <td><span class="patient-directory-id"><?= htmlspecialchars($patientId !== '' ? $patientId : '—') ?></span></td>
                            <td>
                                <strong class="patient-directory-name"><?= htmlspecialchars(workerPatientsName($mother)) ?></strong>
                                <span class="patient-directory-contact"><?= htmlspecialchars((string) ($mother['contact_number'] ?? 'No contact number')) ?></span>
                            </td>
                            <td><?= htmlspecialchars((string) ($mother['barangay'] ?? '—')) ?></td>
                            <td><span class="patient-directory-status <?= workerPatientsStatusClass($status) ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $status))) ?></span></td>
                            <td><span class="patient-directory-status <?= workerPatientsStatusClass($mcpClass) ?>"><?= htmlspecialchars($mcpLabel) ?></span></td>
                            <td><?= htmlspecialchars(workerPatientsDate($mother['created_at'] ?? null)) ?></td>
                            <td><a class="patient-directory-view" href="<?= htmlspecialchars(workerPatientsUrl('/patient?patient_id=' . rawurlencode($patientId))) ?>">View Profile</a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (count($patients) >= 200): ?>
                <p class="patient-directory-limit-note">Showing up to 200 matching records. Refine your filters to narrow the list.</p>
            <?php endif; ?>
        </section>
    </main>
</div>
</body>
</html>
