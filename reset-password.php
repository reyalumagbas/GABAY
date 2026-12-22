<?php

require_once __DIR__ . '/_reset_common.php';

$data = resetInput();

$email = $data['email'] ?? '';
$code = $data['code'] ?? '';
$newPassword = $data['new_password'] ?? '';

if (
    !is_string($email) ||
    !filter_var(trim($email), FILTER_VALIDATE_EMAIL) ||
    !is_string($code) ||
    !preg_match('/^[0-9]{6}$/', $code) ||
    !is_string($newPassword)
) {
    resetResponse(400, [
        'success' => false,
        'message' => 'Invalid password reset request.'
    ]);
}

$email = trim($email);

if (strlen($newPassword) < 8 || strlen($newPassword) > 72) {
    resetResponse(400, [
        'success' => false,
        'message' => 'Password must be between 8 and 72 characters.'
    ]);
}

try {
    $conn = resetDatabase();

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare("
            SELECT
                r.reset_id,
                r.mother_account_id,
                r.code_hash,
                r.attempts
            FROM mother_password_resets r
            INNER JOIN mother_accounts ma
                ON ma.mother_account_id = r.mother_account_id
            WHERE ma.email = ?
              AND ma.status = 'active'
              AND r.used_at IS NULL
              AND r.verified_at IS NOT NULL
              AND r.expires_at > NOW()
            ORDER BY r.reset_id DESC
            LIMIT 1
            FOR UPDATE
        ");

        $stmt->bind_param('s', $email);
        $stmt->execute();

        $reset = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$reset || (int) $reset['attempts'] >= 5) {
            $conn->rollback();

            resetResponse(400, [
                'success' => false,
                'message' => 'Invalid or expired password reset request.'
            ]);
        }

        $resetId = (int) $reset['reset_id'];
        $accountId = (int) $reset['mother_account_id'];

        if (!hash_equals($reset['code_hash'], hash('sha256', $code))) {
            $stmt = $conn->prepare("
                UPDATE mother_password_resets
                SET attempts = attempts + 1
                WHERE reset_id = ?
                  AND attempts < 5
            ");

            $stmt->bind_param('i', $resetId);
            $stmt->execute();
            $stmt->close();

            $conn->commit();

            resetResponse(400, [
                'success' => false,
                'message' => 'Invalid or expired password reset request.'
            ]);
        }

        $passwordHash = password_hash(
            $newPassword,
            PASSWORD_DEFAULT
        );

        $stmt = $conn->prepare("
            UPDATE mother_accounts
            SET password_hash = ?
            WHERE mother_account_id = ?
              AND status = 'active'
        ");

        $stmt->bind_param('si', $passwordHash, $accountId);
        $stmt->execute();

        if ($stmt->affected_rows !== 1) {
            throw new RuntimeException('Account password was not updated.');
        }

        $stmt->close();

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
            DELETE FROM mother_api_tokens
            WHERE mother_account_id = ?
        ");

        $stmt->bind_param('i', $accountId);
        $stmt->execute();
        $stmt->close();

        $conn->commit();

    } catch (Throwable $e) {
        if ($conn->in_transaction) {
            $conn->rollback();
        }

        throw $e;
    }

    resetResponse(200, [
        'success' => true,
        'message' => 'Password reset successful. Please log in using your new password.'
    ]);

} catch (Throwable $e) {
    error_log('GABAY reset password error: ' . $e->getMessage());

    resetResponse(500, [
        'success' => false,
        'message' => 'Unable to reset password right now.'
    ]);
}