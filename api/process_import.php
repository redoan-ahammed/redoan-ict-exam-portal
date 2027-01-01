<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

header('Content-Type: application/json');
require_once __DIR__ . '/../includes/functions.php';
if (!is_admin()) { http_response_code(403); echo json_encode(['success'=>false,'message'=>'Unauthorized']); exit; }

// Safe error reporting for AJAX
ini_set('display_errors', 0);
error_reporting(E_ALL);

$raw_data = file_get_contents('php://input');
$data = json_decode($raw_data, true);

if (!$data) {
    echo json_encode(['success' => false, 'message' => 'Invalid request data']);
    exit;
}

$subject_id = $data['subject_id'];
$chapter_id = $data['chapter_id'];
$questions_chunk = $data['questions'];
$keep_duplicates = $data['keep_duplicates'] ?? false;
$is_last_chunk = $data['is_last_chunk'] ?? false;
$create_exam = $data['create_exam'] ?? false;
$all_imported_ids = $data['all_imported_ids'] ?? []; // Accumulated IDs from frontend

try {
    $existing_questions = read_questions($subject_id);
    $existing_texts = array_map(function($q) { return normalize_text($q['question']); }, $existing_questions);
    
    $count = 0;
    $new_chunk_ids = [];
    $exam_only = $data['exam_only'] ?? false;
    
    foreach ($questions_chunk as $q) {
        $norm_q = normalize_text($q['question']);
        if (!$keep_duplicates && in_array($norm_q, $existing_texts)) continue;

        $final_q = $q['question'];

        // Handle Roman Items
        if (!empty($q['items'])) {
            $romans = ['i', 'ii', 'iii', 'iv', 'v', 'vi', 'vii', 'viii'];
            $item_str = "";
            foreach($q['items'] as $idx => $it) {
                $item_str .= "\n" . ($romans[$idx] ?? ($idx+1)) . ". " . $it;
            }
            // Remove any existing "নিচের কোনটি সঠিক?" to prevent duplication and ensure correct order
            $clean_q = preg_replace('/[\r\n]*নিচের\s+কোনটি\s+সঠিক\?*/iu', '', $final_q);
            $final_q = trim($clean_q) . "\n" . trim($item_str) . "\n\nনিচের কোনটি সঠিক?";
        }

        $nid = generate_id('q_');
        $new_chunk_ids[] = $nid;
        $new_q = [
            'id'           => $nid,
            'subject_id'   => $subject_id,
            'chapter_id'   => $chapter_id,
            'question'     => $final_q,
            'options'      => $q['options'] ?? [],
            'answer'       => $q['answer'],
            'explanation'  => $q['explanation'] ?? '',
            'stimulus'     => $q['stimulus'] ?? '',
            'is_exam_only' => $exam_only, // Mark if it should be hidden from bank
            'created_at'   => date('Y-m-d H:i:s')
        ];
        $existing_questions[] = $new_q;
        $count++;
    }
    
    // Atomic Write with Locking to prevent corruption
    if ($count > 0) {
        $lock_file = STORAGE_PATH . '/questions_' . $subject_id . '.lock';
        $lh = @fopen($lock_file, 'c');
        if ($lh !== false && @flock($lh, LOCK_EX)) {
            // Re-read fresh within lock to handle concurrent imports
            $current_fresh = read_questions($subject_id);
            // Append only new ones (avoiding duplicates if they were added in between)
            $new_ids = array_column($existing_questions, 'id');
            $existing_ids = array_column($current_fresh, 'id');
            
            foreach ($existing_questions as $q_cand) {
                if (!in_array($q_cand['id'], $existing_ids)) {
                    $current_fresh[] = $q_cand;
                }
            }
            
            write_questions($subject_id, $current_fresh);
            @flock($lh, LOCK_UN);
            @fclose($lh);
        } else {
            // Fallback
            if ($lh !== false) @fclose($lh);
            write_questions($subject_id, $existing_questions);
        }
    }

    // Handle Exam Creation on Last Chunk
    if ($is_last_chunk && $create_exam) {
        $full_id_list = array_merge($all_imported_ids, $new_chunk_ids);
        if (!empty($full_id_list)) {
            $exams = read_json('exams');
            $exam_id = generate_id('exam_');
            $new_exam = [
                'id' => $exam_id,
                'title' => "ইম্পোর্টড এক্সাম - " . date('d M Y'),
                'subject_id' => $subject_id,
                'duration' => 25,
                'questions' => $full_id_list,
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s')
            ];
            $exams[] = $new_exam;
            write_json('exams', $exams);
        }
    }

    echo json_encode([
        'success' => true, 
        'count' => $count, 
        'new_ids' => $new_chunk_ids
    ]);

} catch (Exception $e) {
    log_error("Import Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
