
<?php
if (!function_exists('alaga_route_url')) {
    function alaga_route_url($path) {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');
        if ($base === '/' || $base === '.') $base = '';
        return $base . '/' . ltrim($path, '/');
    }
}

require_once __DIR__ . '/icons.php';

$active_page = 'consultations';
$page_title = 'Postnatal Consultations';
$page_subtitle = 'Bacolod City Health District · Region VI';

$consultations = $consultations ?? [];
$consultationRequests = $consultationRequests ?? [];
$mothers = $mothers ?? [];
$errors = $errors ?? [];
$old = $old ?? [];
$showNew = $showNew ?? false;
$csrfToken = $csrfToken ?? '';

if (!function_exists('consult_escape')) {
    function consult_escape($value): string {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('consult_old')) {
    function consult_old(string $key): string {
        global $old;
        return consult_escape($old[$key] ?? '');
    }
}

$signOptions = [
    'Severe bleeding',
    'Fever',
    'Severe headache',
    'Blurred vision',
    'Difficulty breathing',
    'Severe abdominal pain',
    'None'
];

$visitTypes = [
    'Day 1 Postnatal Checkup',
    '72-Hour Postnatal Checkup',
    '7-Day Postnatal Checkup',
    '6-Week Postnatal Checkup',
    'Follow-up'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= consult_escape($page_title) ?> · GABAY</title>
<link rel="stylesheet" href="/public/css/dashboard.css">
<link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">

<style>
:root {
    --consult-pink: #fbe8ee;
    --consult-pink-light: #fff6f9;
    --consult-pink-border: #f1d5df;
    --consult-rose: #a84e73;
    --consult-navy: #24334c;
}

.consult-wrap {
    display: grid;
    gap: 22px;
    padding-bottom: 36px;
    min-width: 0;
}

.consult-header {
    background: linear-gradient(110deg, #fff7fa, #fbe8ee);
    border: 1px solid var(--consult-pink-border);
    border-radius: 18px;
    padding: 23px 25px;
}

.consult-header h2 {
    color: var(--consult-navy);
    font-size: 22px;
    margin: 0 0 7px;
}

.consult-header p {
    color: #746a73;
    margin: 0;
    line-height: 1.6;
}

.consult-card {
    background: #fff;
    border: 1px solid #f0e0e6;
    border-radius: 18px;
    padding: 24px;
    box-shadow: 0 4px 18px rgba(69, 40, 54, .035);
    min-width: 0;
}

.consult-card h3 {
    color: var(--consult-navy);
    font-size: 18px;
    margin: 0 0 8px;
}

.consult-muted {
    color: #7d7580;
    font-size: 13px;
    line-height: 1.5;
    overflow-wrap: anywhere;
}

.consult-section-title {
    font-size: 15px;
    color: var(--consult-rose);
    font-weight: 750;
    padding-bottom: 10px;
    margin: 24px 0 17px;
    border-bottom: 1px solid #f4e2e9;
}

.consult-row {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
    margin-bottom: 16px;
}

.consult-vitals {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}

.consult-field {
    display: flex;
    flex-direction: column;
    gap: 7px;
    min-width: 0;
}

.consult-field label {
    font-size: 13px;
    font-weight: 700;
    color: #465168;
}

.consult-field input,
.consult-field select,
.consult-field textarea {
    width: 100%;
    box-sizing: border-box;
    border: 1px solid #e8d9e0;
    background: #fffdfd;
    border-radius: 10px;
    padding: 12px 13px;
    color: #26354b;
    font: inherit;
    outline: none;
}

.consult-field input:focus,
.consult-field select:focus,
.consult-field textarea:focus {
    border-color: #d894ac;
    box-shadow: 0 0 0 3px rgba(232, 180, 199, .22);
}

.consult-signs {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
}

.consult-sign {
    display: flex;
    align-items: center;
    gap: 10px;
    border: 1px solid #f0dfe6;
    background: #fff9fb;
    border-radius: 11px;
    padding: 12px;
    cursor: pointer;
    color: #3f485a;
    font-size: 13px;
}

.consult-sign input {
    accent-color: #bd7290;
    width: 17px;
    height: 17px;
}

.consult-sign:has(input:checked) {
    background: #fbe9f0;
    border-color: #d99bb3;
}

.consult-actions {
    display: flex;
    gap: 10px;
    justify-content: flex-end;
    flex-wrap: wrap;
    margin-top: 22px;
}

.consult-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 11px 17px;
    border-radius: 10px;
    text-decoration: none;
    border: 1px solid transparent;
    cursor: pointer;
    font: inherit;
    font-weight: 700;
    font-size: 13px;
    white-space: nowrap;
}

.consult-btn-primary {
    background: #b96688;
    color: #fff;
}

.consult-btn-primary:hover {
    background: #a75477;
}

.consult-btn-secondary {
    background: #fff;
    color: #86516b;
    border-color: #eccdd9;
}

.consult-btn-small {
    padding: 8px 12px;
    font-size: 12px;
}

.consult-toolbar {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    width: 100%;
    gap: 14px;
}

.consult-table-wrap {
    width: 100%;
    overflow-x: auto;
    margin-top: 18px;
    border: 1px solid #f3e7eb;
    border-radius: 10px;
}

.consult-table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
}

.consult-table th {
    text-align: left;
    background: #fff5f8;
    color: #79566a;
    padding: 14px 12px;
    font-size: 12px;
    font-weight: 700;
    line-height: 1.4;
    vertical-align: middle;
    overflow-wrap: break-word;
}

.consult-table td {
    padding: 15px 12px;
    border-bottom: 1px solid #f3e7eb;
    color: #3b4556;
    font-size: 13px;
    line-height: 1.5;
    vertical-align: top;
    overflow-wrap: anywhere;
}

.consult-table tbody tr:last-child td {
    border-bottom: none;
}

.consult-table tbody tr:hover {
    background: #fffafd;
}

.consult-requests-table {
    min-width: 800px;
}

.consult-requests-table th:nth-child(1) {
    width: 22%;
}

.consult-requests-table th:nth-child(2) {
    width: 19%;
}

.consult-requests-table th:nth-child(3) {
    width: 19%;
}

.consult-requests-table th:nth-child(4) {
    width: 12%;
}

.consult-requests-table th:nth-child(5) {
    width: 16%;
}

.consult-requests-table th:nth-child(6) {
    width: 12%;
}

.consult-history-table {
    min-width: 1100px;
}

.consult-history-table th:nth-child(1) {
    width: 17%;
}

.consult-history-table th:nth-child(2) {
    width: 17%;
}

.consult-history-table th:nth-child(3) {
    width: 7%;
}

.consult-history-table th:nth-child(4) {
    width: 7%;
}

.consult-history-table th:nth-child(5) {
    width: 7%;
}

.consult-history-table th:nth-child(6) {
    width: 6%;
}

.consult-history-table th:nth-child(7) {
    width: 5%;
}

.consult-history-table th:nth-child(8) {
    width: 6%;
}

.consult-history-table th:nth-child(9) {
    width: 10%;
}

.consult-history-table th:nth-child(10) {
    width: 10%;
}

.consult-history-table th:nth-child(11) {
    width: 8%;
}

.consult-patient {
    font-weight: 750;
    color: #293850;
    margin-bottom: 3px;
}

.consult-badge {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 750;
    background: #f5e7ed;
    color: #935671;
    white-space: nowrap;
}

.consult-badge.confirmed {
    background: #e8f4ed;
    color: #347651;
}

.consult-badge.completed {
    background: #e9effb;
    color: #385d94;
}

.consult-badge.cancelled,
.consult-badge.missed {
    background: #f2f0f0;
    color: #787276;
}

.consult-alert {
    border-radius: 12px;
    padding: 14px 16px;
    background: #fff0f4;
    border: 1px solid #f0cdd9;
    color: #894b66;
    font-size: 13px;
}

.consult-alert.success {
    background: #edf8f1;
    border-color: #d1e9d8;
    color: #33734d;
}

.consult-note {
    font-size: 12px;
    color: #857b83;
    margin-top: 8px;
    line-height: 1.6;
}

@media (max-width: 850px) {
    .consult-vitals {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 600px) {
    .consult-card {
        padding: 16px;
    }

    .consult-row,
    .consult-vitals,
    .consult-signs {
        grid-template-columns: 1fr;
    }

    .consult-header {
        padding: 18px;
    }

    .consult-header h2 {
        font-size: 19px;
    }

    .consult-toolbar {
        justify-content: flex-end;
    }

    .consult-table th,
    .consult-table td {
        padding: 12px 10px;
    }
}
</style>
</head>

<body>
<div class="app-shell">

<?php require __DIR__ . '/sidebar.php'; ?>

<main class="content">

<?php require __DIR__ . '/topbar.php'; ?>

<div class="consult-wrap">

    <section class="consult-header">
        <h2>Maternal Consultation Management</h2>
        <p>
            Manage mothers' consultation requests, record maternal vital signs,
            and maintain postnatal consultation history for doctor review.
        </p>
    </section>

    <?php if (isset($_GET['saved'])): ?>
        <div class="consult-alert success">
            Consultation and maternal assessment saved successfully.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['confirmed'])): ?>
        <div class="consult-alert success">
            Consultation request confirmed successfully.
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['already_confirmed'])): ?>
        <div class="consult-alert">
            This request has already been confirmed or its status has changed.
        </div>
    <?php endif; ?>

    <?php if ($errors): ?>
        <div class="consult-alert">
            <?php foreach ($errors as $error): ?>
                <div><?= consult_escape($error) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <section class="consult-card">

        <h3>Consultation Requests</h3>

        <p class="consult-muted">
            Requests from mothers appear here once submitted through the mobile app.
            Authorized healthcare workers and doctors can share the same confirmation status.
        </p>

        <div class="consult-table-wrap">

            <table class="consult-table consult-requests-table">

                <thead>
                    <tr>
                        <th>Mother / Patient ID</th>
                        <th>Requested Schedule</th>
                        <th>Reason</th>
                        <th>Status</th>
                        <th>Confirmed By</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (!$consultationRequests): ?>

                    <tr>
                        <td colspan="6">
                            No consultation requests have been submitted yet.
                        </td>
                    </tr>

                <?php else: ?>

                    <?php foreach ($consultationRequests as $request): ?>

                        <?php
                        $requestStatus = strtolower((string) $request['status']);

                        $requestDate = strtotime(
                            $request['appointment_date'] . ' ' .
                            $request['appointment_time']
                        );
                        ?>

                        <tr>

                            <td>
                                <div class="consult-patient">
                                    <?= consult_escape($request['full_name']) ?>
                                </div>

                                <div class="consult-muted">
                                    <?= consult_escape($request['patient_id']) ?>
                                </div>
                            </td>

                            <td>
                                <?= $requestDate
                                    ? consult_escape(date('M d, Y h:i A', $requestDate))
                                    : '—' ?>
                            </td>

                            <td>
                                <?= consult_escape($request['reason'] ?: 'Consultation') ?>
                            </td>

                            <td>
                                <span class="consult-badge <?= consult_escape($requestStatus) ?>">
                                    <?= consult_escape(
                                        ucfirst(
                                            $requestStatus === 'scheduled'
                                                ? 'Pending'
                                                : $requestStatus
                                        )
                                    ) ?>
                                </span>
                            </td>

                            <td>
                                <?= consult_escape(
                                    $request['confirmed_by_name'] ?: '—'
                                ) ?>

                                <?php if (!empty($request['confirmed_at'])): ?>
                                    <div class="consult-muted">
                                        <?= consult_escape($request['confirmed_at']) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>

                                <?php if ($requestStatus === 'scheduled'): ?>

                                    <form
                                        method="post"
                                        action="<?= consult_escape(alaga_route_url('/consultations')) ?>"
                                    >
                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?= consult_escape($csrfToken) ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="consultation_action"
                                            value="confirm"
                                        >

                                        <input
                                            type="hidden"
                                            name="appointment_id"
                                            value="<?= (int) $request['appointment_id'] ?>"
                                        >

                                        <button
                                            class="consult-btn consult-btn-primary consult-btn-small"
                                            type="submit"
                                        >
                                            Confirm
                                        </button>
                                    </form>

                                <?php elseif ($requestStatus === 'confirmed'): ?>

                                    <a
                                        class="consult-btn consult-btn-secondary consult-btn-small"
                                        href="<?= consult_escape(alaga_route_url('/consultations')) ?>?new=1&amp;appointment_id=<?= (int) $request['appointment_id'] ?>"
                                    >
                                        Record Visit
                                    </a>

                                <?php else: ?>

                                    <span class="consult-muted">—</span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

    <div class="consult-toolbar">

        <a
            class="consult-btn consult-btn-primary"
            href="<?= consult_escape(alaga_route_url('/consultations')) ?>?new=1"
        >
            <?= svg_icon('plus', 15, 2) ?>
            New Consultation
        </a>

    </div>

    <?php if ($showNew): ?>

        <?php
        $selectedAppointmentId = (int) (
            ($old['appointment_id'] ?? '') ?: ($_GET['appointment_id'] ?? 0)
        );

        $selectedRequest = null;

        foreach ($consultationRequests as $request) {
            if (
                (int) $request['appointment_id'] === $selectedAppointmentId &&
                $request['status'] === 'confirmed'
            ) {
                $selectedRequest = $request;
                break;
            }
        }

        $selectedMotherId = (string) (
            ($old['mother_id'] ?? '') ?: ($selectedRequest['mother_id'] ?? '')
        );
        ?>

        <section class="consult-card" id="consultation-form">

            <h3>Record Postnatal Consultation</h3>

            <p class="consult-muted">
                Enter the measurements recorded during the visit.
                These will be stored in the mother's consultation history.
            </p>

            <form
                method="post"
                action="<?= consult_escape(alaga_route_url('/consultations')) ?>"
            >

                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= consult_escape($csrfToken) ?>"
                >

                <input
                    type="hidden"
                    name="consultation_action"
                    value="save"
                >

                <div class="consult-section-title">
                    Patient &amp; Visit Information
                </div>

                <div class="consult-row">

                    <div class="consult-field">

                        <label for="mother_id">
                            Mother / Patient ID *
                        </label>

                        <select
                            id="mother_id"
                            name="mother_id"
                            required
                        >

                            <option value="">Select mother</option>

                            <?php foreach ($mothers as $mother): ?>

                                <option
                                    value="<?= (int) $mother['mother_id'] ?>"
                                    <?= $selectedMotherId === (string) $mother['mother_id']
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= consult_escape(
                                        $mother['patient_id'] . ' — ' .
                                        $mother['full_name']
                                    ) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                    <div class="consult-field">

                        <label for="appointment_id">
                            Linked Consultation Request
                        </label>

                        <select
                            id="appointment_id"
                            name="appointment_id"
                        >

                            <option value="">
                                Independent consultation
                            </option>

                            <?php foreach ($consultationRequests as $request): ?>

                                <?php if ($request['status'] === 'confirmed'): ?>

                                    <option
                                        value="<?= (int) $request['appointment_id'] ?>"
                                        data-mother="<?= (int) $request['mother_id'] ?>"
                                        <?= $selectedAppointmentId === (int) $request['appointment_id']
                                            ? 'selected'
                                            : '' ?>
                                    >
                                        <?= consult_escape(
                                            $request['patient_id'] . ' — ' .
                                            date(
                                                'M d, Y',
                                                strtotime($request['appointment_date'])
                                            )
                                        ) ?>
                                    </option>

                                <?php endif; ?>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

                <div class="consult-row">

                    <div class="consult-field">

                        <label for="visit_date">
                            Consultation Date &amp; Time *
                        </label>

                        <input
                            type="datetime-local"
                            id="visit_date"
                            name="visit_date"
                            value="<?= consult_old('visit_date') ?>"
                            required
                        >

                    </div>

                    <div class="consult-field">

                        <label for="visit_type">
                            Visit Type *
                        </label>

                        <select
                            id="visit_type"
                            name="visit_type"
                            required
                        >

                            <?php foreach ($visitTypes as $type): ?>

                                <option
                                    value="<?= consult_escape($type) ?>"
                                    <?= ($old['visit_type'] ?? '') === $type
                                        ? 'selected'
                                        : '' ?>
                                >
                                    <?= consult_escape($type) ?>
                                </option>

                            <?php endforeach; ?>

                        </select>

                    </div>

                </div>

                <div class="consult-section-title">
                    Maternal Vital Signs
                </div>

                <div class="consult-vitals">

                    <div class="consult-field">
                        <label for="blood_pressure">
                            Blood Pressure (mmHg)
                        </label>

                        <input
                            id="blood_pressure"
                            name="blood_pressure"
                            placeholder="120/80"
                            maxlength="7"
                            value="<?= consult_old('blood_pressure') ?>"
                        >
                    </div>

                    <div class="consult-field">
                        <label for="temperature">
                            Temperature (°C)
                        </label>

                        <input
                            type="number"
                            id="temperature"
                            name="temperature"
                            min="30"
                            max="45"
                            step="0.1"
                            placeholder="36.5"
                            value="<?= consult_old('temperature') ?>"
                        >
                    </div>

                    <div class="consult-field">
                        <label for="weight">
                            Weight (kg)
                        </label>

                        <input
                            type="number"
                            id="weight"
                            name="weight"
                            min="20"
                            max="350"
                            step="0.01"
                            placeholder="60.00"
                            value="<?= consult_old('weight') ?>"
                        >
                    </div>

                    <div class="consult-field">
                        <label for="pulse_rate">
                            Pulse Rate (bpm)
                        </label>

                        <input
                            type="number"
                            id="pulse_rate"
                            name="pulse_rate"
                            min="20"
                            max="250"
                            step="1"
                            placeholder="80"
                            value="<?= consult_old('pulse_rate') ?>"
                        >
                    </div>

                    <div class="consult-field">
                        <label for="respiratory_rate">
                            Respiratory Rate (breaths/min)
                        </label>

                        <input
                            type="number"
                            id="respiratory_rate"
                            name="respiratory_rate"
                            min="5"
                            max="80"
                            step="1"
                            placeholder="18"
                            value="<?= consult_old('respiratory_rate') ?>"
                        >
                    </div>

                    <div class="consult-field">
                        <label for="oxygen_saturation">
                            SpO₂ (%)
                        </label>

                        <input
                            type="number"
                            id="oxygen_saturation"
                            name="oxygen_saturation"
                            min="0"
                            max="100"
                            step="1"
                            placeholder="98"
                            value="<?= consult_old('oxygen_saturation') ?>"
                        >
                    </div>

                </div>

                <div class="consult-section-title">
                    Postpartum Danger Signs
                </div>

                <div class="consult-signs">

                    <?php foreach ($signOptions as $sign): ?>

                        <label class="consult-sign">

                            <input
                                type="checkbox"
                                name="danger_signs[]"
                                value="<?= consult_escape($sign) ?>"
                                <?= in_array(
                                    $sign,
                                    $old['danger_signs'] ?? [],
                                    true
                                ) ? 'checked' : '' ?>
                            >

                            <span><?= consult_escape($sign) ?></span>

                        </label>

                    <?php endforeach; ?>

                </div>

                <p class="consult-note">
                    Select all signs reported or observed.
                    Selecting None automatically clears the other options.
                </p>

                <div class="consult-section-title">
                    Clinical Assessment
                </div>

                <div class="consult-field">

                    <label for="findings">
                        Findings &amp; Healthcare Worker Notes
                    </label>

                    <textarea
                        id="findings"
                        name="findings"
                        rows="5"
                        placeholder="Record the mother's reported symptoms, relevant observations, assessment, and follow-up instructions."
                    ><?= consult_old('findings') ?></textarea>

                </div>

                <div class="consult-actions">

                    <a
                        class="consult-btn consult-btn-secondary"
                        href="<?= consult_escape(alaga_route_url('/consultations')) ?>"
                    >
                        Cancel
                    </a>

                    <button
                        class="consult-btn consult-btn-primary"
                        type="submit"
                    >
                        Save Consultation
                    </button>

                </div>

            </form>

        </section>

    <?php endif; ?>

    <section class="consult-card">

        <h3>Consultation History</h3>

        <p class="consult-muted">
            Recorded maternal measurements and findings.
            These records can also be retrieved by the doctor's interface.
        </p>

        <div class="consult-table-wrap">

            <table class="consult-table consult-history-table">

                <thead>
                    <tr>
                        <th>Mother / Patient ID</th>
                        <th>Visit Date / Type</th>
                        <th>BP</th>
                        <th>Temp</th>
                        <th>Weight</th>
                        <th>Pulse</th>
                        <th>RR</th>
                        <th>SpO₂</th>
                        <th>Danger Signs</th>
                        <th>Findings</th>
                        <th>Provider</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!$consultations): ?>

                        <tr>
                            <td colspan="11">
                                No consultation records found.
                            </td>
                        </tr>

                    <?php else: ?>

                        <?php foreach ($consultations as $row): ?>

    <?php
    $signs = $row['danger_signs'] ?? [];

    if (is_string($signs)) {
        $decodedSigns = json_decode($signs, true);
        $signs = is_array($decodedSigns) ? $decodedSigns : [];
    }

    $visitTimestamp = strtotime($row['visit_date'] ?? '');
    ?>

    <tr>
        <td>
            <div class="consult-patient">
                <?= consult_escape($row['full_name'] ?? '—') ?>
            </div>
            <div class="consult-muted">
                <?= consult_escape($row['patient_id'] ?? '—') ?>
            </div>
        </td>

        <td>
            <?= $visitTimestamp
                ? consult_escape(date('M d, Y h:i A', $visitTimestamp))
                : '—' ?>

            <div class="consult-muted">
                <?= consult_escape($row['visit_type'] ?? '—') ?>
            </div>
        </td>

        <td><?= consult_escape($row['blood_pressure'] ?? '—') ?></td>

        <td>
            <?= ($row['temperature'] ?? null) !== null
                ? consult_escape($row['temperature']) . ' °C'
                : '—' ?>
        </td>

        <td>
            <?= ($row['weight'] ?? null) !== null
                ? consult_escape($row['weight']) . ' kg'
                : '—' ?>
        </td>

        <td><?= consult_escape($row['pulse_rate'] ?? '—') ?></td>

        <td><?= consult_escape($row['respiratory_rate'] ?? '—') ?></td>

        <td>
            <?= ($row['oxygen_saturation'] ?? null) !== null
                ? consult_escape($row['oxygen_saturation']) . '%'
                : '—' ?>
        </td>

        <td>
            <?= consult_escape($signs ? implode(', ', $signs) : '—') ?>
        </td>

        <td><?= consult_escape($row['findings'] ?? '—') ?></td>

        <td><?= consult_escape($row['provider_name'] ?? '—') ?></td>
    </tr>

<?php endforeach; ?>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </section>

</div>

</main>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const signInputs = Array.from(
        document.querySelectorAll('input[name="danger_signs[]"]')
    );

    const noneInput = signInputs.find(
        input => input.value === 'None'
    );

    signInputs.forEach(input => {

        input.addEventListener('change', function () {

            if (!this.checked) return;

            if (this.value === 'None') {

                signInputs.forEach(other => {
                    if (other !== this) {
                        other.checked = false;
                    }
                });

            } else if (noneInput) {

                noneInput.checked = false;

            }

        });

    });

    const requestSelect = document.getElementById('appointment_id');
    const motherSelect = document.getElementById('mother_id');

    if (requestSelect && motherSelect) {

        requestSelect.addEventListener('change', function () {

            const selected = this.options[this.selectedIndex];

            const motherId = selected
                ? selected.dataset.mother
                : '';

            if (motherId) {
                motherSelect.value = motherId;
            }

        });

    }

});
</script>

</body>
</html>
