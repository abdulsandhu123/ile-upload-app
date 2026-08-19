<?php
require_once __DIR__ . '/config.php';

registerJsonSafetyNet();

$data = json_decode(file_get_contents('php://input'), true);
$id = isset($data['id']) ? (int)$data['id'] : 0;

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Missing file id.']);
    exit;
}

$conn = getDbConnection();

$stmt = $conn->prepare('SELECT stored_name FROM uploaded_files WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$row = $result->fetch_assoc();
$stmt->close();

if (!$row) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'File not found.']);
    exit;
}

$filePath = UPLOAD_DIR . $row['stored_name'];
if (file_exists($filePath)) {
    unlink($filePath);
}

$stmt = $conn->prepare('DELETE FROM uploaded_files WHERE id = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$stmt->close();
$conn->close();

echo json_encode(['success' => true, 'message' => 'File deleted.']);
