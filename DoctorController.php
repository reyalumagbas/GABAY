<?php

class DoctorController
{
    private DoctorModel $model;
    private HealthModel $health;

    public function __construct()
    {
        require_once __DIR__ . '/../models/DoctorModel.php';
        require_once __DIR__ . '/../models/HealthModel.php';

        $this->model = new DoctorModel();
        $this->health = new HealthModel();
    }

    public function dashboard(): void
    {
        $this->checkAuth();

        $doctorId = $this->doctorId();

        $this->render('doctor/dashboard', [
            'user' => $this->currentUser(),
            'doctor' => $this->model->getDoctorProfile($doctorId),
            'stats' => $this->model->getDashboardStats($doctorId),
            'todayAppointments' => $this->model->getTodayAppointments(
                $doctorId,
                8
            ),
            'upcomingAppointments' => $this->model->getUpcomingAppointments(
                $doctorId,
                8
            ),
            'recentConsultations' => $this->model->getRecentConsultations(
                $doctorId,
                8
            ),
            'chartData' => $this->model->getMonthlyConsultations(
                $doctorId,
                6
            )
        ]);
    }

    public function patients(): void
    {
        $this->checkAuth();

        $doctorId = $this->doctorId();
        $search = trim((string) ($_GET['search'] ?? ''));
        $patientStatus = strtolower(trim((string) ($_GET['patient_status'] ?? 'all')));
        $mcpStatus = strtolower(trim((string) ($_GET['mcp_status'] ?? 'all')));
        $registrationDate = strtolower(trim((string) ($_GET['registration_date'] ?? 'all')));

        if (!in_array($patientStatus, ['all', 'active', 'inactive', 'transferred'], true)) {
            $patientStatus = 'all';
        }
        if (!in_array($mcpStatus, ['all', 'completed', 'in_progress', 'pending'], true)) {
            $mcpStatus = 'all';
        }
        if (!in_array($registrationDate, ['all', 'today', 'this_week', 'this_month', 'this_year'], true)) {
            $registrationDate = 'all';
        }

        $this->render('doctor/patients', [
            'user' => $this->currentUser(),
            'doctor' => $this->model->getDoctorProfile($doctorId),
            'search' => $search,
            'patientStatus' => $patientStatus,
            'mcpStatus' => $mcpStatus,
            'registrationDate' => $registrationDate,
            'patients' => $this->model->getDoctorPatients(
                $doctorId,
                $search,
                $patientStatus,
                $mcpStatus,
                $registrationDate,
                200
            )
        ]);
    }

    public function patient(): void
    {
        $this->checkAuth();

        $doctorId = $this->doctorId();
        $patientId = trim((string) ($_GET['patient_id'] ?? ''));

        if ($patientId === '') {
            $this->redirect('/doctor/patients');
        }

        $patient = $this->model->getPatient(
            $doctorId,
            $patientId
        );

        if (empty($_SESSION['doctor_assessment_csrf'])) {
            $_SESSION['doctor_assessment_csrf'] = bin2hex(random_bytes(32));
        }

        $assessmentError = $_SESSION['doctor_assessment_error'] ?? null;
        unset($_SESSION['doctor_assessment_error']);

        $this->render('doctor/patient', [
            'user' => $this->currentUser(),
            'doctor' => $this->model->getDoctorProfile($doctorId),
            'patientId' => $patientId,
            'patient' => $patient,
            'medicalRecords' => $patient
                ? $this->health->getMotherMedicalRecords(
                    (int) $patient['mother_id']
                )
                : [],
            'clinicalAssessments' => $patient
                ? $this->model->getClinicalAssessments(
                    $doctorId,
                    $patientId
                )
                : [],
            'assessmentCsrf' => $_SESSION['doctor_assessment_csrf'],
            'assessmentSaved' => isset($_GET['assessment_saved']),
            'assessmentError' => $assessmentError,
            'error' => $patient
                ? null
                : 'Patient record not found or this patient is not assigned to your clinical records.'
        ]);
    }

    public function saveClinicalAssessment(): void
    {
        $this->checkAuth();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        $doctorId = $this->doctorId();
        $patientId = trim((string) ($_POST['patient_id'] ?? ''));

        $submittedToken = (string) ($_POST['csrf_token'] ?? '');
        $sessionToken = (string) ($_SESSION['doctor_assessment_csrf'] ?? '');

        if (
            $sessionToken === '' ||
            !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(403);
            exit('Invalid security token. Please refresh the page.');
        }

        if ($patientId === '' || strlen($patientId) > 100) {
            http_response_code(400);
            exit('Invalid patient ID.');
        }

        $patient = $this->model->getPatient(
            $doctorId,
            $patientId
        );

        if (!$patient) {
            http_response_code(403);
            exit('Patient record is not accessible.');
        }

        try {
            $this->model->saveClinicalAssessment(
                $doctorId,
                $patientId,
                [
                    'clinical_findings' => $_POST['clinical_findings'] ?? '',
                    'assessment' => $_POST['assessment'] ?? '',
                    'diagnosis' => $_POST['diagnosis'] ?? '',
                    'recommendations' => $_POST['recommendations'] ?? '',
                    'follow_up_instructions' => $_POST['follow_up_instructions'] ?? ''
                ]
            );

            $_SESSION['doctor_assessment_csrf'] = bin2hex(random_bytes(32));

            $this->redirect(
                '/doctor/patient?patient_id=' .
                rawurlencode($patientId) .
                '&assessment_saved=1'
            );
        } catch (InvalidArgumentException $e) {
            $_SESSION['doctor_assessment_error'] = $e->getMessage();
        } catch (Throwable $e) {
            error_log(
                'GABAY Doctor Clinical Assessment Error: ' .
                $e->getMessage()
            );

            $_SESSION['doctor_assessment_error'] =
                'Unable to save the clinical assessment. Please try again.';
        }

        $this->redirect(
            '/doctor/patient?patient_id=' .
            rawurlencode($patientId)
        );
    }

    public function viewPatientMedicalDocument(): void
    {
        $this->checkAuth();

        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        $doctorId = $this->doctorId();

        $recordId = filter_var(
            $_GET['record_id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (!$recordId || $recordId < 1) {
            http_response_code(400);
            exit('Invalid medical document.');
        }

        $record = $this->health->getMedicalRecordById($recordId);

        if (!$record) {
            http_response_code(404);
            exit('Medical document not found.');
        }

        $patient = $this->model->getPatientByMotherId(
            $doctorId,
            (int) $record['mother_id']
        );

        if (!$patient) {
            http_response_code(403);
            exit('Access denied.');
        }

        $storedFilename = (string) ($record['stored_filename'] ?? '');

        if (
            !preg_match(
                '/^[a-f0-9]{48}\.(jpg|jpeg|png|pdf)$/',
                $storedFilename
            )
        ) {
            http_response_code(404);
            exit('Invalid stored document.');
        }

        $storage = dirname(__DIR__, 3) . '/private_gabay_records';
        $filePath = $storage . '/' . $storedFilename;

        if (!is_file($filePath) || !is_readable($filePath)) {
            http_response_code(404);
            exit('Document file not found.');
        }

        $mime = (string) ($record['mime_type'] ?? '');

        $allowedMimes = [
            'application/pdf',
            'image/jpeg',
            'image/png'
        ];

        if (!in_array($mime, $allowedMimes, true)) {
            http_response_code(415);
            exit('Unsupported document type.');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detectedMime = $finfo->file($filePath);

        if ($detectedMime !== $mime) {
            http_response_code(415);
            exit('Document type mismatch.');
        }

        $originalFilename = basename(
            (string) ($record['original_filename'] ?? 'document')
        );

        $safeFilename = preg_replace(
            '/[^A-Za-z0-9._-]/',
            '_',
            $originalFilename
        );

        if (!$safeFilename) {
            $safeFilename = 'document';
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($filePath));
        header(
            'Content-Disposition: inline; filename="' .
            $safeFilename .
            '"'
        );
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        header('Pragma: no-cache');

        readfile($filePath);
        exit;
    }

    public function consultations(): void
    {
        $this->checkAuth();

        $doctorId = $this->doctorId();

        $selectedPatientId = trim(
            (string) ($_GET['patient_id'] ?? '')
        );

        $patients = $this->health->searchMothers('', 100);

        $selectedMotherId = '';

        if ($selectedPatientId !== '') {
            foreach ($patients as $patient) {
                if (
                    (string) ($patient['patient_id'] ?? '') ===
                    $selectedPatientId
                ) {
                    $selectedMotherId =
                        (string) ($patient['mother_id'] ?? '');
                    break;
                }
            }
        }

        $errors = [];

        $old = [
            'mother_id' => $selectedMotherId,
            'visit_date' => date('Y-m-d\TH:i'),
            'visit_type' => 'day_1',
            'findings' => ''
        ];

        $allowedVisitTypes = [
            'day_1',
            'day_3',
            'day_7_14',
            'week_6',
            'follow_up',
            'other'
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            foreach ($old as $key => $value) {
                if (isset($_POST[$key])) {
                    $old[$key] = trim((string) $_POST[$key]);
                }
            }

            $motherId = (int) $old['mother_id'];

            if ($motherId <= 0) {
                $errors['mother_id'] = 'Select a patient.';
            } else {
                $patientExists = false;

                foreach ($patients as $patient) {
                    if (
                        (int) ($patient['mother_id'] ?? 0) ===
                        $motherId
                    ) {
                        $patientExists = true;
                        break;
                    }
                }

                if (!$patientExists) {
                    $errors['mother_id'] =
                        'The selected patient could not be found.';
                }
            }

            if ($old['visit_date'] === '') {
                $errors['visit_date'] = 'Visit date is required.';
            } elseif (strtotime($old['visit_date']) === false) {
                $errors['visit_date'] =
                    'Enter a valid visit date and time.';
            }

            if (
                !in_array(
                    $old['visit_type'],
                    $allowedVisitTypes,
                    true
                )
            ) {
                $errors['visit_type'] =
                    'Select a valid visit type.';
            }

            if ($old['findings'] === '') {
                $errors['findings'] =
                    'Clinical findings are required.';
            }

            if (!$errors) {
                try {
                    $this->health->createConsultation(
                        $old,
                        $doctorId
                    );

                    $this->redirect(
                        '/doctor/consultations?saved=1'
                    );
                } catch (Throwable $e) {
                    error_log(
                        'GABAY doctor consultation error: ' .
                        $e->getMessage()
                    );

                    $errors['database'] =
                        $e instanceof InvalidArgumentException
                            ? $e->getMessage()
                            : 'Unable to save the consultation. Please try again.';
                }
            }
        }

        $this->render('doctor/consultations', [
            'user' => $this->currentUser(),
            'doctor' => $this->model->getDoctorProfile($doctorId),
            'patients' => $patients,
            'consultations' => $this->model->getRecentConsultations(
                $doctorId,
                100
            ),
            'errors' => $errors,
            'old' => $old,
            'saved' => isset($_GET['saved']),
            'showNew' =>
                isset($_GET['new']) ||
                $_SERVER['REQUEST_METHOD'] === 'POST' ||
                $selectedPatientId !== ''
        ]);
    }

    public function appointments(): void
    {
        $this->checkAuth();

        $doctorId = $this->doctorId();

        if (empty($_SESSION['doctor_appointment_csrf'])) {
            $_SESSION['doctor_appointment_csrf'] = bin2hex(random_bytes(32));
        }

        $isConfirmation =
            $_SERVER['REQUEST_METHOD'] === 'POST' &&
            ($_POST['action'] ?? '') === 'confirm_request';

        if ($isConfirmation) {
            $submittedToken = (string) ($_POST['csrf_token'] ?? '');

            if (
                !hash_equals(
                    (string) $_SESSION['doctor_appointment_csrf'],
                    $submittedToken
                )
            ) {
                http_response_code(403);
                exit('Invalid request token. Please refresh the page.');
            }

            $appointmentId = filter_var(
                $_POST['appointment_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            if (!$appointmentId || $appointmentId <= 0) {
                $this->redirect(
                    '/doctor/appointments?request_error=invalid'
                );
            }

            try {
                $confirmed = $this->model->confirmAppointmentRequest(
                    $doctorId,
                    $appointmentId
                );

                $this->redirect(
                    $confirmed
                        ? '/doctor/appointments?request_confirmed=1'
                        : '/doctor/appointments?request_error=unavailable'
                );
            } catch (Throwable $e) {
                error_log(
                    'GABAY doctor appointment confirmation: ' .
                    $e->getMessage()
                );

                $this->redirect(
                    '/doctor/appointments?request_error=server'
                );
            }
        }

        if (
            $_SERVER['REQUEST_METHOD'] === 'POST' &&
            ($_POST['action'] ?? '') === 'update_status'
        ) {
            $submittedToken = (string) ($_POST['csrf_token'] ?? '');

            if (
                !hash_equals(
                    (string) $_SESSION['doctor_appointment_csrf'],
                    $submittedToken
                )
            ) {
                http_response_code(403);
                exit('Invalid request token. Please refresh the page.');
            }

            $appointmentId = filter_var(
                $_POST['appointment_id'] ?? null,
                FILTER_VALIDATE_INT
            );

            $newStatus = strtolower(
                trim((string) ($_POST['status'] ?? ''))
            );

            if (
                !$appointmentId ||
                $appointmentId <= 0 ||
                !in_array(
                    $newStatus,
                    ['completed', 'missed'],
                    true
                )
            ) {
                $this->redirect('/doctor/appointments?status_error=invalid');
            }

            try {
                $appointment = $this->model->getAppointmentForDoctor(
                    $doctorId,
                    (int) $appointmentId
                );

                if (!$appointment) {
                    $this->redirect('/doctor/appointments?status_error=unavailable');
                }

                $updated = $this->model->updateAppointmentStatus(
                    $doctorId,
                    (int) $appointmentId,
                    $newStatus
                );

                $this->redirect(
                    $updated
                        ? '/doctor/appointments?status_updated=' . $newStatus
                        : '/doctor/appointments?status_error=unavailable'
                );
            } catch (Throwable $e) {
                error_log(
                    'GABAY doctor appointment status error: ' .
                    $e->getMessage()
                );

                $this->redirect('/doctor/appointments?status_error=server');
            }
        }

        if (
            $_SERVER['REQUEST_METHOD'] === 'POST' &&
            ($_POST['action'] ?? '') === 'reschedule'
        ) {
            $submittedToken = (string) ($_POST['csrf_token'] ?? '');

            if (!hash_equals((string) $_SESSION['doctor_appointment_csrf'], $submittedToken)) {
                http_response_code(403);
                exit('Invalid request token. Please refresh the page.');
            }

            $appointmentId = filter_var($_POST['appointment_id'] ?? null, FILTER_VALIDATE_INT);
            $newDateTime = trim((string) ($_POST['new_appointment_date'] ?? ''));

            if (!$appointmentId || $appointmentId <= 0 || $newDateTime === '' || strtotime($newDateTime) === false) {
                $this->redirect('/doctor/appointments?reschedule_error=invalid');
            }

            try {
                $newAppointmentId = $this->model->rescheduleAppointment(
                    $doctorId,
                    (int) $appointmentId,
                    $newDateTime
                );

                $this->redirect('/doctor/appointments?rescheduled=1&new_id=' . $newAppointmentId);
            } catch (Throwable $e) {
                error_log('GABAY doctor appointment reschedule error: ' . $e->getMessage());
                $this->redirect('/doctor/appointments?reschedule_error=unavailable');
            }
        }

        $calYear = max(
            2000,
            min((int) ($_GET['y'] ?? date('Y')), 2100)
        );

        $calMonth = max(
            1,
            min((int) ($_GET['m'] ?? date('n')), 12)
        );

        $selectedPatientId = trim(
            (string) ($_GET['patient_id'] ?? '')
        );

        $patients = $this->model->getDoctorPatients($doctorId, '', 'all', 'all', 'all', 100);

        $selectedMotherId = '';

        if ($selectedPatientId !== '') {
            foreach ($patients as $patient) {
                if (
                    (string) ($patient['patient_id'] ?? '') ===
                    $selectedPatientId
                ) {
                    $selectedMotherId =
                        (string) ($patient['mother_id'] ?? '');
                    break;
                }
            }
        }

        $errors = [];

        $old = [
            'mother_id' => $selectedMotherId,
            'appointment_date' => date('Y-m-d\TH:i'),
            'visit_type' => '72-Hour Check',
            'status' => 'scheduled',
            'appointment_source' => 'scheduled',
            'notes' => ''
        ];

        $allowedTypes = [
            '72-Hour Check',
            '7-Day Follow-up',
            '6-Week Milestone',
            'Home Visit',
            'Follow-up',
            'Consultation',
            'Postnatal Visit',
            'Other'
        ];

        $allowedStatuses = [
            'scheduled',
            'confirmed',
        ];

        if (
            $_SERVER['REQUEST_METHOD'] === 'POST' &&
            !in_array((string) ($_POST['action'] ?? ''), ['confirm_request', 'update_status', 'reschedule'], true)
        ) {
            $submittedToken = (string) ($_POST['csrf_token'] ?? '');
            if (!hash_equals((string) $_SESSION['doctor_appointment_csrf'], $submittedToken)) {
                http_response_code(403);
                exit('Invalid request token. Please refresh the page.');
            }

            foreach ($old as $key => $value) {
                if (isset($_POST[$key])) {
                    $old[$key] = trim((string) $_POST[$key]);
                }
            }

            $motherId = (int) $old['mother_id'];

            if ($motherId <= 0) {
                $errors['mother_id'] = 'Please select a patient.';
            } else {
                $patientExists = false;

                foreach ($patients as $patient) {
                    if (
                        (int) ($patient['mother_id'] ?? 0) ===
                        $motherId
                    ) {
                        $patientExists = true;
                        break;
                    }
                }

                if (!$patientExists) {
                    $errors['mother_id'] =
                        'The selected patient could not be found.';
                }
            }

            if ($old['appointment_date'] === '') {
                $errors['appointment_date'] =
                    'Appointment date and time are required.';
            } elseif (
                strtotime($old['appointment_date']) === false
            ) {
                $errors['appointment_date'] =
                    'Enter a valid appointment date and time.';
            }

            if (
                !in_array(
                    $old['visit_type'],
                    $allowedTypes,
                    true
                )
            ) {
                $errors['visit_type'] =
                    'Select a valid appointment type.';
            }

            if (!in_array($old['appointment_source'], ['scheduled', 'walk_in'], true)) {
                $errors['appointment_source'] = 'Select a valid appointment source.';
            }

            if (!in_array($old['status'], $allowedStatuses, true)) {
                $errors['status'] = 'Select a valid appointment status.';
            }

            if ($old['appointment_source'] === 'walk_in') {
                $old['status'] = 'confirmed';
            }

            if (!$errors) {
                try {
                    $this->health->createAppointment(
                        $old,
                        $doctorId
                    );

                    $this->redirect(
                        '/doctor/appointments?saved=1&y=' .
                        $calYear .
                        '&m=' .
                        $calMonth
                    );
                } catch (Throwable $e) {
                    error_log(
                        'GABAY doctor appointment error: ' .
                        $e->getMessage()
                    );

                    $errors['database'] =
                        $e instanceof InvalidArgumentException
                            ? $e->getMessage()
                            : 'Unable to save the appointment. Please try again.';
                }
            }
        }

        $this->render('doctor/appointments', [
            'user' => $this->currentUser(),
            'doctor' => $this->model->getDoctorProfile($doctorId),
            'patients' => $patients,
            'pendingRequests' => $this->model->getPendingAppointmentRequests(100),
            'appointmentCsrfToken' => $_SESSION['doctor_appointment_csrf'],
            'requestConfirmed' => isset($_GET['request_confirmed']),
            'requestError' => (string) ($_GET['request_error'] ?? ''),
            'statusUpdated' => (string) ($_GET['status_updated'] ?? ''),
            'statusError' => (string) ($_GET['status_error'] ?? ''),
            'rescheduled' => isset($_GET['rescheduled']),
            'rescheduleError' => (string) ($_GET['reschedule_error'] ?? ''),
            'appointments' => $this->model->getAppointmentsForMonth(
                $doctorId,
                $calYear,
                $calMonth
            ),
            'todayAppointments' => $this->model->getTodayAppointments(
                $doctorId
            ),
            'upcomingAppointments' => $this->model->getUpcomingAppointments(
                $doctorId,
                50
            ),
            'errors' => $errors,
            'old' => $old,
            'saved' => isset($_GET['saved']),
            'showNew' =>
                isset($_GET['new']) ||
                $_SERVER['REQUEST_METHOD'] === 'POST' ||
                $selectedPatientId !== '',
            'calYear' => $calYear,
            'calMonth' => $calMonth
        ]);
    }

    public function mcpTracker(): void
    {
        $this->checkAuth();

        $doctorId = $this->doctorId();
        $doctor = $this->model->getDoctorProfile($doctorId);

        if (!$doctor || ($doctor['status'] ?? '') !== 'active') {
            http_response_code(403);
            exit('Your doctor account is not active or could not be verified.');
        }

        try {
            $mcpRecords = $this->model->getMcpRecords($doctorId, 200);
            $error = '';

            if (empty($mcpRecords)) {
                error_log(
                    'GABAY MCP: No records returned for doctor ID ' .
                    $doctorId .
                    ', area: ' .
                    (string) ($doctor['area'] ?? '')
                );
            }
        } catch (Throwable $e) {
            error_log('GABAY MCP Tracker Error: ' . $e->getMessage());
            $mcpRecords = [];
            $error = 'Unable to load MCP records. Please contact the system administrator.';
        }

        $mcpStatusCounts = [
            'Completed' => 0,
            'In Progress' => 0,
            'Pending' => 0
        ];

        foreach ($mcpRecords as $mcpRow) {
            $status = (string) ($mcpRow['mcp_overall_status'] ?? 'Pending');

            if (isset($mcpStatusCounts[$status])) {
                $mcpStatusCounts[$status]++;
            } else {
                $mcpStatusCounts['Pending']++;
            }
        }

        $this->render('doctor/mcp_tracker', [
            'user' => $this->currentUser(),
            'doctor' => $doctor,
            'records' => $mcpRecords,
            'mcpRecords' => $mcpRecords,
            'mcpStatusCounts' => $mcpStatusCounts,
            'error' => $error
        ]);
    }

    public function mcpRecord(): void
    {
        $this->checkAuth();
        $doctorId = $this->doctorId();
        $patientId = trim((string) ($_GET['patient_id'] ?? ''));

        if ($patientId === '') {
            $this->redirect('/doctor/mcp');
        }

        $doctor = $this->model->getDoctorProfile($doctorId);
        if (!$doctor || ($doctor['status'] ?? '') !== 'active') {
            http_response_code(403);
            exit('Doctor account is not active.');
        }

        $record = [];
        $serviceRecords = [];
        $newborns = [];
        $immunizationsByNewborn = [];
        $error = '';

        try {
            foreach ($this->model->getMcpRecords($doctorId, 200) as $item) {
                if ((string) ($item['patient_id'] ?? '') === $patientId) {
                    $record = $item;
                    break;
                }
            }

            if (!$record) {
                $error = 'MCP record not found or access denied.';
            } else {
                $motherId = (int) ($record['mother_id'] ?? 0);
                if ($motherId > 0) {
                    $serviceRecords = $this->health->getMcpServiceRecords($motherId);
                    $newborns = $this->health->getNewbornsByMother($motherId);
                    foreach ($newborns as $newborn) {
                        $newbornId = (int) ($newborn['newborn_id'] ?? 0);
                        if ($newbornId > 0) {
                            $immunizationsByNewborn[$newbornId] = $this->health->getNewbornImmunizations($newbornId);
                        }
                    }
                }
            }
        } catch (Throwable $e) {
            error_log('GABAY Doctor MCP record: ' . $e->getMessage());
            $error = 'Unable to load MCP and immunization records.';
        }

        $this->render('doctor/mcp', [
            'user' => $this->currentUser(),
            'doctor' => $doctor,
            'patientId' => $patientId,
            'record' => $record,
            'mcpRecord' => $record,
            'serviceRecords' => $serviceRecords,
            'newborns' => $newborns,
            'immunizationsByNewborn' => $immunizationsByNewborn,
            'error' => $error
        ]);
    }

    public function reports(): void
    {
        $this->checkAuth();
        [$period, $startDate, $endDate] = $this->reportDateRange();
        $doctorId = $this->doctorId();

        $this->render('doctor/reports', [
            'user' => $this->currentUser(),
            'doctor' => $this->model->getDoctorProfile($doctorId),
            'period' => $period,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'reportData' => $this->model->getDoctorReportData($doctorId, $startDate, $endDate)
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

        $doctorId = $this->doctorId();

        $this->render('doctor/newborns', [
            'user' => $this->currentUser(),
            'doctor' => $this->model->getDoctorProfile($doctorId),
            'newborns' => $this->health->getNewborns(100)
        ]);
    }

    private function doctorId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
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

        if (
            in_array(
                $role,
                ['nurse', 'midwife', 'bhw'],
                true
            )
        ) {
            $this->redirect('/dashboard');
        }

        if ($role !== 'doctor') {
            $_SESSION = [];

            if (ini_get('session.use_cookies')) {
                $params = session_get_cookie_params();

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
            'user_id' => $_SESSION['user_id'] ?? null,
            'name' => $_SESSION['user_name'] ?? 'Doctor',
            'role' => $_SESSION['user_role'] ?? 'doctor'
        ];
    }

    private function render(
        string $view,
        array $data = []
    ): void {
        extract($data);

        $viewPath = __DIR__ . '/../views/' . $view . '.php';

        if (!file_exists($viewPath)) {
            error_log(
                'GABAY doctor view not found: ' . $viewPath
            );

            http_response_code(500);

            exit(
                'The requested doctor page could not be loaded.'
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
