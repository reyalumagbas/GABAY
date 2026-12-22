
<?php
if (is_file(__DIR__ . '/icons.php')) {
    require_once __DIR__ . '/icons.php';
}

$active_page = 'baby-immunizations';
$page_title = 'Baby Immunization Records';
$page_subtitle = 'Bacolod City Health District - Region VI';

$babies = $babies ?? [];
$selectedBaby = $selectedBaby ?? null;
$immunizationRecords = $immunizationRecords ?? [];
$csrfToken = $csrfToken ?? '';
$saved = $saved ?? false;
$error = $error ?? '';

function baby_escape($value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$vaccines = [
    'bcg' => ['name' => 'BCG', 'doses' => [1], 'schedule' => 'At birth'],
    'hepatitis_b' => ['name' => 'Hepatitis B', 'doses' => [1], 'schedule' => 'At birth'],
    'pentavalent' => ['name' => 'Pentavalent', 'doses' => [1, 2, 3], 'schedule' => '6, 10 and 14 weeks'],
    'opv' => ['name' => 'Oral Polio Vaccine (OPV)', 'doses' => [1, 2, 3], 'schedule' => '6, 10 and 14 weeks'],
    'pcv' => ['name' => 'Pneumococcal Vaccine (PCV)', 'doses' => [1, 2, 3], 'schedule' => '6, 10 and 14 weeks'],
    'ipv' => ['name' => 'Inactivated Polio Vaccine (IPV)', 'doses' => [1, 2], 'schedule' => 'Per local immunization schedule'],
    'mmr' => ['name' => 'Measles-containing Vaccine (MMR)', 'doses' => [1, 2], 'schedule' => 'Per local immunization schedule']
];

$recordsByDose = [];

foreach ($immunizationRecords as $record) {
    $key = (string)$record['vaccine_code'] . '_' . (int)$record['dose_number'];
    $recordsByDose[$key] = $record;
}

$administered = 0;
$recordedDoses = 0;

foreach ($recordsByDose as $record) {
    $recordedDoses++;
    if (($record['status'] ?? '') === 'administered') {
        $administered++;
    }
}

$totalDoses = array_sum(array_map(
    static fn($vaccine) => count($vaccine['doses']),
    $vaccines
));

$babyName = '';

if ($selectedBaby) {
    $babyName = trim((string)($selectedBaby['fname'] ?? ''));
    if ($babyName === '') {
        $babyName = 'Baby #' . (int)$selectedBaby['newborn_id'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= baby_escape($page_title) ?> · GABAY</title>
<link rel="stylesheet" href="/public/css/dashboard.css">
<link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">
<style>
.baby-page{display:flex;flex-direction:column;gap:20px}
.baby-card{background:#fff;border:1px solid #f1d9e4;border-radius:15px;padding:20px}
.baby-title{margin:0 0 7px;color:#293d57;font-size:19px}
.baby-muted{color:#728096;font-size:13px;line-height:1.6}
.baby-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(260px,1fr));gap:15px}
.baby-stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px}
.baby-stat{background:#fff5f9;border:1px solid #f2d8e4;border-radius:12px;padding:17px}
.baby-stat strong{display:block;color:#cb5688;font-size:27px}
.baby-stat span{font-size:12px;color:#65738a}
.baby-table-wrap{overflow-x:auto}
.baby-table{width:100%;border-collapse:collapse}
.baby-table th,.baby-table td{padding:12px;text-align:left;border-bottom:1px solid #f1e1e8}
.baby-table th{color:#40516b;font-size:12px}
.baby-table td{font-size:13px;color:#33445d}
.baby-link{display:inline-block;padding:9px 13px;border-radius:9px;background:#fbe6ef;color:#bd467c;text-decoration:none;font-weight:700}
.baby-link:hover{background:#f6d5e4}
.baby-link.active{background:#dc76a1;color:#fff}
.baby-field{display:flex;flex-direction:column;gap:6px;margin:12px 0}
.baby-field label{font-size:12px;font-weight:700;color:#485771}
.baby-field input,.baby-field select,.baby-field textarea{width:100%;box-sizing:border-box;padding:10px;border:1px solid #ead3de;border-radius:9px;background:#fff;color:#293d57;font:inherit}
.baby-field textarea{min-height:75px;resize:vertical}
.baby-save{width:100%;border:0;background:#dc76a1;color:white;border-radius:9px;padding:12px;font:inherit;font-weight:700;cursor:pointer}
.baby-save:hover{background:#c75689}
.baby-dose{border:1px solid #f1dbe5;border-radius:12px;padding:17px;background:#fff}
.baby-dose h4{margin:0 0 6px;color:#293d57;font-size:15px}
.baby-status{display:inline-block;padding:5px 10px;border-radius:20px;background:#f5f0f3;color:#7b6370;font-size:11px;font-weight:700}
.baby-status.administered{background:#e7f7ef;color:#16794d}
.baby-status.not_given{background:#fff0ee;color:#ae4a46}
.baby-notice{padding:13px 16px;border-radius:10px;background:#e9f7ee;color:#23734c;font-weight:600}
.baby-notice.error{background:#fff0f3;color:#b33157}
.baby-section{margin:22px 0 13px;color:#293d57;font-size:17px}
.baby-select{width:100%;padding:11px;border:1px solid #e8ccda;border-radius:10px;font:inherit;background:#fff;color:#293d57}
@media(max-width:700px){.baby-stats{grid-template-columns:1fr}.baby-card{padding:15px}.baby-table{min-width:650px}}
</style>
</head>
<body>
<div class="app-shell">
<?php require __DIR__ . '/sidebar.php'; ?>
<main class="content">
<?php require __DIR__ . '/topbar.php'; ?>

<div class="baby-page">

<div class="info-banner">
   <span class="info-icon">✓</span>
    <div>
        <h3>Baby Immunization Records</h3>
        <p>View and update recorded vaccinations for registered newborns.</p>
    </div>
</div>

<?php if ($saved): ?>
<div class="baby-notice" role="status">Immunization record saved successfully.</div>
<?php endif; ?>

<?php if ($error !== ''): ?>
<div class="baby-notice error" role="alert">
    <?= $error === 'validation'
        ? 'Please check the vaccine, dose, status and administration date.'
        : 'Unable to save the immunization record. Please try again.' ?>
</div>
<?php endif; ?>

<section class="baby-card">
    <h3 class="baby-title">Registered Babies</h3>
    <p class="baby-muted">Select a baby to open their immunization records.</p>

    <div class="baby-table-wrap">
        <table class="baby-table">
            <thead>
                <tr>
                    <th>Baby</th>
                    <th>Mother</th>
                    <th>Patient ID</th>
                    <th>Birth Date</th>
                    <th>Sex</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$babies): ?>
                <tr><td colspan="6">No registered babies found.</td></tr>
            <?php else: ?>
                <?php foreach ($babies as $baby): ?>
                <?php
                    $name = trim((string)($baby['fname'] ?? ''));
                    if ($name === '') {
                        $name = 'Baby #' . (int)$baby['newborn_id'];
                    }

                    $motherName = trim(
                        (string)($baby['mother_fname'] ?? '') . ' ' .
                        (string)($baby['mother_mname'] ?? '') . ' ' .
                        (string)($baby['mother_lname'] ?? '')
                    );

                    $isSelected = $selectedBaby &&
                        (int)$selectedBaby['newborn_id'] === (int)$baby['newborn_id'];
                ?>
                <tr>
                    <td><?= baby_escape($name) ?></td>
                    <td><?= baby_escape($motherName) ?></td>
                    <td><?= baby_escape($baby['patient_id'] ?? '') ?></td>
                    <td><?= baby_escape($baby['birth_date'] ?? 'Not recorded') ?></td>
                    <td><?= baby_escape(ucfirst((string)($baby['sex'] ?? 'unknown'))) ?></td>
                    <td>
                        <a class="baby-link <?= $isSelected ? 'active' : '' ?>"
                           href="/baby-immunizations?newborn_id=<?= (int)$baby['newborn_id'] ?>#baby-record">
                            <?= $isSelected ? 'Selected' : 'View Records' ?>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php if ($selectedBaby): ?>

<section class="baby-card" id="baby-record">
    <h3 class="baby-title"><?= baby_escape($babyName) ?></h3>
    <p class="baby-muted">
        Mother:
        <?= baby_escape(trim(
            (string)($selectedBaby['mother_fname'] ?? '') . ' ' .
            (string)($selectedBaby['mother_lname'] ?? '')
        )) ?>
        | Date of Birth:
        <?= baby_escape($selectedBaby['birth_date'] ?? 'Not recorded') ?>
    </p>

    <div class="baby-stats">
        <div class="baby-stat">
            <strong><?= (int)$totalDoses ?></strong>
            <span>Tracked Doses</span>
        </div>
        <div class="baby-stat">
            <strong><?= (int)$administered ?></strong>
            <span>Administered</span>
        </div>
        <div class="baby-stat">
            <strong><?= (int)($totalDoses - $administered) ?></strong>
            <span>Not Recorded as Administered</span>
        </div>
    </div>

    <p class="baby-muted">
        Records reflect documented vaccinations only. A missing entry does not
        confirm that a vaccine was not administered. Follow the current
        immunization schedule approved by your healthcare facility.
    </p>
</section>

<section class="baby-card">
    <h3 class="baby-title">Vaccination Checklist</h3>
    <p class="baby-muted">
        Update each vaccine dose separately. Only mark a dose as administered
        when vaccination has been verified.
    </p>

    <?php foreach ($vaccines as $code => $vaccine): ?>
        <h3 class="baby-section"><?= baby_escape($vaccine['name']) ?></h3>
        <p class="baby-muted"><?= baby_escape($vaccine['schedule']) ?></p>

        <div class="baby-grid">
        <?php foreach ($vaccine['doses'] as $dose): ?>
            <?php
                $key = $code . '_' . $dose;
                $record = $recordsByDose[$key] ?? [];
                $status = (string)($record['status'] ?? 'pending');
                $hasRecord = !empty($record);
            ?>

            <form class="baby-dose"
                  method="post"
                  action="/mcp-tracker/immunization/save">

                <h4><?= baby_escape($vaccine['name']) ?> — Dose <?= (int)$dose ?></h4>

                <span class="baby-status <?= baby_escape($status) ?>">
                    <?= baby_escape(ucwords(str_replace('_', ' ', $status))) ?>
                </span>

                <input type="hidden" name="csrf_token" value="<?= baby_escape($csrfToken) ?>">
                <input type="hidden" name="mother_id" value="<?= (int)$selectedBaby['mother_id'] ?>">
                <input type="hidden" name="newborn_id" value="<?= (int)$selectedBaby['newborn_id'] ?>">
                <input type="hidden" name="vaccine_code" value="<?= baby_escape($code) ?>">
                <input type="hidden" name="dose_number" value="<?= (int)$dose ?>">

                <div class="baby-field">
                    <label>Status</label>
                    <select name="status" required>
                        <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="administered" <?= $status === 'administered' ? 'selected' : '' ?>>Administered</option>
                        <option value="not_given" <?= $status === 'not_given' ? 'selected' : '' ?>>Not Given</option>
                    </select>
                </div>

                <div class="baby-field">
                    <label>Date Administered</label>
                    <input type="date"
                           name="date_administered"
                           value="<?= baby_escape($record['date_administered'] ?? '') ?>"
                           max="<?= date('Y-m-d') ?>">
                </div>

                <div class="baby-field">
                    <label>Batch Number</label>
                    <input type="text"
                           name="batch_number"
                           maxlength="100"
                           value="<?= baby_escape($record['batch_number'] ?? '') ?>"
                           placeholder="Enter batch number">
                </div>

                <div class="baby-field">
                    <label>Notes</label>
                    <textarea name="notes"
                              maxlength="2000"
                              placeholder="Enter immunization notes"><?= baby_escape($record['notes'] ?? '') ?></textarea>
                </div>

                <button type="submit" class="baby-save">
                    <?= $hasRecord ? 'Update Immunization' : 'Save Immunization' ?>
                </button>

                <?php if ($hasRecord): ?>
                    <p class="baby-muted">
                        <?php if (!empty($record['provider_name'])): ?>
                            Recorded by: <?= baby_escape($record['provider_name']) ?>
                        <?php endif; ?>
                        <?php if (!empty($record['updated_at'])): ?>
                            <br>Last updated: <?= baby_escape($record['updated_at']) ?>
                        <?php endif; ?>
                    </p>
                <?php endif; ?>
            </form>
        <?php endforeach; ?>
        </div>
    <?php endforeach; ?>
</section>

<?php else: ?>
<section class="baby-card">
    <p class="baby-muted">
        Select <strong>View Records</strong> beside a baby to open the vaccination checklist.
    </p>
</section>
<?php endif; ?>

</div>
</main>
</div>
</body>
</html>
