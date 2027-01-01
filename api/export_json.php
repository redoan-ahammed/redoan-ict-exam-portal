<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../includes/functions.php';

// Security check - use correct session key
if (!is_admin()) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    die('অননুমোদিত অ্যাক্সেস');
}

$type = isset($_GET['type']) ? trim($_GET['type']) : 'questions';
$subject_id = isset($_GET['subject_id']) ? trim($_GET['subject_id']) : '';

if ($type === 'questions' && !empty($subject_id)) {
    $data = read_questions($subject_id);
    $filename = 'questions_' . $subject_id . '_' . date('Y-m-d') . '.json';
} elseif ($type === 'exams') {
    $data = read_json('exams') ?: [];
    $filename = 'exams_export_' . date('Y-m-d') . '.json';
} elseif ($type === 'subjects') {
    $data = read_json('subjects') ?: [];
    $filename = 'subjects_export_' . date('Y-m-d') . '.json';
} else {
    // Default: export all questions from first subject
    $subjects = read_json('subjects') ?: [];
    $data = [];
    foreach ($subjects as $s) {
        $qs = read_questions($s['id']);
        $data = array_merge($data, $qs);
    }
    $filename = 'all_questions_export_' . date('Y-m-d') . '.json';
}

$json = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

header('Content-Description: File Transfer');
header('Content-Type: application/json; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . strlen($json));

echo $json;
exit;
