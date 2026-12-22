<?php

$doctor = $doctor ?? [];
$patients = $patients ?? [];
$consultations = $consultations ?? [];
$errors = $errors ?? [];
$old = $old ?? [];
$saved = $saved ?? false;
$showNew = $showNew ?? false;

$doctorName = trim(
    ($doctor['fname'] ?? '') . ' ' .
    ($doctor['lname'] ?? '')
);

if ($doctorName === '') {
    $doctorName = $user['name'] ?? 'Doctor';
}

$initials = '';

if (!empty($doctor['fname'])) {
    $initials .= strtoupper(
        substr(
            (string) $doctor['fname'],
            0,
            1
        )
    );
}

if (!empty($doctor['lname'])) {
    $initials .= strtoupper(
        substr(
            (string) $doctor['lname'],
            0,
            1
        )
    );
}

if ($initials === '') {
    $initials = 'DR';
}

$profilePhoto = trim(
    (string) ($doctor['profile_photo'] ?? '')
);

function doctorConsultationPatientName(array $patient): string
{
    if (!empty($patient['full_name'])) {
        return trim(
            (string) $patient['full_name']
        );
    }

    $name = trim(
        ($patient['lname'] ?? '') .
        ', ' .
        ($patient['fname'] ?? '') .
        ' ' .
        ($patient['mname'] ?? '')
    );

    return $name !== ''
        ? $name
        : 'Unnamed Patient';
}

function doctorConsultationInitials(array $row): string
{
    $initials = '';

    if (!empty($row['fname'])) {
        $initials .= strtoupper(
            substr(
                (string) $row['fname'],
                0,
                1
            )
        );
    }

    if (!empty($row['lname'])) {
        $initials .= strtoupper(
            substr(
                (string) $row['lname'],
                0,
                1
            )
        );
    }

    return $initials !== ''
        ? $initials
        : 'P';
}

function doctorConsultationDate(?string $date): string
{
    if (!$date) {
        return '—';
    }

    $timestamp = strtotime($date);

    return $timestamp
        ? date('M d, Y', $timestamp)
        : $date;
}

function doctorConsultationTime(?string $time): string
{
    if (!$time) {
        return '—';
    }

    $timestamp = strtotime($time);

    return $timestamp
        ? date('g:i A', $timestamp)
        : $time;
}

function doctorConsultationLabel(mixed $value): string
{
    $value = trim(
        (string) $value
    );

    if ($value === '') {
        return '—';
    }

    $labels = [
        'day_1' =>
            'Day 1 Postnatal Checkup',
        'day_3' =>
            'Day 3 Postnatal Checkup',
        'day_7_14' =>
            '7–14 Day Postnatal Checkup',
        'week_6' =>
            '6-Week Postnatal Checkup',
        'follow_up' =>
            'Follow-up',
        'other' =>
            'Other'
    ];

    return $labels[$value]
        ?? ucwords(
            str_replace(
                ['_', '-'],
                ' ',
                $value
            )
        );
}

$totalConsultations = count($consultations);

$todayConsultations = 0;

$currentMonthConsultations = 0;

$uniquePatients = [];

foreach ($consultations as $consultation) {
    $visitDate =
        $consultation['visit_date']
        ?? null;

    if (
        $visitDate &&
        date(
            'Y-m-d',
            strtotime($visitDate)
        ) === date('Y-m-d')
    ) {
        $todayConsultations++;
    }

    if (
        $visitDate &&
        date(
            'Y-m',
            strtotime($visitDate)
        ) === date('Y-m')
    ) {
        $currentMonthConsultations++;
    }

    $motherId = (int) (
        $consultation['mother_id']
        ?? 0
    );

    if ($motherId > 0) {
        $uniquePatients[$motherId] = true;
    }
}

$uniquePatientCount =
    count($uniquePatients);

?>
<!DOCTYPE html>
<html lang="en">
<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Consultations | GABAY</title>

  
<link rel="stylesheet" href="/public/css/doctor.css?v=20261107">
<link rel="stylesheet" href="/public/css/doctor-consultations.css?v=20261107">


    

</head>

<body>

<div class="doctor-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="doctor-main">

        <div class="consultations-heading">

            <div>

                <p class="doctor-eyebrow">
                    CLINICAL CARE
                </p>

                <h1>
                    Consultations
                </h1>

                <p>
                    Record and review postnatal
                    consultations for GABAY patients.
                </p>

            </div>

            <?php if (!$showNew): ?>

                <a
                    href="/doctor/consultations?new=1"
                    class="consultation-primary-button"
                >
                    + New Consultation
                </a>

            <?php else: ?>

                <a
                    href="/doctor/consultations"
                    class="consultation-secondary-button"
                >
                    Close Form
                </a>

            <?php endif; ?>

        </div>

        <?php if ($saved): ?>

            <div class="consultation-alert success">

                <div class="consultation-alert-icon">
                    ✓
                </div>

                <div>

                    <strong>
                        Consultation saved
                    </strong>

                    <p>
                        The postnatal consultation
                        was successfully recorded.
                    </p>

                </div>

            </div>

        <?php endif; ?>

        <?php if (!empty($errors['database'])): ?>

            <div class="consultation-alert error">

                <div class="consultation-alert-icon">
                    !
                </div>

                <div>

                    <strong>
                        Unable to save consultation
                    </strong>

                    <p>
                        <?= htmlspecialchars(
                            $errors['database']
                        ) ?>
                    </p>

                </div>

            </div>

        <?php endif; ?>

        <section class="consultation-summary-grid">

            <article class="consultation-summary-card">

                <div class="consultation-summary-icon">
                    ✚
                </div>

                <div>

                    <span>
                        TOTAL CONSULTATIONS
                    </span>

                    <strong>
                        <?= number_format(
                            $totalConsultations
                        ) ?>
                    </strong>

                    <small>
                        Your recorded consultations
                    </small>

                </div>

            </article>

            <article class="consultation-summary-card">

                <div class="consultation-summary-icon">
                    ◷
                </div>

                <div>

                    <span>
                        TODAY
                    </span>

                    <strong>
                        <?= number_format(
                            $todayConsultations
                        ) ?>
                    </strong>

                    <small>
                        Consultations today
                    </small>

                </div>

            </article>

            <article class="consultation-summary-card">

                <div class="consultation-summary-icon">
                    ▣
                </div>

                <div>

                    <span>
                        THIS MONTH
                    </span>

                    <strong>
                        <?= number_format(
                            $currentMonthConsultations
                        ) ?>
                    </strong>

                    <small>
                        Monthly consultations
                    </small>

                </div>

            </article>

            <article class="consultation-summary-card">

                <div class="consultation-summary-icon">
                    ♙
                </div>

                <div>

                    <span>
                        PATIENTS SEEN
                    </span>

                    <strong>
                        <?= number_format(
                            $uniquePatientCount
                        ) ?>
                    </strong>

                    <small>
                        Unique patients
                    </small>

                </div>

            </article>

        </section>

        <?php if ($showNew): ?>

            <section class="consultation-form-card">

                <div class="consultation-card-heading">

                    <div>

                        <p class="consultation-label">
                            NEW RECORD
                        </p>

                        <h2>
                            New Postnatal Consultation
                        </h2>

                        <p>
                            Record the patient's
                            postnatal assessment and
                            clinical notes.
                        </p>

                    </div>

                    <div class="consultation-form-badge">
                        Doctor Consultation
                    </div>

                </div>

                <form
                    method="POST"
                    action="/doctor/consultations<?= !empty($_GET['patient_id'])
                        ? '?patient_id=' .
                            rawurlencode(
                                (string) $_GET['patient_id']
                            )
                        : ''
                    ?>"
                    class="consultation-form"
                >

                    <div class="consultation-form-grid">

                        <div class="consultation-field consultation-field-full">

                            <label for="mother_id">
                                Patient
                                <span>*</span>
                            </label>

                            <div class="consultation-patient-search">

                                <input
                                    type="text"
                                    id="patientSearch"
                                    placeholder="Search patient name, ID or barangay..."
                                    autocomplete="off"
                                >

                            </div>

                            <select
                                name="mother_id"
                                id="mother_id"
                                required
                            >

                                <option value="">
                                    Select a patient
                                </option>

                                <?php foreach (
                                    $patients as $patient
                                ): ?>

                                    <?php

                                    $motherId = (int) (
                                        $patient['mother_id']
                                        ?? 0
                                    );

                                    $patientId = trim(
                                        (string) (
                                            $patient['patient_id']
                                            ?? ''
                                        )
                                    );

                                    $patientName =
                                        doctorConsultationPatientName(
                                            $patient
                                        );

                                    $barangay = trim(
                                        (string) (
                                            $patient['barangay']
                                            ?? ''
                                        )
                                    );

                                    $searchValue =
                                        strtolower(
                                            $patientId .
                                            ' ' .
                                            $patientName .
                                            ' ' .
                                            $barangay
                                        );

                                    ?>

                                    <option
                                        value="<?= $motherId ?>"
                                        data-search="<?= htmlspecialchars(
                                            $searchValue
                                        ) ?>"
                                        <?= (string) $motherId ===
                                            (string) (
                                                $old['mother_id']
                                                ?? ''
                                            )
                                            ? 'selected'
                                            : ''
                                        ?>
                                    >
                                        <?= htmlspecialchars(
                                            $patientId
                                        ) ?>
                                        —
                                        <?= htmlspecialchars(
                                            $patientName
                                        ) ?>
                                        <?= $barangay !== ''
                                            ? ' — ' .
                                                htmlspecialchars(
                                                    $barangay
                                                )
                                            : ''
                                        ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                            <?php if (
                                !empty(
                                    $errors['mother_id']
                                )
                            ): ?>

                                <small class="consultation-error">
                                    <?= htmlspecialchars(
                                        $errors['mother_id']
                                    ) ?>
                                </small>

                            <?php endif; ?>

                        </div>

                        <div class="consultation-field">

                            <label for="visit_date">
                                Visit Date & Time
                                <span>*</span>
                            </label>

                            <input
                                type="datetime-local"
                                id="visit_date"
                                name="visit_date"
                                value="<?= htmlspecialchars(
                                    $old['visit_date']
                                    ?? ''
                                ) ?>"
                                required
                            >

                            <?php if (
                                !empty(
                                    $errors['visit_date']
                                )
                            ): ?>

                                <small class="consultation-error">
                                    <?= htmlspecialchars(
                                        $errors['visit_date']
                                    ) ?>
                                </small>

                            <?php endif; ?>

                        </div>

                        <div class="consultation-field">

                            <label for="visit_type">
                                Visit Type
                                <span>*</span>
                            </label>

                            <select
                                id="visit_type"
                                name="visit_type"
                                required
                            >

                                <option
                                    value="day_1"
                                    <?= (
                                        $old['visit_type']
                                        ?? ''
                                    ) === 'day_1'
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    Day 1 Postnatal Checkup
                                </option>

                                <option
                                    value="day_3"
                                    <?= (
                                        $old['visit_type']
                                        ?? ''
                                    ) === 'day_3'
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    Day 3 Postnatal Checkup
                                </option>

                                <option
                                    value="day_7_14"
                                    <?= (
                                        $old['visit_type']
                                        ?? ''
                                    ) === 'day_7_14'
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    7–14 Day Postnatal Checkup
                                </option>

                                <option
                                    value="week_6"
                                    <?= (
                                        $old['visit_type']
                                        ?? ''
                                    ) === 'week_6'
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    6-Week Postnatal Checkup
                                </option>

                                <option
                                    value="follow_up"
                                    <?= (
                                        $old['visit_type']
                                        ?? ''
                                    ) === 'follow_up'
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    Follow-up
                                </option>

                                <option
                                    value="other"
                                    <?= (
                                        $old['visit_type']
                                        ?? ''
                                    ) === 'other'
                                        ? 'selected'
                                        : ''
                                    ?>
                                >
                                    Other
                                </option>

                            </select>

                            <?php if (
                                !empty(
                                    $errors['visit_type']
                                )
                            ): ?>

                                <small class="consultation-error">
                                    <?= htmlspecialchars(
                                        $errors['visit_type']
                                    ) ?>
                                </small>

                            <?php endif; ?>

                        </div>

                        <div class="consultation-field consultation-field-full">

                            <label for="findings">
                                Clinical Assessment & Notes
                                <span>*</span>
                            </label>

                            <textarea
                                id="findings"
                                name="findings"
                                rows="8"
                                required
                                placeholder="Enter maternal assessment, vital observations, breastfeeding status, danger signs, wound or perineal condition, medications, counseling provided, recommendations and follow-up instructions..."
                            ><?= htmlspecialchars(
                                $old['findings']
                                ?? ''
                            ) ?></textarea>

                            <div class="consultation-field-help">
                                Include relevant postnatal
                                findings and instructions
                                provided to the patient.
                            </div>

                            <?php if (
                                !empty(
                                    $errors['findings']
                                )
                            ): ?>

                                <small class="consultation-error">
                                    <?= htmlspecialchars(
                                        $errors['findings']
                                    ) ?>
                                </small>

                            <?php endif; ?>

                        </div>

                    </div>

                    <div class="consultation-form-actions">

                        <a
                            href="/doctor/consultations"
                            class="consultation-cancel-button"
                        >
                            Cancel
                        </a>

                        <button
                            type="submit"
                            class="consultation-save-button"
                        >
                            Save Consultation
                        </button>

                    </div>

                </form>

            </section>

        <?php endif; ?>

        <section class="consultation-history-card">

            <div class="consultation-card-heading">

                <div>

                    <p class="consultation-label">
                        CLINICAL HISTORY
                    </p>

                    <h2>
                        Consultation History
                    </h2>

                    <p>
                        Postnatal consultations
                        recorded by you.
                    </p>

                </div>

                <div class="consultation-history-search">

                    <span>⌕</span>

                    <input
                        type="text"
                        id="historySearch"
                        placeholder="Search consultations..."
                        autocomplete="off"
                    >

                </div>

            </div>

            <?php if (!$consultations): ?>

                <div class="consultation-empty">

                    <div class="consultation-empty-icon">
                        ✚
                    </div>

                    <h3>
                        No consultations yet
                    </h3>

                    <p>
                        Your recorded postnatal
                        consultations will appear here.
                    </p>

                    <a
                        href="/doctor/consultations?new=1"
                        class="consultation-primary-button"
                    >
                        + Record First Consultation
                    </a>

                </div>

            <?php else: ?>

                <div class="consultation-table-scroll">

                    <table
                        class="consultation-table"
                        id="consultationTable"
                    >

                        <thead>

                            <tr>
                                <th>Patient</th>
                                <th>Patient ID</th>
                                <th>Visit Date</th>
                                <th>Visit Type</th>
                                <th>Assessment</th>
                                <th>Action</th>
                            </tr>

                        </thead>

                        <tbody>

                            <?php foreach (
                                $consultations
                                as $consultation
                            ): ?>

                                <?php

                                $patientId = trim(
                                    (string) (
                                        $consultation[
                                            'patient_id'
                                        ]
                                        ?? ''
                                    )
                                );

                                $patientName =
                                    doctorConsultationPatientName(
                                        $consultation
                                    );

                                $assessment = trim(
                                    (string) (
                                        $consultation[
                                            'assessment'
                                        ]
                                        ?? $consultation[
                                            'notes'
                                        ]
                                        ?? ''
                                    )
                                );

                                $searchText =
                                    strtolower(
                                        $patientName .
                                        ' ' .
                                        $patientId .
                                        ' ' .
                                        (
                                            $consultation[
                                                'barangay'
                                            ]
                                            ?? ''
                                        ) .
                                        ' ' .
                                        (
                                            $consultation[
                                                'visit_type_label'
                                            ]
                                            ?? ''
                                        )
                                    );

                                ?>

                                <tr
                                    data-search="<?= htmlspecialchars(
                                        $searchText
                                    ) ?>"
                                >

                                    <td>

                                        <div class="consultation-patient">

                                            <div class="consultation-avatar">
                                                <?= htmlspecialchars(
                                                    doctorConsultationInitials(
                                                        $consultation
                                                    )
                                                ) ?>
                                            </div>

                                            <div>

                                                <strong>
                                                    <?= htmlspecialchars(
                                                        $patientName
                                                    ) ?>
                                                </strong>

                                                <span>
                                                    <?= htmlspecialchars(
                                                        $consultation[
                                                            'barangay'
                                                        ]
                                                        ?? 'No barangay'
                                                    ) ?>
                                                </span>

                                            </div>

                                        </div>

                                    </td>

                                    <td>

                                        <span class="consultation-id">
                                            <?= htmlspecialchars(
                                                $patientId
                                            ) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <strong class="consultation-date">
                                            <?= htmlspecialchars(
                                                doctorConsultationDate(
                                                    $consultation[
                                                        'visit_date'
                                                    ]
                                                    ?? null
                                                )
                                            ) ?>
                                        </strong>

                                        <span class="consultation-time">
                                            <?= htmlspecialchars(
                                                doctorConsultationTime(
                                                    $consultation[
                                                        'visit_time'
                                                    ]
                                                    ?? null
                                                )
                                            ) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <span class="consultation-type">
                                            <?= htmlspecialchars(
                                                $consultation[
                                                    'visit_type_label'
                                                ]
                                                ?? doctorConsultationLabel(
                                                    $consultation[
                                                        'visit_type'
                                                    ]
                                                    ?? ''
                                                )
                                            ) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <p class="consultation-assessment">
                                            <?= htmlspecialchars(
                                                $assessment !== ''
                                                    ? $assessment
                                                    : 'No assessment recorded.'
                                            ) ?>
                                        </p>

                                    </td>

                                    <td>

                                        <a
                                            href="/doctor/patient?patient_id=<?= rawurlencode(
                                                $patientId
                                            ) ?>"
                                            class="consultation-view-button"
                                        >
                                            View Patient
                                        </a>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

                <div
                    class="consultation-no-results"
                    id="consultationNoResults"
                >
                    No consultations match your search.
                </div>

            <?php endif; ?>

        </section>

        <footer class="doctor-footer">

            <span>
                GABAY Postnatal Care & MCP
            </span>

            <span>
                Doctor Clinical Portal
            </span>

        </footer>

    </main>

</div>

<script>
const patientSearch = document.getElementById('patientSearch');
const patientSelect = document.getElementById('mother_id');

if (patientSearch && patientSelect) {
    const originalOptions = Array.from(
        patientSelect.options
    ).map(option => ({
        value: option.value,
        text: option.textContent,
        search: option.dataset.search || '',
        selected: option.selected
    }));

    patientSearch.addEventListener('input', function () {
        const term = this.value
            .trim()
            .toLowerCase();

        const currentValue =
            patientSelect.value;

        patientSelect.innerHTML = '';

        originalOptions.forEach(option => {
            if (
                option.value === '' ||
                option.search.includes(term)
            ) {
                const element =
                    document.createElement('option');

                element.value =
                    option.value;

                element.textContent =
                    option.text;

                element.dataset.search =
                    option.search;

                if (
                    option.value ===
                    currentValue
                ) {
                    element.selected = true;
                }

                patientSelect.appendChild(
                    element
                );
            }
        });
    });
}

const historySearch =
    document.getElementById('historySearch');

const consultationTable =
    document.getElementById('consultationTable');

const consultationNoResults =
    document.getElementById(
        'consultationNoResults'
    );

if (historySearch && consultationTable) {
    historySearch.addEventListener(
        'input',
        function () {
            const term = this.value
                .trim()
                .toLowerCase();

            const rows =
                consultationTable.querySelectorAll(
                    'tbody tr'
                );

            let visible = 0;

            rows.forEach(row => {
                const search =
                    row.dataset.search || '';

                const matches =
                    search.includes(term);

                row.style.display =
                    matches
                        ? ''
                        : 'none';

                if (matches) {
                    visible++;
                }
            });

            if (consultationNoResults) {
                consultationNoResults.style.display =
                    visible === 0
                        ? 'block'
                        : 'none';
            }
        }
    );
}
</script>

</body>
</html>