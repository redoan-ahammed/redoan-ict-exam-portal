<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

/**
 * Directory Initialization - Creates all required storage folders
 * Call once on first setup or include in config
 */
require_once __DIR__ . '/../includes/config.php';

$dirs = [
    STORAGE_PATH,
    STORAGE_PATH . '/logs',
    STORAGE_PATH . '/uploads',
    STORAGE_PATH . '/uploads/cq-images',
    STORAGE_PATH . '/questions',
    STORAGE_PATH . '/backups',
    STORAGE_PATH . '/backups/questions',
    STORAGE_PATH . '/uploads/profile',
];

foreach ($dirs as $dir) {
    if (!file_exists($dir)) {
        @mkdir($dir, 0755, true);
    }
    // Ensure .htaccess protection for sensitive dirs
    if (in_array($dir, [STORAGE_PATH . '/logs', STORAGE_PATH . '/backups'])) {
        $htaccess = $dir . '/.htaccess';
        if (!file_exists($htaccess)) {
            @file_put_contents($htaccess, "Order deny,allow\nDeny from all\n");
        }
    }
}

// Initialize empty JSON files if missing
$json_files = [
    STORAGE_PATH . '/questions.json' => '[]',
    STORAGE_PATH . '/subjects.json' => '[]',
    STORAGE_PATH . '/exams.json' => '[]',
    STORAGE_PATH . '/submissions.json' => '[]',
    STORAGE_PATH . '/cq_questions.json' => '[]',
    STORAGE_PATH . '/chapters.json' => '[]',
    STORAGE_PATH . '/admins.json' => '[]',
    STORAGE_PATH . '/settings.json' => '{"institute_name":"MCQ EMS","negative_mark":0.25}',
];
foreach ($json_files as $path => $default) {
    if (!file_exists($path)) {
        @file_put_contents($path, $default);
    }
}

if (php_sapi_name() === 'cli' || (isset($_GET['init']) && is_admin())) {
    echo json_encode(['status' => 'ok', 'message' => 'Directories initialized']);
}
