
<?php

require_once __DIR__ . '/../models/HealthModel.php';

class AppointmentController
{
    private HealthModel $health;

    public function __construct()
    {
        $this->health = new HealthModel();
    }

    public function index(): void
    {
        $this->checkAuth();

        $year = (int)($_GET['y'] ?? date('Y'));
        $month = (int)($_GET['m'] ?? date('n'));
        $statusFilter = (string)($_GET['status'] ?? '');
        $showNew = isset($_GET['new']);

        if ($month < 1 || $month > 12) {
            $month = (int)date('n');
        }

        if ($year < 2000 || $year > 2100) {
            $year = (int)date('Y');
        }

        $errors = [];
        $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $old = $_POST;

            try {
                $dateValue = trim((string)($_POST['appointment_date'] ?? ''));
                $date = DateTime::createFromFormat('!Y-m-d\TH:i', $dateValue);

                if (!$date) {
                    $date = DateTime::createFromFormat('!Y-m-d H:i:s', $dateValue);
                }

                if (!$date) {
                    $date = DateTime::createFromFormat('!Y-m-d H:i', $dateValue);
                }

                if (!$date) {
                    throw new InvalidArgumentException('Please enter a valid appointment date and time.');
                }

                $motherId = (int)($_POST['mother_id'] ?? 0);

                if ($motherId < 1) {
                    throw new InvalidArgumentException('Please select a mother.');
                }

                $user = $this->currentUser();
                $userId = (int)($user['user_id'] ?? $user['id'] ?? 0);

                $this->health->createAppointment([
                    'mother_id' => $motherId,
                    'appointment_date' => $date->format('Y-m-d H:i:s'),
                    'visit_type' => (string)($_POST['visit_type'] ?? 'Other'),
                    'status' => 'scheduled',
                    'notes' => trim((string)($_POST['notes'] ?? ''))
                ], $userId > 0 ? $userId : null);

                $params = [
                    'y' => (int)$date->format('Y'),
                    'm' => (int)$date->format('n'),
                    'saved' => 1
                ];

                $this->redirect('/appointment?' . http_build_query($params));
                return;
            } catch (Throwable $e) {
                $errors[] = $e instanceof InvalidArgumentException
                    ? $e->getMessage()
                    : 'Unable to save the appointment. Please check the server logs.';
            }
        }

        $mothers = $this->health->getRecentMothers(100);
        $appointments = $this->health->getAppointmentsForMonth($year, $month, $statusFilter);

$this->render('users/appointments', [
    'user' => $this->currentUser(),
    'calYear' => $year,
    'calMonth' => $month,
    'statusFilter' => $statusFilter,
    'showNew' => $showNew,
    'mothers' => $mothers,
    'appointments' => $appointments,
    'errors' => $errors,
    'old' => $old,
    'saved' => isset($_GET['saved'])
]);
    }

    public function details(): void
    {
        $this->checkAuth();

        try {
            $id = (int)($_GET['id'] ?? 0);

            if ($id < 1) {
                $this->json(['success' => false, 'message' => 'Invalid appointment ID.'], 400);
                return;
            }

            $appointment = $this->health->getAppointmentById($id);

            if (!$appointment) {
                $this->json(['success' => false, 'message' => 'Appointment not found.'], 404);
                return;
            }

            $this->json([
                'success' => true,
                'appointment' => $appointment
            ]);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'message' => 'Unable to load appointment details.'], 500);
        }
    }

    public function reschedule(): void
    {
        $this->requirePost();
        $this->checkAuth();

        try {
            $id = (int)($_POST['appointment_id'] ?? 0);
            $appointment = $this->health->getAppointmentById($id);

            if (!$appointment) {
                $this->json(['success' => false, 'message' => 'Appointment not found.'], 404);
                return;
            }

            if (!in_array(strtolower((string)$appointment['status']), ['scheduled', 'confirmed'], true)) {
                $this->json(['success' => false, 'message' => 'Only scheduled or confirmed appointments can be rescheduled.'], 422);
                return;
            }

            $dateValue = trim((string)($_POST['appointment_date'] ?? ''));
            $date = DateTime::createFromFormat('!Y-m-d\TH:i', $dateValue);

            if (!$date) {
                $this->json(['success' => false, 'message' => 'Please enter a valid date and time.'], 422);
                return;
            }

            $user = $this->currentUser();
            $userId = (int)($user['user_id'] ?? $user['id'] ?? 0);

            $this->health->updateAppointment($id, [
                'mother_id' => (int)$appointment['mother_id'],
                'appointment_date' => $date->format('Y-m-d H:i:s'),
                'visit_type' => $appointment['visit_type'] ?? $appointment['appointment_type'] ?? 'Other',
                'status' => 'scheduled',
                'notes' => (string)($appointment['notes'] ?? '')
            ], $userId > 0 ? $userId : null);

            $this->json(['success' => true, 'message' => 'Appointment rescheduled successfully.']);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'message' => 'Unable to reschedule the appointment.'], 500);
        }
    }

    public function complete(): void
    {
        $this->changeStatus('completed');
    }

    public function missed(): void
    {
        $this->changeStatus('missed');
    }

    private function changeStatus(string $newStatus): void
    {
        $this->requirePost();
        $this->checkAuth();

        try {
            $id = (int)($_POST['appointment_id'] ?? 0);
            $appointment = $this->health->getAppointmentById($id);

            if (!$appointment) {
                $this->json(['success' => false, 'message' => 'Appointment not found.'], 404);
                return;
            }

            if (!in_array(strtolower((string)$appointment['status']), ['scheduled', 'confirmed'], true)) {
                $this->json(['success' => false, 'message' => 'This appointment status can no longer be changed using this action.'], 422);
                return;
            }

            $user = $this->currentUser();
            $userId = (int)($user['user_id'] ?? $user['id'] ?? 0);

            $this->health->updateAppointment($id, [
                'mother_id' => (int)$appointment['mother_id'],
                'appointment_date' => (string)$appointment['appointment_datetime'],
                'visit_type' => $appointment['visit_type'] ?? $appointment['appointment_type'] ?? 'Other',
                'status' => $newStatus,
                'notes' => (string)($appointment['notes'] ?? '')
            ], $userId > 0 ? $userId : null);

            $message = $newStatus === 'completed'
                ? 'Appointment marked as completed.'
                : 'Appointment marked as missed. You can now schedule a follow-up.';

            $this->json(['success' => true, 'message' => $message]);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'message' => 'Unable to update appointment status.'], 500);
        }
    }

    public function followUp(): void
    {
        $this->requirePost();
        $this->checkAuth();

        try {
            $id = (int)($_POST['appointment_id'] ?? 0);
            $appointment = $this->health->getAppointmentById($id);

            if (!$appointment) {
                $this->json(['success' => false, 'message' => 'Appointment not found.'], 404);
                return;
            }

            if (strtolower((string)$appointment['status']) !== 'missed') {
                $this->json(['success' => false, 'message' => 'Only a missed appointment can be followed up.'], 422);
                return;
            }

            $dateValue = trim((string)($_POST['appointment_date'] ?? ''));
            $date = DateTime::createFromFormat('!Y-m-d\TH:i', $dateValue);

            if (!$date || $date <= new DateTime()) {
                $this->json(['success' => false, 'message' => 'Choose a valid future date and time for the follow-up.'], 422);
                return;
            }

            $user = $this->currentUser();
            $userId = (int)($user['user_id'] ?? $user['id'] ?? 0);

            $notes = trim((string)($_POST['notes'] ?? ''));

            if ($notes === '') {
                $notes = 'Follow-up for missed appointment #' . $id;
            }

            $this->health->createAppointment([
                'mother_id' => (int)$appointment['mother_id'],
                'appointment_date' => $date->format('Y-m-d H:i:s'),
                'visit_type' => 'Follow-up',
                'status' => 'scheduled',
                'notes' => $notes
            ], $userId > 0 ? $userId : null);

            $this->json([
                'success' => true,
                'message' => 'Follow-up appointment created. The original missed appointment has been preserved.'
            ]);
        } catch (Throwable $e) {
            $this->json(['success' => false, 'message' => 'Unable to create the follow-up appointment.'], 500);
        }
    }

    private function requirePost(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->json(['success' => false, 'message' => 'POST request required.'], 405);
            exit;
        }
    }

   
private function checkAuth(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    if (!isset($_SESSION['user_id'])) {
        $this->redirect('/login');
    }

    if (($_SESSION['user_role'] ?? '') === 'administrator') {
        $this->redirect('/admin');
    }
}

private function currentUser(): array
{
    return [
        'user_id' => $_SESSION['user_id'] ?? null,
        'name' => $_SESSION['user_name'] ?? 'User',
        'role' => $_SESSION['user_role'] ?? ''
    ];
}

private function redirect(string $path): void
{
    $base = rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/\\');

    if ($base === '/' || $base === '.') {
        $base = '';
    }

    header('Location: ' . $base . $path);
    exit;
}

    private function json(array $data, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($data);
    }
    private function render(string $view, array $data = []): void
{
    extract($data, EXTR_SKIP);

    $viewPath = __DIR__ . '/../views/' . $view . '.php';

    if (!file_exists($viewPath)) {
        http_response_code(500);
        die('View not found: ' . $viewPath);
    }

    require $viewPath;
}
}