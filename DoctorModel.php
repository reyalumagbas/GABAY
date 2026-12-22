
<?php

class DoctorModel
{
    private function db(): PDO
    {
        require_once __DIR__ . '/../../config/pdo_v2.php';

        return getGabayV2PDO();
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

    private function appointmentTypeLabel(string $type): string
    {
        return match ($type) {
            'postnatal_visit' => 'Postnatal Visit',
            'follow_up' => 'Follow-up',
            'consultation' => 'Consultation',
            default => 'Other',
        };
    }

    /** Reports for a doctor: patient/service data in their assigned barangay and their own consultations. */
    public function getDoctorReportData(int $doctorId, string $startDate, string $endDate): array
    {
        $pdo = $this->db();
        $params = [':doctor_id' => $doctorId, ':scope_doctor_id' => $doctorId, ':start_date' => $startDate, ':end_exclusive' => date('Y-m-d', strtotime($endDate . ' +1 day'))];
        $scope = "INNER JOIN users du ON du.user_id = :scope_doctor_id AND du.role = 'doctor' AND du.status = 'active'
                  AND LOWER(TRIM(du.area)) = LOWER(TRIM(m.barangay))";

        $patientStmt = $pdo->prepare("SELECT COUNT(*) FROM mothers m $scope
            WHERE m.created_at >= :start_date AND m.created_at < :end_exclusive");
        $patientStmt->execute([':scope_doctor_id' => $doctorId, ':start_date' => $startDate, ':end_exclusive' => $params[':end_exclusive']]);
        $newPatients = (int) $patientStmt->fetchColumn();

        $consultStmt = $pdo->prepare("SELECT COUNT(*) FROM postnatal_visits v INNER JOIN mothers m ON m.mother_id = v.mother_id
            $scope WHERE v.provider_id = :doctor_id AND v.visit_date >= :start_date AND v.visit_date < :end_exclusive");
        $consultStmt->execute($params);
        $consultations = (int) $consultStmt->fetchColumn();

        $appointmentStmt = $pdo->prepare("SELECT a.status, COUNT(*) AS total FROM appointments a
            INNER JOIN mothers m ON m.mother_id = a.mother_id $scope
            WHERE a.provider_id = :doctor_id AND a.appointment_date >= :start_date AND a.appointment_date < :end_exclusive GROUP BY a.status");
        $appointmentStmt->execute($params);
        $appointments = ['scheduled' => 0, 'completed' => 0, 'missed' => 0, 'cancelled' => 0];
        foreach ($appointmentStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $appointments[(string) $row['status']] = (int) $row['total'];
        }

        $serviceStmt = $pdo->prepare("SELECT s.service_status, COUNT(*) AS total FROM mcp_service_records s
            INNER JOIN mothers m ON m.mother_id = s.mother_id $scope
            WHERE COALESCE(s.service_date, DATE(s.updated_at)) >= :start_date
              AND COALESCE(s.service_date, DATE(s.updated_at)) < :end_exclusive
            GROUP BY s.service_status");
        $serviceStmt->execute([':scope_doctor_id' => $doctorId, ':start_date' => $startDate, ':end_exclusive' => $params[':end_exclusive']]);
        $services = ['availed' => 0, 'pending' => 0, 'not_applicable' => 0];
        foreach ($serviceStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $services[(string) $row['service_status']] = (int) $row['total'];
        }

        $patientRowsStmt = $pdo->prepare("SELECT m.patient_id, m.fname, m.lname, m.barangay, m.created_at
            FROM mothers m $scope WHERE m.created_at >= :start_date AND m.created_at < :end_exclusive
            ORDER BY m.created_at DESC LIMIT 100");
        $patientRowsStmt->execute([':scope_doctor_id' => $doctorId, ':start_date' => $startDate, ':end_exclusive' => $params[':end_exclusive']]);

        $consultRowsStmt = $pdo->prepare("SELECT v.visit_date, v.visit_type, v.visit_time, CONCAT_WS(' ', m.fname, m.lname) AS patient_name,
            m.patient_id FROM postnatal_visits v INNER JOIN mothers m ON m.mother_id = v.mother_id $scope
            WHERE v.provider_id = :doctor_id AND v.visit_date >= :start_date AND v.visit_date < :end_exclusive
            ORDER BY v.visit_date DESC, v.visit_time DESC LIMIT 100");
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

    public function getDoctorProfile(int $doctorId): ?array
    {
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
                profile_photo
             FROM users
             WHERE user_id = :user_id
             AND role = 'doctor'
             LIMIT 1"
        );

        $stmt->execute([
            ':user_id' => $doctorId
        ]);

        $doctor = $stmt->fetch(PDO::FETCH_ASSOC);

        return $doctor ?: null;
    }

    public function getDashboardStats(int $doctorId): array
    {
        $pdo = $this->db();

        $stmt = $pdo->prepare(
            "SELECT COUNT(DISTINCT mother_id)
             FROM postnatal_visits
             WHERE provider_id = :doctor_id"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId
        ]);

        $totalPatients = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM postnatal_visits
             WHERE provider_id = :doctor_id"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId
        ]);

        $totalConsultations = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM appointments
             WHERE provider_id = :doctor_id
             AND appointment_date = CURDATE()
             AND status IN ('scheduled', 'confirmed')"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId
        ]);

        $todayAppointments = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM appointments
             WHERE provider_id = :doctor_id
             AND appointment_date > CURDATE()
             AND status IN ('scheduled', 'confirmed')"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId
        ]);

        $upcomingAppointments = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT COUNT(*)
             FROM appointments
             WHERE provider_id = :doctor_id
             AND (
                (
                    appointment_date < CURDATE()
                    AND status = 'scheduled'
                )
                OR status = 'missed'
             )"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId
        ]);

        $followUpsNeeded = (int) $stmt->fetchColumn();

        $stmt = $pdo->prepare(
            "SELECT COUNT(DISTINCT m.mother_id)
             FROM mothers m
             INNER JOIN postnatal_visits own_visit
                ON own_visit.mother_id = m.mother_id
                AND own_visit.provider_id = :doctor_id
             WHERE (
                SELECT COUNT(*)
                FROM postnatal_visits all_visits
                WHERE all_visits.mother_id = m.mother_id
             ) >= 2"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId
        ]);

        $compliantPatients = (int) $stmt->fetchColumn();

        $mcpCompliance = $totalPatients > 0
            ? round(
                ($compliantPatients / $totalPatients) * 100,
                1
            )
            : 0.0;

        return [
            'total_patients' => $totalPatients,
            'total_consultations' => $totalConsultations,
            'today_appointments' => $todayAppointments,
            'upcoming_appointments' => $upcomingAppointments,
            'follow_ups_needed' => $followUpsNeeded,
            'mcp_compliance' => $mcpCompliance
        ];
    }

    public function getTodayAppointments(
        int $doctorId,
        int $limit = 10
    ): array {
        $stmt = $this->db()->prepare(
            "SELECT
                a.appointment_id,
                a.mother_id,
                a.appointment_date,
                a.appointment_time,
                a.appointment_type,
                a.appointment_source,
                a.service_code,
                a.reason,
                a.status,
                a.notes,
                m.patient_id,
                m.fname,
                m.mname,
                m.lname,
                m.contact_number,
                m.barangay
             FROM appointments a
             INNER JOIN mothers m
                ON m.mother_id = a.mother_id
             INNER JOIN users du
                ON du.user_id = a.provider_id
                AND du.role = 'doctor'
                AND du.status = 'active'
                AND LOWER(TRIM(du.area)) = LOWER(TRIM(m.barangay))
             WHERE a.provider_id = :doctor_id
             AND a.appointment_date = CURDATE()
             AND a.status IN ('scheduled', 'confirmed', 'completed', 'missed')
             ORDER BY
                a.appointment_time ASC,
                a.appointment_id ASC"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId
        ]);

        $appointments = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['full_name'] = $this->motherFullName($row);

            $row['appointment_type_label'] =
                $this->appointmentTypeLabel(
                    (string) $row['appointment_type']
                );

            $appointments[] = $row;
        }

        return $appointments;
    }

    public function getUpcomingAppointments(
        int $doctorId,
        int $limit = 10
    ): array {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->prepare(
            "SELECT
                a.appointment_id,
                a.mother_id,
                a.appointment_date,
                a.appointment_time,
                a.appointment_type,
                a.appointment_source,
                a.service_code,
                a.reason,
                a.status,
                a.notes,
                m.patient_id,
                m.fname,
                m.mname,
                m.lname,
                m.contact_number,
                m.barangay
             FROM appointments a
             INNER JOIN mothers m
                ON m.mother_id = a.mother_id
             INNER JOIN users du
                ON du.user_id = a.provider_id
                AND du.role = 'doctor'
                AND du.status = 'active'
                AND LOWER(TRIM(du.area)) = LOWER(TRIM(m.barangay))
             WHERE a.provider_id = :doctor_id
             AND a.appointment_date > CURDATE()
             AND a.status IN ('scheduled', 'confirmed')
             ORDER BY
                a.appointment_date ASC,
                a.appointment_time ASC
             LIMIT {$limit}"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId
        ]);

        $appointments = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['full_name'] = $this->motherFullName($row);

            $row['appointment_type_label'] =
                $this->appointmentTypeLabel(
                    (string) $row['appointment_type']
                );

            $appointments[] = $row;
        }

        return $appointments;
    }

    public function getAppointmentsForMonth(
        int $doctorId,
        int $year,
        int $month
    ): array {
        $year = max(2000, min($year, 2100));
        $month = max(1, min($month, 12));

        $startDate = sprintf(
            '%04d-%02d-01',
            $year,
            $month
        );

        $endDate = date(
            'Y-m-d',
            strtotime($startDate . ' +1 month')
        );

        $stmt = $this->db()->prepare(
            "SELECT
                a.appointment_id,
                a.mother_id,
                a.provider_id,
                a.appointment_date,
                a.appointment_time,
                a.appointment_type,
                a.appointment_source,
                a.service_code,
                a.reason,
                a.status,
                a.notes,
                a.created_at,
                a.updated_at,
                m.patient_id,
                m.fname,
                m.mname,
                m.lname,
                m.contact_number,
                m.barangay
             FROM appointments a
             INNER JOIN mothers m
                ON m.mother_id = a.mother_id
             INNER JOIN users du
                ON du.user_id = a.provider_id
                AND du.role = 'doctor'
                AND du.status = 'active'
                AND LOWER(TRIM(du.area)) = LOWER(TRIM(m.barangay))
             WHERE a.provider_id = :doctor_id
             AND a.appointment_date >= :start_date
             AND a.appointment_date < :end_date
             ORDER BY
                a.appointment_date ASC,
                a.appointment_time ASC,
                a.appointment_id ASC"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId,
            ':start_date' => $startDate,
            ':end_date' => $endDate
        ]);

        $appointments = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['full_name'] = $this->motherFullName($row);

            $row['appointment_type_label'] =
                $this->appointmentTypeLabel(
                    (string) $row['appointment_type']
                );

            $appointments[] = $row;
        }

        return $appointments;
    }

    public function getRecentConsultations(
        int $doctorId,
        int $limit = 10
    ): array {
        $limit = max(1, min($limit, 50));

        $stmt = $this->db()->prepare(
            "SELECT
                v.visit_id,
                v.mother_id,
                v.visit_date,
                v.visit_time,
                v.visit_type,
                v.assessment,
                v.notes,
                m.patient_id,
                m.fname,
                m.mname,
                m.lname,
                m.barangay
             FROM postnatal_visits v
             INNER JOIN mothers m
                ON m.mother_id = v.mother_id
             WHERE v.provider_id = :doctor_id
             ORDER BY
                v.visit_date DESC,
                v.visit_time DESC,
                v.visit_id DESC
             LIMIT {$limit}"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId
        ]);

        $consultations = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['full_name'] = $this->motherFullName($row);

            $row['visit_type_label'] =
                $this->visitTypeLabel(
                    (string) $row['visit_type']
                );

            $consultations[] = $row;
        }

        return $consultations;
    }

    public function getDoctorPatients(
        int $doctorId,
        string $search = '',
        string $patientStatus = 'all',
        string $mcpStatus = 'all',
        string $registrationDate = 'all',
        int $limit = 100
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
                    SELECT MAX(v.visit_date)
                    FROM postnatal_visits v
                    WHERE v.mother_id = m.mother_id
                      AND v.provider_id = :visit_doctor_id
                ) AS last_visit_date,
                (
                    SELECT COUNT(*)
                    FROM postnatal_visits v
                    WHERE v.mother_id = m.mother_id
                      AND v.provider_id = :count_doctor_id
                ) AS doctor_visit_count,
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
            INNER JOIN users du
                ON du.user_id = :doctor_id
                AND du.role = 'doctor'
                AND du.status = 'active'
                AND LOWER(TRIM(du.area)) = LOWER(TRIM(m.barangay))
            LEFT JOIN health_centers hc
                ON hc.health_center_id = m.health_center_id
            WHERE 1 = 1
        ";

        $params = [
            ':doctor_id' => $doctorId,
            ':visit_doctor_id' => $doctorId,
            ':count_doctor_id' => $doctorId
        ];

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

        $sql .= " ORDER BY last_visit_date DESC, m.created_at DESC, m.mother_id DESC LIMIT {$limit} ";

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

    public function getPatient(
        int $doctorId,
        string $patientId
    ): ?array {
        $stmt = $this->db()->prepare(
    "SELECT
        m.*,
        hc.health_center_name
     FROM mothers m

     INNER JOIN users du
        ON du.user_id = :doctor_id
        AND du.role = 'doctor'
        AND du.status = 'active'
        AND LOWER(TRIM(du.area)) =
            LOWER(TRIM(m.barangay))

     LEFT JOIN health_centers hc
        ON hc.health_center_id = m.health_center_id

     WHERE m.patient_id = :patient_id
     LIMIT 1"
);

$stmt->execute([
    ':patient_id' => trim($patientId),
    ':doctor_id' => $doctorId
]);

        $patient = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$patient) {
            return null;
        }

        $patient['full_name'] =
            $this->motherFullName($patient);

        $motherId = (int) $patient['mother_id'];

        $delivery = $this->db()->prepare(
            "SELECT *
             FROM deliveries
             WHERE mother_id = :mother_id
             ORDER BY
                delivery_date DESC,
                delivery_id DESC
             LIMIT 1"
        );

        $delivery->execute([
            ':mother_id' => $motherId
        ]);

        $patient['delivery'] =
            $delivery->fetch(PDO::FETCH_ASSOC) ?: null;

        $newborns = $this->db()->prepare(
            "SELECT *
             FROM newborns
             WHERE mother_id = :mother_id
             ORDER BY newborn_id DESC"
        );

        $newborns->execute([
            ':mother_id' => $motherId
        ]);

        $patient['newborns'] =
            $newborns->fetchAll(PDO::FETCH_ASSOC);

        $visits = $this->db()->prepare(
            "SELECT
                v.*,
                CONCAT(
                    COALESCE(u.fname, ''),
                    ' ',
                    COALESCE(u.lname, '')
                ) AS provider_name
             FROM postnatal_visits v
             LEFT JOIN users u
                ON u.user_id = v.provider_id
             WHERE v.mother_id = :mother_id
             ORDER BY
                v.visit_date DESC,
                v.visit_time DESC,
                v.visit_id DESC"
        );

        $visits->execute([
            ':mother_id' => $motherId
        ]);

        $patient['visits'] =
            $visits->fetchAll(PDO::FETCH_ASSOC);

        $appointments = $this->db()->prepare(
            "SELECT
                a.*,
                CONCAT(
                    COALESCE(u.fname, ''),
                    ' ',
                    COALESCE(u.lname, '')
                ) AS provider_name
             FROM appointments a
             LEFT JOIN users u
                ON u.user_id = a.provider_id
             WHERE a.mother_id = :mother_id
             ORDER BY
                a.appointment_date DESC,
                a.appointment_time DESC,
                a.appointment_id DESC"
        );

        $appointments->execute([
            ':mother_id' => $motherId
        ]);

        $patient['appointments'] =
            $appointments->fetchAll(PDO::FETCH_ASSOC);

        return $patient;
    }

    public function getPatientByMotherId(
        int $doctorId,
        int $motherId
    ): ?array {
        if ($doctorId < 1 || $motherId < 1) {
            return null;
        }

        $stmt = $this->db()->prepare(
            "SELECT
                m.mother_id,
                m.patient_id
             FROM mothers m
             WHERE m.mother_id = :mother_id
             AND EXISTS (
                SELECT 1
                FROM postnatal_visits v
                WHERE v.mother_id = m.mother_id
                AND v.provider_id = :doctor_id
             )
             LIMIT 1"
        );

        $stmt->execute([
            ':mother_id' => $motherId,
            ':doctor_id' => $doctorId
        ]);

        $patient = $stmt->fetch(PDO::FETCH_ASSOC);

        return $patient ?: null;
    }

    public function saveClinicalAssessment(
        int $doctorId,
        string $patientId,
        array $data
    ): int {
        $patientId = trim($patientId);

        if (
            $doctorId < 1 ||
            $patientId === '' ||
            strlen($patientId) > 100
        ) {
            throw new InvalidArgumentException(
                'Invalid doctor or patient.'
            );
        }

        $fields = [
            'clinical_findings',
            'assessment',
            'diagnosis',
            'recommendations',
            'follow_up_instructions'
        ];

        $values = [];

        foreach ($fields as $field) {
            $value = $data[$field] ?? '';

            if (!is_string($value)) {
                throw new InvalidArgumentException(
                    'Invalid clinical assessment data.'
                );
            }

            $value = trim($value);

            if (mb_strlen($value, 'UTF-8') > 10000) {
                throw new InvalidArgumentException(
                    'Clinical entry exceeds the allowed length.'
                );
            }

            $values[$field] = $value;
        }

        if (
            $values['clinical_findings'] === '' ||
            $values['assessment'] === '' ||
            $values['recommendations'] === ''
        ) {
            throw new InvalidArgumentException(
                'Clinical findings, assessment, and recommendations are required.'
            );
        }

        $pdo = $this->db();

        $stmt = $pdo->prepare(
            "INSERT INTO doctor_clinical_assessments (
                patient_id,
                doctor_id,
                clinical_findings,
                assessment,
                diagnosis,
                recommendations,
                follow_up_instructions
             )
             SELECT
                m.patient_id,
                :doctor_id_insert,
                :clinical_findings,
                :assessment,
                :diagnosis,
                :recommendations,
                :follow_up_instructions
             FROM mothers m
             WHERE m.patient_id = :patient_id
             AND EXISTS (
                SELECT 1
                FROM postnatal_visits v
                WHERE v.mother_id = m.mother_id
                AND v.provider_id = :doctor_id_access
             )
             LIMIT 1"
        );

        $stmt->execute([
            ':patient_id' => $patientId,
            ':doctor_id_insert' => (string) $doctorId,
            ':doctor_id_access' => $doctorId,
            ':clinical_findings' => $values['clinical_findings'],
            ':assessment' => $values['assessment'],
            ':diagnosis' => $values['diagnosis'] !== ''
                ? $values['diagnosis']
                : null,
            ':recommendations' => $values['recommendations'],
            ':follow_up_instructions' =>
                $values['follow_up_instructions'] !== ''
                    ? $values['follow_up_instructions']
                    : null
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new InvalidArgumentException(
                'Patient record is not accessible.'
            );
        }

        return (int) $pdo->lastInsertId();
    }

    public function getClinicalAssessments(
        int $doctorId,
        string $patientId
    ): array {
        $patientId = trim($patientId);

        if (
            $doctorId < 1 ||
            $patientId === '' ||
            strlen($patientId) > 100
        ) {
            return [];
        }

        $stmt = $this->db()->prepare(
            "SELECT
                a.id,
                a.patient_id,
                a.doctor_id,
                a.clinical_findings,
                a.assessment,
                a.diagnosis,
                a.recommendations,
                a.follow_up_instructions,
                a.created_at,
                a.updated_at,
                CONCAT_WS(' ', u.fname, u.lname) AS doctor_name
             FROM doctor_clinical_assessments a
             LEFT JOIN users u
                ON u.user_id = CAST(a.doctor_id AS UNSIGNED)
                AND u.role = 'doctor'
             WHERE a.patient_id = :patient_id
             AND EXISTS (
                SELECT 1
                FROM mothers m
                INNER JOIN postnatal_visits v
                    ON v.mother_id = m.mother_id
                WHERE m.patient_id = a.patient_id
                AND v.provider_id = :doctor_id
             )
             ORDER BY
                a.created_at DESC,
                a.id DESC"
        );

        $stmt->execute([
            ':patient_id' => $patientId,
            ':doctor_id' => $doctorId
        ]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getMcpRecords(int $doctorId, int $limit = 100): array
    {
        if ($doctorId <= 0) {
            return [];
        }

        $limit = max(1, min($limit, 200));

        $stmt = $this->db()->prepare(
            "SELECT
                m.mother_id,
                m.patient_id,
                m.fname,
                m.mname,
                m.lname,
                m.barangay,
                (SELECT COUNT(*) FROM postnatal_visits v WHERE v.mother_id = m.mother_id) AS postnatal_visits,
                (SELECT COUNT(*) FROM postnatal_visits v WHERE v.mother_id = m.mother_id AND v.visit_type IN ('day_1', 'day_3')) AS early_visits,
                (SELECT COUNT(*) FROM mcp_service_records s WHERE s.mother_id = m.mother_id AND s.service_status = 'availed') AS services_availed,
                (SELECT COUNT(*) FROM mcp_service_records s WHERE s.mother_id = m.mother_id AND s.service_status = 'pending') AS recorded_pending,
                (SELECT COUNT(*) FROM mcp_service_records s WHERE s.mother_id = m.mother_id AND s.service_status = 'not_applicable') AS services_not_applicable,
                (SELECT COUNT(*) FROM mcp_service_records s WHERE s.mother_id = m.mother_id) AS services_recorded,
                (SELECT MAX(s.updated_at) FROM mcp_service_records s WHERE s.mother_id = m.mother_id) AS last_mcp_update,
                (SELECT MAX(s.updated_at) FROM mcp_service_records s WHERE s.mother_id = m.mother_id) AS updated_at
             FROM mothers m
             INNER JOIN users du
                ON du.user_id = :doctor_id
                AND du.role = 'doctor'
                AND du.status = 'active'
             WHERE (
                LOWER(TRIM(du.area)) = LOWER(TRIM(m.barangay))
                OR EXISTS (
                    SELECT 1 FROM postnatal_visits dv
                    WHERE dv.mother_id = m.mother_id
                    AND dv.provider_id = du.user_id
                )
             )
             ORDER BY m.created_at DESC, m.mother_id DESC
             LIMIT {$limit}"
        );

        $stmt->execute([':doctor_id' => $doctorId]);
        $records = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $row['full_name'] = $this->motherFullName($row);
            $row['postnatal_visits'] = (int) $row['postnatal_visits'];
            $row['early_visits'] = (int) $row['early_visits'];
            $row['services_availed'] = (int) $row['services_availed'];
            $row['services_recorded'] = (int) $row['services_recorded'];
            $row['services_not_applicable'] = (int) $row['services_not_applicable'];
            $row['services_pending'] = max(0, 14 - $row['services_availed'] - $row['services_not_applicable']);
            $applicable = max(0, 14 - $row['services_not_applicable']);
            $percentage = $applicable > 0
                ? round(100 * $row['services_availed'] / $applicable, 1)
                : 0.0;

            $row['completion_percentage'] = $percentage;
            $row['compliance_percentage'] = $percentage;
            $row['mcp_completion_percentage'] = $percentage;
            $row['claim_status'] = $row['postnatal_visits'] >= 2
                ? 'Ready for Filing'
                : 'Pending Postnatal';
            $row['mcp_overall_status'] = $applicable > 0 && $row['services_availed'] >= $applicable
                ? 'Completed'
                : ($row['services_availed'] > 0 ? 'In Progress' : 'Pending');
            $records[] = $row;
        }

        return $records;
    }

    public function getMonthlyConsultations(
        int $doctorId,
        int $months = 6
    ): array {
        $months = max(1, min($months, 12));

        $start = new DateTime(
            'first day of -' .
            ($months - 1) .
            ' months'
        );

        $start->setTime(0, 0, 0);

        $stmt = $this->db()->prepare(
            "SELECT
                DATE_FORMAT(visit_date, '%Y-%m') AS ym,
                COUNT(*) AS total
             FROM postnatal_visits
             WHERE provider_id = :doctor_id
             AND visit_date >= :start_date
             GROUP BY ym
             ORDER BY ym ASC"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId,
            ':start_date' => $start->format('Y-m-d')
        ]);

        $rows = [];

        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $rows[$row['ym']] = (int) $row['total'];
        }

        $result = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $date = new DateTime(
                'first day of -' . $i . ' months'
            );

            $yearMonth = $date->format('Y-m');

            $result[] = [
                'month' => $date->format('M'),
                'value' => $rows[$yearMonth] ?? 0
            ];
        }

        return $result;
    }

    public function getPendingAppointmentRequests(
        int $limit = 100
    ): array {
        $limit = max(1, min($limit, 200));

        $stmt = $this->db()->prepare(
            "SELECT
                a.appointment_id,
                a.mother_id,
                a.provider_id,
                a.appointment_date,
                a.appointment_time,
                a.appointment_type,
                a.service_code,
                a.reason,
                a.status,
                a.notes,
                m.patient_id,
                m.fname,
                m.mname,
                m.lname,
                m.contact_number,
                m.barangay
             FROM appointments a
             INNER JOIN mothers m
                ON m.mother_id = a.mother_id
             WHERE a.status = 'requested'
             AND a.provider_id IS NULL
             ORDER BY
                a.appointment_date ASC,
                a.appointment_time ASC,
                a.appointment_id ASC
             LIMIT {$limit}"
        );

        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as &$row) {
            $row['full_name'] = $this->motherFullName($row);

            $row['appointment_type_label'] =
                $this->appointmentTypeLabel(
                    (string) $row['appointment_type']
                );
        }

        unset($row);

        return $rows;
    }

    public function confirmAppointmentRequest(
        int $doctorId,
        int $appointmentId
    ): bool {
        if ($doctorId <= 0 || $appointmentId <= 0) {
            return false;
        }

        $stmt = $this->db()->prepare(
            "UPDATE appointments
             SET
                provider_id = :doctor_id,
                status = 'scheduled'
             WHERE appointment_id = :appointment_id
             AND provider_id IS NULL
             AND status = 'requested'"
        );

        $stmt->execute([
            ':doctor_id' => $doctorId,
            ':appointment_id' => $appointmentId
        ]);

        return $stmt->rowCount() === 1;
    }
    
    public function getAppointmentForDoctor(
        int $doctorId,
        int $appointmentId
    ): ?array {
        if ($doctorId <= 0 || $appointmentId <= 0) {
            return null;
        }

        $stmt = $this->db()->prepare(
            "SELECT
                a.appointment_id,
                a.mother_id,
                a.provider_id,
                a.appointment_date,
                a.appointment_time,
                a.appointment_type,
                a.appointment_source,
                a.service_code,
                a.reason,
                a.status,
                a.notes
             FROM appointments a
             INNER JOIN mothers m
                ON m.mother_id = a.mother_id
             INNER JOIN users du
                ON du.user_id = a.provider_id
                AND du.role = 'doctor'
                AND du.status = 'active'
                AND LOWER(TRIM(du.area)) = LOWER(TRIM(m.barangay))
             WHERE a.appointment_id = :appointment_id
             AND a.provider_id = :doctor_id
             LIMIT 1"
        );

        $stmt->execute([
            ':appointment_id' => $appointmentId,
            ':doctor_id' => $doctorId
        ]);

        $appointment = $stmt->fetch(PDO::FETCH_ASSOC);

        return $appointment ?: null;
    }

    public function updateAppointmentStatus(
        int $doctorId,
        int $appointmentId,
        string $status
    ): bool {
        $allowedStatuses = [
            'completed',
            'missed',
            'rescheduled'
        ];

        if (
            $doctorId <= 0 ||
            $appointmentId <= 0 ||
            !in_array($status, $allowedStatuses, true)
        ) {
            return false;
        }

        $stmt = $this->db()->prepare(
            "UPDATE appointments a
             INNER JOIN mothers m
                ON m.mother_id = a.mother_id
             INNER JOIN users du
                ON du.user_id = a.provider_id
                AND du.role = 'doctor'
                AND du.status = 'active'
                AND LOWER(TRIM(du.area)) = LOWER(TRIM(m.barangay))
             SET a.status = :status,
                 a.updated_at = NOW()
             WHERE a.appointment_id = :appointment_id
             AND a.provider_id = :doctor_id
             AND a.status IN ('scheduled', 'confirmed')"
        );

        $stmt->execute([
            ':status' => $status,
            ':appointment_id' => $appointmentId,
            ':doctor_id' => $doctorId
        ]);

        return $stmt->rowCount() === 1;
    }

    /**
     * Reschedule an appointment without deleting its original history.
     * The old appointment is marked rescheduled and a new row is created.
     */
    public function rescheduleAppointment(
        int $doctorId,
        int $appointmentId,
        string $newDateTime
    ): int {
        $timestamp = strtotime($newDateTime);

        if ($doctorId <= 0 || $appointmentId <= 0 || $timestamp === false) {
            throw new InvalidArgumentException('Please provide a valid new appointment date and time.');
        }

        $pdo = $this->db();
        $pdo->beginTransaction();

        try {
            $find = $pdo->prepare(
                "SELECT
                    a.mother_id,
                    a.appointment_type,
                    a.service_code,
                    a.reason,
                    a.notes
                 FROM appointments a
                 INNER JOIN mothers m
                    ON m.mother_id = a.mother_id
                 INNER JOIN users du
                    ON du.user_id = a.provider_id
                    AND du.role = 'doctor'
                    AND du.status = 'active'
                    AND LOWER(TRIM(du.area)) = LOWER(TRIM(m.barangay))
                 WHERE a.appointment_id = :appointment_id
                   AND a.provider_id = :doctor_id
                   AND a.status IN ('scheduled', 'confirmed')
                 LIMIT 1
                 FOR UPDATE"
            );
            $find->execute([
                ':appointment_id' => $appointmentId,
                ':doctor_id' => $doctorId
            ]);
            $original = $find->fetch(PDO::FETCH_ASSOC);

            if (!$original) {
                throw new RuntimeException('This appointment is unavailable or has already been handled.');
            }

            $markOld = $pdo->prepare(
                "UPDATE appointments
                 SET status = 'rescheduled', updated_at = NOW()
                 WHERE appointment_id = :appointment_id
                   AND provider_id = :doctor_id
                   AND status IN ('scheduled', 'confirmed')"
            );
            $markOld->execute([
                ':appointment_id' => $appointmentId,
                ':doctor_id' => $doctorId
            ]);

            if ($markOld->rowCount() !== 1) {
                throw new RuntimeException('The original appointment could not be updated. Please refresh and try again.');
            }

            $insert = $pdo->prepare(
                "INSERT INTO appointments (
                    mother_id,
                    provider_id,
                    appointment_date,
                    appointment_time,
                    appointment_type,
                    appointment_source,
                    service_code,
                    reason,
                    status,
                    notes,
                    created_by,
                    created_at,
                    updated_at
                 ) VALUES (
                    :mother_id,
                    :provider_id,
                    :appointment_date,
                    :appointment_time,
                    :appointment_type,
                    'scheduled',
                    :service_code,
                    :reason,
                    'scheduled',
                    :notes,
                    :created_by,
                    NOW(),
                    NOW()
                 )"
            );
            $insert->execute([
                ':mother_id' => (int) $original['mother_id'],
                ':provider_id' => $doctorId,
                ':appointment_date' => date('Y-m-d', $timestamp),
                ':appointment_time' => date('H:i:s', $timestamp),
                ':appointment_type' => $original['appointment_type'],
                ':service_code' => $original['service_code'],
                ':reason' => $original['reason'],
                ':notes' => $original['notes'],
                ':created_by' => $doctorId
            ]);

            $newAppointmentId = (int) $pdo->lastInsertId();
            $pdo->commit();
            return $newAppointmentId;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

}
