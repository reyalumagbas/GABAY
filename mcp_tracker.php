
<?php
$doctor = $doctor ?? [];
$records = $records ?? $mcpRecords ?? [];
$error = $error ?? '';

if (!function_exists('gabayDoctorMcpEscape')) {
    function gabayDoctorMcpEscape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('gabayDoctorMcpName')) {
    function gabayDoctorMcpName(array $record): string
    {
        if (trim((string) ($record['full_name'] ?? '')) !== '') {
            return trim((string) $record['full_name']);
        }

        $parts = array_filter([
            trim((string) ($record['lname'] ?? '')),
            trim((string) ($record['fname'] ?? '')),
            trim((string) ($record['mname'] ?? ''))
        ], static fn($part) => $part !== '');

        return $parts
            ? implode(', ', array_slice($parts, 0, 1)) . (count($parts) > 1 ? ', ' . implode(' ', array_slice($parts, 1)) : '')
            : 'Unknown Patient';
    }
}

if (!function_exists('gabayDoctorMcpPercentage')) {
    function gabayDoctorMcpPercentage(array $record): int
    {
        foreach (['completion_percentage', 'compliance_percentage', 'mcp_completion_percentage'] as $key) {
            if (isset($record[$key]) && is_numeric($record[$key])) {
                return max(0, min(100, (int) round((float) $record[$key])));
            }
        }

        $availed = max(0, (int) ($record['services_availed'] ?? 0));
        $notApplicable = max(0, (int) ($record['services_not_applicable'] ?? 0));
        $applicable = max(0, 14 - $notApplicable);

        return $applicable > 0
            ? min(100, (int) round($availed * 100 / $applicable))
            : 0;
    }
}

$overallCounts = [
    'Completed' => 0,
    'In Progress' => 0,
    'Pending' => 0
];

$percentageSum = 0;

foreach ($records as $record) {
    $percentage = gabayDoctorMcpPercentage($record);
    $percentageSum += $percentage;

    $status = trim((string) ($record['mcp_overall_status'] ?? ''));

    if (!isset($overallCounts[$status])) {
        $status = $percentage >= 100
            ? 'Completed'
            : ($percentage > 0 ? 'In Progress' : 'Pending');
    }

    $overallCounts[$status]++;
}

$totalPatients = count($records);

$averageCompletion = $totalPatients
    ? (int) round($percentageSum / $totalPatients)
    : 0;

$completedEnd = $totalPatients
    ? $overallCounts['Completed'] / $totalPatients * 100
    : 0;

$progressEnd = $totalPatients
    ? ($overallCounts['Completed'] + $overallCounts['In Progress']) / $totalPatients * 100
    : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>MCP Services Tracker | GABAY</title>
<link rel="stylesheet" href="/public/css/doctor.css?v=20261107-2">
<link rel="stylesheet" href="/public/css/doctor-mcp.css">

<style>
.doctor-mcp-worker {
    display: flex;
    flex-direction: column;
    gap: 22px;
    color: #263e5b;
}

.doctor-mcp-worker * {
    box-sizing: border-box;
}

.doctor-mcp-worker .wm-heading h1 {
    margin: 0 0 7px;
    font-size: clamp(21px, 1.8vw, 26px);
    font-weight: 800;
    color: #223b59;
}

.doctor-mcp-worker .wm-heading p {
    margin: 0;
    color: #7b8ba0;
    font-size: 14px;
}

.doctor-mcp-worker .wm-eyebrow {
    margin: 0 0 9px !important;
    color: #bb6489 !important;
    font-size: 11px !important;
    font-weight: 800;
    letter-spacing: 1.3px;
    text-transform: uppercase;
}

.doctor-mcp-worker .wm-banner {
    display: flex;
    align-items: center;
    gap: 15px;
    padding: 19px 21px;
    border-radius: 15px;
    background: #fff0f6;
    border: 1px solid #f5d6e4;
}

.doctor-mcp-worker .wm-banner-icon {
    width: 43px;
    height: 43px;
    border-radius: 12px;
    background: #fbdbe9;
    display: grid;
    place-items: center;
    color: #cc6f99;
    flex: none;
    font-size: 22px;
}

.doctor-mcp-worker .wm-banner h2 {
    font-size: 15px;
    margin: 0 0 6px;
    color: #273d5c;
}

.doctor-mcp-worker .wm-banner p {
    font-size: 13px;
    color: #64768e;
    margin: 0;
    line-height: 1.55;
}

.doctor-mcp-worker .wm-card {
    background: #fff;
    border: 1px solid #f0dce5;
    border-radius: 16px;
    padding: 21px;
    min-width: 0;
}

.doctor-mcp-worker .wm-card h2 {
    font-size: 19px;
    margin: 0 0 6px;
    color: #273d5c;
}

.doctor-mcp-worker .wm-subtitle {
    margin: 0 0 21px;
    font-size: 13px;
    color: #8190a4;
}

.doctor-mcp-worker .wm-chart {
    display: flex;
    gap: 30px;
    align-items: center;
    flex-wrap: wrap;
}

.doctor-mcp-worker .wm-donut {
    width: 200px;
    height: 200px;
    flex: none;
    position: relative;
    border-radius: 50%;
    background: conic-gradient(
        #f5a9c6 0 var(--complete),
        #a9d4f5 var(--complete) var(--progress),
        #a6afbd var(--progress) 100%
    );
}

.doctor-mcp-worker .wm-donut:before {
    content: "";
    position: absolute;
    inset: 38px;
    border-radius: 50%;
    background: #fff;
}

.doctor-mcp-worker .wm-donut-inner {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    color: #273d5c;
}

.doctor-mcp-worker .wm-donut-inner strong {
    font-size: 26px;
}

.doctor-mcp-worker .wm-donut-inner span {
    font-size: 12px;
    color: #8090a2;
}

.doctor-mcp-worker .wm-legend {
    display: grid;
    gap: 15px;
    min-width: 220px;
}

.doctor-mcp-worker .wm-legend-item {
    display: grid;
    grid-template-columns: 12px minmax(100px, 1fr) auto;
    gap: 10px;
    align-items: center;
    font-size: 14px;
    color: #53647e;
}

.doctor-mcp-worker .wm-legend-item strong {
    color: #253c5c;
}

.doctor-mcp-worker .wm-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.doctor-mcp-worker .wm-dot.complete {
    background: #f5a9c6;
}

.doctor-mcp-worker .wm-dot.progress {
    background: #a9d4f5;
}

.doctor-mcp-worker .wm-dot.pending {
    background: #a6afbd;
}

.doctor-mcp-worker .wm-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 13px;
}

.doctor-mcp-worker .wm-summary-item {
    border: 1px solid #ebdce4;
    border-radius: 13px;
    padding: 16px;
    background: #fff;
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.doctor-mcp-worker .wm-summary-item span {
    font-size: 11px;
    letter-spacing: .5px;
    font-weight: 800;
    color: #7a8da2;
    text-transform: uppercase;
}

.doctor-mcp-worker .wm-summary-item strong {
    font-size: 26px;
    color: #273d5c;
}

.doctor-mcp-worker .wm-summary-item small {
    font-size: 12px;
    color: #8b98a9;
}

.doctor-mcp-worker .wm-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.doctor-mcp-worker .wm-table {
    border-collapse: collapse;
    width: 100%;
    min-width: 900px;
    text-align: left;
}

.doctor-mcp-worker .wm-table th {
    background: #fff0f6;
    color: #677c98;
    font-size: 12px;
    font-weight: 700;
    padding: 16px 14px;
    white-space: nowrap;
}

.doctor-mcp-worker .wm-table td {
    border-top: 1px solid #f2e5eb;
    padding: 15px 14px;
    color: #53647c;
    font-size: 13px;
    vertical-align: middle;
}

.doctor-mcp-worker .wm-table .wm-patient {
    display: block;
    font-weight: 700;
    color: #273d5c;
    font-size: 14px;
    margin-bottom: 5px;
}

.doctor-mcp-worker .wm-table .wm-patient-id {
    font-size: 11px;
    color: #8494a7;
    overflow-wrap: anywhere;
}

.doctor-mcp-worker .wm-action {
    display: inline-block;
    text-decoration: none;
    border-radius: 10px;
    background: #fbe5ef;
    color: #cc3e79;
    padding: 11px 14px;
    font-weight: 700;
    white-space: nowrap;
}

.doctor-mcp-worker .wm-action:hover {
    background: #f8d3e3;
}

.doctor-mcp-worker .wm-search {
    margin: 0 0 15px;
    display: flex;
    align-items: center;
    gap: 9px;
    max-width: 410px;
    border: 1px solid #e7dbe4;
    background: #fbfcfd;
    border-radius: 10px;
    padding: 10px 13px;
}

.doctor-mcp-worker .wm-search input {
    border: 0;
    outline: 0;
    background: transparent;
    width: 100%;
    font: inherit;
    font-size: 13px;
    color: #273d5c;
}

.doctor-mcp-worker .wm-empty {
    text-align: center;
    padding: 45px 20px;
    color: #8390a2;
}

.doctor-mcp-worker .wm-empty strong {
    display: block;
    color: #304663;
    margin-bottom: 7px;
}

.doctor-mcp-worker .wm-alert {
    background: #fff0f3;
    color: #b42345;
    border: 1px solid #ffd4df;
    padding: 14px 18px;
    border-radius: 10px;
}

.doctor-mcp-worker .wm-footnote {
    color: #8090a2;
    font-size: 12px;
    line-height: 1.6;
}

@media (max-width: 950px) {
    .doctor-mcp-worker .wm-summary {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .doctor-mcp-worker .wm-summary {
        grid-template-columns: 1fr 1fr;
    }

    .doctor-mcp-worker .wm-donut {
        width: 165px;
        height: 165px;
    }

    .doctor-mcp-worker .wm-donut:before {
        inset: 32px;
    }

    .doctor-mcp-worker .wm-card {
        padding: 15px;
    }

    .doctor-mcp-worker .wm-banner {
        align-items: flex-start;
    }
}
</style>
</head>

<body>
<div class="doctor-layout">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="doctor-main">
        <div class="doctor-main-content">
            <div class="doctor-mcp-worker">

                <header class="wm-heading">
                    <p class="wm-eyebrow">PhilHealth Maternity Care Package</p>
                    <h1>MCP Services Tracker</h1>
                    <p>Bacolod City Health District - Region VI</p>
                </header>

                <section class="wm-banner">
                    <div class="wm-banner-icon">✓</div>
                    <div>
                        <h2>MCP Services Tracker</h2>
                        <p>
                            View prenatal, delivery, postpartum and emergency-related
                            maternal healthcare services. The doctor interface is
                            read-only. Recorded services do not automatically
                            establish claim eligibility.
                        </p>
                    </div>
                </section>

                <?php if ($error !== ''): ?>
                    <div class="wm-alert" role="alert">
                        <?= gabayDoctorMcpEscape($error) ?>
                    </div>
                <?php endif; ?>

                <section class="wm-card" aria-label="Overall MCP status">
                    <h2>Overall MCP Status</h2>
                    <p class="wm-subtitle">
                        One status per mother, based on recorded applicable services.
                    </p>

                    <div class="wm-chart">
                        <div
                            class="wm-donut"
                            style="--complete:<?= $completedEnd ?>%;--progress:<?= $progressEnd ?>%;"
                        >
                            <div class="wm-donut-inner">
                                <strong><?= $totalPatients ?></strong>
                                <span>Mothers</span>
                            </div>
                        </div>

                        <div class="wm-legend">
                            <div class="wm-legend-item">
                                <i class="wm-dot complete"></i>
                                <span>Completed</span>
                                <strong><?= $overallCounts['Completed'] ?></strong>
                            </div>

                            <div class="wm-legend-item">
                                <i class="wm-dot progress"></i>
                                <span>In Progress</span>
                                <strong><?= $overallCounts['In Progress'] ?></strong>
                            </div>

                            <div class="wm-legend-item">
                                <i class="wm-dot pending"></i>
                                <span>Pending</span>
                                <strong><?= $overallCounts['Pending'] ?></strong>
                            </div>
                        </div>
                    </div>
                </section>

                <section class="wm-summary" aria-label="MCP summary">
                    <div class="wm-summary-item">
                        <span>Total Patients</span>
                        <strong><?= $totalPatients ?></strong>
                        <small>Patients in this tracker</small>
                    </div>

                    <div class="wm-summary-item">
                        <span>Completed</span>
                        <strong><?= $overallCounts['Completed'] ?></strong>
                        <small>Completed service records</small>
                    </div>

                    <div class="wm-summary-item">
                        <span>In Progress</span>
                        <strong><?= $overallCounts['In Progress'] ?></strong>
                        <small>Ongoing MCP services</small>
                    </div>

                    <div class="wm-summary-item">
                        <span>Average Completion</span>
                        <strong><?= $averageCompletion ?>%</strong>
                        <small>Average service completion</small>
                    </div>
                </section>

                <section class="wm-card">
                    <h2>Mother Records</h2>
                    <p class="wm-subtitle">
                        Select View Services to open the mother's MCP record
                        and individual service breakdown.
                    </p>

                    <div class="wm-search">
                        <span aria-hidden="true">⌕</span>
                        <input
                            id="doctorMcpSearch"
                            type="search"
                            placeholder="Search mothers, patient ID or barangay"
                            aria-label="Search mother records"
                            autocomplete="off"
                        >
                    </div>

                    <div class="wm-table-wrap">
                        <table class="wm-table">
                            <thead>
                                <tr>
                                    <th>Mother / Patient ID</th>
                                    <th>Prenatal Visits</th>
                                    <th>Delivery</th>
                                    <th>Postnatal Visits</th>
                                    <th>Newborn Care</th>
                                    <th>MCP Services</th>
                                    <th>Action</th>
                                </tr>
                            </thead>

                            <tbody id="doctorMcpRows">
                                <?php foreach ($records as $record): ?>
                                    <?php
                                    $name = gabayDoctorMcpName($record);
                                    $patientId = trim((string) ($record['patient_id'] ?? ''));
                                    $barangay = trim((string) ($record['barangay'] ?? ''));

                                    $prenatal = isset($record['prenatal_visits'])
                                        ? (int) $record['prenatal_visits'] . ' recorded'
                                        : 'Not documented';

                                    $delivery = trim((string) ($record['delivery_facility'] ?? ''));
                                    $newbornStatus = trim((string) ($record['newborn_care_status'] ?? ''));

                                    $availed = (int) ($record['services_availed'] ?? 0);
                                    $recorded = (int) ($record['services_recorded'] ?? 0);

                                    $searchText = strtolower(
                                        $name . ' ' . $patientId . ' ' . $barangay
                                    );
                                    ?>

                                    <tr
                                        class="wm-record"
                                        data-search="<?= gabayDoctorMcpEscape($searchText) ?>"
                                    >
                                        <td>
                                            <span class="wm-patient">
                                                <?= gabayDoctorMcpEscape($name) ?>
                                            </span>
                                            <span class="wm-patient-id">
                                                <?= gabayDoctorMcpEscape($patientId) ?>
                                                <?= $barangay !== ''
                                                    ? ' · ' . gabayDoctorMcpEscape($barangay)
                                                    : '' ?>
                                            </span>
                                        </td>

                                        <td><?= gabayDoctorMcpEscape($prenatal) ?></td>

                                        <td>
                                            <?= gabayDoctorMcpEscape(
                                                $delivery !== '' ? $delivery : 'Not documented'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= (int) ($record['postnatal_visits'] ?? 0) ?>
                                            recorded
                                        </td>

                                        <td>
                                            <?= gabayDoctorMcpEscape(
                                                $newbornStatus !== ''
                                                    ? ucwords(str_replace('_', ' ', $newbornStatus))
                                                    : 'Not documented'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= $availed ?> availed /
                                            <?= $recorded ?> recorded
                                            <small>
                                                <?= gabayDoctorMcpPercentage($record) ?>% complete
                                            </small>
                                        </td>

                                        <td>
                                            <?php if ($patientId !== ''): ?>
                                                <a
                                                    class="wm-action"
                                                    href="/doctor/mcp/record?patient_id=<?= rawurlencode($patientId) ?>"
                                                >
                                                    View Services
                                                </a>
                                            <?php else: ?>
                                                Unavailable
                                            <?php endif; ?>
                                        </td>
                                    </tr>

                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div
                        class="wm-empty"
                        id="doctorMcpEmpty"
                        <?= $totalPatients > 0 ? 'hidden' : '' ?>
                    >
                        <strong>
                            <?= $totalPatients
                                ? 'No matching mothers'
                                : 'No mother records found' ?>
                        </strong>

                        <span>
                            <?= $totalPatients
                                ? 'Try a different search.'
                                : 'No authorized mother records were returned. Check the doctor account and patient access rules.' ?>
                        </span>
                    </div>
                </section>

                <p class="wm-footnote">
                    MCP service progress is based on 14 defined services.
                    Services marked Not Applicable are excluded from the
                    applicable-service completion percentage. Service statuses
                    are clinical records, not PhilHealth claim approvals.
                </p>

                <footer class="doctor-footer">
                    <span>GABAY Postnatal Care &amp; MCP Management System</span>
                    <span>Doctor Portal</span>
                </footer>

            </div>
        </div>
    </main>
</div>

<script>
const doctorMcpSearch = document.getElementById('doctorMcpSearch');
const doctorMcpRows = Array.from(document.querySelectorAll('.wm-record'));
const doctorMcpEmpty = document.getElementById('doctorMcpEmpty');

if (doctorMcpSearch) {
    doctorMcpSearch.addEventListener('input', function () {
        const query = this.value.trim().toLowerCase();
        let count = 0;

        doctorMcpRows.forEach(function (row) {
            const visible = (row.dataset.search || '').includes(query);
            row.hidden = !visible;

            if (visible) {
                count++;
            }
        });

        if (doctorMcpEmpty && doctorMcpRows.length) {
            doctorMcpEmpty.hidden = count !== 0;
        }
    });
}
</script>
</body>
</html>
