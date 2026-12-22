
<?php
$doctor = $doctor ?? [];
$record = $record ?? $mcpRecord ?? [];
$serviceRecords = $serviceRecords ?? [];
$newborns = $newborns ?? [];
$immunizationRecords = $immunizationRecords ?? [];
$immunizationsByNewborn = $immunizationsByNewborn ?? [];
if (!is_array($newborns)) {
    $newborns = [];
}
if (!is_array($immunizationRecords)) {
    $immunizationRecords = [];
}
if (!is_array($immunizationsByNewborn)) {
    $immunizationsByNewborn = [];
}
$error = $error ?? '';

if (!function_exists('doctorMcpEscape')) {
    function doctorMcpEscape($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('doctorMcpDate')) {
    function doctorMcpDate($value): string
    {
        if (empty($value)) {
            return 'Not recorded';
        }

        $timestamp = strtotime((string) $value);

        return $timestamp === false
            ? 'Not recorded'
            : date('F j, Y', $timestamp);
    }
}

$patientName = trim((string) ($record['full_name'] ?? ''));

if ($patientName === '') {
    $first = trim((string) ($record['fname'] ?? ''));
    $middle = trim((string) ($record['mname'] ?? ''));
    $last = trim((string) ($record['lname'] ?? ''));

    $patientName = trim(
        $last .
        ($last !== '' && $first !== '' ? ', ' : '') .
        $first .
        ($middle !== '' ? ' ' . $middle : '')
    );
}

if ($patientName === '') {
    $patientName = 'Patient Record';
}

$patientId = (string) ($record['patient_id'] ?? '');
$barangay = (string) ($record['barangay'] ?? '');

$serviceGroups = [
    'prenatal' => [
        'title' => 'Prenatal Care',
        'services' => [
            'prenatal_consultation' => 'Prenatal Consultation',
            'prenatal_screening' => 'Prenatal Screening',
            'prenatal_supplements' => 'Prenatal Supplements',
            'prenatal_vaccination' => 'Prenatal Vaccination',
            'prenatal_diagnostics' => 'Prenatal Diagnostics'
        ]
    ],
    'delivery' => [
        'title' => 'Delivery Care',
        'services' => [
            'delivery_care' => 'Delivery Care'
        ]
    ],
    'postpartum' => [
        'title' => 'Postpartum Care',
        'services' => [
            'postpartum_followup' => 'Postpartum Follow-up',
            'postpartum_supplements' => 'Postpartum Supplements',
            'family_planning' => 'Family Planning',
            'lactation_support' => 'Lactation Support',
            'nutrition_counseling' => 'Nutrition Counseling',
            'mental_health_screening' => 'Mental Health Screening'
        ]
    ],
    'emergency' => [
        'title' => 'Emergency Care and Referral',
        'services' => [
            'emergency_stabilization' => 'Emergency Stabilization',
            'emergency_referral' => 'Emergency Referral'
        ]
    ]
];

$vaccineGroups = [
    'At Birth' => [
        ['code' => 'bcg', 'name' => 'BCG', 'doses' => [1], 'ages' => ['At birth']],
        ['code' => 'hepatitis_b', 'name' => 'Hepatitis B (Birth Dose)', 'doses' => [1], 'ages' => ['Within 24 hours of birth']]
    ],
    'Early Infancy' => [
        ['code' => 'pentavalent', 'name' => 'Pentavalent', 'doses' => [1, 2, 3], 'ages' => ['6 weeks', '10 weeks', '14 weeks']],
        ['code' => 'opv', 'name' => 'Oral Polio Vaccine (OPV)', 'doses' => [1, 2, 3], 'ages' => ['6 weeks', '10 weeks', '14 weeks']],
        ['code' => 'pcv', 'name' => 'Pneumococcal Vaccine (PCV)', 'doses' => [1, 2, 3], 'ages' => ['6 weeks', '10 weeks', '14 weeks']]
    ],
    'Later Infancy' => [
        ['code' => 'ipv', 'name' => 'Inactivated Polio Vaccine (IPV)', 'doses' => [1, 2], 'ages' => ['Confirm current DOH schedule', 'Confirm current DOH schedule']],
        ['code' => 'mmr', 'name' => 'Measles, Mumps and Rubella (MMR)', 'doses' => [1, 2], 'ages' => ['Confirm current DOH schedule', 'Confirm current DOH schedule']]
    ]
];

$serviceMap = [];

foreach ($serviceRecords as $serviceRow) {
    $code = (string) ($serviceRow['service_code'] ?? '');

    if ($code !== '') {
        $serviceMap[$code] = $serviceRow;
    }
}

$totalDefinedServices = 0;

foreach ($serviceGroups as $group) {
    $totalDefinedServices += count($group['services']);
}

$availed = 0;
$notApplicable = 0;

foreach ($serviceGroups as $group) {
    foreach ($group['services'] as $code => $label) {
        $status = strtolower(
            (string) ($serviceMap[$code]['service_status'] ?? 'pending')
        );

        if ($status === 'availed') {
            $availed++;
        } elseif ($status === 'not_applicable') {
            $notApplicable++;
        }
    }
}

$pending = max(0, $totalDefinedServices - $availed - $notApplicable);
$applicable = $availed + $pending;

$completion = $applicable > 0
    ? (int) round($availed / $applicable * 100)
    : 0;

$availedSlice = $totalDefinedServices > 0
    ? $availed / $totalDefinedServices * 100
    : 0;

$pendingSlice = $totalDefinedServices > 0
    ? ($availed + $pending) / $totalDefinedServices * 100
    : 0;

$selectedNewbornId = (int) ($_GET['newborn_id'] ?? 0);
$newbornById = [];

foreach ($newborns as $baby) {
    $newbornById[(int) ($baby['newborn_id'] ?? 0)] = $baby;
}

if (!isset($newbornById[$selectedNewbornId])) {
    $selectedNewbornId = $newborns
        ? (int) ($newborns[0]['newborn_id'] ?? 0)
        : 0;
}

$selectedNewborn = $newbornById[$selectedNewbornId] ?? null;

$selectedImmunizations = $immunizationsByNewborn[$selectedNewbornId] ?? [];
if (!is_array($selectedImmunizations)) {
    $selectedImmunizations = [];
}
foreach ($immunizationRecords as $doseRecord) {
    if (is_array($doseRecord) && (int) ($doseRecord['newborn_id'] ?? 0) === $selectedNewbornId) {
        $selectedImmunizations[] = $doseRecord;
    }
}
$immunizationsByKey = [];
foreach ($selectedImmunizations as $doseRecord) {
    if (!is_array($doseRecord)) {
        continue;
    }
    $code = strtolower(trim((string) ($doseRecord['vaccine_code'] ?? $doseRecord['vaccine'] ?? '')));
    $dose = (int) ($doseRecord['dose_number'] ?? $doseRecord['dose'] ?? 1);
    if ($code !== '') {
        $immunizationsByKey[$code . ':' . $dose] = $doseRecord;
    }
}
$knownVaccineCodes = [];
foreach ($vaccineGroups as $vaccines) {
    foreach ($vaccines as $vaccine) {
        $knownVaccineCodes[] = $vaccine['code'];
    }
}
$otherImmunizations = [];
foreach ($selectedImmunizations as $doseRecord) {
    if (!is_array($doseRecord)) {
        continue;
    }
    $code = strtolower(trim((string) ($doseRecord['vaccine_code'] ?? $doseRecord['vaccine'] ?? '')));
    if ($code === '' || !in_array($code, $knownVaccineCodes, true)) {
        $otherImmunizations[] = $doseRecord;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Patient MCP Services | GABAY</title>
<link rel="stylesheet" href="/public/css/doctor.css?v=20261107-2">
<link rel="stylesheet" href="/public/css/doctor-mcp.css">

<style>
.doctor-mcp-detail {
    width: 100%;
    display: flex;
    flex-direction: column;
    gap: 22px;
    color: #263e5b;
}

.doctor-mcp-detail * {
    box-sizing: border-box;
}

.doctor-mcp-detail h1,
.doctor-mcp-detail h2,
.doctor-mcp-detail h3,
.doctor-mcp-detail p {
    margin-top: 0;
}

.doctor-mcp-detail .detail-heading h1 {
    font-size: 30px;
    color: #223b59;
    margin-bottom: 8px;
}

.doctor-mcp-detail .detail-heading p {
    font-size: 14px;
    color: #8190a5;
    margin-bottom: 0;
}

.doctor-mcp-detail .detail-eyebrow {
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 1.2px;
    color: #c25b86;
    text-transform: uppercase;
    margin-bottom: 9px;
}

.doctor-mcp-detail .detail-back {
    display: inline-flex;
    align-items: center;
    text-decoration: none;
    color: #cc477e;
    font-weight: 700;
    font-size: 13px;
    margin-bottom: 15px;
}

.doctor-mcp-detail .detail-card {
    background: #fff;
    border: 1px solid #f0dce5;
    border-radius: 17px;
    padding: 23px;
    min-width: 0;
}

.doctor-mcp-detail .detail-card h2 {
    font-size: 20px;
    margin-bottom: 8px;
    color: #253d5b;
}

.doctor-mcp-detail .detail-muted {
    color: #8492a5;
    font-size: 13px;
    line-height: 1.6;
}

.doctor-mcp-detail .detail-patient {
    display: flex;
    justify-content: space-between;
    gap: 18px;
    align-items: center;
    flex-wrap: wrap;
}

.doctor-mcp-detail .detail-patient-id {
    font-size: 13px;
    color: #8090a3;
    overflow-wrap: anywhere;
}

.doctor-mcp-detail .detail-readonly {
    display: inline-flex;
    padding: 10px 15px;
    background: #fbe7ef;
    border-radius: 10px;
    color: #c5437b;
    font-size: 12px;
    font-weight: 800;
}

.doctor-mcp-detail .detail-chart-layout {
    display: flex;
    align-items: center;
    gap: 35px;
    flex-wrap: wrap;
    margin-top: 22px;
}

.doctor-mcp-detail .detail-donut {
    position: relative;
    width: 205px;
    height: 205px;
    border-radius: 50%;
    flex: none;
    background: conic-gradient(
        #f5a9c6 0 var(--availed),
        #a9d4f5 var(--availed) var(--pending),
        #a6afbd var(--pending) 100%
    );
}

.doctor-mcp-detail .detail-donut:before {
    content: "";
    position: absolute;
    inset: 40px;
    border-radius: 50%;
    background: #fff;
}

.doctor-mcp-detail .detail-donut-center {
    position: absolute;
    inset: 0;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}

.doctor-mcp-detail .detail-donut-center strong {
    font-size: 30px;
    color: #253d5b;
}

.doctor-mcp-detail .detail-donut-center span {
    font-size: 12px;
    color: #8190a3;
}

.doctor-mcp-detail .detail-legend {
    display: grid;
    gap: 17px;
    min-width: 230px;
}

.doctor-mcp-detail .detail-legend-row {
    display: grid;
    grid-template-columns: 12px minmax(110px, 1fr) auto;
    align-items: center;
    gap: 12px;
    font-size: 14px;
    color: #52647d;
}

.doctor-mcp-detail .detail-legend-row strong {
    color: #253d5b;
}

.doctor-mcp-detail .detail-dot {
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.doctor-mcp-detail .detail-dot.availed {
    background: #f5a9c6;
}

.doctor-mcp-detail .detail-dot.pending {
    background: #a9d4f5;
}

.doctor-mcp-detail .detail-dot.notapp {
    background: #a6afbd;
}

.doctor-mcp-detail .detail-stats {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
}

.doctor-mcp-detail .detail-stat {
    padding: 17px;
    background: #fff;
    border: 1px solid #f0dce5;
    border-radius: 13px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.doctor-mcp-detail .detail-stat span {
    color: #8492a5;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
}

.doctor-mcp-detail .detail-stat strong {
    font-size: 26px;
    color: #253d5b;
}

.doctor-mcp-detail .detail-tabs {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    padding-bottom: 13px;
    border-bottom: 1px solid #f0dce5;
}

.doctor-mcp-detail .detail-tab {
    padding: 12px 16px;
    border: 1px solid #efd5e0;
    border-radius: 10px;
    background: #fff;
    color: #405473;
    font: inherit;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.doctor-mcp-detail .detail-tab.active {
    background: #f5a9c6;
    color: #fff;
    border-color: #f5a9c6;
}

.doctor-mcp-detail .detail-panel {
    padding-top: 22px;
}

.doctor-mcp-detail .detail-panel[hidden] {
    display: none;
}

.doctor-mcp-detail .detail-panel h3 {
    color: #253d5b;
    font-size: 18px;
    margin-bottom: 18px;
}

.doctor-mcp-detail .detail-service-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
}

.doctor-mcp-detail .detail-service {
    border: 1px solid #f0dce5;
    border-radius: 13px;
    padding: 18px;
    min-width: 0;
}

.doctor-mcp-detail .detail-service h4 {
    color: #253d5b;
    font-size: 15px;
    margin: 0 0 18px;
}

.doctor-mcp-detail .detail-field {
    margin-bottom: 16px;
}

.doctor-mcp-detail .detail-field label {
    display: block;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 8px;
    color: #344a67;
}

.doctor-mcp-detail .detail-value {
    border: 1px solid #e9dce4;
    background: #fafbfc;
    border-radius: 9px;
    padding: 12px;
    color: #405473;
    font-size: 13px;
    line-height: 1.5;
    min-height: 43px;
    overflow-wrap: anywhere;
    white-space: pre-wrap;
}

.doctor-mcp-detail .detail-status {
    display: inline-block;
    border-radius: 8px;
    padding: 7px 11px;
    font-size: 12px;
    font-weight: 800;
}

.doctor-mcp-detail .detail-status.availed,
.doctor-mcp-detail .detail-status.administered {
    background: #fde7f1;
    color: #a64d74;
}

.doctor-mcp-detail .detail-status.pending {
    background: #e5f3ff;
    color: #396f9a;
}

.doctor-mcp-detail .detail-status.notapp,
.doctor-mcp-detail .detail-status.not_given {
    background: #eef0f3;
    color: #68778b;
}

.doctor-mcp-detail .detail-error {
    padding: 15px 18px;
    border-radius: 10px;
    background: #fff0f3;
    border: 1px solid #ffd4df;
    color: #b42345;
}

.doctor-mcp-detail .detail-baby-picker {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
    margin: 15px 0 20px;
}

.doctor-mcp-detail .detail-baby-picker select {
    padding: 10px 12px;
    border: 1px solid #efd5e0;
    border-radius: 9px;
    background: #fff;
    color: #253d5b;
}

.doctor-mcp-detail .detail-baby-picker button {
    padding: 10px 16px;
    border: 0;
    border-radius: 9px;
    background: #f5a9c6;
    color: #fff;
    font-weight: 700;
    cursor: pointer;
}

.doctor-mcp-detail .detail-vaccine-group {
    margin-top: 24px;
}

.doctor-mcp-detail .detail-vaccine-meta {
    color: #8090a3;
    font-size: 12px;
    margin-bottom: 15px;
}

@media (max-width: 1050px) {
    .doctor-mcp-detail .detail-service-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 750px) {
    .doctor-mcp-detail .detail-stats {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }

    .doctor-mcp-detail .detail-service-grid {
        grid-template-columns: 1fr;
    }

    .doctor-mcp-detail .detail-card {
        padding: 17px;
    }
}
</style>
</head>

<body>
<div class="doctor-layout">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="doctor-main">
        <div class="doctor-main-content">
            <div class="doctor-mcp-detail">

                <header class="detail-heading">
                    <a href="/doctor/mcp" class="detail-back">
                        ← Back to MCP Tracker
                    </a>
                    <p class="detail-eyebrow">
                        PhilHealth Maternity Care Package
                    </p>
                    <h1>Patient MCP Services</h1>
                    <p>Bacolod City Health District - Region VI</p>
                </header>

                <?php if ($error !== ''): ?>
                    <div class="detail-error">
                        <?= doctorMcpEscape($error) ?>
                    </div>
                <?php endif; ?>

                <?php if (empty($record)): ?>
                    <section class="detail-card">
                        <h2>Patient record unavailable</h2>
                        <p class="detail-muted">
                            The selected patient could not be loaded.
                            Return to the MCP Tracker and select a patient.
                        </p>
                    </section>
                <?php else: ?>

                    <section class="detail-card">
                        <div class="detail-patient">
                            <div>
                                <h2><?= doctorMcpEscape($patientName) ?></h2>
                                <div class="detail-patient-id">
                                    Patient ID:
                                    <?= doctorMcpEscape($patientId !== '' ? $patientId : 'Not recorded') ?>
                                    <?php if ($barangay !== ''): ?>
                                        · <?= doctorMcpEscape($barangay) ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="detail-readonly">
                                Doctor View Only
                            </span>
                        </div>
                    </section>

                    <section class="detail-card">
                        <h2>Service Status Breakdown</h2>
                        <p class="detail-muted">
                            Completion: <?= $completion ?>% of applicable services.
                            Not Applicable services are excluded from the
                            completion percentage.
                        </p>

                        <div class="detail-chart-layout">
                            <div
                                class="detail-donut"
                                style="--availed:<?= $availedSlice ?>%;--pending:<?= $pendingSlice ?>%;"
                            >
                                <div class="detail-donut-center">
                                    <strong><?= $completion ?>%</strong>
                                    <span>Complete</span>
                                </div>
                            </div>

                            <div class="detail-legend">
                                <div class="detail-legend-row">
                                    <i class="detail-dot availed"></i>
                                    <span>Availed</span>
                                    <strong><?= $availed ?></strong>
                                </div>
                                <div class="detail-legend-row">
                                    <i class="detail-dot pending"></i>
                                    <span>Pending</span>
                                    <strong><?= $pending ?></strong>
                                </div>
                                <div class="detail-legend-row">
                                    <i class="detail-dot notapp"></i>
                                    <span>Not Applicable</span>
                                    <strong><?= $notApplicable ?></strong>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section class="detail-stats">
                        <div class="detail-stat">
                            <span>Total MCP Services</span>
                            <strong><?= $totalDefinedServices ?></strong>
                        </div>
                        <div class="detail-stat">
                            <span>Availed</span>
                            <strong><?= $availed ?></strong>
                        </div>
                        <div class="detail-stat">
                            <span>Pending</span>
                            <strong><?= $pending ?></strong>
                        </div>
                        <div class="detail-stat">
                            <span>Not Applicable</span>
                            <strong><?= $notApplicable ?></strong>
                        </div>
                    </section>

                    <section class="detail-card">
                        <h2>MCP Service Details</h2>
                        <p class="detail-muted">
                            Review services recorded by healthcare workers.
                            Service statuses, dates, and notes are read-only.
                        </p>

                        <div class="detail-tabs" role="tablist" aria-label="MCP service categories">
                            <?php foreach ($serviceGroups as $groupKey => $group): ?>
                                <button
                                    type="button"
                                    class="detail-tab <?= $groupKey === 'prenatal' ? 'active' : '' ?>"
                                    data-tab="detail-panel-<?= doctorMcpEscape($groupKey) ?>"
                                    aria-selected="<?= $groupKey === 'prenatal' ? 'true' : 'false' ?>"
                                >
                                    <?= doctorMcpEscape($group['title']) ?>
                                </button>
                            <?php endforeach; ?>

                            <button
                                type="button"
                                class="detail-tab"
                                data-tab="detail-panel-immunizations"
                                aria-selected="false"
                            >
                                Newborn Immunizations
                            </button>
                        </div>

                        <?php foreach ($serviceGroups as $groupKey => $group): ?>
                            <div
                                class="detail-panel"
                                id="detail-panel-<?= doctorMcpEscape($groupKey) ?>"
                                <?= $groupKey !== 'prenatal' ? 'hidden' : '' ?>
                            >
                                <h3><?= doctorMcpEscape($group['title']) ?></h3>

                                <div class="detail-service-grid">
                                    <?php foreach ($group['services'] as $code => $label): ?>
                                        <?php
                                        $data = $serviceMap[$code] ?? [];

                                        $status = strtolower(
                                            (string) ($data['service_status'] ?? 'pending')
                                        );

                                        if (!in_array(
                                            $status,
                                            ['availed', 'pending', 'not_applicable'],
                                            true
                                        )) {
                                            $status = 'pending';
                                        }

                                        $statusLabel = match ($status) {
                                            'availed' => 'Availed',
                                            'not_applicable' => 'Not Applicable',
                                            default => 'Pending'
                                        };

                                        $statusClass = $status === 'not_applicable'
                                            ? 'notapp'
                                            : $status;

                                        $notes = trim((string) ($data['notes'] ?? ''));
                                        ?>

                                        <article class="detail-service">
                                            <h4><?= doctorMcpEscape($label) ?></h4>

                                            <div class="detail-field">
                                                <label>Service Status</label>
                                                <span class="detail-status <?= $statusClass ?>">
                                                    <?= doctorMcpEscape($statusLabel) ?>
                                                </span>
                                            </div>

                                            <div class="detail-field">
                                                <label>Service Date</label>
                                                <div class="detail-value"><?= doctorMcpEscape(
                                                    doctorMcpDate($data['service_date'] ?? null)
                                                ) ?></div>
                                            </div>

                                            <div class="detail-field">
                                                <label>Notes</label>
                                                <div class="detail-value"><?= doctorMcpEscape(
                                                    $notes !== '' ? $notes : 'No notes recorded'
                                                ) ?></div>
                                            </div>

                                            <?php if (!empty($data['provider_name'])): ?>
                                                <div class="detail-field">
                                                    <label>Recorded By</label>
                                                    <div class="detail-value"><?= doctorMcpEscape(
                                                        $data['provider_name']
                                                    ) ?></div>
                                                </div>
                                            <?php endif; ?>

                                            <?php if (!empty($data['updated_at'])): ?>
                                                <p class="detail-muted">
                                                    Last Updated:
                                                    <?= doctorMcpEscape($data['updated_at']) ?>
                                                </p>
                                            <?php endif; ?>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div
                            class="detail-panel"
                            id="detail-panel-immunizations"
                            hidden
                        >
                            <h3>Newborn Immunizations</h3>

                            <p class="detail-muted">
                                Immunizations are recorded separately for each baby
                                and do not affect maternal MCP completion.
                                Confirm vaccine schedules with the current DOH guidance.
                            </p>

                            <?php if (empty($newborns)): ?>
                                <p class="detail-muted">
                                    No newborn information was provided for this patient.
                                </p>
                            <?php else: ?>

                                <form
                                    class="detail-baby-picker"
                                    method="get"
                                    action="/doctor/mcp/record"
                                >
                                    <input
                                        type="hidden"
                                        name="patient_id"
                                        value="<?= doctorMcpEscape($patientId) ?>"
                                    >

                                    <label for="doctorMcpBaby">
                                        <strong>Select Baby</strong>
                                    </label>

                                    <select
                                        name="newborn_id"
                                        id="doctorMcpBaby"
                                    >
                                        <?php foreach ($newborns as $baby): ?>
                                            <option
                                                value="<?= (int) ($baby['newborn_id'] ?? 0) ?>"
                                                <?= (int) ($baby['newborn_id'] ?? 0) === $selectedNewbornId ? 'selected' : '' ?>
                                            >
                                                <?= doctorMcpEscape(
                                                    ($baby['fname'] ?? '') !== ''
                                                        ? $baby['fname']
                                                        : 'Baby #' . ($baby['newborn_id'] ?? '')
                                                ) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="submit">View Baby</button>
                                </form>

                                <?php if ($selectedNewborn): ?>
                                    <?php foreach ($vaccineGroups as $vaccineGroupTitle => $vaccines): ?>
                                        <section class="detail-vaccine-group">
                                            <h3><?= doctorMcpEscape($vaccineGroupTitle) ?></h3>

                                            <div class="detail-service-grid">
                                                <?php foreach ($vaccines as $vaccine): ?>
                                                    <?php foreach ($vaccine['doses'] as $index => $dose): ?>
                                                        <?php
                                                        $key = $vaccine['code'] . ':' . $dose;
                                                        $immunization = $immunizationsByKey[$key] ?? [];
                                                        $status = strtolower((string) ($immunization['status'] ?? $immunization['dose_status'] ?? 'pending'));

                                                        $statusLabel = match ($status) {
                                                            'administered' => 'Administered',
                                                            'not_given' => 'Not Given',
                                                            default => 'Pending'
                                                        };

                                                        $statusClass = in_array(
                                                            $status,
                                                            ['administered', 'not_given'],
                                                            true
                                                        ) ? $status : 'pending';

                                                        $doseNotes = trim(
                                                            (string) ($immunization['notes'] ?? '')
                                                        );
                                                        ?>

                                                        <article class="detail-service">
                                                            <h4>
                                                                <?= doctorMcpEscape($vaccine['name']) ?>
                                                                · Dose <?= (int) $dose ?>
                                                            </h4>

                                                            <p class="detail-vaccine-meta">
                                                                Suggested age:
                                                                <?= doctorMcpEscape(
                                                                    $vaccine['ages'][$index] ?? 'Check local schedule'
                                                                ) ?>
                                                            </p>

                                                            <div class="detail-field">
                                                                <label>Status</label>
                                                                <span class="detail-status <?= $statusClass ?>">
                                                                    <?= doctorMcpEscape($statusLabel) ?>
                                                                </span>
                                                            </div>

                                                            <div class="detail-field">
                                                                <label>Date Administered</label>
                                                                <div class="detail-value"><?= doctorMcpEscape(
                                                                    doctorMcpDate($immunization['date_administered'] ?? $immunization['administered_at'] ?? $immunization['immunization_date'] ?? null)
                                                                ) ?></div>
                                                            </div>

                                                            <div class="detail-field">
                                                                <label>Batch Number</label>
                                                                <div class="detail-value"><?= doctorMcpEscape(
                                                                    $immunization['batch_number'] ?? $immunization['lot_number'] ?? 'Not recorded'
                                                                ) ?></div>
                                                            </div>

                                                            <?php if (!empty($immunization['provider_name'])): ?>
                                                                <div class="detail-field">
                                                                    <label>Healthcare Provider</label>
                                                                    <div class="detail-value"><?= doctorMcpEscape($immunization['provider_name']) ?></div>
                                                                </div>
                                                            <?php endif; ?>

                                                            <div class="detail-field">
                                                                <label>Notes</label>
                                                                <div class="detail-value"><?= doctorMcpEscape(
                                                                    $doseNotes !== '' ? $doseNotes : 'No notes recorded'
                                                                ) ?></div>
                                                            </div>
                                                        </article>
                                                    <?php endforeach; ?>
                                                <?php endforeach; ?>
                                            </div>
                                        </section>
                                    <?php endforeach; ?>

                                    <?php if ($otherImmunizations): ?>
                                        <section class="detail-vaccine-group">
                                            <h3>Additional Recorded Immunizations</h3>
                                            <div class="detail-service-grid">
                                                <?php foreach ($otherImmunizations as $doseRecord): ?>
                                                    <?php
                                                    $vaccineName = trim((string) ($doseRecord['vaccine_name'] ?? $doseRecord['vaccine_code'] ?? $doseRecord['vaccine'] ?? 'Recorded Vaccine'));
                                                    $vaccineName = ucwords(str_replace('_', ' ', $vaccineName));
                                                    $doseNumber = (int) ($doseRecord['dose_number'] ?? $doseRecord['dose'] ?? 1);
                                                    $doseStatus = strtolower((string) ($doseRecord['status'] ?? $doseRecord['dose_status'] ?? 'pending'));
                                                    $doseStatusLabel = match ($doseStatus) {
                                                        'administered', 'completed', 'given' => 'Administered',
                                                        'not_given' => 'Not Given',
                                                        default => 'Pending'
                                                    };
                                                    $doseStatusClass = $doseStatusLabel === 'Administered' ? 'administered' : ($doseStatusLabel === 'Not Given' ? 'not_given' : 'pending');
                                                    ?>
                                                    <article class="detail-service">
                                                        <h4><?= doctorMcpEscape($vaccineName) ?> · Dose <?= $doseNumber ?></h4>
                                                        <div class="detail-field">
                                                            <label>Status</label>
                                                            <span class="detail-status <?= $doseStatusClass ?>"><?= doctorMcpEscape($doseStatusLabel) ?></span>
                                                        </div>
                                                        <div class="detail-field">
                                                            <label>Date Administered</label>
                                                            <div class="detail-value"><?= doctorMcpEscape(doctorMcpDate($doseRecord['date_administered'] ?? $doseRecord['administered_at'] ?? $doseRecord['immunization_date'] ?? null)) ?></div>
                                                        </div>
                                                        <div class="detail-field">
                                                            <label>Batch Number</label>
                                                            <div class="detail-value"><?= doctorMcpEscape($doseRecord['batch_number'] ?? $doseRecord['lot_number'] ?? 'Not recorded') ?></div>
                                                        </div>
                                                        <?php if (!empty($doseRecord['provider_name'])): ?>
                                                            <div class="detail-field">
                                                                <label>Healthcare Provider</label>
                                                                <div class="detail-value"><?= doctorMcpEscape($doseRecord['provider_name']) ?></div>
                                                            </div>
                                                        <?php endif; ?>
                                                        <div class="detail-field">
                                                            <label>Notes</label>
                                                            <div class="detail-value"><?= doctorMcpEscape($doseRecord['notes'] ?? 'No notes recorded') ?></div>
                                                        </div>
                                                    </article>
                                                <?php endforeach; ?>
                                            </div>
                                        </section>
                                    <?php endif; ?>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    </section>

                    <p class="detail-muted">
                        MCP service statuses reflect documented healthcare services
                        and do not automatically establish PhilHealth claim eligibility.
                    </p>

                <?php endif; ?>

                <footer class="doctor-footer">
                    <span>GABAY Postnatal Care &amp; MCP Management System</span>
                    <span>Doctor Portal</span>
                </footer>

            </div>
        </div>
    </main>
</div>

<script>
const detailTabs = document.querySelectorAll('.detail-tab');
const detailPanels = document.querySelectorAll('.detail-panel');
const newbornSelected = new URLSearchParams(window.location.search).has('newborn_id');

if (newbornSelected) {
    detailTabs.forEach(function (tab) {
        const active = tab.dataset.tab === 'detail-panel-immunizations';
        tab.classList.toggle('active', active);
        tab.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    detailPanels.forEach(function (panel) {
        panel.hidden = panel.id !== 'detail-panel-immunizations';
    });
}

detailTabs.forEach(function (tab) {
    tab.addEventListener('click', function () {
        const target = tab.dataset.tab;

        detailTabs.forEach(function (item) {
            const active = item === tab;

            item.classList.toggle('active', active);
            item.setAttribute('aria-selected', active ? 'true' : 'false');
        });

        detailPanels.forEach(function (panel) {
            panel.hidden = panel.id !== target;
        });
    });
});
</script>
</body>
</html>
