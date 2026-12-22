<?php $reportRole = 'worker'; ?>
<?php
$reportData = $reportData ?? [];
$period = $period ?? 'daily';
$startDate = $startDate ?? date('Y-m-d');
$endDate = $endDate ?? $startDate;
$appointments = $reportData['appointments'] ?? [];
$services = $reportData['services'] ?? [];
$e = static fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$rangeLabel = $startDate === $endDate ? date('F j, Y', strtotime($startDate)) : date('M j, Y', strtotime($startDate)) . ' – ' . date('M j, Y', strtotime($endDate));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Reports | GABAY</title>
<?php if (($reportRole ?? 'worker') === 'doctor'): ?>
<link rel="stylesheet" href="/public/css/doctor.css?v=20261107-2">
<?php else: ?>
<link rel="stylesheet" href="/public/css/dashboard.css">
<link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">
<?php endif; ?>
<style>
.report-wrap{display:grid;gap:20px}.report-filter,.report-card{background:#fff;border:1px solid #eadde3;border-radius:16px;padding:20px;box-shadow:0 4px 14px rgba(80,40,55,.04)}
.report-filter form{display:flex;flex-wrap:wrap;align-items:end;gap:12px}.report-field{display:flex;flex-direction:column;gap:6px;min-width:155px}.report-field label{font-size:12px;font-weight:700;color:#795365}.report-field select,.report-field input{height:42px;border:1px solid #dfcbd4;border-radius:9px;padding:0 11px;background:#fff;color:#44313a}.report-btn{height:42px;border:0;border-radius:9px;padding:0 18px;background:#a95e7d;color:#fff;font-weight:700;cursor:pointer}.report-btn.secondary{background:#f4e8ed;color:#795365}.report-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px}.report-stat{background:#fff;border:1px solid #eadde3;border-radius:14px;padding:17px}.report-stat span{display:block;color:#806b75;font-size:12px;font-weight:700;text-transform:uppercase}.report-stat strong{display:block;color:#49333e;font-size:28px;margin-top:8px}.report-card h2{font-size:17px;margin:0 0 14px;color:#49333e}.report-card p{color:#806b75;margin:0 0 15px;font-size:13px}.report-table-wrap{overflow-x:auto}.report-table{width:100%;border-collapse:collapse;font-size:13px}.report-table th,.report-table td{text-align:left;padding:11px 10px;border-bottom:1px solid #f0e6eb;white-space:nowrap}.report-table th{color:#806b75;background:#fcf8fa;font-size:11px;text-transform:uppercase}.report-empty{text-align:center!important;color:#947f89;padding:24px!important}.report-status{display:inline-block;padding:4px 8px;border-radius:20px;background:#f6edf1;color:#795365;font-size:11px;font-weight:700}.report-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}.report-range{color:#806b75;font-size:13px}.report-appointment-list{display:flex;flex-wrap:wrap;gap:10px}.report-appointment-list span{padding:9px 12px;border-radius:9px;background:#fbf5f8;font-size:13px;color:#644b57}.report-appointment-list b{color:#49333e;margin-left:5px}
@media(max-width:900px){.report-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:560px){.report-grid{grid-template-columns:1fr}.report-filter form{display:grid;grid-template-columns:1fr 1fr}.report-field{min-width:0}.report-btn{width:100%}}
@media print{.sidebar,.doctor-sidebar,.topbar,.report-filter,.report-no-print{display:none!important}.app-shell{padding:0!important}.content,.doctor-main{margin:0!important;padding:0!important}.report-wrap{gap:12px}.report-card,.report-stat{box-shadow:none;break-inside:avoid}.report-grid{grid-template-columns:repeat(4,1fr)}body{background:#fff!important}}
</style>
</head>
<body>
<?php if (($reportRole ?? 'worker') === 'doctor'): ?>
<div class="doctor-layout">
    <?php require __DIR__ . '/sidebar.php'; ?>
    <main class="doctor-main">
        <header class="doctor-topbar"><div><p class="doctor-eyebrow">DOCTOR PORTAL</p><h1>Reports</h1><p class="doctor-subtitle">Daily, weekly, and monthly clinical activity · <?= $e($doctor['area'] ?? '') ?></p></div></header>
<?php else: ?>
<div class="app-shell">
    <?php $active_page = 'reports'; $page_title = 'Reports'; $page_subtitle = 'Daily, weekly, and monthly activity reports'; require __DIR__ . '/../users/sidebar.php'; ?>
    <main class="content">
        <?php require __DIR__ . '/../users/topbar.php'; ?>
<?php endif; ?>
<div class="report-wrap">
    <section class="report-filter report-no-print">
        <div class="report-head"><div><h2 style="margin:0 0 5px">Generate Report</h2><div class="report-range">Report period: <?= $e($rangeLabel) ?></div></div><button class="report-btn secondary" type="button" onclick="window.print()">Print / Save PDF</button></div>
        <form method="get" action="<?= ($reportRole ?? 'worker') === 'doctor' ? '/doctor/reports' : '/report' ?>" style="margin-top:18px">
            <div class="report-field"><label for="period">Report period</label><select id="period" name="period" onchange="document.getElementById('customDates').style.display=this.value==='custom'?'flex':'none'"><option value="daily" <?= $period==='daily'?'selected':'' ?>>Daily</option><option value="weekly" <?= $period==='weekly'?'selected':'' ?>>Weekly</option><option value="monthly" <?= $period==='monthly'?'selected':'' ?>>Monthly</option><option value="custom" <?= $period==='custom'?'selected':'' ?>>Custom range</option></select></div>
            <div class="report-field"><label for="date">Select date</label><input type="date" id="date" name="date" value="<?= $e($_GET['date'] ?? $startDate) ?>"></div>
            <div id="customDates" style="display:<?= $period==='custom'?'flex':'none' ?>;gap:12px;flex-wrap:wrap">
                <div class="report-field"><label for="start_date">Start date</label><input type="date" id="start_date" name="start_date" value="<?= $e($_GET['start_date'] ?? $startDate) ?>"></div>
                <div class="report-field"><label for="end_date">End date</label><input type="date" id="end_date" name="end_date" value="<?= $e($_GET['end_date'] ?? $endDate) ?>"></div>
            </div>
            <button class="report-btn" type="submit">Generate</button>
        </form>
    </section>
    <section class="report-grid">
        <div class="report-stat"><span>New Patients</span><strong><?= (int)($reportData['new_patients'] ?? 0) ?></strong></div>
        <div class="report-stat"><span>Consultations</span><strong><?= (int)($reportData['consultations'] ?? 0) ?></strong></div>
        <div class="report-stat"><span>MCP Services Availed</span><strong><?= (int)($services['availed'] ?? 0) ?></strong></div>
        <div class="report-stat"><span>Pending MCP Services</span><strong><?= (int)($services['pending'] ?? 0) ?></strong></div>
    </section>
    <section class="report-card"><h2>Appointment Summary</h2><div class="report-appointment-list">
        <span>Scheduled <b><?= (int)($appointments['scheduled'] ?? 0) ?></b></span><span>Completed <b><?= (int)($appointments['completed'] ?? 0) ?></b></span><span>Missed <b><?= (int)($appointments['missed'] ?? 0) ?></b></span><span>Cancelled <b><?= (int)($appointments['cancelled'] ?? 0) ?></b></span>
    </div></section>
    <section class="report-card"><h2>Patient Registrations</h2><p>New patient records created during the selected period (up to 100 displayed).</p><div class="report-table-wrap"><table class="report-table"><thead><tr><th>Patient ID</th><th>Patient Name</th><th>Barangay</th><th>Registration Date</th></tr></thead><tbody>
    <?php foreach (($reportData['patient_rows'] ?? []) as $row): ?><tr><td><?= $e($row['patient_id'] ?? '') ?></td><td><?= $e(trim(($row['fname'] ?? '') . ' ' . ($row['lname'] ?? ''))) ?></td><td><?= $e($row['barangay'] ?? '') ?></td><td><?= $e(!empty($row['created_at']) ? date('M j, Y', strtotime($row['created_at'])) : '') ?></td></tr><?php endforeach; ?>
    <?php if (empty($reportData['patient_rows'])): ?><tr><td colspan="4" class="report-empty">No patient registrations found for this period.</td></tr><?php endif; ?>
    </tbody></table></div></section>
    <section class="report-card"><h2>Consultation Records</h2><p>Postnatal consultations recorded during the selected period (up to 100 displayed).</p><div class="report-table-wrap"><table class="report-table"><thead><tr><th>Date</th><th>Patient ID</th><th>Patient Name</th><th>Visit Type</th><th>Time</th><?php if (($reportRole ?? 'worker') !== 'doctor'): ?><th>Provider</th><?php endif; ?></tr></thead><tbody>
    <?php foreach (($reportData['consultation_rows'] ?? []) as $row): ?><tr><td><?= $e(date('M j, Y', strtotime($row['visit_date']))) ?></td><td><?= $e($row['patient_id'] ?? '') ?></td><td><?= $e($row['patient_name'] ?? '') ?></td><td><?= $e(ucwords(str_replace('_', ' ', (string)($row['visit_type'] ?? '')))) ?></td><td><?= $e($row['visit_time'] ?? '') ?></td><?php if (($reportRole ?? 'worker') !== 'doctor'): ?><td><?= $e($row['provider_name'] ?? '') ?></td><?php endif; ?></tr><?php endforeach; ?>
    <?php if (empty($reportData['consultation_rows'])): ?><tr><td colspan="6" class="report-empty">No consultations found for this period.</td></tr><?php endif; ?>
    </tbody></table></div></section>
    <section class="report-card"><h2>MCP Service Summary</h2><p>Service records updated or availed during the selected period. “Not applicable” is kept separate from pending services.</p><div class="report-appointment-list"><span>Availed <b><?= (int)($services['availed'] ?? 0) ?></b></span><span>Pending <b><?= (int)($services['pending'] ?? 0) ?></b></span><span>Not Applicable <b><?= (int)($services['not_applicable'] ?? 0) ?></b></span></div></section>
    <div class="report-range">Generated on <?= $e(date('F j, Y g:i A')) ?> · Records shown are limited to your authorized barangay.</div>
</div>
</main></div>
</body></html>
