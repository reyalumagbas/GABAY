<?php
declare(strict_types=1);

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';

$allowedOrigins = [
    'https://gabaypostnatalcare.site',
    'https://www.gabaypostnatalcare.site'
];

$parsedOrigin = parse_url($origin);

$isLocal = is_array($parsedOrigin)
    && ($parsedOrigin['scheme'] ?? '') === 'http'
    && in_array(
        $parsedOrigin['host'] ?? '',
        ['localhost', '127.0.0.1'],
        true
    );

$isAllowedOrigin = $origin !== ''
    && (
        in_array($origin, $allowedOrigins, true)
        || $isLocal
    );

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Vary: Origin');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization');

if ($isAllowedOrigin) {
    header('Access-Control-Allow-Origin: ' . $origin);
}

function registrationResponse(int $status, array $data): never
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if ($origin !== '' && !$isAllowedOrigin) {
        registrationResponse(403, [
            'success' => false,
            'message' => 'Origin not allowed.'
        ]);
    }

    http_response_code(204);
    exit;
}

if ($origin !== '' && !$isAllowedOrigin) {
    registrationResponse(403, [
        'success' => false,
        'message' => 'Origin not allowed.'
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    registrationResponse(405, [
        'success' => false,
        'message' => 'POST request required.'
    ]);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);

if (!is_array($data)) {
    registrationResponse(400, [
        'success' => false,
        'message' => 'Invalid JSON request.'
    ]);
}

$patientId = trim((string) ($data['patientId'] ?? ''));
$email = strtolower(trim((string) ($data['email'] ?? '')));

if (
    $patientId === ''
    || strlen($patientId) > 30
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 150
) {
    registrationResponse(400, [
        'success' => false,
        'message' => 'Enter a valid Patient ID and email address.'
    ]);
}

$message = 'If your details match an eligible GABAY record, a verification code will be sent.';

try {
    require_once __DIR__ . '/../../config/database.php';

    if (!isset($conn_v2) || !($conn_v2 instanceof mysqli)) {
        throw new RuntimeException('Database connection unavailable.');
    }

    $conn = $conn_v2;
    $conn->set_charset('utf8mb4');

    $stmt = $conn->prepare("
        SELECT
            m.mother_id,
            m.fname,
            m.status AS mother_status,
            ma.status AS account_status
        FROM mothers m
        LEFT JOIN mother_accounts ma
            ON ma.mother_id = m.mother_id
        WHERE m.patient_id = ?
          AND LOWER(m.email) = ?
        LIMIT 1
    ");

    $stmt->bind_param('ss', $patientId, $email);
    $stmt->execute();

    $mother = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (
        !$mother
        || $mother['mother_status'] !== 'active'
        || in_array(
            $mother['account_status'],
            ['active', 'inactive'],
            true
        )
    ) {
        registrationResponse(200, [
            'success' => true,
            'message' => $message
        ]);
    }

    $motherId = (int) $mother['mother_id'];

    $stmt = $conn->prepare("
        SELECT created_at
        FROM mother_registration_codes
        WHERE mother_id = ?
        ORDER BY registration_id DESC
        LIMIT 1
    ");

    $stmt->bind_param('i', $motherId);
    $stmt->execute();

    $latest = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (
        $latest
        && strtotime($latest['created_at']) > time() - 60
    ) {
        registrationResponse(200, [
            'success' => true,
            'message' => $message
        ]);
    }

    require_once __DIR__ . '/../../app/services/EmailService.php';

    if (!class_exists('EmailService')) {
        throw new RuntimeException('Email service unavailable.');
    }

    $service = new EmailService();

    $code = (string) random_int(100000, 999999);
    $codeHash = hash('sha256', $code);

    $safeName = htmlspecialchars(
        (string) $mother['fname'],
        ENT_QUOTES,
        'UTF-8'
    );

    $safeCode = htmlspecialchars(
        $code,
        ENT_QUOTES,
        'UTF-8'
    );

    $html = '
        <div style="font-family:Arial,sans-serif;max-width:560px;margin:auto;padding:30px;">
            <h1 style="color:#CC5687;">GABAY</h1>
            <h2>Mobile Account Verification</h2>
            <p>Hello ' . $safeName . ',</p>
            <p>Use this code to verify your GABAY mobile account registration:</p>
            <div style="background:#FFF0F6;padding:24px;text-align:center;border-radius:12px;">
                <strong style="font-size:34px;letter-spacing:8px;color:#CC5687;">' . $safeCode . '</strong>
            </div>
            <p>This code expires in 10 minutes.</p>
            <p>If you did not request this registration, you can ignore this email.</p>
            <p style="font-size:12px;color:#777;">GABAY Postnatal Care &amp; MCP</p>
        </div>
    ';

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("
            UPDATE mother_registration_codes
            SET used_at = NOW()
            WHERE mother_id = ?
              AND used_at IS NULL
        ");

        $stmt->bind_param('i', $motherId);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("
            INSERT INTO mother_registration_codes (
                mother_id,
                code_hash,
                expires_at,
                attempts
            )
            VALUES (
                ?,
                ?,
                DATE_ADD(NOW(), INTERVAL 10 MINUTE),
                0
            )
        ");

        $stmt->bind_param('is', $motherId, $codeHash);
        $stmt->execute();

        $registrationId = (int) $conn->insert_id;
        $stmt->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }

    $sent = false;

    try {
        $sent = $service->send(
            $email,
            'GABAY - Registration Verification Code',
            $html
        );
    } catch (Throwable $e) {
        error_log(
            'GABAY registration email error: ' . $e->getMessage()
        );
    }

    if (!$sent) {
        $stmt = $conn->prepare("
            UPDATE mother_registration_codes
            SET used_at = NOW()
            WHERE registration_id = ?
              AND used_at IS NULL
        ");

        $stmt->bind_param('i', $registrationId);
        $stmt->execute();
        $stmt->close();

        error_log('GABAY registration email delivery failed.');
    }

    registrationResponse(200, [
        'success' => true,
        'message' => $message
    ]);

} catch (Throwable $e) {
    error_log(
        'GABAY registration request error: ' . $e->getMessage()
    );

    registrationResponse(500, [
        'success' => false,
        'message' => 'Unable to process registration right now.'
    ]);
}