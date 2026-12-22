
<?php

header('Cache-Control: no-store');
header('Vary: Origin');
header('X-Content-Type-Options: nosniff');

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
        $port = $parsed['port'] ?? null;

        if (
            $scheme === 'http' &&
            in_array($host, ['localhost', '127.0.0.1'], true) &&
            $port !== null
        ) {
            $isAllowed = true;
        }
    }
}

if ($isAllowed) {
    header('Access-Control-Allow-Origin: ' . $origin);
}

header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Accept, Content-Type');
header('Access-Control-Max-Age: 600');

function medicalRespond(int $status, array $body): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($body);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if ($origin !== '' && !$isAllowed) {
        medicalRespond(403, [
            'success' => false,
            'message' => 'Origin not allowed.'
        ]);
    }

    http_response_code(204);
    exit;
}

if ($origin !== '' && !$isAllowed) {
    medicalRespond(403, [
        'success' => false,
        'message' => 'Origin not allowed.'
    ]);
}


function medicalDatabase(): mysqli {
    global $conn;

    require_once __DIR__ . '/../../config/database.php';

    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new RuntimeException('Database unavailable.');
    }

    return $conn;
}

function medicalMotherId(mysqli $conn): int {
    $headers = function_exists('getallheaders')
        ? getallheaders()
        : [];

    $authorization = '';

    foreach ($headers as $name => $value) {
        if (strtolower($name) === 'authorization') {
            $authorization = $value;
            break;
        }
    }

    if (
        $authorization === '' &&
        isset($_SERVER['HTTP_AUTHORIZATION'])
    ) {
        $authorization = $_SERVER['HTTP_AUTHORIZATION'];
    }

    if (
        !preg_match(
            '/^Bearer ([a-f0-9]{64})$/i',
            trim($authorization),
            $matches
        )
    ) {
        medicalRespond(401, [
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
        medicalRespond(401, [
            'success' => false,
            'message' => 'Session expired. Please log in again.'
        ]);
    }

    return (int)$account['mother_id'];
}

function medicalStoragePath(): string {
    return dirname(__DIR__, 3) . '/private_gabay_records';
}
