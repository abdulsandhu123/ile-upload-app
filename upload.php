<?php
require_once __DIR__ . '/config.php';

registerJsonSafetyNet();

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// Basic checks that a file was actually sent
if (!isset($_FILES['file']) || $_FILES['file']['error'] === UPLOAD_ERR_NO_FILE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'No file was uploaded.']);
    exit;
}

$file = $_FILES['file'];

// Handle standard PHP upload errors
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errors = [
        UPLOAD_ERR_INI_SIZE   => 'File exceeds the server upload_max_filesize setting.',
        UPLOAD_ERR_FORM_SIZE  => 'File exceeds the form MAX_FILE_SIZE limit.',
        UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
        UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
        UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
        UPLOAD_ERR_EXTENSION  => 'Upload stopped by a PHP extension.',
    ];
    echo json_encode(['success' => false, 'message' => $errors[$file['error']] ?? 'Unknown upload error.']);
    exit;
}

// ---- Validate file size ----
if ($file['size'] > MAX_FILE_SIZE) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File is too large. Max size is ' . (MAX_FILE_SIZE / 1024 / 1024) . 'MB.']);
    exit;
}

// ---- Validate real mime type (never trust the browser-supplied one) ----
$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($file['tmp_name']);

if (!array_key_exists($mimeType, ALLOWED_TYPES)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File type not allowed: ' . $mimeType]);
    exit;
}

// ---- Validate extension matches the detected mime type ----
$originalExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
if (!in_array($originalExt, ALLOWED_TYPES[$mimeType], true)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'File extension does not match its content.']);
    exit;
}

$storedName = bin2hex(random_bytes(16)) . '.' . $originalExt;

if (STORAGE_DRIVER === 'cloudinary') {
    // ---- Upload to Cloudinary via unsigned upload preset (no SDK needed) ----
    $ch = curl_init("https://api.cloudinary.com/v1_1/" . CLOUDINARY_CLOUD_NAME . "/auto/upload");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, [
        'file' => new CURLFile($file['tmp_name'], $mimeType, $file['name']),
        'upload_preset' => CLOUDINARY_UPLOAD_PRESET,
        'public_id' => pathinfo($storedName, PATHINFO_FILENAME),
    ]);
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    curl_close($ch);

    if ($response === false) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Cloudinary upload failed: ' . $curlError]);
        exit;
    }

    $cloudinaryData = json_decode($response, true);
    if (empty($cloudinaryData['secure_url'])) {
        http_response_code(500);
        $errMsg = $cloudinaryData['error']['message'] ?? 'Unknown Cloudinary error.';
        echo json_encode(['success' => false, 'message' => 'Cloudinary upload failed: ' . $errMsg]);
        exit;
    }

    $filePathForDb = $cloudinaryData['secure_url'];
} else {
    // ---- Local disk storage ----
    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $destination = UPLOAD_DIR . $storedName;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to save the file on the server.']);
        exit;
    }

    $filePathForDb = UPLOAD_URL . $storedName;
}

// ---- Save a record in MySQL ----
$conn = getDbConnection();

$stmt = $conn->prepare(
    'INSERT INTO uploaded_files (original_name, stored_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?)'
);
$stmt->bind_param(
    'ssssi',
    $file['name'],
    $storedName,
    $filePathForDb,
    $mimeType,
    $file['size']
);

if (!$stmt->execute()) {
    // Roll back the file if the DB insert failed
    unlink($destination);
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $stmt->error]);
    exit;
}

$newId = $stmt->insert_id;
$stmt->close();
$conn->close();

echo json_encode([
    'success' => true,
    'message' => 'File uploaded successfully.',
    'file' => [
        'id' => $newId,
        'original_name' => $file['name'],
        'url' => $filePathForDb,
        'type' => $mimeType,
        'size' => $file['size'],
        'is_image' => str_starts_with($mimeType, 'image/'),
    ]
]);
