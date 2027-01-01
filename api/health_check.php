<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

/**
 * Internal Health Check System
 * Access: /api/health_check.php
 */
require_once __DIR__ . '/../includes/functions.php';
require_admin();

header('Content-Type: application/json');

$checks = [];

// 1. Storage folder permissions
$storage_dirs = [
    STORAGE_PATH,
    STORAGE_PATH . '/logs',
    STORAGE_PATH . '/uploads',
    STORAGE_PATH . '/questions',
    STORAGE_PATH . '/backups',
];
foreach ($storage_dirs as $dir) {
    if (!file_exists($dir)) @mkdir($dir, 0755, true);
    $checks['dirs'][basename($dir)] = [
        'exists' => file_exists($dir),
        'writable' => is_writable($dir),
    ];
}

// 2. JSON Files integrity
$json_files = ['settings', 'subjects', 'exams', 'submissions', 'cq_questions', 'seo_settings'];
foreach ($json_files as $f) {
    $path = STORAGE_PATH . '/' . $f . '.json';
    $ok = false;
    $msg = 'missing';
    if (file_exists($path)) {
        $content = @file_get_contents($path);
        if ($content !== false) {
            $data = json_decode($content, true);
            $ok = (json_last_error() === JSON_ERROR_NONE);
            $msg = $ok ? 'ok' : 'invalid json: ' . json_last_error_msg();
        } else {
            $msg = 'unreadable';
        }
    }
    $checks['json'][$f] = ['status' => $ok ? 'ok' : 'error', 'message' => $msg];
}

// 3. PHP Config
$checks['php'] = [
    'version' => PHP_VERSION,
    'memory_limit' => ini_get('memory_limit'),
    'max_execution_time' => ini_get('max_execution_time'),
    'upload_max_filesize' => ini_get('upload_max_filesize'),
    'post_max_size' => ini_get('post_max_size'),
    'display_errors' => ini_get('display_errors') ? 'ON (bad for prod)' : 'OFF (good)',
];

// 4. Route check (basic file existence)
$routes = [
    'index.php' => BASE_PATH . '/index.php',
    'exam.php' => BASE_PATH . '/exam.php',
    'admin/index.php' => BASE_PATH . '/admin/index.php',
    'admin/questions.php' => BASE_PATH . '/admin/questions.php',
    'admin/exams.php' => BASE_PATH . '/admin/exams.php',
];
foreach ($routes as $name => $path) {
    $checks['routes'][$name] = file_exists($path) ? 'ok' : 'missing';
}

// 5. Error log size
$log_file = STORAGE_PATH . '/logs/error.log';
$checks['error_log'] = [
    'exists' => file_exists($log_file),
    'size' => file_exists($log_file) ? round(filesize($log_file) / 1024, 2) . ' KB' : '0 KB',
    'last_10_lines' => file_exists($log_file) ? implode("\n", array_slice(file($log_file), -10)) : '',
];

$all_ok = true;
foreach ($checks['json'] as $v) if ($v['status'] !== 'ok') $all_ok = false;
foreach ($checks['dirs'] as $v) if (!$v['writable']) $all_ok = false;

echo json_encode([
    'status' => $all_ok ? 'healthy' : 'issues_found',
    'timestamp' => date('Y-m-d H:i:s'),
    'checks' => $checks
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
