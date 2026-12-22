<?php

ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/gabay-reset-debug.log');
error_reporting(E_ALL);

require_once __DIR__ . '/_reset_common.php';

$data = resetInput();

$email = $data['email'] ?? '';

if (!is_string($email) || !filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
    resetResponse(400, [
        'success' => false,
        'message' => 'Please enter a valid email address.'
    ]);
}

$email = trim($email);

$genericMessage = 'If this email is registered, a verification code will be sent.';

try {
    $conn = resetDatabase();

    $stmt = $conn->prepare("
        SELECT
            ma.mother_account_id,
            ma.email,
            ma.status,
            m.fname
        FROM mother_accounts ma
        INNER JOIN mothers m
            ON m.mother_id = ma.mother_id
        WHERE ma.email = ?
        LIMIT 1
    ");

    $stmt->bind_param('s', $email);
    $stmt->execute();

    $account = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$account || $account['status'] !== 'active') {
        resetResponse(200, [
            'success' => true,
            'message' => $genericMessage
        ]);
    }

    $accountId = (int) $account['mother_account_id'];

    $stmt = $conn->prepare("
        SELECT created_at
        FROM mother_password_resets
        WHERE mother_account_id = ?
        ORDER BY reset_id DESC
        LIMIT 1
    ");

    $stmt->bind_param('i', $accountId);
    $stmt->execute();

    $latest = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($latest && strtotime($latest['created_at']) > time() - 60) {
        resetResponse(200, [
            'success' => true,
            'message' => $genericMessage
        ]);
    }

    $code = (string) random_int(100000, 999999);
    $codeHash = hash('sha256', $code);

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("
            UPDATE mother_password_resets
            SET used_at = NOW()
            WHERE mother_account_id = ?
              AND used_at IS NULL
        ");

        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("
            INSERT INTO mother_password_resets (
                mother_account_id,
                code_hash,
                expires_at,
                created_at
            )
            VALUES (
                ?,
                ?,
                DATE_ADD(NOW(), INTERVAL 10 MINUTE),
                NOW()
            )
        ");

        $stmt->bind_param('is', $accountId, $codeHash);
        $stmt->execute();
        $resetId = $conn->insert_id;
        $stmt->close();

        $conn->commit();
    } catch (Throwable $e) {
        $conn->rollback();
        throw $e;
    }

    $sent = sendMotherResetCode(
        $email,
        trim((string) $account['fname']),
        $code
    );

    if (!$sent) {
        $stmt = $conn->prepare("
            UPDATE mother_password_resets
            SET used_at = NOW()
            WHERE reset_id = ?
        ");

        $stmt->bind_param('i', $resetId);
        $stmt->execute();
        $stmt->close();

        error_log('GABAY mother password reset email delivery failed.');
    }

    resetResponse(200, [
        'success' => true,
        'message' => $genericMessage
    ]);

} catch (Throwable $e) {
    error_log('GABAY forgot password error: ' . $e->getMessage());

    resetResponse(500, [
        'success' => false,
        'message' => 'Unable to process the request right now.'
    ]);
}