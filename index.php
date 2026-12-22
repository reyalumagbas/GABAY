
<?php

session_start();

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/config/database.php';

require_once __DIR__ . '/app/models/AuthModel.php';
require_once __DIR__ . '/app/models/DashboardModel.php';
require_once __DIR__ . '/app/models/AdminModel.php';
require_once __DIR__ . '/app/models/HealthModel.php';
require_once __DIR__ . '/app/models/DoctorModel.php';
require_once __DIR__ . '/app/models/LoginLogModel.php';

require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/DashboardController.php';
require_once __DIR__ . '/app/controllers/AdminController.php';
require_once __DIR__ . '/app/controllers/AppointmentController.php';
require_once __DIR__ . '/app/controllers/DoctorController.php';

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($requestUri, PHP_URL_PATH);

$basePath = rtrim(
    dirname($_SERVER['SCRIPT_NAME'] ?? ''),
    '/\\'
);

if ($basePath === '/' || $basePath === '.') {
    $basePath = '';
}

if (
    $basePath !== '' &&
    stripos($path, $basePath) === 0
) {
    $path = substr($path, strlen($basePath));
}

$path = trim($path, '/');
$path = $path === '' ? '/' : '/' . $path;

switch ($path) {
    case '/':
    case '/login':
        (new AuthController())->login();
        break;

    case '/download':
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        require __DIR__ . '/app/views/users/download.php';
        break;

    case '/register':
        (new AuthController())->register();
        break;

    case '/verify-pending':
        (new AuthController())->verifyPending();
        break;

    case '/verify-email':
        (new AuthController())->verifyEmail();
        break;

    case '/resend-verification':
        (new AuthController())->resendVerification();
        break;

    case '/dashboard':
        (new DashboardController())->index();
        break;

    case '/patients':
        (new DashboardController())->patients();
        break;

    case '/patient':
        (new DashboardController())->patientProfile();
        break;

    case '/patient/edit':
        (new DashboardController())->editPatient();
        break;

    case '/patient/medical-record/upload':
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        (new DashboardController())->uploadMedicalDocument();
        break;

    case '/patient/medical-record/file':
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        (new DashboardController())->viewMedicalDocument();
        break;

    case '/registration':
        (new DashboardController())->registration();
        break;

    case '/consultations':
        (new DashboardController())->consultations();
        break;

    case '/mcptracker':
    case '/mcp-tracker':
        try {
            (new DashboardController())->mcpTracker();
        } catch (Throwable $e) {
            error_log(
                'GABAY MCP Tracker Error: ' .
                $e->getMessage() .
                ' in ' .
                $e->getFile() .
                ' on line ' .
                $e->getLine()
            );

            http_response_code(500);
            echo 'An error occurred while loading the MCP Tracker.';
        }
        break;

    case '/mcp-tracker/save':
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        try {
            (new DashboardController())->saveMcpService();
        } catch (Throwable $e) {
            error_log(
                'GABAY MCP Save Error: ' .
                $e->getMessage() .
                ' in ' .
                $e->getFile() .
                ' on line ' .
                $e->getLine()
            );

            http_response_code(500);
            echo 'An error occurred while saving the MCP service.';
        }
        break;

    case '/mcp-tracker/immunization/save':
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        try {
            (new DashboardController())->saveNewbornImmunization();
        } catch (Throwable $e) {
            error_log(
                'GABAY Immunization Save Error: ' .
                $e->getMessage() .
                ' in ' .
                $e->getFile() .
                ' on line ' .
                $e->getLine()
            );

            http_response_code(500);
            echo 'An error occurred while saving the newborn immunization.';
        }
        break;

    case '/appointment':
    case '/appointments':
        (new AppointmentController())->index();
        break;

    case '/appointment/details':
        (new AppointmentController())->details();
        break;

    case '/appointment/reschedule':
        (new AppointmentController())->reschedule();
        break;

    case '/appointment/complete':
        (new AppointmentController())->complete();
        break;

    case '/appointment/missed':
        (new AppointmentController())->missed();
        break;

    case '/appointment/follow-up':
        (new AppointmentController())->followUp();
        break;

    case '/report':
    case '/reports':
        (new DashboardController())->reports();
        break;

    case '/newborns':
        (new DashboardController())->newborns();
        break;

    case '/baby-immunizations':
        try {
            (new DashboardController())->babyImmunizations();
        } catch (Throwable $e) {
            error_log(
                'GABAY Baby Immunizations Error: ' .
                $e->getMessage() .
                ' in ' .
                $e->getFile() .
                ' on line ' .
                $e->getLine()
            );

            http_response_code(500);
            echo 'An error occurred while loading baby immunization records.';
        }
        break;

    case '/newborn/edit':
        (new DashboardController())->editNewborn();
        break;

    case '/admin':
        (new AdminController())->dashboard();
        break;

    case '/admin/login-logs':
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        (new AdminController())->loginLogs();
        break;

    case '/admin/approve':
        (new AdminController())->approve();
        break;

    case '/admin/reject':
        (new AdminController())->reject();
        break;

    case '/admin/reinstate':
        (new AdminController())->reinstate();
        break;

    case '/admin/update-role':
        (new AdminController())->updateRole();
        break;

    case '/admin/update-area':
        (new AdminController())->updateArea();
        break;

    case '/admin/update-status':
        (new AdminController())->updateStatus();
        break;

    case '/admin/profile-photo':
        (new AdminController())->uploadProfilePhoto();
        break;

    case '/doctor':
        (new DoctorController())->dashboard();
        break;

    case '/doctor/patients':
        (new DoctorController())->patients();
        break;

    case '/doctor/patient':
        (new DoctorController())->patient();
        break;

    case '/doctor/patient/assessment/save':
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            header('Allow: POST');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        (new DoctorController())->saveClinicalAssessment();
        break;

    case '/doctor/patient/medical-record/file':
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        (new DoctorController())->viewPatientMedicalDocument();
        break;

    case '/doctor/consultations':
        (new DoctorController())->consultations();
        break;

    case '/doctor/appointments':
        (new DoctorController())->appointments();
        break;

    case '/doctor/reports':
        (new DoctorController())->reports();
        break;

    case '/doctor/mcp':
        (new DoctorController())->mcpTracker();
        break;

    case '/doctor/mcp/record':
        (new DoctorController())->mcpRecord();
        break;

    case '/doctor/newborns':
        (new DoctorController())->newborns();
        break;

    case '/logout':
        (new AuthController())->logout();
        break;

    default:
        http_response_code(404);

        echo '<h1>404 - Page Not Found</h1>';
        echo '<p>The requested page does not exist.</p>';
        echo '<p>Requested path: ' .
            htmlspecialchars($path, ENT_QUOTES, 'UTF-8') .
            '</p>';
        break;
}
