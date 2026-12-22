
<?php

require_once __DIR__ . '/medical_auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    medicalRespond(405, [
        'success' => false,
        'message' => 'POST request required.'
    ]);
}

try {
    $conn = medicalDatabase();
    $motherId = medicalMotherId($conn);

    if (
        !isset($_FILES['profile_photo']) ||
        !is_array($_FILES['profile_photo'])
    ) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Please select a profile photo.'
        ]);
    }

    $file = $_FILES['profile_photo'];

    if ((int)$file['error'] !== UPLOAD_ERR_OK) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Profile photo upload failed.'
        ]);
    }

    $size = (int)$file['size'];

    if ($size < 1 || $size > 5 * 1024 * 1024) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Profile photo must be 5 MB or smaller.'
        ]);
    }

    $temporaryPath = (string)$file['tmp_name'];

    if (!is_uploaded_file($temporaryPath)) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Invalid uploaded photo.'
        ]);
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png'
    ];

    if (!isset($extensions[$mimeType])) {
        medicalRespond(415, [
            'success' => false,
            'message' => 'Only JPG and PNG photos are supported.'
        ]);
    }

    if (@getimagesize($temporaryPath) === false) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'The selected photo is invalid.'
        ]);
    }

    $storage = medicalStoragePath() . '/profile_photos';

    if (
        !is_dir($storage) &&
        !mkdir($storage, 0700, true) &&
        !is_dir($storage)
    ) {
        throw new RuntimeException('Unable to create photo storage.');
    }

    $filename = bin2hex(random_bytes(24)) . '.' . $extensions[$mimeType];
    $destination = $storage . '/' . $filename;

    if (!move_uploaded_file($temporaryPath, $destination)) {
        throw new RuntimeException('Unable to save profile photo.');
    }

    @chmod($destination, 0600);

    try {
        $conn->begin_transaction();

        $stmt = $conn->prepare(
            'SELECT stored_filename
             FROM mother_profile_photos
             WHERE mother_id = ?
             FOR UPDATE'
        );

        $stmt->bind_param('i', $motherId);
        $stmt->execute();
        $previous = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $stmt = $conn->prepare(
            'INSERT INTO mother_profile_photos
                (mother_id, stored_filename, mime_type)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE
                stored_filename = VALUES(stored_filename),
                mime_type = VALUES(mime_type),
                updated_at = CURRENT_TIMESTAMP'
        );

        $stmt->bind_param('iss', $motherId, $filename, $mimeType);
        $stmt->execute();
        $stmt->close();

        $conn->commit();

        if ($previous) {
            $oldFilename = (string)$previous['stored_filename'];

            if (
                $oldFilename !== $filename &&
                preg_match('/^[a-f0-9]{48}\.(jpg|png)$/', $oldFilename)
            ) {
                @unlink($storage . '/' . $oldFilename);
            }
        }
    } catch (Throwable $e) {
        $conn->rollback();
        @unlink($destination);
        throw $e;
    }

    medicalRespond(200, [
        'success' => true,
        'message' => 'Profile photo updated successfully.'
    ]);

} catch (Throwable $e) {
    error_log('GABAY profile photo upload: ' . $e->getMessage());

    medicalRespond(500, [
        'success' => false,
        'message' => 'Unable to upload profile photo.'
    ]);
}
