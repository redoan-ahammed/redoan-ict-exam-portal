<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/init_dirs.php';

header('Content-Type: application/json');

// Only allow authenticated admins
if (!is_admin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded or upload error']);
    exit;
}

$temp = $_FILES['file'];

// Verify extension
$allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
$ext = strtolower(pathinfo($temp['name'], PATHINFO_EXTENSION));
if (!in_array($ext, $allowed)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid file type']);
    exit;
}

// Check file size (max 2MB)
if ($temp['size'] > 2 * 1024 * 1024) {
    http_response_code(400);
    echo json_encode(['error' => 'File too large. Max 2MB.']);
    exit;
}

// Ensure upload directory exists
if (!file_exists(UPLOAD_PATH)) {
    @mkdir(UPLOAD_PATH, 0755, true);
}

if (!is_writable(UPLOAD_PATH)) {
    http_response_code(500);
    echo json_encode(['error' => 'Upload directory not writable']);
    exit;
}

$new_name    = 'cq_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
$destination = UPLOAD_PATH . '/' . $new_name;

if (!move_uploaded_file($temp['tmp_name'], $destination)) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to move uploaded file']);
    exit;
}

// Return filename only — frontend will store it in hidden field
echo json_encode([
    'success'  => true,
    'filename' => $new_name,
    'location' => '/storage/uploads/cq-images/' . $new_name
]);
