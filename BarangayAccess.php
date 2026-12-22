<?php

class BarangayAccess
{
    /**
     * Get the assigned barangay of the logged-in healthcare worker.
     */
    public static function getUserBarangay(PDO $pdo, int $userId): ?string
    {
        $stmt = $pdo->prepare(
            "SELECT TRIM(area)
             FROM users
             WHERE user_id = :user_id
             AND LOWER(role) IN (
                 'doctor',
                 'midwife_nurse',
                 'nurse',
                 'midwife',
                 'bhw'
             )
             AND status = 'active'
             LIMIT 1"
        );

        $stmt->execute([
            ':user_id' => $userId
        ]);

        $barangay = $stmt->fetchColumn();

        if (!$barangay || trim((string)$barangay) === '') {
            return null;
        }

        $barangay = preg_replace('/\s+health\s+center\s*$/i', '', trim((string)$barangay));
        return $barangay !== '' ? $barangay : null;
    }

    /**
     * Check whether a patient belongs to the user's barangay.
     */
    public static function canAccessPatient(
        PDO $pdo,
        int $userId,
        int $motherId
    ): bool {
        $stmt = $pdo->prepare(
            "SELECT 1
             FROM users u
             INNER JOIN mothers m
                ON LOWER(TRIM(REPLACE(LOWER(TRIM(u.area)), ' health center', ''))) = LOWER(TRIM(m.barangay))
             WHERE u.user_id = :user_id
             AND m.mother_id = :mother_id
             AND LOWER(u.role) IN (
                 'doctor',
                 'midwife_nurse',
                 'nurse',
                 'midwife',
                 'bhw'
             )
             AND u.status = 'active'
             LIMIT 1"
        );

        $stmt->execute([
            ':user_id' => $userId,
            ':mother_id' => $motherId
        ]);

        return (bool)$stmt->fetchColumn();
    }
}