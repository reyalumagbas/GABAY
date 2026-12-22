
<?php

class LoginLogModel
{
    private PDO $pdo;

    public function __construct()
    {
        require_once __DIR__ . '/../../config/pdo_v2.php';
        $this->pdo = getGabayV2PDO();
    }

    public function record(
        ?int $userId,
        string $identifier,
        string $role,
        string $platform,
        string $status,
        ?string $reason = null
    ): void {
        try {
            $stmt = $this->pdo->prepare(
                'INSERT INTO login_logs (
                    user_id,
                    user_identifier,
                    user_role,
                    platform,
                    login_status,
                    ip_address,
                    user_agent,
                    failure_reason
                ) VALUES (
                    :user_id,
                    :identifier,
                    :role,
                    :platform,
                    :status,
                    :ip,
                    :agent,
                    :reason
                )'
            );

            $stmt->execute([
                ':user_id' => $userId,
                ':identifier' => substr($identifier, 0, 255),
                ':role' => substr($role, 0, 50),
                ':platform' => substr($platform, 0, 30),
                ':status' => $status,
                ':ip' => substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45),
                ':agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
                ':reason' => $reason
            ]);
        } catch (Throwable $e) {
            error_log('GABAY login log error: ' . $e->getMessage());
        }
    }

    public function getLogs(
        string $status = '',
        string $role = '',
        string $search = ''
    ): array {
        $where = [];
        $params = [];

        if (in_array($status, ['success', 'failed'], true)) {
            $where[] = 'login_status = :status';
            $params[':status'] = $status;
        }

        if (in_array($role, [
            'administrator',
            'doctor',
            'nurse',
            'midwife',
            'bhw',
            'mother'
        ], true)) {
            $where[] = 'user_role = :role';
            $params[':role'] = $role;
        }

        if ($search !== '') {
            $where[] = 'user_identifier LIKE :search';
            $params[':search'] = '%' . substr($search, 0, 100) . '%';
        }

        $sql = 'SELECT * FROM login_logs';

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= ' ORDER BY log_id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getStatistics(): array
    {
        $stmt = $this->pdo->query(
            "SELECT
                COUNT(*) AS total,
                SUM(DATE(created_at) = CURDATE()) AS today,
                SUM(login_status = 'success') AS successful,
                SUM(login_status = 'failed') AS failed
             FROM login_logs"
        );

        return $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total' => 0,
            'today' => 0,
            'successful' => 0,
            'failed' => 0
        ];
    }
}
