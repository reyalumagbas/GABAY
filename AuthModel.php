
<?php

class AuthModel
{
    public function db(): PDO
    {
        require_once __DIR__ . '/../../config/pdo_v2.php';
        return getGabayV2PDO();
    }

    public function recordLogin(
        ?int $userId,
        string $identifier,
        string $role,
        string $status,
        ?string $reason = null
    ): void {
        try {
            require_once __DIR__ . '/LoginLogModel.php';

            $loginLogModel = new LoginLogModel();

            $loginLogModel->record(
                $userId,
                $identifier,
                $role,
                'website',
                $status,
                $reason
            );
        } catch (Throwable $e) {
            error_log(
                'GABAY website login logging error: ' .
                $e->getMessage()
            );
        }
    }

    public function validateRegister(array $data): array
    {
        $errors = [];

        $fullName = trim($data['fullName'] ?? '');
        $email = trim($data['email'] ?? '');
        $area = trim($data['area'] ?? '');
        $role = trim($data['role'] ?? '');
        $password = $data['password'] ?? '';
        $confirmPassword = $data['confirmPassword'] ?? '';

        if ($fullName === '') {
            $errors['fullName'] = 'Full name is required.';
        } else {
            try {
                $this->splitFullName($fullName);
            } catch (InvalidArgumentException $e) {
                $errors['fullName'] = $e->getMessage();
            }
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }

        if ($area === '' || $area === 'Select assigned area') {
            $errors['area'] = 'Select an assigned barangay or health center.';
        }

        $allowedRoles = [
            'doctor',
            'nurse',
            'midwife',
            'bhw'
        ];

        if (!in_array($role, $allowedRoles, true)) {
            $errors['role'] = 'Select a valid healthcare worker role.';
        }

        if (strlen($password) < 8) {
            $errors['password'] = 'Password must be at least 8 characters.';
        }

        if ($confirmPassword !== $password) {
            $errors['confirmPassword'] = 'Passwords do not match.';
        }

        if (empty($data['agree'])) {
            $errors['agree'] = 'You must agree to the Terms of Service and Privacy Policy.';
        }

        return [empty($errors), $errors];
    }

    public function validateLogin(array $data): array
    {
        $errors = [];

        if (trim($data['workerId'] ?? '') === '') {
            $errors['workerId'] = 'Enter your Worker ID or official email.';
        }

        if (($data['password'] ?? '') === '') {
            $errors['password'] = 'Password is required.';
        }

        return [empty($errors), $errors];
    }

    public function attemptLogin(string $workerId, string $password): ?array
    {
        $pdo = $this->db();

        $identifier = trim($workerId);

        $stmt = $pdo->prepare(
            'SELECT *
             FROM users
             WHERE email = :email OR worker_id = :worker_id
             LIMIT 1'
        );

        $stmt->execute([
            ':email' => $identifier,
            ':worker_id' => $identifier
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $this->recordLogin(
                $user ? (int) $user['user_id'] : null,
                $identifier,
                $user['role'] ?? 'unknown',
                'failed',
                'invalid_credentials'
            );

            return null;
        }

        if ($user['status'] !== 'active') {
            return $user;
        }

        $update = $pdo->prepare(
            'UPDATE users
             SET last_login = NOW()
             WHERE user_id = :user_id'
        );

        $update->execute([
            ':user_id' => $user['user_id']
        ]);

        return $user;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db()->prepare(
            'SELECT 1
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $stmt->execute([
            ':email' => trim($email)
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function createUserWithVerification(array $data): array
    {
        [$valid, $errors] = $this->validateRegister($data);

        if (!$valid) {
            throw new InvalidArgumentException(
                'Invalid registration information: ' .
                implode(' ', array_values($errors))
            );
        }

        $pdo = $this->db();

        $fullName = trim($data['fullName']);
        [$fname, $lname] = $this->splitFullName($fullName);

        $role = trim($data['role']);
        $email = trim($data['email']);
        $area = trim($data['area']);

        $pdo->beginTransaction();

        try {
            $hash = password_hash(
                $data['password'],
                PASSWORD_DEFAULT
            );

            $workerId = $this->generateWorkerId($pdo);
            $verificationToken = bin2hex(random_bytes(32));

            $tokenExpires = date(
                'Y-m-d H:i:s',
                strtotime('+24 hours')
            );

            $stmt = $pdo->prepare(
                'INSERT INTO users
                (
                    worker_id,
                    fname,
                    lname,
                    email,
                    area,
                    password_hash,
                    role,
                    status,
                    terms_agreed,
                    email_verified,
                    verification_token,
                    verification_token_expires,
                    created_at,
                    updated_at
                )
                VALUES
                (
                    :worker_id,
                    :fname,
                    :lname,
                    :email,
                    :area,
                    :password_hash,
                    :role,
                    :status,
                    :terms_agreed,
                    :email_verified,
                    :verification_token,
                    :verification_token_expires,
                    NOW(),
                    NOW()
                )'
            );

            $stmt->execute([
                ':worker_id' => $workerId,
                ':fname' => $fname,
                ':lname' => $lname,
                ':email' => $email,
                ':area' => $area,
                ':password_hash' => $hash,
                ':role' => $role,
                ':status' => 'pending',
                ':terms_agreed' => 1,
                ':email_verified' => 0,
                ':verification_token' => $verificationToken,
                ':verification_token_expires' => $tokenExpires
            ]);

            $userId = (int) $pdo->lastInsertId();

            $pdo->commit();

            return [
                'user_id' => $userId,
                'verification_token' => $verificationToken,
                'worker_id' => $workerId
            ];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'GABAY registration database error: ' .
                $e->getMessage()
            );

            throw $e;
        }
    }

    public function verifyEmail(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/i', $token)) {
            return null;
        }

        $pdo = $this->db();

        $stmt = $pdo->prepare(
            'SELECT *
             FROM users
             WHERE verification_token = :token
             LIMIT 1'
        );

        $stmt->execute([
            ':token' => $token
        ]);

        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return null;
        }

        if (!empty($user['email_verified'])) {
            return [
                'already_verified' => true
            ];
        }

        if (
            empty($user['verification_token_expires']) ||
            new DateTime($user['verification_token_expires']) < new DateTime()
        ) {
            return [
                'expired' => true
            ];
        }

        $update = $pdo->prepare(
            'UPDATE users
             SET email_verified = 1,
                 verification_token = NULL,
                 verification_token_expires = NULL,
                 updated_at = NOW()
             WHERE user_id = :user_id
             AND email_verified = 0'
        );

        $update->execute([
            ':user_id' => $user['user_id']
        ]);

        return $user;
    }

    public function isEmailVerified(int $userId): bool
    {
        $stmt = $this->db()->prepare(
            'SELECT email_verified
             FROM users
             WHERE user_id = :user_id
             LIMIT 1'
        );

        $stmt->execute([
            ':user_id' => $userId
        ]);

        return (bool) $stmt->fetchColumn();
    }

    public function resendVerificationToken(int $userId): ?string
    {
        $pdo = $this->db();

        $newToken = bin2hex(random_bytes(32));

        $tokenExpires = date(
            'Y-m-d H:i:s',
            strtotime('+24 hours')
        );

        $stmt = $pdo->prepare(
            'UPDATE users
             SET verification_token = :token,
                 verification_token_expires = :expires,
                 updated_at = NOW()
             WHERE user_id = :user_id
             AND email_verified = 0'
        );

        $stmt->execute([
            ':token' => $newToken,
            ':expires' => $tokenExpires,
            ':user_id' => $userId
        ]);

        return $stmt->rowCount() > 0 ? $newToken : null;
    }

    public function createUser(array $data): int
    {
        $pdo = $this->db();

        $fullName = trim($data['fullName']);
        [$fname, $lname] = $this->splitFullName($fullName);

        $allowedRoles = [
            'doctor',
            'nurse',
            'midwife',
            'bhw'
        ];

        $role = trim($data['role'] ?? '');

        if (!in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException(
                'Invalid healthcare worker role.'
            );
        }

        if (
            !filter_var(trim($data['email'] ?? ''), FILTER_VALIDATE_EMAIL) ||
            trim($data['area'] ?? '') === '' ||
            strlen($data['password'] ?? '') < 8 ||
            empty($data['agree'])
        ) {
            throw new InvalidArgumentException(
                'Invalid user registration information.'
            );
        }

        $status = $data['status'] ?? 'pending';

        if (!in_array(
            $status,
            ['pending', 'active', 'inactive', 'rejected'],
            true
        )) {
            throw new InvalidArgumentException(
                'Invalid account status.'
            );
        }

        $pdo->beginTransaction();

        try {
            $hash = password_hash(
                $data['password'],
                PASSWORD_DEFAULT
            );

            $workerId = $this->generateWorkerId($pdo);

            $stmt = $pdo->prepare(
                'INSERT INTO users
                (
                    worker_id,
                    fname,
                    lname,
                    email,
                    area,
                    password_hash,
                    role,
                    status,
                    terms_agreed,
                    email_verified,
                    created_at,
                    updated_at
                )
                VALUES
                (
                    :worker_id,
                    :fname,
                    :lname,
                    :email,
                    :area,
                    :password_hash,
                    :role,
                    :status,
                    :terms_agreed,
                    :email_verified,
                    NOW(),
                    NOW()
                )'
            );

            $stmt->execute([
                ':worker_id' => $workerId,
                ':fname' => $fname,
                ':lname' => $lname,
                ':email' => trim($data['email']),
                ':area' => $data['area'],
                ':password_hash' => $hash,
                ':role' => $role,
                ':status' => $status,
                ':terms_agreed' => 1,
                ':email_verified' => 1
            ]);

            $userId = (int) $pdo->lastInsertId();

            $pdo->commit();

            return $userId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            error_log(
                'GABAY user creation failed: ' .
                $e->getMessage()
            );

            throw $e;
        }
    }

    private function splitFullName(string $fullName): array
    {
        $fullName = trim($fullName);

        if (strpos($fullName, ',') !== false) {
            [$lname, $fname] = array_map(
                'trim',
                explode(',', $fullName, 2)
            );
        } else {
            $parts = preg_split('/\s+/', $fullName);
            $fname = array_shift($parts) ?? '';
            $lname = implode(' ', $parts);
        }

        if ($fname === '' || $lname === '') {
            throw new InvalidArgumentException(
                'Enter both a first name and a last name.'
            );
        }

        return [$fname, $lname];
    }

    private function generateWorkerId(PDO $pdo): string
    {
        do {
            $workerId = 'HW' . strtoupper(bin2hex(random_bytes(5)));

            $stmt = $pdo->prepare(
                'SELECT 1
                 FROM users
                 WHERE worker_id = :worker_id
                 LIMIT 1'
            );

            $stmt->execute([
                ':worker_id' => $workerId
            ]);

            $exists = (bool) $stmt->fetchColumn();
        } while ($exists);

        return $workerId;
    }
}
