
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

header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Accept, Content-Type');
header('Access-Control-Max-Age: 600');

function respond($status, $body) {
    http_response_code($status);
    echo json_encode($body);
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

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    respond(405, [
        'success' => false,
        'message' => 'GET request required.'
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

    $stmt = $conn->prepare("
        SELECT
            record_id,
            mother_id,
            service_code,
            service_status,
            service_date,
            provider_id,
            notes,
            created_at,
            updated_at
        FROM mcp_service_records
        WHERE mother_id = ?
        ORDER BY updated_at DESC, record_id DESC
    ");

    $stmt->bind_param('i', $motherId);
    $stmt->execute();

    $result = $stmt->get_result();
    $records = [];

    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }

    $stmt->close();

    $latestByService = [];

    foreach ($records as $record) {
        $code = $record['service_code'];

        if (!isset($latestByService[$code])) {
            $latestByService[$code] = $record;
        }
    }

    respond(200, [
        'success' => true,
        'records' => array_values($latestByService),
        'data' => array_values($latestByService)
    ]);

} catch (Throwable $e) {
    error_log('GABAY MCP services: ' . $e->getMessage());

    respond(500, [
        'success' => false,
        'message' => 'Unable to retrieve MCP services.'
    ]);
}
