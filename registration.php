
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

$active_page = 'registration';
$page_title = 'Mother Registration';
$page_subtitle = 'GABAY Postnatal Care Management';

$old = $old ?? [];
$errors = $errors ?? [];
$savedMother = $savedMother ?? null;

if (!function_exists('reg_escape')) {
    function reg_escape($value): string {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('reg_value')) {
    function reg_value(string $key): string {
        global $old;
        return reg_escape($old[$key] ?? '');
    }
}

$patientId = (string) ($savedMother['patient_id'] ?? '');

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

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= reg_escape($page_title) ?> | GABAY</title>

    <link rel="stylesheet" href="/public/css/dashboard.css">
    <link rel="stylesheet" href="/public/css/gabay-theme.css?v=1">

    <style>
        .reg-layout {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 20px;
    align-items: start;
    width: 100%;
}

        .reg-layout > * {
            min-width: 0;
        }

        .reg-form-card,
        .reg-app-card {
            padding: 25px;
        }

        .reg-heading {
            margin: 0 0 8px;
            color: #23354d;
            font-size: 19px;
            font-weight: 700;
        }

        .reg-subtitle {
            margin: 0 0 24px;
            color: #7d8799;
            font-size: 13px;
            line-height: 1.6;
        }

        .reg-section {
            margin: 28px 0 18px;
            padding-top: 20px;
            border-top: 1px solid #f4e0e8;
            color: #34445b;
            font-size: 15px;
            font-weight: 700;
        }

        .reg-section.first {
            margin-top: 0;
            padding-top: 0;
            border-top: 0;
        }

        .reg-fields {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 17px;
        }

        .reg-fields .form-field {
            min-width: 0;
        }

        .reg-fields .full {
            grid-column: 1 / -1;
        }

        .reg-fields label {
            display: block;
            margin-bottom: 7px;
            color: #48566d;
            font-size: 13px;
            font-weight: 600;
        }

        .reg-fields input,
        .reg-fields select {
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

        .reg-fields input:focus,
        .reg-fields select:focus {
            outline: none;
            border-color: #e8a6c3;
            box-shadow: 0 0 0 3px #fcebf2;
        }

        .reg-error {
            display: block;
            margin-top: 6px;
            color: #c83d65;
            font-size: 12px;
        }

        .reg-actions {
            display: flex;
            justify-content: flex-end;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 28px;
        }

        .reg-actions button {
            min-height: 43px;
            padding: 11px 19px;
            border-radius: 9px;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
        }

        .reg-clear {
            border: 1px solid #e8d7df;
            background: #ffffff;
            color: #66768c;
        }

        .reg-save {
            border: 1px solid #e87daa;
            background: #eea9c6;
            color: #73314e;
        }

        .reg-save:hover {
            background: #e99abb;
        }

        .reg-notice {
            margin-bottom: 20px;
            padding: 17px 20px;
            border: 1px solid #f2cbdc;
            border-radius: 12px;
            background: #fff4f8;
            color: #4e4250;
        }

        .reg-notice strong {
            color: #b93e70;
        }

        .reg-notice p {
            margin: 7px 0 0;
            font-size: 13px;
            line-height: 1.6;
        }

        .reg-notice.error {
            background: #fff0f3;
            color: #b33355;
        }

        .reg-upload {
            padding: 25px 17px;
            border: 2px dashed #f0c9da;
            border-radius: 12px;
            background: #fff9fc;
            text-align: center;
        }

        .reg-upload-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 55px;
            height: 55px;
            margin: 0 auto 13px;
            border-radius: 15px;
            background: #fbe7ef;
            color: #d879a3;
            font-size: 26px;
        }

        .reg-upload h4 {
            margin: 0 0 8px;
            color: #43506a;
            font-size: 14px;
        }

        .reg-upload p {
            margin: 0;
            color: #8993a2;
            font-size: 12px;
            line-height: 1.7;
        }

        .reg-upload input {
            display: block;
            width: 100%;
            max-width: 320px;
            margin: 15px auto 0;
            padding: 10px;
            border: 1px solid #efdce4;
            border-radius: 9px;
            background: #ffffff;
        }

        .reg-upload input:disabled {
            cursor: not-allowed;
            opacity: 0.6;
        }

        .reg-app-card {
            text-align: center;
        }

        .reg-app-card .reg-heading,
        .reg-app-card .reg-subtitle {
            text-align: left;
        }

        .app-qr-placeholder {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 205px;
            min-height: 205px;
            box-sizing: border-box;
            margin: 22px auto;
            padding: 18px;
            border: 2px dashed #edc7d8;
            border-radius: 17px;
            background: #fff7fb;
        }

        .app-qr-icon {
            display: flex;
            align-items: center;
            justify-content: center;
            width: 85px;
            height: 85px;
            margin-bottom: 15px;
            border-radius: 18px;
            background: #fbe1ec;
            color: #d37ca1;
            font-size: 48px;
        }

        .app-qr-placeholder strong {
            color: #ad6284;
            font-size: 14px;
        }

        .app-qr-placeholder span {
            margin-top: 6px;
            color: #a58c9a;
            font-size: 11px;
        }

        .app-download-note {
            margin: 0 auto 20px;
            color: #7e8a9c;
            font-size: 12px;
            line-height: 1.7;
        }

        .reg-id-panel {
            padding: 18px 15px;
            border: 1px solid #f0d9e3;
            border-radius: 12px;
            background: #fff8fb;
        }

        .reg-id-label {
            margin: 0 0 10px;
            color: #8d7181;
            font-size: 12px;
            font-weight: 600;
        }

        .reg-id-value {
            margin: 0;
            color: #a94774;
            font-size: 17px;
            font-weight: 800;
            overflow-wrap: anywhere;
        }

        .reg-id-description {
            margin: 11px 0 0;
            color: #8d8b99;
            font-size: 12px;
            line-height: 1.6;
        }

        .reg-copy {
            margin-top: 13px;
            padding: 9px 16px;
            border: 1px solid #e8a8c2;
            border-radius: 8px;
            background: #ffffff;
            color: #b65c86;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
        }

        .reg-copy:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .reg-info {
            margin-top: 20px;
            padding: 14px;
            border-radius: 10px;
            background: #fdf2f7;
            color: #8b6d7e;
            font-size: 12px;
            line-height: 1.7;
            text-align: left;
        }

        @media (max-width: 1100px) {
            .reg-layout {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 600px) {
            .reg-form-card,
            .reg-app-card {
                padding: 18px;
            }

            .reg-fields {
                grid-template-columns: 1fr;
            }

            .reg-fields .full {
                grid-column: auto;
            }

            .reg-actions {
                justify-content: stretch;
            }

            .reg-actions button {
                flex: 1;
            }
        }
    </style>
</head>

<body>
<div class="app-shell">

    <?php require __DIR__ . '/sidebar.php'; ?>

    <main class="content">

        <?php require __DIR__ . '/topbar.php'; ?>

        <?php if ($savedMother): ?>
            <div class="reg-notice" role="status">
                <strong>Mother registered successfully!</strong>
                <p>
                    Patient ID:
                    <strong><?= reg_escape($patientId) ?></strong>.
                    Keep this ID for the mother's future GABAY app account.
                </p>
            </div>
        <?php endif; ?>

        <?php if (!empty($errors['database'])): ?>
            <div class="reg-notice error" role="alert">
                <strong>Registration failed</strong>
                <p><?= reg_escape($errors['database']) ?></p>
            </div>
        <?php endif; ?>

        <div class="reg-layout">

            <section class="card reg-form-card">

                <h2 class="reg-heading">Mother Registration Form</h2>

                <p class="reg-subtitle">
                    Enter the essential information needed to register
                    a postpartum mother in GABAY.
                </p>

                <form
                    id="motherRegistrationForm"
                    method="POST"
                    enctype="multipart/form-data"
                    action="<?= reg_escape(alaga_route_url('/registration')) ?>"
                >

                    <h3 class="reg-section first">
                        Mother's Basic Information
                    </h3>

                    <div class="reg-fields">

                        <div class="form-field">
                            <label for="fname">First Name *</label>
                            <input
                                type="text"
                                id="fname"
                                name="fname"
                                value="<?= reg_value('fname') ?>"
                                required
                            >

                            <?php if (!empty($errors['fname'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['fname']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="mname">Middle Name</label>
                            <input
                                type="text"
                                id="mname"
                                name="mname"
                                value="<?= reg_value('mname') ?>"
                            >
                        </div>

                        <div class="form-field">
                            <label for="lname">Last Name *</label>
                            <input
                                type="text"
                                id="lname"
                                name="lname"
                                value="<?= reg_value('lname') ?>"
                                required
                            >

                            <?php if (!empty($errors['lname'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['lname']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="birth_date">Date of Birth *</label>
                            <input
                                type="date"
                                id="birth_date"
                                name="birth_date"
                                max="<?= date('Y-m-d') ?>"
                                value="<?= reg_value('birth_date') ?>"
                                required
                            >

                            <?php if (!empty($errors['birth_date'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['birth_date']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="barangay">Barangay *</label>

                            <select
                                id="barangay"
                                name="barangay"
                                required
                            >
                                <option value="">Select Barangay</option>

                                <?php foreach ($bacolodBarangays as $barangay): ?>
                                    <option
                                        value="<?= reg_escape($barangay) ?>"
                                        <?= (($old['barangay'] ?? '') === $barangay) ? 'selected' : '' ?>
                                    >
                                        <?= reg_escape($barangay) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>

                            <?php if (!empty($errors['barangay'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['barangay']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="contact">Contact Number *</label>
                            <input
                                type="tel"
                                id="contact"
                                name="contact"
                                value="<?= reg_value('contact') ?>"
                                required
                            >

                            <?php if (!empty($errors['contact'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['contact']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="email">Email Address</label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                value="<?= reg_value('email') ?>"
                            >

                            <?php if (!empty($errors['email'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['email']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="home_address">Home Address *</label>
                            <input
                                type="text"
                                id="home_address"
                                name="home_address"
                                value="<?= reg_value('home_address') ?>"
                                required
                            >

                            <?php if (!empty($errors['home_address'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['home_address']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="emergency_contact_name">
                                Emergency Contact Name *
                            </label>

                            <input
                                type="text"
                                id="emergency_contact_name"
                                name="emergency_contact_name"
                                value="<?= reg_value('emergency_contact_name') ?>"
                                required
                            >

                            <?php if (!empty($errors['emergency_contact_name'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['emergency_contact_name']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="emergency_contact_number">
                                Emergency Contact Number *
                            </label>

                            <input
                                type="tel"
                                id="emergency_contact_number"
                                name="emergency_contact_number"
                                value="<?= reg_value('emergency_contact_number') ?>"
                                required
                            >

                            <?php if (!empty($errors['emergency_contact_number'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['emergency_contact_number']) ?></small>
                            <?php endif; ?>
                        </div>

                    </div>

                    <h3 class="reg-section">Delivery Information</h3>

                    <div class="reg-fields">

                        <div class="form-field">
                            <label for="delivery_at">
                                Date and Time of Delivery *
                            </label>

                            <input
                                type="datetime-local"
                                id="delivery_at"
                                name="delivery_at"
                                value="<?= reg_value('delivery_at') ?>"
                                required
                            >

                            <?php if (!empty($errors['delivery_at'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['delivery_at']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="prenatal_visits">
                                Number of Prenatal Visits *
                            </label>

                            <input
                                type="number"
                                id="prenatal_visits"
                                name="prenatal_visits"
                                min="0"
                                max="255"
                                value="<?= reg_value('prenatal_visits') ?>"
                                required
                            >

                            <?php if (!empty($errors['prenatal_visits'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['prenatal_visits']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field full">
                            <label for="delivery_facility">
                                Place of Delivery *
                            </label>

                            <input
                                type="text"
                                id="delivery_facility"
                                name="delivery_facility"
                                placeholder="Hospital, clinic, or health center"
                                value="<?= reg_value('delivery_facility') ?>"
                                required
                            >

                            <?php if (!empty($errors['delivery_facility'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['delivery_facility']) ?></small>
                            <?php endif; ?>
                        </div>

                    </div>

                    <h3 class="reg-section">Patient Care Status</h3>

                    <div class="reg-fields">

                        <div class="form-field">
                            <label for="status">Patient Status *</label>

                            <select id="status" name="status" required>
                                <?php foreach ([
                                    'active' => 'Active',
                                    'inactive' => 'Inactive',
                                    'transferred' => 'Transferred'
                                ] as $value => $label): ?>

                                    <option
                                        value="<?= reg_escape($value) ?>"
                                        <?= (($old['status'] ?? 'active') === $value) ? 'selected' : '' ?>
                                    >
                                        <?= reg_escape($label) ?>
                                    </option>

                                <?php endforeach; ?>
                            </select>

                            <?php if (!empty($errors['status'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['status']) ?></small>
                            <?php endif; ?>
                        </div>

                        <div class="form-field">
                            <label for="newborn_care_status">
                                Newborn Care Status *
                            </label>

                            <select
                                id="newborn_care_status"
                                name="newborn_care_status"
                                required
                            >
                                <?php foreach ([
                                    'pending' => 'Pending',
                                    'in_progress' => 'In Progress',
                                    'completed' => 'Completed'
                                ] as $value => $label): ?>

                                    <option
                                        value="<?= reg_escape($value) ?>"
                                        <?= (($old['newborn_care_status'] ?? 'pending') === $value) ? 'selected' : '' ?>
                                    >
                                        <?= reg_escape($label) ?>
                                    </option>

                                <?php endforeach; ?>
                            </select>

                            <?php if (!empty($errors['newborn_care_status'])): ?>
                                <small class="reg-error"><?= reg_escape($errors['newborn_care_status']) ?></small>
                            <?php endif; ?>
                        </div>

                    </div>

                    <h3 class="reg-section">Medical Documents</h3>

                    <div class="reg-upload">

                        <div class="reg-upload-icon">⇧</div>

                        <h4>Attach Medical Records</h4>

                        <p>
                            Laboratory results, ultrasound images,
                            prescriptions, and other medical documents.
                        </p>

                        <input
    type="file"
    id="medical_documents"
    name="medical_documents[]"
    accept=".jpg,.jpeg,.png,.pdf"
    multiple
>


                    </div>

                    <div class="reg-actions">

                        <button type="reset" class="reg-clear">
                            Clear Form
                        </button>

                        <button type="submit" class="reg-save">
                            Save and Register Mother
                        </button>

                    </div>

                </form>

            </section>

        </div>

    </main>

</div>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const copyButton = document.getElementById('copyPatientId');

    const patientId = <?= json_encode(
        $patientId,
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    ) ?>;

    if (copyButton && patientId) {

        copyButton.addEventListener('click', async function () {

            try {

                await navigator.clipboard.writeText(patientId);
                copyButton.textContent = 'Copied!';

            } catch (error) {

                const input = document.createElement('textarea');

                input.value = patientId;
                input.style.position = 'fixed';
                input.style.opacity = '0';

                document.body.appendChild(input);
                input.select();

                const copied = document.execCommand('copy');
                input.remove();

                copyButton.textContent = copied
                    ? 'Copied!'
                    : 'Copy Failed';

            }

        });

    }

});
</script>

</body>
</html>
