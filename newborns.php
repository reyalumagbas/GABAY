<?php

$doctor = $doctor ?? [];
$newborns = $newborns ?? [];
$error = $error ?? '';

function newbornE($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function newbornName(array $newborn, int $index): string
{
    $fullName = trim((string) ($newborn['full_name'] ?? ''));

    if ($fullName !== '') {
        return $fullName;
    }

    $parts = [
        trim((string) ($newborn['fname'] ?? '')),
        trim((string) ($newborn['mname'] ?? '')),
        trim((string) ($newborn['lname'] ?? ''))
    ];

    $parts = array_filter(
        $parts,
        static fn($value) => $value !== ''
    );

    if (!empty($parts)) {
        return implode(' ', $parts);
    }

    return 'Newborn ' . ($index + 1);
}

function newbornMotherName(array $newborn): string
{
    $possibleNames = [
        'mother_name',
        'mother_full_name',
        'patient_name'
    ];

    foreach ($possibleNames as $key) {
        $value = trim((string) ($newborn[$key] ?? ''));

        if ($value !== '') {
            return $value;
        }
    }

    $first = trim((string) (
        $newborn['mother_fname']
        ?? $newborn['patient_fname']
        ?? ''
    ));

    $middle = trim((string) (
        $newborn['mother_mname']
        ?? $newborn['patient_mname']
        ?? ''
    ));

    $last = trim((string) (
        $newborn['mother_lname']
        ?? $newborn['patient_lname']
        ?? ''
    ));

    $parts = array_filter(
        [$first, $middle, $last],
        static fn($value) => $value !== ''
    );

    return !empty($parts)
        ? implode(' ', $parts)
        : '—';
}

function newbornPatientId(array $newborn): string
{
    $keys = [
        'patient_id',
        'mother_patient_id'
    ];

    foreach ($keys as $key) {
        $value = trim((string) ($newborn[$key] ?? ''));

        if ($value !== '') {
            return $value;
        }
    }

    return '';
}

function newbornInitials(string $name): string
{
    $words = preg_split('/\s+/', trim($name));

    if (!$words) {
        return 'NB';
    }

    $initials = '';

    foreach (array_slice($words, 0, 2) as $word) {
        if ($word !== '') {
            $initials .= strtoupper(substr($word, 0, 1));
        }
    }

    return $initials !== '' ? $initials : 'NB';
}

function newbornDate($value): string
{
    $value = trim((string) $value);

    if ($value === '') {
        return '—';
    }

    $timestamp = strtotime($value);

    return $timestamp
        ? date('M d, Y', $timestamp)
        : $value;
}

function newbornValue($value): string
{
    $value = trim((string) $value);

    return $value !== '' ? $value : '—';
}

function newbornLabel($value): string
{
    $value = trim((string) $value);

    if ($value === '') {
        return '—';
    }

    return ucwords(
        str_replace(
            ['_', '-'],
            ' ',
            strtolower($value)
        )
    );
}

function newbornSexClass($sex): string
{
    $sex = strtolower(trim((string) $sex));

    if ($sex === 'male' || $sex === 'm') {
        return 'male';
    }

    if ($sex === 'female' || $sex === 'f') {
        return 'female';
    }

    return 'neutral';
}

function newbornCareStatus(array $newborn): string
{
    $status = trim((string) (
        $newborn['care_status']
        ?? $newborn['status']
        ?? ''
    ));

    if ($status === '') {
        return 'Pending';
    }

    return newbornLabel($status);
}

function newbornCareClass(string $status): string
{
    $status = strtolower(trim($status));

    if (
        in_array(
            $status,
            [
                'completed',
                'complete',
                'fully completed',
                'done'
            ],
            true
        )
    ) {
        return 'completed';
    }

    if (
        in_array(
            $status,
            [
                'in progress',
                'ongoing',
                'active'
            ],
            true
        )
    ) {
        return 'progress';
    }

    return 'pending';
}


$totalNewborns = count($newborns);
$maleCount = 0;
$femaleCount = 0;
$completedCount = 0;

foreach ($newborns as $newborn) {
    $sex = strtolower(trim((string) ($newborn['sex'] ?? '')));

    if ($sex === 'male' || $sex === 'm') {
        $maleCount++;
    }

    if ($sex === 'female' || $sex === 'f') {
        $femaleCount++;
    }

    $careStatus = strtolower(
        newbornCareStatus($newborn)
    );

    if (
        in_array(
            $careStatus,
            [
                'completed',
                'complete',
                'fully completed',
                'done'
            ],
            true
        )
    ) {
        $completedCount++;
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Newborn Records | GABAY</title>

   <link rel="stylesheet" href="/public/css/doctor.css?v=20261107-2">
<link rel="stylesheet" href="/public/css/doctor-newborn.css?v=3">
</head>

<body>

<div class="doctor-layout">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="doctor-main">

        <div class="doctor-main-content">

            <section class="newborn-page-heading">

                <div>

                    <p class="doctor-eyebrow">
                        NEWBORN CARE
                    </p>

                    <h1>Newborn Records</h1>

                    <p>
                        Review newborn information and monitor
                        essential postnatal newborn care.
                    </p>

                </div>

            </section>

            <?php if ($error !== ''): ?>

                <div class="newborn-alert">
                    <?= newbornE($error) ?>
                </div>

            <?php endif; ?>

            <section class="newborn-summary-grid">

                <article class="newborn-summary-card">

                    <div class="newborn-summary-icon">
                        ♡
                    </div>

                    <div>
                        <span>TOTAL NEWBORNS</span>

                        <strong>
                            <?= number_format($totalNewborns) ?>
                        </strong>

                        <small>
                            Registered newborn records
                        </small>
                    </div>

                </article>

                <article class="newborn-summary-card">

                    <div class="newborn-summary-icon">
                        ♂
                    </div>

                    <div>
                        <span>MALE</span>

                        <strong>
                            <?= number_format($maleCount) ?>
                        </strong>

                        <small>
                            Male newborns
                        </small>
                    </div>

                </article>

                <article class="newborn-summary-card">

                    <div class="newborn-summary-icon">
                        ♀
                    </div>

                    <div>
                        <span>FEMALE</span>

                        <strong>
                            <?= number_format($femaleCount) ?>
                        </strong>

                        <small>
                            Female newborns
                        </small>
                    </div>

                </article>

                <article class="newborn-summary-card">

                    <div class="newborn-summary-icon">
                        ✓
                    </div>

                    <div>
                        <span>CARE COMPLETED</span>

                        <strong>
                            <?= number_format($completedCount) ?>
                        </strong>

                        <small>
                            Completed care records
                        </small>
                    </div>

                </article>

            </section>

            <section class="newborn-card">

                <div class="newborn-card-header">

                    <div>

                        <span class="newborn-card-label">
                            NEWBORN MANAGEMENT
                        </span>

                        <h2>Registered Newborns</h2>

                        <p>
                            View birth information, maternal links
                            and newborn care status.
                        </p>

                    </div>

                    <div class="newborn-record-count">
                        <?= number_format($totalNewborns) ?>
                    </div>

                </div>

                <div class="newborn-search-wrap">

                    <div class="newborn-search">

                        <span>⌕</span>

                        <input
                            type="text"
                            id="newbornSearch"
                            placeholder="Search newborn, mother, patient ID or sex..."
                            autocomplete="off"
                        >

                    </div>

                </div>

                <?php if (empty($newborns)): ?>

                    <div class="newborn-empty">

                        <div class="newborn-empty-icon">
                            ♡
                        </div>

                        <h3>No newborn records found</h3>

                        <p>
                            Newborn records will appear here when
                            they are linked to registered mothers.
                        </p>

                    </div>

                <?php else: ?>

                    <div class="newborn-table-wrap">

                        <table class="newborn-table">

                            <thead>

                            <tr>
                                <th>NEWBORN</th>
                                <th>MOTHER</th>
                                <th>BIRTH DATE</th>
                                <th>SEX</th>
                                <th>BIRTH DETAILS</th>
                                <th>FEEDING</th>
                                <th>CARE STATUS</th>
                                <th>ACTION</th>
                            </tr>

                            </thead>

                            <tbody id="newbornTableBody">

                            <?php foreach ($newborns as $index => $newborn): ?>

                                <?php

                                $name = newbornName(
                                    $newborn,
                                    $index
                                );

                                $motherName =
                                    newbornMotherName($newborn);

                                $patientId =
                                    newbornPatientId($newborn);

                                $sex = newbornLabel(
                                    $newborn['sex'] ?? ''
                                );

                                $sexClass = newbornSexClass(
                                    $newborn['sex'] ?? ''
                                );

                                $careStatus =
                                    newbornCareStatus($newborn);

                                $careClass =
                                    newbornCareClass($careStatus);

                                $birthWeight = newbornValue(
                                    $newborn['birth_weight']
                                    ?? null
                                );

                                $birthLength = newbornValue(
                                    $newborn['birth_length']
                                    ?? null
                                );

                                $feedingMethod = newbornLabel(
                                    $newborn['feeding_method']
                                    ?? ''
                                );

                                $searchText = strtolower(
                                    $name . ' ' .
                                    $motherName . ' ' .
                                    $patientId . ' ' .
                                    $sex . ' ' .
                                    $careStatus
                                );

                                ?>

                                <tr
                                    class="newborn-record-row"
                                    data-search="<?= newbornE($searchText) ?>"
                                >

                                    <td>

                                        <div class="newborn-person">

                                            <div class="newborn-avatar">
                                                <?= newbornE(
                                                    newbornInitials($name)
                                                ) ?>
                                            </div>

                                            <div class="newborn-person-info">

                                                <strong>
                                                    <?= newbornE($name) ?>
                                                </strong>

                                                <span>
                                                    Newborn record
                                                </span>

                                            </div>

                                        </div>

                                    </td>

                                    <td>

                                        <div class="newborn-mother">

                                            <strong>
                                                <?= newbornE($motherName) ?>
                                            </strong>

                                            <span>
                                                <?= newbornE(
                                                    $patientId !== ''
                                                        ? $patientId
                                                        : 'No Patient ID'
                                                ) ?>
                                            </span>

                                        </div>

                                    </td>

                                    <td>

                                        <span class="newborn-date">
                                            <?= newbornE(
                                                newbornDate(
                                                    $newborn['birth_date']
                                                    ?? null
                                                )
                                            ) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <span class="newborn-sex <?= newbornE($sexClass) ?>">
                                            <?= newbornE($sex) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <div class="newborn-birth-details">

                                            <span>
                                                <strong>Weight:</strong>
                                                <?= newbornE($birthWeight) ?>
                                            </span>

                                            <span>
                                                <strong>Length:</strong>
                                                <?= newbornE($birthLength) ?>
                                            </span>

                                        </div>

                                    </td>

                                    <td>

                                        <span class="newborn-feeding">
                                            <?= newbornE($feedingMethod) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <span class="newborn-care-status <?= newbornE($careClass) ?>">
                                            <?= newbornE($careStatus) ?>
                                        </span>

                                    </td>

                                    <td>

                                        <?php if ($patientId !== ''): ?>

                                            <a
                                                href="/doctor/patient?patient_id=<?= rawurlencode($patientId) ?>"
                                                class="newborn-view-button"
                                            >
                                                View Mother
                                            </a>

                                        <?php else: ?>

                                            <span class="newborn-unavailable">
                                                Unavailable
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            </tbody>

                        </table>

                    </div>

                    <div
                        class="newborn-no-results"
                        id="newbornNoResults"
                    >
                        No newborn records match your search.
                    </div>

                <?php endif; ?>

            </section>

            <section class="newborn-care-grid">

                <article class="newborn-care-card">

                    <div class="newborn-care-icon">
                        ♡
                    </div>

                    <div>

                        <span>
                            ESSENTIAL NEWBORN CARE
                        </span>

                        <h3>
                            Immediate Care
                        </h3>

                        <p>
                            Monitor thermal care, breastfeeding,
                            cord care and other essential newborn
                            interventions.
                        </p>

                    </div>

                </article>

                <article class="newborn-care-card">

                    <div class="newborn-care-icon">
                        ✓
                    </div>

                    <div>

                        <span>
                            PREVENTIVE CARE
                        </span>

                        <h3>
                            Immunization &amp; Screening
                        </h3>

                        <p>
                            Track BCG, Hepatitis B birth dose,
                            Vitamin K, eye care and jaundice
                            screening.
                        </p>

                    </div>

                </article>

            </section>

            <footer class="doctor-footer">

                <span>
                    GABAY Postnatal Care &amp; MCP Management System
                </span>

                <span>
                    Doctor Portal
                </span>

            </footer>

        </div>

    </main>

</div>

<script>
const newbornSearch = document.getElementById('newbornSearch');
const newbornRows = Array.from(
    document.querySelectorAll('.newborn-record-row')
);
const newbornNoResults =
    document.getElementById('newbornNoResults');

if (newbornSearch) {
    newbornSearch.addEventListener('input', function () {
        const query = this.value.trim().toLowerCase();
        let visible = 0;

        newbornRows.forEach(function (row) {
            const searchText = row.dataset.search || '';
            const matches = searchText.includes(query);

            row.style.display = matches ? '' : 'none';

            if (matches) {
                visible++;
            }
        });

        if (newbornNoResults) {
            newbornNoResults.style.display =
                visible === 0 ? 'block' : 'none';
        }
    });
}
</script>

</body>
</html>