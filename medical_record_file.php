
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

    $recordId = filter_input(
        INPUT_GET,
        'record_id',
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );

    if (!$recordId) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Invalid document ID.'
        ]);
    }

    $stmt = $conn->prepare(
        'SELECT
            record_id,
            mother_id,
            original_filename,
            stored_filename,
            mime_type,
            file_size
         FROM mother_medical_records
         WHERE record_id = ?
           AND mother_id = ?
         LIMIT 1'
    );

    $stmt->bind_param('ii', $recordId, $motherId);
    $stmt->execute();

    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$record) {
        medicalRespond(404, [
            'success' => false,
            'message' => 'Medical document not found.'
        ]);
    }

    $storedFilename = (string)($record['stored_filename'] ?? '');

    if (!preg_match('/^[a-f0-9]{48}\.(pdf|jpg|jpeg|png)$/', $storedFilename)) {
        error_log('GABAY invalid medical stored filename for record ' . $recordId);

        medicalRespond(404, [
            'success' => false,
            'message' => 'Medical document file is unavailable.'
        ]);
    }

    $storage = medicalStoragePath();

    if (!is_dir($storage)) {
        error_log('GABAY medical storage directory missing.');

        medicalRespond(404, [
            'success' => false,
            'message' => 'Medical document storage is unavailable.'
        ]);
    }

    $path = $storage . DIRECTORY_SEPARATOR . $storedFilename;

    if (!is_file($path) || !is_readable($path)) {
        error_log(
            'GABAY medical file missing or unreadable. Record ID: ' .
            $recordId
        );

        medicalRespond(404, [
            'success' => false,
            'message' => 'Uploaded document file could not be found.'
        ]);
    }

    $allowedMimeTypes = [
        'application/pdf',
        'image/jpeg',
        'image/png'
    ];

    $storedMimeType = (string)($record['mime_type'] ?? '');

    if (!in_array($storedMimeType, $allowedMimeTypes, true)) {
        medicalRespond(415, [
            'success' => false,
            'message' => 'Unsupported medical document format.'
        ]);
    }

    $actualMimeType = (new finfo(FILEINFO_MIME_TYPE))->file($path);

    if (!in_array($actualMimeType, $allowedMimeTypes, true)) {
        error_log('GABAY invalid file content for record ' . $recordId);

        medicalRespond(415, [
            'success' => false,
            'message' => 'The uploaded document has an invalid file format.'
        ]);
    }

    if ($actualMimeType !== $storedMimeType) {
        error_log('GABAY MIME mismatch for medical record ' . $recordId);

        medicalRespond(415, [
            'success' => false,
            'message' => 'The uploaded document format does not match its record.'
        ]);
    }

    if (
        in_array($actualMimeType, ['image/jpeg', 'image/png'], true) &&
        @getimagesize($path) === false
    ) {
        medicalRespond(415, [
            'success' => false,
            'message' => 'The uploaded image is invalid.'
        ]);
    }

    $fileSize = filesize($path);

    if ($fileSize === false || $fileSize < 1) {
        medicalRespond(404, [
            'success' => false,
            'message' => 'The uploaded document is empty.'
        ]);
    }

    $originalFilename = (string)($record['original_filename'] ?? 'document');

    $safeFilename = preg_replace(
        '/[^A-Za-z0-9._-]/',
        '_',
        $originalFilename
    );

    if ($safeFilename === '') {
        $safeFilename = 'medical_document';
    }

    $disposition = 'inline';

    if (isset($_GET['download']) && $_GET['download'] === '1') {
        $disposition = 'attachment';
    }

    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    header('Content-Type: ' . $actualMimeType);
    header('Content-Length: ' . $fileSize);
    header('Content-Disposition: ' . $disposition . '; filename="' . $safeFilename . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, no-store, max-age=0');
    header('Pragma: no-cache');

    $stream = fopen($path, 'rb');

    if ($stream === false) {
        throw new RuntimeException('Unable to read medical document.');
    }

    fpassthru($stream);
    fclose($stream);
    exit;

} catch (Throwable $e) {
    error_log('GABAY medical record file error: ' . $e->getMessage());

    medicalRespond(500, [
        'success' => false,
        'message' => 'Unable to open the medical document.'
    ]);
}
