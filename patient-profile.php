
<?php
$active_page = 'patients';
$page_title = 'Patient Profile';
$page_subtitle = 'Electronic postpartum maternal record.';

$mother = $mother ?? null;
$patientId = $patientId ?? '';
$error = $error ?? null;
$medicalRecords = $medicalRecords ?? [];
$medicalRecordCsrf = $medicalRecordCsrf ?? '';

if (!function_exists('profile_url')) {
    function profile_url(string $path): string
    {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');

        if ($base === '/' || $base === '.') {
            $base = '';
        }

        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('profile_escape')) {
    function profile_escape($value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('profile_date')) {
    function profile_date(?string $value, string $format = 'M d, Y'): string
    {
        if (!$value) {
            return '—';
        }

        $timestamp = strtotime($value);

        return $timestamp ? date($format, $timestamp) : '—';
    }
}

$documentTypes = [
    'Laboratory Result',
    'Ultrasound',
    'Prescription',
    'Medical Certificate',
    'Other'
];

$documentError = trim((string)($_GET['document_error'] ?? ''));

$documentMessages = [
    'invalid_file' => 'Please select a valid JPG, PNG, or PDF document.',
    'file_size' => 'The selected document exceeds the allowed size.',
    'upload' => 'Unable to upload the document. Please try again.',
    'database' => 'Unable to save the document information.',
    'security' => 'Your session has expired. Refresh the page and try again.',
    'invalid_type' => 'Please select a valid document type.'
];

$documentErrorMessage = $documentMessages[$documentError] ?? (
    $documentError !== '' ? 'Unable to upload the medical document.' : ''
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= profile_escape($page_title) ?> | GABAY</title>

    <link rel="stylesheet" href="/public/css/dashboard.css">
    <link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">

    <style>
        .patient-profile-header {
            padding: 24px;
            margin-bottom: 20px;
        }

        .patient-profile-header-content {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 18px;
        }

        .patient-profile-heading {
            margin: 0 0 7px;
            color: #263e5c;
            font-size: 23px;
            font-weight: 800;
        }

        .patient-profile-id {
            margin: 0;
            color: #8290a5;
            font-size: 13px;
        }

        .patient-profile-id strong {
            color: #c45b89;
        }

        .patient-profile-section {
            padding: 24px;
        }

        .patient-profile-section-title {
            margin: 0 0 20px;
            color: #263e5c;
            font-size: 16px;
            font-weight: 800;
        }

        .patient-profile-information {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .patient-profile-information-item {
            min-width: 0;
        }

        .patient-profile-information-item span {
            display: block;
            margin-bottom: 6px;
            color: #8290a5;
            font-size: 12px;
            font-weight: 600;
        }

        .patient-profile-information-item strong {
            display: block;
            color: #263e5c;
            font-size: 13px;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .patient-profile-information-item.full {
            grid-column: 1 / -1;
        }

        .patient-profile-table {
            width: 100%;
            border-collapse: collapse;
        }

        .patient-profile-table th {
            padding: 14px 16px;
            background: #fff5f9;
            color: #8e6179;
            font-size: 12px;
            font-weight: 700;
            text-align: left;
            white-space: nowrap;
        }

        .patient-profile-table td {
            padding: 15px 16px;
            border-top: 1px solid #f5e4eb;
            color: #536782;
            font-size: 13px;
            vertical-align: middle;
        }

        .patient-profile-table-container {
            width: 100%;
            overflow-x: auto;
        }

        .patient-profile-table-empty {
            padding: 25px !important;
            color: #8290a5 !important;
            text-align: center;
        }

        .patient-medical-card {
            margin-top: 20px;
            padding: 24px;
        }

        .patient-medical-heading {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            flex-wrap: wrap;
            gap: 15px;
            margin-bottom: 22px;
        }

        .patient-medical-heading h3 {
            margin: 0 0 7px;
            color: #263e5c;
            font-size: 17px;
            font-weight: 800;
        }

        .patient-medical-heading p {
            margin: 0;
            color: #8290a5;
            font-size: 13px;
            line-height: 1.6;
        }

        .patient-medical-form {
            padding: 22px;
            border: 1px solid #f3d8e4;
            border-radius: 14px;
            background: #fff9fc;
        }

        .patient-medical-form-title {
            margin: 0 0 18px;
            color: #34445b;
            font-size: 14px;
            font-weight: 800;
        }

        .patient-medical-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
        }

        .patient-medical-field {
            min-width: 0;
        }

        .patient-medical-field.full {
            grid-column: 1 / -1;
        }

        .patient-medical-field label {
            display: block;
            margin-bottom: 8px;
            color: #48566d;
            font-size: 13px;
            font-weight: 700;
        }

        .patient-medical-field input,
        .patient-medical-field select,
        .patient-medical-field textarea {
            box-sizing: border-box;
            width: 100%;
            padding: 12px;
            border: 1px solid #ebd8e1;
            border-radius: 10px;
            background: #ffffff;
            color: #263e5c;
            font: inherit;
            font-size: 13px;
        }

        .patient-medical-field textarea {
            min-height: 95px;
            resize: vertical;
        }

        .patient-medical-field input:focus,
        .patient-medical-field select:focus,
        .patient-medical-field textarea:focus {
            outline: none;
            border-color: #e6a0c0;
            box-shadow: 0 0 0 3px #fcebf2;
        }

        .patient-medical-upload-note {
            margin: 13px 0 0;
            color: #8290a5;
            font-size: 12px;
            line-height: 1.7;
        }

        .patient-medical-actions {
            display: flex;
            justify-content: flex-end;
            gap: 12px;
            margin-top: 20px;
        }

        .patient-medical-submit {
            padding: 12px 20px;
            border: 1px solid #e889b2;
            border-radius: 10px;
            background: #efa9c7;
            color: #74344f;
            font-size: 13px;
            font-weight: 800;
            cursor: pointer;
        }

        .patient-medical-submit:hover {
            background: #e99cbe;
        }

        .patient-medical-submit:disabled {
            opacity: 0.65;
            cursor: wait;
        }

        .patient-medical-notice {
            margin-bottom: 20px;
            padding: 14px 17px;
            border: 1px solid #f1c9db;
            border-radius: 11px;
            background: #fff2f8;
            color: #a94774;
            font-size: 13px;
            font-weight: 600;
        }

        .patient-medical-notice.error {
            border-color: #efb7c7;
            background: #fff0f3;
            color: #b33355;
        }

        .patient-medical-records {
            margin-top: 22px;
        }

        .patient-medical-records-title {
            margin: 0 0 16px;
            color: #263e5c;
            font-size: 15px;
            font-weight: 800;
        }

        .patient-medical-file-name {
            color: #34445b;
            font-weight: 700;
            overflow-wrap: anywhere;
        }

        .patient-medical-file-size {
            display: block;
            margin-top: 5px;
            color: #8290a5;
            font-size: 11px;
        }

        .patient-medical-type {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 20px;
            background: #fff0f6;
            color: #b45b85;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }

        .patient-medical-links {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
        }

        .patient-medical-link {
            display: inline-block;
            padding: 8px 12px;
            border: 1px solid #efc9da;
            border-radius: 8px;
            background: #fff8fb;
            color: #b45b85;
            font-size: 12px;
            font-weight: 700;
            text-decoration: none;
            white-space: nowrap;
        }

        .patient-medical-link:hover {
            background: #fce6ef;
        }

        .patient-medical-link.download {
            background: #ffffff;
        }

        .patient-profile-history {
            margin-top: 20px;
        }

        .patient-profile-history-header {
            padding: 20px 22px;
        }

        .patient-profile-history-header h3 {
            margin: 0;
            color: #263e5c;
            font-size: 16px;
            font-weight: 800;
        }

        @media (max-width: 900px) {
            .patient-medical-fields {
                grid-template-columns: 1fr;
            }

            .patient-medical-field.full {
                grid-column: auto;
            }
        }

        @media (max-width: 600px) {
            .patient-profile-information {
                grid-template-columns: 1fr;
            }

            .patient-profile-information-item.full {
                grid-column: auto;
            }

            .patient-profile-section,
            .patient-profile-header,
            .patient-medical-card {
                padding: 18px;
            }

            .patient-medical-form {
                padding: 16px;
            }

            .patient-medical-actions {
                justify-content: stretch;
            }

            .patient-medical-submit {
                width: 100%;
            }
        }
    </style>
</head>

<body>
<div class="app-shell">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="content">

        <?php require __DIR__ . '/topbar.php'; ?>

        <?php if ($error): ?>

            <div class="info-banner">
                <div>
                    <h3>Patient Not Found</h3>
                    <p><?= profile_escape($error) ?></p>
                </div>
            </div>

            <p style="margin-top:14px;">
                <a
                    class="btn-secondary"
                    href="<?= profile_escape(profile_url('/patients')) ?>"
                    style="text-decoration:none;display:inline-block;"
                >
                    Back to Patient Search
                </a>
            </p>

        <?php elseif ($mother): ?>

            <?php if (isset($_GET['updated'])): ?>

                <div class="info-banner">
                    <div>
                        <h3>Patient Profile Updated</h3>
                        <p>The changes were saved successfully.</p>
                    </div>
                </div>

            <?php endif; ?>

            <section class="card patient-profile-header">

                <div class="patient-profile-header-content">

                    <div>
                        <p class="panel-title" style="margin:0 0 6px;">
                            Patient Profile
                        </p>

                        <h2 class="patient-profile-heading">
                            <?= profile_escape($mother['full_name'] ?? '') ?>
                        </h2>

                        <p class="patient-profile-id">
                            Patient ID:
                            <strong>
                                <?= profile_escape($mother['patient_id'] ?? '') ?>
                            </strong>
                        </p>
                    </div>

                    <a
                        class="btn-primary"
                        href="<?= profile_escape(
                            profile_url(
                                '/patient/edit?patient_id=' .
                                rawurlencode($mother['patient_id'])
                            )
                        ) ?>"
                        style="text-decoration:none;"
                    >
                        Edit Patient Profile
                    </a>

                </div>

            </section>

            <section class="reg-grid">

                <div class="card patient-profile-section">

                    <h3 class="patient-profile-section-title">
                        Maternal Information
                    </h3>

                    <div class="patient-profile-information">

                        <div class="patient-profile-information-item">
                            <span>First Name</span>
                            <strong><?= profile_escape($mother['fname'] ?? '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Middle Name</span>
                            <strong><?= profile_escape($mother['mname'] ?: '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Last Name</span>
                            <strong><?= profile_escape($mother['lname'] ?? '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Date of Birth</span>
                            <strong><?= profile_date($mother['birth_date'] ?? null) ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Contact Number</span>
                            <strong><?= profile_escape($mother['contact_number'] ?: '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Email Address</span>
                            <strong><?= profile_escape($mother['email'] ?: '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Barangay</span>
                            <strong><?= profile_escape($mother['barangay'] ?: '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item full">
                            <span>Home Address</span>
                            <strong><?= profile_escape($mother['address'] ?: '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Emergency Contact Name</span>
                            <strong><?= profile_escape($mother['emergency_contact_name'] ?: '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Emergency Contact Number</span>
                            <strong><?= profile_escape($mother['emergency_contact_number'] ?: '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Patient Status</span>
                            <strong><?= profile_escape(ucfirst($mother['status'] ?? 'active')) ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Health Center</span>
                            <strong><?= profile_escape($mother['health_center_name'] ?: '—') ?></strong>
                        </div>

                    </div>

                </div>

                <div class="card patient-profile-section">

                    <h3 class="patient-profile-section-title">
                        Delivery &amp; Newborn
                    </h3>

                    <?php
                    $delivery = $mother['delivery'] ?? [];
                    $newborn = $mother['newborn'] ?? [];
                    ?>

                    <div class="patient-profile-information">

                        <div class="patient-profile-information-item">
                            <span>Delivery Date</span>
                            <strong><?= profile_date($delivery['delivery_date'] ?? null) ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Delivery Time</span>
                            <strong><?= profile_escape($delivery['delivery_time'] ?? '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Delivery Type</span>
                            <strong>
                                <?= profile_escape(
                                    ucwords(str_replace('_', ' ', $delivery['delivery_type'] ?? '—'))
                                ) ?>
                            </strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Delivery Facility</span>
                            <strong><?= profile_escape($delivery['delivery_location'] ?? '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Birth Attendant</span>
                            <strong><?= profile_escape($delivery['birth_attendant'] ?? '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Pregnancy Weeks</span>
                            <strong><?= profile_escape($delivery['pregnancy_weeks'] ?? '—') ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Newborn Sex</span>
                            <strong><?= profile_escape(ucfirst($newborn['sex'] ?? '—')) ?></strong>
                        </div>

                        <div class="patient-profile-information-item">
                            <span>Newborn Care Status</span>
                            <strong><?= profile_escape(
                                ucwords(str_replace('_', ' ', $newborn['care_status'] ?? '—'))
                            ) ?></strong>
                        </div>

                    </div>

                </div>

            </section>

            <section class="card patient-medical-card">

                <div class="patient-medical-heading">

                    <div>
                        <h3>Medical Documents</h3>

                        <p>
                            Upload laboratory results, ultrasound reports,
                            prescriptions, and other medical records.
                        </p>
                    </div>

                </div>

                <?php if (isset($_GET['document_saved'])): ?>

                    <div class="patient-medical-notice" role="status">
                        Medical document uploaded successfully.
                    </div>

                <?php endif; ?>

                <?php if ($documentErrorMessage !== ''): ?>

                    <div class="patient-medical-notice error" role="alert">
                        <?= profile_escape($documentErrorMessage) ?>
                    </div>

                <?php endif; ?>

                <form
                    id="patientMedicalUploadForm"
                    class="patient-medical-form"
                    method="POST"
                    action="<?= profile_escape(profile_url('/patient/medical-record/upload')) ?>"
                    enctype="multipart/form-data"
                >

                    <h4 class="patient-medical-form-title">
                        Upload New Medical Document
                    </h4>

                    <input
                        type="hidden"
                        name="csrf_token"
                        value="<?= profile_escape($medicalRecordCsrf) ?>"
                    >

                    <input
                        type="hidden"
                        name="patient_id"
                        value="<?= profile_escape($mother['patient_id']) ?>"
                    >

                    <div class="patient-medical-fields">

                        <div class="patient-medical-field">

                            <label for="record_type">
                                Document Type *
                            </label>

                            <select
                                id="record_type"
                                name="record_type"
                                required
                            >
                                <?php foreach ($documentTypes as $type): ?>
                                    <option value="<?= profile_escape($type) ?>">
                                        <?= profile_escape($type) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                        </div>

                        <div class="patient-medical-field">

                            <label for="medical_document">
                                Select Document *
                            </label>

                            <input
                                type="file"
                                id="medical_document"
                                name="medical_document"
                                accept=".jpg,.jpeg,.png,.pdf"
                                required
                            >

                        </div>

                        <div class="patient-medical-field full">

                            <label for="description">
                                Description
                            </label>

                            <textarea
                                id="description"
                                name="description"
                                maxlength="5000"
                                placeholder="Enter additional information about this document (optional)"
                            ></textarea>

                        </div>

                    </div>

                    <p class="patient-medical-upload-note">
                        Supported formats: JPG, JPEG, PNG, PDF.
                        Maximum file size: 10 MB.
                    </p>

                    <div class="patient-medical-actions">

                        <button
                            type="submit"
                            class="patient-medical-submit"
                            id="patientMedicalSubmit"
                        >
                            Upload Medical Document
                        </button>

                    </div>

                </form>

                <div class="patient-medical-records">

                    <h4 class="patient-medical-records-title">
                        Uploaded Medical Records
                    </h4>

                    <div class="patient-profile-table-container">

                        <table class="patient-profile-table">

                            <thead>
                                <tr>
                                    <th>Document</th>
                                    <th>Type</th>
                                    <th>Description</th>
                                    <th>Uploaded By</th>
                                    <th>Date Uploaded</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>

                            <tbody>

                                <?php if (empty($medicalRecords)): ?>

                                    <tr>
                                        <td
                                            colspan="6"
                                            class="patient-profile-table-empty"
                                        >
                                            No medical documents have been uploaded for this mother.
                                        </td>
                                    </tr>

                                <?php else: ?>

                                    <?php foreach ($medicalRecords as $record): ?>

                                        <?php
                                        $fileSize = (int)($record['file_size'] ?? 0);

                                        $fileSizeLabel = $fileSize >= 1048576
                                            ? number_format($fileSize / 1048576, 2) . ' MB'
                                            : number_format($fileSize / 1024, 2) . ' KB';

                                        $fileUrl = profile_url(
                                            '/patient/medical-record/file?record_id=' .
                                            (int)$record['record_id']
                                        );
                                        ?>

                                        <tr>

                                            <td>
                                                <span class="patient-medical-file-name">
                                                    <?= profile_escape($record['original_filename'] ?? 'Document') ?>
                                                </span>

                                                <span class="patient-medical-file-size">
                                                    <?= profile_escape($fileSizeLabel) ?>
                                                </span>
                                            </td>

                                            <td>
                                                <span class="patient-medical-type">
                                                    <?= profile_escape($record['record_type'] ?? 'Other') ?>
                                                </span>
                                            </td>

                                            <td>
                                                <?= profile_escape(
                                                    trim((string)($record['description'] ?? '')) ?: '—'
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= profile_escape(
                                                    ucfirst($record['uploaded_by_role'] ?? 'worker')
                                                ) ?>
                                            </td>

                                            <td>
                                                <?= profile_date(
                                                    $record['created_at'] ?? null,
                                                    'M d, Y h:i A'
                                                ) ?>
                                            </td>

                                            <td>

                                                <div class="patient-medical-links">

                                                    <a
                                                        class="patient-medical-link"
                                                        href="<?= profile_escape($fileUrl) ?>"
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                    >
                                                        View
                                                    </a>

                                                    <a
                                                        class="patient-medical-link download"
                                                        href="<?= profile_escape($fileUrl . '&download=1') ?>"
                                                    >
                                                        Download
                                                    </a>

                                                </div>

                                            </td>

                                        </tr>

                                    <?php endforeach; ?>

                                <?php endif; ?>

                            </tbody>

                        </table>

                    </div>

                </div>

            </section>

            <section class="card table-card patient-profile-history">

                <div class="patient-profile-history-header">

                    <h3>
                        Postnatal Consultation History
                    </h3>

                </div>

                <div class="patient-profile-table-container">

                    <table class="patient-profile-table">

                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Visit Type</th>
                                <th>Assessment</th>
                                <th>Provider</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($mother['visits'])): ?>

                                <tr>
                                    <td colspan="4" class="patient-profile-table-empty">
                                        No consultation records yet.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($mother['visits'] as $visit): ?>

                                    <tr>

                                        <td>
                                            <?= profile_date($visit['visit_date'] ?? null) ?>
                                        </td>

                                        <td>
                                            <?= profile_escape(
                                                ucwords(str_replace('_', ' ', $visit['visit_type'] ?? '—'))
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= profile_escape(
                                                ($visit['assessment'] ?? '') ?:
                                                ($visit['notes'] ?? '') ?:
                                                '—'
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= profile_escape(
                                                trim((string)($visit['provider_name'] ?? '')) ?: '—'
                                            ) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

            <section class="card table-card patient-profile-history">

                <div class="patient-profile-history-header">

                    <h3>
                        Appointment History
                    </h3>

                </div>

                <div class="patient-profile-table-container">

                    <table class="patient-profile-table">

                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Type</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php if (empty($mother['appointments'])): ?>

                                <tr>
                                    <td colspan="4" class="patient-profile-table-empty">
                                        No appointments yet.
                                    </td>
                                </tr>

                            <?php else: ?>

                                <?php foreach ($mother['appointments'] as $appointment): ?>

                                    <tr>

                                        <td>
                                            <?= profile_date($appointment['appointment_date'] ?? null) ?>
                                        </td>

                                        <td>
                                            <?php
                                            $appointmentTime = $appointment['appointment_time'] ?? null;
                                            ?>
                                            <?= profile_date($appointmentTime, 'h:i A') ?>
                                        </td>

                                        <td>
                                            <?= profile_escape(
                                                ucwords(str_replace('_', ' ', $appointment['appointment_type'] ?? '—'))
                                            ) ?>
                                        </td>

                                        <td>
                                            <?= profile_escape(
                                                ucfirst($appointment['status'] ?? '—')
                                            ) ?>
                                        </td>

                                    </tr>

                                <?php endforeach; ?>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        <?php endif; ?>

    </main>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const form = document.getElementById('patientMedicalUploadForm');
    const fileInput = document.getElementById('medical_document');
    const submitButton = document.getElementById('patientMedicalSubmit');

    if (!form || !fileInput || !submitButton) {
        return;
    }

    form.addEventListener('submit', function (event) {
        if (!fileInput.files || fileInput.files.length === 0) {
            event.preventDefault();
            alert('Please select a medical document.');
            return;
        }

        const file = fileInput.files[0];
        const maxSize = 10 * 1024 * 1024;

        if (file.size > maxSize) {
            event.preventDefault();
            alert('The selected document must not exceed 10 MB.');
            return;
        }

        const extension = file.name.split('.').pop().toLowerCase();

        if (!['jpg', 'jpeg', 'png', 'pdf'].includes(extension)) {
            event.preventDefault();
            alert('Only JPG, JPEG, PNG, and PDF documents are allowed.');
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'Uploading Document...';
    });
});
</script>

</body>
</html>
