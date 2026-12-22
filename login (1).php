
<?php

ini_set('display_errors', '0');
ini_set('log_errors', '1');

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
header(
    'Access-Control-Allow-Headers: Content-Type, Accept, Authorization'
);
header('Access-Control-Max-Age: 600');

function sendResponse(int $code, array $body): void
{
    http_response_code($code);

    echo json_encode(
        $body,
        JSON_UNESCAPED_SLASHES |
        JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if ($origin !== '' && !$isAllowed) {
        sendResponse(403, [
            'success' => false,
            'message' => 'Origin not allowed.'
        ]);
    }

    http_response_code(204);
    exit;
}

if ($origin !== '' && !$isAllowed) {
    sendResponse(403, [
        'success' => false,
        'message' => 'Origin not allowed.'
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    sendResponse(405, [
        'success' => false,
        'message' => 'POST request required.'
    ]);
}

$contentType = strtolower(
    $_SERVER['CONTENT_TYPE'] ?? ''
);

$data = [];

if (strpos($contentType, 'application/json') !== false) {
    $raw = file_get_contents('php://input');

    $decoded = json_decode($raw, true);

    if (!is_array($decoded)) {
        sendResponse(400, [
            'success' => false,
            'message' => 'Invalid JSON request.'
        ]);
    }

    $data = $decoded;
} else {
    $data = $_POST;

    if (empty($data)) {
        $raw = file_get_contents('php://input');

        $decoded = json_decode($raw, true);

        if (is_array($decoded)) {
            $data = $decoded;
        } else {
            parse_str($raw, $parsed);

            if (is_array($parsed)) {
                $data = $parsed;
            }
        }
    }
}

$email = $data['email'] ?? '';
$password = $data['password'] ?? '';

if (!is_string($email) || !is_string($password)) {
    sendResponse(400, [
        'success' => false,
        'message' => 'Invalid login details.'
    ]);
}

$email = trim($email);

if ($email === '' || $password === '') {
    sendResponse(400, [
        'success' => false,
        'message' => 'Email and password are required.'
    ]);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    sendResponse(400, [
        'success' => false,
        'message' => 'Enter a valid email address.'
    ]);
}

try {
    require_once __DIR__ . '/../../config/database.php';

    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new RuntimeException(
            'MySQL connection is unavailable.'
        );
    }

    $conn->set_charset('utf8mb4');

    $stmt = $conn->prepare("
        SELECT
            ma.mother_account_id,
            ma.mother_id,
            ma.email,
            ma.password_hash,
            ma.status AS account_status,
            m.patient_id,
            m.fname,
            m.mname,
            m.lname,
            m.birth_date,
            m.contact_number,
            m.prenatal_visits,
            m.address,
            m.barangay,
            m.health_center_id,
            m.status AS mother_status
        FROM mother_accounts ma
        INNER JOIN mothers m
            ON ma.mother_id = m.mother_id
        WHERE ma.email = ?
        LIMIT 1
    ");

    $stmt->bind_param('s', $email);
    $stmt->execute();

    $result = $stmt->get_result();
    $mother = $result->fetch_assoc();

    $stmt->close();

    if (!$mother) {
        sendResponse(401, [
            'success' => false,
            'message' => 'Invalid email or password.'
        ]);
    }

    if (
        !password_verify(
            $password,
            (string) $mother['password_hash']
        )
    ) {
        sendResponse(401, [
            'success' => false,
            'message' => 'Invalid email or password.'
        ]);
    }

    if (
        strtolower(trim(
            (string) $mother['account_status']
        )) !== 'active'
    ) {
        sendResponse(403, [
            'success' => false,
            'message' => 'Your mobile account is not active. Please contact your health center.'
        ]);
    }

    if (
        strtolower(trim(
            (string) $mother['mother_status']
        )) !== 'active'
    ) {
        sendResponse(403, [
            'success' => false,
            'message' => 'Your mother record is not active. Please contact your health center.'
        ]);
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);

    $accountId = (int) $mother['mother_account_id'];

    $stmt = $conn->prepare("
        INSERT INTO mother_api_tokens (
            mother_account_id,
            token_hash,
            expires_at,
            created_at
        )
        VALUES (
            ?,
            ?,
            DATE_ADD(NOW(), INTERVAL 24 HOUR),
            NOW()
        )
    ");

    $stmt->bind_param(
        'is',
        $accountId,
        $tokenHash
    );

    $stmt->execute();
    $stmt->close();

    $stmt = $conn->prepare("
        UPDATE mother_accounts
        SET last_login = NOW()
        WHERE mother_account_id = ?
    ");

    $stmt->bind_param('i', $accountId);
    $stmt->execute();
    $stmt->close();

    unset($mother['password_hash']);

    sendResponse(200, [
        'success' => true,
        'message' => 'Login successful.',
        'token' => $token,
        'expires_in' => 86400,
        'data' => $mother
    ]);

} catch (Throwable $e) {
    error_log(
        'GABAY mother login error: ' .
        $e->getMessage()
    );

    sendResponse(500, [
        'success' => false,
        'message' => 'Server error while logging in. Please contact the administrator.'
    ]);
}
