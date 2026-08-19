<?php
require_once __DIR__ . '/config.php';

registerJsonSafetyNet();

$conn = getDbConnection();
$result = $conn->query('SELECT id, original_name, file_path, file_type, file_size, uploaded_at FROM uploaded_files ORDER BY uploaded_at DESC');

$files = [];
while ($row = $result->fetch_assoc()) {
    $row['is_image'] = str_starts_with($row['file_type'], 'image/');
    $files[] = $row;
}

$conn->close();

echo json_encode(['success' => true, 'files' => $files]);
