<?php
// ── ProFreeHost Safe Boot ──────────────────────────────────────────────────
@error_reporting(E_ALL);
@ini_set('display_errors', '0');
@ini_set('display_startup_errors', '0');
@ini_set('log_errors', '1');
if (session_status() === PHP_SESSION_NONE) { @session_start(); }
// ───────────────────────────────────────────────────────────────────────────

require_once __DIR__ . '/../templates/admin_header.php';
require_admin();

$subjects = read_json('subjects');
$chapters = read_json('chapters');
$exams = read_json('exams');

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_exam'])) {
    $subject_id = $_POST['subject_id'];
    $chapter_ids = $_POST['chapter_ids'] ?? [];
    $difficulty = $_POST['difficulty'] ?? 'any';
    $question_type = $_POST['question_type'] ?? 'any'; // New
    $total_q = intval($_POST['total_questions']);
    
    // Use Advanced Selector from functions.php
    $selected_questions = select_random_questions($subject_id, [
        'chapter_ids' => $chapter_ids,
        'difficulty' => $difficulty,
        'question_type' => $question_type, // New
        'count' => $total_q
    ]);

    if (count($selected_questions) < $total_q) {
        $message = "পর্যাপ্ত প্রশ্ন নেই! (পাওয়া গেছে: " . count($selected_questions) . "টি)";
    } else {
        $q_ids = array_map(function($q) { return $q['id']; }, $selected_questions);

        $exam_data = [
            'id' => generate_id('ex_'),
            'title' => clean_input($_POST['title']),
            'subject_id' => $subject_id,
            'duration' => intval($_POST['duration']),
            'questions' => $q_ids,
            'status' => $_POST['status'] ?? 'published',
            'start_date' => $_POST['start_date'] ?? '',
            'end_date' => $_POST['end_date'] ?? '',
            'settings' => [
                'random_options' => isset($_POST['random_options']),
                'show_result_instantly' => isset($_POST['show_result']),
                'one_device' => isset($_POST['one_device']),
                'tab_lock' => isset($_POST['tab_lock']),
                'theme' => $_POST['theme'] ?? 'classic',
            ],
            'created_at' => date('Y-m-d H:i:s')
        ];

        $exams[] = $exam_data;
        write_json('exams', $exams);
        trigger_seo_update();
        $message = "পরীক্ষাটি সফলভাবে তৈরি হয়েছে!";
        $exams = read_json('exams');
    }
}

if(isset($_GET['toggle_status'])) {
    $ex_id = $_GET['toggle_status'];
    foreach($exams as &$ex) {
        if($ex['id'] == $ex_id) {
            $current_status = $ex['status'] ?? 'published';
            if ($current_status === 'published' || $current_status === 'active') {
                $ex['status'] = 'expired';
            } else {
                $ex['status'] = 'published';
            }
            break;
        }
    }
    write_json('exams', $exams);
    redirect('/admin/exams.php');
}

if(isset($_GET['duplicate_exam'])) {
    $ex_id = $_GET['duplicate_exam'];
    foreach($exams as $ex) {
        if($ex['id'] == $ex_id) {
            $new_ex = $ex;
            $new_ex['id'] = generate_id('ex_');
            $new_ex['title'] .= " (Copy)";
            $new_ex['created_at'] = date('Y-m-d H:i:s');
            $exams[] = $new_ex;
            break;
        }
    }
    write_json('exams', $exams);
    redirect('/admin/exams.php?msg=duplicated');
}

if(isset($_GET['archive_exam'])) {
    $ex_id = $_GET['archive_exam'];
    foreach($exams as &$ex) {
        if($ex['id'] == $ex_id) {
            $ex['is_archived'] = !($ex['is_archived'] ?? false);
            break;
        }
    }
    write_json('exams', $exams);
    redirect('/admin/exams.php?msg=archived');
}

if(isset($_POST['delete_exam']) && csrf_verify()) {
    $ex_id = $_POST['delete_exam'];
    
    // Find the exam to delete its questions if they are exam-only
    $exam_to_delete = null;
    foreach($exams as $ex) {
        if($ex['id'] === $ex_id) {
            $exam_to_delete = $ex;
            break;
        }
    }

    if ($exam_to_delete) {
        $subject_id = $exam_to_delete['subject_id'];
        $q_ids_to_check = $exam_to_delete['questions'] ?? [];
        
        if (!empty($q_ids_to_check)) {
            $all_q = read_questions($subject_id);
            $updated_q = array_filter($all_q, function($q) use ($q_ids_to_check) {
                // Delete if it's in this exam's list AND marked as is_exam_only
                if (in_array($q['id'], $q_ids_to_check) && !empty($q['is_exam_only'])) {
                    return false;
                }
                return true;
            });
            write_questions($subject_id, array_values($updated_q));
        }
    }

    $exams = array_filter($exams, function($ex) use ($ex_id) { return $ex['id'] !== $ex_id; });
    write_json('exams', array_values($exams));
    redirect('/admin/exams.php?msg=deleted');
}

// ── Edit Exam ──────────────────────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_exam'])) {
    $edit_id = clean_input($_POST['edit_exam_id']);
    foreach ($exams as &$ex) {
        if ($ex['id'] === $edit_id) {
            $ex['title']    = clean_input($_POST['edit_title']);
            $ex['duration'] = intval($_POST['edit_duration']);
            if (!empty($_POST['edit_description'])) {
                $ex['description'] = clean_input($_POST['edit_description']);
            }
            if (empty($ex['settings']) || !is_array($ex['settings'])) {
                $ex['settings'] = [];
            }
            $ex['settings']['show_result_instantly'] = isset($_POST['edit_show_result']);
            $ex['settings']['random_options'] = isset($_POST['edit_random_options']);
            $ex['settings']['one_device'] = isset($_POST['edit_one_device']);
            $ex['settings']['tab_lock'] = isset($_POST['edit_tab_lock']);
            $ex['settings']['theme'] = $_POST['edit_theme'] ?? 'classic';
            break;
        }
    }
    unset($ex);
    write_json('exams', $exams);
    trigger_seo_update();
    redirect('/admin/exams.php?msg=updated');
}
?>

<div class="space-y-5 animate-in fade-in duration-500">
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">পরীক্ষা ব্যবস্থাপনা</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1 flex items-center">
                <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full mr-2"></span>
                ম্যানেজ করুন আপনার সব অনলাইন পরীক্ষা
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="?view_archived=<?php echo isset($_GET['view_archived']) ? '0' : '1'; ?>" class="bg-white/5 text-slate-400 px-4 py-2.5 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all text-[11px] flex items-center">
                <i data-lucide="<?php echo isset($_GET['view_archived']) ? 'list' : 'archive'; ?>" class="w-4 h-4 mr-2 <?php echo isset($_GET['view_archived']) ? 'text-indigo-400' : 'text-amber-400'; ?>"></i>
                <?php echo isset($_GET['view_archived']) ? 'পরীক্ষা লিস্ট' : 'আর্কাইভ'; ?>
            </a>
            <button onclick="document.getElementById('addExamModal').classList.remove('hidden')" class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl font-black shadow-lg shadow-indigo-600/20 hover:scale-[1.02] active:scale-95 transition-all text-[11px] flex items-center">
                <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                নতুন পরীক্ষা
            </button>
        </div>
    </div>

    <?php if(isset($_GET['msg']) && $_GET['msg'] === 'archived'): ?>
        <div class="p-3 rounded-xl bg-amber-500/10 text-amber-400 border border-amber-500/20 font-bold text-[10px] flex items-center shadow-xl">
            <i data-lucide="archive" class="w-4 h-4 mr-2"></i>
            পরীক্ষাটি সফলভাবে আর্কাইভ/আনআর্কাইভ হয়েছে!
        </div>
    <?php endif; ?>

    <?php if($message): ?>
        <div class="p-3 rounded-xl bg-indigo-500/10 text-indigo-400 border border-indigo-500/20 font-bold text-[10px] flex items-center shadow-xl">
            <i data-lucide="info" class="w-4 h-4 mr-2"></i>
            <?php echo $message; ?>
        </div>
    <?php endif; ?>
    <?php if(isset($_GET['msg']) && $_GET['msg'] === 'updated'): ?>
        <div class="p-3 rounded-xl bg-emerald-500/10 text-emerald-400 border border-emerald-500/20 font-bold text-[10px] flex items-center shadow-xl">
            <i data-lucide="check-circle" class="w-4 h-4 mr-2"></i>
            পরীক্ষার তথ্য সফলভাবে আপডেট হয়েছে!
        </div>
    <?php endif; ?>

    <!-- Exams List -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php 
        $view_archived = isset($_GET['view_archived']) && $_GET['view_archived'] == '1';
        $display_exams = array_filter($exams, function($ex) use ($view_archived) {
            $is_archived = !empty($ex['is_archived']);
            return $view_archived ? $is_archived : !$is_archived;
        });
        $bank_counts = [];
        foreach(array_reverse($display_exams) as $ex):
            $sid = $ex['subject_id'] ?? '';
            if (!isset($bank_counts[$sid])) {
                $bank_ids = array_column(read_questions($sid), 'id');
                $bank_counts[$sid] = ['count' => count($bank_ids), 'ids' => array_flip($bank_ids)];
            }
            $q_count = count($ex['questions'] ?? []);
            $missing_q = 0;
            foreach (($ex['questions'] ?? []) as $qid) { if (!isset($bank_counts[$sid]['ids'][$qid])) $missing_q++; }
            $bank_short = $missing_q > 0;
        ?>
        <div class="group relative bg-white/2 p-5 rounded-3xl border border-white/5 shadow-xl overflow-hidden hover:border-indigo-500/30 transition-all duration-500 flex flex-col">
            <div class="flex justify-between items-start mb-4 relative z-10">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 bg-indigo-600/10 text-indigo-400 rounded-xl flex items-center justify-center border border-indigo-500/20">
                        <i data-lucide="award" class="w-4 h-4"></i>
                    </div>
                    <div>
                        <div class="text-[8px] font-black uppercase tracking-widest <?php echo ($ex['status'] ?? 'published') == 'published' ? 'text-emerald-500' : 'text-rose-500'; ?> mb-0.5">
                           <?php echo ($ex['status'] ?? 'published') == 'published' ? '● লাইভ' : '● বন্ধ'; ?>
                        </div>
                        <h3 class="text-base font-black text-white tracking-tight"><?php echo htmlspecialchars($ex['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?></h3>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 text-[9px] text-slate-400 font-bold mb-5 relative z-10">
                <div class="flex items-center gap-1.5 px-2 py-1 bg-white/5 rounded-lg border border-white/5">
                    <i data-lucide="help-circle" class="w-3 h-3 text-indigo-500"></i>
                    <?php echo $q_count; ?> Qs<?php if ($bank_short): ?> <span class="text-amber-400" title="প্রশ্ন ব্যাংকে পর্যাপ্ত প্রশ্ন নেই">⚠ <?php echo $missing_q; ?>টি প্রশ্ন ব্যাংকে নেই</span><?php endif; ?>
                </div>
                <div class="flex items-center gap-1.5 px-2 py-1 bg-white/5 rounded-lg border border-white/5">
                    <i data-lucide="clock" class="w-3 h-3 text-indigo-400"></i>
                    <?php echo intval($ex['duration'] ?? 0); ?> MIN
                </div>
            </div>
            
            <div class="mt-auto grid grid-cols-4 sm:grid-cols-6 gap-1.5 relative z-10">
                <button onclick="openEditModal('<?php echo htmlspecialchars($ex['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>','<?php echo addslashes(htmlspecialchars($ex['title'],ENT_QUOTES)); ?>',<?php echo intval($ex['duration'] ?? 0); ?>,'<?php echo addslashes(htmlspecialchars($ex['description'] ?? '',ENT_QUOTES)); ?>',<?php echo !empty($ex['settings']['show_result_instantly']) ? 'true' : 'false'; ?>,'<?php echo addslashes(htmlspecialchars($ex['settings']['theme'] ?? 'classic', ENT_QUOTES)); ?>', <?php echo !empty($ex['settings']['random_options']) ? 'true' : 'false'; ?>, <?php echo !empty($ex['settings']['one_device']) ? 'true' : 'false'; ?>, <?php echo !empty($ex['settings']['tab_lock']) ? 'true' : 'false'; ?>)" title="এডিট" class="flex items-center justify-center py-2 bg-amber-500/10 text-amber-400 rounded-lg font-black text-[9px] hover:bg-amber-500 hover:text-white transition-all border border-amber-500/20">
                    EDIT
                </button>
                <button onclick="copyLink('<?php echo htmlspecialchars($ex['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>')" title="কপি লিঙ্ক" class="flex items-center justify-center py-2 bg-white/5 text-slate-300 rounded-lg font-black text-[9px] hover:bg-white/10 transition-all border border-white/5">
                    LINK
                </button>
                <a href="<?php echo esc(url_for('/api/generate_exam_paper.php?id=' . rawurlencode($ex['id'] ?? ''))); ?>" target="_blank" rel="noopener noreferrer" title="প্রিন্ট কিউ" class="flex items-center justify-center bg-white/5 text-indigo-400 rounded-lg hover:bg-indigo-600 hover:text-white transition-all border border-white/5">
                    <i data-lucide="printer" class="w-3.5 h-3.5"></i>
                </a>
                <a href="<?php echo esc(url_for('/admin/exams.php?toggle_status=' . rawurlencode($ex['id'] ?? ''))); ?>" title="পজ/স্টার্ট" class="flex items-center justify-center <?php echo (($ex['status'] ?? 'published') == 'published' || ($ex['status'] ?? '') == 'active') ? 'bg-emerald-500/10 text-emerald-500' : 'bg-rose-500/10 text-rose-500'; ?> rounded-lg hover:opacity-80 transition-all border border-current/10">
                    <i data-lucide="<?php echo (($ex['status'] ?? 'published') == 'published' || ($ex['status'] ?? '') == 'active') ? 'eye' : 'eye-off'; ?>" class="w-3.5 h-3.5"></i>
                </a>
                <a href="<?php echo esc(url_for('/admin/results.php?exam_id=' . rawurlencode($ex['id'] ?? ''))); ?>" title="রেজাল্ট" class="flex items-center justify-center bg-white/5 text-purple-400 rounded-lg hover:bg-purple-600 hover:text-white transition-all border border-white/5">
                    <i data-lucide="bar-chart-2" class="w-3.5 h-3.5"></i>
                </a>
                <a href="?duplicate_exam=<?php echo htmlspecialchars($ex['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" title="ডুপ্লিকেট" class="flex items-center justify-center bg-white/5 text-indigo-400 rounded-lg hover:bg-indigo-600 hover:text-white transition-all border border-white/5">
                    <i data-lucide="copy" class="w-3.5 h-3.5"></i>
                </a>
                <a href="?archive_exam=<?php echo htmlspecialchars($ex['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" title="<?php echo !empty($ex['is_archived']) ? 'আনআর্কাইভ' : 'আর্কাইভ'; ?>" class="flex items-center justify-center bg-white/5 text-amber-400 rounded-lg hover:bg-amber-600 hover:text-white transition-all border border-white/5">
                    <i data-lucide="<?php echo !empty($ex['is_archived']) ? 'rotate-ccw' : 'archive'; ?>" class="w-3.5 h-3.5"></i>
                </a>
                <a href="?delete_exam=<?php echo htmlspecialchars($ex['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" onclick="return confirm('এই পরীক্ষাটি ডিলিট করতে চান?')" title="ডিলিট" class="flex items-center justify-center bg-white/5 text-rose-400 rounded-lg hover:bg-rose-600 hover:text-white transition-all border border-white/5">
                    <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                </a>
            </div>
        </div>
        <?php endforeach; ?>
        <?php if(empty($display_exams)): ?>
            <div class="col-span-full py-20 text-center bg-white/2 rounded-[2rem] border border-dashed border-white/10">
                <i data-lucide="inbox" class="w-12 h-12 text-slate-700 mx-auto mb-4"></i>
                <p class="text-slate-500 font-bold">কোনো পরীক্ষা পাওয়া যায়নি</p>
            </div>
        <?php endif; ?>
    </div>
    </div>
</div>

<!-- Create Exam Modal -->
<div id="addExamModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 md:p-6 hidden animate-in fade-in duration-300">
    <div class="bg-[#0f172a] w-full max-w-xl max-h-[95vh] rounded-[2rem] md:rounded-[2.5rem] border border-white/5 shadow-2xl overflow-hidden flex flex-col modal-content">
        <div class="p-4 sm:p-6 border-b border-white/5 flex justify-between items-start gap-3 bg-white/2 shrink-0 relative pr-14 sm:pr-6">
            <div class="min-w-0">
                <h3 class="text-lg sm:text-xl font-black text-white tracking-tighter">নতুন পরীক্ষা সেটআপ</h3>
                <p class="text-slate-500 text-[9px] font-bold uppercase tracking-widest mt-1">সব তথ্য নির্ভুলভাবে পূরন করুন</p>
            </div>
            <button type="button" onclick="document.getElementById('addExamModal').classList.add('hidden')" class="absolute top-4 right-4 sm:relative sm:top-auto sm:right-auto p-2.5 bg-white/5 text-slate-400 rounded-xl hover:bg-rose-500 hover:text-white transition-all shrink-0">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        
        <form action="" method="POST" class="p-6 md:p-8 space-y-5 modal-scroll no-scrollbar flex-1 overflow-y-auto min-h-0">
            <input type="hidden" name="create_exam" value="1">
            
            <div class="space-y-1.5">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">পরীক্ষার শিরোনাম</label>
                <input type="text" name="title" required class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm" placeholder="যেমন: সাপ্তাহিক পরীক্ষা - ১">
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">বিষয়</label>
                    <select name="subject_id" id="exam_subject_id" required class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm">
                        <option value="">সিলেক্ট করুন</option>
                        <?php foreach($subjects as $sub): ?>
                        <option value="<?php echo $sub['id']; ?>"><?php echo $sub['name']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">প্রশ্ন টাইপ</label>
                    <select name="question_type" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm">
                        <option value="any">সব টাইপ (Mix)</option>
                        <option value="normal">সাধারন (Normal MCQ)</option>
                        <option value="roman">বহুপদী (Roman MCQ)</option>
                        <option value="passage">অভিন্ন তথ্যভিত্তিক (Passage MCQ)</option>
                        <option value="analytical">ICT অ্যানালিটিক্যাল (Gate/Circuit)</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">কঠিন্য মাত্রা</label>
                    <select name="difficulty" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm">
                        <option value="any">র‍্যান্ডম (Random)</option>
                        <option value="easy">সহজ (Easy)</option>
                        <option value="medium">মধ্যম (Medium)</option>
                        <option value="hard">কঠিন (Hard)</option>
                    </select>
                </div>
                <div class="space-y-1.5">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">স্ট্যাটাস</label>
                    <select name="status" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm">
                        <option value="published">Published (সরাসরি লাইভ)</option>
                        <option value="draft">Draft (ড্রাফট মোড)</option>
                        <option value="scheduled">Scheduled (সময় নির্ধারণ)</option>
                    </select>
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">পরীক্ষার টেমপ্লেট</label>
                <select name="theme" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm">
                    <option value="classic">Classic (ডিফল্ট লাইট)</option>
                    <option value="dark">Dark Mode (ডার্ক থিম)</option>
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">শুরুর তারিখ ও সময়</label>
                    <input type="datetime-local" name="start_date" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-white outline-none focus:border-indigo-500 transition-all font-black text-sm">
                </div>
                <div class="space-y-1.5">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">শেষের তারিখ ও সময়</label>
                    <input type="datetime-local" name="end_date" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-white outline-none focus:border-indigo-500 transition-all font-black text-sm">
                </div>
            </div>

            <div class="space-y-1.5">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">অধ্যায় নির্বাচন (একাধিক সম্ভব)</label>
                <div id="exam_chapters_container" class="grid grid-cols-1 sm:grid-cols-2 gap-2 bg-slate-900 border border-white/10 rounded-xl p-3 max-h-40 overflow-y-auto no-scrollbar">
                    <p class="text-[10px] text-slate-600 font-bold p-2">প্রথমে বিষয় নির্বাচন করুন</p>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">প্রশ্ন সংখ্যা</label>
                    <input type="number" name="total_questions" value="10" required class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-white outline-none focus:border-indigo-500 transition-all font-black text-sm">
                </div>
                <div class="space-y-1.5">
                    <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">সময় (মিনিট)</label>
                    <input type="number" name="duration" value="10" required class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-white outline-none focus:border-indigo-500 transition-all font-black text-sm">
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-6 py-2">
                <label class="flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox" name="random_options" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-indigo-600 focus:ring-0">
                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest group-hover:text-white transition-all">র‍্যান্ডম অপশন</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox" name="show_result" checked class="w-4 h-4 rounded border-white/10 bg-slate-900 text-indigo-600 focus:ring-0">
                    <span class="text-[10px] font-black text-indigo-400 uppercase tracking-widest group-hover:text-indigo-300 transition-all">ফলাফল দেখতে পারবে (ইনস্ট্যান্ট)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox" name="one_device" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-rose-600 focus:ring-0">
                    <span class="text-[10px] font-black text-rose-400 uppercase tracking-widest group-hover:text-rose-300 transition-all">One Device Limit</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox" name="tab_lock" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-amber-600 focus:ring-0">
                    <span class="text-[10px] font-black text-amber-400 uppercase tracking-widest group-hover:text-amber-300 transition-all">Tab Switch Protection</span>
                </label>
            </div>

            <div class="pt-4 flex flex-col md:flex-row gap-4 sticky-mobile-bottom">
                <button type="submit" class="flex-1 bg-indigo-600 text-white p-4 rounded-xl font-black text-sm shadow-xl shadow-indigo-600/20 hover:scale-[1.01] active:scale-95 transition-all flex items-center justify-center">
                    <i data-lucide="sparkles" class="w-4 h-4 mr-2"></i>
                    তৈরি করুন
                </button>
                <button type="button" onclick="document.getElementById('addExamModal').classList.add('hidden')" class="px-6 py-4 md:py-2 bg-white/5 text-slate-400 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all text-xs">বাতিল</button>
            </div>
        </form>
    </div>
</div>

<script>
    const examSubId = document.getElementById('exam_subject_id');
    const examChaptersContainer = document.getElementById('exam_chapters_container');
    const allChapters = <?php echo json_encode($chapters); ?>;

    examSubId.addEventListener('change', function() {
        const subId = this.value;
        if (!subId) {
            examChaptersContainer.innerHTML = '<p class="text-[10px] text-slate-600 font-bold p-2">প্রথমে বিষয় নির্বাচন করুন</p>';
            return;
        }

        const filtered = allChapters.filter(ch => ch.subject_id === subId);
        if (filtered.length === 0) {
            examChaptersContainer.innerHTML = '<p class="text-[10px] text-slate-600 font-bold p-2">এই বিষয়ের কোনো অধ্যায় পাওয়া যায়নি</p>';
            return;
        }

        examChaptersContainer.innerHTML = filtered.map(ch => `
            <label class="flex items-center gap-2 p-2 rounded-lg hover:bg-white/5 cursor-pointer transition-all">
                <input type="checkbox" name="chapter_ids[]" value="${ch.id}" class="w-3.5 h-3.5 rounded border-white/10 bg-slate-800 text-indigo-600 focus:ring-0">
                <span class="text-[11px] text-slate-400 font-bold truncate">${ch.name}</span>
            </label>
        `).join('');
    });
</script>

<script>
    function copyLink(id) {
        const link = window.location.origin + <?php echo json_encode(rtrim(url_for('/'), '/') . '/?exam_id='); ?> + encodeURIComponent(id);
        function showToast(msg, ok) {
            const t = document.createElement('div');
            t.style.cssText = 'position:fixed;bottom:6rem;left:50%;transform:translateX(-50%);background:' + (ok?'#059669':'#dc2626') + ';color:white;padding:12px 24px;border-radius:1.25rem;font-weight:900;font-size:12px;box-shadow:0 10px 25px rgba(0,0,0,.4);z-index:9999;white-space:nowrap;';
            t.textContent = msg;
            document.body.appendChild(t);
            setTimeout(() => t.remove(), 2500);
        }
        function fallback(text) {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.cssText = 'position:fixed;top:-9999px;left:-9999px;opacity:0;';
            document.body.appendChild(ta);
            ta.focus(); ta.select();
            try {
                if (document.execCommand('copy')) showToast('✓ লিংক কপি হয়েছে!', true);
                else prompt('লিংকটি কপি করুন (Ctrl+C):', text);
            } catch(e) { prompt('লিংকটি কপি করুন (Ctrl+C):', text); }
            document.body.removeChild(ta);
        }
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(link).then(() => showToast('✓ লিংক কপি হয়েছে!', true)).catch(() => fallback(link));
        } else {
            fallback(link);
        }
    }
</script>

<!-- Edit Exam Modal -->
<div id="editExamModal" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-50 flex items-center justify-center p-4 md:p-6 hidden animate-in fade-in duration-300">
    <div class="bg-[#0f172a] w-full max-w-md rounded-[2rem] border border-white/5 shadow-2xl overflow-hidden flex flex-col">
        <div class="p-4 sm:p-6 border-b border-white/5 flex justify-between items-start gap-3 bg-white/2 shrink-0 relative pr-14 sm:pr-6">
            <div class="min-w-0">
                <h3 class="text-lg sm:text-xl font-black text-white tracking-tighter">পরীক্ষা এডিট করুন</h3>
                <p class="text-slate-500 text-[9px] font-bold uppercase tracking-widest mt-1">শিরোনাম, বর্ণনা ও সময় পরিবর্তন করুন</p>
            </div>
            <button type="button" onclick="document.getElementById('editExamModal').classList.add('hidden')" class="absolute top-4 right-4 sm:relative sm:top-auto sm:right-auto p-2.5 bg-white/5 text-slate-400 rounded-xl hover:bg-rose-500 hover:text-white transition-all shrink-0">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <form action="" method="POST" class="p-6 space-y-5">
            <input type="hidden" name="edit_exam" value="1">
            <input type="hidden" name="edit_exam_id" id="edit_exam_id_field">
            <div class="space-y-1.5">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">পরীক্ষার শিরোনাম</label>
                <input type="text" name="edit_title" id="edit_title_field" required class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm">
            </div>
            <div class="space-y-1.5">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">বিবরণ (ঐচ্ছিক)</label>
                <input type="text" name="edit_description" id="edit_description_field" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm" placeholder="পরীক্ষার সংক্ষিপ্ত বিবরণ">
            </div>
            <div class="space-y-1.5">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">সময় (মিনিট)</label>
                <input type="number" name="edit_duration" id="edit_duration_field" required min="1" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-white outline-none focus:border-indigo-500 transition-all font-black text-sm">
            </div>
            <div class="space-y-1.5">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest ml-1">পরীক্ষার টেমপ্লেট</label>
                <select name="edit_theme" id="edit_theme_field" class="w-full bg-slate-900 border border-white/10 rounded-xl px-4 py-3 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold text-sm">
                    <option value="classic">Classic (ডিফল্ট লাইট)</option>
                    <option value="dark">Dark Mode (ডার্ক থিম)</option>
                </select>
            </div>
            <div class="flex flex-wrap items-center gap-6 py-2">
                <label class="flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox" name="edit_random_options" id="edit_random_options_field" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-indigo-600 focus:ring-0">
                    <span class="text-[10px] font-black text-slate-400 uppercase tracking-widest group-hover:text-white transition-all">র‍্যান্ডম অপশন</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox" name="edit_show_result" id="edit_show_result_field" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-indigo-600 focus:ring-0">
                    <span class="text-[10px] font-black text-indigo-400 uppercase tracking-widest group-hover:text-indigo-300 transition-all">ফলাফল দেখতে পারবে (ইনস্ট্যান্ট)</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox" name="edit_one_device" id="edit_one_device_field" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-rose-600 focus:ring-0">
                    <span class="text-[10px] font-black text-rose-400 uppercase tracking-widest group-hover:text-rose-300 transition-all">One Device Limit</span>
                </label>
                <label class="flex items-center gap-2 cursor-pointer group">
                    <input type="checkbox" name="edit_tab_lock" id="edit_tab_lock_field" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-amber-600 focus:ring-0">
                    <span class="text-[10px] font-black text-amber-400 uppercase tracking-widest group-hover:text-amber-300 transition-all">Tab Switch Protection</span>
                </label>
            </div>
            <div class="pt-2 flex flex-col md:flex-row gap-3">
                <button type="submit" class="flex-1 bg-amber-500 text-white p-3.5 rounded-xl font-black text-sm shadow-xl shadow-amber-600/20 hover:scale-[1.01] active:scale-95 transition-all flex items-center justify-center">
                    <i data-lucide="save" class="w-4 h-4 mr-2"></i>
                    সেভ করুন
                </button>
                <button type="button" onclick="document.getElementById('editExamModal').classList.add('hidden')" class="px-6 py-3 bg-white/5 text-slate-400 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all text-xs">বাতিল</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal(id, title, duration, description, showInstantResult, theme, randomOptions, oneDevice, tabLock) {
        document.getElementById('edit_exam_id_field').value = id;
        document.getElementById('edit_title_field').value = title;
        document.getElementById('edit_duration_field').value = duration;
        document.getElementById('edit_description_field').value = description || '';
        document.getElementById('edit_show_result_field').checked = !!showInstantResult;
        document.getElementById('edit_random_options_field').checked = !!randomOptions;
        document.getElementById('edit_one_device_field').checked = !!oneDevice;
        document.getElementById('edit_tab_lock_field').checked = !!tabLock;
        document.getElementById('edit_theme_field').value = theme || 'classic';
        document.getElementById('editExamModal').classList.remove('hidden');
        if (typeof lucide !== 'undefined') lucide.createIcons();
    }
</script>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>