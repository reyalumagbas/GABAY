<?php
require_once __DIR__ . '/icons.php';

$active_page = 'mcp-tracker';
$page_title = 'Maternity Care Package (MCP) Services Tracker';
$page_subtitle = 'Bacolod City Health District - Region VI';

$records = $mcpData ?? [];
$selectedMother = $selectedMother ?? null;
$serviceRecords = $serviceRecords ?? [];
$csrfToken = $csrfToken ?? '';
$saved = $saved ?? false;
$error = $error ?? '';
$newborns = $newborns ?? [];
$immunizationRecords = $immunizationRecords ?? [];
$selectedNewbornId = (int)($_GET['newborn_id'] ?? 0);
$newbornById = [];
foreach ($newborns as $baby) {
    $newbornById[(int)($baby['newborn_id'] ?? 0)] = $baby;
}
if (!isset($newbornById[$selectedNewbornId])) {
    $selectedNewbornId = $newborns ? (int)($newborns[0]['newborn_id'] ?? 0) : 0;
}
$selectedNewborn = $newbornById[$selectedNewbornId] ?? null;
$immunizationsByKey = [];
foreach ($immunizationRecords as $doseRecord) {
    if ((int)($doseRecord['newborn_id'] ?? 0) !== $selectedNewbornId) continue;
    $immunizationsByKey[($doseRecord['vaccine_code'] ?? '') . ':' . (int)($doseRecord['dose_number'] ?? 0)] = $doseRecord;
}
$vaccineGroups = [
    'At Birth' => [
        ['code' => 'bcg', 'name' => 'BCG', 'doses' => [1], 'ages' => ['At birth']],
        ['code' => 'hepatitis_b', 'name' => 'Hepatitis B (Birth Dose)', 'doses' => [1], 'ages' => ['Within 24 hours of birth']]
    ],
    'Early Infancy' => [
        ['code' => 'pentavalent', 'name' => 'Pentavalent', 'doses' => [1,2,3], 'ages' => ['6 weeks','10 weeks','14 weeks']],
        ['code' => 'opv', 'name' => 'Oral Polio Vaccine (OPV)', 'doses' => [1,2,3], 'ages' => ['6 weeks','10 weeks','14 weeks']],
        ['code' => 'pcv', 'name' => 'Pneumococcal Vaccine (PCV)', 'doses' => [1,2,3], 'ages' => ['6 weeks','10 weeks','14 weeks']]
    ],
    'Later Infancy' => [
        ['code' => 'ipv', 'name' => 'Inactivated Polio Vaccine (IPV)', 'doses' => [1,2], 'ages' => ['Confirm current DOH schedule','Confirm current DOH schedule']],
        ['code' => 'mmr', 'name' => 'Measles, Mumps and Rubella (MMR)', 'doses' => [1,2], 'ages' => ['Confirm current DOH schedule','Confirm current DOH schedule']]
    ]
];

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

$servicesByCode = [];
foreach ($serviceRecords as $service) {
    $servicesByCode[$service['service_code']] = $service;
}

$overallMcpCounts = ['Completed' => 0, 'In Progress' => 0, 'Pending' => 0];
foreach ($records as $mcpRow) {
    $status = $mcpRow['mcp_overall_status'] ?? 'Pending';
    if (isset($overallMcpCounts[$status])) $overallMcpCounts[$status]++;
}
$expectedServiceCount = 14;
$individualServiceCounts = ['Availed' => 0, 'Pending' => $expectedServiceCount, 'Not Applicable' => 0];
foreach ($serviceRecords as $serviceRow) {
    $serviceStatus = $serviceRow['service_status'] ?? 'pending';
    $individualServiceCounts['Pending'] = max(0, $individualServiceCounts['Pending'] - 1);
    if ($serviceStatus === 'availed') $individualServiceCounts['Availed']++;
    elseif ($serviceStatus === 'not_applicable') $individualServiceCounts['Not Applicable']++;
    else $individualServiceCounts['Pending']++;
}
$individualApplicable = $individualServiceCounts['Availed'] + $individualServiceCounts['Pending'];
$individualCompletion = $individualApplicable > 0 ? (int) round(($individualServiceCounts['Availed'] / $individualApplicable) * 100) : 0;

function mcp_escape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function mcp_status_label(string $status): string
{
    return match ($status) {
        'availed' => 'Availed',
        'pending' => 'Pending',
        'not_applicable' => 'Not Applicable',
        default => 'Not Recorded'
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= mcp_escape($page_title) ?> · GABAY</title>
<link rel="stylesheet" href="/public/css/dashboard.css">
<link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">
<style>
.mcp-page{display:flex;flex-direction:column;gap:20px}
.mcp-notice{padding:14px 18px;border-radius:10px;background:#eaf8f0;color:#26704b;font-weight:600}
.mcp-notice.error{background:#fff0f2;color:#b42345}
.mcp-table-wrap{width:100%;overflow-x:auto}
.mcp-table{width:100%}
.mcp-action{display:inline-block;padding:9px 14px;border-radius:9px;background:#fce6ef;color:#c73573;text-decoration:none;font-weight:600;white-space:nowrap}
.mcp-action:hover{background:#f8d4e3}
.mcp-selected{border:1px solid #f3d9e5;background:#fff9fc;border-radius:13px;padding:20px}
.mcp-selected h3{margin:0 0 8px;color:#273d5c}
.mcp-selected p{margin:5px 0}
.mcp-heading{margin:0 0 18px;font-size:18px;color:#273d5c}
.mcp-tabs{display:flex;flex-wrap:wrap;gap:9px;border-bottom:1px solid #f1dce6;padding-bottom:12px}
.mcp-tab{border:1px solid #f0d5e2;border-radius:10px;background:#fff;color:#485671;font:inherit;font-weight:600;padding:11px 16px;cursor:pointer}
.mcp-tab:hover{background:#fff3f8}
.mcp-tab[aria-selected="true"]{background:#e34d8b;color:#fff;border-color:#e34d8b}
.mcp-panel[hidden]{display:none!important}
.mcp-panel{padding-top:20px}
.mcp-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:16px}
.mcp-service{border:1px solid #f0dce5;border-radius:12px;background:#fff;padding:18px;min-width:0}
.mcp-service h4{margin:0 0 14px;font-size:15px;color:#273d5c}
.mcp-field{display:flex;flex-direction:column;gap:6px;margin-bottom:13px}
.mcp-field label{font-size:13px;font-weight:600;color:#43516a}
.mcp-field select,.mcp-field input,.mcp-field textarea{box-sizing:border-box;width:100%;padding:10px 12px;border:1px solid #e8d6df;border-radius:8px;background:#fff;font:inherit;color:#273d5c}
.mcp-field textarea{min-height:78px;resize:vertical}
.mcp-save{width:100%;border:0;border-radius:9px;padding:11px 14px;background:#e34d8b;color:#fff;font:inherit;font-weight:600;cursor:pointer}
.mcp-save:hover{background:#c93472}
.mcp-meta{margin:12px 0 0;color:#7a8190;font-size:12px;line-height:1.6}
.mcp-note{color:#738096;font-size:13px;line-height:1.6}
.mcp-section-card{padding:20px}
.mcp-baby-picker{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin:14px 0 20px}
.mcp-baby-picker select{max-width:400px;padding:10px;border:1px solid #efd5e2;border-radius:9px;background:#fff;color:#273d5c}
.mcp-vaccine-group{margin:20px 0}
.mcp-vaccine-group h4{color:#273d5c;margin:0 0 12px}
.mcp-immunization-note{padding:13px 15px;border-radius:10px;background:#fff4f8;color:#6b5261;font-size:13px;line-height:1.6}
.mcp-vaccine-meta{font-size:12px;color:#69768a;margin:0 0 12px}
.mcp-chart-card{border:1px solid #e9e1e6;border-radius:13px;background:#fff;padding:20px;margin-bottom:20px}
.mcp-chart-title{margin:0 0 5px;color:#273d5c;font-size:17px}
.mcp-chart-subtitle{margin:0 0 18px;color:#738096;font-size:13px}
.mcp-chart-layout{display:flex;align-items:center;gap:28px;flex-wrap:wrap}
.mcp-pie {
    width: 190px;
    height: 190px;
    flex: 0 0 190px;
    border-radius: 50%;
    background: conic-gradient(
        #f5a9c6 0 var(--completed),
        #a9d4f5 var(--completed) var(--progress),
        #a6afbd var(--progress) 100%
    );
    position: relative;
}
.mcp-pie:after{content:'';position:absolute;inset:35px;border-radius:50%;background:#fff}
.mcp-pie-center{position:absolute;z-index:1;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;color:#273d5c;font-weight:800;font-size:24px}
.mcp-pie-center small{font-size:11px;font-weight:600;color:#738096}
.mcp-chart-legend{display:grid;gap:12px;min-width:190px}
.mcp-chart-legend div{display:flex;align-items:center;gap:9px;color:#526078;font-size:13px}
.mcp-chart-dot{width:11px;height:11px;border-radius:50%;display:inline-block;flex:0 0 11px}
.mcp-chart-dot.completed { background: #f5a9c6; }
.mcp-chart-dot.progress { background: #a9d4f5; }
.mcp-chart-dot.pending { background: #a6afbd; }
.mcp-chart-dot.availed { background: #f5a9c6; }
.mcp-chart-dot.notapp { background: #a6afbd; }
.mcp-chart-legend strong{margin-left:auto;color:#273d5c}
@media(max-width:700px){.mcp-grid{grid-template-columns:1fr}.mcp-service,.mcp-section-card{padding:14px}.mcp-tab{flex:1 1 140px}}
</style>
</head>
<body>
<div class="app-shell">
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="content">
<?php require __DIR__ . '/topbar.php'; ?>
<div class="mcp-page">

<div class="info-banner">
    <span class="info-icon"><?= svg_icon('shield', 16, 1.8) ?></span>
    <div>
        <h3>Maternity Care Package (MCP) Services Tracker</h3>
        <p>Record prenatal, delivery, postpartum, and emergency-related maternal healthcare services. Recorded services do not automatically establish claim eligibility.</p>
    </div>
</div>

<section class="mcp-chart-card" aria-label="Overall MCP status chart">
    <h3 class="mcp-chart-title">Overall MCP Status</h3>
    <p class="mcp-chart-subtitle">One status per mother, based on recorded applicable services.</p>
    <?php $overallTotal = array_sum($overallMcpCounts); $overallCompletedPct = $overallTotal ? $overallMcpCounts['Completed'] / $overallTotal * 100 : 0; $overallProgressPct = $overallTotal ? ($overallMcpCounts['Completed'] + $overallMcpCounts['In Progress']) / $overallTotal * 100 : 0; ?>
    <div class="mcp-chart-layout">
        <div class="mcp-pie" style="--completed:<?= $overallCompletedPct ?>%;--progress:<?= $overallProgressPct ?>%;"><div class="mcp-pie-center"><?= $overallTotal ?><small>Mothers</small></div></div>
        <div class="mcp-chart-legend">
            <div><i class="mcp-chart-dot completed"></i>Completed <strong><?= (int)$overallMcpCounts['Completed'] ?></strong></div>
            <div><i class="mcp-chart-dot progress"></i>In Progress <strong><?= (int)$overallMcpCounts['In Progress'] ?></strong></div>
            <div><i class="mcp-chart-dot pending"></i>Pending <strong><?= (int)$overallMcpCounts['Pending'] ?></strong></div>
        </div>
    </div>
</section>

<?php if ($saved): ?>
<div class="mcp-notice" role="status">MCP service saved successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['immunization_saved'])): ?>
<div class="mcp-notice" role="status">Newborn immunization saved successfully.</div>
<?php endif; ?>
<?php if (isset($_GET['immunization_error'])): ?>
<div class="mcp-notice error" role="alert">Unable to save the immunization. Check the vaccine, dose, status and administration date.</div>
<?php endif; ?>
<?php if ($error !== ''): ?>
<div class="mcp-notice error" role="alert">
    <?= $error === 'validation' ? 'Please check the selected status, service date, and required fields.' : 'Unable to save the MCP service. Please try again.' ?>
</div>
<?php endif; ?>

<section class="card table-card">
<h3 class="mcp-heading">Mother Records</h3>
<div class="mcp-table-wrap">
<table class="mcp-table">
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
<tbody>
<?php if (!$records): ?>
<tr><td colspan="7">No mother records found.</td></tr>
<?php else: foreach ($records as $row): ?>
<tr>
    <td class="mother-id-cell">
        <span class="mother-name"><?= mcp_escape($row['full_name'] ?? '') ?></span>
        <span class="mother-sub"><?= mcp_escape($row['patient_id'] ?? '') ?></span>
    </td>
    <td><?= (int)($row['prenatal_visits'] ?? 0) ?> recorded</td>
    <td><?= mcp_escape(!empty($row['delivery_facility']) ? $row['delivery_facility'] : 'Not documented') ?></td>
    <td><?= (int)($row['postnatal_visits'] ?? 0) ?> recorded</td>
    <td><?= mcp_escape(ucwords(str_replace('_', ' ', $row['newborn_care_status'] ?? 'Not documented'))) ?></td>
    <td><?= (int)($row['services_availed'] ?? 0) ?> availed / <?= (int)($row['services_recorded'] ?? 0) ?> recorded</td>
    <td><a class="mcp-action" href="/mcp-tracker?mother_id=<?= (int)$row['mother_id'] ?>#mcp-editor">View Services</a></td>
</tr>
<?php endforeach; endif; ?>
</tbody>
</table>
</div>
</section>

<?php if ($selectedMother): ?>
<section class="mcp-selected" id="mcp-editor">
    <h3><?= mcp_escape($selectedMother['full_name'] ?? '') ?></h3>
    <p>Patient ID: <strong><?= mcp_escape($selectedMother['patient_id'] ?? '') ?></strong></p>
    <p>Documentation Status: <strong>Not Assessed</strong></p>
    <p class="mcp-note">Newborn care is documented separately. Service statuses describe recorded care, not claim approval.</p>
</section>

<section class="mcp-chart-card" aria-label="Individual mother service breakdown">
    <h3 class="mcp-chart-title">Service Status Breakdown</h3>
    <p class="mcp-chart-subtitle">Completion: <?= $individualCompletion ?>% of applicable recorded services</p>
    <?php $individualTotal = array_sum($individualServiceCounts); $individualAvailedPct = $individualTotal ? $individualServiceCounts['Availed'] / $individualTotal * 100 : 0; $individualPendingPct = $individualTotal ? ($individualServiceCounts['Availed'] + $individualServiceCounts['Pending']) / $individualTotal * 100 : 0; ?>
    <div class="mcp-chart-layout">
        <div class="mcp-pie" style="--completed:<?= $individualAvailedPct ?>%;--progress:<?= $individualPendingPct ?>%;"><div class="mcp-pie-center"><?= $individualCompletion ?>%<small>Complete</small></div></div>
        <div class="mcp-chart-legend">
            <div><i class="mcp-chart-dot availed"></i>Availed <strong><?= (int)$individualServiceCounts['Availed'] ?></strong></div>
            <div><i class="mcp-chart-dot progress"></i>Pending <strong><?= (int)$individualServiceCounts['Pending'] ?></strong></div>
            <div><i class="mcp-chart-dot notapp"></i>Not Applicable <strong><?= (int)$individualServiceCounts['Not Applicable'] ?></strong></div>
        </div>
    </div>
</section>

<section class="card mcp-section-card">
<div class="mcp-tabs" role="tablist" aria-label="MCP service categories">
<?php foreach ($serviceGroups as $groupKey => $group): ?>
<button type="button" class="mcp-tab" role="tab"
    id="mcp-tab-<?= mcp_escape($groupKey) ?>"
    aria-controls="mcp-panel-<?= mcp_escape($groupKey) ?>"
    aria-selected="<?= $groupKey === 'prenatal' ? 'true' : 'false' ?>"
    tabindex="<?= $groupKey === 'prenatal' ? '0' : '-1' ?>"
    data-mcp-tab="<?= mcp_escape($groupKey) ?>">
    <?= mcp_escape($group['title']) ?>
</button>
<?php endforeach; ?>
<button type="button" class="mcp-tab" role="tab" id="mcp-tab-immunizations" aria-controls="mcp-panel-immunizations" aria-selected="false" tabindex="-1" data-mcp-tab="immunizations">Newborn Immunizations</button>
</div>

<div class="mcp-panel" id="mcp-panel-immunizations" role="tabpanel" aria-labelledby="mcp-tab-immunizations" hidden>
<h3 class="mcp-heading">Newborn Immunizations</h3>
<p class="mcp-immunization-note">Vaccinations are recorded separately for each baby and do not affect maternal MCP service progress. Confirm vaccine timing and catch-up guidance with the health center's current DOH schedule. Only mark a dose administered after verifying that it was given.</p>
<?php if (!$newborns): ?>
<p class="mcp-note">No newborn record is linked to this mother. Register the newborn first.</p>
<?php else: ?>
<form class="mcp-baby-picker" method="get" action="/mcp-tracker">
<input type="hidden" name="mother_id" value="<?= (int)$selectedMother['mother_id'] ?>">
<label for="mcp-newborn-select"><strong>Select Baby</strong></label>
<select name="newborn_id" id="mcp-newborn-select" required>
<?php foreach ($newborns as $baby): ?>
<option value="<?= (int)$baby['newborn_id'] ?>" <?= (int)$baby['newborn_id'] === $selectedNewbornId ? 'selected' : '' ?>><?= mcp_escape(($baby['fname'] ?: 'Baby #' . $baby['newborn_id']) . ' · Born ' . ($baby['birth_date'] ?: 'Date not recorded')) ?></option>
<?php endforeach; ?>
</select>
<button class="mcp-save" style="width:auto" type="submit">View Baby</button>
</form>
<?php if ($selectedNewborn): ?>
<?php foreach ($vaccineGroups as $vaccineGroupTitle => $vaccines): ?>
<section class="mcp-vaccine-group">
<h4><?= mcp_escape($vaccineGroupTitle) ?></h4>
<div class="mcp-grid">
<?php foreach ($vaccines as $vaccine): foreach ($vaccine['doses'] as $index => $dose): ?>
<?php
$key = $vaccine['code'] . ':' . $dose;
$immunization = $immunizationsByKey[$key] ?? [];
$immunizationStatus = $immunization['status'] ?? 'pending';
?>
<form class="mcp-service" method="post" action="/mcp-tracker/immunization/save">
<h4><?= mcp_escape($vaccine['name']) ?> · Dose <?= (int)$dose ?></h4>
<p class="mcp-vaccine-meta">Suggested age: <?= mcp_escape($vaccine['ages'][$index] ?? 'Check local schedule') ?></p>
<input type="hidden" name="csrf_token" value="<?= mcp_escape($csrfToken) ?>">
<input type="hidden" name="mother_id" value="<?= (int)$selectedMother['mother_id'] ?>">
<input type="hidden" name="newborn_id" value="<?= (int)$selectedNewbornId ?>">
<input type="hidden" name="vaccine_code" value="<?= mcp_escape($vaccine['code']) ?>">
<input type="hidden" name="dose_number" value="<?= (int)$dose ?>">
<div class="mcp-field"><label for="vstatus_<?= mcp_escape($key) ?>">Status</label>
<select name="status" id="vstatus_<?= mcp_escape($key) ?>" required>
<option value="pending" <?= $immunizationStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
<option value="administered" <?= $immunizationStatus === 'administered' ? 'selected' : '' ?>>Administered</option>
<option value="not_given" <?= $immunizationStatus === 'not_given' ? 'selected' : '' ?>>Not Given</option>
</select></div>
<div class="mcp-field"><label for="vdate_<?= mcp_escape($key) ?>">Date Administered</label>
<input type="date" name="date_administered" id="vdate_<?= mcp_escape($key) ?>" max="<?= date('Y-m-d') ?>" value="<?= mcp_escape($immunization['date_administered'] ?? '') ?>"></div>
<div class="mcp-field"><label for="vbatch_<?= mcp_escape($key) ?>">Batch Number</label>
<input type="text" name="batch_number" id="vbatch_<?= mcp_escape($key) ?>" maxlength="100" value="<?= mcp_escape($immunization['batch_number'] ?? '') ?>"></div>
<div class="mcp-field"><label for="vnotes_<?= mcp_escape($key) ?>">Notes</label>
<textarea name="notes" id="vnotes_<?= mcp_escape($key) ?>" maxlength="2000"><?= mcp_escape($immunization['notes'] ?? '') ?></textarea></div>
<button type="submit" class="mcp-save"><?= $immunization ? 'Update Dose' : 'Save Dose' ?></button>
<?php if ($immunization): ?>
<p class="mcp-meta">Last updated: <?= mcp_escape($immunization['updated_at'] ?? 'Not recorded') ?></p>
<?php endif; ?>
</form>
<?php endforeach; endforeach; ?>
</div>
</section>
<?php endforeach; ?>
<?php endif; ?>
<?php endif; ?>
</div>

<?php foreach ($serviceGroups as $groupKey => $group): ?>
<div class="mcp-panel" id="mcp-panel-<?= mcp_escape($groupKey) ?>"
    role="tabpanel" aria-labelledby="mcp-tab-<?= mcp_escape($groupKey) ?>"
    <?= $groupKey !== 'prenatal' ? 'hidden' : '' ?>>
<h3 class="mcp-heading"><?= mcp_escape($group['title']) ?></h3>
<div class="mcp-grid">
<?php foreach ($group['services'] as $code => $label): ?>
<?php
$record = $servicesByCode[$code] ?? [];
$status = (string)($record['service_status'] ?? 'pending');
$isRecorded = !empty($record);
?>
<form class="mcp-service" method="post" action="/mcp-tracker/save">
<h4><?= mcp_escape($label) ?></h4>
<input type="hidden" name="csrf_token" value="<?= mcp_escape($csrfToken) ?>">
<input type="hidden" name="mother_id" value="<?= (int)$selectedMother['mother_id'] ?>">
<input type="hidden" name="service_code" value="<?= mcp_escape($code) ?>">
<div class="mcp-field">
<label for="status_<?= mcp_escape($code) ?>">Service Status</label>
<select id="status_<?= mcp_escape($code) ?>" name="service_status" required>
<option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
<option value="availed" <?= $status === 'availed' ? 'selected' : '' ?>>Availed</option>
<option value="not_applicable" <?= $status === 'not_applicable' ? 'selected' : '' ?>>Not Applicable</option>
</select>
</div>
<div class="mcp-field">
<label for="date_<?= mcp_escape($code) ?>">Service Date</label>
<input type="date" id="date_<?= mcp_escape($code) ?>" name="service_date"
    value="<?= mcp_escape($record['service_date'] ?? '') ?>" max="<?= date('Y-m-d') ?>">
</div>
<div class="mcp-field">
<label for="notes_<?= mcp_escape($code) ?>">Notes</label>
<textarea id="notes_<?= mcp_escape($code) ?>" name="notes" maxlength="5000" placeholder="Enter service notes"><?= mcp_escape($record['notes'] ?? '') ?></textarea>
</div>
<button type="submit" class="mcp-save"><?= $isRecorded ? 'Update Service' : 'Save Service' ?></button>
<?php if ($isRecorded): ?>
<p class="mcp-meta">
Current Status: <?= mcp_escape(mcp_status_label($status)) ?>
<?php if (!empty($record['provider_name'])): ?>
<br>Recorded By: <?= mcp_escape($record['provider_name']) ?>
<?php endif; ?>
<?php if (!empty($record['updated_at'])): ?>
<br>Last Updated: <?= mcp_escape($record['updated_at']) ?>
<?php endif; ?>
</p>
<?php else: ?>
<p class="mcp-meta">No service record entered yet.</p>
<?php endif; ?>
</form>
<?php endforeach; ?>
</div>
</div>
<?php endforeach; ?>
</section>
<?php else: ?>
<section class="card mcp-section-card">
<p>Select <strong>View Services</strong> beside a mother to open her MCP service checklist.</p>
</section>
<?php endif; ?>

</div>
</main>
</div>
<script>
(function () {
    const tabs = Array.from(document.querySelectorAll('[data-mcp-tab]'));
    if (!tabs.length) return;
    const keys = tabs.map(tab => tab.dataset.mcpTab);
    const serviceToGroup = <?= json_encode(array_reduce(array_keys($serviceGroups), function ($carry, $key) use ($serviceGroups) {
        foreach (array_keys($serviceGroups[$key]['services']) as $code) {
            $carry[$code] = $key;
        }
        return $carry;
    }, []), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    const selectedKey = sessionStorage.getItem('gabay_mcp_tab');
    const initial = keys.includes(selectedKey) ? selectedKey : 'prenatal';

    function activate(key, focus) {
        if (!keys.includes(key)) return;
        tabs.forEach(tab => {
            const active = tab.dataset.mcpTab === key;
            tab.setAttribute('aria-selected', active ? 'true' : 'false');
            tab.tabIndex = active ? 0 : -1;
            const panel = document.getElementById('mcp-panel-' + tab.dataset.mcpTab);
            if (panel) panel.hidden = !active;
            if (active && focus) tab.focus();
        });
        try { sessionStorage.setItem('gabay_mcp_tab', key); } catch (e) {}
    }

    activate(initial, false);
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activate(tab.dataset.mcpTab, false));
        tab.addEventListener('keydown', event => {
            let next = index;
            if (event.key === 'ArrowRight') next = (index + 1) % tabs.length;
            else if (event.key === 'ArrowLeft') next = (index - 1 + tabs.length) % tabs.length;
            else if (event.key === 'Home') next = 0;
            else if (event.key === 'End') next = tabs.length - 1;
            else return;
            event.preventDefault();
            activate(tabs[next].dataset.mcpTab, true);
        });
    });
    document.querySelectorAll('form[action="/mcp-tracker/immunization/save"]').forEach(form => {
        form.addEventListener('submit', () => { try { sessionStorage.setItem('gabay_mcp_tab', 'immunizations'); } catch (e) {} });
    });
    document.querySelectorAll('.mcp-service').forEach(form => {
        form.addEventListener('submit', () => {
            const code = form.querySelector('[name="service_code"]')?.value;
            const key = code ? serviceToGroup[code] : null;
            if (key) {
                try { sessionStorage.setItem('gabay_mcp_tab', key); } catch (e) {}
            }
        });
    });
})();
</script>
</body>
</html>
