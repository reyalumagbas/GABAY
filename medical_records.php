
<?php

require_once __DIR__ . '/medical_auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    medicalRespond(405, [
        'success' => false,
        'message' => 'GET request required.'
    ]);
}

try {
    $conn = medicalDatabase();
    $motherId = medicalMotherId($conn);

    $stmt = $conn->prepare("
        SELECT
            record_id,
            record_type,
            description,
            original_filename,
            mime_type,
            file_size,
            uploaded_by_role,
            created_at
        FROM mother_medical_records
        WHERE mother_id = ?
        ORDER BY created_at DESC, record_id DESC
    ");

    $stmt->bind_param('i', $motherId);
    $stmt->execute();

    $result = $stmt->get_result();
    $records = [];

    while ($row = $result->fetch_assoc()) {
        $records[] = $row;
    }

    $stmt->close();

    medicalRespond(200, [
        'success' => true,
        'records' => $records,
        'data' => $records
    ]);

} catch (Throwable $e) {
    error_log('GABAY medical records: ' . $e->getMessage());

    medicalRespond(500, [
        'success' => false,
        'message' => 'Unable to retrieve medical documents.'
    ]);
}
