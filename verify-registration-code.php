<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('Vary: Origin');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization');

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

if ($isAllowedOrigin) {
    header('Access-Control-Allow-Origin: ' . $origin);
}

function verifyResponse(int $status, array $body): never
{
    http_response_code($status);

    echo json_encode(
        $body,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'OPTIONS') {
    if ($origin !== '' && !$isAllowedOrigin) {
        verifyResponse(403, [
            'success' => false,
            'message' => 'Origin not allowed.'
        ]);
    }

    http_response_code(204);
    exit;
}

if ($origin !== '' && !$isAllowedOrigin) {
    verifyResponse(403, [
        'success' => false,
        'message' => 'Origin not allowed.'
    ]);
}

if ($method !== 'POST') {
    verifyResponse(405, [
        'success' => false,
        'message' => 'POST request required.'
    ]);
}

$raw = file_get_contents('php://input');
$data = json_decode($raw ?: '', true);

if (!is_array($data)) {
    verifyResponse(400, [
        'success' => false,
        'message' => 'Invalid JSON request.'
    ]);
}

$patientId = trim((string) ($data['patientId'] ?? ''));
$email = strtolower(trim((string) ($data['email'] ?? '')));
$code = trim((string) ($data['code'] ?? ''));

if (
    $patientId === ''
    || strlen($patientId) > 30
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
    || strlen($email) > 150
    || !preg_match('/^[0-9]{6}$/', $code)
) {
    verifyResponse(400, [
        'success' => false,
        'message' => 'Enter a valid Patient ID, email and six-digit code.'
    ]);
}

$conn = null;
$inTransaction = false;

try {
    require_once __DIR__ . '/../../config/database.php';

    if (!isset($conn_v2) || !($conn_v2 instanceof mysqli)) {
        throw new RuntimeException('Database connection unavailable.');
    }

    $conn = $conn_v2;
    $conn->set_charset('utf8mb4');

    $stmt = $conn->prepare(
        "SELECT m.mother_id
         FROM mothers m
         LEFT JOIN mother_accounts a
             ON a.mother_id = m.mother_id
         WHERE m.patient_id = ?
           AND LOWER(m.email) = ?
           AND m.status = 'active'
           AND (a.status IS NULL OR a.status = 'pending')
         LIMIT 1"
    );

    $stmt->bind_param('ss', $patientId, $email);
    $stmt->execute();

    $mother = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$mother) {
        verifyResponse(400, [
            'success' => false,
            'message' => 'Invalid or expired verification code.'
        ]);
    }

    $motherId = (int) $mother['mother_id'];

    $conn->begin_transaction();
    $inTransaction = true;

    $stmt = $conn->prepare(
        "SELECT registration_id,
                code_hash,
                verified_at,
                attempts,
                expires_at > NOW() AS valid_time
         FROM mother_registration_codes
         WHERE mother_id = ?
           AND used_at IS NULL
         ORDER BY registration_id DESC
         LIMIT 1
         FOR UPDATE"
    );

    $stmt->bind_param('i', $motherId);
    $stmt->execute();

    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (
        !$record
        || (int) $record['valid_time'] !== 1
        || (int) $record['attempts'] >= 5
    ) {
        $conn->commit();
        $inTransaction = false;

        verifyResponse(400, [
            'success' => false,
            'message' => 'Code expired or unavailable. Please request a new code.'
        ]);
    }

    $registrationId = (int) $record['registration_id'];
    $submittedHash = hash('sha256', $code);

    if (!hash_equals((string) $record['code_hash'], $submittedHash)) {
        $stmt = $conn->prepare(
            "UPDATE mother_registration_codes
             SET attempts = attempts + 1
             WHERE registration_id = ?
               AND attempts < 5"
        );

        $stmt->bind_param('i', $registrationId);
        $stmt->execute();
        $stmt->close();

        $conn->commit();
        $inTransaction = false;

        verifyResponse(400, [
            'success' => false,
            'message' => 'Incorrect verification code.'
        ]);
    }

    if ($record['verified_at'] === null) {
        $stmt = $conn->prepare(
            "UPDATE mother_registration_codes
             SET verified_at = NOW()
             WHERE registration_id = ?
               AND verified_at IS NULL
               AND used_at IS NULL
               AND expires_at > NOW()"
        );

        $stmt->bind_param('i', $registrationId);
        $stmt->execute();

        $updated = $stmt->affected_rows;
        $stmt->close();

        if ($updated !== 1) {
            throw new RuntimeException('Verification update failed.');
        }
    }

    $conn->commit();
    $inTransaction = false;

    verifyResponse(200, [
        'success' => true,
        'message' => 'Email verified. You can now create your password.'
    ]);

} catch (Throwable $e) {
    if ($inTransaction && $conn instanceof mysqli) {
        try {
            $conn->rollback();
        } catch (Throwable $rollbackError) {
            error_log('GABAY verification rollback failed.');
        }
    }

    error_log('GABAY verification error: ' . $e->getMessage());

    verifyResponse(500, [
        'success' => false,
        'message' => 'Unable to verify your code right now.'
    ]);
}
