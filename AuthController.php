
<?php

require_once __DIR__ . '/../services/EmailService.php';

class AuthController
{
    private AuthModel $model;
    private EmailService $emailService;

    public function __construct()
    {
        $this->model = new AuthModel();
        $this->emailService = new EmailService();
    }

    public function login(): void
    {
        if (!empty($_SESSION['user_id']) && !empty($_SESSION['user_role'])) {
            $this->redirectByRole($_SESSION['user_role']);
            return;
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->attemptLogin();
            return;
        }

        $this->showLoginForm();
    }

    private function showLoginForm(array $errors = [], array $old = []): void
    {
        $flashSuccess = $_SESSION['flash_success'] ?? null;
        unset($_SESSION['flash_success']);

        $this->render('auth/login', [
            'errors' => $errors,
            'old' => $old,
            'flashSuccess' => $flashSuccess
        ]);
    }

    private function recordLoginActivity(
        ?int $userId,
        string $identifier,
        string $role,
        string $status,
        ?string $reason = null
    ): void {
        try {
            $this->model->recordLogin(
                $userId,
                $identifier,
                $role,
                $status,
                $reason
            );
        } catch (Throwable $e) {
            error_log(
                'GABAY login activity error: ' .
                $e->getMessage()
            );
        }
    }

    private function attemptLogin(): void
    {
        $workerId = trim((string) ($_POST['workerId'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];

        if ($workerId === '') {
            $errors['workerId'] = 'Please enter your Worker ID or official email.';
        }

        if ($password === '') {
            $errors['password'] = 'Please enter your password.';
        }

        if (!empty($errors)) {
            if ($workerId !== '') {
                $this->recordLoginActivity(
                    null,
                    $workerId,
                    'unknown',
                    'failed',
                    'missing_credentials'
                );
            }

            $this->showLoginForm($errors, [
                'workerId' => $workerId
            ]);

            return;
        }

        try {
            $user = $this->model->attemptLogin($workerId, $password);
        } catch (Throwable $e) {
            error_log(
                'GABAY authentication error: ' .
                $e->getMessage()
            );

            $errors['general'] = 'Unable to log in right now. Please try again later.';

            $this->showLoginForm($errors, [
                'workerId' => $workerId
            ]);

            return;
        }

        if ($user === null) {
            $errors['workerId'] = 'Invalid Worker ID/email or password.';

            $this->showLoginForm($errors, [
                'workerId' => $workerId
            ]);

            return;
        }

        $userId = (int) ($user['user_id'] ?? 0);
        $role = (string) ($user['role'] ?? 'unknown');
        $identifier = (string) (
            !empty($user['worker_id'])
                ? $user['worker_id']
                : $workerId
        );

        $status = (string) ($user['status'] ?? '');

        if ($status !== 'active') {
            $this->recordLoginActivity(
                $userId,
                $identifier,
                $role,
                'failed',
                'account_' . ($status !== '' ? $status : 'not_active')
            );

            if ($status === 'pending') {
                $errors['workerId'] = 'Your account is still pending administrator approval.';
            } elseif ($status === 'rejected') {
                $errors['workerId'] = 'Your account registration has been rejected. Please contact the administrator.';
            } elseif ($status === 'inactive') {
                $errors['workerId'] = 'Your account is currently inactive. Please contact the administrator.';
            } else {
                $errors['workerId'] = 'Your account is not active. Please contact the administrator.';
            }

            $this->showLoginForm($errors, [
                'workerId' => $workerId
            ]);

            return;
        }

        if (empty($user['email_verified'])) {
            $this->recordLoginActivity(
                $userId,
                $identifier,
                $role,
                'failed',
                'email_not_verified'
            );

            $errors['workerId'] = 'Please verify your email address before logging in. Check your inbox for the verification link.';

            $this->showLoginForm($errors, [
                'workerId' => $workerId
            ]);

            return;
        }

        $allowedRoles = [
            'administrator',
            'doctor',
            'nurse',
            'midwife',
            'bhw'
        ];

        if (!in_array($role, $allowedRoles, true)) {
            $this->recordLoginActivity(
                $userId,
                $identifier,
                $role,
                'failed',
                'invalid_role'
            );

            $errors['workerId'] = 'Your account does not have a valid system role. Please contact the administrator.';

            $this->showLoginForm($errors, [
                'workerId' => $workerId
            ]);

            return;
        }

        session_regenerate_id(true);

        $_SESSION['user_id'] = $userId;

        $_SESSION['user_name'] = trim(
            ($user['fname'] ?? '') . ' ' . ($user['lname'] ?? '')
        );

        $_SESSION['user_role'] = $role;

        if (isset($user['worker_id'])) {
            $_SESSION['worker_id'] = $user['worker_id'];
        }

        if (isset($user['email'])) {
            $_SESSION['user_email'] = $user['email'];
        }

        $this->recordLoginActivity(
            $userId,
            $identifier,
            $role,
            'success'
        );

        $this->redirectByRole($role);
    }

    private function redirectByRole(string $role): void
    {
        switch ($role) {
            case 'administrator':
                $this->redirect('/admin');
                break;

            case 'doctor':
                $this->redirect('/doctor');
                break;

            case 'nurse':
            case 'midwife':
            case 'bhw':
                $this->redirect('/dashboard');
                break;

            default:
                $_SESSION = [];
                session_destroy();
                $this->redirect('/login');
                break;
        }
    }

    public function register(): void
    {
        $errors = [];

        $old = [
            'fullName' => '',
            'email' => '',
            'area' => '',
            'role' => ''
        ];

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $data = [
                'fullName' => trim((string) ($_POST['fullName'] ?? '')),
                'email' => trim((string) ($_POST['email'] ?? '')),
                'area' => trim((string) ($_POST['area'] ?? '')),
                'role' => trim((string) ($_POST['role'] ?? '')),
                'password' => (string) ($_POST['password'] ?? ''),
                'confirmPassword' => (string) ($_POST['confirmPassword'] ?? ''),
                'agree' => isset($_POST['agree'])
            ];

            $old = [
                'fullName' => $data['fullName'],
                'email' => $data['email'],
                'area' => $data['area'],
                'role' => $data['role']
            ];

            [$valid, $errors] = $this->model->validateRegister($data);

            if ($valid && $this->model->emailExists($data['email'])) {
                $valid = false;
                $errors['email'] = 'An account with this email already exists.';
            }

            if ($valid) {
                try {
                    $result = $this->model->createUserWithVerification($data);
                    $verificationToken = $result['verification_token'];
                    $fullName = trim($data['fullName']);

                    $emailSent = $this->emailService->sendVerificationEmail(
                        $data['email'],
                        $fullName,
                        $verificationToken
                    );

                    if (!$emailSent) {
                        error_log('GABAY verification email could not be sent.');
                    }

                    $_SESSION['flash_success'] = $emailSent
                        ? 'Account created successfully. Please check your email to verify your account. Administrator approval is also required before you can log in.'
                        : 'Your account was created, but the verification email could not be sent. Please use the resend verification option.';

                    $this->redirect('/verify-pending');
                    return;
                } catch (Throwable $e) {
                    error_log(
                        'GABAY worker registration failed: ' .
                        $e->getMessage()
                    );

                    $errors['general'] = 'We could not complete your registration. Please check your information and try again.';
                }
            }
        }

        $this->render('auth/register', [
            'errors' => $errors,
            'old' => $old
        ]);
    }

    public function verifyEmail(): void
    {
        $token = (string) ($_GET['token'] ?? '');

        if ($token === '') {
            $this->render('auth/verify-error', [
                'message' => 'Invalid verification link. The token is missing.'
            ]);

            return;
        }

        $result = $this->model->verifyEmail($token);

        if ($result === null) {
            $this->render('auth/verify-error', [
                'message' => 'Invalid or expired verification link. Please request a new one.'
            ]);

            return;
        }

        if (isset($result['expired'])) {
            $this->render('auth/verify-error', [
                'message' => 'This verification link has expired. Please request a new verification email.'
            ]);

            return;
        }

        if (isset($result['already_verified'])) {
            $_SESSION['flash_success'] = 'Your email is already verified. You can now log in.';

            $this->redirect('/login');
            return;
        }

        $this->render('auth/verify-success', [
            'user' => $result
        ]);
    }

    public function verifyPending(): void
    {
        $this->render('auth/verify-pending');
    }

    public function resendVerification(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->redirect('/verify-pending');
            return;
        }

        $email = trim((string) ($_POST['email'] ?? ''));

        if ($email === '') {
            $this->render('auth/verify-pending', [
                'error' => 'Please enter your email address.'
            ]);

            return;
        }

        try {
            $pdo = $this->model->db();

            $stmt = $pdo->prepare(
                'SELECT user_id, fname, lname, email_verified
                 FROM users
                 WHERE email = :email
                 LIMIT 1'
            );

            $stmt->execute([
                ':email' => $email
            ]);

            $user = $stmt->fetch();

            if (!$user) {
                $_SESSION['flash_success'] = 'If this email is registered, a new verification link has been sent.';

                $this->redirect('/verify-pending');
                return;
            }

            if ($user['email_verified']) {
                $_SESSION['flash_success'] = 'This email is already verified. You can log in.';

                $this->redirect('/login');
                return;
            }

            $newToken = $this->model->resendVerificationToken(
                (int) $user['user_id']
            );

            if ($newToken) {
                $fullName = trim(
                    $user['fname'] . ' ' . ($user['lname'] ?? '')
                );

                $this->emailService->sendVerificationEmail(
                    $email,
                    $fullName,
                    $newToken
                );
            }

            $_SESSION['flash_success'] = 'If this email is registered, a new verification link has been sent.';

            $this->redirect('/verify-pending');
        } catch (Throwable $e) {
            error_log(
                'GABAY resend verification failed: ' .
                $e->getMessage()
            );

            $this->render('auth/verify-pending', [
                'error' => 'We could not process your request right now. Please try again later.'
            ]);
        }
    }

    public function logout(): void
    {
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

        header('Location: /login');
        exit;
    }

    private function render(string $view, array $data = []): void
    {
        extract($data);

        $viewPath = __DIR__ . '/../views/' . $view . '.php';

        if (!file_exists($viewPath)) {
            error_log('GABAY view not found: ' . $viewPath);
            http_response_code(500);
            echo 'The requested page could not be loaded.';
            return;
        }

        require $viewPath;
    }

    private function redirect(string $path): void
    {
        header('Location: ' . $path);
        exit;
    }
}
