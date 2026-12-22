
<?php

require_once __DIR__ . '/medical_auth.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET') {
    header('Allow: GET');

    medicalRespond(405, [
        'success' => false,
        'message' => 'GET request required.'
    ]);
}

try {
    $conn = medicalDatabase();
    $motherId = medicalMotherId($conn);

    $stmt = $conn->prepare(
        'SELECT stored_filename, mime_type
         FROM mother_profile_photos
         WHERE mother_id = ?
         LIMIT 1'
    );

    $stmt->bind_param('i', $motherId);
    $stmt->execute();

    $photo = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$photo) {
        medicalRespond(404, [
            'success' => false,
            'message' => 'No profile photo uploaded yet.'
        ]);
    }

    $filename = (string)$photo['stored_filename'];

    if (!preg_match('/^[a-f0-9]{48}\.(jpg|png)$/', $filename)) {
        medicalRespond(404, [
            'success' => false,
            'message' => 'Profile photo unavailable.'
        ]);
    }

    $storage = medicalStoragePath() . '/profile_photos';
    $path = $storage . '/' . $filename;

    if (!is_file($path) || !is_readable($path)) {
        medicalRespond(404, [
            'success' => false,
            'message' => 'Profile photo file unavailable.'
        ]);
    }

    $mimeType = (string)$photo['mime_type'];

    if (!in_array($mimeType, ['image/jpeg', 'image/png'], true)) {
        medicalRespond(415, [
            'success' => false,
            'message' => 'Unsupported photo format.'
        ]);
    }

    $actualMime = (new finfo(FILEINFO_MIME_TYPE))->file($path);

    if ($actualMime !== $mimeType || @getimagesize($path) === false) {
        medicalRespond(415, [
            'success' => false,
            'message' => 'Invalid profile photo.'
        ]);
    }

    $size = filesize($path);

    if ($size === false || $size < 1) {
        medicalRespond(404, [
            'success' => false,
            'message' => 'Profile photo is empty.'
        ]);
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $mimeType);
    header('Content-Length: ' . $size);
    header('Content-Disposition: inline');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store');

    readfile($path);
    exit;

} catch (Throwable $e) {
    error_log('GABAY profile photo retrieval: ' . $e->getMessage());

    medicalRespond(500, [
        'success' => false,
        'message' => 'Unable to retrieve profile photo.'
    ]);
}
