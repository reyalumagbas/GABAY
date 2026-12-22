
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
    echo json_encode(
        $body,
        JSON_INVALID_UTF8_SUBSTITUTE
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
        $authorization === '' &&
        isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])
    ) {
        $authorization = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'];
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
            newborn_id,
            mother_id,
            delivery_id,
            fname,
            sex,
            birth_date,
            birth_time,
            birth_weight,
            birth_length,
            feeding_method,
            care_status,
            notes
        FROM newborns
        WHERE mother_id = ?
        ORDER BY birth_date DESC, newborn_id DESC
    ");

    $stmt->bind_param('i', $motherId);
    $stmt->execute();

    $result = $stmt->get_result();

    $babies = [];
    $babyIndexes = [];

    while ($row = $result->fetch_assoc()) {
        $newbornId = (int)$row['newborn_id'];

        $baby = [
            'newborn_id' => $newbornId,
            'mother_id' => (int)$row['mother_id'],
            'delivery_id' => $row['delivery_id'],
            'name' => trim((string)($row['fname'] ?? '')),
            'fname' => trim((string)($row['fname'] ?? '')),
            'sex' => $row['sex'],
            'birth_date' => $row['birth_date'],
            'birth_time' => $row['birth_time'],
            'birth_weight' => $row['birth_weight'],
            'birth_length' => $row['birth_length'],
            'feeding_method' => $row['feeding_method'],
            'care_status' => $row['care_status'],
            'notes' => $row['notes'],
            'immunizations' => []
        ];

        $babyIndexes[$newbornId] = count($babies);
        $babies[] = $baby;
    }

    $stmt->close();

    if (!empty($babies)) {
        $stmt = $conn->prepare("
            SELECT
                ni.immunization_id,
                ni.newborn_id,
                ni.vaccine_code,
                ni.dose_number,
                ni.status,
                ni.date_administered,
                ni.batch_number,
                ni.provider_id,
                ni.notes,
                ni.created_at,
                ni.updated_at
            FROM newborn_immunizations ni
            INNER JOIN newborns n
                ON n.newborn_id = ni.newborn_id
            WHERE n.mother_id = ?
            ORDER BY
                ni.newborn_id ASC,
                ni.vaccine_code ASC,
                ni.dose_number ASC
        ");

        $stmt->bind_param('i', $motherId);
        $stmt->execute();

        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $newbornId = (int)$row['newborn_id'];

            if (!isset($babyIndexes[$newbornId])) {
                continue;
            }

            $index = $babyIndexes[$newbornId];

            $babies[$index]['immunizations'][] = [
                'immunization_id' => (int)$row['immunization_id'],
                'newborn_id' => $newbornId,
                'vaccine_code' => $row['vaccine_code'],
                'dose_number' => (int)$row['dose_number'],
                'status' => $row['status'],
                'date_administered' => $row['date_administered'],
                'batch_number' => $row['batch_number'],
                'provider_id' => $row['provider_id'],
                'notes' => $row['notes'],
                'created_at' => $row['created_at'],
                'updated_at' => $row['updated_at']
            ];
        }

        $stmt->close();
    }

    respond(200, [
        'success' => true,
        'babies' => $babies,
        'total_babies' => count($babies)
    ]);

} catch (Throwable $e) {
    error_log(
        'GABAY Baby Book API: ' . $e->getMessage()
    );

    respond(500, [
        'success' => false,
        'message' => 'Unable to retrieve Baby Book records.'
    ]);
}
