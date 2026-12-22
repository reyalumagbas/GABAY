
<?php

$newborn = $newborn ?? [];
$mothers = $mothers ?? [];
$errors = $errors ?? [];

$isNew = $is_new ?? ((int) ($newborn['newborn_id'] ?? 0) === 0);
$newbornId = (int) ($newborn['newborn_id'] ?? 0);

$escape = static fn ($value): string =>
    htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$motherName = trim(implode(' ', array_filter([
    $newborn['mother_fname'] ?? '',
    $newborn['mother_mname'] ?? '',
    $newborn['mother_lname'] ?? ''
])));

$pageHeading = $isNew ? 'Add Newborn' : 'Edit Newborn Record';
$pageDescription = $isNew
    ? 'Enter the newborn information and associate it with a registered mother.'
    : 'Update newborn information and care progress.';

$active_page = 'newborns';
$page_title = $pageHeading;
$page_subtitle = $pageDescription;

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $escape($pageHeading) ?> | GABAY</title>
    <link rel="stylesheet" href="/public/css/dashboard.css">
    <link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">
    <link rel="stylesheet" href="/public/css/newborns.css?v=10">
</head>
<body>
    <div class="app-shell">
        <?php require __DIR__ . '/sidebar.php'; ?>

       <main class="main-content newborn-layout newborn-form-layout">
    <div class="newborn-topbar-wrap">
        <?php require __DIR__ . '/topbar.php'; ?>
    </div>

            <section class="content newborn-page">
                <header class="newborn-page-heading">
                    <div>
                        <span class="newborn-eyebrow">NEWBORN RECORDS</span>
                        <h1><?= $escape($pageHeading) ?></h1>
                        <p><?= $escape($pageDescription) ?></p>
                    </div>

                    <a class="btn-secondary" href="/newborns">
                        <icon name="arrow-left" />
                        Back to Records
                    </a>
                </header>

                <?php if (!empty($errors['database'])): ?>
                    <div class="newborn-alert newborn-alert-error">
                        <?= $escape($errors['database']) ?>
                    </div>
                <?php endif; ?>

                <form
                    class="newborn-form-card"
                    method="POST"
                    action="/newborn/edit?id=<?= $newbornId ?>"
                >
                    <div class="newborn-records-heading">
                        <div>
                            <h2>Newborn Information</h2>
                            <p>Complete the relevant details below.</p>
                        </div>
                    </div>

                    <div class="newborn-form-grid">
                        <?php if ($isNew): ?>
                            <div class="newborn-form-field newborn-form-wide">
                                <label for="mother_id">Registered Mother <span>*</span></label>
                                <select id="mother_id" name="mother_id" required>
                                    <option value="">Select a mother</option>

                                    <?php foreach ($mothers as $mother): ?>
                                        <?php
                                        $motherId = (int) ($mother['mother_id'] ?? 0);

                                        $displayName = $mother['full_name'] ?? trim(implode(' ', array_filter([
                                            $mother['fname'] ?? $mother['mother_fname'] ?? '',
                                            $mother['mname'] ?? $mother['mother_mname'] ?? '',
                                            $mother['lname'] ?? $mother['mother_lname'] ?? ''
                                        ])));
                                        ?>

                                        <option
                                            value="<?= $motherId ?>"
                                            <?= (string) ($newborn['mother_id'] ?? '') === (string) $motherId ? 'selected' : '' ?>
                                        >
                                            <?= $escape($displayName ?: 'Unnamed Mother') ?>
                                            <?= !empty($mother['patient_id'])
                                                ? ' — ' . $escape($mother['patient_id'])
                                                : '' ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <?php if (!empty($errors['mother_id'])): ?>
                                    <span class="newborn-form-error">
                                        <?= $escape($errors['mother_id']) ?>
                                    </span>
                                <?php endif; ?>

                                <?php if (empty($mothers)): ?>
                                    <span class="newborn-form-error">
                                        Register a mother before adding a newborn.
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="newborn-mother-info newborn-form-wide">
                                <span>Mother</span>
                                <strong>
                                    <?= $escape($motherName ?: 'Mother information unavailable') ?>
                                </strong>

                                <?php if (!empty($newborn['patient_id'])): ?>
                                    <span>
                                        Patient ID: <?= $escape($newborn['patient_id']) ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <div class="newborn-form-field">
                            <label for="fname">Newborn Name <span>*</span></label>
                            <input
                                type="text"
                                id="fname"
                                name="fname"
                                value="<?= $escape($newborn['fname'] ?? '') ?>"
                                placeholder="Enter newborn name"
                                maxlength="150"
                                required
                            >

                            <?php if (!empty($errors['fname'])): ?>
                                <span class="newborn-form-error">
                                    <?= $escape($errors['fname']) ?>
                                </span>
                            <?php endif; ?>
                        </div>

                        <div class="newborn-form-field">
                            <label for="sex">Sex</label>
                            <select id="sex" name="sex">
                                <?php foreach ([
                                    'unknown' => 'Unknown',
                                    'male' => 'Male',
                                    'female' => 'Female'
                                ] as $value => $label): ?>
                                    <option
                                        value="<?= $escape($value) ?>"
                                        <?= ($newborn['sex'] ?? 'unknown') === $value ? 'selected' : '' ?>
                                    >
                                        <?= $escape($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="newborn-form-field">
                            <label for="birth_date">Date of Birth</label>
                            <input
                                type="date"
                                id="birth_date"
                                name="birth_date"
                                value="<?= $escape($newborn['birth_date'] ?? '') ?>"
                            >
                        </div>

                        <div class="newborn-form-field">
                            <label for="birth_time">Time of Birth</label>
                            <input
                                type="time"
                                id="birth_time"
                                name="birth_time"
                                value="<?= $escape(
                                    isset($newborn['birth_time'])
                                        ? substr((string) $newborn['birth_time'], 0, 5)
                                        : ''
                                ) ?>"
                            >
                        </div>

                        <div class="newborn-form-field">
                            <label for="birth_weight">Birth Weight (kg)</label>
                            <input
                                type="number"
                                id="birth_weight"
                                name="birth_weight"
                                value="<?= $escape($newborn['birth_weight'] ?? '') ?>"
                                placeholder="e.g. 3.2"
                                min="0.1"
                                max="20"
                                step="0.01"
                            >
                        </div>

                        <div class="newborn-form-field">
                            <label for="birth_length">Birth Length (cm)</label>
                            <input
    type="number"
    id="birth_length"
    name="birth_length"
    value="<?= $escape($newborn['birth_length'] ?? '') ?>"
    placeholder="e.g. 100.0"
    min="0.1"
    max="100"
    step="0.01"
>
                        </div>

                        <div class="newborn-form-field">
                            <label for="feeding_method">Feeding Method</label>
                            <select id="feeding_method" name="feeding_method">
                                <?php
                                $feedingMethods = [
                                    '' => 'Select feeding method',
                                    'Breastfeeding' => 'Breastfeeding',
                                    'Formula' => 'Formula',
                                    'Mixed Feeding' => 'Mixed Feeding',
                                    'Other' => 'Other'
                                ];
                                ?>

                                <?php foreach ($feedingMethods as $value => $label): ?>
                                    <option
                                        value="<?= $escape($value) ?>"
                                        <?= ($newborn['feeding_method'] ?? '') === $value ? 'selected' : '' ?>
                                    >
                                        <?= $escape($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="newborn-form-field">
                            <label for="care_status">Care Status</label>
                            <select id="care_status" name="care_status">
                                <?php
                                $careStatuses = [
                                    'pending' => 'Pending',
                                    'in_progress' => 'In Progress',
                                    'completed' => 'Completed'
                                ];
                                ?>

                                <?php foreach ($careStatuses as $value => $label): ?>
                                    <option
                                        value="<?= $escape($value) ?>"
                                        <?= ($newborn['care_status'] ?? 'pending') === $value ? 'selected' : '' ?>
                                    >
                                        <?= $escape($label) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="newborn-form-field newborn-form-wide">
                            <label for="notes">Notes</label>
                            <textarea
                                id="notes"
                                name="notes"
                                rows="4"
                                placeholder="Enter relevant newborn care notes"
                            ><?= $escape($newborn['notes'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <div class="newborn-form-actions">
                        <a class="btn-secondary" href="/newborns">Cancel</a>

                        <button
                            class="btn-primary"
                            type="submit"
                            <?= $isNew && empty($mothers) ? 'disabled' : '' ?>
                        >
                            <?= $isNew ? 'Save Newborn' : 'Save Changes' ?>
                        </button>
                    </div>
                </form>
            </section>
        </main>
    </div>
</body>
</html>