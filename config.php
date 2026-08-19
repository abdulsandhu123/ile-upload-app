<?php
// Never let raw PHP warnings/errors leak into what should be a JSON response
error_reporting(E_ALL);
ini_set('display_errors', '0');

// str_starts_with() only exists on PHP 8.0+; polyfill for older servers
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        return $needle === '' || strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

// ---- Database configuration ----
// Update these values to match your local MySQL setup
define('DB_HOST', 'localhost');
define('DB_NAME', 'file_upload_app');
define('DB_USER', 'root');
define('DB_PASS', '');

// ---- Upload configuration ----
define('UPLOAD_DIR', __DIR__ . '/uploads/');   // physical folder on server
define('UPLOAD_URL', 'uploads/');              // relative URL used by the browser
define('MAX_FILE_SIZE', 5 * 1024 * 1024);      // 5 MB, must match frontend check

// ---- Storage driver ----
// 'local'       -> saves files into UPLOAD_DIR on this server (default, zero setup)
// 'cloudinary'  -> uploads to Cloudinary's CDN and stores the returned URL instead
define('STORAGE_DRIVER', 'local');

// Only needed if STORAGE_DRIVER is 'cloudinary'. Create a free account at
// https://cloudinary.com, then create an UNSIGNED upload preset
// (Settings -> Upload -> Upload presets -> Add preset -> Signing Mode: Unsigned).
define('CLOUDINARY_CLOUD_NAME', 'your-cloud-name');
define('CLOUDINARY_UPLOAD_PRESET', 'your-unsigned-preset');

// Allowed mime types => allowed extensions
define('ALLOWED_TYPES', [
    'image/jpeg' => ['jpg', 'jpeg'],
    'image/png'  => ['png'],
    'image/gif'  => ['gif'],
    'image/webp' => ['webp'],
    'application/pdf' => ['pdf'],
]);

function getDbConnection(): mysqli {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        http_response_code(500);
        die(json_encode(['success' => false, 'message' => 'Database connection failed: ' . $conn->connect_error]));
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}

// Ensures that even a fatal PHP error (missing function, undefined class, etc.)
// still results in a valid JSON response instead of a raw HTML error page
// that breaks JSON.parse() on the frontend.
function registerJsonSafetyNet(): void {
    header('Content-Type: application/json');
    ob_start();
    register_shutdown_function(function () {
        $error = error_get_last();
        if ($error && in_array($error['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true)) {
            if (ob_get_length()) {
                ob_end_clean();
            }
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Server error: ' . $error['message'],
            ]);
        }
    });
}
