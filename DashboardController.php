<?php

class DashboardController
{
    private DashboardModel $model;
    private HealthModel $health;

    public function __construct()
    {
        $this->model = new DashboardModel();
        $this->health = new HealthModel();
    }

    public function index(): void
    {
        $this->checkAuth();

        $this->render('users/dashboard', [
            'user' => $this->currentUser(),
            'stats' => $this->health->getDashboardSummary(),
            'chartData' => $this->health->getMonthlyConsultations(6),
            'recentConsultations' => $this->health->getRecentConsultationsToday(),
            'appointmentFollowUps' => $this->health->getAppointmentFollowUps(10)
        ]);
    }

    
public function patients(): void
{
    $this->checkAuth();

    $search = trim((string) ($_GET['search'] ?? ''));
    $patientStatus = strtolower(trim((string) ($_GET['patient_status'] ?? 'all')));
    $mcpStatus = strtolower(trim((string) ($_GET['mcp_status'] ?? 'all')));
    $registrationDate = strtolower(trim((string) ($_GET['registration_date'] ?? 'all')));

    $allowedPatientStatuses = ['all', 'active', 'inactive', 'transferred'];
    $allowedMcpStatuses = ['all', 'completed', 'in_progress', 'pending'];
    $allowedRegistrationDates = ['all', 'today', 'this_week', 'this_month', 'this_year'];

    if (!in_array($patientStatus, $allowedPatientStatuses, true)) {
        $patientStatus = 'all';
    }
    if (!in_array($mcpStatus, $allowedMcpStatuses, true)) {
        $mcpStatus = 'all';
    }
    if (!in_array($registrationDate, $allowedRegistrationDates, true)) {
        $registrationDate = 'all';
    }

    $patients = $this->health->getWorkerPatients(
        (int) $_SESSION['user_id'],
        $search,
        $patientStatus,
        $mcpStatus,
        $registrationDate,
        200
    );

    $this->render('users/patients', [
        'user' => $this->currentUser(),
        'search' => $search,
        'patients' => $patients,
        'patientStatus' => $patientStatus,
        'mcpStatus' => $mcpStatus,
        'registrationDate' => $registrationDate
    ]);
}


 
public function patientProfile(): void
{
    $this->checkAuth();

    $patientId = trim((string)($_GET['patient_id'] ?? ''));

    if ($patientId === '') {
        $this->redirect('/patients');
    }

    $mother = $this->health->getMotherByPatientId($patientId);

    if (
        !isset($_SESSION['medical_document_csrf']) ||
        !is_string($_SESSION['medical_document_csrf']) ||
        $_SESSION['medical_document_csrf'] === ''
    ) {
        $_SESSION['medical_document_csrf'] = bin2hex(random_bytes(32));
    }

    $medicalRecordCsrf = $_SESSION['medical_document_csrf'];

    $medicalRecords = [];

    if ($mother && isset($mother['mother_id'])) {
        $motherId = (int)$mother['mother_id'];

        if ($motherId > 0) {
            try {
                $medicalRecords = $this->health->getMotherMedicalRecords($motherId);
            } catch (Throwable $e) {
                error_log(
                    'GABAY patient medical records error: ' .
                    $e->getMessage()
                );

                $medicalRecords = [];
            }
        }
    }

    $this->render('users/patient-profile', [
        'user' => $this->currentUser(),
        'mother' => $mother ?: null,
        'patientId' => $patientId,
        'error' => $mother ? null : 'Patient ID not found.',
        'medicalRecords' => $medicalRecords,
        'medicalRecordCsrf' => $medicalRecordCsrf
    ]);
}


    public function editPatient(): void
    {
        $this->checkAuth();

        $patientId = trim(
            (string) (
                $_GET['patient_id'] ??
                $_POST['patient_id'] ??
                ''
            )
        );

        if ($patientId === '') {
            $this->redirect('/patients');
        }

        $mother = $this->health->getMotherByPatientId($patientId);

        if (!$mother) {
            $this->redirect(
                '/patients?patient_id=' . rawurlencode($patientId)
            );
        }

        $errors = [];

        $old = [
            'fname' => $mother['fname'] ?? '',
            'mname' => $mother['mname'] ?? '',
            'lname' => $mother['lname'] ?? '',
            'birth_date' => $mother['birth_date'] ?? '',
            'contact_number' => $mother['contact_number'] ?? '',
            'email' => $mother['email'] ?? '',
            'address' => $mother['address'] ?? '',
            'barangay' => $mother['barangay'] ?? '',
            'emergency_contact_name' => $mother['emergency_contact_name'] ?? '',
            'emergency_contact_number' => $mother['emergency_contact_number'] ?? '',
            'status' => $mother['status'] ?? 'active'
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($old as $key => $value) {
                if (isset($_POST[$key])) {
                    $old[$key] = trim(
                        (string) $_POST[$key]
                    );
                }
            }

            foreach (
                [
                    'fname',
                    'lname',
                    'birth_date',
                    'contact_number',
                    'address',
                    'barangay',
                    'emergency_contact_name',
                    'emergency_contact_number'
                ] as $key
            ) {
                if ($old[$key] === '') {
                    $errors[$key] = 'This field is required.';
                }
            }
    // Validate selected barangay
    $allowedBarangays = [];

    for ($i = 1; $i <= 41; $i++) {
        $allowedBarangays[] = 'Barangay ' . $i;
    }

    $allowedBarangays = array_merge($allowedBarangays, [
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

    if (!in_array($old['barangay'], $allowedBarangays, true)) {
        $errors['barangay'] = 'Please select a valid barangay.';
    }
            if (
                !in_array(
                    $old['status'],
                    ['active', 'inactive', 'transferred'],
                    true
                )
            ) {
                $errors['status'] = 'Invalid patient status.';
            }

            if (!$errors) {
                try {
                    $this->health->updateMother(
                        (int) $mother['mother_id'],
                        $old,
                        (int) $_SESSION['user_id']
                    );

                    $this->redirect(
                        '/patient?patient_id=' .
                        rawurlencode($patientId) .
                        '&updated=1'
                    );
                } catch (Throwable $e) {
                    error_log(
                        'ALAGA patient update error: ' .
                        $e->getMessage()
                    );

                    $errors['database'] =
                        'Unable to update the patient record. Please try again.';
                }
            }
        }

        $this->render('users/patient-edit', [
            'user' => $this->currentUser(),
            'patientId' => $patientId,
            'mother' => $mother,
            'old' => $old,
            'errors' => $errors
        ]);
    }
private function saveRegistrationMedicalDocuments(int $motherId): bool
{
    if (
        !isset($_FILES['medical_documents']) ||
        !is_array($_FILES['medical_documents']['name'] ?? null)
    ) {
        return true;
    }

    $files = $_FILES['medical_documents'];
    $storage = dirname(__DIR__, 3) . '/private_gabay_records';

    if (
        !is_dir($storage) &&
        !mkdir($storage, 0700, true) &&
        !is_dir($storage)
    ) {
        error_log('GABAY: Unable to create medical document storage.');
        return false;
    }

    $allowedTypes = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png'
    ];

    $uploadedCount = 0;

    foreach ($files['name'] as $i => $name) {
        $error = (int)($files['error'][$i] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        if ($error !== UPLOAD_ERR_OK) {
            error_log('GABAY: A medical document upload failed.');
            return false;
        }

        $temporaryPath = (string)($files['tmp_name'][$i] ?? '');
        $size = (int)($files['size'][$i] ?? 0);

        if (
            !is_uploaded_file($temporaryPath) ||
            $size < 1 ||
            $size > 10485760
        ) {
            return false;
        }

        $originalFilename = basename(
            str_replace('\\', '/', (string)$name)
        );

        $extension = strtolower(
            pathinfo($originalFilename, PATHINFO_EXTENSION)
        );

        if (!isset($allowedTypes[$extension])) {
            return false;
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);

        if ($mimeType !== $allowedTypes[$extension]) {
            return false;
        }

        if (
            in_array($mimeType, ['image/jpeg', 'image/png'], true) &&
            getimagesize($temporaryPath) === false
        ) {
            return false;
        }

        $storedFilename = bin2hex(random_bytes(24)) . '.' . $extension;
        $destination = $storage . '/' . $storedFilename;

        if (!move_uploaded_file($temporaryPath, $destination)) {
            return false;
        }

        chmod($destination, 0600);

        try {
            $this->health->saveMedicalRecord(
                $motherId,
                'Other',
                'Uploaded during mother registration.',
                [
                    'original_filename' => $originalFilename,
                    'stored_filename' => $storedFilename,
                    'mime_type' => $mimeType,
                    'file_size' => $size
                ],
                'worker',
                (int)$_SESSION['user_id']
            );
        } catch (Throwable $e) {
            @unlink($destination);
            error_log('GABAY document database error: ' . $e->getMessage());
            return false;
        }

        $uploadedCount++;
    }

    return true;
}
    public function registration(): void
    {
        $this->checkAuth();

        $errors = [];

        $old = [
            'fname' => '',
            'mname' => '',
            'lname' => '',
            'birth_date' => '',
            'barangay' => '',
            'contact' => '',
            'email' => '',
            'emergency_contact_name' => '',
            'emergency_contact_number' => '',
            'status' => 'active',
            'delivery_at' => '',
            'home_address' => '',
            'prenatal_visits' => '0',
            'delivery_facility' => '',
            'newborn_care_status' => ''
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($old as $key => $value) {
                if (isset($_POST[$key])) {
                    $old[$key] = trim(
                        (string) $_POST[$key]
                    );
                }
            }

            if ($old['fname'] === '') {
                $errors['fname'] =
                    'First name is required.';
            }

            if ($old['lname'] === '') {
                $errors['lname'] =
                    'Last name is required.';
            }

            if ($old['birth_date'] === '') {
                $errors['birth_date'] =
                    'Date of birth is required.';
            } elseif (
                $old['birth_date'] > date('Y-m-d')
            ) {
                $errors['birth_date'] =
                    'Date of birth cannot be in the future.';
            }

            if ($old['barangay'] === '') {
                $errors['barangay'] =
                    'Barangay is required.';
            }

            if ($old['contact'] === '') {
                $errors['contact'] =
                    'Contact number is required.';
            }

            if (
                $old['emergency_contact_name'] === ''
            ) {
                $errors['emergency_contact_name'] =
                    'Emergency contact name is required.';
            }

            if (
                $old['emergency_contact_number'] === ''
            ) {
                $errors['emergency_contact_number'] =
                    'Emergency contact number is required.';
            }

            if (
                !in_array(
                    $old['status'],
                    ['active', 'inactive', 'transferred'],
                    true
                )
            ) {
                $errors['status'] =
                    'Invalid patient status.';
            }

            if ($old['delivery_at'] === '') {
                $errors['delivery_at'] =
                    'Date and time of delivery is required.';
            }

            if ($old['home_address'] === '') {
                $errors['home_address'] =
                    'Home address is required.';
            }

            if (
                $old['prenatal_visits'] === '' ||
                !ctype_digit(
                    (string) $old['prenatal_visits']
                )
            ) {
                $errors['prenatal_visits'] =
                    'Enter a valid number of prenatal visits.';
            }

            if ($old['delivery_facility'] === '') {
                $errors['delivery_facility'] =
                    'Delivery facility is required.';
            }

            if ($old['newborn_care_status'] === '') {
                $errors['newborn_care_status'] =
                    'Newborn care status is required.';
            }

            if (!$errors) {
                try {
                    $motherId = $this->health->createMother(
    $old,
    (int) $_SESSION['user_id']
);

$documentsUploaded = $this->saveRegistrationMedicalDocuments(
    $motherId
);

$this->redirect(
    '/registration?saved=' . $motherId .
    ($documentsUploaded ? '' : '&documents_error=1')
);
                } catch (Throwable $e) {
                    error_log(
                        'ALAGA registration error: ' .
                        $e->getMessage()
                    );

                    $errors['database'] =
                        'Unable to save the mother record. Please check the database tables and try again.';
                }
            }
        }

        $recentMothers =
            $this->health->getRecentMothers(10);

        $savedMother = null;

        if (isset($_GET['saved'])) {
            $savedMother =
                $this->health->getMother(
                    (int) $_GET['saved']
                );
        }

        $this->render('users/registration', [
            'user' => $this->currentUser(),
            'errors' => $errors,
            'old' => $old,
            'recentMothers' => $recentMothers,
            'savedMother' => $savedMother
        ]);
    }

    
public function consultations(): void
{
    $this->checkAuth();

    if (empty($_SESSION['consultation_csrf'])) {
        $_SESSION['consultation_csrf'] = bin2hex(random_bytes(32));
    }

    $filters = [
        'barangay' => trim((string) ($_GET['barangay'] ?? 'All')),
        'category' => trim((string) ($_GET['category'] ?? 'All'))
    ];

    $errors = [];

    $old = [
        'mother_id' => '',
        'appointment_id' => '',
        'visit_date' => date('Y-m-d\TH:i'),
        'visit_type' => '72-Hour Postnatal Checkup',
        'blood_pressure' => '',
        'temperature' => '',
        'weight' => '',
        'pulse_rate' => '',
        'respiratory_rate' => '',
        'oxygen_saturation' => '',
        'danger_signs' => [],
        'findings' => ''
    ];

    $allowedSigns = [
        'Severe bleeding',
        'Fever',
        'Severe headache',
        'Blurred vision',
        'Difficulty breathing',
        'Severe abdominal pain',
        'None'
    ];

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = (string) ($_POST['csrf_token'] ?? '');

        if (!hash_equals($_SESSION['consultation_csrf'], $token)) {
            $errors['security'] = 'Invalid form session. Refresh the page and try again.';
        }

        $action = trim((string) ($_POST['consultation_action'] ?? 'save'));

        if ($action === 'confirm') {
            $appointmentId = filter_var(
                $_POST['appointment_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$appointmentId || $appointmentId < 1) {
                $errors['appointment_id'] = 'Invalid consultation request.';
            }

            if (!$errors) {
                try {
                    $confirmed = $this->health->confirmConsultationRequest(
                        (int) $appointmentId,
                        (int) $_SESSION['user_id']
                    );

                    $this->redirect(
                        '/consultations?' .
                        ($confirmed ? 'confirmed=1' : 'already_confirmed=1')
                    );
                } catch (Throwable $e) {
                    error_log('Consultation confirmation error: ' . $e->getMessage());

                    $errors['database'] = $e instanceof InvalidArgumentException
                        ? $e->getMessage()
                        : 'Unable to confirm the consultation request.';
                }
            }
        } elseif ($action === 'save') {
            foreach ($old as $key => $value) {
                if ($key === 'danger_signs') {
                    continue;
                }

                $old[$key] = trim((string) ($_POST[$key] ?? ''));
            }

            $signs = $_POST['danger_signs'] ?? [];

            $old['danger_signs'] = is_array($signs)
                ? array_values(array_unique(array_map('strval', $signs)))
                : [];

            $motherId = filter_var($old['mother_id'], FILTER_VALIDATE_INT);

            if (!$motherId || $motherId < 1) {
                $errors['mother_id'] = 'Please select a mother.';
            }

            $date = DateTimeImmutable::createFromFormat(
                '!Y-m-d\TH:i',
                $old['visit_date']
            );

            if (!$date || $date->format('Y-m-d\TH:i') !== $old['visit_date']) {
                $errors['visit_date'] = 'Enter a valid consultation date and time.';
            }

            if (!in_array($old['visit_type'], [
                'Day 1 Postnatal Checkup',
                '72-Hour Postnatal Checkup',
                '7-Day Postnatal Checkup',
                '6-Week Postnatal Checkup',
                'Follow-up'
            ], true)) {
                $errors['visit_type'] = 'Select a valid visit type.';
            }

            foreach ([
                'temperature' => [30, 45],
                'weight' => [20, 350],
                'pulse_rate' => [20, 250],
                'respiratory_rate' => [5, 80],
                'oxygen_saturation' => [0, 100]
            ] as $field => $range) {
                if ($old[$field] === '') {
                    continue;
                }

                if (
                    !is_numeric($old[$field]) ||
                    (float) $old[$field] < $range[0] ||
                    (float) $old[$field] > $range[1]
                ) {
                    $errors[$field] = 'Enter a valid value for ' .
                        str_replace('_', ' ', $field) . '.';
                }
            }

            if (
                $old['blood_pressure'] !== '' &&
                !preg_match('/^\d{2,3}\/\d{2,3}$/', $old['blood_pressure'])
            ) {
                $errors['blood_pressure'] = 'Use the format 120/80.';
            }

            if (
                array_diff($old['danger_signs'], $allowedSigns) ||
                (
                    in_array('None', $old['danger_signs'], true) &&
                    count($old['danger_signs']) > 1
                )
            ) {
                $errors['danger_signs'] = 'Select valid danger signs. None cannot be combined with other signs.';
            }

            if (!$errors) {
                try {
                    $this->health->createConsultation(
                        $old,
                        (int) $_SESSION['user_id']
                    );

                    $this->redirect('/consultations?saved=1');
                } catch (Throwable $e) {
                    error_log('Consultation save error: ' . $e->getMessage());

                    $errors['database'] = $e instanceof InvalidArgumentException
                        ? $e->getMessage()
                        : 'Unable to save the consultation.';
                }
            }
        } else {
            $errors['action'] = 'Invalid consultation action.';
        }
    }

    $this->render('users/consultations', [
        'user' => $this->currentUser(),
        'consultations' => $this->health->getConsultations($filters),
        'consultationRequests' => $this->health->getConsultationRequests(),
        'mothers' => $this->health->getRecentMothers(100),
        'filters' => $filters,
        'errors' => $errors,
        'old' => $old,
        'csrfToken' => $_SESSION['consultation_csrf'],
        'showNew' => isset($_GET['new']) ||
            (
                $_SERVER['REQUEST_METHOD'] === 'POST' &&
                ($_POST['consultation_action'] ?? 'save') === 'save'
            )
    ]);
}

    public function babyImmunizations(): void
    {
        $this->checkAuth();

        if (empty($_SESSION['mcp_csrf'])) {
            $_SESSION['mcp_csrf'] = bin2hex(random_bytes(32));
        }

        $babies = $this->health->getNewborns(500);
        $requestedNewbornId = filter_var($_GET['newborn_id'] ?? null, FILTER_VALIDATE_INT);
        $selectedBaby = null;
        $immunizationRecords = [];

        if ($requestedNewbornId && $requestedNewbornId > 0) {
            $selectedBaby = $this->health->getNewbornById((int)$requestedNewbornId);

            if ($selectedBaby !== null) {
                $immunizationRecords = $this->health->getNewbornImmunizations(
                    (int)$selectedBaby['newborn_id']
                );
            }
        }

        $this->render('users/baby_immunizations', [
            'user' => $this->currentUser(),
            'babies' => $babies,
            'selectedBaby' => $selectedBaby,
            'immunizationRecords' => $immunizationRecords,
            'csrfToken' => $_SESSION['mcp_csrf'],
            'saved' => isset($_GET['immunization_saved']),
            'error' => trim((string)($_GET['immunization_error'] ?? ''))
        ]);
    }

    public function mcpTracker(): void
    {
        $this->checkAuth();

        if (empty($_SESSION['mcp_csrf'])) {
            $_SESSION['mcp_csrf'] = bin2hex(random_bytes(32));
        }

        $records = $this->health->getMcpRecords();
        $motherId = filter_var($_GET['mother_id'] ?? null, FILTER_VALIDATE_INT);
        $selectedMother = null;
        $serviceRecords = [];
        $newborns = [];
        $selectedNewborn = null;
        $immunizationRecords = [];

        if ($motherId && $motherId > 0) {
            $mother = $this->health->getMother((int)$motherId);
            if ($mother !== null) {
                foreach ($records as $row) {
                    if ((int)$row['mother_id'] === (int)$motherId) {
                        $selectedMother = $row;
                        break;
                    }
                }
                if ($selectedMother === null) {
                    $selectedMother = $mother;
                }
                $serviceRecords = $this->health->getMcpServiceRecords((int)$motherId);
                $newborns = $this->health->getNewbornsByMother((int)$motherId);
                $requestedNewbornId = filter_var(
                    $_GET['newborn_id'] ?? null,
                    FILTER_VALIDATE_INT
                );
                foreach ($newborns as $newborn) {
                    if ($requestedNewbornId &&
                        (int)$newborn['newborn_id'] === (int)$requestedNewbornId) {
                        $selectedNewborn = $newborn;
                        break;
                    }
                }
                if ($selectedNewborn === null && !$requestedNewbornId && $newborns) {
                    $selectedNewborn = $newborns[0];
                }
                if ($selectedNewborn !== null) {
                    $immunizationRecords = $this->health->getNewbornImmunizations(
                        (int)$selectedNewborn['newborn_id']
                    );
                }
            }
        }

        $this->render('users/mcptracker', [
            'user' => $this->currentUser(),
            'mcpData' => $records,
            'selectedMother' => $selectedMother,
            'serviceRecords' => $serviceRecords,
            'newborns' => $newborns,
            'selectedNewborn' => $selectedNewborn,
            'immunizationRecords' => $immunizationRecords,
            'csrfToken' => $_SESSION['mcp_csrf'],
            'saved' => isset($_GET['saved']),
            'error' => trim((string)($_GET['error'] ?? '')),
            'immunizationSaved' => isset($_GET['immunization_saved']),
            'immunizationError' => trim((string)($_GET['immunization_error'] ?? ''))
        ]);
    }

    public function saveMcpService(): void
    {
        $this->checkAuth();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        $sessionToken = (string)($_SESSION['mcp_csrf'] ?? '');
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (
            $sessionToken === '' ||
            !is_string($submittedToken) ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(403);
            exit('Invalid form session. Refresh the page and try again.');
        }

        $motherId = filter_var($_POST['mother_id'] ?? null, FILTER_VALIDATE_INT);

        if (!$motherId || $motherId < 1) {
            http_response_code(400);
            exit('Invalid mother ID.');
        }

        foreach (['service_code', 'service_status', 'service_date', 'notes'] as $field) {
            if (isset($_POST[$field]) && !is_string($_POST[$field])) {
                http_response_code(400);
                exit('Invalid service input.');
            }
        }

        $serviceCode = trim((string)($_POST['service_code'] ?? ''));
        $status = trim((string)($_POST['service_status'] ?? ''));
        $serviceDate = trim((string)($_POST['service_date'] ?? ''));
        $notes = trim((string)($_POST['notes'] ?? ''));

        if (strlen($notes) > 5000) {
            http_response_code(400);
            exit('Notes must not exceed 5000 characters.');
        }

        try {
            $this->health->saveMcpService(
                (int)$motherId,
                $serviceCode,
                $status,
                $serviceDate !== '' ? $serviceDate : null,
                $notes !== '' ? $notes : null,
                (int)$_SESSION['user_id']
            );

            $this->redirect('/mcp-tracker?' . http_build_query([
                'mother_id' => $motherId,
                'saved' => 1
            ]));
        } catch (InvalidArgumentException $e) {
            $this->redirect('/mcp-tracker?' . http_build_query([
                'mother_id' => $motherId,
                'error' => 'validation'
            ]));
        } catch (Throwable $e) {
            error_log('GABAY MCP service save error: ' . $e->getMessage());

            $this->redirect('/mcp-tracker?' . http_build_query([
                'mother_id' => $motherId,
                'error' => 'database'
            ]));
        }
    }

    public function saveNewbornImmunization(): void
    {
        $this->checkAuth();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        $sessionToken = (string)($_SESSION['mcp_csrf'] ?? '');
        $submittedToken = $_POST['csrf_token'] ?? null;
        if ($sessionToken === '' || !is_string($submittedToken) ||
            !hash_equals($sessionToken, $submittedToken)) {
            http_response_code(403);
            exit('Invalid form session. Refresh the page and try again.');
        }

        foreach (['vaccine_code', 'status', 'date_administered', 'batch_number', 'notes'] as $field) {
            if (isset($_POST[$field]) && !is_string($_POST[$field])) {
                http_response_code(400);
                exit('Invalid immunization input.');
            }
        }

        $motherId = filter_var($_POST['mother_id'] ?? null, FILTER_VALIDATE_INT);
        $newbornId = filter_var($_POST['newborn_id'] ?? null, FILTER_VALIDATE_INT);
        $doseNumber = filter_var($_POST['dose_number'] ?? null, FILTER_VALIDATE_INT);
        if (!$motherId || $motherId < 1 || !$newbornId || $newbornId < 1 ||
            !$doseNumber || $doseNumber < 1) {
            http_response_code(400);
            exit('Invalid mother, newborn or dose.');
        }

        $redirectQuery = ['mother_id' => $motherId, 'newborn_id' => $newbornId];
        try {
            $this->health->saveNewbornImmunization(
                (int)$motherId,
                (int)$newbornId,
                trim((string)($_POST['vaccine_code'] ?? '')),
                (int)$doseNumber,
                trim((string)($_POST['status'] ?? 'pending')),
                trim((string)($_POST['date_administered'] ?? '')) ?: null,
                trim((string)($_POST['batch_number'] ?? '')) ?: null,
                trim((string)($_POST['notes'] ?? '')) ?: null,
                (int)$_SESSION['user_id']
            );
            $redirectQuery['immunization_saved'] = 1;
        } catch (InvalidArgumentException $e) {
            $redirectQuery['immunization_error'] = 'validation';
        } catch (Throwable $e) {
            error_log('GABAY immunization save: ' . $e->getMessage());
            $redirectQuery['immunization_error'] = 'database';
        }

        $this->redirect('/baby-immunizations?' . http_build_query([
            'newborn_id' => $newbornId,
            'immunization_saved' => $redirectQuery['immunization_saved'] ?? null,
            'immunization_error' => $redirectQuery['immunization_error'] ?? null
        ]));
    }

    public function appointments(): void
    {
        $this->checkAuth();

        $calYear = max(
            2000,
            min(
                (int) (
                    $_GET['y'] ??
                    date('Y')
                ),
                2100
            )
        );

        $calMonth = max(
            1,
            min(
                (int) (
                    $_GET['m'] ??
                    date('n')
                ),
                12
            )
        );


        if (empty($_SESSION['worker_schedule_csrf'])) {
            $_SESSION['worker_schedule_csrf'] = bin2hex(random_bytes(32));
        }
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['worker_schedule_action'])) {
            $token = $_POST['worker_schedule_csrf'] ?? '';
            if (!is_string($token) || !hash_equals($_SESSION['worker_schedule_csrf'], $token)) {
                http_response_code(403);
                exit('Invalid schedule form session. Refresh the page.');
            }
            $action = (string)$_POST['worker_schedule_action'];
            try {
                if ($action === 'save') {
                    $this->health->saveWorkerSchedule($_POST, (int)$_SESSION['user_id']);
                } elseif ($action === 'delete') {
                    $this->health->deleteWorkerSchedule((int)($_POST['schedule_id'] ?? 0));
                } else {
                    throw new InvalidArgumentException('Invalid schedule action.');
                }
                $_SESSION['worker_schedule_flash'] = ['type' => 'success', 'message' => $action === 'delete' ? 'Duty schedule deleted.' : 'Duty schedule saved.'];
            } catch (Throwable $e) {
                error_log('GABAY worker schedule: ' . $e->getMessage());
                $_SESSION['worker_schedule_flash'] = ['type' => 'error', 'message' => $e instanceof InvalidArgumentException ? $e->getMessage() : 'Unable to update duty schedule. Check that the database table exists.'];
            }
            $this->redirect('/appointment?' . http_build_query(['y' => $calYear, 'm' => $calMonth]) . '#worker-schedules');
        }
        $workerScheduleFlash = $_SESSION['worker_schedule_flash'] ?? null;
        unset($_SESSION['worker_schedule_flash']);

        $statusFilter = trim(
            (string) (
                $_GET['status'] ?? ''
            )
        );

        $allowedFilters = [
            'overdue',
            'due_today',
            'missed',
            'upcoming'
        ];

        if (
            !in_array(
                $statusFilter,
                $allowedFilters,
                true
            )
        ) {
            $statusFilter = '';
        }

        $editId = filter_var(
            $_GET['edit'] ?? 0,
            FILTER_VALIDATE_INT
        );

        $editId =
            $editId && $editId > 0
                ? $editId
                : 0;

        $errors = [];

        $old = [
            'mother_id' => '',
            'appointment_date' =>
                date('Y-m-d\TH:i'),
            'visit_type' => '72-Hour Check',
            'location' =>
                'Brgy. Singcang-Airport Health Center',
            'status' => 'scheduled',
            'notes' => ''
        ];

        if ($editId > 0) {
            $appointment =
                $this->health->getAppointmentById(
                    $editId
                );

            if (!$appointment) {
                $this->redirect(
                    '/appointment?' .
                    http_build_query([
                        'y' => $calYear,
                        'm' => $calMonth,
                        'error' => 'not_found'
                    ])
                );
            }

            $old = [
                'mother_id' =>
                    (string) $appointment['mother_id'],
                'appointment_date' =>
                    $appointment['appointment_datetime'],
                'visit_type' =>
                    $appointment['visit_type'],
                'location' =>
                    'Brgy. Singcang-Airport Health Center',
                'status' =>
                    strtolower(
                        (string) $appointment['status']
                    ),
                'notes' =>
                    (string) (
                        $appointment['notes'] ?? ''
                    )
            ];
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($old as $key => $value) {
                if (isset($_POST[$key])) {
                    $old[$key] = trim(
                        (string) $_POST[$key]
                    );
                }
            }

            if ((int) $old['mother_id'] <= 0) {
                $errors['mother_id'] =
                    'Select a mother.';
            }

            if (
                $old['appointment_date'] === ''
            ) {
                $errors['appointment_date'] =
                    'Appointment date and time are required.';
            } elseif (
                strtotime(
                    $old['appointment_date']
                ) === false
            ) {
                $errors['appointment_date'] =
                    'Enter a valid appointment date and time.';
            }

            if ($old['visit_type'] === '') {
                $errors['visit_type'] =
                    'Visit type is required.';
            }

            if (
                !in_array(
                    $old['status'],
                    [
                        'scheduled',
                        'confirmed',
                        'completed',
                        'cancelled',
                        'missed'
                    ],
                    true
                )
            ) {
                $errors['status'] =
                    'Select a valid appointment status.';
            }

            if (!$errors) {
                try {
                    if ($editId > 0) {
                        $this->health->updateAppointment(
                            $editId,
                            $old,
                            (int) $_SESSION['user_id']
                        );

                        $savedQuery = [
                            'y' => $calYear,
                            'm' => $calMonth,
                            'saved' => 1,
                            'updated' => 1
                        ];
                    } else {
                        $this->health->createAppointment(
                            $old,
                            (int) $_SESSION['user_id']
                        );

                        $savedQuery = [
                            'y' => $calYear,
                            'm' => $calMonth,
                            'saved' => 1
                        ];
                    }

                    if ($statusFilter !== '') {
                        $savedQuery['status'] =
                            $statusFilter;
                    }

                    $this->redirect(
                        '/appointment?' .
                        http_build_query(
                            $savedQuery
                        )
                    );
                } catch (Throwable $e) {
                    error_log(
                        'ALAGA appointment save error: ' .
                        $e->getMessage()
                    );

                    $errors['database'] =
                        $e instanceof
                        InvalidArgumentException
                            ? $e->getMessage()
                            : 'Unable to save the appointment. Please try again.';
                }
            }
        }

        $this->render('users/appointments', [
            'user' => $this->currentUser(),
            'mothers' =>
                $this->health->getRecentMothers(100),
            'appointments' =>
                $this->health->getAppointmentsForMonth(
                    $calYear,
                    $calMonth,
                    $statusFilter
                ),
            'errors' => $errors,
            'old' => $old,
            'showNew' =>
                $editId > 0 ||
                isset($_GET['new']) ||
                $_SERVER['REQUEST_METHOD'] === 'POST',
            'editId' => $editId,
            'saved' => isset($_GET['saved']),
            'calYear' => $calYear,
            'calMonth' => $calMonth,
            'workerSchedules' => $this->health->getWorkerSchedules($calYear, $calMonth),
            'healthcareWorkers' => $this->health->getHealthcareWorkers(),
            'workerScheduleCsrf' => $_SESSION['worker_schedule_csrf'],
            'workerScheduleFlash' => $workerScheduleFlash,
            'statusFilter' => $statusFilter
        ]);
    }

    public function reports(): void
    {
        $this->checkAuth();
        [$period, $startDate, $endDate] = $this->reportDateRange();

        $this->render('users/reports', [
            'user' => $this->currentUser(),
            'period' => $period,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'reportData' => $this->health->getWorkerReportData(
                (int) $_SESSION['user_id'],
                $startDate,
                $endDate
            )
        ]);
    }

    private function reportDateRange(): array
    {
        $period = strtolower(trim((string) ($_GET['period'] ?? 'daily')));
        if (!in_array($period, ['daily', 'weekly', 'monthly', 'custom'], true)) {
            $period = 'daily';
        }

        $today = new DateTimeImmutable('today');
        $dateInput = (string) ($_GET['date'] ?? $today->format('Y-m-d'));
        $selected = DateTimeImmutable::createFromFormat('!Y-m-d', $dateInput);
        if (!$selected || $selected->format('Y-m-d') !== $dateInput) {
            $selected = $today;
        }

        if ($period === 'weekly') {
            $start = $selected->modify('monday this week');
            $end = $start->modify('+6 days');
        } elseif ($period === 'monthly') {
            $start = $selected->modify('first day of this month');
            $end = $selected->modify('last day of this month');
        } elseif ($period === 'custom') {
            $startInput = (string) ($_GET['start_date'] ?? $selected->format('Y-m-d'));
            $endInput = (string) ($_GET['end_date'] ?? $selected->format('Y-m-d'));
            $start = DateTimeImmutable::createFromFormat('!Y-m-d', $startInput);
            $end = DateTimeImmutable::createFromFormat('!Y-m-d', $endInput);
            if (!$start || !$end || $start->format('Y-m-d') !== $startInput || $end->format('Y-m-d') !== $endInput || $end < $start) {
                $start = $selected;
                $end = $selected;
                $period = 'daily';
            }
        } else {
            $start = $selected;
            $end = $selected;
        }

        return [$period, $start->format('Y-m-d'), $end->format('Y-m-d')];
    }

    public function newborns(): void
    {
        $this->checkAuth();

        $this->render('users/newborns', [
            'user' => $this->currentUser(),
            'newborns' =>
                $this->health->getNewborns()
        ]);
    }

    public function editNewborn(): void
    {
        $this->checkAuth();

        $newbornId = filter_input(
            INPUT_GET,
            'id',
            FILTER_VALIDATE_INT
        );

        if (
            $newbornId === false ||
            $newbornId === null ||
            $newbornId < 0
        ) {
            $this->redirect('/newborns');
        }

        $isNew = $newbornId === 0;
        $errors = [];

        $mothers =
            $this->health->getRecentMothers(100);

        if ($isNew) {
            $newborn = [
                'newborn_id' => 0,
                'mother_id' => '',
                'fname' => '',
                'sex' => 'unknown',
                'birth_date' => '',
                'birth_time' => '',
                'birth_weight' => '',
                'birth_length' => '',
                'feeding_method' => '',
                'care_status' => 'pending',
                'notes' => ''
            ];
        } else {
            $newborn =
                $this->health->getNewbornById(
                    $newbornId
                );

            if (!$newborn) {
                $this->redirect('/newborns');
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $motherId = filter_var(
                $_POST['mother_id'] ??
                $newborn['mother_id'] ??
                '',
                FILTER_VALIDATE_INT
            );

            $data = [
                'fname' => trim(
                    (string) (
                        $_POST['fname'] ?? ''
                    )
                ),
                'sex' =>
                    $_POST['sex'] ?? 'unknown',
                'birth_date' =>
                    $_POST['birth_date'] ?? '',
                'birth_time' =>
                    $_POST['birth_time'] ?? '',
                'birth_weight' =>
                    $_POST['birth_weight'] ?? '',
                'birth_length' =>
                    $_POST['birth_length'] ?? '',
                'feeding_method' =>
                    $_POST['feeding_method'] ?? '',
                'care_status' =>
                    $_POST['care_status'] ?? 'pending',
                'notes' => trim(
                    (string) (
                        $_POST['notes'] ?? ''
                    )
                )
            ];

            if (
                $isNew &&
                (!$motherId || $motherId < 1)
            ) {
                $errors['mother_id'] =
                    'Please select a mother.';
            }

            if ($data['fname'] === '') {
                $errors['fname'] =
                    'Please enter the newborn name.';
            }

            $newborn = array_merge(
                $newborn,
                $data
            );

            $newborn['mother_id'] =
                $motherId ?: '';

            if (!$errors) {
                try {
                    if ($isNew) {
                        $this->health->createNewborn(
                            (int) $motherId,
                            $data
                        );
                    } else {
                        $this->health->updateNewborn(
                            $newbornId,
                            $data
                        );
                    }

                    $this->redirect(
                        '/newborns?saved=1'
                    );
                } catch (Throwable $e) {
                    error_log(
                        'ALAGA newborn save error: ' .
                        $e->getMessage()
                    );

                    $errors['database'] =
                        $e instanceof
                        InvalidArgumentException
                            ? $e->getMessage()
                            : 'Unable to save the newborn record. Please try again.';
                }
            }
        }

        $this->render(
            'users/newborn-form',
            [
                'user' => $this->currentUser(),
                'newborn' => $newborn,
                'mothers' => $mothers,
                'errors' => $errors,
                'is_new' => $isNew
            ]
        );
    }
    
    public function uploadMedicalDocument(): void
{
    $this->checkAuth();

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        header('Allow: POST');
        http_response_code(405);
        exit('Method Not Allowed');
    }

    $patientId = trim((string)($_POST['patient_id'] ?? ''));
    $redirectUrl = '/patient?patient_id=' . rawurlencode($patientId);

    $token = $_POST['csrf_token'] ?? null;
    $sessionToken = (string)($_SESSION['medical_document_csrf'] ?? '');

    if (
        $sessionToken === '' ||
        !is_string($token) ||
        !hash_equals($sessionToken, $token)
    ) {
        http_response_code(403);
        exit('Invalid form session.');
    }

    $destination = null;

    try {
        $mother = $this->health->getMotherByPatientId($patientId);

        if (!$mother) {
            throw new InvalidArgumentException('Patient not found.');
        }

        if (
            !isset($_FILES['medical_document']) ||
            !is_array($_FILES['medical_document'])
        ) {
            throw new InvalidArgumentException('Please select a document.');
        }

        $file = $_FILES['medical_document'];

        if ((int)$file['error'] !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('Document upload failed.');
        }

        $size = (int)$file['size'];

        if ($size < 1 || $size > 10485760) {
            throw new InvalidArgumentException('Maximum file size is 10 MB.');
        }

        $temporaryPath = (string)$file['tmp_name'];

        if (!is_uploaded_file($temporaryPath)) {
            throw new InvalidArgumentException('Invalid uploaded file.');
        }

        $originalFilename = basename(
            str_replace('\\', '/', (string)$file['name'])
        );

        $originalFilename = preg_replace(
            '/[\x00-\x1F\x7F]/',
            '',
            $originalFilename
        );

        if ($originalFilename === '' || strlen($originalFilename) > 255) {
            throw new InvalidArgumentException('Invalid filename.');
        }

        $extension = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));

        $allowedTypes = [
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png'
        ];

        if (!isset($allowedTypes[$extension])) {
            throw new InvalidArgumentException('Only PDF, JPG and PNG are allowed.');
        }

        $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);

        if ($mimeType !== $allowedTypes[$extension]) {
            throw new InvalidArgumentException('File type does not match its extension.');
        }

        if (
            in_array($mimeType, ['image/jpeg', 'image/png'], true) &&
            getimagesize($temporaryPath) === false
        ) {
            throw new InvalidArgumentException('Invalid image.');
        }

        $recordType = trim((string)($_POST['record_type'] ?? 'Other'));
        $description = trim((string)($_POST['description'] ?? ''));

        $allowedRecordTypes = [
            'Laboratory Result',
            'Ultrasound',
            'Prescription',
            'Medical Certificate',
            'Other'
        ];

        if (!in_array($recordType, $allowedRecordTypes, true)) {
            throw new InvalidArgumentException('Invalid document type.');
        }

        if (mb_strlen($description) > 2000) {
            throw new InvalidArgumentException('Description is too long.');
        }

        $storage = dirname(__DIR__, 3) . '/private_gabay_records';

        if (!is_dir($storage) && !mkdir($storage, 0700, true) && !is_dir($storage)) {
            throw new RuntimeException('Unable to create document storage.');
        }

        $storedFilename = bin2hex(random_bytes(24)) . '.' . $extension;
        $destination = $storage . '/' . $storedFilename;

        if (!move_uploaded_file($temporaryPath, $destination)) {
            throw new RuntimeException('Unable to save uploaded document.');
        }

        chmod($destination, 0600);

        $this->health->saveMedicalRecord(
            (int)$mother['mother_id'],
            $recordType,
            $description,
            [
                'original_filename' => $originalFilename,
                'stored_filename' => $storedFilename,
                'mime_type' => $mimeType,
                'file_size' => $size
            ],
            'worker',
            (int)$_SESSION['user_id']
        );

        header('Location: ' . $redirectUrl . '&document_saved=1');
        exit;
    } catch (Throwable $e) {
        if ($destination !== null && is_file($destination)) {
            @unlink($destination);
        }

        error_log('GABAY medical document upload: ' . $e->getMessage());

        header('Location: ' . $redirectUrl . '&document_error=upload');
        exit;
    }
}

public function viewMedicalDocument(): void
{
    $this->checkAuth();

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        header('Allow: GET');
        http_response_code(405);
        exit('Method Not Allowed');
    }

    $recordId = filter_input(INPUT_GET, 'record_id', FILTER_VALIDATE_INT);

    if (!$recordId || $recordId < 1) {
        http_response_code(400);
        exit('Invalid document ID.');
    }

    $record = $this->health->getMedicalRecordById((int)$recordId);

    if (!$record) {
        http_response_code(404);
        exit('Document not found.');
    }

    $mother = $this->health->getMother((int)$record['mother_id']);

    if (!$mother) {
        http_response_code(404);
        exit('Patient not found.');
    }

    $filename = (string)$record['stored_filename'];

    if (!preg_match('/^[a-f0-9]{48}\.(pdf|jpg|jpeg|png)$/', $filename)) {
        http_response_code(400);
        exit('Invalid stored filename.');
    }

    $storage = dirname(__DIR__, 3) . '/private_gabay_records';
    $path = $storage . '/' . $filename;

    if (!is_file($path) || !is_readable($path)) {
        http_response_code(404);
        exit('Document file unavailable.');
    }

    $mimeType = (string)$record['mime_type'];

    if (!in_array($mimeType, [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ], true)) {
        http_response_code(415);
        exit('Unsupported document type.');
    }

    $originalFilename = preg_replace(
        '/[^A-Za-z0-9._-]/',
        '_',
        (string)$record['original_filename']
    );

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . filesize($path));
    header('Content-Disposition: inline; filename="' . $originalFilename . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');

    readfile($path);
    exit;
}


    private function checkAuth(): void
    {
        if (
            !isset($_SESSION['user_id']) ||
            !isset($_SESSION['user_role'])
        ) {
            $this->redirect('/login');
        }

        $role = (string) $_SESSION['user_role'];

        if ($role === 'administrator') {
            $this->redirect('/admin');
        }

        if ($role === 'doctor') {
            $this->redirect('/doctor');
        }

        if (
            !in_array(
                $role,
                [
                    'nurse',
                    'midwife',
                    'bhw'
                ],
                true
            )
        ) {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params =
                    session_get_cookie_params();

                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params['path'],
                    $params['domain'],
                    $params['secure'],
                    $params['httponly']
                );
            }

            session_destroy();

            $this->redirect('/login');
        }
    }

    private function currentUser(): array
    {
        return [
            'user_id' =>
                $_SESSION['user_id'] ?? null,
            'name' =>
                $_SESSION['user_name'] ?? 'User',
            'role' =>
                $_SESSION['user_role'] ?? ''
        ];
    }

    private function render(
        string $view,
        array $data = []
    ): void {
        extract($data);

        $viewPath =
            __DIR__ .
            '/../views/' .
            $view .
            '.php';

        if (!file_exists($viewPath)) {
            error_log(
                'ALAGA view not found: ' .
                $viewPath
            );

            http_response_code(500);

            exit(
                'The requested page could not be loaded.'
            );
        }

        require $viewPath;
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }
}