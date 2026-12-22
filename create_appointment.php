
<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Vary: Origin');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

$allowedOrigins = [
    'https://gabaypostnatalcare.site',
    'https://www.gabaypostnatalcare.site'
];

$isAllowed = in_array($origin, $allowedOrigins, true);

if (!$isAllowed && $origin !== '') {
    $parsed = parse_url($origin);

    if (is_array($parsed)) {
        $scheme = $parsed['scheme'] ?? '';
        $host = $parsed['host'] ?? '';

        if (
            $scheme === 'http' &&
            in_array($host, ['localhost', '127.0.0.1'], true)
        ) {
            $isAllowed = true;
        }
    }
}

if ($isAllowed) {
    header('Access-Control-Allow-Origin: ' . $origin);
}

header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept');
header('Access-Control-Max-Age: 600');

function respond(int $code, array $body): void {
    http_response_code($code);
    echo json_encode(
        $body,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if ($origin !== '' && !$isAllowed) {
        respond(403, [
            'success' => false,
            'message' => 'Origin not allowed.'
        ]);
    }

    http_response_code(204);
    exit;
}

if ($origin !== '' && !$isAllowed) {
    respond(403, [
        'success' => false,
        'message' => 'Origin not allowed.'
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    respond(405, [
        'success' => false,
        'message' => 'POST request required.'
    ]);
}

try {
    require_once '../../config/database.php';

    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new RuntimeException('Database unavailable.');
    }

    $headers = function_exists('getallheaders')
        ? getallheaders()
        : [];

    $authorization = '';

    foreach ($headers as $name => $value) {
        if (strtolower($name) === 'authorization') {
            $authorization = trim((string)$value);
            break;
        }
    }

    if (
        $authorization === '' &&
        isset($_SERVER['HTTP_AUTHORIZATION'])
    ) {
        $authorization = trim(
            $_SERVER['HTTP_AUTHORIZATION']
        );
    }

    if (
        $authorization === '' &&
        isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])
    ) {
        $authorization = trim(
            $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        );
    }

    if (
        !preg_match(
            '/^Bearer\s+([a-f0-9]{64})$/i',
            $authorization,
            $matches
        )
    ) {
        respond(401, [
            'success' => false,
            'message' => 'Please log in again.'
        ]);
    }

    $tokenHash = hash('sha256', $matches[1]);

    $stmt = $conn->prepare("
        SELECT ma.mother_id
        FROM mother_api_tokens t
        INNER JOIN mother_accounts ma
            ON ma.mother_account_id = t.mother_account_id
        INNER JOIN mothers m
            ON m.mother_id = ma.mother_id
        WHERE t.token_hash = ?
          AND t.expires_at > NOW()
          AND ma.status = 'active'
          AND m.status = 'active'
        LIMIT 1
    ");

    $stmt->bind_param('s', $tokenHash);
    $stmt->execute();

    $account = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$account) {
        respond(401, [
            'success' => false,
            'message' => 'Session expired. Please log in again.'
        ]);
    }

    $motherId = (int)$account['mother_id'];

    $rawBody = file_get_contents('php://input');

    if ($rawBody === false || trim($rawBody) === '') {
        respond(400, [
            'success' => false,
            'message' => 'Appointment request is empty.'
        ]);
    }

    $data = json_decode($rawBody, true);

    if (
        json_last_error() !== JSON_ERROR_NONE ||
        !is_array($data)
    ) {
        respond(400, [
            'success' => false,
            'message' => 'Invalid JSON request.'
        ]);
    }

    $date = $data['appointment_date'] ?? '';
    $time = $data['appointment_time'] ?? '';
    $type = $data['appointment_type'] ?? '';
    $serviceCode = $data['service_code'] ?? '';
    $reason = $data['reason'] ?? '';

    if (
        !is_string($date) ||
        !is_string($time) ||
        !is_string($type) ||
        !is_string($serviceCode) ||
        !is_string($reason)
    ) {
        respond(400, [
            'success' => false,
            'message' => 'Invalid appointment details.'
        ]);
    }

    $date = trim($date);
    $time = trim($time);
    $type = strtolower(trim($type));
    $serviceCode = strtolower(trim($serviceCode));
    $reason = trim($reason);

    error_log(
        'GABAY appointment request mother_id=' .
        $motherId .
        ' service_code=' .
        $serviceCode .
        ' appointment_type=' .
        $type
    );

    $allowedTypes = [
        'postnatal_visit',
        'follow_up',
        'consultation',
        'vaccination',
        'other'
    ];

    if (!in_array($type, $allowedTypes, true)) {
        respond(400, [
            'success' => false,
            'message' => 'Invalid appointment type.'
        ]);
    }

    $mcpServices = [
        'prenatal_consultation' => 'Prenatal Consultation',
        'prenatal_screening' => 'Prenatal Screening',
        'prenatal_supplements' => 'Prenatal Supplements',
        'prenatal_vaccination' => 'Prenatal Vaccination',
        'prenatal_diagnostics' => 'Prenatal Diagnostics',
        'delivery_care' => 'Delivery Care',
        'postpartum_followup' => 'Postpartum Follow-up',
        'postpartum_supplements' => 'Postpartum Supplements',
        'family_planning' => 'Family Planning',
        'lactation_support' => 'Lactation Support',
        'nutrition_counseling' => 'Nutrition Counseling',
        'mental_health_screening' => 'Mental Health Screening',
        'emergency_stabilization' => 'Emergency Stabilization',
        'emergency_referral' => 'Emergency Referral'
    ];

    if (!array_key_exists($serviceCode, $mcpServices)) {
        error_log(
            'GABAY invalid MCP service_code=' .
            $serviceCode
        );

        respond(400, [
            'success' => false,
            'message' => 'Please select a valid MCP service.'
        ]);
    }

    $dateObject = DateTimeImmutable::createFromFormat(
        '!Y-m-d',
        $date
    );

    if (
        !$dateObject ||
        $dateObject->format('Y-m-d') !== $date
    ) {
        respond(400, [
            'success' => false,
            'message' => 'Invalid appointment date.'
        ]);
    }

    if (
        !preg_match(
            '/^\d{2}:\d{2}(:\d{2})?$/',
            $time
        )
    ) {
        respond(400, [
            'success' => false,
            'message' => 'Invalid appointment time.'
        ]);
    }

    $timeFormat = strlen($time) === 5
        ? 'H:i'
        : 'H:i:s';

    $timeObject = DateTimeImmutable::createFromFormat(
        '!' . $timeFormat,
        $time
    );

    if (
        !$timeObject ||
        $timeObject->format($timeFormat) !== $time
    ) {
        respond(400, [
            'success' => false,
            'message' => 'Invalid appointment time.'
        ]);
    }

    $time = $timeObject->format('H:i:s');

    if ($reason === '' || mb_strlen($reason) > 255) {
        respond(400, [
            'success' => false,
            'message' => 'Reason must contain 1 to 255 characters.'
        ]);
    }

    $timezone = new DateTimeZone('Asia/Manila');

    $requestedAt = DateTimeImmutable::createFromFormat(
        '!Y-m-d H:i:s',
        $date . ' ' . $time,
        $timezone
    );

    if (
        !$requestedAt ||
        $requestedAt <= new DateTimeImmutable(
            'now',
            $timezone
        )
    ) {
        respond(400, [
            'success' => false,
            'message' => 'Please select a future appointment date and time.'
        ]);
    }

    $stmt = $conn->prepare("
        SELECT appointment_id
        FROM appointments
        WHERE mother_id = ?
          AND appointment_date = ?
          AND appointment_time = ?
          AND status IN (
              'requested',
              'scheduled',
              'confirmed'
          )
        LIMIT 1
    ");

    $stmt->bind_param(
        'iss',
        $motherId,
        $date,
        $time
    );

    $stmt->execute();

    $conflict = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($conflict) {
        respond(409, [
            'success' => false,
            'message' => 'You already have an appointment at this date and time.'
        ]);
    }

    $status = 'requested';

    $stmt = $conn->prepare("
        INSERT INTO appointments (
            mother_id,
            provider_id,
            appointment_date,
            appointment_time,
            appointment_type,
            service_code,
            reason,
            status,
            notes
        )
        VALUES (
            ?,
            NULL,
            ?,
            ?,
            ?,
            ?,
            ?,
            ?,
            NULL
        )
    ");

    $stmt->bind_param(
        'issssss',
        $motherId,
        $date,
        $time,
        $type,
        $serviceCode,
        $reason,
        $status
    );

    $stmt->execute();

    $appointmentId = (int)$conn->insert_id;

    $stmt->close();

    error_log(
        'GABAY appointment created appointment_id=' .
        $appointmentId .
        ' mother_id=' .
        $motherId .
        ' service_code=' .
        $serviceCode
    );

    respond(201, [
        'success' => true,
        'message' => 'Appointment request submitted successfully.',
        'data' => [
            'appointment_id' => $appointmentId,
            'mother_id' => $motherId,
            'appointment_date' => $date,
            'appointment_time' => $time,
            'appointment_type' => $type,
            'service_code' => $serviceCode,
            'service_name' => $mcpServices[$serviceCode],
            'reason' => $reason,
            'status' => $status
        ]
    ]);

} catch (Throwable $e) {
    error_log(
        'GABAY appointment creation error: ' .
        $e->getMessage()
    );

    respond(500, [
        'success' => false,
        'message' => 'Unable to submit appointment request.'
    ]);
}
