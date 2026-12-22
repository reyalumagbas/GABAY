<?php
if (!function_exists('alaga_route_url')) {
    function alaga_route_url($path) {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');

        if ($base === '/' || $base === '.') {
            $base = '';
        }

        return $base . '/' . ltrim($path, '/');
    }
}

require_once __DIR__ . '/icons.php';

$active_page = 'appointments';
$page_title = 'Schedules & BHW Appointment Reminders';
$page_subtitle = 'Bacolod City Health District · Region VI';

$cal_year = (int)($calYear ?? date('Y'));
$cal_month = (int)($calMonth ?? date('n'));
$appointments = $appointments ?? [];
$workerSchedules = $workerSchedules ?? [];
$healthcareWorkers = $healthcareWorkers ?? [];
$workerScheduleCsrf = $workerScheduleCsrf ?? "";
$workerScheduleFlash = $workerScheduleFlash ?? null;
$mothers = $mothers ?? [];
$errors = $errors ?? [];
$old = $old ?? [];
$showNew = $showNew ?? false;

$allowedFilters = ['overdue', 'due_today', 'missed', 'upcoming'];
$statusFilter = (string)($statusFilter ?? ($_GET['status'] ?? ''));

if (!in_array($statusFilter, $allowedFilters, true)) {
    $statusFilter = '';
}

$filterLabels = [
    'overdue' => 'Overdue Appointments',
    'due_today' => 'Appointments Due Today',
    'missed' => 'Missed Appointments',
    'upcoming' => 'Upcoming Appointments'
];

$filterLabel = $filterLabels[$statusFilter] ?? '';

$first_of_month = mktime(0, 0, 0, $cal_month, 1, $cal_year);
$days_in_month = (int)date('t', $first_of_month);
$start_weekday = (int)date('w', $first_of_month);
$days_in_prev = (int)date('t', mktime(0, 0, 0, $cal_month - 1, 1, $cal_year));
$month_label = date('F Y', $first_of_month);

$cells = [];

for ($i = 0; $i < $start_weekday; $i++) {
    $cells[] = [
        'day' => $days_in_prev - $start_weekday + 1 + $i,
        'current' => false
    ];
}

for ($d = 1; $d <= $days_in_month; $d++) {
    $cells[] = [
        'day' => $d,
        'current' => true
    ];
}

$i = 1;

while (count($cells) % 7 !== 0) {
    $cells[] = [
        'day' => $i++,
        'current' => false
    ];
}

$appointmentDays = [];
$appointmentsByDate = [];

foreach ($appointments as $a) {
    if (empty($a['appointment_date'])) {
        continue;
    }

    $timestamp = strtotime($a['appointment_date']);

    if ($timestamp === false) {
        continue;
    }

    $appointmentYear = (int)date('Y', $timestamp);
    $appointmentMonth = (int)date('n', $timestamp);
    $day = (int)date('j', $timestamp);
    $dateKey = date('Y-m-d', $timestamp);

    if ($appointmentYear === $cal_year && $appointmentMonth === $cal_month) {
        $appointmentDays[$day] = ($appointmentDays[$day] ?? 0) + 1;
        $appointmentsByDate[$dateKey][] = $a;
    }
}

$today_year = (int)date('Y');
$today_month = (int)date('n');
$today_day = (int)date('j');

$selected_day = (
    $cal_year === $today_year &&
    $cal_month === $today_month
) ? $today_day : 0;

$previousMonth = mktime(0, 0, 0, $cal_month - 1, 1, $cal_year);
$nextMonth = mktime(0, 0, 0, $cal_month + 1, 1, $cal_year);

$appointmentsUrl = alaga_route_url('/appointment');

$previousParams = [
    'm' => (int)date('n', $previousMonth),
    'y' => (int)date('Y', $previousMonth)
];

$nextParams = [
    'm' => (int)date('n', $nextMonth),
    'y' => (int)date('Y', $nextMonth)
];

if ($statusFilter !== '') {
    $previousParams['status'] = $statusFilter;
    $nextParams['status'] = $statusFilter;
}

$previousUrl = $appointmentsUrl . '?' . http_build_query($previousParams);
$nextUrl = $appointmentsUrl . '?' . http_build_query($nextParams);

$clearFilterParams = [
    'm' => $cal_month,
    'y' => $cal_year
];

$clearFilterUrl = $appointmentsUrl . '?' . http_build_query($clearFilterParams);

$addParams = [
    'new' => 1,
    'y' => $cal_year,
    'm' => $cal_month
];

if ($statusFilter !== '') {
    $addParams['status'] = $statusFilter;
}

$addAppointmentUrl = $appointmentsUrl . '?' . http_build_query($addParams);

$formParams = [
    'y' => $cal_year,
    'm' => $cal_month
];

if ($statusFilter !== '') {
    $formParams['status'] = $statusFilter;
}

$appointmentFormUrl = $appointmentsUrl . '?' . http_build_query($formParams);
$cancelAppointmentUrl = $clearFilterUrl;

$basePath = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');

if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title) ?> · GABAY</title>
<link rel="stylesheet" href="<?= htmlspecialchars(alaga_route_url('/public/css/dashboard.css'), ENT_QUOTES, 'UTF-8') ?>">
<link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">
<link rel="stylesheet" href="/public/css/appointment-modal.css">
<style>
.gabay-schedule-tabs{display:flex;flex-wrap:wrap;gap:10px;margin:20px 0}
.gabay-schedule-tab{border:1px solid #efcddd;border-radius:10px;padding:11px 18px;background:#fff;color:#b72d6b;font:inherit;font-weight:600;cursor:pointer}
.gabay-schedule-tab[aria-selected="true"]{background:#dc4b87;color:white;border-color:#dc4b87}
.gabay-schedule-panel[hidden]{display:none!important}
.gabay-worker-card{padding:22px;margin-bottom:20px}
.gabay-worker-table-wrap{overflow-x:auto}
.gabay-worker-table{width:100%;border-collapse:collapse;text-align:left}
.gabay-worker-table th,.gabay-worker-table td{padding:13px 12px;border-bottom:1px solid #f0e1e9;vertical-align:top}
.gabay-worker-table th{color:#6d5061;font-size:13px}
.gabay-worker-empty{padding:18px;background:#fff8fb;border-radius:10px;color:#6f5b66}
.gabay-worker-intro{color:#756773;margin:8px 0 18px}
</style>
<style>
.gabay-worker-header{display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap}
.gabay-duty-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:5px;margin:15px 0 22px}
.gabay-duty-dow{text-align:center;font-size:12px;color:#7b6471;font-weight:700;padding:8px 0}
.gabay-duty-day{min-height:70px;border:1px solid #eed5e1;background:#fff;border-radius:9px;cursor:pointer;color:#4c4050;display:flex;flex-direction:column;gap:6px;align-items:center;justify-content:center;font:inherit}
.gabay-duty-day span{font-size:11px;background:#fce2ee;color:#b82e70;padding:3px 5px;border-radius:5px}
.gabay-duty-day:hover,.gabay-duty-day.is-selected{border-color:#d94685;background:#fff1f7}
.gabay-worker-list{display:flex;flex-direction:column;gap:10px;margin-top:14px}
.gabay-worker-shift{border:1px solid #f0dce5;border-radius:10px;padding:14px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.gabay-worker-overlay[hidden]{display:none!important}.gabay-worker-overlay{position:fixed;inset:0;background:#1e182399;z-index:2000;display:flex;justify-content:center;align-items:center;padding:16px}
.gabay-worker-dialog{background:white;border-radius:14px;width:min(520px,100%);max-height:90vh;overflow:auto;padding:24px}
.gabay-worker-dialog .form-field{margin:12px 0}.gabay-worker-dialog input,.gabay-worker-dialog select{width:100%;box-sizing:border-box}
.gabay-worker-flash{background:#e9f8ee;color:#24653b;padding:12px;border-radius:9px;margin:12px 0}.gabay-worker-error{background:#fff0f2;color:#b42345}
@media(max-width:600px){.gabay-duty-day{min-height:50px}.gabay-duty-day span{font-size:9px}.gabay-worker-dialog{padding:16px}}
</style>
</head>
<body>
<div class="app-shell">
<?php require __DIR__ . '/sidebar.php'; ?>

<main class="content">
<?php require __DIR__ . '/topbar.php'; ?>

<?php if (isset($_GET['saved'])): ?>
<div class="info-banner">
    <div>
        <h3>Appointment saved</h3>
        <p>The appointment has been stored in the database.</p>
    </div>
</div>
<?php endif; ?>

<?php if (isset($_GET['rescheduled'])): ?>
<div class="info-banner">
    <div>
        <h3>Appointment rescheduled</h3>
        <p>The appointment schedule has been updated.</p>
    </div>
</div>
<?php endif; ?>

<?php if (isset($_GET['completed'])): ?>
<div class="info-banner">
    <div>
        <h3>Appointment completed</h3>
        <p>The appointment status has been updated.</p>
    </div>
</div>
<?php endif; ?>

<?php if (isset($_GET['missed'])): ?>
<div class="info-banner">
    <div>
        <h3>Appointment marked as missed</h3>
        <p>You can schedule a follow-up for this mother.</p>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="info-banner">
    <div>
        <h3>Unable to save appointment</h3>
        <?php foreach ($errors as $error): ?>
            <p><?= htmlspecialchars((string)$error) ?></p>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<div class="gabay-schedule-tabs" role="tablist" aria-label="Schedule views">
<button type="button" class="gabay-schedule-tab" id="gabay-patient-tab" role="tab" aria-controls="gabay-patient-panel" aria-selected="true">Patient Appointments</button>
<button type="button" class="gabay-schedule-tab" id="gabay-worker-tab" role="tab" aria-controls="gabay-worker-panel" aria-selected="false">Healthcare Worker Schedules</button>
</div>
<div id="gabay-patient-panel" class="gabay-schedule-panel" role="tabpanel" aria-labelledby="gabay-patient-tab">
<div class="toolbar-row">
    <div>
        <?php if ($filterLabel !== ''): ?>
            <p class="panel-title"><?= htmlspecialchars($filterLabel) ?></p>
            <p class="panel-sub">Showing appointments matching the selected filter.</p>
            <a class="link-arrow" href="<?= htmlspecialchars($clearFilterUrl) ?>">Clear filter</a>
        <?php else: ?>
            <p class="panel-title">All Appointments</p>
            <p class="panel-sub">View and manage scheduled postnatal appointments.</p>
        <?php endif; ?>
    </div>

    <a class="btn-primary" href="<?= htmlspecialchars($addAppointmentUrl) ?>">Add Appointment</a>
</div>

<?php if ($showNew): ?>
<section class="card form-card">
    <p class="panel-title">Schedule Appointment</p>

    <form method="post" action="<?= htmlspecialchars($appointmentFormUrl) ?>">
        <div class="form-row">
            <div class="form-field">
                <label for="mother_id">Mother / Patient</label>
                <select id="mother_id" name="mother_id" required>
                    <option value="">Select mother</option>

                    <?php foreach ($mothers as $mother): ?>
                        <option
                            value="<?= (int)$mother['mother_id'] ?>"
                            <?= ((string)($old['mother_id'] ?? '') === (string)$mother['mother_id']) ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars(($mother['patient_id'] ?? '') . ' — ' . ($mother['full_name'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-field">
                <label for="appointment_date">Appointment Date &amp; Time</label>
                <input
                    type="datetime-local"
                    id="appointment_date"
                    name="appointment_date"
                    value="<?= htmlspecialchars($old['appointment_date'] ?? date('Y-m-d\TH:i')) ?>"
                    required
                >
            </div>
        </div>

        <div class="form-row">
            <div class="form-field">
                <label for="visit_type">Visit Type</label>
                <select id="visit_type" name="visit_type" required>
                    <?php foreach (['72-Hour Check', '7-Day Follow-up', '6-Week Milestone', 'Home Visit', 'Other'] as $v): ?>
                        <option
                            value="<?= htmlspecialchars($v) ?>"
                            <?= ($old['visit_type'] ?? '72-Hour Check') === $v ? 'selected' : '' ?>
                        >
                            <?= htmlspecialchars($v) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-field">
                <label for="location">Location</label>
                <input
                    type="text"
                    id="location"
                    name="location"
                    value="<?= htmlspecialchars($old['location'] ?? '') ?>"
                >
            </div>
        </div>

        <div class="form-row single">
            <div class="form-field">
                <label for="notes">Notes</label>
                <textarea id="notes" name="notes" rows="3"><?= htmlspecialchars($old['notes'] ?? '') ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <a class="btn-secondary" href="<?= htmlspecialchars($cancelAppointmentUrl) ?>">Cancel</a>
            <button class="btn-primary" type="submit">Save Appointment</button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="appt-grid">
    <div class="card calendar-card">
        <div class="calendar-header">
            <h2><?= htmlspecialchars($month_label) ?></h2>

            <div class="calendar-nav">
                <a href="<?= htmlspecialchars($previousUrl) ?>" aria-label="Previous month">&larr;</a>
                <a href="<?= htmlspecialchars($nextUrl) ?>" aria-label="Next month">&rarr;</a>
            </div>
        </div>

        <div class="calendar-grid">
            <?php foreach (['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'] as $dow): ?>
                <div class="cal-dow"><?= $dow ?></div>
            <?php endforeach; ?>

            <?php foreach ($cells as $cell): ?>
                <?php
                $dateKey = sprintf(
                    '%04d-%02d-%02d',
                    $cell['current'] ? $cal_year : (int)date('Y', mktime(0, 0, 0, $cal_month + ($cell['day'] > 7 ? 1 : -1), 1, $cal_year)),
                    $cell['current'] ? $cal_month : (int)date('n', mktime(0, 0, 0, $cal_month + ($cell['day'] > 7 ? 1 : -1), 1, $cal_year)),
                    $cell['day']
                );

                $dateAppointments = $appointmentsByDate[$dateKey] ?? [];

                $classes = 'cal-day'
                    . (!$cell['current'] ? ' faded' : '')
                    . (($cell['current'] && $cell['day'] === $selected_day) ? ' selected' : '')
                    . (!empty($dateAppointments) ? ' has-appointments' : '');
                ?>

                <div
                    class="<?= htmlspecialchars($classes) ?>"
                    data-calendar-date="<?= htmlspecialchars($dateKey, ENT_QUOTES, 'UTF-8') ?>"
                    <?= !empty($dateAppointments) ? 'role="button" tabindex="0"' : '' ?>
                    <?= !empty($dateAppointments) ? 'aria-label="' . htmlspecialchars(count($dateAppointments) . ' appointments on ' . $dateKey, ENT_QUOTES, 'UTF-8') . '"' : '' ?>
                >
                    <?= (int)$cell['day'] ?>

                    <?php if ($cell['current'] && !empty($appointmentDays[$cell['day']])): ?>
                        <span class="cal-tag">
                            <?= (int)$appointmentDays[$cell['day']] ?>
                            <?= $appointmentDays[$cell['day']] === 1 ? 'Visit' : 'Visits' ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="calendarDayAppointments" class="calendar-day-appointments" hidden>
            <p class="panel-title" id="calendarDayTitle">Appointments</p>
            <div id="calendarDayList"></div>
        </div>
    </div>

    <div class="card followups-card">
        <p class="panel-title">
            <?= htmlspecialchars($filterLabel !== '' ? $filterLabel : 'Appointments in ' . $month_label) ?>
        </p>

        <?php if (empty($appointments)): ?>
            <p>
                <?php if ($filterLabel !== ''): ?>
                    No appointments match this filter.
                <?php else: ?>
                    No appointments scheduled for this month.
                <?php endif; ?>
            </p>
        <?php else: ?>
            <?php foreach ($appointments as $a): ?>
                <?php
                $appointmentId = (int)($a['appointment_id'] ?? 0);
                $appointmentTimestamp = !empty($a['appointment_date'])
                    ? strtotime($a['appointment_date'])
                    : false;
                $rawStatus = strtolower((string)($a['status'] ?? ''));
                ?>

                <div
                    class="followup-item appointment-clickable"
                    <?php if ($appointmentId > 0): ?>
                        data-appointment-id="<?= $appointmentId ?>"
                        role="button"
                        tabindex="0"
                        aria-label="<?= htmlspecialchars('View appointment for ' . ($a['full_name'] ?? 'Unknown'), ENT_QUOTES, 'UTF-8') ?>"
                    <?php endif; ?>
                >
                    <div class="followup-top">
                        <span class="followup-name">
                            <?= htmlspecialchars($a['full_name'] ?? 'Unknown') ?>
                        </span>

                        <span class="badge visit-due">
                            <?= htmlspecialchars($a['status'] ?? 'Pending') ?>
                        </span>
                    </div>

                    <div class="followup-location">
                        <?= $appointmentTimestamp !== false
                            ? htmlspecialchars(date('M d, Y h:i A', $appointmentTimestamp))
                            : 'Date not available' ?>

                        · <?= htmlspecialchars($a['visit_type'] ?? 'Appointment') ?>
                    </div>

                    <div class="followup-location">
                        <?= htmlspecialchars(($a['location'] ?? '') ?: ($a['barangay'] ?? '')) ?>
                    </div>

                    <?php if (!empty($a['reason'])): ?>
                        <div class="followup-location">
                            <?= htmlspecialchars($a['reason']) ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($appointmentId > 0 && $rawStatus === 'missed'): ?>
                        <button
                            type="button"
                            class="btn-secondary"
                            data-schedule-follow-up="<?= $appointmentId ?>"
                        >
                            Schedule Follow-up
                        </button>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

</div>
<section id="gabay-worker-panel" class="gabay-schedule-panel" role="tabpanel" aria-labelledby="gabay-worker-tab" hidden>
<div class="card gabay-worker-card">
<div class="gabay-worker-header"><div><h2 class="panel-title">Healthcare Worker Duty Calendar</h2><p class="gabay-worker-intro">Nurse, midwife, and BHW duty assignments. Select a date to view or add schedules.</p></div><button type="button" class="btn-primary" id="gabay-add-worker">Add Schedule</button></div>
<?php if ($workerScheduleFlash): ?><div class="gabay-worker-flash <?= ($workerScheduleFlash['type'] ?? '') === 'error' ? 'gabay-worker-error' : '' ?>" role="status"><?= htmlspecialchars((string)$workerScheduleFlash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<div class="calendar-header"><h2><?= htmlspecialchars($month_label) ?></h2><div class="calendar-nav"><a href="<?= htmlspecialchars($previousUrl) ?>#worker-schedules" aria-label="Previous month">&larr;</a><a href="<?= htmlspecialchars($nextUrl) ?>#worker-schedules" aria-label="Next month">&rarr;</a></div></div>
<div class="gabay-duty-grid">
<?php foreach (['SUN','MON','TUE','WED','THU','FRI','SAT'] as $dow): ?><div class="gabay-duty-dow"><?= $dow ?></div><?php endforeach; ?>
<?php for ($blank = 0; $blank < $start_weekday; $blank++): ?><div class="gabay-duty-empty"></div><?php endfor; ?>
<?php for ($day = 1; $day <= $days_in_month; $day++): ?>
<?php $dayKey = sprintf('%04d-%02d-%02d', $cal_year, $cal_month, $day); $dayShifts = array_values(array_filter($workerSchedules, static fn($shift) => ($shift['duty_date'] ?? '') === $dayKey)); ?>
<button type="button" class="gabay-duty-day" data-duty-date="<?= $dayKey ?>" aria-label="<?= $day ?>, <?= count($dayShifts) ?> worker schedules"><strong><?= $day ?></strong><?php if ($dayShifts): ?><span><?= count($dayShifts) ?> <?= count($dayShifts) === 1 ? 'shift' : 'shifts' ?></span><?php endif; ?></button>
<?php endfor; ?>
</div>
<h3 id="gabay-duty-selected-title" class="panel-title">Select a date</h3>
<div id="gabay-duty-selected-list" class="gabay-worker-list"></div>
</div>
<div class="card gabay-worker-card">
<h3 class="panel-title">All Worker Schedules This Month</h3>
<?php if (!$workerSchedules): ?><p class="gabay-worker-empty">No worker schedules recorded for this month.</p><?php else: ?>
<div class="gabay-worker-table-wrap"><table class="gabay-worker-table"><thead><tr><th>Healthcare Worker</th><th>Role</th><th>Date</th><th>Time</th><th>Location</th><th>Action</th></tr></thead><tbody>
<?php foreach ($workerSchedules as $shift): ?><tr><td><?= htmlspecialchars((string)$shift['worker_name'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars(strtoupper((string)$shift['role']), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string)$shift['duty_date'], ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars(substr((string)$shift['start_time'], 0, 5) . ' – ' . substr((string)$shift['end_time'], 0, 5), ENT_QUOTES, 'UTF-8') ?></td><td><?= htmlspecialchars((string)$shift['location'], ENT_QUOTES, 'UTF-8') ?></td><td><button type="button" class="btn-secondary gabay-worker-edit" data-schedule-id="<?= (int)$shift['schedule_id'] ?>">Edit</button> <button type="button" class="btn-secondary gabay-worker-delete" data-schedule-id="<?= (int)$shift['schedule_id'] ?>">Delete</button></td></tr><?php endforeach; ?>
</tbody></table></div><?php endif; ?>
</div>
<div class="gabay-worker-overlay" id="gabay-worker-overlay" hidden><div class="gabay-worker-dialog" role="dialog" aria-modal="true" aria-labelledby="gabay-worker-form-title"><h2 id="gabay-worker-form-title">Add Duty Schedule</h2><form method="post" action="<?= htmlspecialchars($appointmentsUrl . '?' . http_build_query(['y'=>$cal_year,'m'=>$cal_month]), ENT_QUOTES, 'UTF-8') ?>">
<input type="hidden" name="worker_schedule_csrf" value="<?= htmlspecialchars($workerScheduleCsrf, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="worker_schedule_action" value="save"><input type="hidden" name="schedule_id" id="gabay-schedule-id" value="0">
<div class="form-field"><label for="gabay-worker-id">Healthcare Worker</label><select name="worker_id" id="gabay-worker-id" required><option value="">Select healthcare worker</option><?php foreach ($healthcareWorkers as $worker): ?><option value="<?= (int)$worker['user_id'] ?>"><?= htmlspecialchars($worker['worker_name'] . ' (' . strtoupper($worker['role']) . ')', ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?></select></div>
<div class="form-field"><label for="gabay-duty-date">Duty Date</label><input type="date" id="gabay-duty-date" name="duty_date" required></div>
<div class="form-row"><div class="form-field"><label for="gabay-duty-start">Start Time</label><input type="time" id="gabay-duty-start" name="start_time" required></div><div class="form-field"><label for="gabay-duty-end">End Time</label><input type="time" id="gabay-duty-end" name="end_time" required></div></div>
<div class="form-field"><label for="gabay-duty-location">Duty Location</label><input type="text" id="gabay-duty-location" name="location" maxlength="200" required></div>
<div class="form-actions"><button type="button" class="btn-secondary" id="gabay-worker-cancel">Cancel</button><button type="submit" class="btn-primary">Save Schedule</button></div>
</form></div></div>
<form id="gabay-worker-delete-form" method="post" action="<?= htmlspecialchars($appointmentsUrl . '?' . http_build_query(['y'=>$cal_year,'m'=>$cal_month]), ENT_QUOTES, 'UTF-8') ?>" hidden><input type="hidden" name="worker_schedule_csrf" value="<?= htmlspecialchars($workerScheduleCsrf, ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="worker_schedule_action" value="delete"><input type="hidden" name="schedule_id" id="gabay-delete-schedule-id"></form>
</section>
<div id="appointmentModal" class="appointment-modal" aria-hidden="true">
    <div class="appointment-modal-content" role="dialog" aria-modal="true" aria-labelledby="appointmentModalTitle">
        <button type="button" id="closeAppointmentModal" class="appointment-modal-close" aria-label="Close">&times;</button>

        <h2 id="appointmentModalTitle">Appointment Details</h2>
        <p id="appointmentMessage" role="status"></p>

        <div id="appointmentDetails">
            <p><strong>Mother:</strong> <span id="detailMother"></span></p>
            <p><strong>Date:</strong> <span id="detailDate"></span></p>
            <p><strong>Visit Type:</strong> <span id="detailType"></span></p>
            <p><strong>Status:</strong> <span id="detailStatus"></span></p>
            <p><strong>Notes:</strong> <span id="detailNotes"></span></p>
        </div>

        <div id="appointmentActions">
            <button type="button" id="rescheduleButton" class="btn-secondary">Reschedule</button>
            <button type="button" id="completeButton" class="btn-primary">Mark Completed</button>
            <button type="button" id="missedButton" class="btn-secondary">Mark Missed</button>
            <button type="button" id="followUpButton" class="btn-secondary" hidden>Schedule Follow-up</button>
        </div>

        <form id="rescheduleForm" hidden>
            <h3>Reschedule Appointment</h3>
            <label for="rescheduleDate">New Date and Time</label>
            <input type="datetime-local" id="rescheduleDate" required>

            <div class="form-actions">
                <button type="button" id="cancelReschedule" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Save Schedule</button>
            </div>
        </form>

        <form id="followUpForm" hidden>
            <h3>Schedule Follow-up</h3>
            <p>This will create a new appointment for the same mother.</p>

            <label for="followUpDate">Follow-up Date and Time</label>
            <input type="datetime-local" id="followUpDate" required>

            <label for="followUpNotes">Notes</label>
            <textarea id="followUpNotes" rows="3"></textarea>

            <div class="form-actions">
                <button type="button" id="cancelFollowUp" class="btn-secondary">Cancel</button>
                <button type="submit" class="btn-primary">Save Follow-up</button>
            </div>
        </form>
    </div>
</div>

<script>
window.GABAY_APPOINTMENTS = {
    baseUrl: <?= json_encode($basePath, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>,
    appointments: <?= json_encode(
        array_map(static function ($a) {
            return [
                'appointment_id' => (int)($a['appointment_id'] ?? 0),
                'appointment_date' => $a['appointment_date'] ?? '',
                'full_name' => $a['full_name'] ?? 'Unknown',
                'visit_type' => $a['visit_type'] ?? 'Appointment',
                'status' => $a['status'] ?? 'Scheduled'
            ];
        }, $appointments),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>
};
</script>
<script src="<?= htmlspecialchars(alaga_route_url('/public/js/appointments.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
<script>
(function () {
    const patientTab = document.getElementById('gabay-patient-tab');
    const workerTab = document.getElementById('gabay-worker-tab');
    const patientPanel = document.getElementById('gabay-patient-panel');
    const workerPanel = document.getElementById('gabay-worker-panel');
    function activate(worker) {
        patientTab.setAttribute('aria-selected', worker ? 'false' : 'true');
        workerTab.setAttribute('aria-selected', worker ? 'true' : 'false');
        patientPanel.hidden = worker;
        workerPanel.hidden = !worker;
        if (history.replaceState) history.replaceState(null, '', worker ? '#worker-schedules' : '#patient-appointments');
    }
    patientTab.addEventListener('click', function () { activate(false); });
    workerTab.addEventListener('click', function () { activate(true); });
    if (location.hash === '#worker-schedules') activate(true);
})();
</script>
</main>
</div>
<script>
(function(){
const shifts = <?= json_encode(array_values($workerSchedules), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
const overlay=document.getElementById('gabay-worker-overlay');
const selectedTitle=document.getElementById('gabay-duty-selected-title');
const selectedList=document.getElementById('gabay-duty-selected-list');
const byId=id=>document.getElementById(id);
const esc=value=>String(value??'').replace(/[&<>"']/g,ch=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[ch]));
let selectedDate='<?= sprintf('%04d-%02d-%02d', $cal_year, $cal_month, ($cal_year === (int)date('Y') && $cal_month === (int)date('n')) ? (int)date('j') : 1) ?>';
function openForm(shift){
byId('gabay-worker-form-title').textContent=shift?'Edit Duty Schedule':'Add Duty Schedule';
byId('gabay-schedule-id').value=shift?.schedule_id??0;
byId('gabay-worker-id').value=shift?.worker_id??'';
byId('gabay-duty-date').value=shift?.duty_date??selectedDate;
byId('gabay-duty-start').value=String(shift?.start_time??'08:00').slice(0,5);
byId('gabay-duty-end').value=String(shift?.end_time??'16:00').slice(0,5);
byId('gabay-duty-location').value=shift?.location??'';
overlay.hidden=false;
}
function renderDay(date){
selectedDate=date;
document.querySelectorAll('[data-duty-date]').forEach(el=>el.classList.toggle('is-selected',el.dataset.dutyDate===date));
selectedTitle.textContent='Duty Schedules — '+date;
const found=shifts.filter(s=>s.duty_date===date);
selectedList.innerHTML=found.length?found.map(s=>'<div class="gabay-worker-shift"><div><strong>'+esc(s.worker_name)+'</strong> ('+esc(s.role)+')<div>'+esc(String(s.start_time).slice(0,5))+' – '+esc(String(s.end_time).slice(0,5))+' · '+esc(s.location)+'</div></div><div><button type="button" class="btn-secondary gabay-worker-edit" data-schedule-id="'+Number(s.schedule_id)+'">Edit</button> <button type="button" class="btn-secondary gabay-worker-delete" data-schedule-id="'+Number(s.schedule_id)+'">Delete</button></div></div>').join(''):'<p class="gabay-worker-empty">No worker schedules on this date.</p>';
}
document.querySelectorAll('[data-duty-date]').forEach(el=>el.addEventListener('click',()=>renderDay(el.dataset.dutyDate)));
byId('gabay-add-worker').addEventListener('click',()=>openForm(null));
byId('gabay-worker-cancel').addEventListener('click',()=>overlay.hidden=true);
overlay.addEventListener('click',event=>{if(event.target===overlay)overlay.hidden=true});
document.addEventListener('keydown',event=>{if(event.key==='Escape')overlay.hidden=true});
document.getElementById('gabay-worker-panel').addEventListener('click',event=>{
const edit=event.target.closest('.gabay-worker-edit');const del=event.target.closest('.gabay-worker-delete');
if(!edit&&!del)return;
const id=Number((edit??del).dataset.scheduleId);const shift=shifts.find(s=>Number(s.schedule_id)===id);
if(!shift)return;
if(edit)openForm(shift);
if(del&&confirm('Delete this duty schedule for '+shift.worker_name+'?')){byId('gabay-delete-schedule-id').value=id;byId('gabay-worker-delete-form').submit()}
});
renderDay(selectedDate);
})();
</script>
</body>
</html>