
<?php


$doctor = $doctor ?? [];
$patient = $patient ?? null;
$error = $error ?? null;
$medicalRecords = $medicalRecords ?? [];
$clinicalAssessments = $clinicalAssessments ?? [];
$assessmentCsrf = $assessmentCsrf ?? '';
$assessmentSaved = $assessmentSaved ?? false;
$assessmentError = $assessmentError ?? null;

function doctorPatientProfileAge(?string $birthDate): string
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

function doctorPatientProfileDate(?string $date): string
{
    if (!$date) {
        return '—';
    }

    $timestamp = strtotime($date);

    return $timestamp ? date('M d, Y', $timestamp) : $date;
}

function doctorPatientProfileTime(?string $time): string
{
    if (!$time) {
        return '—';
    }

    $timestamp = strtotime($time);

    return $timestamp ? date('g:i A', $timestamp) : $time;
}

function doctorPatientProfileValue(mixed $value, string $fallback = '—'): string
{
    if ($value === null) {
        return $fallback;
    }

    $value = trim((string) $value);

    return $value !== '' ? $value : $fallback;
}

function doctorPatientProfileLabel(mixed $value): string
{
    $value = trim((string) $value);

    if ($value === '') {
        return '—';
    }

    return ucwords(str_replace(['_', '-'], ' ', $value));
}

function doctorPatientProfileStatusClass(mixed $status): string
{
    return match (strtolower(trim((string) $status))) {
        'active', 'completed', 'confirmed' => 'success',
        'scheduled', 'pending' => 'warning',
        'cancelled', 'missed', 'inactive' => 'danger',
        default => 'neutral'
    };
}

function doctorPatientProfileInitials(array $patient): string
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

function doctorPatientProfileEscape(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$fullName = '';
$patientId = '';
$delivery = null;
$newborns = [];
$visits = [];
$appointments = [];

if ($patient) {
    $fullName = trim((string) ($patient['full_name'] ?? ''));

    if ($fullName === '') {
        $fullName = trim(
            ($patient['lname'] ?? '') . ', ' .
            ($patient['fname'] ?? '') . ' ' .
            ($patient['mname'] ?? '')
        );
    }

    $patientId = trim((string) ($patient['patient_id'] ?? ''));
    $delivery = $patient['delivery'] ?? null;
    $newborns = $patient['newborns'] ?? [];
    $visits = $patient['visits'] ?? [];
    $appointments = $patient['appointments'] ?? [];
}

$patientFields = [];

if ($patient) {
    $patientFields = [
        'Patient ID' => doctorPatientProfileValue($patientId),
        'Full Name' => doctorPatientProfileValue($fullName),
        'Birth Date' => doctorPatientProfileDate($patient['birth_date'] ?? null),
        'Age' => doctorPatientProfileAge($patient['birth_date'] ?? null) . ' years',
        'Contact Number' => doctorPatientProfileValue($patient['contact_number'] ?? null),
        'Email' => doctorPatientProfileValue($patient['email'] ?? null),
        'Barangay' => doctorPatientProfileValue($patient['barangay'] ?? null),
        'Health Center' => doctorPatientProfileValue($patient['health_center_name'] ?? null),
        'Address' => doctorPatientProfileValue($patient['address'] ?? null),
        'Prenatal Visits' => doctorPatientProfileValue($patient['prenatal_visits'] ?? null),
        'Emergency Contact' => doctorPatientProfileValue($patient['emergency_contact_name'] ?? null),
        'Emergency Number' => doctorPatientProfileValue($patient['emergency_contact_number'] ?? null)
    ];
}

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Patient Record | GABAY</title>

    <link rel="stylesheet" href="/public/css/doctor.css?v=20261107">
    <link rel="stylesheet" href="/public/css/doctor-patient-record.css?v=14">
</head>

<body>

<div class="doctor-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="doctor-main">
        <div class="doctor-main-content">

            <section class="patient-page-heading">
                <div>
                    <p class="doctor-eyebrow">PATIENT MANAGEMENT</p>
                    <h1>Patient Record</h1>
                    <p>Review maternal, delivery, newborn and postnatal care records.</p>
                </div>

                <a href="/doctor/patients" class="patient-back">
                    ← Back to My Patients
                </a>
            </section>

            <?php if (!$patient): ?>

                <div class="patient-error">
                    <div class="patient-error-icon">!</div>

                    <h2>Patient Record Not Available</h2>

                    <p>
                        <?= doctorPatientProfileEscape(
                            $error ?? 'The requested patient record could not be found.'
                        ) ?>
                    </p>

                    <a href="/doctor/patients" class="patient-primary-action">
                        Return to My Patients
                    </a>
                </div>

            <?php else: ?>

                <section class="patient-hero">
                    <div class="patient-identity">
                        <div class="patient-profile-avatar">
                            <?= doctorPatientProfileEscape(
                                doctorPatientProfileInitials($patient)
                            ) ?>
                        </div>

                        <div class="patient-identity-content">
                            <h2><?= doctorPatientProfileEscape($fullName) ?></h2>

                            <div class="patient-id-line">
                                <span class="patient-id">
                                    <?= doctorPatientProfileEscape($patientId) ?>
                                </span>

                                <span class="patient-status <?= doctorPatientProfileEscape(
                                    doctorPatientProfileStatusClass(
                                        $patient['status'] ?? 'active'
                                    )
                                ) ?>">
                                    <?= doctorPatientProfileEscape(
                                        doctorPatientProfileLabel(
                                            $patient['status'] ?? 'active'
                                        )
                                    ) ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="patient-hero-actions">
                        <a
                            href="/doctor/consultations?new=1&amp;patient_id=<?= rawurlencode($patientId) ?>"
                            class="patient-primary-action"
                        >
                            + New Consultation
                        </a>

                        <a
                            href="/doctor/appointments?new=1&amp;patient_id=<?= rawurlencode($patientId) ?>"
                            class="patient-secondary-action"
                        >
                            Schedule Appointment
                        </a>
                    </div>
                </section>

                <section class="patient-summary-grid">
                    <article class="patient-summary-card">
                        <span>AGE</span>

                        <strong>
                            <?= doctorPatientProfileEscape(
                                doctorPatientProfileAge(
                                    $patient['birth_date'] ?? null
                                )
                            ) ?>
                        </strong>

                        <small>Years old</small>
                    </article>

                    <article class="patient-summary-card">
                        <span>POSTNATAL VISITS</span>

                        <strong>
                            <?= number_format(count($visits)) ?>
                        </strong>

                        <small>Recorded consultations</small>
                    </article>

                    <article class="patient-summary-card">
                        <span>NEWBORN RECORDS</span>

                        <strong>
                            <?= number_format(count($newborns)) ?>
                        </strong>

                        <small>Linked newborn records</small>
                    </article>

                    <article class="patient-summary-card">
                        <span>APPOINTMENTS</span>

                        <strong>
                            <?= number_format(count($appointments)) ?>
                        </strong>

                        <small>Total appointment records</small>
                    </article>
                </section>

                <div class="patient-layout-grid">

                    <div class="patient-layout-primary">

                        <section class="patient-section">
                            <div class="patient-section-header">
                                <p class="patient-section-label">MATERNAL PROFILE</p>
                                <h2>Patient Information</h2>
                                <p>Personal and contact information for this postpartum patient.</p>
                            </div>

                            <div class="patient-info-grid">
                                <?php foreach ($patientFields as $label => $value): ?>
                                    <div class="patient-info-item">
                                        <span>
                                            <?= doctorPatientProfileEscape($label) ?>
                                        </span>

                                        <strong>
                                            <?= doctorPatientProfileEscape($value) ?>
                                        </strong>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="patient-section">
                            <div class="patient-section-header">
                                <p class="patient-section-label">CLINICAL HISTORY</p>
                                <h2>Postnatal Consultations</h2>
                                <p>Maternal postnatal visits recorded in GABAY.</p>
                            </div>

                            <?php if (!$visits): ?>

                                <div class="patient-empty">
                                    <div class="patient-empty-icon">✚</div>
                                    <h3>No consultations</h3>
                                    <p>No postnatal consultation records are available for this patient.</p>
                                </div>

                            <?php else: ?>

                                <div class="patient-timeline">
                                    <?php foreach ($visits as $visit): ?>

                                        <?php
                                        $visitText = trim((string) (
                                            ($visit['assessment'] ?? '') ?: ($visit['notes'] ?? '')
                                        ));
                                        ?>

                                        <article class="patient-timeline-item">
                                            <div class="patient-timeline-icon">✚</div>

                                            <div class="patient-timeline-content">
                                                <div class="patient-timeline-heading">
                                                    <div>
                                                        <strong>
                                                            <?= doctorPatientProfileEscape(
                                                                doctorPatientProfileLabel(
                                                                    $visit['visit_type'] ?? 'Postnatal Visit'
                                                                )
                                                            ) ?>
                                                        </strong>

                                                        <?php if (!empty($visit['provider_name'])): ?>
                                                            <span class="patient-provider">
                                                                Provider:
                                                                <?= doctorPatientProfileEscape(
                                                                    trim((string) $visit['provider_name'])
                                                                ) ?>
                                                            </span>
                                                        <?php endif; ?>
                                                    </div>

                                                    <time>
                                                        <?= doctorPatientProfileEscape(
                                                            doctorPatientProfileDate(
                                                                $visit['visit_date'] ?? null
                                                            )
                                                        ) ?>

                                                        <?php if (!empty($visit['visit_time'])): ?>
                                                            · <?= doctorPatientProfileEscape(
                                                                doctorPatientProfileTime(
                                                                    $visit['visit_time']
                                                                )
                                                            ) ?>
                                                        <?php endif; ?>
                                                    </time>
                                                </div>

                                                <?php if ($visitText !== ''): ?>
                                                    <p class="patient-timeline-text">
                                                        <?= doctorPatientProfileEscape($visitText) ?>
                                                    </p>
                                                <?php endif; ?>
                                            </div>
                                        </article>

                                    <?php endforeach; ?>
                                </div>

                            <?php endif; ?>
                        </section>


                <section class="patient-section doctor-clinical-section">
                    <div class="patient-section-header">
                        <p class="patient-section-label">CLINICAL HISTORY</p>
                        <h2>Previous Doctor Assessments</h2>
                        <p>Review previously recorded clinical findings, diagnoses, and recommendations.</p>
                    </div>

                    <?php if (!$clinicalAssessments): ?>

                        <div class="patient-empty">
                            <div class="patient-empty-icon">✚</div>
                            <h3>No clinical assessments yet</h3>
                            <p>Clinical assessments saved by doctors will appear here.</p>
                        </div>

                    <?php else: ?>

                        <div class="doctor-assessment-history">
                            <?php foreach ($clinicalAssessments as $entry): ?>

                                <?php
                                $doctorName = trim(
                                    (string) ($entry['doctor_name'] ?? '')
                                );

                                if ($doctorName === '') {
                                    $doctorName = 'Doctor';
                                }

                                $createdAt = !empty($entry['created_at'])
                                    ? strtotime((string) $entry['created_at'])
                                    : false;

                                $assessmentFields = [
                                    'Clinical Findings' => 'clinical_findings',
                                    'Clinical Assessment' => 'assessment',
                                    'Diagnosis' => 'diagnosis',
                                    'Recommendations' => 'recommendations',
                                    'Follow-up Instructions' => 'follow_up_instructions'
                                ];
                                ?>

                                <article class="doctor-assessment-entry">
                                    <div class="doctor-assessment-top">
                                        <strong>
                                            <?= doctorPatientProfileEscape($doctorName) ?>
                                        </strong>

                                        <span>
                                            <?= $createdAt
                                                ? doctorPatientProfileEscape(
                                                    date('M d, Y · g:i A', $createdAt)
                                                )
                                                : 'Date unavailable' ?>
                                        </span>
                                    </div>

                                    <?php foreach ($assessmentFields as $label => $field): ?>

                                        <?php
                                        $fieldValue = trim(
                                            (string) ($entry[$field] ?? '')
                                        );
                                        ?>

                                        <?php if ($fieldValue !== ''): ?>
                                            <div class="doctor-assessment-detail">
                                                <strong>
                                                    <?= doctorPatientProfileEscape($label) ?>
                                                </strong>

                                                <p>
                                                    <?= nl2br(
                                                        doctorPatientProfileEscape($fieldValue)
                                                    ) ?>
                                                </p>
                                            </div>
                                        <?php endif; ?>

                                    <?php endforeach; ?>
                                </article>

                            <?php endforeach; ?>
                        </div>

                    <?php endif; ?>
                </section>

                <section class="patient-section doctor-clinical-section" id="clinical-assessment">
                    <div class="patient-section-header">
                        <p class="patient-section-label">DOCTOR'S RECORD</p>
                        <h2>Doctor's Clinical Assessment</h2>
                        <p>Record clinical findings, diagnoses, recommendations, and follow-up instructions.</p>
                    </div>
                    <?php if ($assessmentSaved): ?>
                        <div class="doctor-clinical-success" role="status">Clinical assessment saved successfully.</div>
                    <?php endif; ?>
                    <?php if ($assessmentError): ?>
                        <div class="doctor-clinical-error" role="alert"><?= doctorPatientProfileEscape($assessmentError) ?></div>
                    <?php endif; ?>
                    <button type="button" class="doctor-clinical-save" id="openClinicalAssessment" aria-haspopup="dialog" aria-controls="clinicalAssessmentModal">+ Add Clinical Assessment</button>
                </section>


                    </div>

                    <div class="patient-layout-secondary">

                        <section class="patient-section">
                            <div class="patient-section-header">
                                <p class="patient-section-label">DELIVERY</p>
                                <h2>Delivery Information</h2>
                            </div>

                            <?php if (!$delivery): ?>

                                <div class="patient-empty">
                                    <div class="patient-empty-icon">♡</div>
                                    <h3>No delivery record</h3>
                                    <p>No delivery information is currently linked to this patient.</p>
                                </div>

                            <?php else: ?>

                                <div class="patient-delivery-box">
                                    <?php
                                    $deliveryFields = [
                                        'Delivery Date' => doctorPatientProfileDate(
                                            $delivery['delivery_date'] ?? null
                                        ),
                                        'Delivery Time' => doctorPatientProfileTime(
                                            $delivery['delivery_time'] ?? null
                                        ),
                                        'Delivery Type' => doctorPatientProfileLabel(
                                            $delivery['delivery_type'] ?? null
                                        ),
                                        'Delivery Location' => doctorPatientProfileValue(
                                            $delivery['delivery_location'] ?? null
                                        )
                                    ];
                                    ?>

                                    <?php foreach ($deliveryFields as $label => $value): ?>
                                        <div class="patient-delivery-row">
                                            <span>
                                                <?= doctorPatientProfileEscape($label) ?>
                                            </span>

                                            <strong>
                                                <?= doctorPatientProfileEscape($value) ?>
                                            </strong>
                                        </div>
                                    <?php endforeach; ?>
                                </div>

                            <?php endif; ?>
                        </section>

                        <section class="patient-section">
                            <div class="patient-section-header">
                                <p class="patient-section-label">NEWBORN</p>
                                <h2>Newborn Records</h2>
                                <p>Newborn records linked to this mother.</p>
                            </div>

                            <?php if (!$newborns): ?>

                                <div class="patient-empty">
                                    <div class="patient-empty-icon">♡</div>
                                    <h3>No newborn record</h3>
                                    <p>No newborn information is currently available.</p>
                                </div>

                            <?php else: ?>

                                <div class="patient-newborn-list">
                                    <?php foreach ($newborns as $index => $newborn): ?>

                                        <?php
                                        $newbornName = trim(
                                            (string) ($newborn['fname'] ?? '')
                                        );

                                        if ($newbornName === '') {
                                            $newbornName = 'Newborn ' . ($index + 1);
                                        }

                                        $newbornFields = [
                                            'Birth Date' => doctorPatientProfileDate(
                                                $newborn['birth_date'] ?? null
                                            ),
                                            'Birth Time' => doctorPatientProfileTime(
                                                $newborn['birth_time'] ?? null
                                            ),
                                            'Birth Weight' => doctorPatientProfileValue(
                                                $newborn['birth_weight'] ?? null
                                            ),
                                            'Birth Length' => doctorPatientProfileValue(
                                                $newborn['birth_length'] ?? null
                                            ),
                                            'Feeding Method' => doctorPatientProfileLabel(
                                                $newborn['feeding_method'] ?? null
                                            ),
                                            'Care Status' => doctorPatientProfileLabel(
                                                $newborn['care_status'] ?? null
                                            )
                                        ];
                                        ?>

                                        <article class="patient-newborn-card">
                                            <div class="patient-newborn-top">
                                                <strong>
                                                    <?= doctorPatientProfileEscape($newbornName) ?>
                                                </strong>

                                                <?php if (!empty($newborn['sex'])): ?>
                                                    <span class="patient-newborn-badge">
                                                        <?= doctorPatientProfileEscape(
                                                            doctorPatientProfileLabel(
                                                                $newborn['sex']
                                                            )
                                                        ) ?>
                                                    </span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="patient-newborn-details">
                                                <?php foreach ($newbornFields as $label => $value): ?>
                                                    <div class="patient-newborn-detail">
                                                        <span>
                                                            <?= doctorPatientProfileEscape($label) ?>
                                                        </span>

                                                        <strong>
                                                            <?= doctorPatientProfileEscape($value) ?>
                                                        </strong>
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                        </article>

                                    <?php endforeach; ?>
                                </div>

                            <?php endif; ?>
                        </section>

                        <section class="patient-section">
                            <div class="patient-section-header">
                                <p class="patient-section-label">SCHEDULE</p>
                                <h2>Appointments</h2>
                                <p>Recent and upcoming appointment records.</p>
                            </div>

                            <?php if (!$appointments): ?>

                                <div class="patient-empty">
                                    <div class="patient-empty-icon">▣</div>
                                    <h3>No appointments</h3>
                                    <p>No appointments have been recorded for this patient.</p>
                                </div>

                            <?php else: ?>

                                <div class="patient-appointment-list">
                                    <?php foreach (array_slice($appointments, 0, 8) as $appointment): ?>

                                        <?php
                                        $appointmentDate = $appointment['appointment_date'] ?? null;

                                        $dateTimestamp = $appointmentDate
                                            ? strtotime($appointmentDate)
                                            : false;
                                        ?>

                                        <article class="patient-appointment">
                                            <div class="patient-appointment-date">
                                                <strong>
                                                    <?= $dateTimestamp
                                                        ? doctorPatientProfileEscape(
                                                            date('d', $dateTimestamp)
                                                        )
                                                        : '—' ?>
                                                </strong>

                                                <span>
                                                    <?= $dateTimestamp
                                                        ? doctorPatientProfileEscape(
                                                            strtoupper(
                                                                date('M', $dateTimestamp)
                                                            )
                                                        )
                                                        : '' ?>
                                                </span>
                                            </div>

                                            <div class="patient-appointment-info">
                                                <strong>
                                                    <?= doctorPatientProfileEscape(
                                                        doctorPatientProfileLabel(
                                                            $appointment['appointment_type'] ?? 'Appointment'
                                                        )
                                                    ) ?>
                                                </strong>

                                                <span>
                                                    <?= doctorPatientProfileEscape(
                                                        doctorPatientProfileTime(
                                                            $appointment['appointment_time'] ?? null
                                                        )
                                                    ) ?>

                                                    <?php if (!empty($appointment['provider_name'])): ?>
                                                        · <?= doctorPatientProfileEscape(
                                                            trim(
                                                                (string) $appointment['provider_name']
                                                            )
                                                        ) ?>
                                                    <?php endif; ?>
                                                </span>
                                            </div>

                                            <span class="patient-status <?= doctorPatientProfileEscape(
                                                doctorPatientProfileStatusClass(
                                                    $appointment['status'] ?? ''
                                                )
                                            ) ?>">
                                                <?= doctorPatientProfileEscape(
                                                    doctorPatientProfileLabel(
                                                        $appointment['status'] ?? 'scheduled'
                                                    )
                                                ) ?>
                                            </span>
                                        </article>

                                    <?php endforeach; ?>
                                </div>

                            <?php endif; ?>
                        </section>

                
                    </div>

                <section class="patient-section doctor-clinical-section doctor-documents-fullwidth">
                    <div class="patient-section-header">
                        <p class="patient-section-label">PATIENT DOCUMENTS</p>
                        <h2>Medical Documents &amp; Laboratory Results</h2>
                        <p>Review laboratory results and medical documents uploaded by authorized healthcare workers.</p>
                    </div>

                    <?php if (!$medicalRecords): ?>

                        <div class="patient-empty">
                            <div class="patient-empty-icon">▣</div>
                            <h3>No medical documents yet</h3>
                            <p>Uploaded laboratory results, prescriptions, and medical documents will appear here.</p>
                        </div>

                    <?php else: ?>

                        <div class="doctor-document-list">
                            <?php foreach ($medicalRecords as $record): ?>

                                <?php
                                $recordName = trim(
                                    (string) ($record['original_filename'] ?? '')
                                );

                                if ($recordName === '') {
                                    $recordName = 'Medical Document';
                                }

                                $recordType = doctorPatientProfileLabel(
                                    $record['record_type'] ?? 'Other'
                                );

                                $recordDate = doctorPatientProfileDate(
                                    $record['created_at'] ?? null
                                );

                                $uploadedBy = doctorPatientProfileLabel(
                                    $record['uploaded_by_role'] ?? 'Healthcare Worker'
                                );

                                $recordDescription = trim(
                                    (string) ($record['description'] ?? '')
                                );
                                ?>

                                <article class="doctor-document-item">
                                    <div class="doctor-document-info">
                                        <strong>
                                            <?= doctorPatientProfileEscape($recordName) ?>
                                        </strong>

                                        <span>
                                            <?= doctorPatientProfileEscape($recordType) ?>
                                            ·
                                            <?= doctorPatientProfileEscape($recordDate) ?>
                                        </span>

                                        <span>
                                            Uploaded by:
                                            <?= doctorPatientProfileEscape($uploadedBy) ?>
                                        </span>

                                        <?php if ($recordDescription !== ''): ?>
                                            <p>
                                                <?= doctorPatientProfileEscape(
                                                    $recordDescription
                                                ) ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>

                                    <a
                                        class="doctor-document-view"
                                        href="/doctor/patient/medical-record/file?record_id=<?= (int) ($record['record_id'] ?? 0) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                    >
                                        View File
                                    </a>
                                </article>

                            <?php endforeach; ?>
                        </div>

                    <?php endif; ?>
                </section>
                </div>

            <?php endif; ?>

            <footer class="doctor-footer">
                <span>GABAY Postnatal Care &amp; MCP</span>
                <span>Doctor Clinical Portal</span>
            </footer>

        </div>
    </main>
</div>

<style>
.patient-layout-grid { display: grid; grid-template-columns: minmax(0, 1.18fr) minmax(0, 1fr); align-items: start; gap: 20px; width: 100%; }
.patient-layout-primary, .patient-layout-secondary { display: flex; flex-direction: column; gap: 20px; min-width: 0; width: 100%; }
.patient-layout-primary > .patient-section, .patient-layout-secondary > .patient-section { width: 100%; min-width: 0; margin: 0; }
.patient-record-actions-grid { display: grid; grid-template-columns: minmax(0, 1.18fr) minmax(0, 1fr); align-items: stretch; gap: 20px; margin-top: 20px; width: 100%; }
.patient-record-actions-grid > .patient-section { width: 100%; min-width: 0; margin: 0; }
.patient-record-actions-grid .doctor-clinical-section { display: flex; flex-direction: column; justify-content: space-between; gap: 14px; }
.patient-record-actions-grid #openClinicalAssessment { align-self: flex-start; }
.patient-appointment-list { max-height: 410px; overflow-y: auto; }
@media (max-width: 1050px) { .patient-layout-grid, .patient-record-actions-grid { grid-template-columns: minmax(0, 1fr); } }
</style>
<style>
.clinical-modal[hidden] { display: none !important; }
.clinical-modal { position: fixed; inset: 0; z-index: 10000; display: flex; align-items: center; justify-content: center; padding: 20px; background: rgba(30, 38, 55, .55); }
.clinical-modal-panel { display: flex; flex-direction: column; width: min(100%, 720px); max-height: min(90vh, 900px); overflow: hidden; border-radius: 18px; background: #fff; box-shadow: 0 24px 70px rgba(30,38,55,.25); }
.clinical-modal-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; padding: 22px 24px; border-bottom: 1px solid #f0dfe7; }
.clinical-modal-header h2 { margin: 0 0 5px; font-size: 20px; color: #26344b; }
.clinical-modal-header p { margin: 0; color: #8490a0; font-size: 12px; }
.clinical-modal-close { width: 36px; height: 36px; flex-shrink: 0; border: 0; border-radius: 9px; background: #fff0f5; color: #ad5c7e; font-size: 24px; cursor: pointer; }
.clinical-modal-body { overflow-y: auto; padding: 22px 24px 26px; overscroll-behavior: contain; }
.clinical-modal-body .doctor-clinical-form { gap: 15px; }
.clinical-modal-body .doctor-clinical-field textarea { min-height: 80px; }
body.clinical-modal-open { overflow: hidden; }
@media (max-width: 600px) { .clinical-modal { padding: 10px; } .clinical-modal-panel { max-height: 95dvh; } .clinical-modal-header, .clinical-modal-body { padding: 16px; } .clinical-modal-header h2 { font-size: 17px; } }
</style>
<?php if ($patient): ?>

<style>
.doctor-main-content { width:100%; max-width:none; min-width:0; }
.patient-layout-grid { display:grid !important; grid-template-columns:minmax(0,1.12fr) minmax(0,1fr) !important; align-items:start !important; gap:16px !important; }
.patient-layout-primary,.patient-layout-secondary { display:flex !important; flex-direction:column !important; gap:14px !important; min-width:0; align-self:start !important; }
.patient-layout-primary > .patient-section,.patient-layout-secondary > .patient-section { height:auto !important; min-height:0 !important; margin:0 !important; padding:17px 19px !important; }
.patient-layout-grid .patient-section-header { margin-bottom:12px !important; }
.patient-layout-grid .patient-section-header h2 { font-size:16px !important; margin:2px 0 4px !important; line-height:1.3; }
.patient-layout-grid .patient-section-label { color:#cc3373 !important; font-size:10px !important; letter-spacing:.7px; margin-bottom:4px !important; }
.patient-layout-grid .patient-section-header p:last-child { font-size:11px !important; line-height:1.4; }
.patient-layout-grid .patient-empty { min-height:90px !important; padding:14px !important; }
.patient-layout-grid .patient-empty-icon { width:30px !important; height:30px !important; margin-bottom:6px !important; }
.patient-layout-grid .patient-info-grid { gap:7px !important; }
.patient-layout-grid .patient-info-item { padding:9px 11px !important; }
.patient-layout-grid .patient-timeline { gap:9px !important; }
.patient-layout-grid .patient-timeline-content { padding:11px 13px !important; }
.patient-layout-grid .patient-appointment-list { max-height:255px !important; overflow-y:auto; }
.patient-layout-grid .patient-appointment { padding:9px 11px !important; }
.patient-layout-grid .patient-newborn-card { padding:11px !important; }
.patient-layout-grid .doctor-assessment-entry { padding:12px !important; }
.patient-layout-grid .doctor-document-item { padding:11px 13px !important; }
.patient-layout-grid .doctor-clinical-section#clinical-assessment { display:flex !important; flex-direction:row !important; align-items:center !important; justify-content:space-between !important; flex-wrap:wrap; gap:12px !important; padding:18px 19px !important; }
.patient-layout-grid #clinical-assessment .patient-section-header { margin:0 !important; flex:1 1 220px; }
.patient-layout-grid #clinical-assessment .doctor-clinical-save { flex:0 0 auto; margin:0 !important; min-height:39px; padding:10px 15px; font-size:11px; }
.patient-layout-grid #clinical-assessment .doctor-clinical-success,.patient-layout-grid #clinical-assessment .doctor-clinical-error { flex-basis:100%; margin:0; }
.patient-summary-grid { gap:12px !important; margin-bottom:14px !important; }
.patient-summary-card { min-height:90px !important; padding:14px 16px !important; }
.patient-summary-card strong { font-size:24px !important; }
.patient-hero { padding:17px 20px !important; margin-bottom:14px !important; }
.patient-page-heading { margin-bottom:16px !important; }
@media(max-width:1050px) {
 .patient-layout-grid { grid-template-columns:minmax(0,1fr) !important; }
}
@media(max-width:640px) {
 .patient-layout-primary > .patient-section,.patient-layout-secondary > .patient-section { padding:15px !important; }
 .patient-layout-grid #clinical-assessment .doctor-clinical-save { width:100%; }
}
</style>



<style>
.patient-layout-grid {
    display: grid !important;
    grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
    grid-template-rows: auto !important;
    gap: 16px !important;
    align-items: stretch !important;
    width: 100%;
}

.patient-layout-primary,
.patient-layout-secondary {
    display: contents !important;
}

.patient-layout-primary > .patient-section,
.patient-layout-secondary > .patient-section {
    width: 100% !important;
    min-width: 0 !important;
    height: 100% !important;
    margin: 0 !important;
    box-sizing: border-box;
}

.patient-layout-primary > .patient-section:nth-child(1) {
    grid-column: 1;
    grid-row: 1;
}

.patient-layout-secondary > .patient-section:nth-child(1) {
    grid-column: 2;
    grid-row: 1;
}

.patient-layout-primary > .patient-section:nth-child(2) {
    grid-column: 1;
    grid-row: 2;
}

.patient-layout-secondary > .patient-section:nth-child(2) {
    grid-column: 2;
    grid-row: 2;
}

.patient-layout-primary > .patient-section:nth-child(3) {
    grid-column: 1;
    grid-row: 3;
}

.patient-layout-secondary > .patient-section:nth-child(3) {
    grid-column: 2;
    grid-row: 3;
}

.patient-layout-grid > .doctor-documents-fullwidth {
    grid-column: 1 / -1 !important;
    grid-row: 4 !important;
    width: 100% !important;
    min-width: 0 !important;
    margin: 0 !important;
    box-sizing: border-box;
}

.patient-layout-grid > .doctor-documents-fullwidth .doctor-document-list {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px;
}

.patient-layout-primary > #clinical-assessment {
    grid-column: 1 / -1 !important;
    grid-row: 5 !important;
    width: 100% !important;
    max-width: none !important;
    min-width: 0 !important;
    height: auto !important;
    margin: 0 !important;
    box-sizing: border-box;
}

.patient-layout-grid #clinical-assessment {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    justify-content: space-between !important;
    flex-wrap: wrap;
    gap: 16px !important;
    padding: 22px 24px !important;
}

.patient-layout-grid #clinical-assessment .patient-section-header {
    flex: 1 1 250px;
    margin: 0 !important;
}

.patient-layout-grid #clinical-assessment .doctor-clinical-save {
    flex: 0 0 auto;
    margin: 0 !important;
}

.patient-layout-grid #clinical-assessment .doctor-clinical-success,
.patient-layout-grid #clinical-assessment .doctor-clinical-error {
    flex-basis: 100%;
}

@media (max-width: 1050px) {
    .patient-layout-grid {
        grid-template-columns: minmax(0, 1fr) !important;
    }

    .patient-layout-grid > .patient-section,
    .patient-layout-primary > .patient-section,
    .patient-layout-secondary > .patient-section {
        grid-column: 1 !important;
        grid-row: auto !important;
    }

    .patient-layout-grid > .doctor-documents-fullwidth .doctor-document-list {
        grid-template-columns: minmax(0, 1fr);
    }
}

@media (max-width: 640px) {
    .patient-layout-grid #clinical-assessment {
        padding: 18px !important;
    }

    .patient-layout-grid #clinical-assessment .doctor-clinical-save {
        width: 100%;
    }
}
</style>

<div class="clinical-modal" id="clinicalAssessmentModal" hidden>
    <div class="clinical-modal-panel" role="dialog" aria-modal="true" aria-labelledby="clinicalModalTitle" tabindex="-1">
        <div class="clinical-modal-header">
            <div>
                <h2 id="clinicalModalTitle">New Clinical Assessment</h2>
                <p>Enter the patient's clinical findings and care plan.</p>
            </div>
            <button type="button" class="clinical-modal-close" id="closeClinicalAssessment" aria-label="Close clinical assessment">&times;</button>
        </div>
        <div class="clinical-modal-body">
                    <form
                        method="POST"
                        action="/doctor/patient/assessment/save"
                        class="doctor-clinical-form"
                    >
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= doctorPatientProfileEscape($assessmentCsrf) ?>"
                        >

                        <input
                            type="hidden"
                            name="patient_id"
                            value="<?= doctorPatientProfileEscape($patientId) ?>"
                        >

                        <div class="doctor-clinical-field">
                            <label for="clinical_findings">
                                Clinical Findings *
                            </label>

                            <textarea
                                id="clinical_findings"
                                name="clinical_findings"
                                rows="4"
                                maxlength="10000"
                                required
                                placeholder="Enter clinical observations, vital signs, and relevant examination findings"
                            ></textarea>
                        </div>

                        <div class="doctor-clinical-field">
                            <label for="assessment">
                                Clinical Assessment *
                            </label>

                            <textarea
                                id="assessment"
                                name="assessment"
                                rows="4"
                                maxlength="10000"
                                required
                                placeholder="Enter your professional assessment of the patient's condition"
                            ></textarea>
                        </div>

                        <div class="doctor-clinical-field">
                            <label for="diagnosis">
                                Diagnosis
                            </label>

                            <textarea
                                id="diagnosis"
                                name="diagnosis"
                                rows="2"
                                maxlength="10000"
                                placeholder="Enter diagnosis, if applicable"
                            ></textarea>
                        </div>

                        <div class="doctor-clinical-field">
                            <label for="recommendations">
                                Recommendations *
                            </label>

                            <textarea
                                id="recommendations"
                                name="recommendations"
                                rows="4"
                                maxlength="10000"
                                required
                                placeholder="Enter recommendations, care instructions, and treatment plans"
                            ></textarea>
                        </div>

                        <div class="doctor-clinical-field">
                            <label for="follow_up_instructions">
                                Follow-up Instructions
                            </label>

                            <textarea
                                id="follow_up_instructions"
                                name="follow_up_instructions"
                                rows="3"
                                maxlength="10000"
                                placeholder="Enter follow-up plans, monitoring instructions, or return visit recommendations"
                            ></textarea>
                        </div>

                        <div class="doctor-clinical-actions">
                            <button type="submit" class="doctor-clinical-save">
                                Save Clinical Assessment
                            </button>
                        </div>
                    </form>
        </div>
    </div>
</div>
<?php endif; ?>
<script>
(function () {
    const modal = document.getElementById('clinicalAssessmentModal');
    const openButton = document.getElementById('openClinicalAssessment');
    const closeButton = document.getElementById('closeClinicalAssessment');
    if (!modal || !openButton || !closeButton) return;
    const panel = modal.querySelector('.clinical-modal-panel');
    let previousFocus = null;
    function openModal() {
        previousFocus = document.activeElement;
        modal.hidden = false;
        document.body.classList.add('clinical-modal-open');
        panel.focus();
    }
    function closeModal() {
        modal.hidden = true;
        document.body.classList.remove('clinical-modal-open');
        (previousFocus || openButton).focus();
    }
    openButton.addEventListener('click', openModal);
    closeButton.addEventListener('click', closeModal);
    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', function (event) {
        if (modal.hidden) return;
        if (event.key === 'Escape') { closeModal(); return; }
        if (event.key !== 'Tab') return;
        const focusables = Array.from(modal.querySelectorAll('button:not([disabled]), textarea:not([disabled]), input:not([disabled]), a[href]'));
        if (!focusables.length) { event.preventDefault(); return; }
        const first = focusables[0], last = focusables[focusables.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
    const hasAssessmentError = <?= $assessmentError ? 'true' : 'false' ?>;
    if (hasAssessmentError) openModal();
})();
</script>

</body>
</html>
