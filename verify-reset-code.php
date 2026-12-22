<?php

require_once __DIR__ . '/_reset_common.php';

$data = resetInput();

$email = $data['email'] ?? '';
$code = $data['code'] ?? '';

if (
    !is_string($email) ||
    !filter_var(trim($email), FILTER_VALIDATE_EMAIL) ||
    !is_string($code) ||
    !preg_match('/^[0-9]{6}$/', $code)
) {
    resetResponse(400, [
        'success' => false,
        'message' => 'Invalid email or verification code.'
    ]);
}

$email = trim($email);

try {
    $conn = resetDatabase();

    $stmt = $conn->prepare("
        SELECT
            r.reset_id,
            r.code_hash,
            r.attempts,
            r.expires_at
        FROM mother_password_resets r
        INNER JOIN mother_accounts ma
            ON ma.mother_account_id = r.mother_account_id
        WHERE ma.email = ?
          AND r.used_at IS NULL
          AND r.expires_at > NOW()
        ORDER BY r.reset_id DESC
        LIMIT 1
    ");

    $stmt->bind_param('s', $email);
    $stmt->execute();

    $reset = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$reset || (int) $reset['attempts'] >= 5) {
        resetResponse(400, [
            'success' => false,
            'message' => 'Invalid or expired verification code.'
        ]);
    }

    $resetId = (int) $reset['reset_id'];
    $codeHash = hash('sha256', $code);

    if (!hash_equals($reset['code_hash'], $codeHash)) {
        $stmt = $conn->prepare("
            UPDATE mother_password_resets
            SET attempts = attempts + 1
            WHERE reset_id = ?
              AND attempts < 5
              AND used_at IS NULL
        ");

        $stmt->bind_param('i', $resetId);
        $stmt->execute();
        $stmt->close();

        resetResponse(400, [
            'success' => false,
            'message' => 'Invalid or expired verification code.'
        ]);
    }

    $stmt = $conn->prepare("
        UPDATE mother_password_resets
        SET verified_at = NOW()
        WHERE reset_id = ?
          AND attempts < 5
          AND used_at IS NULL
          AND expires_at > NOW()
    ");

    $stmt->bind_param('i', $resetId);
    $stmt->execute();

    $verified = $stmt->affected_rows === 1;
    $stmt->close();

    if (!$verified) {
        resetResponse(400, [
            'success' => false,
            'message' => 'Invalid or expired verification code.'
        ]);
    }

    resetResponse(200, [
        'success' => true,
        'message' => 'Verification code confirmed.'
    ]);

} catch (Throwable $e) {
    error_log('GABAY verify reset code error: ' . $e->getMessage());

    resetResponse(500, [
        'success' => false,
        'message' => 'Unable to verify the code right now.'
    ]);
}