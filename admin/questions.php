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

$selected_subject_id = $_GET['subject_id'] ?? ($subjects[0]['id'] ?? '');
$questions = read_questions($selected_subject_id);

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_question']) || isset($_POST['edit_question'])) {
        $q_id = $_POST['question_id'] ?? generate_id('q_');
        // Normalise correct_answer to lowercase (matches JSON flat key format)
        $correct_ans = strtolower(trim($_POST['correct_answer'] ?? 'a'));
        $q_data = [
            'id'          => $q_id,
            'subject_id'  => $_POST['subject_id'],
            'chapter_id'  => $_POST['chapter_id'] ?? '',
            'type'        => $_POST['type'] ?? 'normal',
            'difficulty'  => $_POST['difficulty'] ?? 'medium',
            'question'    => clean_input($_POST['question_text'] ?? ''),
            'options'     => [
                'A' => clean_input($_POST['option_a'] ?? ''),
                'B' => clean_input($_POST['option_b'] ?? ''),
                'C' => clean_input($_POST['option_c'] ?? ''),
                'D' => clean_input($_POST['option_d'] ?? ''),
            ],
            'answer'      => $correct_ans,
            'explanation' => clean_input($_POST['explanation'] ?? ''),
            'stimulus'    => clean_input($_POST['stimulus'] ?? ''),
            'created_at'  => $_POST['created_at'] ?? date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ];
        
        $found = false;
        foreach ($questions as &$q) {
            if ($q['id'] === $q_id) {
                $q = $q_data;
                $found = true;
                break;
            }
        }
        if (!$found) $questions[] = $q_data;
        
        if (write_questions($_POST['subject_id'], $questions)) {
            $message = 'success:তথ্য সফলভাবে সংরক্ষিত হয়েছে!';
        } else {
            $message = 'error:তথ্য ইম্পোর্ট করতে সমস্যা হয়েছে। স্টোরেজ চেক করুন।';
        }
        $questions = read_questions($selected_subject_id);
    } elseif (isset($_POST['bulk_delete'])) {
        $q_ids = $_POST['q_ids'] ?? [];
        if (!empty($q_ids)) {
            $questions = array_filter($questions, function($q) use ($q_ids) { return !in_array($q['id'], $q_ids); });
            write_questions($selected_subject_id, array_values($questions));
            $message = 'success:' . count($q_ids) . 'টি প্রশ্ন সফলভাবে ডিলিট করা হয়েছে!';
            $questions = read_questions($selected_subject_id);
        }
    }
}

$filtered_questions = array_filter($questions, function($q) {
    return empty($q['is_exam_only']); 
});

if(isset($_GET['chapter_id']) && $_GET['chapter_id'] != '') {
    $filtered_questions = array_filter($filtered_questions, function($q) { return ($q['chapter_id'] ?? '') == $_GET['chapter_id']; });
}
$search_query = trim($_GET['search'] ?? '');
if ($search_query !== '') {
    $filtered_questions = array_filter($filtered_questions, function($q) use ($search_query) {
        $hay = ($q['question'] ?? '') . ' ' . implode(' ', $q['options'] ?? []);
        return stripos($hay, $search_query) !== false || mb_stripos($hay, $search_query) !== false;
    });
}

$no_answer_count = 0;
foreach ($filtered_questions as $q) {
    if (trim((string)($q['answer'] ?? '')) === '') {
        $no_answer_count++;
    }
}

$no_answer_filter = isset($_GET['no_answer']) && $_GET['no_answer'] === '1';

if ($no_answer_filter) {
    $filtered_questions = array_filter($filtered_questions, function($q) {
        return trim((string)($q['answer'] ?? '')) === '';
    });
}

    // Simple Pagination
    $per_page = 25;
    $total_rows = count($filtered_questions);
    $total_pages = ceil($total_rows / $per_page);
    $current_page_num = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
    $start_index = ($current_page_num - 1) * $per_page;
    $paginated_questions = array_slice(array_reverse($filtered_questions), $start_index, $per_page);
?>

<div class="space-y-6 animate-in fade-in duration-500">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h2 class="text-2xl font-black text-white tracking-tighter">MCQ ব্যাংক</h2>
            <p class="text-slate-500 font-bold uppercase tracking-widest text-[8px] mt-1.5 flex items-center">
                <span class="w-1.5 h-1.5 bg-indigo-500 rounded-full mr-2"></span>
                টোটাল <?php echo $total_rows; ?>টি প্রশ্ন এভেইলএবল
            </p>
        </div>
        <div class="flex flex-wrap gap-2">
             <button onclick="resetForm(); document.getElementById('addModal').classList.remove('hidden')" class="bg-indigo-600 text-white px-5 py-2.5 rounded-xl font-black shadow-lg shadow-indigo-600/20 hover:scale-[1.02] transition-all flex items-center text-[11px]">
                <i data-lucide="plus" class="w-4 h-4 mr-2"></i>
                নতুন প্রশ্ন
            </button>
            <a href="<?php echo esc(url_for('/admin/smart_import.php')); ?>" class="bg-white/5 text-slate-400 px-4 py-2.5 rounded-xl font-bold border border-white/5 hover:bg-white/10 transition-all flex items-center text-[11px]">
                <i data-lucide="zap" class="w-4 h-4 mr-2 text-amber-400"></i>
                ইমপোর্ট
            </a>
            <a href="<?php echo esc(url_for('/admin/duplicates.php')); ?>" class="bg-white/5 text-slate-400 p-2.5 rounded-xl border border-white/5 hover:bg-white/10 transition-all" title="ডুপ্লিকেট চেক">
                <i data-lucide="copy" class="w-4 h-4"></i>
            </a>
        </div>
    </div>

    <!-- Filter & Subject Switcher -->
    <div class="flex flex-col lg:flex-row gap-4">
        <div class="flex-1 bg-white/2 p-1.5 rounded-2xl border border-white/5 flex flex-wrap gap-1.5 overflow-x-auto no-scrollbar">
            <?php foreach($subjects as $sub): ?>
            <a href="?subject_id=<?php echo $sub['id']; ?>" class="px-4 py-2 rounded-lg font-bold text-[11px] transition-all <?php echo $selected_subject_id == $sub['id'] ? 'bg-indigo-600 text-white' : 'text-slate-500 hover:text-white hover:bg-white/5'; ?> whitespace-nowrap">
                <?php echo $sub['name']; ?>
            </a>
            <?php endforeach; ?>
        </div>
        <div class="w-full lg:w-auto bg-white/2 p-1.5 rounded-2xl border border-white/5 flex flex-col sm:flex-row gap-2 min-w-0">
            <div class="relative flex-1">
                <i data-lucide="search" class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-500"></i>
                <input type="text" id="qSearch" value="<?php echo htmlspecialchars($search_query ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="প্রশ্ন খুঁজুন..." class="w-full bg-slate-900 border border-white/5 rounded-xl pl-9 pr-4 py-2 text-[11px] text-white outline-none focus:border-indigo-500 transition-all font-bold">
            </div>
            <select id="chapterFilter" class="bg-slate-900 border border-white/5 rounded-xl px-3 py-2 text-[11px] text-slate-400 outline-none focus:border-indigo-500 transition-all font-bold">
                <option value="">সকল অধ্যায়</option>
                <?php 
                $filtered_chapters = array_filter($chapters, function($ch) use ($selected_subject_id) { return $ch['subject_id'] == $selected_subject_id; });
                foreach($filtered_chapters as $ch): ?>
                <option value="<?php echo $ch['id']; ?>" <?php echo (isset($_GET['chapter_id']) && $_GET['chapter_id'] == $ch['id']) ? 'selected' : ''; ?>><?php echo $ch['name']; ?></option>
                <?php endforeach; ?>
            </select>
            <?php
                $no_ans_url_params = ['subject_id' => $selected_subject_id, 'no_answer' => '1'];
                if(isset($_GET['chapter_id']) && $_GET['chapter_id'] != '') $no_ans_url_params['chapter_id'] = $_GET['chapter_id'];
                $all_url_params = ['subject_id' => $selected_subject_id];
                if(isset($_GET['chapter_id']) && $_GET['chapter_id'] != '') $all_url_params['chapter_id'] = $_GET['chapter_id'];
            ?>
            <a href="?<?php echo http_build_query($no_answer_filter ? $all_url_params : $no_ans_url_params); ?>"
               class="flex items-center gap-1.5 px-3 py-2 rounded-xl font-black text-[11px] transition-all whitespace-nowrap
                       <?php echo $no_answer_filter ? 'bg-amber-500 text-white shadow-lg shadow-amber-500/20' : 'bg-amber-500/10 text-amber-400 border border-amber-500/20 hover:bg-amber-500/20'; ?>">
                <i data-lucide="alert-circle" class="w-3.5 h-3.5"></i>
                উত্তর নেই
                <?php if($no_answer_count > 0): ?>
                <span class="<?php echo $no_answer_filter ? 'bg-white/20' : 'bg-amber-500/20'; ?> px-1.5 py-0.5 rounded-md"><?php echo $no_answer_count; ?></span>
                <?php endif; ?>
            </a>
        </div>
    </div>

    <!-- Bulk Actions -->
    <div id="bulkActions" class="hidden animate-in slide-in-from-top-2">
        <div class="bg-rose-500/10 border border-rose-500/20 p-4 rounded-2xl flex items-center justify-between">
            <div class="flex items-center text-rose-400 font-bold text-[11px]">
                <i data-lucide="info" class="w-4 h-4 mr-2"></i>
                <span id="selectedCount" class="text-white mx-1">0</span>টি সিলেক্ট করা হয়েছে
            </div>
            <button onclick="confirmBulkDelete()" class="bg-rose-600 text-white px-4 py-1.5 rounded-lg font-black text-[10px] hover:bg-rose-700 transition-all">
                একযোগে ডিলিট
            </button>
        </div>
    </div>

    <!-- Questions Table -->
    <div class="bg-white/2 rounded-[2rem] border border-white/5 overflow-hidden shadow-xl">
        <form id="bulkForm" method="POST">
            <input type="hidden" name="bulk_delete" value="1">
            <input type="hidden" name="subject_id" value="<?php echo $selected_subject_id; ?>">
            
            <div class="overflow-x-auto">
                <table class="w-full text-left text-[11px]">
                    <thead>
                        <tr class="bg-white/5 border-b border-white/5">
                            <th class="px-5 py-3 w-8">
                                <input type="checkbox" id="selectAll" class="w-4 h-4 rounded border-white/10 bg-slate-900 text-indigo-600 focus:ring-0">
                            </th>
                            <th class="px-5 py-3 text-[9px] font-black text-slate-500 uppercase tracking-widest">প্রশ্ন ও অপশন</th>
                            <th class="px-5 py-3 text-[9px] font-black text-slate-500 uppercase tracking-widest text-center hide-mobile">উত্তর</th>
                            <th class="px-5 py-3 text-[9px] font-black text-slate-500 uppercase tracking-widest hide-mobile">অধ্যায়/তথ্য</th>
                            <th class="px-5 py-3 text-[9px] font-black text-slate-500 uppercase tracking-widest text-right">মডিফাই</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-white/5">
                        <?php if (empty($paginated_questions)): ?>
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500 font-bold">কোনো প্রশ্ন পাওয়া যায়নি</td></tr>
                        <?php endif; ?>
                        <?php foreach($paginated_questions as $q): 
                            $q_has_no_answer = trim((string)($q['answer'] ?? '')) === '';
                        ?>
                        <tr class="group hover:bg-white/[0.01] transition-all <?php echo $q_has_no_answer ? 'bg-amber-500/[0.04] border-l-2 border-l-amber-500/40' : ''; ?>">
                            <td class="px-5 py-4">
                                <input type="checkbox" name="q_ids[]" value="<?php echo htmlspecialchars($q['id'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" class="q-checkbox w-4 h-4 rounded border-white/10 bg-slate-900 text-indigo-600 focus:ring-0">
                            </td>
                            <td class="px-5 py-4 min-w-[200px] md:max-w-sm">
                                <?php if (!empty($q['stimulus'])): ?>
                                <div class="q-content mb-2 p-2.5 bg-indigo-500/5 border border-indigo-500/20 rounded-lg text-[10px] text-indigo-300 leading-relaxed break-words">
                                    <?php echo format_question_content($q['stimulus']); ?>
                                </div>
                                <?php endif; ?>
                                <div class="q-content font-bold text-slate-200 group-hover:text-white transition-colors leading-relaxed break-words overflow-hidden">
                                    <?php 
                                        // Split question if it contains Roman items
                                        $q_parts = preg_split('/\n(i+|v|x)\.\s*/i', $q['question'], -1, PREG_SPLIT_DELIM_CAPTURE);
                                        echo format_question_content($q_parts[0]); 
                                    ?>
                                </div>
                                
                                <?php if(count($q_parts) > 1): ?>
                                <div class="space-y-1.5 my-3 pl-3 border-l-2 border-indigo-500/30">
                                    <?php 
                                        $footer_text = "";
                                        for($j = 1; $j < count($q_parts); $j+=2): 
                                            $roman_num = $q_parts[$j];
                                            $roman_text = $q_parts[$j+1] ?? '';
                                            // Check if this is the footer "নিচের কোনটি সঠিক?"
                                            if(strpos($roman_text, 'নিচের কোনটি সঠিক?') !== false) {
                                                $footer_parts = explode('নিচের কোনটি সঠিক?', $roman_text);
                                                echo '<div class="text-[11px] text-slate-400 flex items-start leading-tight">
                                                        <span class="font-bold text-indigo-500 w-4 inline-block">'. $roman_num . '.</span>
                                                        <span class="q-content flex-1 break-words">'. format_question_content(trim($footer_parts[0])) .'</span>
                                                      </div>';
                                                $footer_text = 'নিচের কোনটি সঠিক?';
                                            } else {
                                                echo '<div class="text-[11px] text-slate-400 flex items-start leading-tight">
                                                        <span class="font-bold text-indigo-500 w-4 inline-block">'. $roman_num . '.</span>
                                                        <span class="q-content flex-1 break-words">'. format_question_content(trim($roman_text)) .'</span>
                                                      </div>';
                                            }
                                        endfor; 
                                    ?>
                                </div>
                                <?php if(!empty($footer_text)): ?>
                                    <div class="text-[11px] font-bold text-slate-400 mb-2"><?php echo $footer_text; ?></div>
                                <?php endif; ?>
                                <?php endif; ?>
                                
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 mt-2 px-3 py-2 bg-white/2 rounded-lg border border-white/5 opacity-80 group-hover:opacity-100 transition-opacity">
                                    <?php foreach(['A', 'B', 'C', 'D'] as $lbl): ?>
                                    <?php $opt_val = $q['options'][$lbl] ?? $q[strtolower($lbl)] ?? '---'; ?>
                                    <div class="text-[9px] flex items-start gap-1 <?php echo strtoupper($q['answer'] ?? '') == $lbl ? 'text-emerald-400 font-bold' : 'text-slate-500'; ?>">
                                        <span class="opacity-50 shrink-0"><?php echo $lbl; ?>:</span> 
                                        <span class="q-content break-words"><?php echo format_question_content($opt_val); ?></span>
                                    </div>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Mobile Only Stats -->
                                <div class="flex sm:hidden items-center gap-4 mt-3 pt-3 border-t border-white/5">
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[8px] font-black text-slate-500 uppercase">উত্তর:</span>
                                        <?php if($q_has_no_answer): ?>
                                        <div class="w-5 h-5 rounded-md bg-amber-500/10 text-amber-400 flex items-center justify-center font-black text-[9px] border border-amber-500/20">?</div>
                                        <?php else: ?>
                                        <div class="w-5 h-5 rounded-md bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-black text-[9px] border border-emerald-500/20"><?php echo strtoupper($q['answer']); ?></div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="text-[8px] font-black text-slate-500 uppercase">লেভেল:</span>
                                        <span class="text-[8px] font-bold <?php $q_diff = isset($q['difficulty']) ? $q['difficulty'] : 'medium'; echo $q_diff == 'hard' ? 'text-rose-400' : ($q_diff == 'easy' ? 'text-emerald-400' : 'text-amber-400'); ?> uppercase"><?php echo ucfirst($q_diff); ?></span>
                                    </div>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-center hide-mobile">
                                <?php if($q_has_no_answer): ?>
                                <div class="w-7 h-7 rounded-lg bg-amber-500/10 text-amber-400 flex items-center justify-center font-black mx-auto border border-amber-500/20 text-[10px]" title="উত্তর যোগ করা হয়নি">
                                    <i data-lucide="minus" class="w-3.5 h-3.5"></i>
                                </div>
                                <?php else: ?>
                                <div class="w-7 h-7 rounded-lg bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-black mx-auto border border-emerald-500/20 text-[10px]">
                                    <?php echo strtoupper($q['answer']); ?>
                                </div>
                                <?php endif; ?>
                            </td>
                            <td class="px-5 py-4 hide-mobile">
                                <?php 
                                    $ch = array_filter($chapters, function($c) use ($q) { return ($c['id'] ?? '') == ($q['chapter_id'] ?? ''); });
                                    $ch_name = empty($ch) ? 'N/A' : reset($ch)['name'];
                                    $q_diff = isset($q['difficulty']) ? $q['difficulty'] : 'medium';
                                ?>
                                <div class="text-[9px] font-black text-slate-400 uppercase break-words max-w-[100px]"><?php echo $ch_name; ?></div>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <div class="w-1 h-1 rounded-full <?php echo $q_diff == 'hard' ? 'bg-rose-500' : ($q_diff == 'medium' ? 'bg-amber-500' : 'bg-emerald-500'); ?>"></div>
                                    <span class="text-[8px] font-bold text-slate-600 uppercase"><?php echo ucfirst($q_diff); ?></span>
                                </div>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <div class="flex justify-end gap-1.5">
                                    <?php if($q_has_no_answer): ?>
                                    <button type="button" onclick='openQuickAnswerModal(<?php echo htmlspecialchars(json_encode($q), ENT_QUOTES, "UTF-8"); ?>)' class="p-1.5 bg-amber-500/10 text-amber-400 rounded-lg hover:bg-amber-500 hover:text-white transition-all" title="দ্রুত উত্তর যোগ করুন">
                                        <i data-lucide="zap" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <?php endif; ?>
                                    <button type="button" onclick='openEditModal(<?php echo htmlspecialchars(json_encode($q), ENT_QUOTES, "UTF-8"); ?>)' class="p-1.5 bg-white/5 text-slate-400 rounded-lg hover:bg-indigo-600 hover:text-white transition-all">
                                        <i data-lucide="edit-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                    <button type="button" onclick="confirmDelete('<?php echo $q['id']; ?>')" class="p-1.5 bg-white/5 text-slate-400 rounded-lg hover:bg-rose-500 hover:text-white transition-all">
                                        <i data-lucide="trash-2" class="w-3.5 h-3.5"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </form>
        
        <!-- Pagination UI -->
        <?php if($total_pages > 1): ?>
        <div class="px-6 py-4 bg-white/5 border-t border-white/5 flex items-center justify-between">
            <p class="text-[10px] text-slate-500 font-bold">পেজ <?php echo $current_page_num; ?> / <?php echo $total_pages; ?></p>
            <div class="flex gap-1">
                <?php if($current_page_num > 1): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['subject_id'=>$selected_subject_id, 'page'=>$current_page_num - 1])); ?>" class="px-3 py-1.5 bg-white/5 text-slate-300 rounded-lg hover:bg-white/10 text-[10px] font-black">আগের</a>
                <?php endif; ?>
                <?php if($current_page_num < $total_pages): ?>
                    <a href="?<?php echo http_build_query(array_merge($_GET, ['subject_id'=>$selected_subject_id, 'page'=>$current_page_num + 1])); ?>" class="px-3 py-1.5 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-[10px] font-black">পরবর্তী</a>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>


<!-- Quick Answer Modal -->
<div id="quickAnswerModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-300">
    <div class="bg-[#0f172a] w-full max-w-md rounded-[2rem] border border-amber-500/20 shadow-2xl shadow-amber-500/10 flex flex-col overflow-hidden">
        <div class="p-6 border-b border-white/5 flex justify-between items-center bg-amber-500/5">
            <div>
                <h3 class="text-lg font-black text-white tracking-tighter flex items-center gap-2">
                    <i data-lucide="zap" class="w-5 h-5 text-amber-400"></i>
                    দ্রুত উত্তর যোগ করুন
                </h3>
                <p class="text-slate-500 text-[9px] font-bold uppercase tracking-widest mt-1">উত্তর সিলেক্ট করে সেভ করুন</p>
            </div>
            <button onclick="document.getElementById('quickAnswerModal').classList.add('hidden')" class="p-2 bg-white/5 text-slate-400 rounded-xl hover:bg-rose-500 hover:text-white transition-all">
                <i data-lucide="x" class="w-5 h-5"></i>
            </button>
        </div>
        <div class="p-6 space-y-4">
            <div id="qa_question_preview" class="text-[11px] text-slate-300 font-bold leading-relaxed bg-white/3 p-4 rounded-xl border border-white/5 max-h-32 overflow-y-auto"></div>
            <div class="grid grid-cols-1 gap-2" id="qa_options_preview"></div>
            <div class="space-y-2">
                <label class="text-[9px] text-slate-500 font-black uppercase tracking-widest">সঠিক উত্তর বেছে নিন</label>
                <div class="grid grid-cols-4 gap-2" id="qa_answer_btns"></div>
            </div>
        </div>
        <form id="quickAnswerForm" method="POST" class="px-6 pb-6">
            <input type="hidden" name="edit_question" value="1">
            <input type="hidden" name="subject_id" id="qa_subject_id" value="">
            <input type="hidden" name="question_id" id="qa_question_id" value="">
            <input type="hidden" name="chapter_id" id="qa_chapter_id" value="">
            <input type="hidden" name="question_text" id="qa_question_text" value="">
            <input type="hidden" name="option_a" id="qa_option_a" value="">
            <input type="hidden" name="option_b" id="qa_option_b" value="">
            <input type="hidden" name="option_c" id="qa_option_c" value="">
            <input type="hidden" name="option_d" id="qa_option_d" value="">
            <input type="hidden" name="correct_answer" id="qa_correct_answer" value="">
            <input type="hidden" name="difficulty" id="qa_difficulty" value="">
            <input type="hidden" name="explanation" id="qa_explanation" value="">
            <input type="hidden" name="stimulus" id="qa_stimulus" value="">
            <input type="hidden" name="type" id="qa_type" value="">
            <input type="hidden" name="created_at" id="qa_created_at" value="">
            <button type="submit" id="qa_save_btn" disabled class="w-full py-3.5 bg-amber-500 text-white rounded-xl font-black text-[13px] shadow-lg shadow-amber-500/20 hover:bg-amber-600 transition-all disabled:opacity-40 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                <i data-lucide="save" class="w-4 h-4"></i>
                উত্তর সংরক্ষণ করুন
            </button>
        </form>
    </div>
</div>

<!-- Add/Edit Modal -->
<div id="addModal" class="hidden fixed inset-0 z-50 flex items-center justify-center p-2 sm:p-4 bg-slate-950/80 backdrop-blur-sm animate-in fade-in duration-300">
    <div class="bg-[#0f172a] w-full max-w-4xl max-h-[96vh] sm:max-h-[95vh] md:max-h-[90vh] overflow-hidden rounded-2xl sm:rounded-[2rem] md:rounded-[2.5rem] border border-white/5 shadow-2xl flex flex-col modal-content" style="width:min(98vw,56rem);">
        <div class="p-4 sm:p-6 md:p-8 border-b border-white/5 flex justify-between items-center bg-white/2 shrink-0">
            <div>
                <h3 id="modalTitle" class="text-xl md:text-2xl font-black text-white tracking-tighter">নতুন প্রশ্ন যোগ করুন</h3>
                <p class="text-slate-500 text-[9px] md:text-[10px] font-bold uppercase tracking-widest mt-1">সব তথ্য নির্ভুলভাবে পূরন করুন</p>
            </div>
            <button onclick="document.getElementById('addModal').classList.add('hidden')" class="p-2 md:p-3 bg-white/5 text-slate-400 rounded-xl md:rounded-2xl hover:bg-rose-500 hover:text-white transition-all" style="min-height:40px;min-width:40px;">
                <i data-lucide="x" class="w-5 h-5 md:w-6 md:h-6"></i>
            </button>
        </div>
        
        <form id="questionForm" method="POST" class="flex-1 modal-scroll no-scrollbar p-4 sm:p-6 md:p-8 space-y-4 sm:space-y-6 md:space-y-8">
            <input type="hidden" name="add_question" value="1" id="formType">
            <input type="hidden" name="question_id" id="question_id">
            <input type="hidden" name="subject_id" value="<?php echo $selected_subject_id; ?>">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6 md:gap-8">
                <!-- Left Side: Basic Info -->
                <div class="space-y-6">
                    <div class="space-y-2">
                        <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">অধ্যায় নির্বাচন</label>
                        <select name="chapter_id" id="chapter_id" required class="w-full bg-slate-900 border border-white/10 rounded-2xl px-5 py-4 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold">
                            <?php foreach(array_filter($chapters, function($ch) use ($selected_subject_id) { return ($ch['subject_id'] ?? '') == $selected_subject_id; }) as $ch): ?>
                            <option value="<?php echo $ch['id']; ?>"><?php echo $ch['name']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="space-y-2">
                        <div class="flex justify-between items-center">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">উদ্দীপক (Stimulus) - ঐচ্ছিক</label>
                            <div class="flex gap-2">
                                <button type="button" onclick="insertTag('stimulus', '[code]', '[/code]')" class="text-[8px] bg-indigo-500/10 text-indigo-400 px-2 py-1 rounded border border-indigo-500/20 font-black uppercase">Code</button>
                                <button type="button" onclick="insertTag('stimulus', '[table]রোল|নাম\n১|রহিম\n২|করিম', '[/table]')" class="text-[8px] bg-emerald-500/10 text-emerald-400 px-2 py-1 rounded border border-emerald-500/20 font-black uppercase">Table</button>
                            </div>
                        </div>
                        <textarea name="stimulus" id="stimulus" placeholder="যদি থাকে তবে এখানে লিখুন..." class="w-full h-32 bg-slate-900 border border-white/10 rounded-2xl p-5 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold resize-none leading-relaxed"></textarea>
                        <div class="flex flex-wrap items-center gap-3">
                            <input type="file" id="stimulus_image_file" accept="image/*" class="hidden">
                            <button type="button" onclick="document.getElementById('stimulus_image_file').click()" class="text-[10px] bg-indigo-600/10 text-indigo-300 px-3 py-2 rounded-xl border border-indigo-500/20 font-bold hover:bg-indigo-600/20 transition-all">
                                উদ্দীপকে ছবি যোগ করুন
                            </button>
                            <span id="stimulus_upload_status" class="text-[10px] text-slate-400"></span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <div class="flex justify-between items-center">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">মূল প্রশ্ন</label>
                            <div class="flex gap-2">
                                <button type="button" onclick="insertTag('question_text', '[binary]', '[/binary]')" class="text-[8px] bg-amber-500/10 text-amber-400 px-2 py-1 rounded border border-amber-500/20 font-black uppercase">Binary</button>
                                <button type="button" onclick="insertTag('question_text', '[logic]', '[/logic]')" class="text-[8px] bg-purple-500/10 text-purple-400 px-2 py-1 rounded border border-purple-500/20 font-black uppercase">Logic</button>
                            </div>
                        </div>
                        <textarea name="question_text" id="question_text" required placeholder="প্রশ্নের টেক্সট এখানে লিখুন..." class="w-full h-32 bg-slate-900 border border-white/10 rounded-2xl p-5 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold resize-none leading-relaxed"></textarea>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div class="space-y-2">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">সঠিক উত্তর</label>
                            <select name="correct_answer" id="correct_answer" required class="w-full bg-slate-900 border border-white/10 rounded-2xl px-5 py-4 text-emerald-400 outline-none focus:border-indigo-500 transition-all font-black">
                                <option value="a">ক (A)</option>
                                <option value="b">খ (B)</option>
                                <option value="c">গ (C)</option>
                                <option value="d">ঘ (D)</option>
                            </select>
                        </div>
                        <div class="space-y-2">
                            <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">কঠিন্য মাত্রা</label>
                            <select name="difficulty" id="difficulty" class="w-full bg-slate-900 border border-white/10 rounded-2xl px-5 py-4 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold">
                                <option value="easy">সহজ</option>
                                <option value="medium" selected>মধ্যম</option>
                                <option value="hard">কঠিন</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Right Side: Options -->
                <div class="space-y-6">
                    <p class="text-[10px] text-indigo-400 font-black uppercase tracking-[0.2em] mb-4">অপশন সেট</p>
                    <div class="space-y-4">
                        <?php foreach(['a' => 'ক', 'b' => 'খ', 'c' => 'গ', 'd' => 'ঘ'] as $key => $label): ?>
                        <div class="relative group">
                            <div class="absolute left-5 top-1/2 -translate-y-1/2 w-8 h-8 bg-white/5 rounded-lg flex items-center justify-center text-slate-500 font-black group-focus-within:bg-indigo-600 group-focus-within:text-white transition-all"><?php echo $label; ?></div>
                            <input type="text" name="option_<?php echo $key; ?>" id="option_<?php echo $key; ?>" required placeholder="অপশন ..." class="w-full bg-slate-900 border border-white/10 rounded-xl sm:rounded-2xl pl-12 sm:pl-16 pr-4 sm:pr-5 py-3 sm:py-4 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold" style="font-size:16px;">
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="space-y-2 pt-2">
                        <label class="text-[10px] text-slate-500 font-black uppercase tracking-widest ml-1">ব্যাখ্যা (Explanation)</label>
                        <textarea name="explanation" id="explanation" placeholder="কেন এই উত্তরটি সঠিক..." class="w-full h-32 bg-slate-900 border border-white/10 rounded-2xl p-5 text-slate-200 outline-none focus:border-indigo-500 transition-all font-bold resize-none leading-relaxed"></textarea>
                    </div>
                </div>
            </div>

            <div class="pt-4 sm:pt-6 border-t border-white/5 flex flex-col sm:flex-row gap-3 sm:gap-4 sticky-mobile-bottom">
                <button type="submit" class="flex-1 bg-indigo-600 text-white p-4 md:p-5 rounded-xl md:rounded-2xl font-black text-base md:text-lg shadow-2xl shadow-indigo-600/30 hover:scale-[1.01] active:scale-95 transition-all flex items-center justify-center">
                    <i data-lucide="save" class="w-5 h-5 md:w-6 md:h-6 mr-2 md:mr-3"></i>
                    সংরক্ষণ করুন
                </button>
                <button type="button" onclick="document.getElementById('addModal').classList.add('hidden')" class="px-6 md:px-10 py-4 bg-white/5 text-slate-400 rounded-xl md:rounded-2xl font-bold border border-white/5 hover:bg-white/10 transition-all text-sm">বাতিল</button>
            </div>
        </form>
    </div>
</div>

<script>

function openQuickAnswerModal(q) {
    const optLabels = {a:'ক', b:'খ', c:'গ', d:'ঘ'};

    // Question preview
    document.getElementById('qa_question_preview').textContent = q.question || '';

    // Options preview
    let optsHtml = '';
    ['a','b','c','d'].forEach(k => {
        const val = q[k] || (q.options && q.options[k.toUpperCase()]) || '';
        if(val) {
            optsHtml += `<div class="text-[10px] text-slate-400 bg-white/3 rounded-lg px-3 py-2 border border-white/5 flex items-start gap-2">
                <span class="font-black text-slate-300 shrink-0">${optLabels[k]}.</span><span>${val}</span>
            </div>`;
        }
    });
    document.getElementById('qa_options_preview').innerHTML = optsHtml;

    // Answer buttons
    let btnsHtml = '';
    ['a','b','c','d'].forEach(k => {
        const val = q[k] || (q.options && q.options[k.toUpperCase()]) || '';
        if(val) {
            btnsHtml += `<button type="button" onclick="selectQuickAnswer('${k}')"
                id="qa_btn_${k}"
                class="qa-ans-btn py-3 rounded-xl font-black text-[14px] border transition-all bg-white/5 border-white/10 text-slate-300 hover:bg-indigo-600 hover:text-white hover:border-indigo-500">
                ${optLabels[k]}
            </button>`;
        }
    });
    document.getElementById('qa_answer_btns').innerHTML = btnsHtml;

    // Hidden fields
    const sid = q.subject_id || document.querySelector('[name="subject_id"]').value;
    document.getElementById('qa_question_id').value = q.id || '';
    document.getElementById('qa_subject_id').value = sid;
    document.getElementById('qa_chapter_id').value = q.chapter_id || '';
    document.getElementById('qa_question_text').value = q.question || '';
    document.getElementById('qa_option_a').value = q.a || (q.options && q.options.A) || '';
    document.getElementById('qa_option_b').value = q.b || (q.options && q.options.B) || '';
    document.getElementById('qa_option_c').value = q.c || (q.options && q.options.C) || '';
    document.getElementById('qa_option_d').value = q.d || (q.options && q.options.D) || '';
    document.getElementById('qa_correct_answer').value = '';
    document.getElementById('qa_difficulty').value = q.difficulty || 'medium';
    document.getElementById('qa_explanation').value = q.explanation || '';
    document.getElementById('qa_stimulus').value = q.stimulus || '';
    document.getElementById('qa_type').value = q.type || 'normal';
    document.getElementById('qa_created_at').value = q.created_at || '';

    document.getElementById('qa_save_btn').disabled = true;
    document.getElementById('quickAnswerModal').classList.remove('hidden');
    if(window.lucide) lucide.createIcons();
}

function selectQuickAnswer(key) {
    document.querySelectorAll('.qa-ans-btn').forEach(btn => {
        btn.classList.remove('bg-emerald-600', 'text-white', 'border-emerald-500', 'scale-105');
        btn.classList.add('bg-white/5', 'border-white/10', 'text-slate-300');
    });
    const btn = document.getElementById('qa_btn_' + key);
    if(btn) {
        btn.classList.remove('bg-white/5', 'border-white/10', 'text-slate-300');
        btn.classList.add('bg-emerald-600', 'text-white', 'border-emerald-500', 'scale-105');
    }
    document.getElementById('qa_correct_answer').value = key;
    document.getElementById('qa_save_btn').disabled = false;
}

function openEditModal(q) {
    document.getElementById('modalTitle').textContent = 'প্রশ্ন এডিট করুন';
    document.getElementById('formType').name = 'edit_question';
    document.getElementById('question_id').value = q.id;
    document.getElementById('chapter_id').value = q.chapter_id;
    
    document.getElementById('stimulus').value = q.stimulus || '';
    document.getElementById('question_text').value = q.question || '';
    document.getElementById('explanation').value = q.explanation || '';
    
    // Questions stored as flat a/b/c/d keys or nested options.A/B/C/D
    document.getElementById('option_a').value = q.a || (q.options && q.options.A) || '';
    document.getElementById('option_b').value = q.b || (q.options && q.options.B) || '';
    document.getElementById('option_c').value = q.c || (q.options && q.options.C) || '';
    document.getElementById('option_d').value = q.d || (q.options && q.options.D) || '';
    document.getElementById('correct_answer').value = (q.answer || 'a').toLowerCase();
    document.getElementById('difficulty').value = q.difficulty || 'medium';
    
    document.getElementById('addModal').classList.remove('hidden');
}

function resetForm() {
    document.getElementById('modalTitle').textContent = 'নতুন প্রশ্ন যোগ করুন';
    document.getElementById('formType').name = 'add_question';
    document.getElementById('question_id').value = '';
    document.getElementById('questionForm').reset();
}

const stimulusImageFile = document.getElementById('stimulus_image_file');
const stimulusUploadStatus = document.getElementById('stimulus_upload_status');

if (stimulusImageFile) {
    stimulusImageFile.addEventListener('change', async function () {
        const file = this.files && this.files[0];
        if (!file) return;

        stimulusUploadStatus.textContent = 'ছবি আপলোড হচ্ছে...';

        try {
            const fd = new FormData();
            fd.append('file', file);

            const res = await fetch(<?php echo json_encode(url_for('/api/upload_image.php')); ?>, {
                method: 'POST',
                body: fd
            });

            if (!res.ok) {
                throw new Error('Upload failed');
            }

            const data = await res.json();
            if (!data.location) {
                throw new Error('Invalid response');
            }

            const stimEl = document.getElementById('stimulus');
            const imgTag = `[img]${data.location}[/img]`;
            const sep = stimEl.value && !stimEl.value.endsWith('\n') ? '\n' : '';
            stimEl.value = (stimEl.value || '') + sep + imgTag;
            stimulusUploadStatus.textContent = 'ছবি যোগ হয়েছে।';
            this.value = '';
        } catch (e) {
            stimulusUploadStatus.textContent = 'আপলোড ব্যর্থ হয়েছে। আবার চেষ্টা করুন।';
        }
    });
}
</script>

<script>
function confirmDelete(id) {
    if(confirm('আপনি কি নিশ্চিত যে এই প্রশ্নটি ডিলিট করতে চান?')) {
        const form = document.createElement('form');
        form.method = 'POST';
        const input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'bulk_delete';
        input.value = '1';
        form.appendChild(input);
        const qid = document.createElement('input');
        qid.type = 'hidden';
        qid.name = 'q_ids[]';
        qid.value = id;
        form.appendChild(qid);
        const sid = document.createElement('input');
        sid.type = 'hidden';
        sid.name = 'subject_id';
        sid.value = '<?php echo $selected_subject_id; ?>';
        form.appendChild(sid);
        document.body.appendChild(form);
        form.submit();
    }
}

function insertTag(id, startTag, endTag) {
    const textarea = document.getElementById(id);
    const start = textarea.selectionStart;
    const end = textarea.selectionEnd;
    const text = textarea.value;
    const before = text.substring(0, start);
    const after = text.substring(end, text.length);
    const selected = text.substring(start, end);
    textarea.value = before + startTag + selected + endTag + after;
    textarea.focus();
    textarea.selectionStart = start + startTag.length;
    textarea.selectionEnd = start + startTag.length + selected.length;
}

// Bulk Actions Logic
const qSearch = document.getElementById('qSearch');
const chapterFilter = document.getElementById('chapterFilter');

if (qSearch) {
    qSearch.addEventListener('keydown', function(e) {
        if (e.key === 'Enter') { e.preventDefault(); const url = new URL(window.location.href); if (this.value.trim()) url.searchParams.set('search', this.value.trim()); else url.searchParams.delete('search'); url.searchParams.delete('page'); window.location.href = url.toString(); }
    });
    qSearch.addEventListener('input', function() {
        const query = this.value.toLowerCase();
        const rows = document.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const text = row.textContent.toLowerCase();
            row.style.display = text.includes(query) ? '' : 'none';
        });
    });
}

if (chapterFilter) {
    chapterFilter.addEventListener('change', function() {
        const url = new URL(window.location.href);
        if (this.value) {
            url.searchParams.set('chapter_id', this.value);
        } else {
            url.searchParams.delete('chapter_id');
        }
        window.location.href = url.toString();
    });
}

const selectAll = document.getElementById('selectAll');
const qCheckboxes = document.querySelectorAll('.q-checkbox');
const bulkActions = document.getElementById('bulkActions');
const selectedCount = document.getElementById('selectedCount');

function updateBulkUI() {
    const checked = Array.from(document.querySelectorAll('.q-checkbox:checked'));
    if (checked.length > 0) {
        bulkActions.classList.remove('hidden');
        selectedCount.textContent = checked.length;
    } else {
        bulkActions.classList.add('hidden');
    }
}

if (selectAll) {
    selectAll.addEventListener('change', function() {
        qCheckboxes.forEach(cb => cb.checked = selectAll.checked);
        updateBulkUI();
    });
}

qCheckboxes.forEach(cb => cb.addEventListener('change', updateBulkUI));

function confirmBulkDelete() {
    if (confirm('আপনি কি নিশ্চিত যে আপনি নির্বাচিত প্রশ্নগুলো ডিলিট করতে চান?')) {
        document.getElementById('bulkForm').submit();
    }
}
</script>

<?php require_once __DIR__ . '/../templates/admin_footer.php'; ?>