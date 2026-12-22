
<?php

require_once __DIR__ . '/medical_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    medicalRespond(405, [
        'success' => false,
        'message' => 'POST request required.'
    ]);
}

try {
    $conn = medicalDatabase();
    $motherId = medicalMotherId($conn);

    if (
        !isset($_FILES['medical_document']) ||
        !is_array($_FILES['medical_document'])
    ) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Please select a document.'
        ]);
    }

    $file = $_FILES['medical_document'];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Document upload failed.'
        ]);
    }

    $size = (int)$file['size'];

    if ($size <= 0 || $size > 10 * 1024 * 1024) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Document must be between 1 byte and 10 MB.'
        ]);
    }

    $temporaryPath = $file['tmp_name'];

    if (!is_uploaded_file($temporaryPath)) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Invalid uploaded document.'
        ]);
    }

    $originalName = basename(
        str_replace('\\', '/', (string)$file['name'])
    );

    $originalName = preg_replace(
        '/[\x00-\x1F\x7F]/',
        '',
        $originalName
    );

    if ($originalName === '' || strlen($originalName) > 255) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Invalid document filename.'
        ]);
    }

    $extension = strtolower(pathinfo(
        $originalName,
        PATHINFO_EXTENSION
    ));

    $allowedTypes = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png'
    ];

    if (!isset($allowedTypes[$extension])) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Only PDF, JPG, and PNG files are allowed.'
        ]);
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($temporaryPath);

    if ($mimeType !== $allowedTypes[$extension]) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'File content does not match its extension.'
        ]);
    }

    if (
        $mimeType === 'image/jpeg' ||
        $mimeType === 'image/png'
    ) {
        if (@getimagesize($temporaryPath) === false) {
            medicalRespond(400, [
                'success' => false,
                'message' => 'Invalid image file.'
            ]);
        }
    }

    $recordType = trim(
        (string)($_POST['record_type'] ?? 'Other')
    );

    $allowedRecordTypes = [
        'Laboratory Result',
        'Ultrasound',
        'Prescription',
        'Medical Certificate',
        'Other'
    ];

    if (!in_array($recordType, $allowedRecordTypes, true)) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Invalid document type.'
        ]);
    }

    $description = trim(
        (string)($_POST['description'] ?? '')
    );

    if (strlen($description) > 2000) {
        medicalRespond(400, [
            'success' => false,
            'message' => 'Description is too long.'
        ]);
    }

    $storage = medicalStoragePath();

    if (!is_dir($storage)) {
        if (!mkdir($storage, 0700, true) && !is_dir($storage)) {
            throw new RuntimeException(
                'Unable to create private storage.'
            );
        }
    }

    $storedFilename = bin2hex(random_bytes(24)) . '.' . $extension;
    $destination = $storage . '/' . $storedFilename;

    if (!move_uploaded_file($temporaryPath, $destination)) {
        throw new RuntimeException(
            'Unable to save uploaded document.'
        );
    }

    chmod($destination, 0600);

    try {
        $role = 'mother';

        $stmt = $conn->prepare("
            INSERT INTO mother_medical_records (
                mother_id,
                record_type,
                description,
                original_filename,
                stored_filename,
                mime_type,
                file_size,
                uploaded_by_role,
                uploaded_by_id
            )
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NULL)
        ");

        $stmt->bind_param(
            'isssssis',
            $motherId,
            $recordType,
            $description,
            $originalName,
            $storedFilename,
            $mimeType,
            $size,
            $role
        );

        $stmt->execute();

        $recordId = $conn->insert_id;
        $stmt->close();

    } catch (Throwable $e) {
        @unlink($destination);
        throw $e;
    }

    medicalRespond(201, [
        'success' => true,
        'message' => 'Medical document uploaded successfully.',
        'record_id' => $recordId
    ]);

} catch (Throwable $e) {
    error_log('GABAY medical upload: ' . $e->getMessage());

    medicalRespond(500, [
        'success' => false,
        'message' => 'Unable to upload medical document.'
    ]);
}
