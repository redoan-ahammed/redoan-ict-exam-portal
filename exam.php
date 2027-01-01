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

require_once __DIR__ . '/includes/functions.php';
$settings = read_json('settings') ?: [];

// ── Collect student info from GET (form submits here) ─────────────────────
$student_name  = clean_input($_GET['student_name']  ?? ($_POST['student_name'] ?? ''));
$student_id    = clean_input($_GET['student_roll']   ?? ($_POST['student_roll'] ?? ''));
$student_phone = clean_input($_GET['student_phone']  ?? ($_POST['student_phone'] ?? ''));
$exam_id       = clean_input($_GET['exam_id']        ?? ($_POST['exam_id'] ?? ''));

// ── Validate exam ─────────────────────────────────────────────────────────
$exams = read_json('exams', true);
$exam  = null;
if (!empty($exam_id)) {
    $found = array_filter($exams, function($e) use ($exam_id) { return ($e['id'] ?? '') === $exam_id; });
    $exam  = !empty($found) ? reset($found) : null;
}

// ── Redirect to home if exam not found or student info missing ────────────
if (!$exam) {
    redirect('/?error=exam_not_found');
}
if (empty($student_name) || empty($student_id)) {
    redirect('/?exam_id=' . urlencode($exam_id) . '&error=missing_info');
}

// ── Check exam status ─────────────────────────────────────────────────────
$now    = time();
$status = $exam['status'] ?? 'published';
if ($status === 'draft' || $status === 'expired') {
    redirect('/?error=exam_closed');
}
// ── Scheduled exam: start_date চেক ───────────────────────────────────────
$start_ts = !empty($exam['start_date']) ? strtotime($exam['start_date']) : 0;
if ($start_ts > 0 && $now < $start_ts) {
    // পরীক্ষা এখনো শুরু হয়নি — countdown দেখাও
    $secs_left   = $start_ts - $now;
    $exam_title_sc = htmlspecialchars($exam['title'] ?? 'পরীক্ষা', ENT_QUOTES, 'UTF-8');
    $start_label = date('d M Y, h:i A', $start_ts);
    ?><!DOCTYPE html>
<html lang="bn"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta http-equiv="refresh" content="60">
<title>পরীক্ষা শুরু হয়নি | <?php echo $exam_title_sc; ?></title>
<script src="//cdn.tailwindcss.com"></script>
<link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;700;900&display=swap" rel="stylesheet">
<style>body{font-family:'Hind Siliguri',sans-serif;background:#f0f4f8;}</style>
</head><body class="min-h-screen flex items-center justify-center p-6">
<div class="text-center max-w-md">
    <div class="w-20 h-20 bg-indigo-100 rounded-3xl flex items-center justify-center mx-auto mb-6">
        <svg xmlns="http://www.w3.org/2000/svg" class="w-10 h-10 text-indigo-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
    </div>
    <span class="inline-block py-1.5 px-4 bg-amber-100 text-amber-700 rounded-full text-xs font-black tracking-widest uppercase mb-4">শীঘ্রই আসছে</span>
    <h1 class="text-2xl font-black text-slate-800 mb-2"><?php echo $exam_title_sc; ?></h1>
    <p class="text-slate-500 text-sm mb-6">এই পরীক্ষা এখনো শুরু হয়নি। শুরুর সময়: <strong><?php echo $start_label; ?></strong></p>
    <div class="flex justify-center gap-4 mb-8" id="countdown">
        <?php
        $cd_h = floor($secs_left / 3600);
        $cd_m = floor(($secs_left % 3600) / 60);
        $cd_s = $secs_left % 60;
        foreach ([[$cd_h,'ঘণ্টা'],[$cd_m,'মিনিট'],[$cd_s,'সেকেন্ড']] as [$val,$lbl]):
        ?>
        <div class="bg-white rounded-2xl p-4 shadow-sm border border-slate-100 min-w-[72px]">
            <div class="text-3xl font-black text-indigo-600" id="cd-<?php echo $lbl; ?>"><?php echo str_pad($val,2,'0',STR_PAD_LEFT); ?></div>
            <div class="text-[9px] font-black text-slate-400 uppercase tracking-widest mt-1"><?php echo $lbl; ?></div>
        </div>
        <?php endforeach; ?>
    </div>
    <a href="<?php echo esc(url_for('/')); ?>" class="inline-block bg-indigo-600 text-white px-6 py-2.5 rounded-xl font-black text-sm hover:bg-indigo-700 transition-colors">← হোমে ফিরুন</a>
</div>
<script>
var end = <?php echo $start_ts; ?> * 1000;
function tick(){
    var diff = Math.max(0, Math.floor((end - Date.now()) / 1000));
    var h = Math.floor(diff/3600), m = Math.floor((diff%3600)/60), s = diff%60;
    var pad = n => String(n).padStart(2,'0');
    var el = document.getElementById('cd-ঘণ্টা'); if(el) el.textContent = pad(h);
    el = document.getElementById('cd-মিনিট'); if(el) el.textContent = pad(m);
    el = document.getElementById('cd-সেকেন্ড'); if(el) el.textContent = pad(s);
    if(diff === 0) location.reload();
}
setInterval(tick, 1000); tick();
</script>
</body></html>
    <?php exit;
}
$end = !empty($exam['end_date']) ? strtotime($exam['end_date']) : 0;
if ($end > 0 && $now > $end) {
    redirect('/?error=exam_expired');
}

// ── Load questions for this exam ──────────────────────────────────────────
$sub_id        = $exam['subject_id'] ?? '';
$all_questions = !empty($sub_id) ? read_questions($sub_id) : [];
$exam_q_ids    = $exam['questions'] ?? [];

$questions = [];
foreach ($exam_q_ids as $qid) {
    $found_q = null;
    foreach ($all_questions as $q) {
        if (($q['id'] ?? '') === $qid) { $found_q = $q; break; }
    }
    // Fallback: if exam has no subject_id (older imports) or question not found in
    // the recorded subject, search across ALL subject question files so the exam
    // still works instead of showing "এই পরীক্ষায় কোন প্রশ্ন নেই".
    if ($found_q === null) {
        $all_subjects = read_json('subjects', true);
        foreach ($all_subjects as $sub) {
            $sid = $sub['id'] ?? '';
            if (empty($sid) || $sid === $sub_id) continue;
            $sub_qs = read_questions($sid);
            foreach ($sub_qs as $sq) {
                if (($sq['id'] ?? '') === $qid) { $found_q = $sq; break 2; }
            }
        }
    }
    if ($found_q !== null) {
        $questions[] = $found_q;
    }
}

if (empty($questions)) {
    redirect('/?error=no_questions');
}

// ── Shuffle options if setting enabled ────────────────────────────────────
$random_options = !empty($exam['settings']['random_options']);
$duration_sec   = intval($exam['duration'] ?? 10) * 60;
$tab_lock       = !empty($exam['settings']['tab_lock']);
$theme          = $exam['settings']['theme'] ?? 'classic';

$exam_title = htmlspecialchars($exam['title'] ?? 'পরীক্ষা', ENT_QUOTES, 'UTF-8');
$institute  = htmlspecialchars($settings['institute_name'] ?? 'MCQ EMS', ENT_QUOTES, 'UTF-8');
$option_keys = ['a', 'b', 'c', 'd'];
?>
<!DOCTYPE html>
<html lang="bn">
<head>
    <script>
        // Prevent ProFreeHost ad injection from breaking fetch/JS
        (function() {
            try {
                var f = window.fetch;
                Object.defineProperty(window, 'fetch', {
                    get: function() { return f; },
                    set: function(v) { f = v; },
                    configurable: true,
                    enumerable: true
                });
            } catch (e) {}
        })();
    </script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <meta name="robots" content="noindex, nofollow">
    <?php render_favicon(); ?>
    <title><?php echo $exam_title; ?> | <?php echo $institute; ?></title>
    <meta name="description" content="<?php echo esc($exam['description'] ?? ($exam_title . ' - অনলাইন MCQ পরীক্ষা')); ?>">
    <!-- Preconnect -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <script src="//cdn.tailwindcss.com"></script>
    <link href="//fonts.googleapis.com/css2?family=Hind+Siliguri:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Hind Siliguri', sans-serif; background-color: #f0f4f8; }
        /* ── Rich content: table, list, code ── */
        .q-content table { border-collapse: collapse; width: 100%; margin: 0.5rem 0; font-size: 0.875rem; }
        .q-content th, .q-content td { border: 1px solid #cbd5e1; padding: 0.4rem 0.65rem; text-align: left; }
        .q-content th { background: #e0e7ff; font-weight: 700; color: #3730a3; }
        .q-content tr:nth-child(even) td { background: #f8fafc; }
        .q-content ul { list-style: disc; padding-left: 1.4rem; margin: 0.25rem 0; }
        .q-content ol { list-style: decimal; padding-left: 1.4rem; margin: 0.25rem 0; }
        .q-content li { margin-bottom: 0.15rem; }
        .q-content pre, .q-content code { font-family: monospace; background: #f1f5f9; border-radius: 4px; padding: 0.15rem 0.4rem; font-size: 0.8rem; white-space: pre-wrap; word-break: break-all; }
        .q-content pre { display: block; padding: 0.5rem 0.75rem; margin: 0.35rem 0; }
        .q-content blockquote { border-left: 3px solid #6366f1; padding-left: 0.75rem; color: #475569; margin: 0.35rem 0; font-style: italic; }
        .q-content p { margin-bottom: 0.35rem; }
        .q-content h1,.q-content h2,.q-content h3,.q-content h4 { font-weight: 700; margin: 0.4rem 0 0.2rem; }
        .q-content figure { margin: 0.5rem 0; }
        .q-content figcaption { font-size: 0.8rem; color: #64748b; text-align: center; }
        /* Dark mode table */
        body.theme-dark .q-content th { background: #312e81; color: #c7d2fe; border-color: #4338ca; }
        body.theme-dark .q-content td { border-color: #334155; }
        body.theme-dark .q-content tr:nth-child(even) td { background: #1e293b; }
        body.theme-dark .q-content pre, body.theme-dark .q-content code { background: #0f172a; color: #a5f3fc; }
        .option-label { cursor: pointer; transition: all .15s; }
        .option-label:hover { border-color: #6366f1; background: #eef2ff; }
        input[type="radio"]:checked + .option-label { border-color: #4f46e5; background: #eef2ff; color: #3730a3; font-weight: 700; }
        #timer-bar { transition: width 1s linear; }
        /* ALL questions visible - single page scrollable */
        .question-card { display: block; }
        
        /* ── Dark Mode Overrides ── */
        body.theme-dark { background-color: #0f172a !important; color: #f8fafc !important; }
        body.theme-dark .bg-slate-50 { background-color: #0f172a !important; }
        body.theme-dark .bg-white { background-color: #1e293b !important; border-color: #334155 !important; color: #f8fafc !important; }
        body.theme-dark .text-slate-800 { color: #f1f5f9 !important; }
        body.theme-dark .text-slate-700 { color: #e2e8f0 !important; }
        body.theme-dark .text-slate-600 { color: #cbd5e1 !important; }
        body.theme-dark .text-slate-500 { color: #94a3b8 !important; }
        body.theme-dark .border-slate-200 { border-color: #334155 !important; }
        body.theme-dark .bg-slate-100 { background-color: #334155 !important; }
        body.theme-dark .bg-indigo-50 { background-color: #312e81 !important; border-color: #4338ca !important; }
        body.theme-dark .text-indigo-800 { color: #c7d2fe !important; }
        body.theme-dark .option-label:hover { border-color: #6366f1; background: #1e1b4b !important; }
        body.theme-dark input[type="radio"]:checked + .option-label { border-color: #818cf8 !important; background: #312e81 !important; color: #e0e7ff !important; }
    </style>
</head>
<body class="min-h-screen flex flex-col bg-slate-50 theme-<?php echo esc($theme); ?>">

<!-- Top Bar -->
<div class="sticky top-0 z-50 bg-white border-b border-slate-200 shadow-sm px-4 py-3 flex items-center justify-between gap-4">
    <div class="flex items-center gap-3 min-w-0">
        <div class="w-8 h-8 bg-indigo-600 rounded-lg flex items-center justify-center text-white shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 9 3 12 0v-5"/></svg>
        </div>
        <div class="min-w-0">
            <div class="text-xs font-black text-slate-800 truncate"><?php echo $exam_title; ?></div>
            <div class="text-[10px] text-slate-500 font-bold truncate"><?php echo htmlspecialchars($student_name, ENT_QUOTES, 'UTF-8'); ?> | আইডি: <?php echo htmlspecialchars($student_id, ENT_QUOTES, 'UTF-8'); ?></div>
        </div>
    </div>
    <!-- Timer -->
    <div class="shrink-0 flex flex-col items-end gap-1">
        <div id="timer-display" class="text-lg font-black text-indigo-700 tabular-nums"></div>
        <div class="w-32 h-1.5 bg-slate-100 rounded-full overflow-hidden">
            <div id="timer-bar" class="h-full bg-indigo-500 rounded-full" style="width:100%"></div>
        </div>
    </div>
</div>

<div class="max-w-3xl mx-auto w-full p-4">

    <!-- Answered Counter -->
    <div class="flex items-center justify-between mb-4 px-1">
        <div class="text-xs font-bold text-slate-500">মোট প্রশ্ন: <span class="text-indigo-600 font-black"><?php echo count($questions); ?></span></div>
        <div class="text-xs font-bold text-slate-500">উত্তর দেওয়া: <span id="answered-count" class="text-emerald-600 font-black">0</span> / <?php echo count($questions); ?></div>
    </div>

    <!-- Single Page Exam Form — all questions visible at once -->
    <form id="exam-form" method="POST" action="<?php echo esc(url_for('/api/submit_exam.php')); ?>">
        <input type="hidden" name="exam_id"       value="<?php echo htmlspecialchars($exam_id, ENT_QUOTES); ?>">
        <input type="hidden" name="student_name"  value="<?php echo htmlspecialchars($student_name, ENT_QUOTES); ?>">
        <input type="hidden" name="student_roll"  value="<?php echo htmlspecialchars($student_id, ENT_QUOTES); ?>">
        <input type="hidden" name="student_phone" value="<?php echo htmlspecialchars($student_phone, ENT_QUOTES); ?>">
        <input type="hidden" name="duration_sec"  value="<?php echo $duration_sec; ?>">
        <input type="hidden" id="time_taken_field" name="time_taken" value="0">

        <?php
        // ── Pre-build stimulus → linked serials map for passage numbering ──
        $stimulus_serials = [];
        foreach ($questions as $pi => $pq) {
            $stim = trim((string)($pq['stimulus'] ?? ''));
            $stim = strip_stimulus_header_text($stim);
            if ($stim !== '') {
                $stimulus_serials[$stim][] = $pi + 1;
            }
        }
        $bn_map = ['0'=>'০','1'=>'১','2'=>'২','3'=>'৩','4'=>'৪','5'=>'৫','6'=>'৬','7'=>'৭','8'=>'৮','9'=>'৯'];
        function to_bn_num($n) {
            global $bn_map;
            return strtr((string)$n, $bn_map);
        }
        // Build dynamic header "নিচের উদ্দীপকটি পড়ো এবং X-Y নং প্রশ্নের উত্তর দাও:" using current exam serials
        function build_stim_header_exam($serials) {
            if (empty($serials)) return '';
            if (count($serials) === 1) {
                return 'নিচের উদ্দীপকটি পড়ো এবং ' . to_bn_num($serials[0]) . ' নং প্রশ্নের উত্তর দাও:';
            }
            sort($serials);
            $is_seq = true;
            for ($i = 1; $i < count($serials); $i++) {
                if ($serials[$i] !== $serials[$i-1] + 1) { $is_seq = false; break; }
            }
            if ($is_seq) {
                return 'নিচের উদ্দীপকটি পড়ো এবং ' . to_bn_num($serials[0]) . '-' . to_bn_num(end($serials)) . ' নং প্রশ্নের উত্তর দাও:';
            }
            $bn = array_map('to_bn_num', $serials);
            $last = array_pop($bn);
            return 'নিচের উদ্দীপকটি পড়ো এবং ' . implode(', ', $bn) . ' ও ' . $last . ' নং প্রশ্নের উত্তর দাও:';
        }
        // Track which stimulus groups have been rendered (show passage only once per group)
        $exam_stim_rendered = [];

        foreach ($questions as $idx => $q):
            $opts = [];
            // Schema A: flat keys 'a','b','c','d' (manual create via admin/questions.php)
            foreach ($option_keys as $k) {
                if (!empty($q[$k])) $opts[$k] = $q[$k];
            }
            // Schema B: 'options' associative array with keys 'A','B','C','D' or 'a','b','c','d'
            // (used by api/process_import.php, api/parse_questions.php, admin/smart_import.php)
            if (empty($opts) && !empty($q['options']) && is_array($q['options'])) {
                foreach ($q['options'] as $ok => $ov) {
                    $lk = strtolower((string)$ok);
                    if (in_array($lk, $option_keys, true) && !empty($ov)) {
                        $opts[$lk] = $ov;
                    }
                }
            }
            if ($random_options && count($opts) === 4) {
                $keys = array_keys($opts);
                shuffle($keys);
                $shuffled = [];
                foreach ($keys as $k) $shuffled[$k] = $opts[$k];
                $opts = $shuffled;
            }
            $qn   = $idx + 1;
            $type = $q['type'] ?? 'normal';

            // ── Roman MCQ: split roman statements from main question text ──
            // Auto-detect roman items even when $type isn't explicitly 'roman'
            // (imported questions often miss the type field but contain i./ii./iii. lines).
            $question_main    = $q['question'] ?? '';
            $roman_statements = [];
            $has_roman_lines = (bool)preg_match('/(?:^|\s)i\.\s+.+?\s+ii\.\s/ui', $question_main);
            if ($type === 'roman' || $has_roman_lines) {
                // Normalise: ensure roman markers ("i.", "ii.", "iii.", "iv.", "v.") start on their own line.
                $question_main = preg_replace('/\s+(i{1,3}|iv|v|vi{0,3})\.\s+/ui', "\n$1. ", $question_main);
                $lines = preg_split('/\r?\n/', $question_main);
                $main_parts = [];
                foreach ($lines as $line) {
                    if (preg_match('/^\s*(i{1,3}|iv|v|vi{0,3})\.\s*/ui', $line)) {
                        $roman_statements[] = trim($line);
                    } else {
                        $main_parts[] = $line;
                    }
                }
                $question_main = implode("\n", $main_parts);
            }

            // ── Passage: build dynamic উদ্দীপক header (auto-link to current exam serials) ─────────────────────
            $passage_header = '';
            $stim = trim((string)($q['stimulus'] ?? ''));
            $stim = strip_stimulus_header_text($stim); // Clean any embedded header remnants
            $show_stim_block = false;
            if ($stim !== '' && empty($exam_stim_rendered[$stim])) {
                $show_stim_block = true;
                $exam_stim_rendered[$stim] = true;
                $serials_for_stim = $stimulus_serials[$stim] ?? [$idx + 1];
                $passage_header = build_stim_header_exam($serials_for_stim);
            }
        ?>
        <div class="question-card bg-white border border-slate-200 rounded-2xl p-5 mb-4 shadow-sm" id="qcard-<?php echo $idx; ?>">
            <div class="flex items-center justify-between mb-3">
                <span class="text-[10px] font-black text-indigo-600 bg-indigo-50 px-3 py-1 rounded-full uppercase tracking-widest">প্রশ্ন <?php echo $qn; ?></span>
                <?php if ($type !== 'normal'): ?>
                <span class="text-[9px] font-black text-slate-400 bg-slate-100 px-2 py-1 rounded-full uppercase tracking-widest"><?php echo $type; ?></span>
                <?php endif; ?>
            </div>

            <?php if ($show_stim_block && !empty($stim)): ?>
            <div class="mb-4">
                <?php if ($passage_header): ?>
                <div class="text-[10px] font-black text-indigo-600 uppercase tracking-wide mb-2"><?php echo $passage_header; ?></div>
                <?php endif; ?>
                <div class="q-content bg-slate-50 border-l-4 border-indigo-400 p-4 rounded-r-xl text-sm text-slate-700 font-medium leading-relaxed">
                    <?php echo format_question_content($stim); ?>
                </div>
            </div>
            <?php endif; ?>

            <div class="q-content text-base font-bold text-slate-800 mb-3 leading-relaxed">
                <?php echo $qn; ?>. <?php echo format_question_content($question_main); ?>
            </div>

            <?php if (!empty($roman_statements)): ?>
            <div class="bg-indigo-50 border border-indigo-100 rounded-xl px-4 py-3 mb-4 space-y-1.5">
                <?php foreach ($roman_statements as $rs): ?>
                <div class="q-content text-sm text-slate-700 font-medium leading-relaxed block w-full"><?php echo format_question_content($rs); ?></div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="space-y-2">
                <?php foreach ($opts as $k => $opt_text): ?>
                <div class="flex items-start gap-0">
                    <input type="radio" name="answer[<?php echo $idx; ?>]" id="q<?php echo $idx; ?>_<?php echo $k; ?>" value="<?php echo $k; ?>" class="sr-only" data-q="<?php echo $idx; ?>">
                    <label for="q<?php echo $idx; ?>_<?php echo $k; ?>" class="option-label flex items-start gap-3 w-full border border-slate-200 rounded-xl px-4 py-3 text-sm text-slate-700">
                        <span class="shrink-0 w-6 h-6 rounded-full bg-slate-100 flex items-center justify-center text-[10px] font-black text-indigo-600 uppercase mt-0.5"><?php echo $k; ?></span>
                        <span class="q-content flex-1"><?php echo format_question_content($opt_text); ?></span>
                    </label>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <!-- Submit Button at bottom -->
        <div class="sticky bottom-4 mt-6">
            <button type="button" onclick="confirmSubmit()" class="w-full py-4 bg-emerald-600 text-white rounded-2xl font-black text-base hover:bg-emerald-700 transition-all shadow-xl shadow-emerald-200">
                ✓ পরীক্ষা জমা দিন
            </button>
        </div>
    </form>
</div>

<!-- Submit Confirm Modal -->
<div id="submit-modal" class="hidden fixed inset-0 bg-slate-900/70 backdrop-blur-sm z-50 flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-8 max-w-sm w-full shadow-2xl text-center">
        <div class="w-16 h-16 bg-amber-100 rounded-full flex items-center justify-center mx-auto mb-4">
            <svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        </div>
        <h3 class="text-lg font-black text-slate-800 mb-2">পরীক্ষা জমা দিচ্ছেন?</h3>
        <p id="modal-msg" class="text-sm text-slate-500 font-medium mb-6">সব প্রশ্নের উত্তর চেক করুন।</p>
        <div class="flex gap-3">
            <button onclick="document.getElementById('submit-modal').classList.add('hidden')" class="flex-1 py-3 bg-slate-100 text-slate-600 rounded-xl font-black text-sm hover:bg-slate-200 transition-all">বাতিল</button>
            <button onclick="doSubmit()" class="flex-1 py-3 bg-emerald-600 text-white rounded-xl font-black text-sm hover:bg-emerald-700 transition-all">জমা দিন ✓</button>
        </div>
    </div>
</div>

<!-- Tab Lock Warning -->
<?php if ($tab_lock): ?>
<div id="tab-warn" class="hidden fixed inset-0 bg-red-900/90 z-[100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl p-8 max-w-sm text-center">
        <div class="text-4xl mb-4">⚠️</div>
        <h3 class="text-lg font-black text-red-600 mb-2">ট্যাব পরিবর্তন সনাক্ত!</h3>
        <p class="text-sm text-slate-500 font-medium mb-4">পরীক্ষার সময় অন্য ট্যাবে যাওয়া নিষিদ্ধ।</p>
        <button onclick="document.getElementById('tab-warn').classList.add('hidden')" class="px-6 py-2.5 bg-indigo-600 text-white rounded-xl font-black text-sm">পরীক্ষায় ফিরুন</button>
    </div>
</div>
<?php endif; ?>

<script>
const TOTAL_Q      = <?php echo count($questions); ?>;
const DURATION_SEC = <?php echo $duration_sec; ?>;
let startTime      = Date.now();
let answered       = new Array(TOTAL_Q).fill(false);
let timerInterval;
let remaining = DURATION_SEC;

// ── Timer ──────────────────────────────────────────────────────────────────
function updateTimer() {
    const elapsed = Math.floor((Date.now() - startTime) / 1000);
    remaining = DURATION_SEC - elapsed;

    if (remaining <= 0) { 
        clearInterval(timerInterval); 
        document.getElementById('modal-msg').innerHTML = '<span class="text-rose-600 font-black text-lg">সময় শেষ!</span><br>পরীক্ষা স্বয়ংক্রিয়ভাবে জমা দেওয়া হচ্ছে...';
        document.getElementById('submit-modal').classList.remove('hidden');
        // Hide the cancel and submit buttons in modal
        const btns = document.getElementById('submit-modal').querySelectorAll('button');
        btns.forEach(b => b.style.display = 'none');
        
        setTimeout(() => {
            const taken = Math.round((Date.now() - startTime) / 1000);
            document.getElementById('time_taken_field').value = taken;
            document.getElementById('exam-form').submit();
        }, 1500);
        return; 
    }
    const m = Math.floor(remaining / 60);
    const s = remaining % 60;
    document.getElementById('timer-display').textContent =
        String(m).padStart(2,'0') + ':' + String(s).padStart(2,'0');
    const pct = (remaining / DURATION_SEC) * 100;
    const bar = document.getElementById('timer-bar');
    bar.style.width = pct + '%';
    if (pct < 20) { bar.className = 'h-full bg-rose-500 rounded-full'; }
    else if (pct < 40) { bar.className = 'h-full bg-amber-500 rounded-full'; }
    if (remaining <= 60) {
        document.getElementById('timer-display').style.color = '#e11d48';
    }
}
const m0 = Math.floor(DURATION_SEC/60), s0 = DURATION_SEC%60;
document.getElementById('timer-display').textContent = String(m0).padStart(2,'0') + ':' + String(s0).padStart(2,'0');
timerInterval = setInterval(updateTimer, 1000);

// ── Answer tracking ────────────────────────────────────────────────────────
document.querySelectorAll('input[type="radio"]').forEach(function(radio) {
    radio.addEventListener('change', function() {
        const idx = parseInt(this.dataset.q);
        answered[idx] = true;
        document.getElementById('answered-count').textContent = answered.filter(Boolean).length;
    });
});

// ── Submit ─────────────────────────────────────────────────────────────────
function confirmSubmit() {
    const done = answered.filter(Boolean).length;
    const left = TOTAL_Q - done;
    const msg  = left > 0
        ? left + 'টি প্রশ্নের উত্তর দেওয়া হয়নি। এখনও জমা দিতে চান?'
        : 'সব ' + TOTAL_Q + 'টি প্রশ্নের উত্তর দেওয়া হয়েছে।';
    document.getElementById('modal-msg').textContent = msg;
    document.getElementById('submit-modal').classList.remove('hidden');
}

function doSubmit() {
    clearInterval(timerInterval);
    const taken = Math.round((Date.now() - startTime) / 1000);
    document.getElementById('time_taken_field').value = taken;
    document.getElementById('submit-modal').classList.add('hidden');
    document.getElementById('exam-form').submit();
}

// ── Tab lock ───────────────────────────────────────────────────────────────
<?php if ($tab_lock): ?>
document.addEventListener('visibilitychange', function() {
    if (document.hidden) { document.getElementById('tab-warn').classList.remove('hidden'); }
});
<?php endif; ?>
</script>
</body>
</html>
