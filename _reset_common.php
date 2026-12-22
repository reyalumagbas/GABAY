<?php

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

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
    )
    && isset($parsedOrigin['port'])
    && $parsedOrigin['port'] >= 1
    && $parsedOrigin['port'] <= 65535;

$isAllowedOrigin = $origin !== ''
    && (
        in_array($origin, $allowedOrigins, true)
        || $isLocal
    );

header('Vary: Origin');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Accept, Authorization');

if ($isAllowedOrigin) {
    header('Access-Control-Allow-Origin: ' . $origin);
}

function resetResponse(int $status, array $body): never
{
    http_response_code($status);

    echo json_encode(
        $body,
        JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    if ($origin !== '' && !$isAllowedOrigin) {
        resetResponse(403, [
            'success' => false,
            'message' => 'Origin not allowed.'
        ]);
    }

    http_response_code(204);
    exit;
}

if ($origin !== '' && !$isAllowedOrigin) {
    resetResponse(403, [
        'success' => false,
        'message' => 'Origin not allowed.'
    ]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    resetResponse(405, [
        'success' => false,
        'message' => 'POST request required.'
    ]);
}

function resetInput(): array
{
    $raw = file_get_contents('php://input');
    $data = json_decode($raw ?: '', true);

    if (!is_array($data)) {
        resetResponse(400, [
            'success' => false,
            'message' => 'Invalid JSON request.'
        ]);
    }

    return $data;
}

function resetDatabase(): mysqli
{
    global $conn_v2;

    require_once __DIR__ . '/../../config/database.php';

    if (!isset($conn_v2) || !($conn_v2 instanceof mysqli)) {
        $conn_v2 = $GLOBALS['conn_v2'] ?? null;
    }

    if (!($conn_v2 instanceof mysqli)) {
        throw new RuntimeException(
            'GABAY V2 database connection unavailable.'
        );
    }

    $conn_v2->set_charset('utf8mb4');

    return $conn_v2;
}

function sendMotherResetCode(
    string $email,
    string $name,
    string $code
): bool {
    require_once __DIR__ . '/../../app/services/EmailService.php';

    $service = new EmailService();

    $safeName = htmlspecialchars(
        $name,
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
            <h2>Password Reset Verification</h2>
            <p>Hello ' . $safeName . ',</p>
            <p>Use this verification code to reset your GABAY mobile account password:</p>
            <div style="background:#FFF0F6;padding:24px;text-align:center;border-radius:12px;">
                <strong style="font-size:34px;letter-spacing:8px;color:#CC5687;">' . $safeCode . '</strong>
            </div>
            <p>This code expires in 10 minutes.</p>
            <p>If you did not request a password reset, you can ignore this email.</p>
            <p style="font-size:12px;color:#777;">GABAY Postnatal Care &amp; MCP</p>
        </div>
    ';

    return $service->send(
        $email,
        'GABAY - Password Reset Code',
        $html
    );
}
