<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../includes/functions.php';
require_admin();

// Create a zip of the storage directory
$backup_file = 'backup_' . date('Y-m-d_H-i-s') . '.json';

// Get all data from storage
$storage_dir = __DIR__ . '/../storage/';
$all_data = [];

$files = glob($storage_dir . '*.json');
foreach ($files as $file) {
    $filename = basename($file, '.json');
    if ($filename === '_stats_cache') continue;
    $data = read_json($filename);
    $all_data[$filename] = is_array($data) ? $data : [];
}

// Also get questions from subdirectories
$question_dir = $storage_dir . 'questions/';
if (file_exists($question_dir)) {
    $q_files = glob($question_dir . '*.json');
    foreach ($q_files as $file) {
        $filename = basename($file, '.json');
        $data = read_json('questions/' . $filename);
        $all_data['questions'][$filename] = is_array($data) ? $data : [];
    }
}

header('Content-Type: application/json');
header('Content-Disposition: attachment; filename="' . $backup_file . '"');
echo json_encode($all_data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
exit();
?>