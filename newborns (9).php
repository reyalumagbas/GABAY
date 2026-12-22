
<?php

$newborns = $newborns ?? [];
$search = trim((string) ($_GET['search'] ?? ''));

$escape = static fn ($value): string =>
    htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$formatDate = static function ($date): string {
    if (empty($date)) {
        return '—';
    }

    $timestamp = strtotime((string) $date);

    return $timestamp ? date('M d, Y', $timestamp) : '—';
};

$filteredNewborns = array_values(array_filter(
    $newborns,
    static function (array $newborn) use ($search): bool {
        if ($search === '') {
            return true;
        }

        $motherName = trim(implode(' ', array_filter([
            $newborn['mother_fname'] ?? '',
            $newborn['mother_mname'] ?? '',
            $newborn['mother_lname'] ?? ''
        ])));

        $fields = [
            $newborn['fname'] ?? '',
            $motherName,
            $newborn['patient_id'] ?? '',
            $newborn['newborn_id'] ?? ''
        ];

        foreach ($fields as $field) {
            if (stripos((string) $field, $search) !== false) {
                return true;
            }
        }

        return false;
    }
));

$counts = [
    'total' => count($newborns),
    'pending' => 0,
    'in_progress' => 0,
    'completed' => 0
];

foreach ($newborns as $newborn) {
    $status = strtolower((string) ($newborn['care_status'] ?? 'pending'));

    if (isset($counts[$status])) {
        $counts[$status]++;
    } else {
        $counts['pending']++;
    }
}

$statusLabels = [
    'pending' => 'Pending',
    'in_progress' => 'In Progress',
    'completed' => 'Completed'
];

$active_page = 'newborns';
$page_title = 'Newborn Management';
$page_subtitle = 'Manage newborn records and postnatal care progress';

$summaryCards = [
    [
        'label' => 'Total Newborns',
        'count' => $counts['total'],
        'note' => 'Registered records',
        'icon' => 'baby',
        'class' => 'newborn-icon-blue'
    ],
    [
        'label' => 'In Progress',
        'count' => $counts['in_progress'],
        'note' => 'Care currently underway',
        'icon' => 'activity',
        'class' => 'newborn-icon-amber'
    ],
    [
        'label' => 'Completed',
        'count' => $counts['completed'],
        'note' => 'Care marked completed',
        'icon' => 'check',
        'class' => 'newborn-icon-green'
    ],
    [
        'label' => 'Pending',
        'count' => $counts['pending'],
        'note' => 'Awaiting care progress',
        'icon' => 'clock',
        'class' => 'newborn-icon-gray'
    ]
];

$newbornIcons = [
    'baby' => '<circle cx="12" cy="12" r="8"/><path d="M12 4c-1.5-2-4 .2-2 2"/><path d="M9 13h.01M15 13h.01"/><path d="M10 16c1.3 1 2.7 1 4 0"/>',
    'activity' => '<path d="M3 12h4l3-6 4 12 3-6h4"/>',
    'check' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
    'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    'search' => '<circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/>',
    'plus' => '<path d="M12 5v14M5 12h14"/>',
    'chevron' => '<path d="m9 6 6 6-6 6"/>'
];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Newborn Management | GABAY</title>

    <link rel="stylesheet" href="/public/css/dashboard.css">
    <link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">
    <link rel="stylesheet" href="/public/css/newborns.css?v=7">
</head>

<body>
<div class="app-shell">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="main-content newborn-layout">

        <div class="newborn-topbar-wrap">
            <?php require __DIR__ . '/topbar.php'; ?>
        </div>

        <section class="content newborn-page">

            <header class="newborn-page-heading">
                <div>
                    <span class="newborn-eyebrow">MATERNAL AND NEWBORN CARE</span>
                    <p class="newborn-page-description">
                        View and manage newborn information and care progress.
                    </p>
                </div>

                <a class="newborn-add-btn" href="/newborn/edit?id=0">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                         stroke-width="2" stroke-linecap="round" stroke-linejoin="round"
                         aria-hidden="true">
                        <?= $newbornIcons['plus'] ?>
                    </svg>
                    <span>Add Newborn</span>
                </a>
            </header>

            <?php if (isset($_GET['saved'])): ?>
                <div class="newborn-alert newborn-alert-success" role="status">
                    Newborn record saved successfully.
                </div>
            <?php endif; ?>

            <div class="newborn-summary-grid">

                <?php foreach ($summaryCards as $card): ?>

                    <article class="newborn-summary-card">

                        <div class="newborn-summary-top">
                            <span class="newborn-summary-label">
                                <?= $escape($card['label']) ?>
                            </span>

                            <span class="newborn-summary-icon <?= $escape($card['class']) ?>">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                     stroke-width="1.8" stroke-linecap="round"
                                     stroke-linejoin="round" aria-hidden="true">
                                    <?= $newbornIcons[$card['icon']] ?>
                                </svg>
                            </span>
                        </div>

                        <strong class="newborn-summary-number">
                            <?= (int) $card['count'] ?>
                        </strong>

                        <span class="newborn-summary-note">
                            <?= $escape($card['note']) ?>
                        </span>

                    </article>

                <?php endforeach; ?>

            </div>

            <section class="newborn-records-card">

                <div class="newborn-records-heading">
                    <div>
                        <h2>Newborn Records</h2>
                        <p>Search and manage registered newborns and their care status.</p>
                    </div>

                    <span class="newborn-record-count">
                        <?= count($filteredNewborns) ?>
                        <?= count($filteredNewborns) === 1 ? 'record' : 'records' ?>
                    </span>
                </div>

                <form class="newborn-search-form" method="GET" action="/newborns">

                    <label class="newborn-search-input" for="newborn-search">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="1.8" stroke-linecap="round"
                             stroke-linejoin="round" aria-hidden="true">
                            <?= $newbornIcons['search'] ?>
                        </svg>

                        <input
                            id="newborn-search"
                            type="search"
                            name="search"
                            value="<?= $escape($search) ?>"
                            placeholder="Search newborn, mother, or patient ID"
                        >
                    </label>

                    <button class="newborn-search-btn" type="submit">
                        Search
                    </button>

                    <?php if ($search !== ''): ?>
                        <a class="newborn-clear-btn" href="/newborns">
                            Clear
                        </a>
                    <?php endif; ?>

                </form>

                <div class="newborn-table-wrapper">

                    <table class="newborn-table">

                        <colgroup>
                            <col class="newborn-col-name">
                            <col class="newborn-col-mother">
                            <col class="newborn-col-patient">
                            <col class="newborn-col-date">
                            <col class="newborn-col-sex">
                            <col class="newborn-col-status">
                            <col class="newborn-col-action">
                        </colgroup>

                        <thead>
                            <tr>
                                <th scope="col">Newborn</th>
                                <th scope="col">Mother</th>
                                <th scope="col">Patient ID</th>
                                <th scope="col">Birth Date</th>
                                <th scope="col">Sex</th>
                                <th scope="col">Care Status</th>
                                <th scope="col">Action</th>
                            </tr>
                        </thead>

                        <tbody>

                        <?php if (empty($filteredNewborns)): ?>

                            <tr>
                                <td colspan="7">
                                    <div class="newborn-empty-state">
                                        <span class="newborn-empty-icon">
                                            <svg viewBox="0 0 24 24" fill="none"
                                                 stroke="currentColor" stroke-width="1.8"
                                                 stroke-linecap="round" stroke-linejoin="round"
                                                 aria-hidden="true">
                                                <?= $newbornIcons['baby'] ?>
                                            </svg>
                                        </span>

                                        <h3>No newborn records found</h3>

                                        <p>
                                            <?= $search !== ''
                                                ? 'Try another search term.'
                                                : 'Add a newborn record to get started.' ?>
                                        </p>
                                    </div>
                                </td>
                            </tr>

                        <?php else: ?>

                            <?php foreach ($filteredNewborns as $newborn): ?>

                                <?php
                                $status = strtolower(
                                    (string) ($newborn['care_status'] ?? 'pending')
                                );

                                if (!isset($statusLabels[$status])) {
                                    $status = 'pending';
                                }

                                $motherName = trim(implode(' ', array_filter([
                                    $newborn['mother_fname'] ?? '',
                                    $newborn['mother_mname'] ?? '',
                                    $newborn['mother_lname'] ?? ''
                                ])));

                                $newbornName = trim(
                                    (string) ($newborn['fname'] ?? '')
                                );

                                if ($newbornName === '') {
                                    $newbornName = 'Unnamed Newborn';
                                }
                                ?>

                                <tr>

                                    <td>
                                        <div class="newborn-person-cell">

                                            <span class="newborn-avatar">
                                                <svg viewBox="0 0 24 24" fill="none"
                                                     stroke="currentColor" stroke-width="1.8"
                                                     stroke-linecap="round" stroke-linejoin="round"
                                                     aria-hidden="true">
                                                    <?= $newbornIcons['baby'] ?>
                                                </svg>
                                            </span>

                                            <div class="newborn-person-info">
                                                <strong><?= $escape($newbornName) ?></strong>
                                                <span>
                                                    ID #<?= (int) ($newborn['newborn_id'] ?? 0) ?>
                                                </span>
                                            </div>

                                        </div>
                                    </td>

                                    <td>
                                        <?= $escape($motherName ?: '—') ?>
                                    </td>

                                    <td>
                                        <span class="newborn-patient-id">
                                            <?= $escape($newborn['patient_id'] ?? '—') ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= $escape($formatDate($newborn['birth_date'] ?? null)) ?>
                                    </td>

                                    <td>
                                        <?= $escape(ucfirst((string) ($newborn['sex'] ?? 'Unknown'))) ?>
                                    </td>

                                    <td>
                                        <span class="newborn-status <?= $escape(str_replace('_', '-', $status)) ?>">
                                            <?= $escape($statusLabels[$status]) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <a
                                            class="newborn-edit-link"
                                            href="/newborn/edit?id=<?= (int) ($newborn['newborn_id'] ?? 0) ?>"
                                        >
                                            Edit
                                            <svg viewBox="0 0 24 24" fill="none"
                                                 stroke="currentColor" stroke-width="2"
                                                 stroke-linecap="round" stroke-linejoin="round"
                                                 aria-hidden="true">
                                                <?= $newbornIcons['chevron'] ?>
                                            </svg>
                                        </a>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </section>

        </section>

    </main>

</div>
</body>
</html>
