<?php

class HealthModel
{
    private function db(): PDO
    {
        require_once __DIR__ . '/../../config/pdo_v2.php';
        return getGabayV2PDO();
    }

    private function getNextPatientId(PDO $pdo, string $barangay): string
    {
        $barangay = trim($barangay);
        $barangayCodes = [
            'Barangay 1' => 'B01',
            'Barangay 2' => 'B02',
            'Barangay 3' => 'B03',
            'Barangay 4' => 'B04',
            'Barangay 5' => 'B05',
            'Barangay 6' => 'B06',
            'Barangay 7' => 'B07',
            'Barangay 8' => 'B08',
            'Barangay 9' => 'B09',
            'Barangay 10' => 'B10',
            'Barangay 11' => 'B11',
            'Barangay 12' => 'B12',
            'Barangay 13' => 'B13',
            'Barangay 14' => 'B14',
            'Barangay 15' => 'B15',
            'Barangay 16' => 'B16',
            'Barangay 17' => 'B17',
            'Barangay 18' => 'B18',
            'Barangay 19' => 'B19',
            'Barangay 20' => 'B20',
            'Barangay 21' => 'B21',
            'Barangay 22' => 'B22',
            'Barangay 23' => 'B23',
            'Barangay 24' => 'B24',
            'Barangay 25' => 'B25',
            'Barangay 26' => 'B26',
            'Barangay 27' => 'B27',
            'Barangay 28' => 'B28',
            'Barangay 29' => 'B29',
            'Barangay 30' => 'B30',
            'Barangay 31' => 'B31',
            'Barangay 32' => 'B32',
            'Barangay 33' => 'B33',
            'Barangay 34' => 'B34',
            'Barangay 35' => 'B35',
            'Barangay 36' => 'B36',
            'Barangay 37' => 'B37',
            'Barangay 38' => 'B38',
            'Barangay 39' => 'B39',
            'Barangay 40' => 'B40',
            'Barangay 41' => 'B41',
            'Alangilan' => 'ALA',
            'Alijis' => 'ALI',
            'Banago' => 'BAN',
            'Bata' => 'BAT',
            'Cabug' => 'CAB',
            'Estefania' => 'EST',
            'Felisa' => 'FEL',
            'Granada' => 'GRA',
            'Handumanan' => 'HAN',
            'Mandalagan' => 'MAN',
            'Mansilingan' => 'MAS',
            'Montevista' => 'MON',
            'Pahanocoy' => 'PAH',
            'Punta Taytay' => 'PUN',
            'Singcang-Airport' => 'SIN',
            'Sum-ag' => 'SUM',
            'Taculing' => 'TAC',
            'Tangub' => 'TAN',
            'Villamonte' => 'VIL',
            'Vista Alegre' => 'VIS',
        ];

        if (!isset($barangayCodes[$barangay])) {
            throw new InvalidArgumentException('Select a valid Bacolod City barangay before generating a Patient ID.');
        }

        $code = $barangayCodes[$barangay];

        $insert = $pdo->prepare(
            'INSERT IGNORE INTO patient_id_sequences
             (barangay, barangay_code, last_number)
             VALUES (:barangay, :barangay_code, 0)'
        );

        $insert->execute([
            ':barangay' => $barangay,
            ':barangay_code' => $code,
        ]);

        $select = $pdo->prepare(
            'SELECT barangay_code, last_number
             FROM patient_id_sequences
             WHERE barangay = :barangay
             FOR UPDATE'
        );

        $select->execute([
            ':barangay' => $barangay,
        ]);

        $sequence = $select->fetch(PDO::FETCH_ASSOC);

        if (!$sequence || $sequence['barangay_code'] !== $code) {
            throw new RuntimeException('The Patient ID sequence for this barangay could not be initialized. Check the patient_id_sequences table for duplicate barangay codes.');
        }

        $nextNumber = (int) $sequence['last_number'] + 1;

        if ($nextNumber > 999999) {
            throw new RuntimeException('The Patient ID number limit for this barangay has been reached.');
        }

        $update = $pdo->prepare(
            'UPDATE patient_id_sequences
             SET last_number = :last_number
             WHERE barangay = :barangay'
        );

        $update->execute([
            ':last_number' => $nextNumber,
            ':barangay' => $barangay,
        ]);

        return $code . '-' . str_pad((string) $nextNumber, 6, '0', STR_PAD_LEFT);
    }


    private function visitTypeLabel(string $type): string
    {
        return match ($type) {
            'day_1' => 'Day 1 Postnatal Checkup',
            'day_3' => 'Day 3 Postnatal Checkup',
            'day_7_14' => '7–14 Day Postnatal Checkup',
            'week_6' => '6-Week Postnatal Checkup',
            'follow_up' => 'Follow-up',
            default => 'Other',
        };
    }

    private function visitTypeDb(string $type): string
    {
        return match ($type) {
            '72-Hour Postnatal Checkup', '72-Hour Check' => 'day_3',
            '7-Day Postnatal Checkup', '7-Day Follow-up' => 'day_7_14',
            '6-Week Postnatal Checkup', '6-Week Milestone' => 'week_6',
            'Day 1 Postnatal Checkup' => 'day_1',
            'Follow-up' => 'follow_up',
            default => 'other',
        };
    }

    private function appointmentTypeDb(string $type): string
    {
        return match ($type) {
            '72-Hour Check', '7-Day Follow-up', '6-Week Milestone', 'Postnatal Visit' => 'postnatal_visit',
            'Follow-up', 'Home Visit' => 'follow_up',
            'Consultation' => 'consultation',
            default => 'other',
        };
    }

    private function appointmentTypeLabel(string $type): string
    {
        return match ($type) {
            'postnatal_visit' => 'Postnatal Visit',
            'follow_up' => 'Follow-up',
            'consultation' => 'Consultation',
            default => 'Other',
        };
    }

    private function appointmentStatusLabel(string $status): string
    {
        return match ($status) {
            'scheduled' => 'Scheduled',
            'completed' => 'Completed',
            'cancelled' => 'Cancelled',
            'missed' => 'Missed',
            default => ucfirst($status),
        };
    }

    private function motherFullName(array $row): string
    {
        $parts = [];

        if (!empty($row['lname'])) {
            $parts[] = $row['lname'] . ',';
        }

        if (!empty($row['fname'])) {
            $parts[] = $row['fname'];
        }

        if (!empty($row['mname'])) {
            $parts[] = $row['mname'];
        }

        return trim(implode(' ', $parts));
    }

    public function getDashboardSummary(): array
    {
        $pdo = $this->db();

        $totalMothers = (int)$pdo->query(
            'SELECT COUNT(*) FROM mothers'
        )->fetchColumn();

        $todayAppointments = (int)$pdo->query(
            "SELECT COUNT(*)
             FROM appointments
             WHERE appointment_date = CURDATE()
             AND status = 'scheduled'"
        )->fetchColumn();

        $totalVisits = (int)$pdo->query(
            'SELECT COUNT(*) FROM postnatal_visits'
        )->fetchColumn();

        $compliant = (int)$pdo->query(
            "SELECT COUNT(*)
             FROM mothers m
             WHERE (
                 SELECT COUNT(*)
                 FROM postnatal_visits v
                 WHERE v.mother_id = m.mother_id
             ) >= 2"
        )->fetchColumn();

        $compliance = $totalMothers > 0
            ? round(($compliant / $totalMothers) * 100, 1)
            : 0.0;

        return [
            'total_mothers' => $totalMothers,
            'today_appointments' => $todayAppointments,
            'total_visits' => $totalVisits,
            'compliance' => $compliance,
        ];
    }

    public function getAppointmentFollowUps(int $limit = 10): array
    {
        $pdo = $this->db();
        $limit = max(1, min($limit, 50));

        $counts = $pdo->query(
            "SELECT
                COALESCE(SUM(
                    CASE
                        WHEN a.appointment_date < CURDATE()
                        AND a.status = 'scheduled'
                        THEN 1 ELSE 0
                    END
                ), 0) AS overdue_count,
                COALESCE(SUM(
                    CASE
                        WHEN a.appointment_date = CURDATE()
                        AND a.status = 'scheduled'
                        THEN 1 ELSE 0
                    END
                ), 0) AS due_today_count,
                COALESCE(SUM(
                    CASE
                        WHEN a.status = 'missed'
                        THEN 1 ELSE 0
                    END
                ), 0) AS missed_count,
                COALESCE(SUM(
                    CASE
                        WHEN a.appointment_date > CURDATE()
                        AND a.status = 'scheduled'
                        THEN 1 ELSE 0
                    END
                ), 0) AS upcoming_count
             FROM appointments a"
        )->fetch(PDO::FETCH_ASSOC);

        $stmt = $pdo->prepare(
            "SELECT
                a.appointment_id,
                a.appointment_date,
                a.appointment_time,
                a.appointment_type,
                a.reason,
                a.status,
                m.mother_id,
                m.patient_id,
                m.fname,
                m.mname,
                m.lname,
                m.contact_number,
                m.barangay,
                CASE
                    WHEN a.status = 'missed' THEN 'Missed'
                    WHEN a.appointment_date < CURDATE() THEN 'Overdue'
                    WHEN a.appointment_date = CURDATE() THEN 'Due Today'
                    ELSE 'Upcoming'
                END AS follow_up_status
             FROM appointments a
             INNER JOIN mothers m ON m.mother_id = a.mother_id
             WHERE (
                 (
                     a.appointment_date < CURDATE()
                     AND a.status = 'scheduled'
                 )
                 OR a.status = 'missed'
                 OR (
                     a.appointment_date = CURDATE()
                     AND a.status = 'scheduled'
                 )
             )
             ORDER BY
                CASE
                    WHEN a.status = 'missed' THEN 1
                    WHEN a.appointment_date < CURDATE() THEN 2
                    WHEN a.appointment_date = CURDATE() THEN 3
                    ELSE 4
                END,
                a.appointment_date ASC,
                a.appointment_time ASC
             LIMIT :limit"
        );

        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();

        $appointments = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['full_name'] = $this->motherFullName($row);
            $row['appointment_type_label'] = $this->appointmentTypeLabel(
                $row['appointment_type']
            );
            $appointments[] = $row;
        }

        return [
            'overdue_count' => (int)($counts['overdue_count'] ?? 0),
            'due_today_count' => (int)($counts['due_today_count'] ?? 0),
            'missed_count' => (int)($counts['missed_count'] ?? 0),
            'upcoming_count' => (int)($counts['upcoming_count'] ?? 0),
            'appointments' => $appointments,
        ];
    }

    public function getMonthlyConsultations(int $months = 6): array
    {
        $months = max(1, min($months, 12));
        $rows = [];

        $start = new DateTime('first day of -' . ($months - 1) . ' months');
        $start->setTime(0, 0, 0);

        $stmt = $this->db()->prepare(
            "SELECT DATE_FORMAT(visit_date, '%Y-%m') AS ym, COUNT(*) AS total
             FROM postnatal_visits
             WHERE visit_date >= :start_date
             GROUP BY ym
             ORDER BY ym ASC"
        );

        $stmt->execute([
            ':start_date' => $start->format('Y-m-d'),
        ]);

        foreach ($stmt->fetchAll() as $row) {
            $rows[$row['ym']] = (int)$row['total'];
        }

        $result = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = new DateTime('first day of -' . $i . ' months');
            $yearMonth = $date->format('Y-m');

            $result[] = [
                'month' => $date->format('M'),
                'value' => $rows[$yearMonth] ?? 0,
            ];
        }

        return $result;
    }

    public function getRecentConsultationsToday(int $limit = 10): array
    {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->query(
            "SELECT
                m.lname,
                m.fname,
                m.mname,
                m.patient_id,
                m.barangay,
                v.visit_type,
                v.visit_date,
                v.notes,
                v.assessment,
                CONCAT(COALESCE(u.fname, ''), ' ', COALESCE(u.lname, '')) AS provider_name
             FROM postnatal_visits v
             JOIN mothers m ON m.mother_id = v.mother_id
             LEFT JOIN users u ON u.user_id = v.provider_id
             WHERE v.visit_date = CURDATE()
             ORDER BY v.visit_date DESC, v.visit_id DESC
             LIMIT {$limit}"
        );

        $result = [];

        foreach ($stmt->fetchAll() as $row) {
            $row['full_name'] = $this->motherFullName($row);
            $row['visit_type'] = $this->visitTypeLabel($row['visit_type']);
            $row['status'] = 'Completed';
            $row['findings'] = $row['assessment'] ?: ($row['notes'] ?? '');
            $result[] = $row;
        }

        return $result;
    }

    public function searchMothers(string $patientId, int $limit = 25): array
    {
        $limit = max(1, min($limit, 100));

        $stmt = $this->db()->prepare(
            "SELECT m.*, hc.health_center_name,
                    CONCAT_WS(' ', m.fname, m.mname, m.lname) AS full_name
             FROM mothers m
             LEFT JOIN health_centers hc ON hc.health_center_id = m.health_center_id
             WHERE m.patient_id LIKE :patient_id
             ORDER BY m.created_at DESC, m.mother_id DESC
             LIMIT {$limit}"
        );

        $stmt->execute([
            ':patient_id' => '%' . trim($patientId) . '%',
        ]);

        $rows = [];

        foreach ($stmt->fetchAll() as $row) {
            $row['full_name'] = $this->motherFullName($row);
            $rows[] = $row;
        }

        return $rows;
    }
    
public function searchMothersByTerm(string $search, int $limit = 25): array
{
    $limit = max(1, min($limit, 100));
    $search = trim($search);

    $stmt = $this->db()->prepare(
        "SELECT m.*, hc.health_center_name,
                CONCAT_WS(' ', m.fname, m.mname, m.lname) AS full_name
         FROM mothers m
         LEFT JOIN health_centers hc
            ON hc.health_center_id = m.health_center_id
         WHERE m.patient_id LIKE :patient_id
            OR m.lname LIKE :last_name
         ORDER BY m.created_at DESC, m.mother_id DESC
         LIMIT {$limit}"
    );

    $stmt->execute([
        ':patient_id' => '%' . $search . '%',
        ':last_name' => '%' . $search . '%'
    ]);

    $rows = [];

    foreach ($stmt->fetchAll() as $row) {
        $row['full_name'] = $this->motherFullName($row);
        $rows[] = $row;
    }

    return $rows;
}


    /**
     * Returns the patient directory for the signed-in nurse, midwife, or BHW.
     * The worker is restricted to the barangay saved in users.area. A trailing
     * "Health Center" label is removed to support accounts whose area stores
     * the health-center name instead of only the barangay name.
     */
    public function getWorkerPatients(
        int $workerId,
        string $search = '',
        string $patientStatus = 'all',
        string $mcpStatus = 'all',
        string $registrationDate = 'all',
        int $limit = 200
    ): array {
        $limit = max(1, min($limit, 200));
        $patientStatus = strtolower(trim($patientStatus));
        $mcpStatus = strtolower(trim($mcpStatus));
        $registrationDate = strtolower(trim($registrationDate));

        $sql = "
            SELECT
                m.*,
                hc.health_center_name,
                (
                    SELECT COUNT(*)
                    FROM mcp_service_records s
                    WHERE s.mother_id = m.mother_id
                      AND s.service_status = 'availed'
                ) AS services_availed,
                (
                    SELECT COUNT(*)
                    FROM mcp_service_records s
                    WHERE s.mother_id = m.mother_id
                      AND s.service_status = 'not_applicable'
                ) AS services_not_applicable
            FROM mothers m
            INNER JOIN users wu
                ON wu.user_id = :worker_id
                AND wu.role IN ('nurse', 'midwife', 'bhw')
                AND wu.status = 'active'
                AND LOWER(TRIM(REPLACE(wu.area, ' Health Center', ''))) =
                    LOWER(TRIM(m.barangay))
            LEFT JOIN health_centers hc
                ON hc.health_center_id = m.health_center_id
            WHERE 1 = 1
        ";

        $params = [':worker_id' => $workerId];

        if ($search !== '') {
            $sql .= "
                AND (
                    m.patient_id LIKE :search_id
                    OR m.fname LIKE :search_fname
                    OR m.mname LIKE :search_mname
                    OR m.lname LIKE :search_lname
                )
            ";
            $keyword = '%' . trim($search) . '%';
            $params[':search_id'] = $keyword;
            $params[':search_fname'] = $keyword;
            $params[':search_mname'] = $keyword;
            $params[':search_lname'] = $keyword;
        }

        if (in_array($patientStatus, ['active', 'inactive', 'transferred'], true)) {
            $sql .= " AND m.status = :patient_status ";
            $params[':patient_status'] = $patientStatus;
        }

        $dateStart = null;
        $dateEnd = null;
        $today = new DateTimeImmutable('today');
        switch ($registrationDate) {
            case 'today':
                $dateStart = $today;
                $dateEnd = $today->modify('+1 day');
                break;
            case 'this_week':
                $dateStart = $today->modify('monday this week');
                $dateEnd = $dateStart->modify('+7 days');
                break;
            case 'this_month':
                $dateStart = $today->modify('first day of this month');
                $dateEnd = $dateStart->modify('+1 month');
                break;
            case 'this_year':
                $dateStart = $today->setDate((int) $today->format('Y'), 1, 1);
                $dateEnd = $dateStart->modify('+1 year');
                break;
        }

        if ($dateStart && $dateEnd) {
            $sql .= " AND m.created_at >= :date_start AND m.created_at < :date_end ";
            $params[':date_start'] = $dateStart->format('Y-m-d 00:00:00');
            $params[':date_end'] = $dateEnd->format('Y-m-d 00:00:00');
        }

        $sql .= " ORDER BY m.created_at DESC, m.mother_id DESC LIMIT {$limit} ";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);
        $patients = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $availed = (int) ($row['services_availed'] ?? 0);
            $notApplicable = (int) ($row['services_not_applicable'] ?? 0);
            $pending = max(0, 14 - $availed - $notApplicable);
            $applicable = $availed + $pending;

            $overallStatus = $applicable > 0
                ? ($availed >= $applicable
                    ? 'Completed'
                    : ($availed > 0 ? 'In Progress' : 'Pending'))
                : 'Pending';

            $row['services_availed'] = $availed;
            $row['services_not_applicable'] = $notApplicable;
            $row['services_pending'] = $pending;
            $row['mcp_overall_status'] = $overallStatus;
            $row['full_name'] = $this->motherFullName($row);

            $normalizedMcpStatus = strtolower(str_replace(' ', '_', $overallStatus));
            if ($mcpStatus !== 'all' && $normalizedMcpStatus !== $mcpStatus) {
                continue;
            }

            $patients[] = $row;
        }

        return $patients;
    }

    public function getMotherByPatientId(string $patientId): ?array
    {
        $stmt = $this->db()->prepare(
            "SELECT m.*, hc.health_center_name,
                    CONCAT_WS(' ', m.fname, m.mname, m.lname) AS full_name
             FROM mothers m
             LEFT JOIN health_centers hc ON hc.health_center_id = m.health_center_id
             WHERE m.patient_id = :patient_id
             LIMIT 1"
        );

        $stmt->execute([
            ':patient_id' => trim($patientId),
        ]);

        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $row['full_name'] = $this->motherFullName($row);

        $delivery = $this->db()->prepare(
            "SELECT *
             FROM deliveries
             WHERE mother_id = :mother_id
             ORDER BY delivery_date DESC, delivery_id DESC
             LIMIT 1"
        );

        $delivery->execute([
            ':mother_id' => $row['mother_id'],
        ]);

        $row['delivery'] = $delivery->fetch() ?: null;

        $newborn = $this->db()->prepare(
            "SELECT *
             FROM newborns
             WHERE mother_id = :mother_id
             ORDER BY newborn_id DESC
             LIMIT 1"
        );

        $newborn->execute([
            ':mother_id' => $row['mother_id'],
        ]);

        $row['newborn'] = $newborn->fetch() ?: null;

        $visits = $this->db()->prepare(
            "SELECT v.*,
                    CONCAT(COALESCE(u.fname, ''), ' ', COALESCE(u.lname, '')) AS provider_name
             FROM postnatal_visits v
             LEFT JOIN users u ON u.user_id = v.provider_id
             WHERE v.mother_id = :mother_id
             ORDER BY v.visit_date DESC, v.visit_time DESC, v.visit_id DESC
             LIMIT 20"
        );

        $visits->execute([
            ':mother_id' => $row['mother_id'],
        ]);

        $row['visits'] = $visits->fetchAll();

        $appointments = $this->db()->prepare(
            "SELECT a.*,
                    CONCAT(COALESCE(u.fname, ''), ' ', COALESCE(u.lname, '')) AS provider_name
             FROM appointments a
             LEFT JOIN users u ON u.user_id = a.provider_id
             WHERE a.mother_id = :mother_id
             ORDER BY a.appointment_date DESC, a.appointment_time DESC, a.appointment_id DESC
             LIMIT 20"
        );

        $appointments->execute([
            ':mother_id' => $row['mother_id'],
        ]);

        $row['appointments'] = $appointments->fetchAll();

        return $row;
    }

    public function updateMother(int $motherId, array $data, ?int $updatedBy): void
    {
        $pdo = $this->db();

        $stmt = $pdo->prepare(
            "UPDATE mothers SET
                fname = :fname,
                mname = :mname,
                lname = :lname,
                birth_date = :birth_date,
                contact_number = :contact_number,
                email = :email,
                address = :address,
                barangay = :barangay,
                emergency_contact_name = :emergency_contact_name,
                emergency_contact_number = :emergency_contact_number,
                status = :status,
                updated_at = NOW()
             WHERE mother_id = :mother_id"
        );

        $stmt->execute([
            ':fname' => trim($data['fname'] ?? ''),
            ':mname' => trim($data['mname'] ?? '') ?: null,
            ':lname' => trim($data['lname'] ?? ''),
            ':birth_date' => trim($data['birth_date'] ?? ''),
            ':contact_number' => trim($data['contact_number'] ?? ''),
            ':email' => trim($data['email'] ?? '') ?: null,
            ':address' => trim($data['address'] ?? ''),
            ':barangay' => trim($data['barangay'] ?? ''),
            ':emergency_contact_name' => trim($data['emergency_contact_name'] ?? ''),
            ':emergency_contact_number' => trim($data['emergency_contact_number'] ?? ''),
            ':status' => trim($data['status'] ?? 'active'),
            ':mother_id' => $motherId,
        ]);

        $audit = $pdo->prepare(
            "INSERT INTO audit_logs
             (user_id, action, table_name, record_id, description, ip_address, created_at)
             VALUES
             (:user_id, 'UPDATE_PATIENT', 'mothers', :record_id, :description, :ip_address, NOW())"
        );

        $audit->execute([
            ':user_id' => $updatedBy,
            ':record_id' => $motherId,
            ':description' => 'Updated postpartum mother profile.',
            ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }

    public function createMother(array $data, ?int $createdBy): int
    {
        $pdo = $this->db();

        $fname = trim($data['fname'] ?? '');
        $mname = trim($data['mname'] ?? '') ?: null;
        $lname = trim($data['lname'] ?? '');
        $birthDate = trim($data['birth_date'] ?? '');
        $deliveryAtValue = trim($data['delivery_at'] ?? '');

        if ($fname === '' || $lname === '') {
            throw new InvalidArgumentException('First name and last name are required.');
        }

        if ($birthDate === '') {
            throw new InvalidArgumentException('Date of birth is required.');
        }

        $birthDateObject = DateTime::createFromFormat('!Y-m-d', $birthDate);

        if (!$birthDateObject || $birthDateObject->format('Y-m-d') !== $birthDate) {
            throw new InvalidArgumentException('Enter a valid date of birth.');
        }

        if ($deliveryAtValue === '') {
            throw new InvalidArgumentException('Delivery date and time are required.');
        }

        try {
            $deliveryAt = new DateTime($deliveryAtValue);
        } catch (Throwable $e) {
            throw new InvalidArgumentException('Enter a valid delivery date and time.');
        }

        $prenatalVisits = max(0, min(255, (int)($data['prenatal_visits'] ?? 0)));
        $status = trim($data['status'] ?? 'active');

        if (!in_array($status, ['active', 'inactive', 'transferred'], true)) {
            $status = 'active';
        }

        $newbornStatus = trim($data['newborn_care_status'] ?? 'pending');

        if (!in_array($newbornStatus, ['pending', 'in_progress', 'completed'], true)) {
            $newbornStatus = 'pending';
        }

        $deliveryType = trim($data['delivery_type'] ?? 'normal_vaginal');

        if (!in_array($deliveryType, ['normal_vaginal', 'cesarean', 'other'], true)) {
            $deliveryType = 'normal_vaginal';
        }

        $pdo->beginTransaction();

        try {
            $patientId = $this->getNextPatientId($pdo, trim($data['barangay'] ?? ''));

            $stmt = $pdo->prepare(
                'INSERT INTO mothers
                 (
                    patient_id, fname, mname, lname, birth_date, contact_number,
                    address, barangay, prenatal_visits, email,
                    emergency_contact_name, emergency_contact_number, status,
                    health_center_id, registered_by, created_at, updated_at
                 )
                 VALUES
                 (
                    :patient_id, :fname, :mname, :lname, :birth_date, :contact_number,
                    :address, :barangay, :prenatal_visits, :email,
                    :emergency_contact_name, :emergency_contact_number, :status,
                    NULL, :registered_by, NOW(), NOW()
                 )'
            );

            $stmt->execute([
                ':patient_id' => $patientId,
                ':fname' => $fname,
                ':mname' => $mname,
                ':lname' => $lname,
                ':birth_date' => $birthDate,
                ':contact_number' => trim($data['contact'] ?? '') ?: null,
                ':address' => trim($data['home_address'] ?? '') ?: null,
                ':barangay' => trim($data['barangay'] ?? '') ?: null,
                ':prenatal_visits' => $prenatalVisits,
                ':email' => trim($data['email'] ?? '') ?: null,
                ':emergency_contact_name' => trim($data['emergency_contact_name'] ?? '') ?: null,
                ':emergency_contact_number' => trim($data['emergency_contact_number'] ?? '') ?: null,
                ':status' => $status,
                ':registered_by' => $createdBy,
            ]);

            $motherId = (int)$pdo->lastInsertId();

            $delivery = $pdo->prepare(
                'INSERT INTO deliveries
                 (
                    mother_id, delivery_date, delivery_time, delivery_type,
                    delivery_location, recorded_by, created_at
                 )
                 VALUES
                 (
                    :mother_id, :delivery_date, :delivery_time, :delivery_type,
                    :delivery_location, :recorded_by, NOW()
                 )'
            );

            $delivery->execute([
                ':mother_id' => $motherId,
                ':delivery_date' => $deliveryAt->format('Y-m-d'),
                ':delivery_time' => $deliveryAt->format('H:i:s'),
                ':delivery_type' => $deliveryType,
                ':delivery_location' => trim($data['delivery_facility'] ?? '') ?: null,
                ':recorded_by' => $createdBy,
            ]);

            $deliveryId = (int)$pdo->lastInsertId();

            $newborn = $pdo->prepare(
                'INSERT INTO newborns
                 (mother_id, delivery_id, care_status, created_at, updated_at)
                 VALUES (:mother_id, :delivery_id, :care_status, NOW(), NOW())'
            );

            $newborn->execute([
                ':mother_id' => $motherId,
                ':delivery_id' => $deliveryId,
                ':care_status' => $newbornStatus,
            ]);

            $audit = $pdo->prepare(
                "INSERT INTO audit_logs
                 (user_id, action, table_name, record_id, description, ip_address, created_at)
                 VALUES
                 (:user_id, 'REGISTER_PATIENT', 'mothers', :record_id, :description, :ip_address, NOW())"
            );

            $audit->execute([
                ':user_id' => $createdBy,
                ':record_id' => $motherId,
                ':description' => 'Registered postpartum mother with Patient ID ' . $patientId . '.',
                ':ip_address' => $_SERVER['REMOTE_ADDR'] ?? null,
            ]);

            $pdo->commit();

            return $motherId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            throw $e;
        }
    }

    public function getMother(int $motherId): ?array
    {
        $stmt = $this->db()->prepare(
            'SELECT m.*, CONCAT_WS(" ", m.fname, m.mname, m.lname) AS full_name
             FROM mothers m
             WHERE m.mother_id = :mother_id
             LIMIT 1'
        );

        $stmt->execute([
            ':mother_id' => $motherId,
        ]);

        $row = $stmt->fetch();

        if (!$row) {
            return null;
        }

        $row['full_name'] = $this->motherFullName($row);
        $row['created_at'] = $row['created_at'] ?? date('Y-m-d H:i:s');

        return $row;
    }

    public function getRecentMothers(int $limit = 10): array
    {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->query(
            "SELECT m.*, CONCAT_WS(' ', m.fname, m.mname, m.lname) AS full_name
             FROM mothers m
             ORDER BY m.created_at DESC, m.mother_id DESC
             LIMIT {$limit}"
        );

        $result = [];

        foreach ($stmt->fetchAll() as $row) {
            $row['full_name'] = $this->motherFullName($row);
            $result[] = $row;
        }

        return $result;
    }

    public function createConsultation(array $data, ?int $providerId): int
    {
        $type = $this->visitTypeDb(trim($data['visit_type'] ?? ''));
        $timestamp = strtotime($data['visit_date'] ?? 'now');

        if ($timestamp === false) {
            throw new InvalidArgumentException('Please enter a valid consultation date.');
        }

        $pdo = $this->db();

        // Optional clinical measurements are stored as SQL NULL when omitted.
        // This keeps callers that do not collect vitals (for example, the
        // doctor quick-consultation form) compatible with the shared method.
        $optionalText = static function ($value): ?string {
            $value = trim((string) ($value ?? ''));
            return $value === '' ? null : $value;
        };

        $optionalNumber = static function ($value) {
            $value = trim((string) ($value ?? ''));
            return $value === '' ? null : $value;
        };

        $dangerSigns = $data['danger_signs'] ?? [];
        if (!is_array($dangerSigns)) {
            $dangerSigns = [];
        }
        $dangerSigns = array_values(array_unique(array_filter(
            array_map(static fn ($sign): string => trim((string) $sign), $dangerSigns),
            static fn (string $sign): bool => $sign !== ''
        )));

        $stmt = $pdo->prepare(
            'INSERT INTO postnatal_visits
             (
                mother_id, visit_date, visit_time, visit_type, provider_id,
                blood_pressure, temperature, weight, pulse_rate,
                respiratory_rate, oxygen_saturation, danger_signs,
                assessment, notes, created_at, updated_at
             )
             VALUES
             (
                :mother_id, :visit_date, :visit_time, :visit_type, :provider_id,
                :blood_pressure, :temperature, :weight, :pulse_rate,
                :respiratory_rate, :oxygen_saturation, :danger_signs,
                :assessment, :notes, NOW(), NOW()
             )'
        );

        $stmt->execute([
            ':mother_id' => (int) $data['mother_id'],
            ':visit_date' => date('Y-m-d', $timestamp),
            ':visit_time' => date('H:i:s', $timestamp),
            ':visit_type' => $type,
            ':provider_id' => $providerId,
            ':blood_pressure' => $optionalText($data['blood_pressure'] ?? null),
            ':temperature' => $optionalNumber($data['temperature'] ?? null),
            ':weight' => $optionalNumber($data['weight'] ?? null),
            ':pulse_rate' => $optionalNumber($data['pulse_rate'] ?? null),
            ':respiratory_rate' => $optionalNumber($data['respiratory_rate'] ?? null),
            ':oxygen_saturation' => $optionalNumber($data['oxygen_saturation'] ?? null),
            ':danger_signs' => $dangerSigns
                ? json_encode($dangerSigns, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
                : null,
            ':assessment' => trim($data['findings'] ?? ''),
            ':notes' => trim($data['findings'] ?? ''),
        ]);

        return (int)$pdo->lastInsertId();
    }

    public function getConsultations(array $filters = [], int $limit = 100): array
    {
        $limit = max(1, min($limit, 200));
        $where = [];
        $params = [];

        if (!empty($filters['barangay']) && $filters['barangay'] !== 'All') {
            $where[] = 'm.barangay = :barangay';
            $params[':barangay'] = $filters['barangay'];
        }

        $sql = "SELECT v.visit_id, v.visit_date, v.visit_time, v.visit_type,
                       v.blood_pressure, v.temperature, v.weight, v.pulse_rate,
                       v.respiratory_rate, v.oxygen_saturation, v.danger_signs,
                       v.assessment, v.notes, m.patient_id, m.fname, m.mname,
                       m.lname, m.barangay,
                       CONCAT(COALESCE(u.fname, ''), ' ', COALESCE(u.lname, '')) AS provider_name
                FROM postnatal_visits v
                JOIN mothers m ON m.mother_id = v.mother_id
                LEFT JOIN users u ON u.user_id = v.provider_id";

        if (!empty($filters['category']) && $filters['category'] !== 'All') {
            $where[] = 'v.visit_type = :category';
            $params[':category'] = $this->visitTypeDb($filters['category']);
        }

        if ($where) {
            $sql .= ' WHERE ' . implode(' AND ', $where);
        }

        $sql .= " ORDER BY v.visit_date DESC, v.visit_id DESC LIMIT {$limit}";

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        $result = [];

        foreach ($stmt->fetchAll() as $row) {
            foreach ([
                'blood_pressure', 'temperature', 'weight', 'pulse_rate',
                'respiratory_rate', 'oxygen_saturation', 'danger_signs'
            ] as $field) {
                $row[$field] = $row[$field] ?? null;
            }

            $row['full_name'] = $this->motherFullName($row);
            $row['visit_type'] = $this->visitTypeLabel($row['visit_type']);
            $row['findings'] = $row['assessment'] ?: ($row['notes'] ?? '');
            $row['status'] = 'Completed';
            $row['visit_date'] = trim(
                $row['visit_date'] . ' ' . ($row['visit_time'] ?? '00:00:00')
            );

            $result[] = $row;
        }

        return $result;
    }

   
public function createAppointment(array $data, ?int $createdBy): int
{
    $timestamp = strtotime($data['appointment_date'] ?? '');

    if ($timestamp === false) {
        throw new InvalidArgumentException(
            'Please enter a valid appointment date.'
        );
    }

    $motherId = (int) ($data['mother_id'] ?? 0);

    if ($motherId <= 0) {
        throw new InvalidArgumentException(
            'Please select a valid patient.'
        );
    }

    $status = strtolower(trim($data['status'] ?? 'scheduled'));

    $allowedStatuses = [
        'scheduled',
        'confirmed',
        'completed',
        'cancelled',
        'missed',
        'rescheduled'
    ];

    if (!in_array($status, $allowedStatuses, true)) {
        $status = 'scheduled';
    }

    $source = strtolower(
        trim($data['appointment_source'] ?? 'scheduled')
    );

    if (!in_array($source, ['scheduled', 'walk_in'], true)) {
        $source = 'scheduled';
    }

    $visitType = trim($data['visit_type'] ?? '');

    $pdo = $this->db();

    $stmt = $pdo->prepare(
        'INSERT INTO appointments
         (
            mother_id,
            provider_id,
            appointment_date,
            appointment_time,
            appointment_type,
            appointment_source,
            reason,
            status,
            notes,
            created_at,
            updated_at
         )
         VALUES
         (
            :mother_id,
            :provider_id,
            :appointment_date,
            :appointment_time,
            :appointment_type,
            :appointment_source,
            :reason,
            :status,
            :notes,
            NOW(),
            NOW()
         )'
    );

    $stmt->execute([
        ':mother_id' => $motherId,
        ':provider_id' => $createdBy,
        ':appointment_date' => date('Y-m-d', $timestamp),
        ':appointment_time' => date('H:i:s', $timestamp),
        ':appointment_type' => $this->appointmentTypeDb($visitType),
        ':appointment_source' => $source,
        ':reason' => $visitType,
        ':status' => $status,
        ':notes' => trim($data['notes'] ?? '')
    ]);

    return (int) $pdo->lastInsertId();
}


    public function getAppointmentsForMonth(
        int $year,
        int $month,
        string $statusFilter = ''
    ): array {
        $month = max(1, min($month, 12));
        $year = max(2000, min($year, 2100));

        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-d', strtotime($start . ' +1 month'));

        $allowedFilters = ['overdue', 'due_today', 'missed', 'upcoming'];

        if (!in_array($statusFilter, $allowedFilters, true)) {
            $statusFilter = '';
        }

        $where = [];
        $params = [];

        if ($statusFilter === '') {
            $where[] = 'a.appointment_date >= :start_date';
            $where[] = 'a.appointment_date < :end_date';

            $params[':start_date'] = $start;
            $params[':end_date'] = $end;
        }

        switch ($statusFilter) {
            case 'overdue':
                $where[] = "a.appointment_date < CURDATE()
                    AND a.status = 'scheduled'";
                break;

            case 'due_today':
                $where[] = "a.appointment_date = CURDATE()
                    AND a.status = 'scheduled'";
                break;

            case 'missed':
                $where[] = "a.status = 'missed'";
                break;

            case 'upcoming':
                $where[] = "a.appointment_date > CURDATE()
                    AND a.status = 'scheduled'";
                break;
        }

        $sql = 'SELECT
                    a.*,
                    m.patient_id,
                    m.fname,
                    m.mname,
                    m.lname,
                    m.barangay,
                    m.contact_number
                FROM appointments a
                JOIN mothers m ON m.mother_id = a.mother_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY
                    a.appointment_date ASC,
                    a.appointment_time ASC';

        $stmt = $this->db()->prepare($sql);
        $stmt->execute($params);

        $result = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['full_name'] = $this->motherFullName($row);
            $row['appointment_date'] = trim(
                $row['appointment_date'] . ' ' . ($row['appointment_time'] ?? '')
            );
            $row['visit_type'] = $this->appointmentTypeLabel(
                $row['appointment_type']
            );
            $row['status'] = $this->appointmentStatusLabel($row['status']);
            $row['location'] = '';

            $result[] = $row;
        }

        return $result;
    }
    
    

    public function getHealthcareWorkers(): array
    {
        $stmt = $this->db()->query("SELECT user_id, fname, lname, role FROM users WHERE LOWER(role) IN ('nurse', 'midwife', 'bhw') ORDER BY fname, lname");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as &$row) {
            $row['worker_name'] = trim(($row['fname'] ?? '') . ' ' . ($row['lname'] ?? ''));
        }
        unset($row);
        return $rows;
    }

    public function getWorkerSchedules(int $year, int $month): array
    {
        $start = sprintf('%04d-%02d-01', $year, $month);
        $end = date('Y-m-d', strtotime($start . ' +1 month'));
        $stmt = $this->db()->prepare("SELECT s.*, u.role, CONCAT_WS(' ', u.fname, u.lname) AS worker_name FROM worker_schedules s JOIN users u ON u.user_id = s.worker_id WHERE s.duty_date >= :start AND s.duty_date < :end ORDER BY s.duty_date, s.start_time, u.fname");
        $stmt->execute([':start' => $start, ':end' => $end]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveWorkerSchedule(array $data, int $actorId): void
    {
        $id = (int)($data['schedule_id'] ?? 0);
        $workerId = (int)($data['worker_id'] ?? 0);
        $date = trim((string)($data['duty_date'] ?? ''));
        $start = trim((string)($data['start_time'] ?? ''));
        $end = trim((string)($data['end_time'] ?? ''));
        $location = trim((string)($data['location'] ?? ''));
        $dateObj = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($workerId < 1 || !$dateObj || $dateObj->format('Y-m-d') !== $date || !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $start) || !preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $end) || $start >= $end || $location === '' || mb_strlen($location) > 200) {
            throw new InvalidArgumentException('Enter a valid worker, date, time range, and duty location.');
        }
        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $worker = $pdo->prepare("SELECT user_id FROM users WHERE user_id = :id AND LOWER(role) IN ('nurse', 'midwife', 'bhw') FOR UPDATE");
            $worker->execute([':id' => $workerId]);
            if (!$worker->fetchColumn()) {
                throw new InvalidArgumentException('Select a valid healthcare worker.');
            }
            if ($id > 0) {
                $existing = $pdo->prepare('SELECT schedule_id FROM worker_schedules WHERE schedule_id = :id FOR UPDATE');
                $existing->execute([':id' => $id]);
                if (!$existing->fetchColumn()) {
                    throw new InvalidArgumentException('Schedule not found.');
                }
            }
            $conflict = $pdo->prepare('SELECT schedule_id FROM worker_schedules WHERE worker_id = :worker AND duty_date = :date AND start_time < :end_time AND end_time > :start_time AND schedule_id <> :id LIMIT 1');
            $conflict->execute([':worker' => $workerId, ':date' => $date, ':start_time' => $start, ':end_time' => $end, ':id' => $id]);
            if ($conflict->fetchColumn()) {
                throw new InvalidArgumentException('This worker already has an overlapping duty schedule.');
            }
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE worker_schedules SET worker_id=:worker, duty_date=:date, start_time=:start_time, end_time=:end_time, location=:location, updated_by=:actor WHERE schedule_id=:id');
                $stmt->execute([':worker'=>$workerId, ':date'=>$date, ':start_time'=>$start, ':end_time'=>$end, ':location'=>$location, ':actor'=>$actorId, ':id'=>$id]);
            } else {
                $stmt = $pdo->prepare('INSERT INTO worker_schedules (worker_id,duty_date,start_time,end_time,location,created_by,updated_by) VALUES (:worker,:date,:start_time,:end_time,:location,:actor,:updated_by)');
                $stmt->execute([':worker'=>$workerId, ':date'=>$date, ':start_time'=>$start, ':end_time'=>$end, ':location'=>$location, ':actor'=>$actorId, ':updated_by'=>$actorId]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    }

    public function deleteWorkerSchedule(int $id): void
    {
        if ($id < 1) throw new InvalidArgumentException('Invalid schedule.');
        $stmt = $this->db()->prepare('DELETE FROM worker_schedules WHERE schedule_id = :id');
        $stmt->execute([':id' => $id]);
        if ($stmt->rowCount() === 0) throw new InvalidArgumentException('Schedule not found.');
    }

public function getMcpServiceRecords(int $motherId): array
{
    if ($motherId <= 0) {
        throw new InvalidArgumentException('Invalid mother ID.');
    }

    $stmt = $this->db()->prepare(
        "SELECT
            s.record_id,
            s.mother_id,
            s.service_code,
            s.service_status,
            s.service_date,
            s.provider_id,
            s.notes,
            s.created_at,
            s.updated_at,
            CONCAT_WS(' ', u.fname, u.lname) AS provider_name
         FROM mcp_service_records s
         LEFT JOIN users u ON u.user_id = s.provider_id
         WHERE s.mother_id = :mother_id
         ORDER BY s.service_code ASC"
    );

    $stmt->execute([
        ':mother_id' => $motherId
    ]);

    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

public function saveMcpService(
    int $motherId,
    string $serviceCode,
    string $status,
    ?string $serviceDate,
    ?string $notes,
    int $providerId
): void {
    $allowedServices = [
        'prenatal_consultation',
        'prenatal_screening',
        'prenatal_supplements',
        'prenatal_vaccination',
        'prenatal_diagnostics',
        'delivery_care',
        'postpartum_followup',
        'postpartum_supplements',
        'family_planning',
        'lactation_support',
        'nutrition_counseling',
        'mental_health_screening',
        'emergency_stabilization',
        'emergency_referral'
    ];

    if ($motherId <= 0 || $providerId <= 0) {
        throw new InvalidArgumentException('Invalid mother or healthcare worker.');
    }

    if (!in_array($serviceCode, $allowedServices, true)) {
        throw new InvalidArgumentException('Invalid MCP service.');
    }

    if (!in_array($status, ['availed', 'pending', 'not_applicable'], true)) {
        throw new InvalidArgumentException('Invalid service status.');
    }

    if ($status === 'availed') {
        if (!$serviceDate) {
            throw new InvalidArgumentException('Service date is required.');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $serviceDate);

        if (!$date || $date->format('Y-m-d') !== $serviceDate) {
            throw new InvalidArgumentException('Invalid service date.');
        }

        if ($serviceDate > date('Y-m-d')) {
            throw new InvalidArgumentException('Service date cannot be in the future.');
        }
    } else {
        $serviceDate = null;
    }

    $pdo = $this->db();
    $pdo->beginTransaction();

    try {
        $mother = $pdo->prepare(
            "SELECT mother_id FROM mothers WHERE mother_id = :mother_id LIMIT 1"
        );

        $mother->execute([
            ':mother_id' => $motherId
        ]);

        if (!$mother->fetchColumn()) {
            throw new InvalidArgumentException('Mother record not found.');
        }

        $existing = $pdo->prepare(
            "SELECT record_id, service_status
             FROM mcp_service_records
             WHERE mother_id = :mother_id
               AND service_code = :service_code
             FOR UPDATE"
        );

        $existing->execute([
            ':mother_id' => $motherId,
            ':service_code' => $serviceCode
        ]);

        $previous = $existing->fetch(PDO::FETCH_ASSOC);

        if ($previous) {
            $recordId = (int)$previous['record_id'];
            $oldStatus = $previous['service_status'];

            $save = $pdo->prepare(
                "UPDATE mcp_service_records
                 SET service_status = :status,
                     service_date = :service_date,
                     provider_id = :provider_id,
                     notes = :notes,
                     updated_at = NOW()
                 WHERE record_id = :record_id"
            );

            $save->execute([
                ':status' => $status,
                ':service_date' => $serviceDate,
                ':provider_id' => $providerId,
                ':notes' => $notes,
                ':record_id' => $recordId
            ]);
        } else {
            $oldStatus = null;

            $save = $pdo->prepare(
                "INSERT INTO mcp_service_records
                 (mother_id, service_code, service_status,
                  service_date, provider_id, notes)
                 VALUES
                 (:mother_id, :service_code, :status,
                  :service_date, :provider_id, :notes)"
            );

            $save->execute([
                ':mother_id' => $motherId,
                ':service_code' => $serviceCode,
                ':status' => $status,
                ':service_date' => $serviceDate,
                ':provider_id' => $providerId,
                ':notes' => $notes
            ]);

            $recordId = (int)$pdo->lastInsertId();
        }

        $history = $pdo->prepare(
            "INSERT INTO mcp_service_history
             (record_id, mother_id, service_code,
              old_status, new_status, service_date,
              changed_by, notes)
             VALUES
             (:record_id, :mother_id, :service_code,
              :old_status, :new_status, :service_date,
              :changed_by, :notes)"
        );

        $history->execute([
            ':record_id' => $recordId,
            ':mother_id' => $motherId,
            ':service_code' => $serviceCode,
            ':old_status' => $oldStatus,
            ':new_status' => $status,
            ':service_date' => $serviceDate,
            ':changed_by' => $providerId,
            ':notes' => $notes
        ]);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $e;
    }
}


  
public function getMcpRecords(int $limit = 100): array
{
    $limit = max(1, min($limit, 200));

    $sql = "
        SELECT
            m.mother_id,
            m.patient_id,
            m.fname,
            m.mname,
            m.lname,
            m.prenatal_visits,
            (
                SELECT d.delivery_location
                FROM deliveries d
                WHERE d.mother_id = m.mother_id
                ORDER BY d.delivery_date DESC, d.delivery_id DESC
                LIMIT 1
            ) AS delivery_facility,
            (
                SELECT COUNT(*)
                FROM postnatal_visits v
                WHERE v.mother_id = m.mother_id
            ) AS postnatal_visits,
            (
                SELECT n.care_status
                FROM newborns n
                WHERE n.mother_id = m.mother_id
                ORDER BY n.newborn_id DESC
                LIMIT 1
            ) AS newborn_care_status,
            (
                SELECT COUNT(*)
                FROM mcp_service_records s
                WHERE s.mother_id = m.mother_id
                  AND s.service_status = 'availed'
            ) AS services_availed,
            (
                SELECT COUNT(*)
                FROM mcp_service_records s
                WHERE s.mother_id = m.mother_id
            ) AS services_recorded,
            (
                SELECT COUNT(*)
                FROM mcp_service_records s
                WHERE s.mother_id = m.mother_id
                  AND s.service_status = 'pending'
            ) AS services_pending,
            (
                SELECT COUNT(*)
                FROM mcp_service_records s
                WHERE s.mother_id = m.mother_id
                  AND s.service_status = 'not_applicable'
            ) AS services_not_applicable
        FROM mothers m
        ORDER BY m.created_at DESC, m.mother_id DESC
        LIMIT {$limit}
    ";

    $rows = $this->db()->query($sql)->fetchAll(PDO::FETCH_ASSOC);

    foreach ($rows as &$row) {
        $row['full_name'] = $this->motherFullName($row);
        $row['claim_status'] = 'Not Assessed';
        $row['services_availed'] = (int)$row['services_availed'];
        $row['services_recorded'] = (int)$row['services_recorded'];
        $row['services_not_applicable'] = (int)$row['services_not_applicable'];
        $row['services_pending'] = max(0, 14 - $row['services_availed'] - $row['services_not_applicable']);
        $applicableServices = $row['services_availed'] + $row['services_pending'];
        $row['mcp_overall_status'] = $applicableServices > 0
            ? ($row['services_availed'] >= $applicableServices ? 'Completed' : ($row['services_availed'] > 0 ? 'In Progress' : 'Pending'))
            : 'Pending';
        $row['prenatal_visits'] = (int)$row['prenatal_visits'];
        $row['postnatal_visits'] = (int)$row['postnatal_visits'];
        $row['newborn_care_status'] = $row['newborn_care_status'] ?? 'pending';
    }

    unset($row);

    return $rows;
}


    /**
     * Reports for a healthcare worker, restricted to the worker's assigned barangay.
     * Dates are inclusive YYYY-MM-DD values.
     */
    public function getWorkerReportData(int $workerId, string $startDate, string $endDate): array
    {
        $pdo = $this->db();
        $scope = "LOWER(TRIM(REPLACE(wu.area, ' Health Center', ''))) = LOWER(TRIM(m.barangay))";
        $base = "FROM mothers m INNER JOIN users wu ON wu.user_id = :worker_id
                 AND wu.role IN ('nurse','midwife','bhw','midwife_nurse')
                 AND wu.status = 'active' AND $scope";
        $params = [':worker_id' => $workerId, ':start_date' => $startDate, ':end_exclusive' => date('Y-m-d', strtotime($endDate . ' +1 day'))];

        $patientStmt = $pdo->prepare("SELECT COUNT(*) $base WHERE m.created_at >= :start_date AND m.created_at < :end_exclusive");
        $patientStmt->execute($params);
        $newPatients = (int) $patientStmt->fetchColumn();

        $consultStmt = $pdo->prepare("SELECT COUNT(*) FROM postnatal_visits v INNER JOIN mothers m ON m.mother_id = v.mother_id
            INNER JOIN users wu ON wu.user_id = :worker_id AND wu.role IN ('nurse','midwife','bhw','midwife_nurse') AND wu.status = 'active'
            AND LOWER(TRIM(REPLACE(wu.area, ' Health Center', ''))) = LOWER(TRIM(m.barangay))
            WHERE v.visit_date >= :start_date AND v.visit_date < :end_exclusive");
        $consultStmt->execute($params);
        $consultations = (int) $consultStmt->fetchColumn();

        $appointmentStmt = $pdo->prepare("SELECT a.status, COUNT(*) AS total FROM appointments a
            INNER JOIN mothers m ON m.mother_id = a.mother_id
            INNER JOIN users wu ON wu.user_id = :worker_id AND wu.role IN ('nurse','midwife','bhw','midwife_nurse') AND wu.status = 'active'
            AND LOWER(TRIM(REPLACE(wu.area, ' Health Center', ''))) = LOWER(TRIM(m.barangay))
            WHERE a.appointment_date >= :start_date AND a.appointment_date < :end_exclusive GROUP BY a.status");
        $appointmentStmt->execute($params);
        $appointments = ['scheduled' => 0, 'completed' => 0, 'missed' => 0, 'cancelled' => 0];
        foreach ($appointmentStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $appointments[(string) $row['status']] = (int) $row['total'];
        }

        $serviceStmt = $pdo->prepare("SELECT s.service_status, COUNT(*) AS total FROM mcp_service_records s
            INNER JOIN mothers m ON m.mother_id = s.mother_id
            INNER JOIN users wu ON wu.user_id = :worker_id AND wu.role IN ('nurse','midwife','bhw','midwife_nurse') AND wu.status = 'active'
            AND LOWER(TRIM(REPLACE(wu.area, ' Health Center', ''))) = LOWER(TRIM(m.barangay))
            WHERE COALESCE(s.service_date, DATE(s.updated_at)) >= :start_date
              AND COALESCE(s.service_date, DATE(s.updated_at)) < :end_exclusive
            GROUP BY s.service_status");
        $serviceStmt->execute($params);
        $services = ['availed' => 0, 'pending' => 0, 'not_applicable' => 0];
        foreach ($serviceStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $services[(string) $row['service_status']] = (int) $row['total'];
        }

        $patientRowsStmt = $pdo->prepare("SELECT m.patient_id, m.fname, m.lname, m.barangay, m.created_at
            $base WHERE m.created_at >= :start_date AND m.created_at < :end_exclusive ORDER BY m.created_at DESC LIMIT 100");
        $patientRowsStmt->execute($params);

        $consultRowsStmt = $pdo->prepare("SELECT v.visit_date, v.visit_type, v.visit_time, CONCAT_WS(' ', m.fname, m.lname) AS patient_name,
            m.patient_id, CONCAT_WS(' ', p.fname, p.lname) AS provider_name
            FROM postnatal_visits v INNER JOIN mothers m ON m.mother_id = v.mother_id
            LEFT JOIN users p ON p.user_id = v.provider_id
            INNER JOIN users wu ON wu.user_id = :worker_id AND wu.role IN ('nurse','midwife','bhw','midwife_nurse') AND wu.status = 'active'
            AND LOWER(TRIM(REPLACE(wu.area, ' Health Center', ''))) = LOWER(TRIM(m.barangay))
            WHERE v.visit_date >= :start_date AND v.visit_date < :end_exclusive ORDER BY v.visit_date DESC, v.visit_time DESC LIMIT 100");
        $consultRowsStmt->execute($params);

        return [
            'new_patients' => $newPatients,
            'consultations' => $consultations,
            'appointments' => $appointments,
            'services' => $services,
            'patient_rows' => $patientRowsStmt->fetchAll(PDO::FETCH_ASSOC),
            'consultation_rows' => $consultRowsStmt->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    public function getReportStats(): array
    {
        $pdo = $this->db();

        $totalMothers = (int)$pdo->query(
            'SELECT COUNT(*) FROM mothers'
        )->fetchColumn();

        $completed = (int)$pdo->query(
            "SELECT COUNT(*) FROM mothers m
             WHERE (
                 SELECT COUNT(*)
                 FROM postnatal_visits v
                 WHERE v.mother_id = m.mother_id
             ) >= 2"
        )->fetchColumn();

        $pending = max(0, $totalMothers - $completed);
        $rate = $totalMothers
            ? round(($completed / $totalMothers) * 100, 1)
            : 0;

        return [
            'completed_claims' => $completed,
            'pending_claims' => $pending,
            'compliance' => [
                [
                    'label' => 'Registered Mothers',
                    'value' => 100,
                    'class' => 'blue',
                ],
                [
                    'label' => 'At least 2 Postnatal Visits',
                    'value' => $rate,
                    'class' => 'blue',
                ],
            ],
        ];
    }

    public function getNewborns(int $limit = 100): array
    {
        $pdo = $this->db();

        $stmt = $pdo->prepare(
            'SELECT n.*,
                    m.patient_id,
                    m.fname AS mother_fname,
                    m.mname AS mother_mname,
                    m.lname AS mother_lname
             FROM newborns n
             INNER JOIN mothers m ON m.mother_id = n.mother_id
             ORDER BY n.newborn_id DESC
             LIMIT :limit'
        );

        $stmt->bindValue(':limit', max(1, min($limit, 500)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public function getNewbornById(int $newbornId): ?array
    {
        $pdo = $this->db();

        $stmt = $pdo->prepare(
            'SELECT n.*,
                    m.patient_id,
                    m.fname AS mother_fname,
                    m.mname AS mother_mname,
                    m.lname AS mother_lname
             FROM newborns n
             INNER JOIN mothers m ON m.mother_id = n.mother_id
             WHERE n.newborn_id = :newborn_id
             LIMIT 1'
        );

        $stmt->execute([
            'newborn_id' => $newbornId,
        ]);

        $newborn = $stmt->fetch();

        return $newborn ?: null;
    }

    public function updateNewborn(int $newbornId, array $data): bool
    {
        $pdo = $this->db();

        $sex = $data['sex'] ?? 'unknown';
        $careStatus = $data['care_status'] ?? 'pending';

        if (!in_array($sex, ['male', 'female', 'unknown'], true)) {
            throw new InvalidArgumentException('Please select a valid newborn sex.');
        }

        if (!in_array($careStatus, ['pending', 'in_progress', 'completed'], true)) {
            throw new InvalidArgumentException('Please select a valid newborn care status.');
        }

        $weight = ($data['birth_weight'] ?? '') !== ''
            ? filter_var($data['birth_weight'], FILTER_VALIDATE_FLOAT)
            : null;

        $length = ($data['birth_length'] ?? '') !== ''
            ? filter_var($data['birth_length'], FILTER_VALIDATE_FLOAT)
            : null;

        if ($weight === false || ($weight !== null && ($weight <= 0 || $weight > 10))) {
            throw new InvalidArgumentException('Birth weight must be greater than 0 and no more than 10 kg.');
        }

        if ($length === false || ($length !== null && ($length <= 0 || $length > 100))) {
            throw new InvalidArgumentException('Birth length must be greater than 0 and no more than 100 cm.');
        }

        $stmt = $pdo->prepare(
            'UPDATE newborns
             SET fname = :fname,
                 sex = :sex,
                 birth_date = :birth_date,
                 birth_time = :birth_time,
                 birth_weight = :birth_weight,
                 birth_length = :birth_length,
                 feeding_method = :feeding_method,
                 care_status = :care_status,
                 notes = :notes,
                 updated_at = CURRENT_TIMESTAMP
             WHERE newborn_id = :newborn_id'
        );

        return $stmt->execute([
            'fname' => trim($data['fname'] ?? '') ?: null,
            'sex' => $sex,
            'birth_date' => ($data['birth_date'] ?? '') ?: null,
            'birth_time' => ($data['birth_time'] ?? '') ?: null,
            'birth_weight' => $weight,
            'birth_length' => $length,
            'feeding_method' => trim($data['feeding_method'] ?? '') ?: null,
            'care_status' => $careStatus,
            'notes' => trim($data['notes'] ?? '') ?: null,
            'newborn_id' => $newbornId,
        ]);
    }

    public function createNewborn(int $motherId, array $data): int
    {
        $pdo = $this->db();

        $motherStmt = $pdo->prepare(
            'SELECT mother_id
             FROM mothers
             WHERE mother_id = :mother_id
             LIMIT 1'
        );

        $motherStmt->execute([
            'mother_id' => $motherId,
        ]);

        if (!$motherStmt->fetch()) {
            throw new InvalidArgumentException('The selected mother record was not found.');
        }

        $fname = trim($data['fname'] ?? '');

        if ($fname === '') {
            throw new InvalidArgumentException('Newborn name is required.');
        }

        $sex = $data['sex'] ?? 'unknown';
        $careStatus = $data['care_status'] ?? 'pending';

        if (!in_array($sex, ['male', 'female', 'unknown'], true)) {
            throw new InvalidArgumentException('Please select a valid newborn sex.');
        }

        if (!in_array($careStatus, ['pending', 'in_progress', 'completed'], true)) {
            throw new InvalidArgumentException('Please select a valid newborn care status.');
        }

        $weight = ($data['birth_weight'] ?? '') !== ''
            ? filter_var($data['birth_weight'], FILTER_VALIDATE_FLOAT)
            : null;

        $length = ($data['birth_length'] ?? '') !== ''
            ? filter_var($data['birth_length'], FILTER_VALIDATE_FLOAT)
            : null;

        if ($weight === false || ($weight !== null && ($weight <= 0 || $weight > 10))) {
            throw new InvalidArgumentException('Birth weight must be greater than 0 and no more than 10 kg.');
        }

        if ($length === false || ($length !== null && ($length <= 0 || $length > 100))) {
            throw new InvalidArgumentException('Birth length must be greater than 0 and no more than 100 cm.');
        }

        $deliveryStmt = $pdo->prepare(
            'SELECT delivery_id
             FROM deliveries
             WHERE mother_id = :mother_id
             ORDER BY delivery_date DESC, delivery_id DESC
             LIMIT 1'
        );

        $deliveryStmt->execute([
            'mother_id' => $motherId,
        ]);

        $deliveryId = $deliveryStmt->fetchColumn();

        $stmt = $pdo->prepare(
            'INSERT INTO newborns (
                mother_id, delivery_id, fname, sex, birth_date, birth_time,
                birth_weight, birth_length, feeding_method, care_status,
                notes, created_at, updated_at
            ) VALUES (
                :mother_id, :delivery_id, :fname, :sex, :birth_date, :birth_time,
                :birth_weight, :birth_length, :feeding_method, :care_status,
                :notes, NOW(), NOW()
            )'
        );

        $stmt->execute([
            'mother_id' => $motherId,
            'delivery_id' => $deliveryId ?: null,
            'fname' => $fname,
            'sex' => $sex,
            'birth_date' => ($data['birth_date'] ?? '') ?: null,
            'birth_time' => ($data['birth_time'] ?? '') ?: null,
            'birth_weight' => $weight,
            'birth_length' => $length,
            'feeding_method' => trim($data['feeding_method'] ?? '') ?: null,
            'care_status' => $careStatus,
            'notes' => trim($data['notes'] ?? '') ?: null,
        ]);

        return (int)$pdo->lastInsertId();
    }
    public function getConsultationRequests(): array
{
    $stmt = $this->db()->prepare(
        "SELECT
            a.appointment_id,
            a.mother_id,
            a.provider_id,
            a.appointment_date,
            a.appointment_time,
            a.appointment_type,
            a.reason,
            a.status,
            a.notes,
            a.confirmed_by,
            a.confirmed_at,
            m.patient_id,
            m.fname,
            m.mname,
            m.lname,
            m.barangay,
            m.contact_number,
            CONCAT_WS(' ', u.fname, u.lname) AS provider_name,
            CONCAT_WS(' ', c.fname, c.lname) AS confirmed_by_name
         FROM appointments a
         INNER JOIN mothers m
            ON m.mother_id = a.mother_id
         LEFT JOIN users u
            ON u.user_id = a.provider_id
         LEFT JOIN users c
            ON c.user_id = a.confirmed_by
         WHERE a.appointment_type = 'consultation'
         ORDER BY
            CASE WHEN a.status = 'scheduled' THEN 0 ELSE 1 END,
            a.appointment_date DESC,
            a.appointment_time DESC"
    );

    $stmt->execute();

    $results = [];

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $row['full_name'] = $this->motherFullName($row);
        $results[] = $row;
    }

    return $results;
}

public function confirmConsultationRequest(
    int $appointmentId,
    int $confirmedBy
): bool {
    if ($appointmentId <= 0 || $confirmedBy <= 0) {
        return false;
    }

    $stmt = $this->db()->prepare(
        "UPDATE appointments
         SET
            status = 'confirmed',
            confirmed_by = :confirmed_by,
            confirmed_at = NOW(),
            updated_at = NOW()
         WHERE appointment_id = :appointment_id
           AND appointment_type = 'consultation'
           AND status = 'scheduled'"
    );

    $stmt->execute([
        ':confirmed_by' => $confirmedBy,
        ':appointment_id' => $appointmentId
    ]);

    return $stmt->rowCount() === 1;
}

    public function saveMedicalRecord(
        int $motherId,
        string $recordType,
        string $description,
        array $fileDetails,
        string $uploadedByRole,
        ?int $uploadedById
    ): int {
        $allowedRoles = ['mother', 'worker', 'doctor'];
        $allowedTypes = [
            'Laboratory Result',
            'Ultrasound',
            'Prescription',
            'Medical Certificate',
            'Other'
        ];

        if ($motherId < 1 || !in_array($uploadedByRole, $allowedRoles, true)) {
            throw new InvalidArgumentException('Invalid mother or uploader role.');
        }

        if (!in_array($recordType, $allowedTypes, true)) {
            throw new InvalidArgumentException('Invalid medical document type.');
        }

        if (mb_strlen($description) > 5000) {
            throw new InvalidArgumentException('Document description is too long.');
        }

        foreach (['original_filename', 'stored_filename', 'mime_type', 'file_size'] as $key) {
            if (!array_key_exists($key, $fileDetails)) {
                throw new InvalidArgumentException('Incomplete medical document information.');
            }
        }

        $originalFilename = (string)$fileDetails['original_filename'];
        $storedFilename = (string)$fileDetails['stored_filename'];
        $mimeType = (string)$fileDetails['mime_type'];
        $fileSize = (int)$fileDetails['file_size'];

        if (
            $originalFilename === '' || strlen($originalFilename) > 255 ||
            !preg_match('/^[a-f0-9]{48}\.(jpg|jpeg|png|pdf)$/', $storedFilename) ||
            !in_array($mimeType, ['image/jpeg', 'image/png', 'application/pdf'], true) ||
            $fileSize < 1 || $fileSize > 10485760
        ) {
            throw new InvalidArgumentException('Invalid medical document metadata.');
        }

        $pdo = $this->db();
        $exists = $pdo->prepare('SELECT mother_id FROM mothers WHERE mother_id = :mother_id LIMIT 1');
        $exists->execute([':mother_id' => $motherId]);

        if (!$exists->fetchColumn()) {
            throw new InvalidArgumentException('Mother record not found.');
        }

        $stmt = $pdo->prepare(
            'INSERT INTO mother_medical_records (
                mother_id, record_type, description, original_filename,
                stored_filename, mime_type, file_size, uploaded_by_role, uploaded_by_id
            ) VALUES (
                :mother_id, :record_type, :description, :original_filename,
                :stored_filename, :mime_type, :file_size, :uploaded_by_role, :uploaded_by_id
            )'
        );

        $stmt->execute([
            ':mother_id' => $motherId,
            ':record_type' => $recordType,
            ':description' => trim($description) ?: null,
            ':original_filename' => $originalFilename,
            ':stored_filename' => $storedFilename,
            ':mime_type' => $mimeType,
            ':file_size' => $fileSize,
            ':uploaded_by_role' => $uploadedByRole,
            ':uploaded_by_id' => $uploadedById
        ]);

        return (int)$pdo->lastInsertId();
    }

    public function getMotherMedicalRecords(int $motherId): array
    {
        if ($motherId < 1) {
            return [];
        }

        $stmt = $this->db()->prepare(
            'SELECT record_id, mother_id, record_type, description,
                    original_filename, mime_type, file_size,
                    uploaded_by_role, created_at
             FROM mother_medical_records
             WHERE mother_id = :mother_id
             ORDER BY created_at DESC, record_id DESC'
        );
        $stmt->execute([':mother_id' => $motherId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMedicalRecordById(int $recordId): ?array
    {
        if ($recordId < 1) {
            return null;
        }

        $stmt = $this->db()->prepare(
            'SELECT record_id, mother_id, record_type, description,
                    original_filename, stored_filename, mime_type,
                    file_size, uploaded_by_role, uploaded_by_id, created_at
             FROM mother_medical_records
             WHERE record_id = :record_id LIMIT 1'
        );
        $stmt->execute([':record_id' => $recordId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    public function getNewbornsByMother(int $motherId): array
    {
        if ($motherId < 1) {
            return [];
        }

        $stmt = $this->db()->prepare(
            'SELECT newborn_id, mother_id, fname, sex, birth_date
             FROM newborns
             WHERE mother_id = :mother_id
             ORDER BY birth_date DESC, newborn_id DESC'
        );
        $stmt->execute([':mother_id' => $motherId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getNewbornImmunizations(int $newbornId): array
    {
        if ($newbornId < 1) {
            return [];
        }

        $stmt = $this->db()->prepare(
            "SELECT i.immunization_id, i.newborn_id, i.vaccine_code,
                    i.dose_number, i.status, i.date_administered,
                    i.batch_number, i.provider_id, i.notes,
                    i.created_at, i.updated_at,
                    CONCAT_WS(' ', u.fname, u.lname) AS provider_name
             FROM newborn_immunizations i
             LEFT JOIN users u ON u.user_id = i.provider_id
             WHERE i.newborn_id = :newborn_id
             ORDER BY i.vaccine_code, i.dose_number"
        );
        $stmt->execute([':newborn_id' => $newbornId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function saveNewbornImmunization(
        int $motherId,
        int $newbornId,
        string $vaccineCode,
        int $doseNumber,
        string $status,
        ?string $dateAdministered,
        ?string $batchNumber,
        ?string $notes,
        int $providerId
    ): void {
        $allowedDoses = [
            'bcg' => [1],
            'hepatitis_b' => [1],
            'pentavalent' => [1, 2, 3],
            'opv' => [1, 2, 3],
            'pcv' => [1, 2, 3],
            'ipv' => [1, 2],
            'mmr' => [1, 2]
        ];

        if ($motherId < 1 || $newbornId < 1 || $providerId < 1) {
            throw new InvalidArgumentException('Invalid record information.');
        }

        if (!isset($allowedDoses[$vaccineCode]) ||
            !in_array($doseNumber, $allowedDoses[$vaccineCode], true)) {
            throw new InvalidArgumentException('Invalid vaccine or dose.');
        }

        if (!in_array($status, ['pending', 'administered', 'not_given'], true)) {
            throw new InvalidArgumentException('Invalid immunization status.');
        }

        $batchNumber = $batchNumber !== null ? trim($batchNumber) : null;
        $notes = $notes !== null ? trim($notes) : null;

        if ($status === 'administered') {
            $date = $dateAdministered !== null
                ? DateTimeImmutable::createFromFormat('!Y-m-d', $dateAdministered)
                : false;
            if (!$date || $date->format('Y-m-d') !== $dateAdministered ||
                $dateAdministered > date('Y-m-d')) {
                throw new InvalidArgumentException('Enter a valid administration date.');
            }
        } else {
            $dateAdministered = null;
            $batchNumber = null;
        }

        if (mb_strlen((string)$batchNumber) > 100 || mb_strlen((string)$notes) > 2000) {
            throw new InvalidArgumentException('Batch number or notes are too long.');
        }

        $pdo = $this->db();
        $pdo->beginTransaction();
        try {
            $check = $pdo->prepare(
                'SELECT newborn_id, birth_date FROM newborns
                 WHERE newborn_id = :newborn_id AND mother_id = :mother_id
                 LIMIT 1 FOR UPDATE'
            );
            $check->execute([':newborn_id' => $newbornId, ':mother_id' => $motherId]);
            $newborn = $check->fetch(PDO::FETCH_ASSOC);
            if (!$newborn) {
                throw new InvalidArgumentException('Baby does not belong to the selected mother.');
            }
            if ($status === 'administered' && !empty($newborn['birth_date']) &&
                $dateAdministered < $newborn['birth_date']) {
                throw new InvalidArgumentException('Administration date cannot precede birth date.');
            }

            $provider = $pdo->prepare(
                "SELECT user_id FROM users
                 WHERE user_id = :provider_id
                   AND LOWER(role) IN ('nurse', 'midwife', 'bhw') LIMIT 1"
            );
            $provider->execute([':provider_id' => $providerId]);
            if (!$provider->fetchColumn()) {
                throw new InvalidArgumentException('Invalid healthcare worker.');
            }

            $stmt = $pdo->prepare(
                'INSERT INTO newborn_immunizations
                 (newborn_id, vaccine_code, dose_number, status,
                  date_administered, batch_number, provider_id, notes)
                 VALUES (:newborn_id, :vaccine_code, :dose_number, :status,
                         :date_administered, :batch_number, :provider_id, :notes)
                 ON DUPLICATE KEY UPDATE
                     status = VALUES(status),
                     date_administered = VALUES(date_administered),
                     batch_number = VALUES(batch_number),
                     provider_id = VALUES(provider_id),
                     notes = VALUES(notes),
                     updated_at = CURRENT_TIMESTAMP'
            );
            $stmt->execute([
                ':newborn_id' => $newbornId,
                ':vaccine_code' => $vaccineCode,
                ':dose_number' => $doseNumber,
                ':status' => $status,
                ':date_administered' => $dateAdministered,
                ':batch_number' => $batchNumber ?: null,
                ':provider_id' => $providerId,
                ':notes' => $notes ?: null
            ]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

}
