
<?php
$active_page = 'patients';
$page_title = 'Edit Patient Profile';
$page_subtitle = 'Maintain the electronic postpartum maternal record.';

$old = is_array($old ?? null) ? $old : [];
$mother = is_array($mother ?? null) ? $mother : [];
$errors = is_array($errors ?? null) ? $errors : [];
$patientId = $patientId ?? '';

$isPostRequest = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';

$bacolodBarangays = [];

for ($i = 1; $i <= 41; $i++) {
    $bacolodBarangays[] = 'Barangay ' . $i;
}

$bacolodBarangays = array_merge($bacolodBarangays, [
    'Alangilan',
    'Alijis',
    'Banago',
    'Bata',
    'Cabug',
    'Estefania',
    'Felisa',
    'Granada',
    'Handumanan',
    'Mandalagan',
    'Mansilingan',
    'Montevista',
    'Pahanocoy',
    'Punta Taytay',
    'Singcang-Airport',
    'Sum-ag',
    'Taculing',
    'Tangub',
    'Villamonte',
    'Vista Alegre'
]);

function edit_url(string $path): string
{
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');

    if ($base === '/' || $base === '.') {
        $base = '';
    }

    return $base . '/' . ltrim($path, '/');
}

$edit_value = function (string $key) use (&$old, &$mother, $isPostRequest): string {
    $old = is_array($old) ? $old : [];
    $mother = is_array($mother) ? $mother : [];
    $post = is_array($_POST ?? null) ? $_POST : [];

    $aliases = [
        'fname' => ['fname', 'first_name'],
        'mname' => ['mname', 'middle_name'],
        'lname' => ['lname', 'last_name'],
        'birth_date' => ['birth_date', 'date_of_birth', 'dob'],
        'contact_number' => ['contact_number', 'contact', 'phone', 'phone_number'],
        'email' => ['email'],
        'address' => ['address', 'home_address'],
        'barangay' => ['barangay'],
        'emergency_contact_name' => ['emergency_contact_name', 'emergency_name'],
        'emergency_contact_number' => ['emergency_contact_number', 'emergency_number'],
        'status' => ['status']
    ];

    $fields = $aliases[$key] ?? [$key];
    $value = '';

    foreach ($fields as $field) {
        if ($isPostRequest && array_key_exists($field, $old)) {
            $value = (string) ($old[$field] ?? '');
            break;
        }

        if ($isPostRequest && array_key_exists($field, $post)) {
            $value = (string) ($post[$field] ?? '');
            break;
        }

        if (array_key_exists($field, $old) && $old[$field] !== null) {
            $value = (string) $old[$field];
            break;
        }

        if (array_key_exists($field, $mother) && $mother[$field] !== null) {
            $value = (string) $mother[$field];
            break;
        }
    }

    if ($key === 'birth_date' && $value !== '') {
        $timestamp = strtotime($value);

        if ($timestamp !== false) {
            $value = date('Y-m-d', $timestamp);
        }
    }

    if ($key === 'status' && $value === '') {
        $value = 'active';
    }

    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
};

$currentBarangay = $edit_value('barangay');
$currentBarangayRaw = htmlspecialchars_decode($currentBarangay, ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8') ?> · GABAY</title>
<link rel="stylesheet" href="/public/css/dashboard.css">
<link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">

<style>
.form-card {
    padding: 25px;
}

.form-card .panel-title {
    margin: 0 0 24px;
    color: #23354d;
    font-size: 19px;
    font-weight: 700;
}

.form-card form {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 17px;
}

.form-card .form-row {
    display: contents;
    margin: 0;
    gap: 0;
}

.form-card .form-row.single .form-field {
    grid-column: 1 / -1;
}

.form-card .form-field label {
    display: block;
    margin-bottom: 7px;
    color: #48566d;
    font-size: 13px;
    font-weight: 600;
}

.form-card .form-field input,
.form-card .form-field select {
    box-sizing: border-box;
    width: 100%;
    min-height: 43px;
    padding: 10px 12px;
    border: 1px solid #e8dfe5;
    border-radius: 9px;
    background: #ffffff;
    color: #29374b;
    font: inherit;
    font-size: 13px;
}

.form-card .form-field input:focus,
.form-card .form-field select:focus {
    outline: none;
    border-color: #e8a6c3;
    box-shadow: 0 0 0 3px #fcebf2;
}

.form-card .form-field small {
    display: block;
    margin-top: 6px;
    color: #c83d65;
    font-size: 12px;
}

.form-card .form-actions {
    grid-column: 1 / -1;
    display: flex;
    justify-content: flex-end;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 10px;
}

@media (max-width: 600px) {
    .form-card {
        padding: 18px;
    }

    .form-card form {
        grid-template-columns: 1fr;
    }

    .form-card .form-row.single .form-field {
        grid-column: auto;
    }

    .form-card .form-actions {
        justify-content: stretch;
    }

    .form-card .form-actions button,
    .form-card .form-actions a {
        flex: 1;
        text-align: center;
    }
}
</style>
</head>
<body>
<div class="app-shell">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="content">
        <?php require __DIR__ . '/topbar.php'; ?>

        <div class="info-banner">
            <div>
                <h3>Patient ID: <?= htmlspecialchars((string) $patientId, ENT_QUOTES, 'UTF-8') ?></h3>
                <p>The unique Patient ID cannot be changed. Update the patient's information below and save.</p>
            </div>
        </div>

        <?php if (!empty($errors['database'])): ?>
            <div class="info-banner" style="margin-top:12px;">
                <div>
                    <h3>Database error</h3>
                    <p><?= htmlspecialchars($errors['database'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
        <?php endif; ?>

        <section class="card form-card" style="margin-top:18px;">
            <p class="panel-title">Maternal Information</p>

            <form method="post" action="<?= htmlspecialchars(edit_url('/patient/edit?patient_id=' . rawurlencode((string) $patientId)), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="patient_id" value="<?= htmlspecialchars((string) $patientId, ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-row">
                    <div class="form-field">
                        <label for="fname">First Name *</label>
                        <input id="fname" name="fname" value="<?= $edit_value('fname') ?>" required>
                        <?php if (isset($errors['fname'])): ?>
                            <small><?= htmlspecialchars($errors['fname'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="mname">Middle Name</label>
                        <input id="mname" name="mname" value="<?= $edit_value('mname') ?>">
                    </div>

                    <div class="form-field">
                        <label for="lname">Last Name *</label>
                        <input id="lname" name="lname" value="<?= $edit_value('lname') ?>" required>
                        <?php if (isset($errors['lname'])): ?>
                            <small><?= htmlspecialchars($errors['lname'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-field">
                        <label for="birth_date">Date of Birth *</label>
                        <input type="date" id="birth_date" name="birth_date" value="<?= $edit_value('birth_date') ?>" required>
                        <?php if (isset($errors['birth_date'])): ?>
                            <small><?= htmlspecialchars($errors['birth_date'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="contact_number">Contact Number *</label>
                        <input id="contact_number" name="contact_number" value="<?= $edit_value('contact_number') ?>" required>
                        <?php if (isset($errors['contact_number'])): ?>
                            <small><?= htmlspecialchars($errors['contact_number'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="status">Patient Status *</label>
                        <select id="status" name="status" required>
                            <option value="active" <?= $edit_value('status') === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $edit_value('status') === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                            <option value="transferred" <?= $edit_value('status') === 'transferred' ? 'selected' : '' ?>>Transferred</option>
                        </select>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="<?= $edit_value('email') ?>">
                    </div>

                    <div class="form-field">
                        <label for="barangay">Barangay *</label>
                        <select id="barangay" name="barangay" required>
                            <option value="">Select Barangay</option>

                            <?php if ($currentBarangayRaw !== '' && !in_array($currentBarangayRaw, $bacolodBarangays, true)): ?>
                                <option value="<?= $currentBarangay ?>" selected>
                                    <?= $currentBarangay ?> (Current value)
                                </option>
                            <?php endif; ?>

                            <?php foreach ($bacolodBarangays as $barangay): ?>
                                <option value="<?= htmlspecialchars($barangay, ENT_QUOTES, 'UTF-8') ?>" <?= $currentBarangayRaw === $barangay ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($barangay, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>

                        <?php if (isset($errors['barangay'])): ?>
                            <small><?= htmlspecialchars($errors['barangay'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row single">
                    <div class="form-field">
                        <label for="address">Home Address *</label>
                        <input id="address" name="address" value="<?= $edit_value('address') ?>" required>
                        <?php if (isset($errors['address'])): ?>
                            <small><?= htmlspecialchars($errors['address'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-row">
                    <div class="form-field">
                        <label for="emergency_contact_name">Emergency Contact Name *</label>
                        <input id="emergency_contact_name" name="emergency_contact_name" value="<?= $edit_value('emergency_contact_name') ?>" required>
                        <?php if (isset($errors['emergency_contact_name'])): ?>
                            <small><?= htmlspecialchars($errors['emergency_contact_name'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>

                    <div class="form-field">
                        <label for="emergency_contact_number">Emergency Contact Number *</label>
                        <input id="emergency_contact_number" name="emergency_contact_number" value="<?= $edit_value('emergency_contact_number') ?>" required>
                        <?php if (isset($errors['emergency_contact_number'])): ?>
                            <small><?= htmlspecialchars($errors['emergency_contact_number'], ENT_QUOTES, 'UTF-8') ?></small>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-actions">
                    <a class="btn-secondary" href="<?= htmlspecialchars(edit_url('/patient?patient_id=' . rawurlencode((string) $patientId)), ENT_QUOTES, 'UTF-8') ?>" style="text-decoration:none;">Cancel</a>
                    <button type="submit" class="btn-primary">Save Patient Profile</button>
                </div>
            </form>
        </section>
    </main>
</div>
</body>
</html>
