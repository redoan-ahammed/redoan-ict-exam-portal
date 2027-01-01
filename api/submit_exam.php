<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

require_once __DIR__ . '/../includes/functions.php';
$settings = read_json('settings') ?: [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('/');
}

$exam_id       = clean_input($_POST['exam_id']      ?? '');
$student_name  = clean_input($_POST['student_name'] ?? '');
$student_roll  = clean_input($_POST['student_roll'] ?? ''); // field = ID Number
$student_phone = clean_input($_POST['student_phone'] ?? '');
$duration_sec  = intval($_POST['duration_sec'] ?? 600);
$time_taken    = max(0, intval($_POST['time_taken']   ?? 0));
$answers       = $_POST['answer'] ?? [];  // array indexed by question position

if (empty($exam_id) || empty($student_name) || empty($student_roll)) {
    redirect('/?error=missing_data');
}

// ── Load exam ────────────────────────────────────────────────────────────
$exams = read_json('exams', true);
$exam  = null;
foreach ($exams as $e) {
    if (($e['id'] ?? '') === $exam_id) { $exam = $e; break; }
}
if (!$exam) {
    redirect('/?error=exam_not_found');
}
// Cap client-supplied timer at exam duration (+60s grace for submit latency)
$duration_cap = max(0, intval($exam['duration'] ?? 0)) * 60;
if ($duration_cap > 0) $time_taken = min($time_taken, $duration_cap + 60);

// ── Load questions ────────────────────────────────────────────────────────
$sub_id        = $exam['subject_id'] ?? '';
$all_questions = read_questions($sub_id);
$exam_q_ids    = $exam['questions'] ?? [];

$questions = [];
foreach ($exam_q_ids as $qid) {
    foreach ($all_questions as $q) {
        if (($q['id'] ?? '') === $qid) { $questions[] = $q; break; }
    }
}

// ── Grade ─────────────────────────────────────────────────────────────────
$negative_mark = floatval($settings['negative_mark'] ?? 0.25);
$correct_count = 0;
$wrong_count   = 0;
$skip_count    = 0;
$details       = [];

foreach ($questions as $idx => $q) {
    $student_ans = isset($answers[$idx]) ? strtolower(trim($answers[$idx])) : '';
    $correct_ans = strtolower(trim($q['answer'] ?? ''));
    
    if (empty($student_ans)) {
        $status = 'skipped';
        $skip_count++;
    } elseif ($student_ans === $correct_ans) {
        $status = 'correct';
        $correct_count++;
    } else {
        $status = 'wrong';
        $wrong_count++;
    }

    $details[] = [
        'question_id'    => $q['id'] ?? '',
        'subject_id'     => $sub_id,
        'student_answer' => strtoupper($student_ans),
        'correct_answer' => strtoupper($correct_ans),
        'status'         => $status,
    ];
}

$obtained_marks = $correct_count - ($wrong_count * $negative_mark);
$obtained_marks = max(0, $obtained_marks);
$total_questions = count($questions);

// ── Save submission ───────────────────────────────────────────────────────
// Use exclusive file lock to prevent race condition on shared hosting
$sub_file = STORAGE_PATH . '/submissions.json';
$lock_file = STORAGE_PATH . '/submissions.lock';

$submission_id = generate_id('sub_');
$submission = [
    'id'             => $submission_id,
    'exam_id'        => $exam_id,
    'student_name'   => $student_name,
    'student_roll'   => $student_roll,   // stores ID Number
    'student_phone'  => $student_phone,  // stored but hidden from PDF
    'total_questions'=> $total_questions,
    'correct_count'  => $correct_count,
    'wrong_count'    => $wrong_count,
    'skip_count'     => $skip_count,
    'obtained_marks' => round($obtained_marks, 2),
    'time_taken'     => $time_taken,
    'details'        => $details,
    'submitted_at'   => date('Y-m-d H:i:s'),
];

$write_ok = false;

// Acquire an exclusive lock using a lock file
$lh = @fopen($lock_file, 'c');
if ($lh !== false && @flock($lh, LOCK_EX)) {
    // Inside lock: read fresh, append, write
    clearstatcache(true, $sub_file);
    if (function_exists('opcache_invalidate')) {
        @opcache_invalidate($sub_file, true);
    }

    $submissions = read_json('submissions', true);
    if (!is_array($submissions)) $submissions = [];

    // Duplicate guard: same exam + roll within 2 minutes = resubmission, keep first
    foreach ($submissions as $existing_sub) {
        if (($existing_sub['exam_id'] ?? '') === $exam_id
            && (string)($existing_sub['student_roll'] ?? '') === (string)$student_roll
            && abs(time() - strtotime($existing_sub['submitted_at'] ?? '')) <= 120) {
            $submission_id = $existing_sub['id'] ?? $submission_id;
            $write_ok = true;
            break;
        }
    }
    if (!$write_ok) {
    $submissions[] = $submission;
    $write_ok = write_json('submissions', $submissions);
    }

    @flock($lh, LOCK_UN);
    @fclose($lh);
} else {
    // Lock file open failed or lock failed — fallback: direct write_json (which has internal locking)
    if ($lh !== false) @fclose($lh);

    clearstatcache(true, $sub_file);
    $submissions = read_json('submissions', true);
    if (!is_array($submissions)) $submissions = [];
    // Duplicate guard: same exam + roll within 2 minutes = resubmission, keep first
    foreach ($submissions as $existing_sub) {
        if (($existing_sub['exam_id'] ?? '') === $exam_id
            && (string)($existing_sub['student_roll'] ?? '') === (string)$student_roll
            && abs(time() - strtotime($existing_sub['submitted_at'] ?? '')) <= 120) {
            $submission_id = $existing_sub['id'] ?? $submission_id;
            $write_ok = true;
            break;
        }
    }
    if (!$write_ok) {
    $submissions[] = $submission;
    $write_ok = write_json('submissions', $submissions);
    }
}

if (!$write_ok) {
    // Retry once after short delay
    usleep(300000); // 0.3 second
    clearstatcache(true, $sub_file);
    $submissions_retry = read_json('submissions', true);
    if (!is_array($submissions_retry)) $submissions_retry = [];
    $already_saved = false;
    foreach ($submissions_retry as $s) {
        if (($s['id'] ?? '') === $submission_id) { $already_saved = true; break; }
    }
    if (!$already_saved) {
        $submissions_retry[] = $submission;
        $write_ok = write_json('submissions', $submissions_retry);
    } else {
        $write_ok = true;
    }
}

if (!$write_ok) {
    log_error("CRITICAL: Failed to save submission for student: $student_name, exam: $exam_id");
}

// ── Redirect to result page ────────────────────────────────────────────────
// Only show instant result if "show_result_instantly" is explicitly ON
$show_instantly = !empty($exam['settings']['show_result_instantly']);

if ($show_instantly) {
    // Build instant result page URL with result data in session
    $_SESSION['instant_result'] = [
        'student_name'    => $student_name,
        'exam_title'      => $exam['title'] ?? 'পরীক্ষা',
        'total_questions' => $total_questions,
        'correct_count'   => $correct_count,
        'wrong_count'     => $wrong_count,
        'skip_count'      => $skip_count,
        'obtained_marks'  => round($obtained_marks, 2),
        'time_taken'      => $time_taken,
        'negative_mark'   => $negative_mark,
    ];
    redirect('/result.php');
} else {
    // No result shown — congratulations only
    redirect('/thanks.php?name=' . urlencode($student_name) . '&exam=' . urlencode($exam['title'] ?? ''));
}
