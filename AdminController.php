
<?php

class AdminController
{
    private AdminModel $model;

    public function __construct()
    {
        $this->model = new AdminModel();
    }

    public function dashboard(): void
    {
        $this->checkAdmin();

        $userId = (int) $_SESSION['user_id'];

        $this->render('admin/dashboard', [
            'totalUsers' => $this->model->getTotalUsers(),
            'pendingUsers' => $this->model->getPendingUsers(),
            'activeUsers' => $this->model->getActiveUsers(),
            'rejectedUsers' => $this->model->getRejectedUsers(),
            'totalMothers' => $this->model->getTotalMothers(),
            'totalNewborns' => $this->model->getTotalNewborns(),
            'totalConsultations' => $this->model->getTotalConsultations(),
            'totalAppointments' => $this->model->getTotalAppointments(),
            'todayAppointments' => $this->model->getTodayAppointments(),
            'upcomingAppointments' => $this->model->getUpcomingAppointments(),
            'mcpComplianceRate' => $this->model->getMcpComplianceRate(),
            'mcpSummary' => $this->model->getMcpSummary(),
            'pendingAccounts' => $this->model->getPendingAccounts(),
            'rejectedAccounts' => $this->model->getRejectedAccounts(),
            'recentUsers' => $this->model->getRecentUsers(10),
            'healthcareWorkers' => $this->model->getHealthcareWorkers(),
            'workerRoleBreakdown' => $this->model->getWorkerRoleBreakdown(),
            'recentMothers' => $this->model->getRecentMothers(10),
            'recentNewborns' => $this->model->getRecentNewborns(10),
            'recentConsultations' => $this->model->getRecentConsultations(10),
            'recentAppointments' => $this->model->getRecentAppointments(10),
            'todayAppointmentList' => $this->model->getTodayAppointmentList(10),
            'barangayPatientStats' => $this->model->getBarangayPatientStats(10),
            'recentAuditLogs' => $this->model->getRecentAuditLogs(15),
            'profilePhoto' => $this->model->getProfilePhoto($userId)
        ]);
    }

    public function loginLogs(): void
    {
        $this->checkAdmin();

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            header('Allow: GET');
            http_response_code(405);
            exit('Method Not Allowed');
        }

        $status = trim((string) ($_GET['status'] ?? ''));
        $role = trim((string) ($_GET['role'] ?? ''));
        $search = trim((string) ($_GET['search'] ?? ''));

        if (!in_array($status, ['', 'success', 'failed'], true)) {
            $status = '';
        }

        if (!in_array($role, [
            '',
            'administrator',
            'doctor',
            'nurse',
            'midwife',
            'bhw',
            'mother'
        ], true)) {
            $role = '';
        }

        $search = substr($search, 0, 100);

        $logs = [];

        $statistics = [
            'total' => 0,
            'today' => 0,
            'successful' => 0,
            'failed' => 0
        ];

        $error = '';

        try {
            require_once __DIR__ . '/../models/LoginLogModel.php';

            $loginLogModel = new LoginLogModel();

            $logs = $loginLogModel->getLogs(
                $status,
                $role,
                $search
            );

            $statistics = $loginLogModel->getStatistics();
        } catch (Throwable $e) {
            error_log(
                'GABAY Login Logs Error: ' .
                $e->getMessage() .
                ' in ' .
                $e->getFile() .
                ' on line ' .
                $e->getLine()
            );

            $error =
                'Unable to load login activity. Please check the server error log.';
        }

        $this->render('admin/login-logs', [
            'logs' => $logs,
            'statistics' => $statistics,
            'statusFilter' => $status,
            'roleFilter' => $role,
            'searchFilter' => $search,
            'error' => $error
        ]);
    }

    public function uploadProfilePhoto(): void
    {
        $this->checkAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin');
        }

        if (
            !isset($_FILES['profile_photo']) ||
            !is_array($_FILES['profile_photo'])
        ) {
            $_SESSION['admin_error'] = 'Please select a profile photo.';
            $this->redirect('/admin');
        }

        $file = $_FILES['profile_photo'];

        if (!isset($file['error']) || is_array($file['error'])) {
            $_SESSION['admin_error'] = 'The uploaded file is invalid.';
            $this->redirect('/admin');
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            error_log(
                'GABAY profile upload error code: ' .
                (int) $file['error']
            );

            $_SESSION['admin_error'] = match ((int) $file['error']) {
                UPLOAD_ERR_INI_SIZE =>
                    'Upload failed: the file exceeds the server upload_max_filesize limit.',
                UPLOAD_ERR_FORM_SIZE =>
                    'Upload failed: the file exceeds the form upload limit.',
                UPLOAD_ERR_PARTIAL =>
                    'Upload failed: the file was only partially uploaded.',
                UPLOAD_ERR_NO_FILE =>
                    'Upload failed: no file was received.',
                UPLOAD_ERR_NO_TMP_DIR =>
                    'Upload failed: the server temporary folder is missing.',
                UPLOAD_ERR_CANT_WRITE =>
                    'Upload failed: the server could not write the file.',
                UPLOAD_ERR_EXTENSION =>
                    'Upload failed: a PHP extension stopped the upload.',
                default =>
                    'Upload failed with error code ' . (int) $file['error'] . '.'
            };

            $this->redirect('/admin');
        }

        if (
            !isset($file['size'], $file['tmp_name']) ||
            !is_numeric($file['size']) ||
            (int) $file['size'] <= 0 ||
            (int) $file['size'] > 5 * 1024 * 1024
        ) {
            $_SESSION['admin_error'] =
                'Please choose an image no larger than 5 MB.';

            $this->redirect('/admin');
        }

        if (!is_uploaded_file($file['tmp_name'])) {
            $_SESSION['admin_error'] = 'The uploaded file is invalid.';
            $this->redirect('/admin');
        }

        $imageInfo = @getimagesize($file['tmp_name']);

        if ($imageInfo === false) {
            $_SESSION['admin_error'] = 'Please upload a valid image.';
            $this->redirect('/admin');
        }

        if (!class_exists('finfo')) {
            error_log(
                'GABAY profile photo upload requires the PHP fileinfo extension.'
            );

            $_SESSION['admin_error'] =
                'Image validation is unavailable. Please contact the administrator.';

            $this->redirect('/admin');
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mimeType = $finfo->file($file['tmp_name']);

        $allowedTypes = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp'
        ];

        if (
            !isset($allowedTypes[$mimeType]) ||
            !isset($imageInfo['mime']) ||
            $imageInfo['mime'] !== $mimeType
        ) {
            $_SESSION['admin_error'] =
                'Only valid JPG, PNG, and WebP images are allowed.';

            $this->redirect('/admin');
        }

        $uploadDirectory =
            dirname(__DIR__, 2) .
            '/public/uploads/admin-profiles';

        if (
            !is_dir($uploadDirectory) &&
            !mkdir($uploadDirectory, 0755, true) &&
            !is_dir($uploadDirectory)
        ) {
            $_SESSION['admin_error'] =
                'The upload folder could not be created.';

            $this->redirect('/admin');
        }

        $fileName =
            bin2hex(random_bytes(16)) .
            '.' .
            $allowedTypes[$mimeType];

        $destination =
            $uploadDirectory .
            '/' .
            $fileName;

        $relativePath =
            '/public/uploads/admin-profiles/' .
            $fileName;

        $userId = (int) $_SESSION['user_id'];
        $newFileSaved = false;

        try {
            $oldPhoto =
                $this->model->getProfilePhoto($userId);

            if (
                !move_uploaded_file(
                    $file['tmp_name'],
                    $destination
                )
            ) {
                $_SESSION['admin_error'] =
                    'Unable to save the uploaded image.';

                $this->redirect('/admin');
            }

            $newFileSaved = true;

            if (
                !$this->model->updateProfilePhoto(
                    $userId,
                    $relativePath
                )
            ) {
                if (is_file($destination)) {
                    unlink($destination);
                }

                $_SESSION['admin_error'] =
                    'Unable to update your profile photo.';

                $this->redirect('/admin');
            }

            $newFileSaved = false;

            if (
                is_string($oldPhoto) &&
                str_starts_with(
                    $oldPhoto,
                    '/public/uploads/admin-profiles/'
                )
            ) {
                $oldFile =
                    dirname(__DIR__, 2) .
                    $oldPhoto;

                $resolvedOldFile =
                    realpath($oldFile);

                $resolvedUploadDirectory =
                    realpath($uploadDirectory);

                if (
                    $resolvedOldFile !== false &&
                    $resolvedUploadDirectory !== false &&
                    str_starts_with(
                        $resolvedOldFile,
                        $resolvedUploadDirectory .
                        DIRECTORY_SEPARATOR
                    ) &&
                    is_file($resolvedOldFile)
                ) {
                    unlink($resolvedOldFile);
                }
            }

            $_SESSION['admin_success'] =
                'Profile photo updated successfully.';
        } catch (Throwable $e) {
            if (
                $newFileSaved &&
                is_file($destination)
            ) {
                unlink($destination);
            }

            error_log(
                'GABAY profile photo upload failed: ' .
                $e->getMessage()
            );

            $_SESSION['admin_error'] =
                'An error occurred while updating your profile photo.';
        }

        $this->redirect('/admin');
    }

    public function approve(): void
    {
        $this->checkAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin#pending');
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $role = trim((string) ($_POST['role'] ?? ''));

        $allowedRoles = [
            'doctor',
            'nurse',
            'midwife',
            'bhw'
        ];

        if ($userId <= 0) {
            $_SESSION['admin_error'] =
                'Invalid user account.';

            $this->redirect('/admin#pending');
        }

        if (!in_array($role, $allowedRoles, true)) {
            $_SESSION['admin_error'] =
                'Please select a valid role.';

            $this->redirect('/admin#pending');
        }

        if ($this->model->approveUser($userId, $role)) {
            $_SESSION['admin_success'] =
                'Account approved successfully.';
        } else {
            $_SESSION['admin_error'] =
                'Unable to approve this account.';
        }

        $this->redirect('/admin#pending');
    }

    public function reject(): void
    {
        $this->checkAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin#pending');
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $reason =
            trim((string) ($_POST['rejection_reason'] ?? ''));

        if ($userId <= 0) {
            $_SESSION['admin_error'] =
                'Invalid user account.';

            $this->redirect('/admin#pending');
        }

        if ($reason === '') {
            $reason =
                'Registration rejected by administrator.';
        }

        if (strlen($reason) > 500) {
            $_SESSION['admin_error'] =
                'Rejection reason must not exceed 500 characters.';

            $this->redirect('/admin#pending');
        }

        if (
            $this->model->rejectUser(
                $userId,
                $reason,
                (int) $_SESSION['user_id']
            )
        ) {
            $_SESSION['admin_success'] =
                'Account rejected successfully.';
        } else {
            $_SESSION['admin_error'] =
                'Unable to reject this account.';
        }

        $this->redirect('/admin#pending');
    }

    public function reinstate(): void
    {
        $this->checkAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin#rejected');
        }

        $userId = (int) ($_POST['user_id'] ?? 0);

        if ($userId <= 0) {
            $_SESSION['admin_error'] =
                'Invalid user account.';

            $this->redirect('/admin#rejected');
        }

        if ($this->model->reinstateUser($userId)) {
            $_SESSION['admin_success'] =
                'Account reinstated successfully. The account is pending approval again.';
        } else {
            $_SESSION['admin_error'] =
                'Unable to reinstate this account.';
        }

        $this->redirect('/admin#rejected');
    }

    public function updateRole(): void
    {
        $this->checkAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin#workers');
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $role = trim((string) ($_POST['role'] ?? ''));

        $allowedRoles = [
            'doctor',
            'nurse',
            'midwife',
            'bhw'
        ];

        if (
            $userId <= 0 ||
            !in_array($role, $allowedRoles, true)
        ) {
            $_SESSION['admin_error'] =
                'Please select a valid healthcare worker and role.';

            $this->redirect('/admin#workers');
        }

        if (
            $this->model->updateWorkerRole(
                $userId,
                $role,
                (int) $_SESSION['user_id']
            )
        ) {
            $_SESSION['admin_success'] =
                'Healthcare worker role updated successfully.';
        } else {
            $_SESSION['admin_error'] =
                'Unable to update the healthcare worker role.';
        }

        $this->redirect('/admin#workers');
    }

    public function updateArea(): void
    {
        $this->checkAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin#workers');
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $area = trim((string) ($_POST['area'] ?? ''));

        if ($userId <= 0 || $area === '') {
            $_SESSION['admin_error'] =
                'Please provide a valid healthcare worker and assigned area.';

            $this->redirect('/admin#workers');
        }

        if (mb_strlen($area) > 150) {
            $_SESSION['admin_error'] =
                'Assigned area must not exceed 150 characters.';

            $this->redirect('/admin#workers');
        }

        if (
            $this->model->updateWorkerArea(
                $userId,
                $area,
                (int) $_SESSION['user_id']
            )
        ) {
            $_SESSION['admin_success'] =
                'Healthcare worker assigned area updated successfully.';
        } else {
            $_SESSION['admin_error'] =
                'Unable to update the healthcare worker assigned area.';
        }

        $this->redirect('/admin#workers');
    }

    public function updateStatus(): void
    {
        $this->checkAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('/admin#workers');
        }

        $userId = (int) ($_POST['user_id'] ?? 0);
        $status =
            trim((string) ($_POST['status'] ?? ''));

        if (
            $userId <= 0 ||
            !in_array(
                $status,
                ['active', 'inactive'],
                true
            )
        ) {
            $_SESSION['admin_error'] =
                'Please select a valid account status.';

            $this->redirect('/admin#workers');
        }

        if (
            $this->model->updateWorkerStatus(
                $userId,
                $status,
                (int) $_SESSION['user_id']
            )
        ) {
            $_SESSION['admin_success'] =
                $status === 'active'
                    ? 'Healthcare worker account activated successfully.'
                    : 'Healthcare worker account deactivated successfully.';
        } else {
            $_SESSION['admin_error'] =
                'Unable to update the healthcare worker account status.';
        }

        $this->redirect('/admin#workers');
    }

    private function checkAdmin(): void
    {
        if (
            !isset($_SESSION['user_id']) ||
            !isset($_SESSION['user_role']) ||
            $_SESSION['user_role'] !== 'administrator'
        ) {
            $this->redirect('/login');
        }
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
