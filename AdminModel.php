<?php

class AdminModel
{
    private function db(): PDO
    {
        require_once __DIR__ . '/../../config/pdo_v2.php';

        return getGabayV2PDO();
    }

    public function getTotalUsers(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM users
             WHERE role <> 'administrator'"
        )->fetchColumn();
    }

    public function getPendingUsers(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM users
             WHERE status = 'pending'
               AND role <> 'administrator'"
        )->fetchColumn();
    }

    public function getActiveUsers(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM users
             WHERE status = 'active'
               AND role <> 'administrator'"
        )->fetchColumn();
    }

    public function getRejectedUsers(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM users
             WHERE status = 'rejected'
               AND role <> 'administrator'"
        )->fetchColumn();
    }

    public function getTotalMothers(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM mothers"
        )->fetchColumn();
    }

    public function getTotalNewborns(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM newborns"
        )->fetchColumn();
    }

    public function getTotalConsultations(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM postnatal_visits"
        )->fetchColumn();
    }

    public function getTotalAppointments(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM appointments"
        )->fetchColumn();
    }

    public function getTodayAppointments(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM appointments
             WHERE appointment_date = CURDATE()"
        )->fetchColumn();
    }

    public function getUpcomingAppointments(): int
    {
        return (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM appointments
             WHERE appointment_date >= CURDATE()
               AND status IN ('scheduled', 'confirmed')"
        )->fetchColumn();
    }

    public function getMcpComplianceRate(): float
    {
        $totalMothers = $this->getTotalMothers();

        if ($totalMothers <= 0) {
            return 0.0;
        }

        $compliant = (int) $this->db()->query(
            "SELECT COUNT(*)
             FROM mothers m
             WHERE (
                SELECT COUNT(*)
                FROM postnatal_visits pv
                WHERE pv.mother_id = m.mother_id
             ) >= 2"
        )->fetchColumn();

        return round(($compliant / $totalMothers) * 100, 1);
    }

    public function getMcpSummary(): array
    {
        $pdo = $this->db();

        $total = (int) $pdo->query(
            "SELECT COUNT(*)
             FROM mothers"
        )->fetchColumn();

        $compliant = (int) $pdo->query(
            "SELECT COUNT(*)
             FROM mothers m
             WHERE (
                SELECT COUNT(*)
                FROM postnatal_visits pv
                WHERE pv.mother_id = m.mother_id
             ) >= 2"
        )->fetchColumn();

        $pending = max(0, $total - $compliant);

        return [
            'total' => $total,
            'compliant' => $compliant,
            'pending' => $pending,
            'rate' => $total > 0
                ? round(($compliant / $total) * 100, 1)
                : 0
        ];
    }

    public function getPendingAccounts(): array
    {
        $stmt = $this->db()->query(
            "SELECT
                user_id,
                worker_id,
                fname,
                lname,
                email,
                area,
                role,
                status,
                email_verified,
                created_at
             FROM users
             WHERE status = 'pending'
               AND role <> 'administrator'
             ORDER BY created_at DESC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRejectedAccounts(): array
    {
        $stmt = $this->db()->query(
            "SELECT
                u.user_id,
                u.worker_id,
                u.fname,
                u.lname,
                u.email,
                u.area,
                u.role,
                u.status,
                u.email_verified,
                u.rejection_reason,
                u.rejected_at,
                u.rejected_by,
                u.created_at,
                a.fname AS rejected_by_fname,
                a.lname AS rejected_by_lname
             FROM users u
             LEFT JOIN users a
                ON a.user_id = u.rejected_by
             WHERE u.status = 'rejected'
               AND u.role <> 'administrator'
             ORDER BY u.rejected_at DESC, u.created_at DESC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentUsers(int $limit = 10): array
    {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->prepare(
            "SELECT
                user_id,
                worker_id,
                fname,
                lname,
                email,
                area,
                role,
                status,
                email_verified,
                created_at
             FROM users
             WHERE role <> 'administrator'
             ORDER BY created_at DESC
             LIMIT :limit"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getHealthcareWorkers(): array
    {
        $stmt = $this->db()->query(
            "SELECT
                user_id,
                worker_id,
                fname,
                lname,
                email,
                area,
                role,
                status,
                email_verified,
                created_at,
                updated_at
             FROM users
             WHERE role <> 'administrator'
               AND status IN ('active', 'inactive')
             ORDER BY
                CASE role
                    WHEN 'doctor' THEN 1
                    WHEN 'nurse' THEN 2
                    WHEN 'midwife' THEN 3
                    WHEN 'bhw' THEN 4
                    ELSE 5
                END,
                lname ASC,
                fname ASC"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getWorkerRoleBreakdown(): array
    {
        $stmt = $this->db()->query(
            "SELECT role, COUNT(*) AS total
             FROM users
             WHERE role <> 'administrator'
             GROUP BY role
             ORDER BY total DESC"
        );

        $result = [
            'doctor' => 0,
            'nurse' => 0,
            'midwife' => 0,
            'bhw' => 0
        ];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            if (array_key_exists($row['role'], $result)) {
                $result[$row['role']] = (int) $row['total'];
            }
        }

        return $result;
    }

    public function getRecentMothers(int $limit = 10): array
    {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->prepare(
            "SELECT
                mother_id,
                patient_id,
                fname,
                mname,
                lname,
                birth_date,
                contact_number,
                barangay,
                status,
                created_at
             FROM mothers
             ORDER BY created_at DESC, mother_id DESC
             LIMIT :limit"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentNewborns(int $limit = 10): array
    {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->prepare(
            "SELECT
                n.newborn_id,
                n.fname,
                n.sex,
                n.birth_date,
                n.birth_weight,
                n.birth_length,
                n.feeding_method,
                n.care_status,
                n.created_at,
                m.patient_id,
                m.fname AS mother_fname,
                m.mname AS mother_mname,
                m.lname AS mother_lname
             FROM newborns n
             INNER JOIN mothers m
                ON m.mother_id = n.mother_id
             ORDER BY n.created_at DESC, n.newborn_id DESC
             LIMIT :limit"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentConsultations(int $limit = 10): array
    {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->prepare(
            "SELECT
                pv.visit_id,
                pv.visit_date,
                pv.visit_time,
                pv.visit_type,
                pv.assessment,
                pv.notes,
                m.patient_id,
                m.fname,
                m.mname,
                m.lname,
                m.barangay,
                u.fname AS provider_fname,
                u.lname AS provider_lname,
                u.role AS provider_role
             FROM postnatal_visits pv
             INNER JOIN mothers m
                ON m.mother_id = pv.mother_id
             LEFT JOIN users u
                ON u.user_id = pv.provider_id
             ORDER BY pv.visit_date DESC,
                      pv.visit_time DESC,
                      pv.visit_id DESC
             LIMIT :limit"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentAppointments(int $limit = 10): array
    {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->prepare(
            "SELECT
                a.appointment_id,
                a.appointment_date,
                a.appointment_time,
                a.appointment_type,
                a.reason,
                a.status,
                a.notes,
                m.patient_id,
                m.fname,
                m.mname,
                m.lname,
                m.barangay,
                u.fname AS provider_fname,
                u.lname AS provider_lname
             FROM appointments a
             INNER JOIN mothers m
                ON m.mother_id = a.mother_id
             LEFT JOIN users u
                ON u.user_id = a.provider_id
             ORDER BY a.appointment_date DESC,
                      a.appointment_time DESC,
                      a.appointment_id DESC
             LIMIT :limit"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getTodayAppointmentList(int $limit = 10): array
    {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->prepare(
            "SELECT
                a.appointment_id,
                a.appointment_date,
                a.appointment_time,
                a.appointment_type,
                a.reason,
                a.status,
                m.patient_id,
                m.fname,
                m.mname,
                m.lname,
                m.barangay
             FROM appointments a
             INNER JOIN mothers m
                ON m.mother_id = a.mother_id
             WHERE a.appointment_date = CURDATE()
             ORDER BY a.appointment_time ASC
             LIMIT :limit"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getBarangayPatientStats(int $limit = 10): array
    {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->prepare(
            "SELECT
                COALESCE(NULLIF(TRIM(barangay), ''), 'Not Specified') AS barangay,
                COUNT(*) AS total
             FROM mothers
             GROUP BY COALESCE(NULLIF(TRIM(barangay), ''), 'Not Specified')
             ORDER BY total DESC
             LIMIT :limit"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecentAuditLogs(int $limit = 15): array
    {
        $limit = max(1, min($limit, 100));

        $stmt = $this->db()->prepare(
            "SELECT
                al.action,
                al.table_name,
                al.record_id,
                al.description,
                al.ip_address,
                al.created_at,
                u.worker_id,
                u.fname,
                u.lname,
                u.role
             FROM audit_logs al
             LEFT JOIN users u
                ON u.user_id = al.user_id
             ORDER BY al.created_at DESC
             LIMIT :limit"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getProfilePhoto(int $userId): ?string
    {
        $stmt = $this->db()->prepare(
            "SELECT profile_photo
             FROM users
             WHERE user_id = :user_id
               AND role = 'administrator'
             LIMIT 1"
        );

        $stmt->execute([
            ':user_id' => $userId
        ]);

        $photo = $stmt->fetchColumn();

        return $photo !== false &&
               $photo !== null &&
               $photo !== ''
            ? $photo
            : null;
    }

    public function updateProfilePhoto(
        int $userId,
        string $photoPath
    ): bool {
        $stmt = $this->db()->prepare(
            "UPDATE users
             SET profile_photo = :profile_photo,
                 updated_at = NOW()
             WHERE user_id = :user_id
               AND role = 'administrator'"
        );

        $stmt->execute([
            ':profile_photo' => $photoPath,
            ':user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    public function approveUser(
        int $userId,
        string $role
    ): bool {
        $allowedRoles = [
            'doctor',
            'nurse',
            'midwife',
            'bhw'
        ];

        if (!in_array($role, $allowedRoles, true)) {
            return false;
        }

        $stmt = $this->db()->prepare(
            "UPDATE users
             SET role = :role,
                 status = 'active',
                 rejection_reason = NULL,
                 rejected_at = NULL,
                 rejected_by = NULL,
                 updated_at = NOW()
             WHERE user_id = :user_id
               AND status = 'pending'
               AND role <> 'administrator'"
        );

        $stmt->execute([
            ':role' => $role,
            ':user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    public function rejectUser(
        int $userId,
        string $reason,
        int $adminId
    ): bool {
        $reason = trim($reason);

        if (
            $userId <= 0 ||
            $adminId <= 0 ||
            $reason === ''
        ) {
            return false;
        }

        $stmt = $this->db()->prepare(
            "UPDATE users
             SET status = 'rejected',
                 rejection_reason = :rejection_reason,
                 rejected_at = NOW(),
                 rejected_by = :rejected_by,
                 updated_at = NOW()
             WHERE user_id = :user_id
               AND status = 'pending'
               AND role <> 'administrator'"
        );

        $stmt->execute([
            ':rejection_reason' => $reason,
            ':rejected_by' => $adminId,
            ':user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    public function reinstateUser(int $userId): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $stmt = $this->db()->prepare(
            "UPDATE users
             SET status = 'pending',
                 rejection_reason = NULL,
                 rejected_at = NULL,
                 rejected_by = NULL,
                 updated_at = NOW()
             WHERE user_id = :user_id
               AND status = 'rejected'
               AND role <> 'administrator'"
        );

        $stmt->execute([
            ':user_id' => $userId
        ]);

        return $stmt->rowCount() > 0;
    }

    public function updateWorkerRole(
        int $userId,
        string $role,
        int $adminId
    ): bool {
        $allowedRoles = [
            'doctor',
            'nurse',
            'midwife',
            'bhw'
        ];

        if (
            $userId <= 0 ||
            $adminId <= 0 ||
            !in_array($role, $allowedRoles, true)
        ) {
            return false;
        }

        $pdo = $this->db();

        $worker = $this->getWorkerForUpdate(
            $pdo,
            $userId
        );

        if (!$worker) {
            return false;
        }

        if ($worker['role'] === $role) {
            return true;
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                "UPDATE users
                 SET role = :role,
                     updated_at = NOW()
                 WHERE user_id = :user_id
                   AND role <> 'administrator'
                   AND status IN ('active', 'inactive')"
            );

            $stmt->execute([
                ':role' => $role,
                ':user_id' => $userId
            ]);

            if ($stmt->rowCount() <= 0) {
                $pdo->rollBack();
                return false;
            }

            $this->writeAdminAudit(
                $pdo,
                $adminId,
                'UPDATE_WORKER_ROLE',
                $userId,
                'Changed healthcare worker role from ' .
                $this->roleLabel($worker['role']) .
                ' to ' .
                $this->roleLabel($role) .
                '.'
            );

            $pdo->commit();

            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    public function updateWorkerArea(
        int $userId,
        string $area,
        int $adminId
    ): bool {
        $area = trim($area);

        if (
            $userId <= 0 ||
            $adminId <= 0 ||
            $area === '' ||
            mb_strlen($area) > 150
        ) {
            return false;
        }

        $pdo = $this->db();

        $worker = $this->getWorkerForUpdate(
            $pdo,
            $userId
        );

        if (!$worker) {
            return false;
        }

        if (
            trim((string) $worker['area']) === $area
        ) {
            return true;
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                "UPDATE users
                 SET area = :area,
                     updated_at = NOW()
                 WHERE user_id = :user_id
                   AND role <> 'administrator'
                   AND status IN ('active', 'inactive')"
            );

            $stmt->execute([
                ':area' => $area,
                ':user_id' => $userId
            ]);

            if ($stmt->rowCount() <= 0) {
                $pdo->rollBack();
                return false;
            }

            $oldArea =
                trim((string) ($worker['area'] ?? ''));

            if ($oldArea === '') {
                $oldArea = 'Not assigned';
            }

            $this->writeAdminAudit(
                $pdo,
                $adminId,
                'UPDATE_WORKER_AREA',
                $userId,
                'Changed healthcare worker assigned area from ' .
                $oldArea .
                ' to ' .
                $area .
                '.'
            );

            $pdo->commit();

            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    public function updateWorkerStatus(
        int $userId,
        string $status,
        int $adminId
    ): bool {
        if (
            $userId <= 0 ||
            $adminId <= 0 ||
            !in_array(
                $status,
                ['active', 'inactive'],
                true
            )
        ) {
            return false;
        }

        $pdo = $this->db();

        $worker = $this->getWorkerForUpdate(
            $pdo,
            $userId
        );

        if (!$worker) {
            return false;
        }

        if ($worker['status'] === $status) {
            return true;
        }

        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                "UPDATE users
                 SET status = :status,
                     updated_at = NOW()
                 WHERE user_id = :user_id
                   AND role <> 'administrator'
                   AND status IN ('active', 'inactive')"
            );

            $stmt->execute([
                ':status' => $status,
                ':user_id' => $userId
            ]);

            if ($stmt->rowCount() <= 0) {
                $pdo->rollBack();
                return false;
            }

            $this->writeAdminAudit(
                $pdo,
                $adminId,
                $status === 'active'
                    ? 'ACTIVATE_WORKER'
                    : 'DEACTIVATE_WORKER',
                $userId,
                $status === 'active'
                    ? 'Activated healthcare worker account.'
                    : 'Deactivated healthcare worker account.'
            );

            $pdo->commit();

            return true;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    private function getWorkerForUpdate(
        PDO $pdo,
        int $userId
    ): ?array {
        $stmt = $pdo->prepare(
            "SELECT
                user_id,
                worker_id,
                fname,
                lname,
                email,
                area,
                role,
                status
             FROM users
             WHERE user_id = :user_id
               AND role <> 'administrator'
               AND status IN ('active', 'inactive')
             LIMIT 1"
        );

        $stmt->execute([
            ':user_id' => $userId
        ]);

        $worker = $stmt->fetch(PDO::FETCH_ASSOC);

        return $worker ?: null;
    }

    private function writeAdminAudit(
        PDO $pdo,
        int $adminId,
        string $action,
        int $workerId,
        string $description
    ): void {
        $stmt = $pdo->prepare(
            "INSERT INTO audit_logs
             (
                user_id,
                action,
                table_name,
                record_id,
                description,
                ip_address,
                created_at
             )
             VALUES
             (
                :user_id,
                :action,
                'users',
                :record_id,
                :description,
                :ip_address,
                NOW()
             )"
        );

        $stmt->execute([
            ':user_id' => $adminId,
            ':action' => $action,
            ':record_id' => $workerId,
            ':description' => $description,
            ':ip_address' =>
                $_SERVER['REMOTE_ADDR'] ?? null
        ]);
    }

    private function roleLabel(string $role): string
    {
        return match ($role) {
            'doctor' => 'Doctor',
            'nurse' => 'Nurse',
            'midwife' => 'Midwife',
            'bhw' => 'Barangay Health Worker',
            default => ucfirst($role)
        };
    }
}