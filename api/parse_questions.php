<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../includes/functions.php';
header('Content-Type: application/json; charset=utf-8');

if (!is_admin()) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method Not Allowed']);
    exit;
}

// Accept both form-data and raw JSON body
$text         = '';
$answers_text = '';
$mode         = 'mcq';

$raw = file_get_contents('php://input');
if (!empty($raw) && ($json_body = json_decode($raw, true)) !== null) {
    $text         = $json_body['text']         ?? '';
    $answers_text = $json_body['answers_text'] ?? '';
    $mode         = $json_body['mode']         ?? 'mcq';
} else {
    $text         = $_POST['text']         ?? '';
    $answers_text = $_POST['answers_text'] ?? '';
    $mode         = $_POST['mode']         ?? 'mcq';
}

if (empty(trim($text))) {
    echo json_encode(['questions' => [], 'cq_list' => []]);
    exit;
}

// ── CQ mode ───────────────────────────────────────────────────────────────────
if ($mode === 'cq') {
    $cq_list = parse_cq_text($text);
    echo json_encode(['cq_list' => $cq_list, 'questions' => []], JSON_UNESCAPED_UNICODE);
    exit;
}

// ── MCQ mode ─────────────────────────────────────────────────────────────────
$pre_map = [];
if (!empty(trim($answers_text))) {
    $pre_map = parse_answer_key($answers_text);
}

$questions = parse_mcq_text($text, $pre_map);

$output = [];
foreach ($questions as $q) {
    $q_text = $q['question'];
    if (!empty($q['items'])) {
        $romans = ['i','ii','iii','iv','v','vi','vii','viii'];
        $item_str = '';
        foreach ($q['items'] as $idx => $it) {
            $item_str .= "\n" . ($romans[$idx] ?? ($idx + 1)) . '. ' . $it;
        }
        if (mb_strpos($q_text, 'নিচের কোনটি সঠিক', 0, 'UTF-8') === false) {
            $q_text .= $item_str . "\n\nনিচের কোনটি সঠিক?";
        } else {
            $q_text .= $item_str;
        }
    }

    $output[] = [
        'num'          => $q['num'],
        'question'     => $q_text,
        'stimulus'     => $q['stimulus'],
        'options'      => [
            'A' => $q['options']['A'] ?? '',
            'B' => $q['options']['B'] ?? '',
            'C' => $q['options']['C'] ?? '',
            'D' => $q['options']['D'] ?? '',
        ],
        'answer'       => $q['answer'] ?: 'A',
        'items'        => $q['items'],
        'difficulty'   => $q['difficulty'] ?? 'medium',
        'explanation'  => $q['explanation'] ?? '',
        'is_duplicate' => false,
    ];
}

echo json_encode(['questions' => $output, 'cq_list' => []], JSON_UNESCAPED_UNICODE);
exit;
